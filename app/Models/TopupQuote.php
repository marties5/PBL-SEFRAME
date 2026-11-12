<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class TopupQuote extends Model
{
    protected $fillable = [
        'uuid', 'user_id', 'rate_id', 'amount_idr', 'base_tokens', 'bonus_tokens',
        'rounding_remainder_idr', 'promotion_id', 'expires_at', 'used_at',
    ];

    protected function casts(): array
    {
        return [
            'amount_idr' => 'integer',
            'base_tokens' => 'integer',
            'bonus_tokens' => 'integer',
            'rounding_remainder_idr' => 'integer',
            'expires_at' => 'datetime',
            'used_at' => 'datetime',
        ];
    }

    public function rate(): BelongsTo
    {
        return $this->belongsTo(TokenRate::class, 'rate_id');
    }

    public function promotion(): BelongsTo
    {
        return $this->belongsTo(Promotion::class);
    }

    public function getRouteKeyName(): string
    {
        return 'uuid';
    }

    public function totalTokens(): int
    {
        return $this->base_tokens + $this->bonus_tokens;
    }
}
