<?php

namespace Database\Seeders;

use App\Enums\RoleSlug;
use App\Models\Role;
use App\Models\User;
use Illuminate\Database\Seeder;

class UserSeeder extends Seeder
{
    public function run(): void
    {
        $accounts = [
            ['Super Admin', 'superadmin@example.com', RoleSlug::Superadmin, env('SUPERADMIN_PASSWORD', 'password')],
            ['Demo Creator', 'creator@example.com', RoleSlug::Creator, 'password'],
            ['Demo User', 'user@example.com', RoleSlug::User, 'password'],
        ];

        foreach ($accounts as [$name, $email, $role, $password]) {
            User::updateOrCreate(
                ['email' => $email],
                [
                    'name' => $name,
                    'role_id' => Role::idOf($role),
                    'password' => $password,
                    'is_active' => true,
                ],
            );
        }

        // Data dummy hanya di environment local
        if (app()->environment('local')) {
            User::factory()->count(10)->create();                                  // role: user
            User::factory()->count(5)->creator()->create();                        // role: creator
        }
    }
}