<?php

namespace Database\Seeders;

use App\Models\Permission;
use App\Models\Role;
use Illuminate\Database\Seeder;

class PermissionSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        // Definisi permission berdasarkan modul dan aksi (can view, can read, can create, can update, can delete, and others)
        $matrix = [
            'photos' => [
                'name' => 'Bilik Foto & Galeri',
                'actions' => [
                    'view' => 'Melihat galeri dan foto session',
                    'create' => 'Membuat / mengambil sesi foto baru',
                    'update' => 'Mengubah metadata & filter foto',
                    'delete' => 'Menghapus arsip foto photobooth',
                    'download' => 'Mengunduh strip foto beresolusi tinggi',
                ],
            ],
            'templates' => [
                'name' => 'Koleksi Templat Frame',
                'actions' => [
                    'view' => 'Melihat katalog templat frame',
                    'create' => 'Merancang templat kustom baru',
                    'update' => 'Mengedit layout & asset templat',
                    'delete' => 'Menghapus templat dari katalog',
                    'publish' => 'Mempublikasikan templat untuk umum',
                ],
            ],
            'packages' => [
                'name' => 'Paket Kuota & Sesi',
                'actions' => [
                    'view' => 'Melihat daftar paket photobooth',
                    'create' => 'Membuat paket kuota baru',
                    'update' => 'Mengubah harga dan kuota paket',
                    'delete' => 'Menghapus paket kuota',
                ],
            ],
            'users' => [
                'name' => 'Manajemen Pengguna',
                'actions' => [
                    'view' => 'Melihat daftar seluruh pengguna',
                    'create' => 'Menambahkan user baru secara manual',
                    'update' => 'Mengubah profil, status, atau role user',
                    'delete' => 'Menghapus akun user dari sistem',
                ],
            ],
            'roles' => [
                'name' => 'Hak Akses & Role (RBAC)',
                'actions' => [
                    'view' => 'Melihat daftar role & permission',
                    'update' => 'Mengubah konfigurasi permission role',
                    'assign_permissions' => 'Menetapkan permission dinamis ke role',
                ],
            ],
            'reports' => [
                'name' => 'Laporan & Analitik',
                'actions' => [
                    'view' => 'Melihat ringkasan statistik photobooth',
                    'export' => 'Mengekspor laporan ke format CSV / PDF',
                ],
            ],
        ];

        // 1. Insert permissions ke database
        foreach ($matrix as $module => $data) {
            foreach ($data['actions'] as $action => $desc) {
                $slug = "{$module}.{$action}";
                $labelAction = ucfirst($action);
                $name = "{$labelAction} {$data['name']}";

                Permission::updateOrCreate(
                    ['slug' => $slug],
                    [
                        'name' => $name,
                        'module' => $module,
                        'action' => $action,
                        'description' => $desc,
                    ]
                );
            }
        }

        // 2. Hubungkan ke Role default (Superadmin, Creator, User)
        $superadmin = Role::where('slug', 'superadmin')->first();
        if ($superadmin) {
            // Superadmin memiliki SEMUA permissions
            $allPermissions = Permission::all();
            $superadmin->permissions()->sync($allPermissions->pluck('id'));
        }

        $creator = Role::where('slug', 'creator')->first();
        if ($creator) {
            // Creator memiliki akses penuh ke photos, templates, dan view reports
            $creatorPermissions = Permission::where(function ($q) {
                $q->whereIn('module', ['photos', 'templates'])
                    ->orWhere('slug', 'reports.view')
                    ->orWhere('slug', 'packages.view');
            })->pluck('id');

            $creator->permissions()->sync($creatorPermissions);
        }

        $user = Role::where('slug', 'user')->first();
        if ($user) {
            // Regular user hanya can view / create photo session mereka, unduh, dan lihat katalog
            $userPermissions = Permission::whereIn('slug', [
                'photos.view',
                'photos.create',
                'photos.download',
                'templates.view',
                'packages.view',
            ])->pluck('id');

            $user->permissions()->sync($userPermissions);
        }
    }
}
