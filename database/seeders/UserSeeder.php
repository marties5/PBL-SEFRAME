<?php

namespace Database\Seeders;

use App\Enums\RoleSlug;
use App\Models\Role;
use App\Models\User;
use Illuminate\Database\Seeder;

class UserSeeder extends Seeder
{
    /**
     * Seed akun masing-masing role: Super Admin, Creator, dan User.
     */
    public function run(): void
    {
        $accounts = [
            // 1. Akun Super Admin
            [
                'name' => 'Super Admin SEFRAME',
                'email' => 'admin@seframe.id',
                'role' => RoleSlug::Superadmin,
                'password' => 'password123',
                'is_active' => true,
            ],
            [
                'name' => 'Super Admin (Legacy/Dev)',
                'email' => 'superadmin@example.com',
                'role' => RoleSlug::Superadmin,
                'password' => env('SUPERADMIN_PASSWORD', 'password123'),
                'is_active' => true,
            ],

            // 2. Akun Creator
            [
                'name' => 'Studio Frame Creator',
                'email' => 'creator@seframe.id',
                'role' => RoleSlug::Creator,
                'password' => 'password123',
                'is_active' => true,
            ],
            [
                'name' => 'Demo Creator (Legacy/Dev)',
                'email' => 'creator@example.com',
                'role' => RoleSlug::Creator,
                'password' => 'password123',
                'is_active' => true,
            ],
            [
                'name' => 'Zhidan Marties',
                'email' => 'zhidanmarties@gmail.com',
                'role' => RoleSlug::Creator,
                'password' => '$2y$12$Ezw1C/Pn93FrdweJb8bfAe8GdT3Si7ctjLNcRv8jwwu37xp6vPvaK',
                'is_active' => true,
            ],
            [
                'name' => 'zhidan maries',
                'email' => 'zhidancreator@gmail.com',
                'role' => RoleSlug::Creator,
                'password' => '$2y$12$3rawY4Gd1gIBq8Y8ZGc5heGi3XRpPd6xpEtXexNPoLxmb0fdqHp0m',
                'is_active' => true,
            ],

            // 3. Akun User (Pengguna Biasa)
            [
                'name' => 'Pengguna Photobooth',
                'email' => 'user@seframe.id',
                'role' => RoleSlug::User,
                'password' => 'password123',
                'is_active' => true,
            ],
            [
                'name' => 'Demo User (Legacy/Dev)',
                'email' => 'user@example.com',
                'role' => RoleSlug::User,
                'password' => 'password123',
                'is_active' => true,
            ],
            [
                'name' => 'Zhidan Marties',
                'email' => 'user@gmail.com',
                'role' => RoleSlug::User,
                'password' => '$2y$12$PWxz08kY7GJSpj29RiUge.IKSkufEDRTfJMKZKCc4YrcGs0tBiwsm',
                'is_active' => true,
            ],
            [
                'name' => 'alex marquest',
                'email' => 'martieszhidan@gmail.com',
                'role' => RoleSlug::User,
                'password' => '$2y$12$5YFWFehipoJ1H2FufENXB.8tyPlyQUc/M4qw1XE58WQwrRIfESGAO',
                'is_active' => true,
            ],
            [
                'name' => 'zhidan maries',
                'email' => 'martieszhidan55@gmail.com',
                'role' => RoleSlug::User,
                'password' => '$2y$12$jIZQd8Uv8Dv7PINkNcdS0emxDKu6eLLQx8HfQX8P6KqcLRTEeubEy',
                'is_active' => true,
            ],
            [
                'name' => 'zhidan maries',
                'email' => 'martieszhidan5555@gmail.com',
                'role' => RoleSlug::User,
                'password' => '$2y$12$9lLE2WHKuA1eQRkg1adSROYBG/b97/1vssc.5oheiExw/Auuis..i',
                'is_active' => true,
            ],
            [
                'name' => 'zhidan maries',
                'email' => 'martieszhidan999@gmail.com',
                'role' => RoleSlug::User,
                'password' => '$2y$12$C2aPsRPgaTjRzdKmFe3xt.rb81jKKOzv3Rl2MqUB4wflGMXaBG49K',
                'is_active' => true,
            ],
        ];

        foreach ($accounts as $account) {
            User::updateOrCreate(
                ['email' => $account['email']],
                [
                    'name' => $account['name'],
                    'role_id' => Role::idOf($account['role']),
                    'password' => $account['password'],
                    'is_active' => $account['is_active'],
                ]
            );
        }

        // Data dummy untuk pengembangan lingkungan local
        if (app()->environment('local')) {
            // Pastikan minimal beberapa dummy user & creator jika belum ada
            if (User::where('role_id', Role::idOf(RoleSlug::User))->count() < 5) {
                User::factory()->count(5)->create();
            }
            if (User::where('role_id', Role::idOf(RoleSlug::Creator))->count() < 3) {
                User::factory()->count(2)->creator()->create();
            }
        }
    }
}
