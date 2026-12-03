<?php

namespace App\Models;

use App\Enums\RoleSlug;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Facades\Cache;

class Role extends Model
{
    protected $fillable = ['name', 'slug'];

    public function users(): HasMany
    {
        return $this->hasMany(User::class);
    }

    /**
     * Daftar slug permission milik role ini, di-cache agar tidak query ke database tiap request.
     *
     * @return array<int, string>
     */
    public function permissionSlugs(): array
    {
        return Cache::remember(
            "role_permission_slugs:{$this->getKey()}",
            now()->addMinutes(10),
            fn () => $this->permissions()->pluck('slug')->all()
        );
    }

    public function flushPermissionCache(): void
    {
        Cache::forget("role_permission_slugs:{$this->getKey()}");
    }

    /**
     * Relasi many-to-many ke Permission (RBAC Dinamis).
     */
    public function permissions(): BelongsToMany
    {
        return $this->belongsToMany(Permission::class, 'permission_role')
            ->withTimestamps();
    }

    /**
     * Cek apakah role memiliki permission tertentu (slug atau model).
     */
    public function hasPermissionTo(string|Permission $permission): bool
    {
        $slug = $permission instanceof Permission ? $permission->slug : $permission;

        return $this->permissions->contains('slug', $slug);
    }

    /**
     * Berikan satu atau lebih permission ke role ini.
     */
    public function givePermissionTo(string|Permission ...$permissions): self
    {
        foreach ($permissions as $permission) {
            $perm = is_string($permission)
                ? Permission::firstOrCreate(['slug' => $permission], ['name' => $permission, 'module' => 'general', 'action' => 'custom'])
                : $permission;

            $this->permissions()->syncWithoutDetaching([$perm->id]);
        }

        $this->unsetRelation('permissions');
        $this->flushPermissionCache();

        return $this;
    }

    /**
     * Cabut permission dari role ini.
     */
    public function revokePermissionTo(string|Permission ...$permissions): self
    {
        foreach ($permissions as $permission) {
            $perm = is_string($permission)
                ? Permission::where('slug', $permission)->first()
                : $permission;

            if ($perm) {
                $this->permissions()->detach($perm->id);
            }
        }

        $this->unsetRelation('permissions');
        $this->flushPermissionCache();

        return $this;
    }

    /**
     * Sinkronisasi seluruh permission yang diizinkan untuk role ini.
     * Menerima array berisi list slug atau ID permission.
     */
    public function syncPermissions(array $permissions): self
    {
        $ids = [];
        foreach ($permissions as $perm) {
            if (is_numeric($perm)) {
                $ids[] = (int) $perm;
            } elseif (is_string($perm)) {
                $record = Permission::where('slug', $perm)->first();
                if ($record) {
                    $ids[] = $record->id;
                }
            } elseif ($perm instanceof Permission) {
                $ids[] = $perm->id;
            }
        }

        $this->permissions()->sync($ids);
        $this->unsetRelation('permissions');
        $this->flushPermissionCache();

        return $this;
    }

    public static function idOf(RoleSlug|string $slug): int
    {
        $slug = $slug instanceof RoleSlug ? $slug->value : $slug;

        return (int) static::where('slug', $slug)->value('id');
    }
}
