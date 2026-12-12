<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Facades\Cache;

class TokenRate extends Model
{
    use HasFactory;

    public const ACTIVE_CACHE_KEY = 'token_rate:active_idr';

    protected static function booted(): void
    {
        static::saved(fn () => Cache::forget(self::ACTIVE_CACHE_KEY));
        static::deleted(fn () => Cache::forget(self::ACTIVE_CACHE_KEY));
    }

    protected $fillable = [
        'currency', 'token_units', 'idr_units', 'min_topup_idr', 'max_topup_idr', 'step_idr',
        'status', 'effective_from', 'effective_to', 'created_by', 'approved_by', 'approved_at', 'note',
    ];

    protected function casts(): array
    {
        return [
            'token_units' => 'integer',
            'idr_units' => 'integer',
            'min_topup_idr' => 'integer',
            'max_topup_idr' => 'integer',
            'step_idr' => 'integer',
            'effective_from' => 'datetime',
            'effective_to' => 'datetime',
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

    /**
     * Rate yang berlaku pada waktu tertentu.
     */
    public function scopeActiveAt($query, $moment)
    {
        return $query->where('status', 'APPROVED')
            ->where('effective_from', '<=', $moment)
            ->where(fn ($q) => $q->whereNull('effective_to')->orWhere('effective_to', '>', $moment));
    }

    public function describe(): string
    {
        return "{$this->token_units} token = Rp".number_format($this->idr_units, 0, ',', '.');
    }
}
