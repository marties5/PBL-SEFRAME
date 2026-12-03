<?php

namespace App\Services\Payment;

use App\Enums\PayoutStatus;
use App\Models\AuditLog;
use App\Models\CreatorPayout;
use App\Models\LedgerEntry;
use App\Models\PhotoSession;
use App\Models\Topup;
use App\Models\Wallet;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

class TokenAuditService
{
    /**
     * Ringkasan global Token Masuk & Token Keluar seluruh aplikasi beserta rekonsiliasi dompet.
     *
     * @return array<string, int>
     */
    public function globalSummary(): array
    {
        $now = now();
        $todayStart = $now->copy()->startOfDay();
        $monthStart = $now->copy()->startOfMonth();

        $inQuery = LedgerEntry::query()
            ->where('unit', 'TOKEN')
            ->where('account', 'USER_WALLET')
            ->where('direction', 'CREDIT');

        $outQuery = LedgerEntry::query()
            ->where('unit', 'TOKEN')
            ->where('account', 'USER_WALLET')
            ->where('direction', 'DEBIT');

        $totalTokensIn = (int) (clone $inQuery)->sum('amount');
        $todayTokensIn = (int) (clone $inQuery)->where('created_at', '>=', $todayStart)->sum('amount');
        $monthTokensIn = (int) (clone $inQuery)->where('created_at', '>=', $monthStart)->sum('amount');

        $topupMainIn = (int) (clone $inQuery)->where('journal', 'J2')->sum('amount');
        $promoBonusIn = (int) (clone $inQuery)->where('journal', 'J3')->sum('amount');
        $trialAndDemoIn = (int) (clone $inQuery)->whereIn('journal', ['TRIAL', 'DEMO'])->sum('amount');
        $royaltyIn = (int) (clone $inQuery)->where('journal', 'ROYALTY')->sum('amount');
        $payoutReversalIn = (int) (clone $inQuery)->where('journal', 'PAYOUT_REV')->sum('amount');

        $totalTokensOut = (int) (clone $outQuery)->sum('amount');
        $todayTokensOut = (int) (clone $outQuery)->where('created_at', '>=', $todayStart)->sum('amount');
        $monthTokensOut = (int) (clone $outQuery)->where('created_at', '>=', $monthStart)->sum('amount');

        $sessionSpendOut = (int) (clone $outQuery)->where('journal', 'SPEND')->sum('amount');
        $creatorPayoutOut = (int) (clone $outQuery)->where('journal', 'PAYOUT')->sum('amount');
        $clawbackOut = (int) (clone $outQuery)->whereIn('journal', ['R2', 'R3'])->sum('amount');

        $circulatingWalletTokens = (int) Wallet::sum('token_balance');
        $expectedNetTokens = $totalTokensIn - $totalTokensOut;
        $globalDiscrepancy = $circulatingWalletTokens - $expectedNetTokens;

        return [
            'totalTokensIn' => $totalTokensIn,
            'todayTokensIn' => $todayTokensIn,
            'monthTokensIn' => $monthTokensIn,
            'topupMainIn' => $topupMainIn,
            'promoBonusIn' => $promoBonusIn,
            'trialAndDemoIn' => $trialAndDemoIn,
            'royaltyIn' => $royaltyIn,
            'payoutReversalIn' => $payoutReversalIn,
            'totalTokensOut' => $totalTokensOut,
            'todayTokensOut' => $todayTokensOut,
            'monthTokensOut' => $monthTokensOut,
            'sessionSpendOut' => $sessionSpendOut,
            'creatorPayoutOut' => $creatorPayoutOut,
            'clawbackOut' => $clawbackOut,
            'circulatingWalletTokens' => $circulatingWalletTokens,
            'expectedNetTokens' => $expectedNetTokens,
            'globalDiscrepancy' => $globalDiscrepancy,
        ];
    }

    /**
     * Deteksi indikator fraud & anomali buku besar di seluruh aplikasi.
     *
     * @return array{
     *     wallet_discrepancies: Collection<int, object>,
     *     shared_bank_accounts: Collection<int, object>,
     *     flagged_payouts: Collection<int, CreatorPayout>,
     *     frozen_or_negative_wallets: Collection<int, Wallet>,
     *     total_alerts: int
     * }
     */
    public function detectAnomalies(): array
    {
        // 1. Cek setiap wallet terhadap selisih CREDIT - DEBIT di ledger_entries dalam satu query agregat
        $ledgerSubquery = DB::table('ledger_entries')
            ->select(
                'wallet_id',
                DB::raw("SUM(CASE WHEN direction = 'CREDIT' THEN amount ELSE -amount END) as expected_balance")
            )
            ->where('unit', 'TOKEN')
            ->where('account', 'USER_WALLET')
            ->whereNotNull('wallet_id')
            ->groupBy('wallet_id');

        $walletDiscrepancies = DB::table('wallets')
            ->join('users', 'wallets.user_id', '=', 'users.id')
            ->leftJoinSub($ledgerSubquery, 'ledger_totals', function ($join) {
                $join->on('wallets.id', '=', 'ledger_totals.wallet_id');
            })
            ->whereRaw('wallets.token_balance <> COALESCE(ledger_totals.expected_balance, 0)')
            ->select(
                'wallets.id as wallet_id',
                'wallets.user_id',
                'users.name as user_name',
                'users.email as user_email',
                'wallets.token_balance',
                DB::raw('COALESCE(ledger_totals.expected_balance, 0) as expected_balance'),
                DB::raw('wallets.token_balance - COALESCE(ledger_totals.expected_balance, 0) as discrepancy')
            )
            ->get();

        // 2. Cek nomor rekening yang dipakai oleh > 1 akun Creator berbeda
        $sharedBankAccounts = DB::table('creator_payouts')
            ->where('account_number_normalized', '!=', '')
            ->groupBy('account_number_normalized', 'bank_name')
            ->havingRaw('COUNT(DISTINCT user_id) > 1')
            ->select(
                'bank_name',
                'account_number_normalized',
                DB::raw('COUNT(DISTINCT user_id) as distinct_users_count'),
                DB::raw('COUNT(id) as requests_count'),
                DB::raw('SUM(tokens_requested) as total_tokens')
            )
            ->get();

        // 3. Pengajuan penukaran berisiko yang masih aktif (PENDING / APPROVED)
        $flaggedPayouts = CreatorPayout::with('user')
            ->whereIn('status', [PayoutStatus::Pending->value, PayoutStatus::Approved->value])
            ->where('risk_score', '>', 0)
            ->orderByDesc('risk_score')
            ->orderByDesc('id')
            ->limit(10)
            ->get();

        // 4. Dompet dibekukan atau bersaldo negatif (pasca clawback)
        $frozenOrNegativeWallets = Wallet::with('user')
            ->where(function (Builder $q) {
                $q->where('is_frozen', true)->orWhere('token_balance', '<', 0);
            })
            ->orderBy('token_balance')
            ->limit(15)
            ->get();

        $totalAlerts = $walletDiscrepancies->count()
            + $sharedBankAccounts->count()
            + $flaggedPayouts->count();

        return [
            'wallet_discrepancies' => $walletDiscrepancies,
            'shared_bank_accounts' => $sharedBankAccounts,
            'flagged_payouts' => $flaggedPayouts,
            'frozen_or_negative_wallets' => $frozenOrNegativeWallets,
            'total_alerts' => $totalAlerts,
        ];
    }

    /**
     * Daftar aliran Token Masuk & Token Keluar 1 aplikasi dengan filter lengkap & anti-N+1 referensi.
     *
     * @param  array{direction?: ?string, journal?: ?string, role?: ?string, search?: ?string, date_from?: ?string, date_to?: ?string}  $filters
     */
    public function paginatedTokenFlows(array $filters, int $perPage = 25): LengthAwarePaginator
    {
        $query = LedgerEntry::query()
            ->with(['wallet.user.role', 'topup', 'promotion'])
            ->where('unit', 'TOKEN')
            ->where('account', 'USER_WALLET');

        $direction = strtoupper(trim((string) ($filters['direction'] ?? '')));
        if ($direction === 'IN' || $direction === 'CREDIT') {
            $query->where('direction', 'CREDIT');
        } elseif ($direction === 'OUT' || $direction === 'DEBIT') {
            $query->where('direction', 'DEBIT');
        }

        $journal = strtoupper(trim((string) ($filters['journal'] ?? '')));
        if ($journal !== '') {
            if ($journal === 'CLAWBACK') {
                $query->whereIn('journal', ['R2', 'R3']);
            } else {
                $query->where('journal', $journal);
            }
        }

        $role = strtolower(trim((string) ($filters['role'] ?? '')));
        if (in_array($role, ['user', 'creator', 'superadmin'], true)) {
            $query->whereHas('wallet.user.role', fn (Builder $q) => $q->where('slug', $role));
        }

        $search = trim((string) ($filters['search'] ?? ''));
        if ($search !== '') {
            $matchingSessionIds = PhotoSession::where('session_code', 'like', "%{$search}%")
                ->orWhere('title', 'like', "%{$search}%")
                ->pluck('id');

            $matchingPayoutIds = CreatorPayout::where('payout_code', 'like', "%{$search}%")
                ->orWhere('account_number', 'like', "%{$search}%")
                ->pluck('id');

            $query->where(function (Builder $q) use ($search, $matchingSessionIds, $matchingPayoutIds) {
                $q->whereHas('wallet.user', function (Builder $uq) use ($search) {
                    $uq->where('name', 'like', "%{$search}%")
                        ->orWhere('email', 'like', "%{$search}%");
                })
                    ->orWhereHas('topup', fn (Builder $tq) => $tq->where('order_id', 'like', "%{$search}%"));

                if ($matchingSessionIds->isNotEmpty()) {
                    $q->orWhere(function (Builder $sq) use ($matchingSessionIds) {
                        $sq->where('ref_type', 'PHOTO_SESSION')->whereIn('ref_id', $matchingSessionIds);
                    });
                }

                if ($matchingPayoutIds->isNotEmpty()) {
                    $q->orWhere(function (Builder $pq) use ($matchingPayoutIds) {
                        $pq->where('ref_type', 'CREATOR_PAYOUT')->whereIn('ref_id', $matchingPayoutIds);
                    });
                }
            });
        }

        if (! empty($filters['date_from'])) {
            $query->whereDate('created_at', '>=', $filters['date_from']);
        }

        if (! empty($filters['date_to'])) {
            $query->whereDate('created_at', '<=', $filters['date_to']);
        }

        return $query
            ->orderByDesc('created_at')
            ->orderByDesc('id')
            ->paginate($perPage)
            ->withQueryString();
    }

    /**
     * Muat peta referensi PhotoSession, CreatorPayout, dan Topup tanpa N+1 untuk koleksi LedgerEntry.
     *
     * @param  iterable<int, LedgerEntry>  $entries
     * @return array{sessions: Collection<int, PhotoSession>, payouts: Collection<int, CreatorPayout>, topups: Collection<int, Topup>}
     */
    public function resolveReferenceMap(iterable $entries): array
    {
        $collection = collect($entries);

        $sessionIds = $collection->where('ref_type', 'PHOTO_SESSION')->pluck('ref_id')->filter()->unique()->values();
        $payoutIds = $collection->where('ref_type', 'CREATOR_PAYOUT')->pluck('ref_id')->filter()->unique()->values();
        $topupIds = $collection->where('ref_type', 'TOPUP')->pluck('ref_id')->filter()->unique()->values();

        return [
            'sessions' => $sessionIds->isNotEmpty()
                ? PhotoSession::with('frame')->whereIn('id', $sessionIds)->get()->keyBy('id')
                : collect(),
            'payouts' => $payoutIds->isNotEmpty()
                ? CreatorPayout::whereIn('id', $payoutIds)->get()->keyBy('id')
                : collect(),
            'topups' => $topupIds->isNotEmpty()
                ? Topup::whereIn('id', $topupIds)->get()->keyBy('id')
                : collect(),
        ];
    }

    /**
     * Jejak audit aksi keamanan & keuangan (audit_logs).
     */
    public function recentAuditLogs(?string $actionFilter = null, int $limit = 30): Collection
    {
        return AuditLog::with('user.role')
            ->when(filled($actionFilter), fn (Builder $q) => $q->where('action', 'like', "{$actionFilter}%"))
            ->orderByDesc('created_at')
            ->orderByDesc('id')
            ->limit($limit)
            ->get();
    }
}
