<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Str;

class PhotoSession extends Model
{
    use HasFactory;

    protected $fillable = [
        'uuid',
        'host_id',
        'frame_id',
        'title',
        'session_code',
        'status',
        'host_city',
        'partner_name',
        'partner_city',
        'take_limit',
        'current_take',
        'expires_at',
    ];

    protected function casts(): array
    {
        return [
            'take_limit' => 'integer',
            'current_take' => 'integer',
            'expires_at' => 'datetime',
        ];
    }

    protected static function booted(): void
    {
        static::creating(function (PhotoSession $session) {
            if (empty($session->uuid)) {
                $session->uuid = (string) Str::uuid();
            }
            if (empty($session->session_code)) {
                $session->session_code = 'SF-'.strtoupper(Str::random(5));
            }
        });
    }

    /**
     * Relasi ke Pengguna pemilik / pembuat sesi (Host).
     */
    public function host(): BelongsTo
    {
        return $this->belongsTo(User::class, 'host_id');
    }

    /**
     * Relasi ke Frame bingkai yang dipilih.
     */
    public function frame(): BelongsTo
    {
        return $this->belongsTo(Frame::class, 'frame_id');
    }

    /**
     * Relasi ke file foto snapshot yang diambil dalam sesi.
     */
    public function photos(): HasMany
    {
        return $this->hasMany(SessionPhoto::class, 'photo_session_id');
    }

    /**
     * Scope: Hanya sesi yang masih aktif / berjalan.
     */
    public function scopeActive(Builder $query): Builder
    {
        return $query->whereIn('status', ['waiting', 'ready', 'in_progress']);
    }
}
