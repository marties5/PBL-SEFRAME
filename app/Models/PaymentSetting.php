<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Crypt;

/**
 * Key-value konfigurasi pembayaran. Nilai bertanda rahasia disimpan terenkripsi.
 */
class PaymentSetting extends Model
{
    private const CACHE_PREFIX = 'payment_setting:';

    protected $fillable = ['key', 'value', 'is_secret'];

    protected function casts(): array
    {
        return ['is_secret' => 'boolean'];
    }

    protected static function booted(): void
    {
        static::saved(fn (PaymentSetting $setting) => Cache::forget(self::CACHE_PREFIX.$setting->key));
        static::deleted(fn (PaymentSetting $setting) => Cache::forget(self::CACHE_PREFIX.$setting->key));
    }

    /**
     * Baca setting; baris mentah (nilai tetap terenkripsi) di-cache 5 menit agar halaman
     * top-up/pembayaran tidak menembak database jarak jauh untuk setiap key.
     */
    public static function read(string $key, ?string $default = null): ?string
    {
        $row = Cache::remember(
            self::CACHE_PREFIX.$key,
            now()->addMinutes(5),
            fn () => static::where('key', $key)->first(['value', 'is_secret'])?->only(['value', 'is_secret']) ?? ['value' => null, 'is_secret' => false]
        );

        $value = $row['value'] ?? null;

        if ($value === null || $value === '') {
            return $default;
        }

        if ($row['is_secret'] ?? false) {
            try {
                return Crypt::decryptString($value);
            } catch (\Throwable) {
                return $default;
            }
        }

        return $value;
    }

    public static function write(string $key, ?string $value, bool $isSecret = false): void
    {
        static::updateOrCreate(
            ['key' => $key],
            [
                'value' => ($value !== null && $value !== '' && $isSecret) ? Crypt::encryptString($value) : $value,
                'is_secret' => $isSecret,
            ]
        );

        Cache::forget(self::CACHE_PREFIX.$key);
    }
}
