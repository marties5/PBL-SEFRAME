<?php

namespace App\Auth;

use Illuminate\Auth\EloquentUserProvider;
use Illuminate\Contracts\Auth\Authenticatable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Cache;

class CachedEloquentUserProvider extends EloquentUserProvider
{
    public const TTL_SECONDS = 120;

    public static function cacheKey(int|string $id): string
    {
        return 'auth.user.v2.'.$id;
    }

    /**
     * Ambil user sesi dari cache agar tidak query `users` ke DB jarak jauh di setiap request.
     * Menyimpan atribut mentah (array) agar aman dengan config `cache.serializable_classes = false`
     * di Laravel 13 pada driver cache persisten (database, file, redis).
     * Cache dihapus otomatis saat user diubah/dihapus (lihat AppServiceProvider).
     */
    public function retrieveById($identifier): ?Authenticatable
    {
        $key = self::cacheKey($identifier);

        $attributes = Cache::remember(
            $key,
            self::TTL_SECONDS,
            function () use ($identifier): array {
                $user = parent::retrieveById($identifier);

                return $user instanceof Model ? $user->getAttributes() : [];
            }
        );

        // Fallback aman jika ada entry cache korup/tidak valid dari deploy sebelumnya
        if (! is_array($attributes)) {
            Cache::forget($key);

            return parent::retrieveById($identifier);
        }

        if ($attributes === []) {
            return null;
        }

        $model = $this->createModel()->newFromBuilder($attributes);

        return $model instanceof Authenticatable ? $model : null;
    }
}
