<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Carbon;

class Session extends Model
{
    /**
     * The table associated with the model.
     *
     * @var string
     */
    protected $table = 'sessions';

    /**
     * Indicates if the IDs are auto-incrementing.
     *
     * @var bool
     */
    public $incrementing = false;

    /**
     * The "type" of the primary key ID.
     *
     * @var string
     */
    protected $keyType = 'string';

    /**
     * Indicates if the model should be timestamped.
     *
     * @var bool
     */
    public $timestamps = false;

    /**
     * The attributes that are mass assignable.
     *
     * @var array<int, string>
     */
    protected $fillable = [
        'id',
        'user_id',
        'ip_address',
        'user_agent',
        'payload',
        'last_activity',
    ];

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'last_activity' => 'integer',
        ];
    }

    /**
     * Sesi dimiliki oleh seorang pengguna (User).
     */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    /**
     * Accessor untuk mendapatkan waktu aktivitas terakhir sebagai Carbon instance.
     */
    public function getLastActiveAtAttribute(): ?Carbon
    {
        return $this->last_activity ? Carbon::createFromTimestamp($this->last_activity) : null;
    }

    /**
     * Scope query untuk hanya mengambil sesi yang masih aktif.
     */
    public function scopeActive(Builder $query): Builder
    {
        $lifetime = config('session.lifetime', 120);
        $threshold = now()->subMinutes($lifetime)->getTimestamp();

        return $query->where('last_activity', '>=', $threshold);
    }

    /**
     * Cek apakah sesi saat ini masih dalam rentang waktu aktif.
     */
    public function isActive(): bool
    {
        if (! $this->last_activity) {
            return false;
        }

        $lifetime = config('session.lifetime', 120);
        $threshold = now()->subMinutes($lifetime)->getTimestamp();

        return $this->last_activity >= $threshold;
    }
}
