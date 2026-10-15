<?php

namespace Database\Factories;

use App\Enums\RoleSlug;
use App\Models\Role;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Facades\Hash;

class UserFactory extends Factory
{
    protected static ?string $password;

    public function definition(): array
    {
        return [
            'role_id' => Role::idOf(RoleSlug::User),
            'name' => fake()->name(),
            'email' => fake()->unique()->safeEmail(),
            'password' => static::$password ??= Hash::make('password'),
            'is_active' => true,
            'remember_token' => str()->random(10),
        ];
    }

    public function creator(): static
    {
        return $this->state(fn () => ['role_id' => Role::idOf(RoleSlug::Creator)]);
    }

    public function superadmin(): static
    {
        return $this->state(fn () => ['role_id' => Role::idOf(RoleSlug::Superadmin)]);
    }

    public function inactive(): static
    {
        return $this->state(fn () => ['is_active' => false]);
    }
}
