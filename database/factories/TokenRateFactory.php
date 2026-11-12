<?php

namespace Database\Factories;

use App\Models\TokenRate;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<TokenRate>
 */
class TokenRateFactory extends Factory
{
    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'currency' => 'IDR',
            'token_units' => 1,
            'idr_units' => 1000,
            'min_topup_idr' => 10_000,
            'max_topup_idr' => 5_000_000,
            'step_idr' => 1_000,
            'status' => 'APPROVED',
            'effective_from' => now()->subHour(),
        ];
    }

    public function pending(): static
    {
        return $this->state(fn () => ['status' => 'PENDING', 'effective_from' => now()->addMinute()]);
    }
}
