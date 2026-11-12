<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class PromotionRedemption extends Model
{
    protected $fillable = ['promotion_id', 'topup_id', 'user_id', 'bonus_tokens', 'status'];

    public function promotion(): BelongsTo
    {
        return $this->belongsTo(Promotion::class);
    }

    public function topup(): BelongsTo
    {
        return $this->belongsTo(Topup::class);
    }
}
