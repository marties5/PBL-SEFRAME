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
    public const ACTIVE_SLOT_COUNTS_CACHE_KEY = 'frames.active.slot_counts';
    public const ACTIVE_GUEST_FRAMES_CACHE_KEY = 'frames.active.guest_home';
    public const STUDIO_CATALOG_CACHE_KEY = 'frames.active.studio_catalog';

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

        static::saved(function () {
            Cache::forget(self::ACTIVE_COUNT_CACHE_KEY);
            Cache::forget(self::ACTIVE_SLOT_COUNTS_CACHE_KEY);
            Cache::forget(self::ACTIVE_GUEST_FRAMES_CACHE_KEY);
            Cache::forget(self::STUDIO_CATALOG_CACHE_KEY);
        });
        static::deleted(function () {
            Cache::forget(self::ACTIVE_COUNT_CACHE_KEY);
            Cache::forget(self::ACTIVE_SLOT_COUNTS_CACHE_KEY);
            Cache::forget(self::ACTIVE_GUEST_FRAMES_CACHE_KEY);
            Cache::forget(self::STUDIO_CATALOG_CACHE_KEY);
        });
    }

    /**
     * Jumlah frame aktif per slot/kotak yang di-cache.
     *
     * @return array<int, int>
     */
    public static function cachedActiveCountsBySlot(): array
    {
        return Cache::remember(
            self::ACTIVE_SLOT_COUNTS_CACHE_KEY,
            now()->addMinutes(5),
            fn (): array => static::query()
                ->active()
                ->selectRaw('slot_count, COUNT(*) as total')
                ->groupBy('slot_count')
                ->orderBy('slot_count')
                ->pluck('total', 'slot_count')
                ->map(fn ($count) => (int) $count)
                ->all()
        );
    }

    /**
     * 8 frame terbaru untuk tampilan tamu di halaman home (di-cache sebagai array agar aman & cepat).
     */
    public static function cachedGuestHomeFrames()
    {
        $rows = Cache::remember(
            self::ACTIVE_GUEST_FRAMES_CACHE_KEY,
            now()->addMinutes(5),
            fn (): array => static::query()
                ->active()
                ->with('creator:id,name')
                ->latest()
                ->limit(8)
                ->get()
                ->map(fn (self $f): array => [
                    'id' => $f->id,
                    'title' => $f->title,
                    'description' => $f->description,
                    'slot_count' => $f->slot_count,
                    'aspect_ratio' => $f->aspect_ratio,
                    'overlay_url' => $f->overlay_url,
                    'creator_name' => $f->creator?->name,
                ])
                ->all()
        );

        return collect($rows)->map(function (array $row) {
            $item = (object) $row;
            $item->creator = $row['creator_name'] ? (object) ['name' => $row['creator_name']] : null;

            return $item;
        });
    }

    /**
     * Daftar ringkas frame aktif beserta koordinat slot untuk simulasi studio (di-cache).
     *
     * @return array<int, array<string, mixed>>
     */
    public static function cachedStudioCatalogFrames(): array
    {
        return Cache::remember(
            self::STUDIO_CATALOG_CACHE_KEY,
            now()->addMinutes(5),
            fn (): array => static::query()
                ->active()
                ->latest()
                ->get(['id', 'title', 'slot_count', 'aspect_ratio', 'overlay_path', 'preview_path', 'layout_config'])
                ->map(function (self $f) {
                    $cfg = is_array($f->layout_config) ? $f->layout_config : [];
                    $cw = max(100, (int) ($cfg['canvas']['width'] ?? 800));
                    $ch = max(100, (int) ($cfg['canvas']['height'] ?? 1200));
                    $rawSlots = is_array($cfg['slots'] ?? null) ? $cfg['slots'] : [];
                    $slots = [];
                    $slotTotal = max(1, (int) $f->slot_count);
                    if (count($rawSlots) > 0) {
                        foreach ($rawSlots as $idx => $s) {
                            $slots[] = [
                                'order' => (int) ($s['order'] ?? ($idx + 1)),
                                'x' => (float) ($s['x'] ?? 50),
                                'y' => (float) ($s['y'] ?? 80),
                                'width' => (float) ($s['width'] ?? ($cw * 0.8)),
                                'height' => (float) ($s['height'] ?? ($ch * 0.35)),
                                'rotation' => (float) ($s['rotation'] ?? 0),
                            ];
                        }
                    } else {
                        for ($i = 0; $i < $slotTotal; $i++) {
                            $slots[] = [
                                'order' => $i + 1,
                                'x' => $cw * 0.08,
                                'y' => ($ch / $slotTotal) * $i + 24,
                                'width' => $cw * 0.84,
                                'height' => max(80, ($ch / $slotTotal) - 48),
                                'rotation' => 0,
                            ];
                        }
                    }

                    return [
                        'id' => $f->id,
                        'title' => $f->title,
                        'slot_count' => $slotTotal,
                        'aspect_ratio' => $f->aspect_ratio,
                        'overlay_url' => $f->overlay_url,
                        'canvas' => ['width' => $cw, 'height' => $ch],
                        'slots' => $slots,
                    ];
                })
                ->values()
                ->all()
        );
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
