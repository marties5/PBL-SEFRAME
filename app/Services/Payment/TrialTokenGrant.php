<?php

namespace App\Services\Payment;

use App\Models\LedgerEntry;
use App\Models\TokenLot;
use App\Models\User;
use App\Models\Wallet;
use Illuminate\Support\Facades\DB;

/**
 * Memberi token percobaan gratis kepada pengguna baru (sekali, saat dompet pertama kali dibuat).
 */
class TrialTokenGrant
{
    public function grant(User $user): void
    {
        $tokens = (int) config('photobooth.trial_tokens', 3);

        $wallet = Wallet::firstOrCreate(['user_id' => $user->id], ['token_balance' => 0]);

        if ($tokens <= 0 || ! $wallet->wasRecentlyCreated) {
            return;
        }

        DB::transaction(function () use ($wallet, $tokens) {
            TokenLot::create([
                'wallet_id' => $wallet->id,
                'topup_id' => null,
                'token_source' => 'BONUS',
                'initial_tokens' => $tokens,
                'remaining_tokens' => $tokens,
            ]);

            foreach ([
                ['PROMO_EXPENSE', 'DEBIT', null],
                ['USER_WALLET', 'CREDIT', $wallet->id],
            ] as [$account, $direction, $walletId]) {
                LedgerEntry::create([
                    'topup_id' => null,
                    'wallet_id' => $walletId,
                    'journal' => 'TRIAL',
                    'account' => $account,
                    'direction' => $direction,
                    'unit' => 'TOKEN',
                    'amount' => $tokens,
                    'token_source' => $walletId ? 'BONUS' : null,
                    'ref_type' => 'TRIAL_GRANT',
                    'ref_id' => $wallet->id,
                ]);
            }

            Wallet::whereKey($wallet->id)->update(['token_balance' => DB::raw('token_balance + '.$tokens)]);
        });
    }
}
