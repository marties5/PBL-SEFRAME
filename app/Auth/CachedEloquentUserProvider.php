<?php

namespace App\Auth;

use Illuminate\Auth\EloquentUserProvider;
use Illuminate\Contracts\Auth\Authenticatable;
use Illuminate\Support\Facades\Cache;

class CachedEloquentUserProvider extends EloquentUserProvider
{
    public const TTL_SECONDS = 120;

    public static function cacheKey(int|string $id): string
    {
        return 'auth.user.'.$id;
    }

    /**
     * Ambil user sesi dari cache agar tidak query `users` ke DB jarak jauh di setiap request.
     * Cache dihapus otomatis saat user diubah/dihapus (lihat AppServiceProvider).
     */
    public function retrieveById($identifier): ?Authenticatable
    {
        return Cache::remember(
            self::cacheKey($identifier),
            self::TTL_SECONDS,
            fn (): ?Authenticatable => parent::retrieveById($identifier)
        );
    }
}
