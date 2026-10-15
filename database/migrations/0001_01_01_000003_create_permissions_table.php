<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        // 1. Tabel Permissions (Definisi Hak Akses Dinamis)
        Schema::create('permissions', function (Blueprint $table) {
            $table->id();
            $table->string('name', 100);                    // e.g. "Lihat Foto", "Hapus Template"
            $table->string('slug', 100)->unique();           // e.g. "photos.view", "templates.delete"
            $table->string('module', 50)->index();          // e.g. "photos", "templates", "users"
            $table->string('action', 50)->index();          // e.g. "view", "create", "update", "delete", "export"
            $table->string('description', 255)->nullable(); // Keterangan opsional
            $table->timestamps();
        });

        // 2. Tabel Pivot Role - Permission (Matriks Hak Akses per Role)
        Schema::create('permission_role', function (Blueprint $table) {
            $table->id();
            $table->foreignId('role_id')->constrained('roles')->cascadeOnDelete();
            $table->foreignId('permission_id')->constrained('permissions')->cascadeOnDelete();
            $table->timestamps();

            $table->unique(['role_id', 'permission_id'], 'role_permission_unique');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('permission_role');
        Schema::dropIfExists('permissions');
    }
};
