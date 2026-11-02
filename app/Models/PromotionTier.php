<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class PromotionTier extends Model
{
    protected $fillable = [
        'promotion_id', 'min_amount_idr', 'max_amount_idr', 'bonus_bps', 'bonus_fixed_tokens',
    ];

    protected function casts(): array
    {
        return [
            'min_amount_idr' => 'integer',
            'max_amount_idr' => 'integer',
            'bonus_bps' => 'integer',
            'bonus_fixed_tokens' => 'integer',
        ];
    }

    public function promotion(): BelongsTo
    {
        return $this->belongsTo(Promotion::class);
    }
}
