<?php

namespace App\Models;

use App\Enums\RoleSlug;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Cache;

class Role extends Model
{
    private const MAP_CACHE_KEY = 'roles:all_by_id';

    private const MAP_INSTANCE_KEY = 'seframe.roles.map';

    protected $fillable = ['name', 'slug'];

    protected static function booted(): void
    {
        static::saved(fn () => static::flushCachedMap());
        static::deleted(fn () => static::flushCachedMap());
    }

    /**
     * Seluruh role (tabel kecil & hampir statis) dikunci di memori request + cache 1 jam,
     * sehingga memuat relasi role user tidak menambah query database di setiap request.
     *
     * @return Collection<int, Role>
     */
    public static function cachedMap(): Collection
    {
        if (app()->bound(self::MAP_INSTANCE_KEY)) {
            return app(self::MAP_INSTANCE_KEY);
        }

        $cachedRows = Cache::get(self::MAP_CACHE_KEY);

        if (! is_array($cachedRows) || $cachedRows === []) {
            $models = static::query()->get();
            $cachedRows = $models->map(fn (self $role) => $role->getAttributes())->all();

            if ($cachedRows !== []) {
                Cache::put(self::MAP_CACHE_KEY, $cachedRows, now()->addHour());
            }
        }

        $map = collect($cachedRows)
            ->filter(static fn (mixed $attrs): bool => is_array($attrs))
            ->map(static fn (array $attrs): self => (new static)->newFromBuilder($attrs))
            ->keyBy('id');

        if ($map->isNotEmpty()) {
            app()->instance(self::MAP_INSTANCE_KEY, $map);
        }

        return $map;
    }

    public static function cachedById(?int $id): ?self
    {
        return $id === null ? null : static::cachedMap()->get($id);
    }

    public static function flushCachedMap(): void
    {
        Cache::forget(self::MAP_CACHE_KEY);

        if (app()->bound(self::MAP_INSTANCE_KEY)) {
            app()->forgetInstance(self::MAP_INSTANCE_KEY);
        }
    }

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

        return (int) (static::cachedMap()->firstWhere('slug', $slug)?->id ?? static::where('slug', $slug)->value('id'));
    }
}
