<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        // Urutan penting: role dulu, baru user
        $this->call([
            RoleSeeder::class,
            UserSeeder::class,
        ]);
    }
}