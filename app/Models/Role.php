<?php

namespace App\Models;

use App\Enums\RoleSlug;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Role extends Model
{
    protected $fillable = ['name', 'slug'];

    public function users(): HasMany
    {
        return $this->hasMany(User::class);
    }

    public static function idOf(RoleSlug|string $slug): int
    {
        $slug = $slug instanceof RoleSlug ? $slug->value : $slug;

        return (int) static::where('slug', $slug)->value('id');
    }
}