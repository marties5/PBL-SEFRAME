<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Str;

class Frame extends Model
{
    use HasFactory;

    protected $fillable = [
        'creator_id',
        'title',
        'slug',
        'description',
        'aspect_ratio',
        'overlay_path',
        'preview_path',
        'layout_config',
        'slot_count',
        'price_points',
        'is_active',
    ];

    protected function casts(): array
    {
        return [
            'layout_config' => 'array',
            'is_active' => 'boolean',
            'slot_count' => 'integer',
            'price_points' => 'integer',
        ];
    }

    /**
     * Relasi ke Pengguna pembuat desain (Creator).
     */
    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'creator_id');
    }

    /**
     * Relasi ke seluruh sesi photobooth yang menggunakan frame ini.
     */
    public function sessions(): HasMany
    {
        return $this->hasMany(PhotoSession::class, 'frame_id');
    }

    /**
     * URL publik untuk file overlay PNG frame.
     */
    protected function overlayUrl(): Attribute
    {
        return Attribute::make(
            get: function () {
                if (Str::startsWith($this->overlay_path, ['http://', 'https://'])) {
                    return $this->overlay_path;
                }

                return asset('storage/'.ltrim($this->overlay_path, '/'));
            }
        );
    }

    /**
     * Cek apakah frame berstatus gratis.
     */
    public function isFree(): bool
    {
        return $this->price_points === 0;
    }

    /**
     * Scope: Hanya frame yang aktif.
     */
    public function scopeActive(Builder $query): Builder
    {
        return $query->where('is_active', true);
    }

    /**
     * Scope: Frame yang boleh dikelola user (superadmin: semua, selain itu: miliknya sendiri).
     */
    public function scopeManagedBy(Builder $query, User $user): Builder
    {
        return $query->when(! $user->hasRole('superadmin'), fn (Builder $q) => $q->where('creator_id', $user->id));
    }

    /**
     * Scope: Hanya frame gratis.
     */
    public function scopeFree(Builder $query): Builder
    {
        return $query->where('price_points', 0);
    }
}
