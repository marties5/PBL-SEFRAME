<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class TokenLot extends Model
{
    protected $fillable = [
        'wallet_id', 'topup_id', 'token_source', 'initial_tokens', 'remaining_tokens', 'expires_at',
    ];

    protected function casts(): array
    {
        return [
            'initial_tokens' => 'integer',
            'remaining_tokens' => 'integer',
            'expires_at' => 'datetime',
        ];
    }

    public function wallet(): BelongsTo
    {
        return $this->belongsTo(Wallet::class);
    }

    public function topup(): BelongsTo
    {
        return $this->belongsTo(Topup::class);
    }
}
