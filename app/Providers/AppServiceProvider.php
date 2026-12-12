<?php

namespace App\Providers;

use App\Auth\CachedEloquentUserProvider;
use App\Models\User;
use Illuminate\Database\Events\QueryExecuted;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Vite;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        Auth::provider('cached-eloquent', fn ($app, array $config) => new CachedEloquentUserProvider(
            $app['hash'],
            $config['model']
        ));
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        // Invalidasi cache user sesi setiap kali data user berubah (role, status aktif, password, dll.)
        User::saved(fn (User $user) => Cache::forget(CachedEloquentUserProvider::cacheKey($user->getKey())));
        User::deleted(fn (User $user) => Cache::forget(CachedEloquentUserProvider::cacheKey($user->getKey())));

        // Prefetch aset Vite setelah halaman utama termuat agar perpindahan halaman berikutnya lebih cepat
        Vite::prefetch(concurrency: 3);

        // Catat query lambat (> 500 ms) untuk memudahkan audit performa; tidak aktif saat testing
        if (! $this->app->runningUnitTests()) {
            DB::listen(function (QueryExecuted $query): void {
                if ($query->time >= (float) config('database.slow_query_ms', 500)) {
                    Log::warning('[SLOW QUERY] '.round($query->time).' ms', [
                        'sql' => $query->sql,
                        'connection' => $query->connectionName,
                    ]);
                }
            });
        }

        // 1. Superadmin otomatis memiliki akses ke semua gate/ability
        Gate::before(function (User $user, string $ability) {
            if ($user->hasRole('superadmin')) {
                return true;
            }

            return null; // Lanjutkan ke pengecekan reguler jika bukan superadmin
        });

        // 2. Evaluasi Gate secara dinamis berdasarkan database permissions
        Gate::after(function (User $user, string $ability, mixed $result) {
            if ($result !== null) {
                return $result;
            }

            return $user->hasPermission($ability);
        });
    }
}
