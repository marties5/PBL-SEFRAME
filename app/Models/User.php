<?php

namespace App\Models;

use App\Enums\RoleSlug;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;

class User extends Authenticatable
{
    use HasFactory, Notifiable;

    protected $fillable = ['role_id', 'name', 'email', 'google_id', 'avatar', 'password', 'is_active'];

    protected $hidden = ['password', 'remember_token'];

    /**
     * Relasi role diisi dari cache role (Role::cachedMap) saat user dimuat, sehingga tidak ada
     * query tambahan per request. Permission juga di-cache per role (lihat Role::permissionSlugs).
     */
    protected static function booted(): void
    {
        static::retrieved(function (User $user): void {
            if ($user->role_id === null || $user->relationLoaded('role')) {
                return;
            }

            $role = Role::cachedById((int) $user->role_id);

            if ($role !== null) {
                $user->setRelation('role', $role);
            }
        });
    }

    protected function casts(): array
    {
        return [
            'password' => 'hashed',
            'is_active' => 'boolean',
        ];
    }

    public function role(): BelongsTo
    {
        return $this->belongsTo(Role::class);
    }

    public function wallet(): HasOne
    {
        return $this->hasOne(Wallet::class);
    }

    /**
     * Dompet token milik user; dibuat otomatis jika belum ada.
     */
    public function walletOrCreate(): Wallet
    {
        return $this->wallet ?? $this->wallet()->firstOrCreate([], ['token_balance' => 0]);
    }

    /**
     * Semua catatan sesi login (HTTP/DB session) dari pengguna ini.
     */
    public function sessions(): HasMany
    {
        return $this->hasMany(Session::class);
    }

    /**
     * Sesi login yang sedang aktif dari pengguna ini (berdasarkan session lifetime).
     */
    public function activeSessions(): HasMany
    {
        $lifetime = config('session.lifetime', 120);
        $threshold = now()->subMinutes($lifetime)->getTimestamp();

        return $this->hasMany(Session::class)
            ->where('last_activity', '>=', $threshold)
            ->orderByDesc('last_activity');
    }

    /**
     * Sesi bilik photobooth yang dibuat oleh pengguna ini (Host).
     */
    public function photoSessions(): HasMany
    {
        return $this->hasMany(PhotoSession::class, 'host_id');
    }

    /**
     * Permintaan penukaran token milik kreator ini.
     */
    public function creatorPayouts(): HasMany
    {
        return $this->hasMany(CreatorPayout::class);
    }

    public function roleSlug(): RoleSlug
    {
        return RoleSlug::from($this->role->slug);
    }

    public function hasRole(string ...$slugs): bool
    {
        return in_array($this->role->slug, $slugs, true);
    }

    /**
     * Cek apakah user memiliki hak akses (permission) tertentu.
     * Superadmin secara otomatis memiliki semua akses.
     */
    public function hasPermission(string $permission): bool
    {
        if ($this->hasRole('superadmin')) {
            return true;
        }

        if (! $this->relationLoaded('role') || ! $this->role) {
            return false;
        }

        return in_array($permission, $this->role->permissionSlugs(), true);
    }

    /**
     * Cek apakah user memiliki salah satu dari permission yang diberikan.
     */
    public function hasAnyPermission(string ...$permissions): bool
    {
        if ($this->hasRole('superadmin')) {
            return true;
        }

        foreach ($permissions as $permission) {
            if ($this->hasPermission($permission)) {
                return true;
            }
        }

        return false;
    }

    /**
     * Cek apakah user memiliki semua permission yang diberikan.
     */
    public function hasAllPermissions(string ...$permissions): bool
    {
        if ($this->hasRole('superadmin')) {
            return true;
        }

        foreach ($permissions as $permission) {
            if (! $this->hasPermission($permission)) {
                return false;
            }
        }

        return true;
    }

    /**
     * Helper Dinamis: Cek izin melihat (can view) modul tertentu.
     * Contoh: $user->canView('photos') -> memeriksa 'photos.view'
     */
    public function canView(string $module): bool
    {
        return $this->hasPermission("{$module}.view");
    }

    /**
     * Helper Dinamis: Alias untuk canView (can read).
     */
    public function canRead(string $module): bool
    {
        return $this->canView($module);
    }

    /**
     * Helper Dinamis: Cek izin membuat (can create) di modul tertentu.
     * Contoh: $user->canCreate('templates') -> memeriksa 'templates.create'
     */
    public function canCreate(string $module): bool
    {
        return $this->hasPermission("{$module}.create");
    }

    /**
     * Helper Dinamis: Cek izin mengubah (can update) di modul tertentu.
     * Contoh: $user->canUpdate('users') -> memeriksa 'users.update'
     */
    public function canUpdate(string $module): bool
    {
        return $this->hasPermission("{$module}.update");
    }

    /**
     * Helper Dinamis: Cek izin menghapus (can delete) di modul tertentu.
     * Contoh: $user->canDelete('photos') -> memeriksa 'photos.delete'
     */
    public function canDelete(string $module): bool
    {
        return $this->hasPermission("{$module}.delete");
    }

    /**
     * Helper Dinamis: Cek custom action lain (can and others).
     * Contoh: $user->canDo('export', 'reports') -> memeriksa 'reports.export'
     */
    public function canDo(string $action, string $module): bool
    {
        return $this->hasPermission("{$module}.{$action}");
    }

    public function dashboardRoute(): string
    {
        return $this->roleSlug()->dashboardRoute();
    }

    /**
     * Local Scope: Ambil hanya user yang aktif.
     */
    public function scopeActive($query)
    {
        return $query->where('is_active', true);
    }
}
