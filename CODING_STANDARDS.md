# STANDAR KODING & ARSITEKTUR SISTEM (SEFRAME)

> **Dokumen Standar Pengembangan Perangkat Lunak**  
> Proyek: **SEFRAME Photobooth Platform**  
> Kerangka Kerja: **Laravel 11/12/13 (PHP 8.3+)**  
> Sistem Desain: **Brutalist / Minimalist Monochrome with Mint-Teal Accents** (`DESIGN.md`)  
> Terakhir Diperbarui: **Oktober 2026**

---

## DAFTAR ISI
1. [Prinsip Desain & Filosofi Arsitektur](#1-prinsip-desain--filosofi-arsitektur)
2. [Standar Reusable Component (Blade)](#2-standar-reusable-component-blade)
3. [Standar Database & Migrations](#3-standar-database--migrations)
4. [Standar Laravel Eloquent ORM](#4-standar-laravel-eloquent-orm)
5. [Standar Form & Validation (Form Request)](#5-standar-form--validation-form-request)
6. [Standar RBAC Dinamis (Dynamic Role & Permission)](#6-standar-rbac-dinamis-dynamic-role--permission)
7. [Checklist Kualitas Sebelum Commit / PR](#7-checklist-kualitas-sebelum-commit--pr)

---

## 1. PRINSIP DESAIN & FILOSOFI ARSITEKTUR

1. **Strict Typing & Type Hinting**: Selalu deklarasikan return type pada method dan parameter type pada fungsi PHP 8.3+.
2. **Keterpisahan Tanggung Jawab (Separation of Concerns)**:
   - **Controller**: Hanya menangani HTTP orchestration (request in -> call service/model -> response out).
   - **Form Request**: Menangani otorisasi hak akses dan validasi input.
   - **Model & Service**: Menangani logika bisnis, enkapsulasi query, dan relasi data.
   - **Blade Reusable Components**: Menangani rendering tampilan yang konsisten dan modular.
3. **Pencegahan Masalah Performa (Anti-N+1)**: Seluruh relasi yang dipanggil dalam iterasi wajib di-*eager load* menggunakan `$with`, `with()`, atau `load()`.
4. **Desain Brutalis Monokrom**: Sesuai panduan `DESIGN.md`, gunakan border hitam tajam (`border-black`), bayangan brutalist tegas (`shadow-[4px_4px_0px_#000000]`), tombol pill (`rounded-full`), dan aksen fungsional mint-teal (`#3cd9b3`).

---

## 2. STANDAR REUSABLE COMPONENT (BLADE)

Semua komponen antarmuka yang digunakan lebih dari satu kali **wajib** dibuat sebagai Blade Component di direktori `resources/views/components/`.

### 2.1 Katalog Komponen Inti yang Tersedia

| Komponen | File Blade | Contoh Pemanggilan | Deskripsi Singkat |
|---|---|---|---|
| **Button** | `components/button.blade.php` | `<x-button variant="primary" size="md">Simpan</x-button>` | Tombol pill brutalist (primary, secondary, danger, ghost). Otomatis menjadi `<a>` jika atribut `href` diisi. |
| **Input** | `components/input.blade.php` | `<x-input name="title" label="Nama Sesi" required />` | Input form lengkap dengan label, hint, feedback error `@error`, dan binding `old()`. |
| **Select** | `components/select.blade.php` | `<x-select name="role_id" label="Role" :options="$roles" />` | Dropdown kustom dengan ikon panah brutalist dan deteksi error. |
| **Checkbox** | `components/checkbox.blade.php` | `<x-checkbox name="permissions[]" value="1" label="Can View" />` | Kotak centang brutalist untuk formulir dan pengaturan matriks RBAC. |
| **Card** | `components/card.blade.php` | `<x-card title="Pengaturan Bilik" shadow="default">...</x-card>` | Kontainer kartu berbingkai hitam tegas, slot header, aksi, dan footer. |
| **Stat Card** | `components/stat-card.blade.php` | `<x-stat-card title="Total Foto" value="1,420" badge="+12%" />` | Kartu metrik analitik dashboard dengan indikator tren. |
| **Badge** | `components/badge.blade.php` | `<x-badge variant="mint">AKTIF</x-badge>` | Label status (pilihan varian: `mint`, `mono`, `danger`, `warning`, `dark`). |
| **Alert** | `components/alert.blade.php` | `<x-alert type="success">Data berhasil disimpan!</x-alert>` | Banner notifikasi dismissible (`success`, `error`, `warning`, `info`). |
| **Modal** | `components/modal.blade.php` | `<x-modal name="confirm-delete" title="Konfirmasi">...</x-modal>` | Modal dialog interaktif bertenaga Alpine.js dengan backdrop blur. |
| **RBAC Badge** | `components/rbac-badge.blade.php` | `<x-rbac-badge action="delete" :allowed="true" />` | Badge visual status hak akses: `can view`, `can read`, `can create`, `can update`, `can delete`. |

### 2.2 Aturan Menulis Komponen Baru
1. Gunakan `@props([...])` di bagian paling atas untuk mendefinisikan properti eksplisit beserta nilai defaultnya.
2. Selalu gunakan `{{ $attributes->merge(['class' => ...]) }}` agar kelas CSS tambahan dari pemanggil dapat digabungkan tanpa menimpa kelas dasar.
3. Gunakan slot bernama (named slots) seperti `{{ $header }}`, `{{ $actions }}`, `{{ $footer }}` untuk komponen kompleks.

#### Contoh Implementasi Komponen Standar:
```blade
{{-- resources/views/components/card.blade.php --}}
@props([
    'title' => null,
    'badge' => null,
    'shadow' => 'default',
])

<div {{ $attributes->merge(['class' => 'bg-white border border-black shadow-[4px_4px_0px_#000000] p-6']) }}>
    @if ($title)
        <div class="flex items-center justify-between border-b border-black pb-3 mb-4">
            <h3 class="font-sans font-semibold text-base text-black">{{ $title }}</h3>
            @if (isset($actions))
                <div>{{ $actions }}</div>
            @endif
        </div>
    @endif

    <div>
        {{ $slot }}
    </div>
</div>
```

---

## 3. STANDAR DATABASE & MIGRATIONS

### 3.1 Konvensi Penamaan
- **Nama Tabel**: Huruf kecil, bentuk jamak (*snake_case plural*), contoh: `roles`, `permissions`, `permission_role`, `photo_sessions`.
- **Primary Key**: Wajib menggunakan `$table->id()`.
- **Foreign Key**: Gunakan `$table->foreignId('singular_table_id')->constrained()->cascadeOnDelete()`.
- **Kolom Timestamp**: Wajib sertakan `$table->timestamps()`.

### 3.2 Indeksasi dan Batasan Panjang Karakter
- Jangan biarkan `string()` tanpa panjang spesifik jika ukuran data sudah diketahui.
- Berikan index pada kolom yang sering dicari atau difilter (seperti `status`, `slug`, `module`, `action`).
- Tentukan batasan unik komposit (*composite unique*) pada tabel pivot untuk mencegah duplikasi.

#### Contoh Standar Migration:
```php
<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('permissions', function (Blueprint $table) {
            $table->id();
            $table->string('name', 100);                    // Label human-readable
            $table->string('slug', 100)->unique();          // Kode unik akses
            $table->string('module', 50)->index();          // Grup fitur / modul
            $table->string('action', 50)->index();          // view, create, update, delete
            $table->string('description', 255)->nullable();
            $table->timestamps();
        });

        Schema::create('permission_role', function (Blueprint $table) {
            $table->id();
            $table->foreignId('role_id')->constrained('roles')->cascadeOnDelete();
            $table->foreignId('permission_id')->constrained('permissions')->cascadeOnDelete();
            $table->timestamps();

            // Mencegah duplikasi permission pada role yang sama
            $table->unique(['role_id', 'permission_id'], 'role_permission_unique');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('permission_role');
        Schema::dropIfExists('permissions');
    }
};
```

---

## 4. STANDAR LARAVEL ELOQUENT ORM

### 4.1 Aturan Model
1. **$fillable**: Wajib didefinisikan secara eksplisit. **DILARANG** menggunakan `$guarded = []`.
2. **$casts**: Gunakan metode modern `protected function casts(): array` (Laravel 11+).
3. **Return Type Relasi**: Wajib ditulis eksplisit (`: BelongsTo`, `: HasMany`, `: BelongsToMany`).
4. **Local Scopes**: Gunakan prefix `scope` dengan parameter type `Builder $query`.
5. **Eager Loading Default**: Gunakan `protected $with = [...]` untuk relasi yang selalu diperlukan agar tidak memicu query N+1.

#### Contoh Standar Model:
```php
<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;

class Permission extends Model
{
    use HasFactory;

    protected $fillable = [
        'name',
        'slug',
        'module',
        'action',
        'description',
    ];

    /**
     * Relasi ke Role (Many-to-Many).
     */
    public function roles(): BelongsToMany
    {
        return $this->belongsToMany(Role::class, 'permission_role')
            ->withTimestamps();
    }

    /**
     * Scope: Filter berdasarkan nama modul.
     */
    public function scopeByModule(Builder $query, string $module): Builder
    {
        return $query->where('module', $module);
    }

    /**
     * Scope: Filter berdasarkan aksi.
     */
    public function scopeByAction(Builder $query, string $action): Builder
    {
        return $query->where('action', $action);
    }
}
```

### 4.2 Transaksi Database (Atomic Multi-Write)
Setiap operasi penulisan yang melibatkan lebih dari 1 tabel harus dibungkus dengan `DB::transaction()`:
```php
use Illuminate\Support\Facades\DB;

DB::transaction(function () use ($validatedData, $role) {
    $role->update(['name' => $validatedData['name']]);
    $role->syncPermissions($validatedData['permissions'] ?? []);
});
```

---

## 5. STANDAR FORM & VALIDATION (FORM REQUEST)

**Aturan Emas**: Dilarang melakukan validasi `$request->validate([...])` langsung di controller untuk proses formulir utama. Gunakan kelas **Form Request** (`app/Http/Requests/`).

### 5.1 Anatomi Form Request Standar
Setiap Form Request harus memiliki 4 komponen:
1. `authorize()`: Hubungkan langsung ke RBAC dinamis (`$this->user()?->can(...)`).
2. `prepareForValidation()`: Sanitasi data input sebelum divalidasi (trimming, format lowercase).
3. `rules()`: Aturan validasi menggunakan format array modern.
4. `attributes()` & `messages()`: Label atribut berbahasa Indonesia yang bersahabat bagi pengguna.

#### Contoh Implementasi Form Request:
```php
<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class UpdateRolePermissionsRequest extends FormRequest
{
    /**
     * Otorisasi berbasis permission dinamis.
     */
    public function authorize(): bool
    {
        return $this->user()?->can('roles.assign_permissions') ?? false;
    }

    /**
     * Sanitasi awal.
     */
    protected function prepareForValidation(): void
    {
        // Contoh sanitasi jika diperlukan
    }

    /**
     * Aturan validasi.
     */
    public function rules(): array
    {
        return [
            'permissions'   => ['nullable', 'array'],
            'permissions.*' => ['integer', 'exists:permissions,id'],
        ];
    }

    /**
     * Nama atribut bersahabat.
     */
    public function attributes(): array
    {
        return [
            'permissions'   => 'Daftar Hak Akses',
            'permissions.*' => 'Hak Akses Pilihan',
        ];
    }

    /**
     * Pesan error kustom.
     */
    public function messages(): array
    {
        return [
            'permissions.*.exists' => 'Salah satu :attribute yang dipilih tidak valid dalam sistem.',
        ];
    }
}
```

### 5.2 Standar Form di Blade View
Setiap form di blade wajib:
- Menyertakan token `@csrf`.
- Menyertakan spoofing metode `@method('PUT')` atau `@method('DELETE')` untuk mutasi non-POST.
- Menggunakan komponen reusable `<x-input>`, `<x-select>`, `<x-checkbox>`, dan `<x-button>`.

```blade
<form method="POST" action="{{ route('admin.roles.permissions.update', $role) }}">
    @csrf
    @method('PUT')

    <x-card title="Konfigurasi Hak Akses Role: {{ $role->name }}">
        <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
            @foreach ($permissions as $permission)
                <x-checkbox 
                    name="permissions[]" 
                    value="{{ $permission->id }}" 
                    :checked="$role->hasPermissionTo($permission)"
                    :label="$permission->name"
                    :description="$permission->description"
                />
            @endforeach
        </div>

        <x-slot:footer>
            <div class="flex justify-end gap-3">
                <x-button variant="secondary" href="{{ route('admin.dashboard') }}">Batal</x-button>
                <x-button type="submit" variant="primary">Simpan Hak Akses</x-button>
            </div>
        </x-slot:footer>
    </x-card>
</form>
```

---

## 6. STANDAR RBAC DINAMIS (DYNAMIC ROLE & PERMISSION)

Sistem RBAC pada SEFRAME didesain **sepenuhnya dinamis** dan terhubung langsung ke mesin otorisasi inti Laravel (`Illuminate\Support\Facades\Gate`). Hak akses dapat diubah langsung dari database tanpa perlu mengubah kode sumber.

### 6.1 Format Slug Permission
Semua hak akses mengikuti konvensi penamaan:
$$\text{\{module\}}.\text{\{action\}}$$

Contoh format:
- `photos.view` (Can View)
- `photos.create` (Can Create)
- `photos.update` (Can Update)
- `photos.delete` (Can Delete)
- `photos.download` (Custom Action / Others)
- `templates.publish` (Custom Action / Others)
- `reports.export` (Custom Action / Others)

---

### 6.2 Helper Dinamis pada Model User
Model `User` (`app/Models/User.php`) telah dilengkapi dengan method dinamis yang intuitif:

```php
// 1. Cek Permission Dasar (Slug)
$user->hasPermission('photos.view');       // true / false
$user->hasAnyPermission('photos.view', 'photos.create');
$user->hasAllPermissions('photos.view', 'photos.delete');

// 2. Helper Dinamis Per-Aksi (can view, can read, can create, can update, can delete)
$user->canView('photos');                  // memeriksa 'photos.view'
$user->canRead('photos');                  // alias dari canView()
$user->canCreate('templates');             // memeriksa 'templates.create'
$user->canUpdate('users');                 // memeriksa 'users.update'
$user->canDelete('photos');                // memeriksa 'photos.delete'

// 3. Helper Dinamis untuk Tindakan Kustom (and others)
$user->canDo('export', 'reports');         // memeriksa 'reports.export'
$user->canDo('publish', 'templates');      // memeriksa 'templates.publish'
```

---

### 6.3 Integrasi Laravel Gate (AppServiceProvider)
Pada `app/Providers/AppServiceProvider.php`, otorisasi diintegrasikan ke Gate Laravel:

```php
// 1. Bypass Superadmin (Superadmin otomatis diizinkan untuk semua kemampuan)
Gate::before(function (User $user, string $ability) {
    if ($user->hasRole('superadmin')) {
        return true;
    }
    return null;
});

// 2. Evaluasi Gate secara otomatis ke tabel permissions dinamis
Gate::after(function (User $user, string $ability, ?bool $result) {
    if ($result !== null) {
        return $result;
    }
    return $user->hasPermission($ability);
});
```

---

### 6.4 Cara Menggunakan di Seluruh Layer Proyek

#### A. Di Dalam Blade Views
Gunakan direktif bawaan Laravel `@can` dan `@cannot`:
```blade
{{-- Cek izin melihat --}}
@can('photos.view')
    <a href="{{ route('photos.index') }}">Galeri Foto</a>
@endcan

{{-- Cek izin menghapus --}}
@can('photos.delete')
    <x-button variant="danger" size="sm" type="submit">Hapus Foto</x-button>
@else
    <span class="text-neutral-400 text-xs italic">Akses hapus dikunci</span>
@endcan

{{-- Menampilkan status visual dengan komponen rbac-badge --}}
<div class="flex gap-2">
    <x-rbac-badge action="view" :allowed="auth()->user()->canView('photos')" />
    <x-rbac-badge action="update" :allowed="auth()->user()->canUpdate('photos')" />
    <x-rbac-badge action="delete" :allowed="auth()->user()->canDelete('photos')" />
</div>
```

#### B. Di Dalam Controller
Gunakan `$this->authorize()` atau `Gate::authorize()`:
```php
public function destroy(Photo $photo)
{
    // Melempar HTTP 403 Forbidden otomatis jika tidak diizinkan
    $this->authorize('photos.delete');

    $photo->delete();

    return back()->with('success', 'Foto berhasil dihapus.');
}
```

#### C. Di Dalam Route (Routing Middleware)
Gunakan middleware `can:` atau `permission:`:
```php
use Illuminate\Support\Facades\Route;

// Menggunakan middleware permission khusus
Route::get('/photos', [PhotoController::class, 'index'])
    ->middleware('permission:photos.view');

// Menggunakan built-in can middleware Laravel
Route::delete('/photos/{photo}', [PhotoController::class, 'destroy'])
    ->middleware('can:photos.delete');
```

---

### 6.5 Cara Mengatur Permission Role Secara Dinamis (Admin/Code)
Role model (`app/Models/Role.php`) memiliki method untuk mutasi permission dinamis:

```php
$creatorRole = Role::where('slug', 'creator')->first();

// 1. Memberikan hak akses baru
$creatorRole->givePermissionTo('photos.download', 'templates.publish');

// 2. Mencabut hak akses
$creatorRole->revokePermissionTo('photos.delete');

// 3. Sinkronisasi penuh (mengganti semua akses dengan daftar baru)
$creatorRole->syncPermissions([
    'photos.view',
    'photos.create',
    'templates.view',
    'templates.create',
]);
```

---

## 7. CHECKLIST KUALITAS SEBELUM COMMIT / PR

Sebelum melakukan commit atau push kode, pastikan:

- [ ] **Komponen UI**: Menggunakan komponen di `resources/views/components/`, bukan menulis ulang HTML raw berulang kali.
- [ ] **Validasi Form**: Dibuat menggunakan kelas `FormRequest` khusus dengan otorisasi Gate yang tepat.
- [ ] **Query Database**: Tidak ada query looping N+1 (periksa eager load `$with` atau `with()`).
- [ ] **RBAC Protection**: Setiap rute manipulasi data diproteksi oleh permission (`can view`, `can create`, `can update`, `can delete`).
- [ ] **Strict Typing**: Setiap fungsi baru memiliki deklarasi tipe parameter dan return type.
- [ ] **Gaya Tampilan**: Mengikuti panduan brutalist monokrom `DESIGN.md` (border hitam, pill buttons, mint accent).
- [ ] **Format Kode**: Jalankan `vendor/bin/pint` untuk menjaga standar penulisan PSR-12 / Laravel Pint.

---
*SEFRAME Engineering Standards &bull; Peer-to-Peer Encrypted Photobooth Platform*
