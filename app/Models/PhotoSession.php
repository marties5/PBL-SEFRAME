<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Storage;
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
        'partner_name',
        'take_limit',
        'current_take',
        'duration_seconds',
        'started_at',
        'ended_at',
        'is_paid',
        'paid_at',
        'unlock_cost',
        'slot_assignments',
        'room_state',
        'expires_at',
        'waiting_expires_at',
        'payment_expires_at',
        'download_expires_at',
    ];

    protected function casts(): array
    {
        return [
            'take_limit' => 'integer',
            'current_take' => 'integer',
            'duration_seconds' => 'integer',
            'started_at' => 'datetime',
            'ended_at' => 'datetime',
            'is_paid' => 'boolean',
            'paid_at' => 'datetime',
            'unlock_cost' => 'integer',
            'slot_assignments' => 'array',
            'room_state' => 'array',
            'expires_at' => 'datetime',
            'waiting_expires_at' => 'datetime',
            'payment_expires_at' => 'datetime',
            'download_expires_at' => 'datetime',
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
            if ($session->duration_seconds === null) {
                $session->duration_seconds = self::shootDurationSeconds();
            }
            if ($session->unlock_cost === null) {
                $session->unlock_cost = 1;
            }
            if ($session->waiting_expires_at === null) {
                $session->waiting_expires_at = now()->addMinutes(self::waitingMinutes());
            }
        });

        static::saved(function (PhotoSession $session) {
            $session->flushLiveCache();
        });

        static::deleted(function (PhotoSession $session) {
            $session->flushLiveCache();
        });
    }

    public static function liveCacheKey(string $uuid): string
    {
        return "live_session_snap_v2:{$uuid}";
    }

    public function flushLiveCache(): void
    {
        if (! empty($this->uuid)) {
            Cache::forget(self::liveCacheKey($this->uuid));
        }
    }

    /**
     * Ambil snapshot sesi (dengan relasi frame & photos bila sudah lunas) dari cache lokal.
     * Menyimpan atribut array polos agar 100% kompatibel dengan config `cache.serializable_classes = false`
     * sehingga polling state/signals tidak menembak database jarak jauh setiap detik.
     */
    public static function cachedForLive(string $uuid): ?self
    {
        $cached = Cache::get(self::liveCacheKey($uuid));
        if (is_array($cached) && isset($cached['session']) && is_array($cached['session'])) {
            $session = (new self)->newFromBuilder($cached['session']);
            $session->setAttribute('photos_count', (int) ($cached['photos_count'] ?? 0));

            if (isset($cached['frame']) && is_array($cached['frame'])) {
                $session->setRelation('frame', (new Frame)->newFromBuilder($cached['frame']));
            }

            if (isset($cached['photos']) && is_array($cached['photos'])) {
                $photos = collect($cached['photos'])
                    ->map(static fn (array $attrs): SessionPhoto => (new SessionPhoto)->newFromBuilder($attrs));
                $session->setRelation('photos', new Collection($photos->all()));
            }

            return $session;
        }

        $session = static::where('uuid', $uuid)
            ->with(['frame'])
            ->withCount('photos')
            ->first();

        if (! $session) {
            return null;
        }

        if ($session->is_paid) {
            $session->load('photos');
        }

        $payload = [
            'session' => $session->getAttributes(),
            'photos_count' => (int) ($session->photos_count ?? 0),
            'frame' => $session->relationLoaded('frame') && $session->frame ? $session->frame->getAttributes() : null,
            'photos' => $session->relationLoaded('photos')
                ? $session->photos->map(static fn (SessionPhoto $photo): array => $photo->getAttributes())->all()
                : null,
        ];

        Cache::put(self::liveCacheKey($uuid), $payload, now()->addSeconds(30));

        return $session;
    }

    public const SETTING_WAITING_MINUTES = 'photobooth.waiting_minutes';

    public const SETTING_SHOOT_MINUTES = 'photobooth.shoot_minutes';

    public const SETTING_PAYMENT_MINUTES = 'photobooth.payment_minutes';

    public const SETTING_DOWNLOAD_MINUTES = 'photobooth.download_minutes';

    public static function waitingMinutes(): int
    {
        $default = (int) config('photobooth.waiting_minutes', 10);

        return max(1, (int) PaymentSetting::read(self::SETTING_WAITING_MINUTES, (string) $default));
    }

    public static function shootMinutes(): int
    {
        $default = (int) config('photobooth.shoot_minutes', 5);

        return max(1, (int) PaymentSetting::read(self::SETTING_SHOOT_MINUTES, (string) $default));
    }

    public static function shootDurationSeconds(): int
    {
        return self::shootMinutes() * 60;
    }

    public static function paymentMinutes(): int
    {
        $default = (int) ceil(((int) config('photobooth.payment_grace_seconds', 300)) / 60);

        return max(1, (int) PaymentSetting::read(self::SETTING_PAYMENT_MINUTES, (string) $default));
    }

    public static function paymentGraceSeconds(): int
    {
        return self::paymentMinutes() * 60;
    }

    public static function downloadMinutes(): int
    {
        $default = (int) ceil(((int) config('photobooth.download_grace_seconds', 120)) / 60);

        return max(1, (int) PaymentSetting::read(self::SETTING_DOWNLOAD_MINUTES, (string) $default));
    }

    public static function downloadGraceSeconds(): int
    {
        return self::downloadMinutes() * 60;
    }

    /**
     * @return array{waiting_minutes: int, shoot_minutes: int, payment_minutes: int, download_minutes: int}
     */
    public static function timerSettings(): array
    {
        return [
            'waiting_minutes' => self::waitingMinutes(),
            'shoot_minutes' => self::shootMinutes(),
            'payment_minutes' => self::paymentMinutes(),
            'download_minutes' => self::downloadMinutes(),
        ];
    }

    /**
     * Batas akhir ruang tunggu; null bila sesi sudah dimulai / tidak lagi menunggu.
     */
    public function waitingDeadline(): ?Carbon
    {
        if ($this->started_at || ! in_array($this->status, ['waiting', 'ready'], true)) {
            return null;
        }

        return $this->waiting_expires_at
            ?? $this->created_at?->copy()->addMinutes(self::waitingMinutes());
    }

    /**
     * Batas akhir pembayaran setelah sesi foto selesai; null bila sudah dibayar / belum selesai.
     */
    public function paymentDeadline(): ?Carbon
    {
        if ($this->is_paid) {
            return null;
        }

        $grace = self::paymentGraceSeconds();

        if ($this->status === 'awaiting_payment') {
            return $this->payment_expires_at
                ?? $this->ended_at?->copy()->addSeconds($grace);
        }

        if ($this->status === 'in_progress' && $this->started_at) {
            return $this->started_at->copy()->addSeconds((int) ($this->duration_seconds ?: self::shootDurationSeconds()) + $grace);
        }

        return null;
    }

    /**
     * Batas waktu sesi unduh setelah pembayaran selesai sebelum ruang live ditutup otomatis.
     */
    public function downloadDeadline(): ?Carbon
    {
        if (! $this->is_paid) {
            return null;
        }

        if (($this->room_state['room_closed'] ?? false) === true) {
            return null;
        }

        if ($this->download_expires_at) {
            return $this->download_expires_at;
        }

        $grace = self::downloadGraceSeconds();

        return $this->paid_at?->copy()->addSeconds($grace);
    }

    /**
     * Batas penyimpanan hasil foto pada Host pemilik (7 hari sejak pembayaran / selesai).
     */
    public function retentionDeadline(): ?Carbon
    {
        if (! $this->is_paid) {
            return null;
        }

        $days = (int) config('photobooth.host_retention_days', 7);

        if ($this->expires_at && $this->paid_at && $this->expires_at->greaterThan($this->paid_at->copy()->addDays(1))) {
            return $this->expires_at;
        }

        return ($this->paid_at ?? $this->ended_at ?? $this->created_at)?->copy()->addDays($days);
    }

    /**
     * Apakah ruang bilik live untuk sesi yang sudah dibayar sudah ditutup (habis waktu unduh 2 menit atau dihentikan host).
     */
    public function isLiveRoomClosed(): bool
    {
        if ($this->status === 'cancelled') {
            return true;
        }

        if (($this->room_state['room_closed'] ?? false) === true) {
            return true;
        }

        if ($this->is_paid && ($deadline = $this->downloadDeadline()) && $deadline->isPast()) {
            return true;
        }

        return false;
    }

    /**
     * Tutup ruang live untuk sesi yang sudah dibayar namun simpan hasil foto pada Host pemilik selama 7 hari.
     */
    public function closeLiveRoom(bool $stoppedByHost = false): void
    {
        $uuid = $this->uuid;

        SessionSignal::where('photo_session_id', $this->id)->delete();

        foreach (['rtc_peers', 'rtc_live_frames', 'rtc_kicked'] as $prefix) {
            Cache::forget("{$prefix}:{$uuid}");
        }

        $roomState = $this->room_state ?? [];
        $roomState['room_closed'] = true;
        $roomState['room_closed_at'] = now()->timestamp;
        if ($stoppedByHost) {
            $roomState['stopped_by_host'] = true;
        }
        unset($roomState['previews'], $roomState['shutter_trigger']);

        $retentionDays = (int) config('photobooth.host_retention_days', 7);

        $this->update([
            'status' => 'completed',
            'ended_at' => $this->ended_at ?? now(),
            'download_expires_at' => ($this->download_expires_at && $this->download_expires_at->isPast())
                ? $this->download_expires_at
                : now(),
            'expires_at' => ($this->paid_at ?? now())->copy()->addDays($retentionDays),
            'room_state' => $roomState,
        ]);
    }

    /**
     * Alasan sesi harus dihapus otomatis (waiting_timeout | payment_timeout | cancelled | retention_expired),
     * atau null bila masih berlaku. Sesi yang sudah dibayar disimpan pada Host selama 7 hari lalu terhapus otomatis.
     */
    public function expiryReason(): ?string
    {
        if ($this->is_paid) {
            if (($retention = $this->retentionDeadline()) && $retention->isPast()) {
                return 'retention_expired';
            }

            return null;
        }

        if ($this->status === 'cancelled') {
            $grace = (int) config('photobooth.cancelled_grace_seconds', 60);

            return ($this->ended_at ?? $this->updated_at)?->copy()->addSeconds($grace)->isPast() ? 'cancelled' : null;
        }

        if (($deadline = $this->waitingDeadline()) && $deadline->isPast()) {
            return 'waiting_timeout';
        }

        if (($deadline = $this->paymentDeadline()) && $deadline->isPast()) {
            return 'payment_timeout';
        }

        return null;
    }

    public function isExpired(): bool
    {
        return $this->expiryReason() !== null;
    }

    /**
     * Hapus sesi beserta foto, berkas HD, sinyal WebRTC, dan data cache ruangan secara permanen.
     */
    public function purge(): void
    {
        $uuid = $this->uuid;

        $this->photos()->get()->each->delete();

        $disk = (string) config('filesystems.sessions_disk', 'public');
        try {
            Storage::disk($disk)->deleteDirectory("sessions/{$uuid}");
        } catch (\Throwable) {
        }

        if ($disk !== 'public') {
            try {
                Storage::disk('public')->deleteDirectory("sessions/{$uuid}");
            } catch (\Throwable) {
            }
        }
        SessionSignal::where('photo_session_id', $this->id)->delete();

        foreach (['rtc_peers', 'rtc_live_frames', 'rtc_kicked'] as $prefix) {
            Cache::forget("{$prefix}:{$uuid}");
        }

        $this->delete();
    }

    /**
     * Versi ringan untuk request web: pembersihan hanya dijalankan paling sering sekali per interval
     * agar setiap pindah halaman tidak menambah query ke database.
     */
    public static function purgeExpiredThrottled(int $seconds = 60): int
    {
        if (! Cache::add('photo_sessions:purge_throttle', true, $seconds)) {
            return 0;
        }

        return static::purgeExpired();
    }

    /**
     * Hapus semua sesi yang sudah melewati batas waktu (termasuk hasil Host > 7 hari)
     * dan tutup ruang live sesi lunas yang sudah lewat 2 menit waktu unduh.
     */
    public static function purgeExpired(): int
    {
        $purged = 0;

        static::query()
            ->whereIn('status', ['waiting', 'ready', 'in_progress', 'awaiting_payment', 'cancelled', 'completed'])
            ->chunkById(100, function ($sessions) use (&$purged) {
                foreach ($sessions as $session) {
                    if ($session->isExpired()) {
                        $session->purge();
                        $purged++;

                        continue;
                    }

                    if ($session->is_paid && ! ($session->room_state['room_closed'] ?? false) && $session->isLiveRoomClosed()) {
                        $session->closeLiveRoom(false);
                    }
                }
            });

        return $purged;
    }

    /**
     * Hitung sisa waktu sesi dalam detik (default mengikuti pengaturan sesi foto).
     */
    public function remainingSeconds(): int
    {
        $duration = $this->duration_seconds ?: self::shootDurationSeconds();

        if (! $this->started_at) {
            return $duration;
        }

        if ($this->ended_at) {
            return 0;
        }

        $elapsed = (int) $this->started_at->diffInSeconds(now(), false);

        return max(0, $duration - max(0, $elapsed));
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
     * Scope: Hanya sesi yang ruang bilik live-nya masih aktif / berjalan.
     */
    public function scopeActive(Builder $query): Builder
    {
        return $query->where(function (Builder $q) {
            $q->whereIn('status', ['waiting', 'ready', 'in_progress', 'awaiting_payment'])
                ->orWhere(function (Builder $paidQ) {
                    $paidQ->where('status', 'completed')
                        ->where(function (Builder $dlQ) {
                            $dlQ->whereNull('download_expires_at')
                                ->orWhere('download_expires_at', '>', now());
                        });
                });
        });
    }
}
