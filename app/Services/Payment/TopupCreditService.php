<?php

namespace App\Services\Payment;

use App\Enums\TopupStatus;
use App\Models\LedgerEntry;
use App\Models\PaymentNotification;
use App\Models\Promotion;
use App\Models\PromotionRedemption;
use App\Models\TokenLot;
use App\Models\Topup;
use App\Models\User;
use App\Models\Wallet;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Validation\ValidationException;

class TopupCreditService
{
    public function __construct(
        private MidtransClient $midtrans,
        private PromotionService $promotions,
        private AuditLogger $audit,
    ) {}

    /**
     * Proses notifikasi tersimpan: verifikasi ke Status API lalu kredit/lepas reservasi.
     */
    public function processNotification(PaymentNotification $notification): string
    {
        $topup = Topup::where('order_id', $notification->order_id)->first();

        $result = $topup ? $this->syncFromMidtrans($topup) : 'unknown_order';

        $notification->update(['processed_at' => now(), 'result' => $result]);

        return $result;
    }

    /**
     * Ambil status resmi dari Midtrans (Status API) dan terapkan ke topup. Idempotent.
     */
    public function syncFromMidtrans(Topup $topup): string
    {
        $response = $this->midtrans->status($topup->order_id);

        if ($response['http_status'] === 404) {
            return 'not_found_at_midtrans';
        }

        $body = $response['body'];

        if (($body['order_id'] ?? null) !== $topup->order_id) {
            Log::warning('Midtrans status: order_id tidak cocok', ['order_id' => $topup->order_id]);

            return 'order_mismatch';
        }

        if ($this->normalizeAmount($body['gross_amount'] ?? '') !== $topup->amount) {
            Log::warning('Midtrans status: gross_amount tidak cocok', ['order_id' => $topup->order_id]);

            return 'amount_mismatch';
        }

        $transactionStatus = $body['transaction_status'] ?? '';
        $fraudStatus = $body['fraud_status'] ?? null;

        Topup::whereKey($topup->id)->update(array_filter([
            'payment_type' => $body['payment_type'] ?? null,
            'midtrans_transaction_id' => $body['transaction_id'] ?? null,
        ]));

        return match (true) {
            $transactionStatus === 'settlement',
            $transactionStatus === 'capture' && $fraudStatus === 'accept' => $this->credit($topup),
            in_array($transactionStatus, ['chargeback', 'refund', 'partial_refund', 'partial_chargeback'], true) => $this->clawback($topup, null, $transactionStatus),
            $transactionStatus === 'pending' => $this->markPending($topup),
            $transactionStatus === 'expire' => $this->release($topup, TopupStatus::Expired) ? 'expired' : 'ignored',
            $transactionStatus === 'cancel' => $this->release($topup, TopupStatus::Cancelled) ? 'cancelled' : 'ignored',
            in_array($transactionStatus, ['deny', 'failure'], true) => $this->release($topup, TopupStatus::Failed) ? 'failed' : 'ignored',
            default => 'ignored',
        };
    }

    /**
     * Kredit token secara atomik dan idempotent (saldo naik tepat sekali).
     */
    public function credit(Topup $topup, bool $skipReview = false): string
    {
        return DB::transaction(function () use ($topup, $skipReview) {
            $locked = Topup::whereKey($topup->id)->lockForUpdate()->first();

            if ($locked->status === TopupStatus::Credited) {
                return 'already_credited';
            }

            $allowed = [TopupStatus::Created, TopupStatus::Pending, TopupStatus::Review];

            if (! in_array($locked->status, $allowed, true)) {
                Log::warning('Settlement untuk topup tertutup', ['order_id' => $locked->order_id, 'status' => $locked->status->value]);

                return 'closed_topup_ignored';
            }

            $threshold = (int) config('payments.review_threshold_idr', 0);

            if (! $skipReview && $threshold > 0 && $locked->amount >= $threshold) {
                $previousStatus = $locked->status->value;
                $locked->update(['status' => TopupStatus::Review->value]);

                $this->audit->log(null, 'topup.flagged_for_review', $locked, ['status' => $previousStatus], [
                    'status' => TopupStatus::Review->value,
                    'order_id' => $locked->order_id,
                    'amount_idr' => $locked->amount,
                ]);

                return 'review';
            }

            $wallet = Wallet::firstOrCreate(['user_id' => $locked->user_id], ['token_balance' => 0]);

            // J1 (IDR): D MIDTRANS_CLEARING / C DEFERRED_REVENUE
            $this->post($locked->id, 'J1', 'MIDTRANS_CLEARING', 'DEBIT', 'IDR', $locked->amount);
            $this->post($locked->id, 'J1', 'DEFERRED_REVENUE', 'CREDIT', 'IDR', $locked->amount);

            // J2 (TOKEN): D TOKEN_ISSUANCE / C USER_WALLET [MAIN]
            $this->post($locked->id, 'J2', 'TOKEN_ISSUANCE', 'DEBIT', 'TOKEN', $locked->base_tokens);
            $this->post($locked->id, 'J2', 'USER_WALLET', 'CREDIT', 'TOKEN', $locked->base_tokens, $wallet->id, 'MAIN');

            TokenLot::create([
                'wallet_id' => $wallet->id,
                'topup_id' => $locked->id,
                'token_source' => 'MAIN',
                'initial_tokens' => $locked->base_tokens,
                'remaining_tokens' => $locked->base_tokens,
            ]);

            // J3 (TOKEN): D PROMO_EXPENSE / C USER_WALLET [BONUS]
            if ($locked->bonus_tokens > 0) {
                $this->post($locked->id, 'J3', 'PROMO_EXPENSE', 'DEBIT', 'TOKEN', $locked->bonus_tokens, null, null, $locked->promotion_id);
                $this->post($locked->id, 'J3', 'USER_WALLET', 'CREDIT', 'TOKEN', $locked->bonus_tokens, $wallet->id, 'BONUS', $locked->promotion_id);

                TokenLot::create([
                    'wallet_id' => $wallet->id,
                    'topup_id' => $locked->id,
                    'token_source' => 'BONUS',
                    'initial_tokens' => $locked->bonus_tokens,
                    'remaining_tokens' => $locked->bonus_tokens,
                ]);
            }

            Wallet::whereKey($wallet->id)->update([
                'token_balance' => DB::raw('token_balance + '.(int) $locked->total_tokens),
            ]);

            PromotionRedemption::where('topup_id', $locked->id)->where('status', 'RESERVED')->update(['status' => 'REDEEMED']);

            $previousStatus = $locked->status->value;
            $locked->update(['status' => TopupStatus::Credited->value, 'credited_at' => now()]);

            $this->audit->log(null, 'topup.credited', $locked, ['status' => $previousStatus], [
                'status' => TopupStatus::Credited->value,
                'order_id' => $locked->order_id,
                'total_tokens' => $locked->total_tokens,
            ]);

            return 'credited';
        });
    }

    /**
     * Chargeback / Reversal (Bagian 6.4):
     * Potong token utama & bonus (clawback), saldo boleh negatif, akun di-freeze, promo user ditangguhkan.
     */
    public function clawback(Topup $topup, ?User $admin = null, string $reason = 'chargeback'): string
    {
        return DB::transaction(function () use ($topup, $admin, $reason) {
            $locked = Topup::whereKey($topup->id)->lockForUpdate()->first();

            if ($locked->status === TopupStatus::ClawedBack) {
                return 'already_clawed_back';
            }

            if ($locked->status !== TopupStatus::Credited) {
                return 'not_credited';
            }

            $wallet = Wallet::firstOrCreate(['user_id' => $locked->user_id], ['token_balance' => 0]);

            // R1 (IDR): D DEFERRED_REVENUE / C MIDTRANS_CLEARING
            $this->post($locked->id, 'R1', 'DEFERRED_REVENUE', 'DEBIT', 'IDR', $locked->amount);
            $this->post($locked->id, 'R1', 'MIDTRANS_CLEARING', 'CREDIT', 'IDR', $locked->amount);

            // R2 (TOKEN): D USER_WALLET [MAIN] / C TOKEN_ISSUANCE
            $this->post($locked->id, 'R2', 'USER_WALLET', 'DEBIT', 'TOKEN', $locked->base_tokens, $wallet->id, 'MAIN');
            $this->post($locked->id, 'R2', 'TOKEN_ISSUANCE', 'CREDIT', 'TOKEN', $locked->base_tokens);

            // R3 (TOKEN): D USER_WALLET [BONUS] / C PROMO_EXPENSE
            if ($locked->bonus_tokens > 0) {
                $this->post($locked->id, 'R3', 'USER_WALLET', 'DEBIT', 'TOKEN', $locked->bonus_tokens, $wallet->id, 'BONUS', $locked->promotion_id);
                $this->post($locked->id, 'R3', 'PROMO_EXPENSE', 'CREDIT', 'TOKEN', $locked->bonus_tokens, null, null, $locked->promotion_id);
            }

            Wallet::whereKey($wallet->id)->update([
                'token_balance' => DB::raw('token_balance - '.(int) $locked->total_tokens),
                'is_frozen' => true,
                'promo_suspended' => true,
            ]);

            TokenLot::where('topup_id', $locked->id)->update(['remaining_tokens' => 0]);

            $redemption = PromotionRedemption::where('topup_id', $locked->id)->where('status', 'REDEEMED')->first();
            if ($redemption) {
                $flipped = PromotionRedemption::whereKey($redemption->id)->where('status', 'REDEEMED')->update(['status' => 'CLAWED_BACK']);
                if ($flipped === 1) {
                    Promotion::whereKey($redemption->promotion_id)->update([
                        'quota_used' => DB::raw('quota_used - 1'),
                        'budget_used' => DB::raw('budget_used - '.(int) $redemption->bonus_tokens),
                    ]);
                }
            }

            $locked->update(['status' => TopupStatus::ClawedBack->value]);

            $this->audit->log($admin, 'topup.clawed_back', $locked, ['status' => 'CREDITED'], [
                'status' => 'CLAWED_BACK',
                'reason' => $reason,
                'wallet_frozen' => true,
                'promo_suspended' => true,
            ]);

            return 'clawed_back';
        });
    }

    /**
     * Gunakan token dari wallet user (append-only ledger entry DEBIT USER_WALLET / CREDIT TOKEN_REVENUE).
     */
    public function spend(User $user, int $tokens, string $refType, int $refId): void
    {
        if ($tokens <= 0) {
            return;
        }

        DB::transaction(function () use ($user, $tokens, $refType, $refId) {
            $wallet = Wallet::where('user_id', $user->id)->lockForUpdate()->first();

            if (! $wallet || $wallet->is_frozen) {
                throw ValidationException::withMessages([
                    'token' => 'Dompet token Anda tidak aktif atau sedang dibekukan.',
                ]);
            }

            if ($wallet->token_balance < $tokens) {
                throw ValidationException::withMessages([
                    'token' => "Saldo token tidak mencukupi (butuh {$tokens} token, saldo {$wallet->token_balance} token). Silakan top-up terlebih dahulu.",
                ]);
            }

            // Konsumsi dari lot BONUS lebih dulu, lalu MAIN (FIFO)
            $remainingToDeduct = $tokens;
            $lots = TokenLot::where('wallet_id', $wallet->id)
                ->where('remaining_tokens', '>', 0)
                ->orderByRaw("CASE WHEN token_source = 'BONUS' THEN 0 ELSE 1 END")
                ->orderBy('id')
                ->lockForUpdate()
                ->get();

            foreach ($lots as $lot) {
                if ($remainingToDeduct <= 0) {
                    break;
                }
                $take = min($lot->remaining_tokens, $remainingToDeduct);
                $lot->decrement('remaining_tokens', $take);
                $remainingToDeduct -= $take;
            }

            $this->post(null, 'SPEND', 'USER_WALLET', 'DEBIT', 'TOKEN', $tokens, $wallet->id, 'MAIN', null, $refType, $refId);
            $this->post(null, 'SPEND', 'TOKEN_REVENUE', 'CREDIT', 'TOKEN', $tokens, null, null, null, $refType, $refId);

            Wallet::whereKey($wallet->id)->update([
                'token_balance' => DB::raw('token_balance - '.(int) $tokens),
            ]);
        });
    }

    /**
     * Admin menyetujui kredit untuk topup REVIEW.
     */
    public function approveReview(Topup $topup, User $admin): string
    {
        if ($topup->status !== TopupStatus::Review) {
            return 'not_in_review';
        }

        $result = $this->credit($topup, skipReview: true);

        if ($result === 'credited') {
            $topup->update([
                'reviewed_by' => $admin->id,
                'reviewed_at' => now(),
                'rejection_reason' => null,
            ]);
        }

        $this->audit->log($admin, 'topup.review_approved', $topup, ['status' => 'REVIEW'], ['status' => $topup->fresh()->status->value]);

        return $result;
    }

    /**
     * Admin menolak topup REVIEW: tutup ke CANCELLED, simpan alasan penolakan untuk user, lepas reservasi promo sekali, dan catat audit log.
     */
    public function rejectReview(Topup $topup, User $admin, ?string $reason = null, bool $freezeWallet = false): string
    {
        return DB::transaction(function () use ($topup, $admin, $reason, $freezeWallet) {
            $locked = Topup::whereKey($topup->id)->lockForUpdate()->first();

            if (! $locked || $locked->status !== TopupStatus::Review) {
                return 'not_in_review';
            }

            $finalReason = filled($reason)
                ? trim($reason)
                : 'Ditolak oleh admin saat peninjauan transaksi bernilai besar.';

            $locked->update([
                'status' => TopupStatus::Cancelled->value,
                'rejection_reason' => $finalReason,
                'reviewed_by' => $admin->id,
                'reviewed_at' => now(),
            ]);

            $this->promotions->release($locked);

            if ($freezeWallet) {
                $wallet = Wallet::firstOrCreate(['user_id' => $locked->user_id], ['token_balance' => 0]);
                $wallet->update([
                    'is_frozen' => true,
                    'promo_suspended' => true,
                ]);
            }

            $this->audit->log($admin, 'topup.review_rejected', $locked, ['status' => 'REVIEW'], [
                'status' => TopupStatus::Cancelled->value,
                'reason' => $finalReason,
                'wallet_frozen' => $freezeWallet,
            ]);

            return 'rejected';
        });
    }

    /**
     * Tutup order gagal/expired/cancelled dan lepas reservasi promo sekali saja.
     */
    public function release(Topup $topup, TopupStatus $final): bool
    {
        return DB::transaction(function () use ($topup, $final) {
            $flipped = Topup::whereKey($topup->id)
                ->whereIn('status', TopupStatus::openValues())
                ->update(['status' => $final->value]);

            if ($flipped !== 1) {
                return false;
            }

            $this->promotions->release($topup);

            return true;
        });
    }

    private function markPending(Topup $topup): string
    {
        Topup::whereKey($topup->id)->where('status', TopupStatus::Created->value)->update(['status' => TopupStatus::Pending->value]);

        return 'pending';
    }

    private function post(?int $topupId, string $journal, string $account, string $direction, string $unit, int $amount, ?int $walletId = null, ?string $source = null, ?int $promotionId = null, string $refType = 'TOPUP', ?int $refId = null): void
    {
        LedgerEntry::create([
            'topup_id' => $topupId,
            'wallet_id' => $walletId,
            'journal' => $journal,
            'account' => $account,
            'direction' => $direction,
            'unit' => $unit,
            'amount' => $amount,
            'token_source' => $source,
            'promotion_id' => $promotionId,
            'ref_type' => $refType,
            'ref_id' => $refId ?? $topupId,
        ]);
    }

    /**
     * "100000.00" → 100000 (integer only).
     */
    private function normalizeAmount(mixed $gross): int
    {
        return (int) explode('.', (string) $gross)[0];
    }
}
