<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

class Frame extends Model
{
    use HasFactory;

    public const ACTIVE_COUNT_CACHE_KEY = 'frames.active.count';

    protected $fillable = [
        'creator_id',
        'updated_by',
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

    protected static function booted(): void
    {
        static::creating(function (Frame $frame) {
            if ($frame->updated_by === null) {
                $frame->updated_by = $frame->creator_id;
            }
        });

        static::saved(fn () => Cache::forget(self::ACTIVE_COUNT_CACHE_KEY));
        static::deleted(fn () => Cache::forget(self::ACTIVE_COUNT_CACHE_KEY));
    }

    /**
     * Jumlah frame aktif yang di-cache (di-invalidasi otomatis saat frame berubah).
     */
    public static function cachedActiveCount(): int
    {
        return (int) Cache::remember(
            self::ACTIVE_COUNT_CACHE_KEY,
            now()->addMinutes(5),
            fn (): int => static::query()->active()->count()
        );
    }

    /**
     * Relasi ke Pengguna pembuat desain (Creator).
     */
    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'creator_id');
    }

    /**
     * Relasi ke Pengguna yang terakhir memperbarui desain.
     */
    public function updater(): BelongsTo
    {
        return $this->belongsTo(User::class, 'updated_by');
    }

    /**
     * Relasi ke seluruh sesi photobooth yang menggunakan frame ini.
     */
    public function sessions(): HasMany
    {
        return $this->hasMany(PhotoSession::class, 'frame_id');
    }

    /**
     * URL publik untuk file overlay PNG frame (mendukung S3 bucket maupun storage lokal, dengan fallback).
     */
    protected function overlayUrl(): Attribute
    {
        return Attribute::make(
            get: function () {
                if (empty($this->overlay_path)) {
                    return asset('images/default-photo.jpg');
                }

                if (Str::startsWith($this->overlay_path, ['http://', 'https://'])) {
                    return $this->overlay_path;
                }

                $path = ltrim((string) $this->overlay_path, '/');
                $disk = (string) config('filesystems.frames_disk', 'public');

                if ($disk !== 'public') {
                    $hasCredentials = (bool) (config('filesystems.disks.'.$disk.'.key') && config('filesystems.disks.'.$disk.'.secret'));

                    if (! $hasCredentials) {
                        try {
                            if (Storage::disk('public')->exists($path)) {
                                return asset('storage/'.$path);
                            }
                        } catch (\Throwable) {
                        }

                        return asset('images/default-photo.jpg');
                    }

                    return Storage::disk($disk)->url($path);
                }

                try {
                    if (Storage::disk('public')->exists($path)) {
                        return asset('storage/'.$path);
                    }
                } catch (\Throwable) {
                }

                return asset('images/default-photo.jpg');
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
     * Scope: Cari frame berdasarkan judul, deskripsi, slug, pembuat, atau pengubah terakhir.
     */
    public function scopeSearch(Builder $query, ?string $term): Builder
    {
        $term = trim((string) $term);

        if ($term === '') {
            return $query;
        }

        return $query->where(function (Builder $q) use ($term) {
            $q->where('title', 'like', "%{$term}%")
                ->orWhere('description', 'like', "%{$term}%")
                ->orWhere('slug', 'like', "%{$term}%")
                ->orWhereHas('creator', fn (Builder $creator) => $creator->where('name', 'like', "%{$term}%"))
                ->orWhereHas('updater', fn (Builder $updater) => $updater->where('name', 'like', "%{$term}%"));
        });
    }

    /**
     * Scope: Filter berdasarkan pembuat awal dan/atau pengguna terakhir yang mengubah frame.
     */
    public function scopeFilterByCreator(Builder $query, int|string $creatorId, string $field = 'any'): Builder
    {
        $creatorId = (int) $creatorId;

        return $query->where(function (Builder $q) use ($creatorId, $field) {
            if ($field === 'created') {
                $q->where('creator_id', $creatorId);

                return;
            }

            if ($field === 'updated') {
                $q->where('updated_by', $creatorId);

                return;
            }

            $q->where('creator_id', $creatorId)
                ->orWhere('updated_by', $creatorId);
        });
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
