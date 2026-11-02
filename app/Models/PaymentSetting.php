<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Crypt;

/**
 * Key-value konfigurasi pembayaran. Nilai bertanda rahasia disimpan terenkripsi.
 */
class PaymentSetting extends Model
{
    protected $fillable = ['key', 'value', 'is_secret'];

    protected function casts(): array
    {
        return ['is_secret' => 'boolean'];
    }

    public static function read(string $key, ?string $default = null): ?string
    {
        $row = static::where('key', $key)->first();

        if (! $row || $row->value === null || $row->value === '') {
            return $default;
        }

        if ($row->is_secret) {
            try {
                return Crypt::decryptString($row->value);
            } catch (\Throwable) {
                return $default;
            }
        }

        return $row->value;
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
    }
}
