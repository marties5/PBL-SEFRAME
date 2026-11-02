<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        // Urutan: role, permission, user, frame
        $this->call([
            RoleSeeder::class,
            PermissionSeeder::class,
            UserSeeder::class,
            TokenRateSeeder::class,
            FrameSeeder::class,
            PhotoSessionSeeder::class,
        ]);
    }
}
