# Task List PBL-SEFRAME (Sprint 1 - Base Architecture & Standardisation)

Status Default: `need-review`

---

## TASK 1: Dynamic RBAC & Permission Matrix Engine

- **Status**: `need-review`
- **Module**: Security & Access Control
- **Objective**: Membangun fondasi sistem otorisasi Role-Based Access Control (RBAC) dinamis berbasis database, di mana setiap role memiliki kumpulan permission granular per module dan action.
- **Description Task**:
  Menggantikan otorisasi statis (hardcoded) dengan skema dynamic permissions. Menyediakan tabel `permissions` dan pivot `permission_role`, mengimplementasikan model `Permission`, memperbarui model `Role` dan `User` dengan helper method relasi (`givePermissionTo`, `syncPermissions`, `hasPermission`), serta membuat middleware `EnsureUserHasPermission` (`permission:{slug}`) yang terintegrasi pada route Laravel.
- **Kebutuhan / Prerequisites**:
  - Migration database tabel `roles` dan `users` existing.
  - Skema slug permission terstandarisasi (`{module}.{action}`, contoh: `frames.create`, `users.manage`).
- **Deliverables**:
  - Migration: `database/migrations/0001_01_01_000003_create_permissions_table.php`
  - Models: `app/Models/Permission.php`, `app/Models/Role.php`, `app/Models/User.php`
  - Middleware: `app/Http/Middleware/EnsureUserHasPermission.php` (alias `permission`)
  - Seeder: `database/seeders/PermissionSeeder.php` & `database/seeders/DatabaseSeeder.php`
  - Unit/Feature Test: `tests/Feature/DynamicRbacTest.php`
- **Acceptance Criteria**:
  - User dengan role terkait hanya dapat mengakses endpoint jika permission terdaftar di database.
  - Superadmin memiliki bypass atau full matrix default.
  - Relasi cascade delete berjalan ketika role atau permission dihapus.

---

## TASK 2: Creator Frame Management - Backend CRUD & Validation

- **Status**: `need-review`
- **Module**: Frame Management (Creator)
- **Objective**: Menyediakan API dan controller resource lengkap untuk Creator mengunggah, mengedit, menghapus, dan mengonfigurasi layout frame photobooth.
- **Description Task**:
  Membuat migration tabel `frames` dengan atribut lengkap (slug unik, aspect ratio, overlay path, layout configuration koordinat slot JSON, price points, status aktif). Menyediakan controller `FrameController` dengan method `index`, `create`, `store`, `show`, `edit`, `update`, `destroy` yang terlindungi middleware permission dan kepemilikan (ownership check). Validasi input menggunakan dedicated Form Requests.
- **Kebutuhan / Prerequisites**:
  - Storage disk configured (local/public storage untuk file PNG overlay & preview).
  - Model `User` relasi `hasMany(Frame::class)`.
  - Dynamic RBAC aktif untuk permission `frames.create`, `frames.update`, `frames.delete`.
- **Deliverables**:
  - Migration: `database/migrations/2026_10_15_000001_create_frames_table.php`
  - Model: `app/Models/Frame.php` (casting `layout_config` ke JSON array, scopes active/creator)
  - Controller: `app/Http/Controllers/Creator/FrameController.php`
  - Form Requests: `app/Http/Requests/Creator/StoreFrameRequest.php`, `app/Http/Requests/Creator/UpdateFrameRequest.php`
  - Seeder: `database/seeders/FrameSeeder.php`
  - Feature Test: `tests/Feature/CreatorFrameTest.php`
- **Acceptance Criteria**:
  - Creator hanya dapat mengedit dan menghapus frame miliknya sendiri.
  - Upload file overlay tervalidasi PNG dengan ukuran maksimal 4MB.
  - `layout_config` tervalidasi berupa struktur array koordinat (`x`, `y`, `width`, `height`).

---

## TASK 3: Interactive Visual Canvas Slot Editor & Frame Views

- **Status**: `need-review`
- **Module**: Frontend Creator UI
- **Objective**: Menyediakan antarmuka visual interaktif berbasis HTML5 Canvas / Javascript agar Creator dapat melihat preview overlay dan mengatur posisi slot foto secara presisi.
- **Description Task**:
  Mengembangkan halaman Blade views untuk modul Creator Frames:
  1. `index.blade.php`: Katalog frame creator dengan filter status, statistik, grid card responsive.
  2. `create.blade.php`: Visual editor dengan drag/coordinate picker slot foto di atas overlay canvas, aspect ratio switcher (`1:3`, `2:3`, `1:1`), live preview.
  3. `edit.blade.php`: Pengubahan metadata dan kalibrasi ulang layout slot foto existing.
  4. `show.blade.php`: Detail frame, inspeksi slot, unduh aset, dan status toggle.
- **Kebutuhan / Prerequisites**:
  - Asset pipeline Vite / CSS App styles.
  - Reusable components (`x-card`, `x-button`, `x-badge`, `x-input`, `x-select`).
- **Deliverables**:
  - `resources/views/creator/frames/index.blade.php`
  - `resources/views/creator/frames/create.blade.php`
  - `resources/views/creator/frames/edit.blade.php`
  - `resources/views/creator/frames/show.blade.php`
- **Acceptance Criteria**:
  - Creator dapat mengunggah file frame dan melihat pratinjau langsung di layar.
  - Posisi slot koordinat otomatis terisi ke form field tersembunyi/JSON payload saat disubmit.
  - Desain responsif di desktop maupun tablet.

---

## TASK 4: Reusable Blade Component Library & Design System

- **Status**: `need-review`
- **Module**: Design System & UI Components
- **Objective**: Membangun pustaka komponen antarmuka yang konsisten, modern, berestetika tinggi (glassmorphism, micro-interactions) tanpa ketergantungan utility CSS yang berantakan.
- **Description Task**:
  Mengembangkan 10+ komponen Blade reusable dengan props dinamis, slot transparan, penanganan error validasi otomatis, dan varian styling:
  - `x-alert`: Notifikasi alert dinamis (success, error, warning, info) + tombol close.
  - `x-badge`: Status tag warna-warni (primary, success, danger, warning).
  - `x-button`: Tombol serbaguna (primary, secondary, danger, ghost, loading state).
  - `x-card`: Container card dengan gaya glassmorphism dan header/footer slot.
  - `x-checkbox`: Input toggle kustom dengan label & error message.
  - `x-input`: Textbox terintegrasi floating label, prefix/suffix ikon, dan error indicator.
  - `x-modal`: Accessible modal dialog dengan backdrop blur dan event listener keyboard escape.
  - `x-rbac-badge`: Badge khusus indikator role/permission pada tabel matriks.
  - `x-select`: Dropdown select yang kompatibel dengan old value dan options list.
  - `x-stat-card`: Kartu metrik KPI dashboard dengan indikator persentase kenaikan/penurunan.
- **Kebutuhan / Prerequisites**:
  - Standarisasi warna & CSS variables di `resources/css/app.css` & `resources/views/partials/styles.blade.php`.
- **Deliverables**:
  - `resources/views/components/*.blade.php` (10 files)
  - `resources/css/app.css` & `resources/views/partials/styles.blade.php`
- **Acceptance Criteria**:
  - Komponen dapat digunakan di seluruh Blade views dengan sintaks `<x-name ... />`.
  - Kesalahan validasi Laravel (`$errors->has(...)`) otomatis menampilkan border merah dan pesan error di bawah input.

---

## TASK 5: Auth View Refactoring & Role-Based Dashboard Modernization

- **Status**: `need-review`
- **Module**: Authentication & User Portals
- **Objective**: Menyatukan tampilan autentikasi dan dashboard role (Admin, Creator, Customer) agar sesuai dengan standar visual design system baru.
- **Description Task**:
  Merevisi form autentikasi (Login, Register, Forgot Password, Reset Password) menggunakan komponen form baru (`x-input`, `x-button`, `x-card`). Memperbarui dashboard ketiga role:
  - Admin Dashboard: Ringkasan statistik pengguna, visual RBAC control panel, dan quick actions.
  - Creator Dashboard: Statistik performa frame, shortcut pembuatan frame baru, dan review slot.
  - User / Customer Dashboard: Galeri foto photobooth, bookmark frame favorit, dan session photobooth launcher.
- **Kebutuhan / Prerequisites**:
  - Session driver & authentication controller Laravel.
  - Layout master: `resources/views/layouts/app.blade.php` & `resources/views/layouts/guest.blade.php`.
- **Deliverables**:
  - `resources/views/auth/login.blade.php`
  - `resources/views/auth/register.blade.php`
  - `resources/views/auth/forgot-password.blade.php`
  - `resources/views/auth/reset-password.blade.php`
  - `resources/views/admin/dashboard.blade.php`
  - `resources/views/creator/dashboard.blade.php`
  - `resources/views/user/dashboard.blade.php`
- **Acceptance Criteria**:
  - Pengguna dialihkan ke dashboard yang tepat sesuai perannya setelah login.
  - Form autentikasi responsif dan bebas glitch layout.

---

## TASK 6: Architecture Standardization, Business Rules & Testing Documentation

- **Status**: `need-review`
- **Module**: Architecture & QA
- **Objective**: Menetapkan aturan bisnis tertulis, standar koding tim, aturan Boost/AI, dan pengujian otomatis (automated test suites) untuk menjaga kualitas codebase.
- **Description Task**:
  Menyusun dokumentasi aturan bisnis lengkap (`BUSINESS_RULES.md`) mencakup alur kredit, batas dimensi frame, aturan multi-role. Menyusun standar penulisan kode (`CODING_STANDARDS.md`) sesuai PHP 8.3 & Laravel 11. Menyiapkan panduan Boost / Agent skill rules. Memastikan seluruh Feature Test (`DynamicRbacTest`, `CreatorFrameTest`, `AuthFlowTest`) lulus tanpa kegagalan.
- **Kebutuhan / Prerequisites**:
  - PHPUnit / Pest runner terpasang di vendor.
- **Deliverables**:
  - `BUSINESS_RULES.md`
  - `CODING_STANDARDS.md`
  - `AGENTS.md` (Update Boost rules & project conventions)
  - `.agents/skills/*` (Skills definitions & reference checklists)
  - `tests/Feature/CreatorFrameTest.php`
  - `tests/Feature/DynamicRbacTest.php`
- **Acceptance Criteria**:
  - `vendor/bin/phpunit` atau `php artisan test` berjalan dengan status passing (hijau).
  - Dokumentasi dijadikan acuan oleh seluruh tim developer.
