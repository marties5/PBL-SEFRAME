<?php

namespace Database\Factories;

use App\Models\Promotion;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Promotion>
 */
class PromotionFactory extends Factory
{
    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'name' => fake()->words(2, true).' bonus',
            'type' => 'PERCENT_BONUS',
            'bonus_bps' => 1000,
            'min_amount_idr' => 0,
            'priority' => 100,
            'status' => 'ACTIVE',
        ];
    }

    public function fixed(int $tokens): static
    {
        return $this->state(fn () => ['type' => 'FIXED_BONUS', 'bonus_bps' => null, 'bonus_fixed_tokens' => $tokens]);
    }
}
