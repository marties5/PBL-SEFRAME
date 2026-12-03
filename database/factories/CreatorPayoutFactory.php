<?php

namespace Database\Factories;

use App\Enums\PayoutStatus;
use App\Models\CreatorPayout;
use App\Models\User;
use App\Models\Wallet;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Str;

/**
 * @extends Factory<CreatorPayout>
 */
class CreatorPayoutFactory extends Factory
{
    protected $model = CreatorPayout::class;

    public function definition(): array
    {
        $accountNumber = (string) fake()->numerify('1234######');

        return [
            'payout_code' => 'PO-'.now()->format('Ymd').'-'.Str::upper(Str::random(6)),
            'user_id' => User::factory()->creator(),
            'wallet_id' => fn (array $attributes) => Wallet::firstOrCreate(
                ['user_id' => $attributes['user_id']],
                ['token_balance' => 100]
            )->id,
            'tokens_requested' => 25,
            'rate_id' => null,
            'rate_token_units' => 1,
            'rate_idr_units' => 1000,
            'amount_idr' => 25000,
            'bank_name' => 'BCA',
            'account_number' => $accountNumber,
            'account_number_normalized' => CreatorPayout::normalizeAccountNumber($accountNumber),
            'account_holder_name' => fake()->name(),
            'creator_note' => null,
            'status' => PayoutStatus::Pending->value,
            'risk_flags' => [],
            'risk_score' => 0,
        ];
    }
}
