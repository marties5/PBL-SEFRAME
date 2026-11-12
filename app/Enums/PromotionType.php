<?php

namespace App\Enums;

enum PromotionType: string
{
    case PercentBonus = 'PERCENT_BONUS';
    case FixedBonus = 'FIXED_BONUS';
    case TieredBonus = 'TIERED_BONUS';
    case Multiplier = 'MULTIPLIER';

    public function label(): string
    {
        return match ($this) {
            self::PercentBonus => 'Bonus Persen',
            self::FixedBonus => 'Bonus Tetap',
            self::TieredBonus => 'Bonus Bertingkat (Tier)',
            self::Multiplier => 'Multiplier (N×)',
        };
    }
}
