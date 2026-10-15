# BUSINESS RULES & SPESIFIKASI PROYEK (SEFRAME)

> **Dokumen Aturan Bisnis, Pemetaan Aktor, dan Pembagian Tugas Pengembangan**  
> Proyek: **SEFRAME (Online Multi-Location Photobooth Platform)**  
> Basis Kerangka Kerja: **Laravel 11/12/13 (PHP 8.3+)**  
> Status: **Dokumen Perencanaan & Aturan Bisnis (Tahap Pra-Implementasi)**  
> Terakhir Diperbarui: **Oktober 2026**

---

## 1. PENDAHULUAN & PRINSIP BISNIS UTAMA

**SEFRAME** adalah platform bilik foto online (*online photobooth*) yang memungkinkan dua atau lebih pengguna di lokasi fisik berbeda untuk saling terhubung dalam satu bilik foto digital (*real-time multi-location session*), melakukan hitung mundur (*countdown*) bersama, mengambil foto serentak, menyematkan bingkai (*photo frame*) kustom karya kreator, serta mengunduh hasil fotonya.

### Prinsip Operasional:
1. **Zero Cloud Exposure (Privacy First)**: Pemrosesan visual, preview kamera, dan penggabungan awal (*canvas compositing*) diprioritaskan di sisi browser (*client-side*) sebelum file akhir disimpan/diunduh.
2. **Kreator-Driven Economy**: Kreator mendapatkan nilai ekonomi dari penjualan karya desain template/frame dan penerimaan gift dari pengguna.
3. **Integritas & Keamanan Sesi**: Setiap sesi privat dilindungi kode akses unik, proteksi pembatasan pengambilan foto (*take limit*), serta kontrol moderasi (*report/block*).

---

## 2. PEMETAAN AKTOR & HAK AKSES SISTEM

| Aktor / Entitas | Jenis | Peran & Batasan Bisnis |
|---|---|---|
| **User (Pengguna Biasa)** | Internal Role | - Membuat sesi photobooth (*Host*) atau bergabung ke sesi orang lain (*Guest*).<br>- Mengizinkan akses kamera perangkat masing-masing.<br>- Melakukan top-up Rupiah menjadi Poin platform via Payment Gateway.<br>- Membeli template/frame premium karya Creator.<br>- Memberikan gift (saweran/apresiasi) poin kepada Creator.<br>- Memilih frame foto dan mengunduh strip foto akhir.<br>- Melakukan pelaporan (*report*) atau blokir (*block*) terhadap mitra sesi bermasalah. |
| **Creator** | Internal Role | - Merancang, mengunggah, dan menetapkan harga template frame.<br>- Menerima bagi hasil otomatis dari setiap penjualan frame & gift poin.<br>- Memantau analitik performa template dan saldo royalti.<br>- Mengajukan pencairan dana (*disbursement*) saldo poin ke rekening bank resmi. |
| **Admin / Platform (Superadmin)** | Internal Role | - Menetapkan persentase komisi bagi hasil platform vs creator.<br>- Menginspeksi dan menyetujui/menolak permintaan pencairan dana creator.<br>- Mengawasi laporan pelanggaran sesi (*session reports*) dan menindak user nakal.<br>- Mengelola matriks hak akses (*Dynamic RBAC*) dan pemantauan sistem global. |
| **Payment Gateway** | Eksternal Partner | - Menangani pemrosesan pembayaran top-up (QRIS, VA, E-Wallet) dari IDR ke Saldo Poin pengguna secara aman dan otomatis via webhook/callback. |
| **Mitra Pencairan (Disbursement / Bank)** | Eksternal Partner | - Menyalurkan transfer dana hasil penukaran poin creator ke rekening bank lokal yang terdaftar setelah disetujui platform. |

---

## 3. BUSINESS RULES (ATURAN BISNIS LENGKAP)

### BR-01: Identifikasi & Registrasi Akun
1. Pengguna harus memiliki akun aktif untuk membuat sesi atau melakukan transaksi keuangan (top-up/beli frame).
2. Mitra yang diundang dapat bergabung menggunakan kode unik atau direct link; otentikasi minimal (nama samaran/guest session) diizinkan jika sesi dibuat dengan mode terbuka (*allow guests*).
3. Password minimal 8 karakter dengan kombinasi huruf dan angka.

### BR-02: Pembuatan Sesi (*Create Session*)
1. Pengguna terdaftar berstatus aktif dapat membuat bilik foto baru dan bertindak sebagai *Host*.
2. Setiap sesi baru otomatis menghasilkan:
   - `session_code` unik 6–8 karakter alfanumerik (contoh: `SF-84920`).
   - Tautan undangan instan (*join link*).
   - Batas kedaluwarsa sesi (*time-to-live*) maksimal 60 menit jika tidak aktif.
3. Host dapat memilih apakah sesi bersifat gratis (menggunakan frame standar) atau sesi premium (menggunakan frame creator berbayar).

### BR-03: Bergabung Sesi (*Join Session*)
1. Peserta memasukkan kode sesi atau mengeklik link undangan.
2. Kapasitas bilik dibatasi (default 2 orang untuk bilik Duo, atau konfigurabel hingga maksimal kapasitas template).
3. Sesi tidak dapat dimasuki jika status sudah `in_progress_capture` atau telah `completed`.

### BR-04: Akses Kamera Perangkat (*Camera Access*)
1. Setiap pengguna (Host dan Peserta) wajib memberikan izin (*permission*) kamera dan mikrofon (opsional) pada browser masing-masing.
2. Pengambilan stream video dijalankan secara independen di perangkat lokal masing-masing melalui WebRTC/MediaDevices API.
3. Jika salah satu pihak menolak izin kamera, bilik menampilkan peringatan dan mencegah tombol "Mulai Sesi" ditekan.

### BR-05: Sinkronisasi Sesi Real-Time (*Real-Time Signaling*)
1. Komunikasi status (siap, pose, hitung mundur, capture) disinkronisasi menggunakan WebSocket / WebRTC Signaling server.
2. Host memiliki hak memulai countdown setelah seluruh peserta berstatus "Ready".

### BR-06: Countdown (Hitungan Mundur Pengambilan)
1. Countdown serentak berdurasi default 3 atau 5 detik.
2. Indikator audio/visual berdetak serentak di layar seluruh peserta di semua lokasi sebelum shutter kamera aktif.

### BR-07: Batasan Pengambilan (*Take Limit*)
1. Sistem memberlakukan pembatasan tegas: **maksimal 10 hingga 20 kali take foto** per sesi (ditetapkan di awal sesi).
2. Tampilan UI wajib menyertakan counter kuota foto (contoh: `Take 4 / 10`).
3. Setelah mencapai batas maksimum, shutter otomatis terkunci dan sistem beralih ke tahap kurasi / pemilihan foto (*selection stage*).

### BR-08: Pengambilan Gambar (*Photo Capture*)
1. Shutter menangkap frame resolusi penuh dari feed kamera masing-masing peserta tepat saat countdown mencapai angka 0.
2. Snapshot masing-masing peserta dikirim ke ruang canvas bilateral atau buffer sementara sesi.

### BR-09: Katalog & Pemilihan Template Frame (*Photo Frame*)
1. Platform menyediakan kategori frame:
   - **Default / Basic**: Tersedia gratis untuk semua pengguna.
   - **Creator Exclusive**: Memerlukan pembayaran Poin sesuai harga yang ditetapkan oleh pembuatnya.
2. Layout frame menentukan susunan foto (misal: 4 strip vertikal, 2x2 grid, duo split landscape).

### BR-10: Pemilihan Hasil Akhir (*Photo Selection*)
1. Dari hasil *take* yang telah diambil (misal 10 take), peserta bermusyawarah/Host memilih **1 set foto terbaik** yang akan dimasukkan ke dalam template frame.
2. Pengguna dapat memilih filter warna (Black & White, Vintage, Pastel, Natural) sebelum proses flattening frame.

### BR-11: Penyimpanan & Pengunduhan (*Storage & Download*)
1. Gambar akhir dirender dengan resolusi tinggi (300 DPI print-ready atau 1080x1920 mobile strip).
2. Format unduhan adalah `.PNG` atau `.JPG` lossless.
3. File hasil akhir dapat diunduh langsung oleh seluruh partisipan sesi.

### BR-12: Privasi & Retensi Data (*Privacy & Auto-Purge*)
1. Foto mentah yang tidak terpilih otomatis dimusnahkan dari memori sementara (*auto-purged*) segera setelah sesi selesai atau setelah 24 jam.
2. Tidak ada rekaman video streaming yang disimpan di server; hanya hasil foto akhir yang disimpan sesuai persetujuan pengguna.

### BR-13: Keamanan Sesi & Moderasi (*Report & Block*)
1. Pengguna dapat melaporkan (*report*) mitra bilik yang melakukan perilaku tidak pantas, vulgar, atau pelecehan selama sesi berlangsung.
2. Fitur *Instant Terminate & Block*: Host dapat menghentikan sesi seketika dan memblokir pengguna pelanggar agar tidak dapat bergabung ke sesi di masa depan.
3. Laporan tercatat di tabel log moderasi untuk ditinjau oleh Superadmin.

### BR-14: Ekonomi Poin, Payment Gateway & Creator Disbursement
1. **Mata Uang Virtual (Poin)**: 1 Poin = Nilai Rupiah tetap (misal Rp 1.000,-).
2. **Top-Up**: Pengguna membayar melalui Payment Gateway (QRIS, VA Bank, E-Wallet). Saldo bertambah otomatis via Webhook Callback setelah berstatus settlement/lunas.
3. **Bagi Hasil (Revenue Share)**:
   - Setiap penjualan template dipotong komisi platform (misal: 20% Platform, 80% Creator).
   - Pengiriman gift poin dari user ke creator dikenakan persentase bagi hasil sesuai kebijakan sistem.
4. **Pencairan Dana (Disbursement)**:
   - Saldo minimum pencairan creator (misal Rp 50.000,-).
   - Status penarikan: `pending` -> `approved` -> `transferred` (via transfer bank/mitra) -> `rejected`.

---

## 4. KORELASI DENGAN FITUR EXISTING (ASET YANG SUDAH ADA)

| Kebutuhan Bisnis Baru | Aset / Fitur Existing di Codebase | Korelasi & Pemanfaatan Langsung |
|---|---|---|
| **Otentikasi & Identifikasi Pengguna** | `app/Http/Controllers/Auth/*`, `User.php`, `users` table | Fitur login, register, reset password, dan role user sudah 100% siap. Model `User` sudah memiliki status `is_active`. |
| **Pembedaan Hak Akses (User, Creator, Superadmin)** | `Role.php`, `RoleSlug.php`, `EnsureUserHasRole.php` | Sistem 3 role sudah aktif dan terintegrasi di middleware `role:superadmin,creator,user`. |
| **RBAC Dinamis (Hak Akses Sesi, Frame, & Laporan)** | `permissions` table, `Permission.php`, `PermissionSeeder.php`, `AppServiceProvider.php` | Modul permissions sudah memiliki slug: `photos.view`, `photos.create`, `photos.delete`, `templates.publish`, `reports.view`, `users.update`, dll. Helper `$user->canCreate('photos')` atau `$user->canDo('publish', 'templates')` siap dipakai langsung. |
| **Desain Antarmuka Bilik & Dasbor** | `resources/css/app.css`, `DESIGN.md`, `layouts/app.blade.php` | Menggunakan design system brutalist (border hitam, pill buttons, mint accent). Desain responsif dasbor sudah tersedia di `admin/dashboard.blade.php`, `creator/dashboard.blade.php`, dan `user/dashboard.blade.php`. |
| **Komponen Reusable Formulir & UI** | `resources/views/components/*` | Komponen `<x-card>`, `<x-button>`, `<x-input>`, `<x-select>`, `<x-modal>`, `<x-alert>`, `<x-stat-card>`, `<x-checkbox>`, dan `<x-rbac-badge>` siap dipakai merakit antarmuka bilik foto tanpa menulis HTML mentah. |
| **Standar Koding & Pengujian** | `CODING_STANDARDS.md`, `tests/Feature/DynamicRbacTest.php` | Struktur Form Request, standardisasi Eloquent, anti-N+1, dan isolasi logic sudah teruji dan terdokumentasi. |

---

## 5. PEMBAGIAN TUGAS PENGEMBANGAN (WORK BREAKDOWN STRUCTURE)

Berikut adalah rencana pembagian tugas terstruktur (*Sprint / Milestone Plan*) yang akan dikerjakan pada tahap implementasi selanjutnya:

```
PBL-SEFRAME ROADMAP
│
├── [FASE 1] Fondasi Database & Model Domain Sesi
├── [FASE 2] Sesi Real-Time & Integrasi Kamera (WebRTC / WebSockets)
├── [FASE 3] Mesin Fotobooth (Countdown, Shutter, Multi-Take & Kurasi)
├── [FASE 4] Manajemen Frame Kreator & Engine Penggabungan Foto (Canvas)
├── [FASE 5] Modul Keuangan (Wallet Poin, Payment Gateway & Disbursement)
└── [FASE 6] Moderasi, Keamanan, Privasi & Uji Coba Terpadu
```

---

### FASE 1: Fondasi Skema Database & Domain Sesi
> **Fokus**: Menyiapkan struktur tabel database, model, dan relasi data untuk entitas bilik foto.
- [ ] **Task 1.1 - Migration `photo_sessions`**:
  - Kolom: `id`, `uuid`, `host_id`, `session_code` (unique), `template_id` (nullable), `status` (waiting, in_progress, selection, completed, expired), `take_limit` (default 10), `current_take` (default 0), `expires_at`, `timestamps`.
- [ ] **Task 1.2 - Migration `session_participants`**:
  - Kolom: `id`, `session_id`, `user_id` (nullable for guests), `guest_name`, `device_peer_id`, `camera_ready` (boolean), `is_host` (boolean), `joined_at`, `timestamps`.
- [ ] **Task 1.3 - Migration `session_photos`**:
  - Kolom: `id`, `session_id`, `participant_id`, `take_number`, `photo_path`, `is_selected` (boolean), `timestamps`.
- [ ] **Task 1.4 - Eloquent Model & Relasi**:
  - Membuat `PhotoSession`, `SessionParticipant`, `SessionPhoto`.
  - Menetapkan relasi `belongsTo(User::class)`, `hasMany(SessionParticipant::class)`, `hasMany(SessionPhoto::class)`.
  - Menerapkan local scopes: `scopeActive()`, `scopeByCode()`.

---

### FASE 2: Sesi Real-Time & Akses Kamera Browser
> **Fokus**: Antarmuka bilik foto dan konektivitas dua arah antar peserta.
- [ ] **Task 2.1 - Blade View Bilik Foto (`booth/room.blade.php`)**:
  - Memanfaatkan `<x-card>`, `<x-button>`, `<x-badge>` dalam balutan layout brutalist.
  - Tampilan split screen (Host viewport di kiri, Guest viewport di kanan).
- [ ] **Task 2.2 - Modul JavaScript Akses Kamera (`camera-manager.js`)**:
  - Meminta izin `navigator.mediaDevices.getUserMedia({ video: true, audio: false })`.
  - Binding stream lokal ke elemen `<video autoplay playsinline muted>`.
  - Penanganan error fallback (kamera tidak ditemukan / izin ditolak).
- [ ] **Task 2.3 - Signaling & State Synchronization**:
  - Menghubungkan Host dan Guest menggunakan WebRTC Peer Connection atau Laravel Reverb / Soketi / WebSocket channel `private-session.{session_code}`.
  - Sinyal status kesiapan: `participant_ready`, `camera_active`.

---

### FASE 3: Mesin Bilik Foto (Countdown, Take Limit & Kurasi)
> **Fokus**: Mekanisme sinkronisasi shutter, batasan take, dan penentuan foto terbaik.
- [ ] **Task 3.1 - Sinkronisasi Countdown**:
  - Event `trigger_countdown` dari Host.
  - Komponen overlay timer (3.. 2.. 1.. Flash!) serentak di layar semua peserta.
- [ ] **Task 3.2 - Capture & Client-Side Canvas Snapshot**:
  - Tangkap resolusi penuh dari `<video>` ke off-screen `<canvas>`.
  - Format blob gambar dan unggah ke endpoint sementara atau buffer local.
- [ ] **Task 3.3 - Pengawasan Batas Ambil Foto (*Take Limit Counter*)**:
  - Increment `current_take`. Jika `current_take >= take_limit` (maks 10-20), nonaktifkan tombol shutter secara otomatis.
- [ ] **Task 3.4 - Galeri Kurasi Foto (*Photo Selection Stage*)**:
  - Tampilan grid carousel seluruh hasil take.
  - Antarmuka pemilihan 1 set take foto terbaik oleh partisipan.

---

### FASE 4: Manajemen Frame Kreator & Rendering Output
> **Fokus**: Penyediaan bingkai kustom, pembagian hasil, dan rendering hasil unduhan.
- [ ] **Task 4.1 - Skema & Model `frames` (Templates)**:
  - Kolom: `id`, `creator_id`, `title`, `slug`, `preview_image`, `overlay_asset_path`, `layout_config` (json koordinat slot foto), `price_points`, `is_free`, `is_active`.
- [ ] **Task 4.2 - Dasbor Kreator Pengunggah Frame**:
  - Form upload SVG / PNG transparan overlay frame dengan validasi resolusi print-ready.
- [ ] **Task 4.3 - Mesin Rendering Penggabungan Foto (*Compositing Engine*)**:
  - Menggabungkan slot foto peserta dengan asset bingkai template menggunakan HTML5 Canvas / Intervention Image.
  - Tombol aksi: Cetak digital, Download High-Res `.PNG` / `.JPG`.

---

### FASE 5: Sistem Dompet Poin, Payment Gateway & Disbursement
> **Fokus**: Monetisasi platform, pembayaran top-up poin, dan penarikan saldo kreator.
- [ ] **Task 5.1 - Skema Dompet & Transaksi**:
  - Tabel `wallets` (`user_id`, `balance_points`).
  - Tabel `transactions` (`reference_id`, `user_id`, `type: topup, purchase_frame, gift, payout`, `points`, `amount_idr`, `status`).
- [ ] **Task 5.2 - Integrasi Payment Gateway (Midtrans / Xendit / Tripay)**:
  - Form pembelian paket poin (contoh: 50 poin, 100 poin).
  - Endpoint Webhook Controller untuk menangani notifikasi pembayaran sukses dan menambahkan saldo poin user secara atomic (`DB::transaction`).
- [ ] **Task 5.3 - Sistem Gift Poin ke Creator**:
  - Tombol kirim gift saat sesi berlangsung atau di profil kreator.
- [ ] **Task 5.4 - Modul Pencairan Dana Creator (*Disbursement*)**:
  - Pengajuan pencairan saldo royalti ke rekening bank.
  - Verifikasi dan persetujuan oleh Superadmin di panel admin.

---

### FASE 6: Moderasi, Privasi, Keamanan & Uji Terpadu
> **Fokus**: Perlindungan pengguna dan pembersihan data sesuai standar privasi.
- [ ] **Task 6.1 - Fitur Report & Instant Block**:
  - Modal pengaduan pelanggaran (`<x-modal name="report-modal">`).
  - Simpan laporan ke tabel `session_reports` (`reporter_id`, `reported_user_id`, `session_id`, `reason`, `evidence_snapshot`).
  - Fitur pemutusan sambungan paksa bilik jika terjadi indikasi penyalahgunaan.
- [ ] **Task 6.2 - Otomasi Pembersihan Data (*Privacy Auto-Purge*)**:
  - Laravel Scheduled Task / Command `php artisan sessions:purge-expired`:
    Menghapus file foto snapshot sementara yang tidak terpilih dan sesi kedaluwarsa (> 24 jam).
- [ ] **Task 6.3 - Pengujian Terpadu (*Feature & End-to-End Tests*)**:
  - Menulis test suite untuk alur sesi, batasan take limit, transaksi dompet, dan proteksi hak akses RBAC.

---

## 6. STATUS & PANDUAN PENGEMBANGAN SELANJUTNYA

> [!IMPORTANT]
> **Tahap Saat Ini**: Tahap pendefinisian aturan bisnis (*Business Rules Definition*) dan pemetaan tugas (*Task Planning*).  
> **Instruksi Pengembang**: Tidak ada kode aplikasi baru yang diimplementasikan pada langkah ini. Seluruh perancangan di atas telah selaras dengan arsitektur yang sudah ada di [CODING_STANDARDS.md](file:///d:/PBL-SEFRAME/CODING_STANDARDS.md) dan [DESIGN.md](file:///d:/PBL-SEFRAME/DESIGN.md). Implementasi kode akan dimulai secara bertahap mengikuti urutan Fase 1 sampai Fase 6 sesuai arahan pengguna berikutnya.
