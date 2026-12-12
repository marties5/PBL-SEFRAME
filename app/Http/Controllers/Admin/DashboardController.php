<?php

namespace App\Http\Controllers\Admin;

use App\Enums\PayoutStatus;
use App\Enums\TopupStatus;
use App\Http\Controllers\Controller;
use App\Models\CreatorPayout;
use App\Models\Frame;
use App\Models\LedgerEntry;
use App\Models\PhotoSession;
use App\Models\Promotion;
use App\Models\TokenLot;
use App\Models\Topup;
use App\Models\User;
use App\Models\Wallet;
use App\Services\Payment\RateService;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

class DashboardController extends Controller
{
    /**
     * Statistik agregat dashboard di-cache singkat (30 detik) karena berisi puluhan agregasi
     * pada tabel besar (topups, ledger_entries) di database jarak jauh.
     */
    private const STATS_TTL_SECONDS = 30;

    public function __invoke(RateService $rates): View
    {
        $stats = Cache::remember('admin_dashboard:stats', now()->addSeconds(self::STATS_TTL_SECONDS), fn () => $this->buildStats());

        $stats['topFramesByToken'] = collect($stats['topFramesByToken'] ?? [])
            ->map(static fn (mixed $row): object => (object) (is_array($row) ? $row : (array) $row));

        $activeSessions = PhotoSession::active()->with(['host', 'frame'])->latest()->limit(5)->get();
        $recentTopups = Topup::with('user')->latest('id')->limit(6)->get();

        return view('admin.dashboard', $stats + [
            'activeRate' => $rates->activeRate(),
            'activeSessions' => $activeSessions,
            'recentTopups' => $recentTopups,
        ]);
    }

    /**
     * @return array<string, mixed>
     */
    private function buildStats(): array
    {
        $now = now();
        $todayStart = $now->copy()->startOfDay();
        $monthStart = $now->copy()->startOfMonth();

        $credited = TopupStatus::Credited->value;

        // 1. Seluruh agregat top-up dalam satu query (pendapatan, review, clawback, token terbit)
        $topup = Topup::query()->toBase()->selectRaw(
            'COALESCE(SUM(CASE WHEN status = ? THEN amount END), 0) AS revenue_total,
             COUNT(CASE WHEN status = ? THEN 1 END) AS credited_count,
             COALESCE(SUM(CASE WHEN status = ? AND credited_at >= ? THEN amount END), 0) AS revenue_today,
             COALESCE(SUM(CASE WHEN status = ? AND credited_at >= ? THEN amount END), 0) AS revenue_month,
             COALESCE(SUM(CASE WHEN status = ? THEN rounding_remainder_idr END), 0) AS rounding_total,
             COALESCE(SUM(CASE WHEN status = ? THEN base_tokens END), 0) AS minted_base,
             COALESCE(SUM(CASE WHEN status = ? THEN bonus_tokens END), 0) AS minted_bonus,
             COUNT(CASE WHEN status = ? THEN 1 END) AS review_count,
             COALESCE(SUM(CASE WHEN status = ? THEN amount END), 0) AS review_amount,
             COUNT(CASE WHEN status = ? THEN 1 END) AS clawback_count',
            [
                $credited, $credited,
                $credited, $todayStart,
                $credited, $monthStart,
                $credited, $credited, $credited,
                TopupStatus::Review->value, TopupStatus::Review->value,
                TopupStatus::ClawedBack->value,
            ]
        )->first();

        // 2. Seluruh agregat ledger (token terpakai & invarian wallet) dalam satu query
        $spendCondition = "journal = 'SPEND' AND account = 'TOKEN_REVENUE' AND direction = 'CREDIT' AND unit = 'TOKEN'";
        $ledger = LedgerEntry::query()->toBase()->selectRaw(
            "COALESCE(SUM(CASE WHEN {$spendCondition} THEN amount END), 0) AS spent_total,
             COALESCE(SUM(CASE WHEN {$spendCondition} AND created_at >= ? THEN amount END), 0) AS spent_today,
             COALESCE(SUM(CASE WHEN {$spendCondition} AND created_at >= ? THEN amount END), 0) AS spent_month,
             COUNT(CASE WHEN {$spendCondition} THEN 1 END) AS spend_count,
             COALESCE(SUM(CASE WHEN account = 'USER_WALLET' AND unit = 'TOKEN' AND direction = 'CREDIT' THEN amount END), 0) AS wallet_credit,
             COALESCE(SUM(CASE WHEN account = 'USER_WALLET' AND unit = 'TOKEN' AND direction = 'DEBIT' THEN amount END), 0) AS wallet_debit",
            [$todayStart, $monthStart]
        )->first();

        $wallet = Wallet::query()->toBase()->selectRaw(
            'COALESCE(SUM(token_balance), 0) AS circulating, COUNT(CASE WHEN is_frozen THEN 1 END) AS frozen_count'
        )->first();

        $lots = TokenLot::query()->toBase()
            ->selectRaw('token_source, COALESCE(SUM(remaining_tokens), 0) AS remaining')
            ->whereIn('token_source', ['MAIN', 'BONUS'])
            ->groupBy('token_source')
            ->pluck('remaining', 'token_source');

        $payouts = CreatorPayout::query()->toBase()
            ->selectRaw('status, COUNT(*) AS total, COALESCE(SUM(amount_idr), 0) AS amount_idr')
            ->whereIn('status', [PayoutStatus::Pending->value, PayoutStatus::Approved->value, PayoutStatus::Transferred->value])
            ->groupBy('status')
            ->get()
            ->keyBy('status');

        $circulatingTokens = (int) $wallet->circulating;
        $totalMintedTokens = (int) $topup->minted_base + (int) $topup->minted_bonus;
        $totalSpentTokens = (int) $ledger->spent_total;

        $burnRatePercent = $totalMintedTokens > 0
            ? (int) intdiv($totalSpentTokens * 100, $totalMintedTokens)
            : 0;

        $expectedWalletBalance = (int) $ledger->wallet_credit - (int) $ledger->wallet_debit;

        // 3. Top frame berbayar berdasarkan konsumsi token
        $topFramesByToken = DB::table('ledger_entries')
            ->join('photo_sessions', 'ledger_entries.ref_id', '=', 'photo_sessions.id')
            ->join('frames', 'photo_sessions.frame_id', '=', 'frames.id')
            ->where('ledger_entries.journal', 'SPEND')
            ->where('ledger_entries.account', 'TOKEN_REVENUE')
            ->where('ledger_entries.direction', 'CREDIT')
            ->where('ledger_entries.unit', 'TOKEN')
            ->where('ledger_entries.ref_type', 'PHOTO_SESSION')
            ->select(
                'frames.id',
                'frames.title',
                'frames.price_points',
                DB::raw('COUNT(ledger_entries.id) as usage_count'),
                DB::raw('SUM(ledger_entries.amount) as tokens_spent')
            )
            ->groupBy('frames.id', 'frames.title', 'frames.price_points')
            ->orderByDesc('tokens_spent')
            ->limit(5)
            ->get()
            ->map(static fn (object $row): array => (array) $row)
            ->all();

        return [
            'totalRevenueIdr' => (int) $topup->revenue_total,
            'totalCreditedCount' => (int) $topup->credited_count,
            'todayRevenueIdr' => (int) $topup->revenue_today,
            'monthRevenueIdr' => (int) $topup->revenue_month,
            'roundingRemainderIdr' => (int) $topup->rounding_total,
            'reviewCount' => (int) $topup->review_count,
            'reviewAmountIdr' => (int) $topup->review_amount,
            'circulatingTokens' => $circulatingTokens,
            'circulatingMainTokens' => (int) ($lots['MAIN'] ?? 0),
            'circulatingBonusTokens' => (int) ($lots['BONUS'] ?? 0),
            'mintedBaseTokens' => (int) $topup->minted_base,
            'mintedBonusTokens' => (int) $topup->minted_bonus,
            'totalMintedTokens' => $totalMintedTokens,
            'totalSpentTokens' => $totalSpentTokens,
            'todaySpentTokens' => (int) $ledger->spent_today,
            'monthSpentTokens' => (int) $ledger->spent_month,
            'spendTransactionsCount' => (int) $ledger->spend_count,
            'burnRatePercent' => $burnRatePercent,
            'topFramesByToken' => $topFramesByToken,
            'ledgerDiscrepancy' => $circulatingTokens - $expectedWalletBalance,
            'frozenWalletsCount' => (int) $wallet->frozen_count,
            'clawbackCount' => (int) $topup->clawback_count,
            'activePromotionsCount' => (int) Promotion::runningAt($now)->count(),
            'totalUsersCount' => (int) User::count(),
            'activeSessionsCount' => (int) PhotoSession::active()->count(),
            'activeFramesCount' => (int) Frame::active()->count(),
            'pendingPayoutsCount' => (int) ($payouts[PayoutStatus::Pending->value]->total ?? 0),
            'approvedPayoutsCount' => (int) ($payouts[PayoutStatus::Approved->value]->total ?? 0),
            'totalPaidOutIdr' => (int) ($payouts[PayoutStatus::Transferred->value]->amount_idr ?? 0),
        ];
    }
}
