<?php

namespace App\Models;

use App\Enums\RoleSlug;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;

class User extends Authenticatable
{
    use HasFactory, Notifiable;

    protected $fillable = ['role_id', 'name', 'email', 'password', 'is_active'];

    protected $hidden = ['password', 'remember_token'];

    protected $with = ['role']; // eager load, hindari N+1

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

    public function roleSlug(): RoleSlug
    {
        return RoleSlug::from($this->role->slug);
    }

    public function hasRole(string ...$slugs): bool
    {
        return in_array($this->role->slug, $slugs, true);
    }

    public function dashboardRoute(): string
    {
        return $this->roleSlug()->dashboardRoute();
    }
}