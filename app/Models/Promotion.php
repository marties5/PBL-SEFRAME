<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Promotion extends Model
{
    use HasFactory;

    protected $fillable = [
        'name', 'type', 'bonus_bps', 'bonus_fixed_tokens', 'max_bonus_tokens', 'min_amount_idr',
        'starts_at', 'ends_at', 'schedule', 'quota_total', 'quota_used', 'per_user_limit', 'budget_tokens', 'budget_used',
        'first_topup_only', 'eligibility', 'priority', 'stackable', 'status', 'created_by', 'approved_by', 'approved_at',
    ];

    protected function casts(): array
    {
        return [
            'bonus_bps' => 'integer',
            'bonus_fixed_tokens' => 'integer',
            'max_bonus_tokens' => 'integer',
            'min_amount_idr' => 'integer',
            'quota_total' => 'integer',
            'quota_used' => 'integer',
            'per_user_limit' => 'integer',
            'budget_tokens' => 'integer',
            'budget_used' => 'integer',
            'priority' => 'integer',
            'first_topup_only' => 'boolean',
            'stackable' => 'boolean',
            'schedule' => 'array',
            'eligibility' => 'array',
            'starts_at' => 'datetime',
            'ends_at' => 'datetime',
            'approved_at' => 'datetime',
        ];
    }

    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    public function approver(): BelongsTo
    {
        return $this->belongsTo(User::class, 'approved_by');
    }

    public function tiers(): HasMany
    {
        return $this->hasMany(PromotionTier::class)->orderBy('min_amount_idr');
    }

    public function versions(): HasMany
    {
        return $this->hasMany(PromotionVersion::class)->orderBy('version');
    }

    /**
     * Promo ACTIVE yang berada dalam periode berlaku.
     */
    public function scopeRunningAt($query, $moment)
    {
        return $query->where('status', 'ACTIVE')
            ->where(fn ($q) => $q->whereNull('starts_at')->orWhere('starts_at', '<=', $moment))
            ->where(fn ($q) => $q->whereNull('ends_at')->orWhere('ends_at', '>=', $moment));
    }
}
