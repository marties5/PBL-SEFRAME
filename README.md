# SEFRAME — Photobooth Online Bareng, Beda Kota Tetap Satu Frame

<p align="center">
  <img src="https://raw.githubusercontent.com/marties5/PBL-SEFRAME/main/public/favicon.ico" width="48" alt="SEFRAME Logo" style="vertical-align: middle;">
</p>
  
<p align="center">
  <strong>Platform photobooth kolaboratif real-time untuk pasangan LDR, keluarga terpisah, dan sahabat beda kota agar bisa berfoto bersama secara serentak dalam satu bingkai.</strong>
</p>

<p align="center">
  <img src="https://img.shields.io/badge/Laravel-11.x-FF2D20?style=flat&logo=laravel&logoColor=white" alt="Laravel 11">
  <img src="https://img.shields.io/badge/Tailwind_CSS-v4.0-06B6D4?style=flat&logo=tailwindcss&logoColor=white" alt="Tailwind CSS v4">
  <img src="https://img.shields.io/badge/Vite-8.x-646CFF?style=flat&logo=vite&logoColor=white" alt="Vite">
  <img src="https://img.shields.io/badge/Database-SQLite-003B57?style=flat&logo=sqlite&logoColor=white" alt="SQLite">
  <img src="https://img.shields.io/badge/Design-Anytype_Editorial-000000?style=flat" alt="Anytype Design">
  <img src="https://img.shields.io/badge/License-MIT-green" alt="MIT License">
</p>

---

## 📖 Tentang SEFRAME

Screenshot panggilan video selalu terasa buram, wajah tertutup ikon baterai, dan aba-aba jepretan sering terlambat karena jeda jaringan.

**SEFRAME** hadir sebagai ruang temu visual yang menghubungkan dua kamera jarak jauh ke dalam satu bilik foto digital:
- **Sinkronisasi Kamera Ganda**: Kamera kamu dan pasangan/sahabat aktif berdampingan dalam satu frame.
- **Hitung Mundur Serentak**: Timer 3... 2... 1... dengan audio bip dan kilatan shutter flash serentak tanpa selisih waktu.
- **Koleksi Bingkai Estetik**: Mulai dari *Classic Photobooth Strip*, *Polaroid*, *Kodak 400 Film Reel*, hingga *Duo Split (LDR Special)*.
- **Privasi Terjaga (Client-Side Rendering)**: Render foto dilakukan langsung di browser peramban melalui HTML5 Canvas tanpa menyimpan data wajah di server publik.

---

## ✨ Fitur Utama

- 📸 **Bilik Studio Simulasi Interaktif**: Uji coba simulasi dua kamera (Malang & Bandung), ganti pose karakter (Senyum, Peace, Love, Kedip), pilih warna kertas bingkai (*White, Dark, Pastel Cream, Mint, Lavender*), dan unduh hasil PNG langsung di peramban.
- 🎨 **Koleksi Templat Dinamis**: 6 gaya bingkai siap pakai (*Classic Strip, Polaroid, Film Reel 35mm, Arch Modern, Duo Split, Pastel Playful*).
- ⚡ **Ekspor PNG Lossless**: Menggunakan HTML5 Canvas murni untuk menghasilkan foto beresolusi tajam siap cetak fisik.
- 🔒 **Sistem Autentikasi Multi-Role**:
  - `superadmin`: Monitoring bilik aktif, latensi jaringan, dan tata kelola sistem.
  - `creator`: Studio desain templat bingkai, stiker, dan analitik penggunaan frame.
  - `user`: Bilik foto pribadi, kelola ruangan sesi, riwayat strip, dan kuota jepretan.
- 📐 **Anytype Design System**: Menerapkan estetika editorial brutalist: tipografi *Inter* + display serif *Playfair Display*, binary radius (0px kartu / 9999px pill button), border hairline 1px hitam, dan trace accent *mint-teal* (`#3cd9b3`).

---

## 🛠️ Kebutuhan Sistem (Prerequisites)

Pastikan lingkungan lokal Anda telah terpasang:
- **PHP** >= 8.2 (dengan ekstensi: `pdo_sqlite`, `mbstring`, `openssl`, `curl`, `xml`, `ctype`, `json`)
- **Composer** >= 2.5
- **Node.js** >= 18.x & **npm** >= 9.x
- **Git**

---

## 🚀 Panduan Instalasi & Menjalankan Proyek

Ikuti langkah-langkah berikut untuk menjalankan SEFRAME di komputer lokal:

### 1. Klon Repositori
```bash
git clone https://github.com/marties5/PBL-SEFRAME.git
cd PBL-SEFRAME
```

### 2. Pasang Dependensi Backend (PHP / Composer)
```bash
composer install
```

### 3. Pasang Dependensi Frontend (Node / npm)
```bash
npm install
```

### 4. Konfigurasi Lingkungan (`.env`)
Salin file konfigurasi contoh menjadi `.env`:
```bash
# Windows PowerShell
copy .env.example .env

# macOS / Linux
cp .env.example .env
```

### 5. Generate Application Key
```bash
php artisan key:generate
```

### 6. Persiapkan Database & Seed Data
Aplikasi ini secara default menggunakan **SQLite**. Buat file database jika belum ada, lalu jalankan migrasi dan seeder:

```bash
# Windows PowerShell
if (!(Test-Path database/database.sqlite)) { New-Item database/database.sqlite }

# macOS / Linux
touch database/database.sqlite
```

Jalankan migrasi dan seeder data awal:
```bash
php artisan migrate --seed
```

### 7. Kompilasi Aset Frontend (Tailwind CSS v4 & Vite)
Untuk mode produksi:
```bash
npm run build
```

Atau jika ingin menjalankan Vite development server untuk live-reload saat coding:
```bash
npm run dev
```

### 8. Jalankan Server Laravel
Buka terminal baru dan jalankan server lokal:
```bash
php artisan serve
```

Aplikasi sekarang dapat diakses melalui peramban di:  
👉 **[http://127.0.0.1:8000](http://127.0.0.1:8000)**

---

## 🔑 Akun Demo (Default Credentials)

Setelah menjalankan `php artisan migrate --seed`, Anda dapat langsung login dengan akun berikut:

| Peran (Role) | Email | Password | Akses URL |
|---|---|---|---|
| **Super Admin** | `superadmin@example.com` | `password` | `/admin/dashboard` |
| **Creator** | `creator@example.com` | `password` | `/creator/dashboard` |
| **User** | `user@example.com` | `password` | `/user/dashboard` |

> 💡 *Catatan: Anda juga dapat mendaftar akun baru secara gratis melalui halaman `/register`.*

---

## 📂 Struktur Proyek

```text
PBL-SEFRAME/
├── app/
│   ├── Enums/RoleSlug.php             # Enum role (superadmin, creator, user)
│   ├── Http/Controllers/              # Controller auth & dashboard
│   └── Models/                        # Model User, Role
├── database/
│   ├── migrations/                    # Skema database SQLite
│   └── seeders/                       # Seeder role dan user default
├── resources/
│   ├── css/
│   │   └── app.css                    # Tailwind CSS v4 & Anytype @theme tokens
│   ├── js/
│   │   └── app.js                     # Bootstrap script Vite
│   └── views/
│       ├── layouts/
│       │   ├── app.blade.php          # Shell layout dashboard multi-role
│       │   └── guest.blade.php        # Shell layout publik & autentikasi
│       ├── partials/
│       │   └── styles.blade.php       # Font loader & Tailwind setup
│       ├── user/dashboard.blade.php   # Dashboard photobooth user
│       ├── admin/dashboard.blade.php  # Control plane superadmin
│       ├── creator/dashboard.blade.php# Studio katalog kreator
│       └── welcome.blade.php          # Landing page & simulasi photobooth
├── routes/
│   └── web.php                        # Rute publik, auth, dan dashboard
├── DESIGN.md                          # Spesifikasi desain sistem Anytype
├── KONTEN-LANDING-PAGE.md             # Matriks psikologi & panduan copy
├── package.json                       # Konfigurasi Tailwind v4 & Vite
└── vite.config.js                     # Konfigurasi Laravel Vite Plugin
```

---

## 🎨 Panduan Desain (Anytype System)

Proyek ini dibangun dengan acuan ketat pada **[`DESIGN.md`](./DESIGN.md)**:
- **Tipografi**:
  - *Inter* (Weight 300 / 400 / 500) untuk antarmuka, label status, dan body copy.
  - *Playfair Display* (Weight 400 / Italic) sebagai display serif untuk aksen headline puitis.
- **Palet Warna**:
  - Netral struktural: Ink `#000000`, Canvas `#ffffff`, Border Hairline `#000000`.
  - Trace Accent: Mint-Teal `#3cd9b3` (maksimal 5 titik aksen di seluruh layar).
  - Pastel Gradient: Cream, Mint, Sky, Lavender, Lime, Rose pada canvas hero bawah.
- **Binary Radius**:
  - `0px` (`rounded-none`): Untuk semua kartu struktural, thumbnail, slot foto, dan panel.
  - `9999px` (`rounded-full`): Untuk tombol CTA, pill status, dan badge.

---

## 🧪 Perintah yang Sering Digunakan

```bash
# Menjalankan build aset Vite
npm run build

# Menghapus cache view dan konfigurasi jika ada perubahan
php artisan optimize:clear

# Reset dan populate ulang database
php artisan migrate:fresh --seed
```

---

## 📄 Lisensi

Proyek ini dilisensikan di bawah lisensi terbuka [MIT License](LICENSE).
