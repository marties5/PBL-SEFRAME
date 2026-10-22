# Granular Task List - PBL-SEFRAME (Fact-Based Implementation)

Dokumen ini memuat rincian task kecil (micro-tasks) berbasis fakta kode yang telah diimplementasikan pada aplikasi PBL-SEFRAME hingga commit `ab00906`. Setiap task disusun berdasarkan scope fitur dan halaman yang dibangun.

---

## 1. FITUR: Landing Page & Public Discovery

### TASK 1.1: Pembuatan Landing Page Hero & Value Proposition
- **Judul**: Implementasi Hero Section & Navigasi Publik Landing Page
- **Halaman Terkait**: `resources/views/welcome.blade.php`
- **Objective**: Menyediakan gerbang awal bagi pengunjung untuk memahami platform photobooth & marketplace frame dengan navigasi autentikasi yang adaptif.
- **Description Task**:
  Membangun tampilan hero section dengan heading dinamis, deskripsi platform, tombol CTA (Call To Action) ke alur registrasi, serta navbar responsif yang otomatis mendeteksi apakah pengunjung sudah login (mengarahkan ke dashboard sesuai role) atau belum (menampilkan tombol Login & Register).
- **Kebutuhan Task**: Layout CSS modern, assets SVG logo/ikon, helper `auth()->check()`.
- **Deliverables**: [resources/views/welcome.blade.php](file:///d:/PBL-SEFRAME/resources/views/welcome.blade.php) (Hero & Navbar section).
- **Acceptance Criteria**: Pengunjung yang belum login melihat tombol CTA registrasi; pengguna yang sudah login diarahkan ke dashboard masing-masing.

### TASK 1.2: Pembuatan Showcase Frame Populer & Fitur Unggulan
- **Judul**: Implementasi Showcase Frame & Seksi Fitur Platform
- **Halaman Terkait**: `resources/views/welcome.blade.php`
- **Objective**: Menampilkan preview frame photobooth dan keunggulan platform (multi-ratio, custom slot, cloud sync) kepada calon pengguna dan creator.
- **Description Task**:
  Menyusun grid interaktif berisi showcase frame pilihan dengan tag aspek rasio (`1:3 Strip`, `2:3 4R`, `1:1 Square`), kartu keunggulan photobooth, serta footer informasi hak cipta dan navigasi dasar.
- **Kebutuhan Task**: CSS grid layout responsif, komponen kartu (`x-card`).
- **Deliverables**: [resources/views/welcome.blade.php](file:///d:/PBL-SEFRAME/resources/views/welcome.blade.php) (Showcase & Feature cards).
- **Acceptance Criteria**: Grid tampil rapi di mobile dan desktop tanpa overflow horizontal.

---

## 2. FITUR: Autentikasi & Reset Password

### TASK 2.1: Refactoring Tampilan Halaman Login
- **Judul**: Pembuatan Form Login Modern dengan Validasi Feedback
- **Halaman Terkait**: `resources/views/auth/login.blade.php`
- **Objective**: Menyediakan antarmuka login yang aman, responsif, dan memberikan feedback kesalahan secara instan.
- **Description Task**:
  Mengintegrasikan komponen `x-input` untuk email dan password, checkbox 'Remember Me' (`x-checkbox`), tautan navigasi ke registrasi dan 'Lupa Password', serta menampilkan pesan error validasi credential dari session error Laravel.
- **Kebutuhan Task**: `x-card`, `x-input`, `x-checkbox`, `x-button`, route `login`.
- **Deliverables**: [resources/views/auth/login.blade.php](file:///d:/PBL-SEFRAME/resources/views/auth/login.blade.php)
- **Acceptance Criteria**: Input tervalidasi, feedback error muncul tepat di bawah input field yang bermasalah, tombol submit menampilkan status interaktif.

### TASK 2.2: Refactoring Tampilan Halaman Registrasi Pengguna
- **Judul**: Implementasi Form Registrasi dengan Pilihan Role Awal
- **Halaman Terkait**: `resources/views/auth/register.blade.php`
- **Objective**: Memfasilitasi pendaftaran akun baru dengan pemilihan role (`customer` vs `creator`) secara transparan.
- **Description Task**:
  Menyusun form registrasi dengan input nama lengkap, email, password, konfirmasi password, serta dropdown atau radio pilihan jenis akun (Customer atau Creator) yang otomatis terikat dengan validasi backend `RegisterRequest`.
- **Kebutuhan Task**: Form Request `RegisterRequest`, role slug `RoleSlug::CUSTOMER` & `RoleSlug::CREATOR`.
- **Deliverables**: [resources/views/auth/register.blade.php](file:///d:/PBL-SEFRAME/resources/views/auth/register.blade.php)
- **Acceptance Criteria**: Pengguna baru otomatis tersimpan dengan `role_id` yang sesuai dan dialihkan ke dashboard yang tepat.

### TASK 2.3: Pembuatan Halaman Lupa Password (Password Request)
- **Judul**: Implementasi Halaman Permintaan Reset Password
- **Halaman Terkait**: `resources/views/auth/forgot-password.blade.php`
- **Objective**: Menyediakan form permintaan pengiriman tautan pemulihan kata sandi ke email pengguna.
- **Description Task**:
  Mengembangkan form input email dengan pesan status session (`status`) sukses pengiriman tautan dan error handling jika email tidak ditemukan di database.
- **Kebutuhan Task**: `x-alert`, `x-input`, `x-button`, `ForgotPasswordController`.
- **Deliverables**: [resources/views/auth/forgot-password.blade.php](file:///d:/PBL-SEFRAME/resources/views/auth/forgot-password.blade.php)
- **Acceptance Criteria**: Muncul notifikasi hijau (`x-alert` success) ketika link reset berhasil digenerate.

### TASK 2.4: Pembuatan Halaman Konfirmasi Reset Password
- **Judul**: Implementasi Form Input Password Baru dengan Validasi Token
- **Halaman Terkait**: `resources/views/auth/reset-password.blade.php`
- **Objective**: Menyediakan form pengisian kata sandi baru yang aman menggunakan token verifikasi.
- **Description Task**:
  Menyusun form dengan token tersembunyi (`token`), email terisi otomatis/readonly, input password baru, dan konfirmasi password baru disertai penanganan error kompleksitas password.
- **Kebutuhan Task**: `ResetPasswordRequest`, `PasswordResetService`.
- **Deliverables**: [resources/views/auth/reset-password.blade.php](file:///d:/PBL-SEFRAME/resources/views/auth/reset-password.blade.php)
- **Acceptance Criteria**: Password berhasil diperbarui dan user diarahkan kembali ke login dengan notifikasi sukses.

---

## 3. FITUR: Master Layouts & Styling Architecture

### TASK 3.1: Pembuatan Master Layout Authenticated (`app.blade.php`)
- **Judul**: Implementasi Master Layout Dashboard dengan Sidebar & Header Dinamis
- **Halaman Terkait**: `resources/views/layouts/app.blade.php`
- **Objective**: Menyediakan struktur kerangka terpadu untuk semua halaman portal yang memerlukan autentikasi.
- **Description Task**:
  Menyusun sidebar navigasi adaptif per role, navbar atas berisi info profile user aktif, tombol logout berbasis form POST aman, container flash alert global, dan area injeksi script/styles.
- **Kebutuhan Task**: Session auth user, RBAC helpers, Blade slot `$slot`.
- **Deliverables**: [resources/views/layouts/app.blade.php](file:///d:/PBL-SEFRAME/resources/views/layouts/app.blade.php)
- **Acceptance Criteria**: Tampilan sidebar dan menu navigasi secara dinamis menyesuaikan role user yang sedang aktif.

### TASK 3.2: Pembuatan Master Layout Guest (`guest.blade.php`)
- **Judul**: Implementasi Layout Khusus Halaman Auth & Tamu
- **Halaman Terkait**: `resources/views/layouts/guest.blade.php`
- **Objective**: Memberikan tata letak minimalis terpusat dengan efek latar belakang modern untuk halaman login/register.
- **Description Task**:
  Mengonfigurasi wrapper terpusat (center aligned) dengan efek background visual, kartu auth glassmorphism, dan branding logo PBL-SEFRAME.
- **Kebutuhan Task**: CSS tokens backdrop blur.
- **Deliverables**: [resources/views/layouts/guest.blade.php](file:///d:/PBL-SEFRAME/resources/views/layouts/guest.blade.php)
- **Acceptance Criteria**: Kartu form berada persis di tengah viewport pada layar berbagai resolusi.

### TASK 3.3: Standarisasi CSS Variables & Glassmorphism Design Tokens
- **Judul**: Penyusunan Theme Variables & Utility Styles Global
- **Halaman Terkait**: `resources/css/app.css` & `resources/views/partials/styles.blade.php`
- **Objective**: Menetapkan variabel CSS untuk warna, radius sudut, shadow, blur, dan typografi konsisten.
- **Description Task**:
  Menuliskan rule CSS untuk tema gelap/modern (`--bg-primary`, `--accent-primary`, `--glass-bg`, `--border-glow`), animasi transisi interaktif, scrollbar kustom, serta responsive break points.
- **Kebutuhan Task**: Vanilla CSS tanpa ketergantungan utility framework berlebih.
- **Deliverables**: [resources/css/app.css](file:///d:/PBL-SEFRAME/resources/css/app.css), [resources/views/partials/styles.blade.php](file:///d:/PBL-SEFRAME/resources/views/partials/styles.blade.php)
- **Acceptance Criteria**: Perubahan token warna pada satu tempat otomatis merefleksikan seluruh halaman aplikasi.

---

## 4. FITUR: Reusable Blade Component Library

### TASK 4.1: Komponen Input Field Terintegrasi Validasi (`x-input`)
- **Judul**: Pembuatan Komponen Form Input Serbaguna
- **Halaman Terkait**: `resources/views/components/input.blade.php`
- **Objective**: Mengeliminasi boilerplate kode input form dengan integrasi otomatis label, error validation, dan styling.
- **Description Task**:
  Menyusun Blade component yang menerima attributes `name`, `type`, `label`, `placeholder`, `required`, dan otomatis mendeteksi `$errors->first($name)` untuk memberikan styling merah dan pesan feedback di bawah input.
- **Deliverables**: [resources/views/components/input.blade.php](file:///d:/PBL-SEFRAME/resources/views/components/input.blade.php)

### TASK 4.2: Komponen Tombol Aksi Dinamis (`x-button`)
- **Judul**: Pembuatan Komponen Button dengan Ragam Varian & Ukuran
- **Halaman Terkait**: `resources/views/components/button.blade.php`
- **Objective**: Menyediakan komponen tombol standar dengan konsistensi hover, active, dan status disabled.
- **Description Task**:
  Membuat komponen tombol yang mendukung varian (`primary`, `secondary`, `danger`, `ghost`) serta ukuran (`sm`, `md`, `lg`) dengan efek transisi micro-animation.
- **Deliverables**: [resources/views/components/button.blade.php](file:///d:/PBL-SEFRAME/resources/views/components/button.blade.php)

### TASK 4.3: Komponen Kartu Kontainer Glassmorphism (`x-card`)
- **Judul**: Pembuatan Komponen Card dengan Header & Footer Slot
- **Halaman Terkait**: `resources/views/components/card.blade.php`
- **Objective**: Menjadi kontainer visual utama di seluruh halaman portal dengan gaya modern.
- **Description Task**:
  Membangun komponen pembungkus dengan styling glassmorphism, border glow tipis, slot judul opsional, dan slot aksi footer.
- **Deliverables**: [resources/views/components/card.blade.php](file:///d:/PBL-SEFRAME/resources/views/components/card.blade.php)

### TASK 4.4: Komponen Notifikasi Alert Dinamis (`x-alert`)
- **Judul**: Pembuatan Komponen Alert Flash Message
- **Halaman Terkait**: `resources/views/components/alert.blade.php`
- **Objective**: Memberikan notifikasi feedback sukses, peringatan, maupun error kepada pengguna secara atraktif.
- **Description Task**:
  Menyusun komponen alert dengan varian warna (success hijau, error merah, warning kuning, info biru) dilengkapi tombol dismiss (tutup) menggunakan JavaScript vanilla.
- **Deliverables**: [resources/views/components/alert.blade.php](file:///d:/PBL-SEFRAME/resources/views/components/alert.blade.php)

### TASK 4.5: Komponen Metrik Statistik Dashboard (`x-stat-card`)
- **Judul**: Pembuatan Komponen Kartu Metrik KPI Dashboard
- **Halaman Terkait**: `resources/views/components/stat-card.blade.php`
- **Objective**: Menampilkan angka statistik utama (total pengguna, total frame, views) secara visual ringkas dan elegan.
- **Description Task**:
  Menyusun kartu metrik yang menerima judul metrik, angka statistik, ikon pendukung, dan badge tren persentase peningkatan/penurunan.
- **Deliverables**: [resources/views/components/stat-card.blade.php](file:///d:/PBL-SEFRAME/resources/views/components/stat-card.blade.php)

### TASK 4.6: Komponen UI Pelengkap Lainnya (`x-badge`, `x-checkbox`, `x-modal`, `x-select`, `x-rbac-badge`)
- **Judul**: Pembuatan Komponen Form & Status Pelengkap
- **Halaman Terkait**: `resources/views/components/`
- **Objective**: Melengkapi pustaka komponen antarmuka agar mencakup seluruh interaksi form dan indikator status.
- **Description Task**:
  - `x-badge`: Tag status warna-warni (aktif, non-aktif, draft).
  - `x-checkbox`: Toggle checkbox modern untuk form izin atau preferensi.
  - `x-modal`: Pop-up dialog accessible dengan backdrop blur dan listener keyboard ESC.
  - `x-select`: Dropdown pilihan yang kompatibel dengan old input Laravel.
  - `x-rbac-badge`: Badge khusus penanda role dan permission pada tabel matriks otorisasi.
- **Deliverables**: [badge.blade.php](file:///d:/PBL-SEFRAME/resources/views/components/badge.blade.php), [checkbox.blade.php](file:///d:/PBL-SEFRAME/resources/views/components/checkbox.blade.php), [modal.blade.php](file:///d:/PBL-SEFRAME/resources/views/components/modal.blade.php), [select.blade.php](file:///d:/PBL-SEFRAME/resources/views/components/select.blade.php), [rbac-badge.blade.php](file:///d:/PBL-SEFRAME/resources/views/components/rbac-badge.blade.php)

---

## 5. FITUR: Creator Frame Management (Full Suite)

### TASK 5.1: Database Migration & Model Frame
- **Judul**: Pembuatan Skema Database & Eloquent Model Frame
- **File Terkait**: `database/migrations/2026_10_15_000001_create_frames_table.php`, `app/Models/Frame.php`
- **Objective**: Menyimpan data template frame, konfigurasi koordinat slot foto, dan file path secara terstruktur.
- **Description Task**:
  Mendefinisikan skema tabel `frames` dengan foreign key `creator_id` (cascade delete), judul, slug unik, rasio (`1:3`, `2:3`, `1:1`), overlay path, preview path, JSON `layout_config`, jumlah slot, poin harga, dan status aktif. Mengonfigurasi model `Frame` dengan casting array JSON serta scope query.
- **Deliverables**: Migration & Model [Frame.php](file:///d:/PBL-SEFRAME/app/Models/Frame.php).

### TASK 5.2: Form Request Validasi Frame (`StoreFrameRequest` & `UpdateFrameRequest`)
- **Judul**: Implementasi Validasi Unggah & Edit Frame
- **File Terkait**: `app/Http/Requests/Creator/StoreFrameRequest.php`, `UpdateFrameRequest.php`
- **Objective**: Memastikan integritas data file PNG dan struktur JSON koordinat sebelum masuk database.
- **Description Task**:
  Menyusun aturan validasi: file wajib PNG, ukuran maksimum 4096 KB (4MB), slug otomatis tervalidasi unik, aspect ratio wajib salah satu dari enum (`1:3`, `2:3`, `1:1`), dan layout_config wajib berupa array koordinat yang valid.
- **Deliverables**: [StoreFrameRequest.php](file:///d:/PBL-SEFRAME/app/Http/Requests/Creator/StoreFrameRequest.php), [UpdateFrameRequest.php](file:///d:/PBL-SEFRAME/app/Http/Requests/Creator/UpdateFrameRequest.php).

### TASK 5.3: Controller Resource Creator Frame (`FrameController`)
- **Judul**: Implementasi Logika Bisnis CRUD & Verifikasi Kepemilikan Frame
- **File Terkait**: `app/Http/Controllers/Creator/FrameController.php`
- **Objective**: Menyediakan logika backend untuk menampilkan, menyimpan, memperbarui, dan menghapus frame milik creator.
- **Description Task**:
  Mengimplementasikan method:
  - `index()`: Mengambil daftar frame creator dengan paginasi dan filter.
  - `create()`: Menampilkan antarmuka canvas visual slot generator.
  - `store()`: Menyimpan file PNG ke storage lokal dan mencatat koordinat ke database.
  - `show()`: Menampilkan pratinjau detail frame.
  - `edit()` & `update()`: Mengubah metadata atau mengkalibrasi ulang posisi slot.
  - `destroy()`: Menghapus file fisik di storage dan record frame di database dengan proteksi ownership check (`creator_id === auth()->id()`).
- **Deliverables**: [FrameController.php](file:///d:/PBL-SEFRAME/app/Http/Controllers/Creator/FrameController.php).

### TASK 5.4: Halaman Katalog & Tabel Frame Creator (`frames/index.blade.php`)
- **Judul**: Implementasi Halaman Daftar Frame Creator
- **Halaman Terkait**: `resources/views/creator/frames/index.blade.php`
- **Objective**: Memudahkan creator meninjau seluruh frame buatannya beserta status publikasi.
- **Description Task**:
  Menyusun tabel dan grid kartu frame yang menampilkan thumbnail preview, rasio frame, jumlah slot foto, status badge (Aktif / Non-aktif), tombol aksi (Lihat, Edit, Hapus dengan konfirmasi modal), serta tombol cepat 'Buat Frame Baru'.
- **Deliverables**: [resources/views/creator/frames/index.blade.php](file:///d:/PBL-SEFRAME/resources/views/creator/frames/index.blade.php).

### TASK 5.5: Halaman Interactive Canvas Visual Slot Editor (`frames/create.blade.php`)
- **Judul**: Implementasi Visual Editor Canvas untuk Penempatan Slot Foto
- **Halaman Terkait**: `resources/views/creator/frames/create.blade.php`
- **Objective**: Memberikan alat bantu interaktif bagi creator untuk menentukan area lubang/slot foto di atas overlay frame tanpa harus mengukur koordinat manual.
- **Description Task**:
  Membangun visual canvas interaktif berbasis JavaScript:
  - Pratinjau langsung file PNG overlay saat dipilih.
  - Pilihan aspek rasio (`1:3 Strip`, `2:3 4R`, `1:1 Square`) yang otomatis menyesuaikan dimensi canvas.
  - Fitur tambah/hapus slot foto interaktif dengan indikator urutan slot (Slot 1, Slot 2, dst).
  - Penyesuaian koordinat (`X`, `Y`, `Width`, `Height`) secara visual atau melalui input numerik.
  - Sinkronisasi instan ke hidden JSON field sebelum submit form.
- **Deliverables**: [resources/views/creator/frames/create.blade.php](file:///d:/PBL-SEFRAME/resources/views/creator/frames/create.blade.php).

### TASK 5.6: Halaman Kalibrasi Ulang Frame (`frames/edit.blade.php`)
- **Judul**: Implementasi Halaman Edit Frame & Kalibrasi Koordinat Slot
- **Halaman Terkait**: `resources/views/creator/frames/edit.blade.php`
- **Objective**: Memungkinkan creator mengubah nama, deskripsi, harga poin, status aktif, serta memposisikan ulang slot foto existing.
- **Description Task**:
  Mengembangkan form edit yang secara otomatis memuat data existing frame, me-render koordinat slot foto lama ke atas canvas, serta menyediakan opsi mengganti file overlay bila diperlukan.
- **Deliverables**: [resources/views/creator/frames/edit.blade.php](file:///d:/PBL-SEFRAME/resources/views/creator/frames/edit.blade.php).

### TASK 5.7: Halaman Inspeksi Detail Frame (`frames/show.blade.php`)
- **Judul**: Implementasi Halaman Detail Frame & Slot Inspection
- **Halaman Terkait**: `resources/views/creator/frames/show.blade.php`
- **Objective**: Menampilkan spesifikasi teknis lengkap dari sebuah frame untuk peninjauan creator.
- **Description Task**:
  Menampilkan pratinjau resolusi tinggi, rincian teknis slot (posisi koordinat X, Y, W, H per slot), informasi tanggal buat, jumlah penggunaan, serta tombol unduh file aset mentah.
- **Deliverables**: [resources/views/creator/frames/show.blade.php](file:///d:/PBL-SEFRAME/resources/views/creator/frames/show.blade.php).

---

## 6. FITUR: Role-Based Dashboard Portals

### TASK 6.1: Halaman Admin Dashboard (`admin/dashboard.blade.php`)
- **Judul**: Implementasi Dashboard Administrator & System Overview
- **Halaman Terkait**: `resources/views/admin/dashboard.blade.php`
- **Objective**: Menyediakan control panel utama untuk superadmin memonitor performa platform dan manajemen pengguna.
- **Description Task**:
  Menyusun widget kartu metrik KPI (Total User, Total Creator, Total Frame, Status Sistem), ringkasan matriks permission per role, dan shortcut manajemen sistem.
- **Deliverables**: [resources/views/admin/dashboard.blade.php](file:///d:/PBL-SEFRAME/resources/views/admin/dashboard.blade.php).

### TASK 6.2: Halaman Creator Dashboard (`creator/dashboard.blade.php`)
- **Judul**: Implementasi Dashboard Creator & Analitik Frame
- **Halaman Terkait**: `resources/views/creator/dashboard.blade.php`
- **Objective**: Menjadi sentra aktivitas creator untuk melihat performa frame buatannya dan shortcut kreasi cepat.
- **Description Task**:
  Menyusun ringkasan statistik (Frame Aktif, Total Penggunaan Frame, Total Poin), daftar frame terbaru yang diunggah, status performa tiap frame, serta kartu promosi fitur baru.
- **Deliverables**: [resources/views/creator/dashboard.blade.php](file:///d:/PBL-SEFRAME/resources/views/creator/dashboard.blade.php).

### TASK 6.3: Halaman Customer Dashboard (`user/dashboard.blade.php`)
- **Judul**: Implementasi Dashboard Customer & Galeri Foto
- **Halaman Terkait**: `resources/views/user/dashboard.blade.php`
- **Objective**: Memberikan portal pribadi bagi customer/pengguna untuk mengakses sesi foto dan koleksi frame.
- **Description Task**:
  Menyusun galeri foto photobooth pengguna yang pernah diambil, daftar frame favorit yang tersimpan, tombol pemicu 'Mulai Sesi Photobooth Baru', dan riwayat unduhan foto beresolusi tinggi.
- **Deliverables**: [resources/views/user/dashboard.blade.php](file:///d:/PBL-SEFRAME/resources/views/user/dashboard.blade.php).

---

## 7. FITUR: Dynamic RBAC Engine & Middleware Security

### TASK 7.1: Skema Database & Relasi Matriks Izin (Permissions & Pivot)
- **Judul**: Migrasi Tabel `permissions` & `permission_role`
- **File Terkait**: `database/migrations/0001_01_01_000003_create_permissions_table.php`
- **Objective**: Memfasilitasi penyimpanan izin akses modular dan dinamis di database.
- **Description Task**:
  Membangun tabel `permissions` dengan kolom `name`, `slug` (unik), `module`, `action`, `description`, serta tabel pivot `permission_role` dengan relasi cascade dan constraint unik ganda (`role_id`, `permission_id`).
- **Deliverables**: Migration [0001_01_01_000003_create_permissions_table.php](file:///d:/PBL-SEFRAME/database/migrations/0001_01_01_000003_create_permissions_table.php).

### TASK 7.2: Helper Methods Otorisasi pada Model `Role` dan `User`
- **Judul**: Implementasi Helper RBAC pada Eloquent Models
- **File Terkait**: `app/Models/Role.php`, `app/Models/User.php`, `app/Models/Permission.php`
- **Objective**: Mempermudah pengecekan izin dan penetapan permission pada level kode PHP.
- **Description Task**:
  Menambahkan method pada `Role`: `givePermissionTo()`, `revokePermissionTo()`, `syncPermissions()`, `hasPermissionTo()`. Menambahkan method pada `User`: `hasPermission()`, `hasRole()`, `isSuperAdmin()`, `isCreator()`, `isCustomer()`.
- **Deliverables**: [Role.php](file:///d:/PBL-SEFRAME/app/Models/Role.php), [User.php](file:///d:/PBL-SEFRAME/app/Models/User.php), [Permission.php](file:///d:/PBL-SEFRAME/app/Models/Permission.php).

### TASK 7.3: Middleware Proteksi Route Dinamis (`EnsureUserHasPermission`)
- **Judul**: Implementasi Middleware Route Hak Akses Granular
- **File Terkait**: `app/Http/Middleware/EnsureUserHasPermission.php`, `bootstrap/app.php`
- **Objective**: Mengamankan route Laravel berdasarkan slug permission yang dioper sebagai parameter.
- **Description Task**:
  Membuat middleware `EnsureUserHasPermission` yang memeriksa apakah user sedang aktif, apakah user memiliki role superadmin (otomatis lolos), atau apakah role user memiliki permission terkait. Mendaftarkan alias `permission` pada `bootstrap/app.php`.
- **Deliverables**: [EnsureUserHasPermission.php](file:///d:/PBL-SEFRAME/app/Http/Middleware/EnsureUserHasPermission.php), [bootstrap/app.php](file:///d:/PBL-SEFRAME/bootstrap/app.php).

---

## 8. FITUR: Database Seeding & Mock Data Pipeline

### TASK 8.1: Seeder Matriks Izin Lengkap (`PermissionSeeder`)
- **Judul**: Penyusunan Seeder Hak Akses Modular
- **File Terkait**: `database/seeders/PermissionSeeder.php`
- **Objective**: Mengisi default permission untuk modul auth, users, roles, permissions, frames, photobooth, analytics, dan settings.
- **Description Task**:
  Menyusun daftar 25+ permission terstruktur dan langsung memasangkannya ke role yang sesuai (Superadmin mendapatkan semua izin, Creator mendapatkan izin frame & analitik creator, Customer mendapatkan izin photobooth & unduh).
- **Deliverables**: [PermissionSeeder.php](file:///d:/PBL-SEFRAME/database/seeders/PermissionSeeder.php).

### TASK 8.2: Seeder Pengguna Default Multi-Role (`UserSeeder`)
- **Judul**: Penyusunan Seeder Akun Pengujian Multi-Role
- **File Terkait**: `database/seeders/UserSeeder.php`
- **Objective**: Menyediakan akun siap pakai untuk tiap peran pengujian aplikasi.
- **Description Task**:
  Membuat akun default:
  - Admin: `admin@seframe.com`
  - Creator: `creator@seframe.com`
  - Customer: `user@seframe.com`
- **Deliverables**: [UserSeeder.php](file:///d:/PBL-SEFRAME/database/seeders/UserSeeder.php).

### TASK 8.3: Seeder Template Frame Sampel (`FrameSeeder`)
- **Judul**: Penyusunan Seeder Template Frame & Koordinat Slot Nyata
- **File Terkait**: `database/seeders/FrameSeeder.php`, `DatabaseSeeder.php`
- **Objective**: Memastikan database langsung memiliki data frame sampel dengan koordinat slot nyata untuk kebutuhan demo dan pengujian.
- **Description Task**:
  Menyusun dummy frame dengan varian aspek rasio (`1:3 Strip`, `2:3 4R`, `1:1 Square`) lengkap dengan konfigurasi slot koordinat JSON yang valid.
- **Deliverables**: [FrameSeeder.php](file:///d:/PBL-SEFRAME/database/seeders/FrameSeeder.php), [DatabaseSeeder.php](file:///d:/PBL-SEFRAME/database/seeders/DatabaseSeeder.php).

---

## 9. FITUR: Automated Testing & Standarisasi Kode

### TASK 9.1: Automated Test Suite RBAC Dinamis (`DynamicRbacTest`)
- **Judul**: Pembuatan Automated Test Otorisasi Role & Permission
- **File Terkait**: `tests/Feature/DynamicRbacTest.php`
- **Objective**: Memastikan tidak ada celah keamanan pada sistem otorisasi dan middleware permission.
- **Description Task**:
  Menulis unit & feature test untuk memastikan:
  - User tanpa permission ditolak aksesnya (HTTP 403).
  - User dengan permission yang sesuai berhasil mengakses endpoint.
  - Role Superadmin berhasil melewati otorisasi secara otomatis.
- **Deliverables**: [DynamicRbacTest.php](file:///d:/PBL-SEFRAME/tests/Feature/DynamicRbacTest.php).

### TASK 9.2: Automated Test Suite Creator Frame CRUD (`CreatorFrameTest`)
- **Judul**: Pembuatan Automated Test Alur Kerja Frame Creator
- **File Terkait**: `tests/Feature/CreatorFrameTest.php`
- **Objective**: Memverifikasi alur unggah, validasi file, isolasi data antar-creator, dan penghapusan frame.
- **Description Task**:
  Menulis 7 skenario test: validasi file non-PNG ditolak, creator hanya dapat memanipulasi frame miliknya sendiri, format koordinat slot tersimpan dengan benar, dan upload storage berjalan sukses.
- **Deliverables**: [CreatorFrameTest.php](file:///d:/PBL-SEFRAME/tests/Feature/CreatorFrameTest.php).

### TASK 9.3: Dokumentasi Aturan Bisnis & Standar Koding
- **Judul**: Penyusunan Aturan Bisnis Tertulis & Pedoman Rekayasa Kode
- **File Terkait**: `BUSINESS_RULES.md`, `CODING_STANDARDS.md`
- **Objective**: Menjadi acuan mutlak bagi seluruh pengembang dalam menjaga kualitas kode dan alur bisnis platform.
- **Description Task**:
  Menuliskan dokumen aturan bisnis mencakup alur kredit poin, pembatasan dimensi frame, dan hierarki perizinan. Menuliskan standar coding berbasis PHP 8.3 constructor promotion, explicit typing, penanganan error, dan struktur Blade.
- **Deliverables**: [BUSINESS_RULES.md](file:///d:/PBL-SEFRAME/BUSINESS_RULES.md), [CODING_STANDARDS.md](file:///d:/PBL-SEFRAME/CODING_STANDARDS.md).
