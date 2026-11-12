<?php

namespace App\Console\Commands;

use App\Enums\TopupStatus;
use App\Models\LedgerEntry;
use App\Models\Promotion;
use App\Models\PromotionRedemption;
use App\Models\Topup;
use App\Models\Wallet;
use App\Services\Payment\TokenConverter;
use App\Services\Payment\TopupCreditService;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Log;

class VerifyPaymentInvariantsCommand extends Command
{
    protected $signature = 'payments:verify-invariants {--reconcile-midtrans : Sinkronkan juga status topup ke Midtrans Status API}';

    protected $description = 'Verifikasi invarian buku besar, saldo wallet, snapshot topup, dan kuota promo (Bagian 8).';

    public function handle(TokenConverter $converter, TopupCreditService $crediting): int
    {
        $violations = [];

        if ($this->option('reconcile-midtrans')) {
            Topup::whereIn('status', TopupStatus::openValues())
                ->each(fn (Topup $topup) => $crediting->syncFromMidtrans($topup));
        }

        // Invarian 1: wallets.token_balance = SUM(ledger credit) - SUM(ledger debit) untuk setiap wallet.
        foreach (Wallet::cursor() as $wallet) {
            $credit = (int) LedgerEntry::where('wallet_id', $wallet->id)
                ->where('unit', 'TOKEN')
                ->where('direction', 'CREDIT')
                ->sum('amount');

            $debit = (int) LedgerEntry::where('wallet_id', $wallet->id)
                ->where('unit', 'TOKEN')
                ->where('direction', 'DEBIT')
                ->sum('amount');

            $expected = $credit - $debit;

            if ($wallet->token_balance !== $expected) {
                $violations[] = "Wallet #{$wallet->id} (user {$wallet->user_id}): balance={$wallet->token_balance}, ledger={$expected}";
            }
        }

        // Invarian 2: Setiap topup CREDITED memiliki base_tokens sesuai snapshot & ledger TOKEN = total_tokens.
        foreach (Topup::where('status', TopupStatus::Credited->value)->cursor() as $topup) {
            $expectedBase = $converter->baseTokens($topup->amount, $topup->rate_token_units, $topup->rate_idr_units);

            if ($topup->base_tokens !== $expectedBase) {
                $violations[] = "Topup {$topup->order_id}: base_tokens={$topup->base_tokens}, expected={$expectedBase}";
            }

            $ledgerTokenCredit = (int) LedgerEntry::where('topup_id', $topup->id)
                ->where('account', 'USER_WALLET')
                ->where('unit', 'TOKEN')
                ->where('direction', 'CREDIT')
                ->sum('amount');

            if ($ledgerTokenCredit !== $topup->total_tokens) {
                $violations[] = "Topup {$topup->order_id}: ledger TOKEN credit={$ledgerTokenCredit}, total_tokens={$topup->total_tokens}";
            }
        }

        // Invarian 3: promotions.quota_used dan budget_used = agregasi promotion_redemptions (RESERVED|REDEEMED).
        foreach (Promotion::cursor() as $promotion) {
            $activeRedemptions = PromotionRedemption::where('promotion_id', $promotion->id)
                ->whereIn('status', ['RESERVED', 'REDEEMED']);

            $expectedQuota = (int) (clone $activeRedemptions)->count();
            $expectedBudget = (int) (clone $activeRedemptions)->sum('bonus_tokens');

            if ($promotion->quota_used !== $expectedQuota || $promotion->budget_used !== $expectedBudget) {
                $violations[] = "Promotion #{$promotion->id} ({$promotion->name}): quota_used={$promotion->quota_used}/{$expectedQuota}, budget_used={$promotion->budget_used}/{$expectedBudget}";
            }
        }

        if ($violations !== []) {
            foreach ($violations as $violation) {
                $this->error($violation);
                Log::critical('Pelanggaran invarian pembayaran', ['violation' => $violation]);
            }

            return self::FAILURE;
        }

        $this->info('Semua invarian pembayaran terverifikasi (0 selisih).');

        return self::SUCCESS;
    }
}
