# DOKUMENTASI PANDUAN PENGGUNA (USER MANUAL / HANDBOOK)
## Aplikasi Web SEFRAME — Online Real-Time Photobooth & Creator Frame Studio

---

**Informasi Dokumen**

| Atribut | Keterangan |
| :--- | :--- |
| **Nama Aplikasi** | SEFRAME (*Online Real-Time Photobooth*) |
| **Jenis Dokumen** | *User Manual / Application Handbook* (Perspektif QA) |
| **Cakupan Peran** | Tamu (*Guest*), Pengguna (*User*), Kreator (*Creator*), dan Superadmin (*Admin*) |
| **Bahasa** | Bahasa Indonesia |
| **Status Gambar** | *Placeholder* disediakan di setiap modul untuk pengisian tangkapan layar (*screenshot*) secara mandiri |

---

## DAFTAR ISI

- [BAB 1. Pengenalan Aplikasi & Matriks Hak Akses (Role)](#bab-1-pengenalan-aplikasi--matriks-hak-akses-role)
  - [1.1 Gambaran Umum SEFRAME](#11-gambaran-umum-seframe)
  - [1.2 Pembagian Peran & Hak Akses](#12-pembagian-peran--hak-akses)
  - [1.3 Ringkasan Ekosistem Token](#13-ringkasan-ekosistem-token)
- [BAB 2. Panduan Umum (Halaman Depan & Autentikasi)](#bab-2-panduan-umum-halaman-depan--autentikasi)
  - [2.1 Halaman Depan (Landing Page) & Demo Studio](#21-halaman-depan-landing-page--demo-studio)
  - [2.2 Registrasi Akun Pengguna (User)](#22-registrasi-akun-pengguna-user)
  - [2.3 Registrasi Akun Kreator Frame (Creator)](#23-registrasi-akun-kreator-frame-creator)
  - [2.4 Masuk ke Aplikasi (Login Email & Google OAuth)](#24-masuk-ke-aplikasi-login-email--google-oauth)
  - [2.5 Lupa & Reset Kata Sandi (Forgot / Reset Password)](#25-lupa--reset-kata-sandi-forgot--reset-password)
  - [2.6 Pengaturan Tema (Light / Dark Mode) & Keluar (Logout)](#26-pengaturan-tema-light--dark-mode--keluar-logout)
- [BAB 3. Panduan Pengguna (User & Tamu Bilik)](#bab-3-panduan-pengguna-user--tamu-bilik)
  - [3.1 Dashboard Pengguna & Galeri Hasil Foto](#31-dashboard-pengguna--galeri-hasil-foto)
  - [3.2 Menjelajahi Katalog Frame & Sesi Terbuka](#32-menjelajahi-katalog-frame--sesi-terbuka)
  - [3.3 Top-Up Token Pembayaran (Midtrans Snap)](#33-top-up-token-pembayaran-midtrans-snap)
  - [3.4 Alur Lengkap Bilik Photobooth Live (7 Tahap)](#34-alur-lengkap-bilik-photobooth-live-7-tahap)
    - [Tahap 1: Membuat Sesi Bilik Baru (Host)](#tahap-1-membuat-sesi-bilik-baru-host)
    - [Tahap 2: Mengundang & Masuk ke Bilik (Kode Sesi / Tautan)](#tahap-2-mengundang--masuk-ke-bilik-kode-sesi--tautan)
    - [Tahap 3: Memilih & Menukar Kotak (Slot) Foto](#tahap-3-memilih--menukar-kotak-slot-foto)
    - [Tahap 4: Memulai Sesi Foto 4 Menit, Jepret Serentak, & Suara](#tahap-4-memulai-sesi-foto-4-menit-jepret-serentak--suara)
    - [Kontrol Keamanan Host (Keluarkan Peserta & Hentikan Sesi)](#kontrol-keamanan-host-keluarkan-peserta--hentikan-sesi)
    - [Tahap 5: Pembayaran Sesi dengan Token](#tahap-5-pembayaran-sesi-dengan-token)
    - [Tahap 6 & 7: Sinkronisasi & Unduh Hasil HD](#tahap-6--7-sinkronisasi--unduh-hasil-hd)
  - [3.5 Menghapus Riwayat Sesi Bilik secara Permanen](#35-menghapus-riwayat-sesi-bilik-secara-permanen)
- [BAB 4. Panduan Kreator Frame (Creator Studio)](#bab-4-panduan-kreator-frame-creator-studio)
  - [4.1 Dashboard Studio Creator](#41-dashboard-studio-creator)
  - [4.2 Mengelola Katalog Frame Studio](#42-mengelola-katalog-frame-studio)
  - [4.3 Membuat Desain Frame Baru (2 Langkah)](#43-membuat-desain-frame-baru-2-langkah)
    - [Langkah 1: Memilih Format & Rasio Aspek Bingkai](#langkah-1-memilih-format--rasio-aspek-bingkai)
    - [Langkah 2: Visual Slot Editor & Publikasi Frame](#langkah-2-visual-slot-editor--publikasi-frame)
  - [4.4 Pengujian Live Compositor (Solo Creator Testing)](#44-pengujian-live-compositor-solo-creator-testing)
  - [4.5 Mengubah Desain, Rotasi Slot, & Menghapus Frame](#45-mengubah-desain-rotasi-slot--menghapus-frame)
  - [4.6 Penukaran Token Royalti & Riwayat Pencairan Dana](#46-penukaran-token-royalti--riwayat-pencairan-dana)
- [BAB 5. Panduan Superadmin (Control Plane)](#bab-5-panduan-superadmin-control-plane)
  - [5.1 Dashboard Superadmin (Control Plane)](#51-dashboard-superadmin-control-plane)
  - [5.2 Manajemen Pengguna (User Management)](#52-manajemen-pengguna-user-management)
  - [5.3 Manajemen Sesi Perangkat (Session Management)](#53-manajemen-sesi-perangkat-session-management)
  - [5.4 Manajemen Pembayaran & Ekonomi Token](#54-manajemen-pembayaran--ekonomi-token)
    - [5.4.1 Konfigurasi Gateway Pembayaran Midtrans](#541-konfigurasi-gateway-pembayaran-midtrans)
    - [5.4.2 Tata Kelola Rate Token (Maker-Checker)](#542-tata-kelola-rate-token-maker-checker)
    - [5.4.3 Tata Kelola Promo Bonus Token (Maker-Checker)](#543-tata-kelola-promo-bonus-token-maker-checker)
    - [5.4.4 Manajemen & Review Transaksi Top-Up + Clawback](#544-manajemen--review-transaksi-top-up--clawback)
    - [5.4.5 Persetujuan & Transfer Penukaran Token Kreator](#545-persetujuan--transfer-penukaran-token-kreator)
    - [5.4.6 Audit Buku Besar Token 1 Aplikasi & Deteksi Fraud](#546-audit-buku-besar-token-1-aplikasi--deteksi-fraud)
  - [5.5 Laravel System & Activity Logs (Khusus Superadmin)](#55-laravel-system--activity-logs-khusus-superadmin)
- [BAB 6. Lampiran QA (Referensi Status, Timer Otomatis, & Matriks Verifikasi)](#bab-6-lampiran-qa-referensi-status-timer-otomatis--matriks-verifikasi)
  - [6.1 Daftar Batas Waktu Otomatis (Lifecycle Timers)](#61-daftar-batas-waktu-otomatis-lifecycle-timers)
  - [6.2 Daftar Status Transaksi Top-Up & Penukaran Kreator](#62-daftar-status-transaksi-top-up--penukaran-kreator)

---

## BAB 1. Pengenalan Aplikasi & Matriks Hak Akses (Role)

### 1.1 Gambaran Umum SEFRAME
**SEFRAME** adalah aplikasi web *photobooth online* secara *real-time* yang memungkinkan dua atau lebih pengguna di lokasi berbeda masuk ke dalam satu ruang bilik virtual yang sama, menyinkronkan kamera dan suara, melakukan hitung mundur jepret serentak, serta menggabungkan hasil foto ke dalam bingkai (*frame*) karya kreator secara otomatis.

### 1.2 Pembagian Peran & Hak Akses
Aplikasi menerapkan pembagian hak akses berbasis peran (*Role-Based Access Control*) sebagai berikut:

| Peran (*Role*) | Kode Role | Akses Utama | Batasan Penting |
| :--- | :--- | :--- | :--- |
| **Tamu (*Guest*)** | *(Tanpa Login)* | Mengakses Halaman Depan (`/`), Demo Studio, Katalog Sesi Terbuka (`/user/sessions`), dan bergabung ke Bilik Live lewat link `/room/{code}` atau kode sesi `SF-XXXXX`. | Tidak dapat membuat bilik baru, tidak memiliki dompet token, dan tidak dapat mengakses dashboard atau panel kreator/admin. |
| **Pengguna (*User*)** | `user` | Dashboard Pengguna (`/user/dashboard`), Katalog Frame (`/frames`), membuat & memimpin Bilik Photobooth, Top-Up Token (`/topup`), serta menyimpan & mengunduh hasil foto HD (retensi 7 hari). | Token bersifat *closed-loop* (hanya untuk membuka sesi/frame, tidak dapat diuangkan). Tidak dapat masuk ke Studio Kreator maupun Panel Superadmin. |
| **Kreator (*Creator*)** | `creator` | Seluruh fitur dasar pengguna (katalog, top-up, bergabung/membuat bilik), ditambah Studio Kreator (`/creator/dashboard`), editor visual frame (`/creator/frames`), *Live Compositor*, serta **Penukaran Token Royalti** (`/creator/payouts`). | Hanya dapat mengubah/menghapus frame miliknya sendiri. Tidak dapat mengakses Panel Superadmin (`/admin/*`). |
| **Superadmin (*Admin*)** | `superadmin` | Akses penuh Control Plane (`/admin/dashboard`): Manajemen User, Manajemen Sesi Perangkat, Konfigurasi Midtrans, Tata Kelola Rate & Promo (*Maker-Checker*), Review Top-Up & Clawback, Persetujuan & Transfer Payout Kreator, Audit Buku Besar Token, **Laravel System & Activity Logs** (`/admin/logs`), serta akses ke Studio Kreator. | Akun tidak boleh menonaktifkan, menurunkan role, atau menghapus akun dirinya sendiri. Persetujuan Rate & Promo menerapkan prinsip *Maker-Checker* (pembuat tidak dapat menyetujui pengajuannya sendiri). |

### 1.3 Ringkasan Ekosistem Token
1. **Token Percobaan Gratis:** Setiap pengguna baru (registrasi email maupun Google OAuth) otomatis menerima **3 token percobaan gratis** di dompetnya.
2. **Top-Up Pengguna:** Pengguna membeli token dengan mata uang Rupiah (IDR) melalui **Midtrans Snap** sesuai kurs aktif (*Token Rate*) dan promo yang berlaku.
3. **Penggunaan Sesi:** Saat sesi bilik foto diselesaikan dan dibayar oleh Host/Pembayar, token dipotong sesuai `unlock_cost` (harga frame, minimal 1 token).
4. **Royalti Kreator & Pencairan:** Token yang dibelanjakan pada frame milik kreator otomatis dikreditkan ke dompet kreator (`ROYALTY`). Kreator dapat mengajukan penukaran token menjadi dana Rupiah ke rekening bank/e-wallet yang diproses oleh Superadmin.

---

## BAB 2. Panduan Umum (Halaman Depan & Autentikasi)

### 2.1 Halaman Depan (*Landing Page*) & Demo Studio
**URL:** `/`

**Penjelasan Fitur:**
Halaman pembuka yang menampilkan konsep *split-frame* SEFRAME, pratinjau bingkai publik terbaru yang dipublikasikan kreator, tombol ajakan (*CTA*) pendaftaran Pengguna maupun Kreator, serta kartu interaktif **"KLIK UNTUK COBA"** untuk membuka modal simulasi *Demo Studio*.

![Gambar 01: Tampilan Halaman Depan (Landing Page) SEFRAME dan Demo Studio](screenshots/01_landing_page.png)
*Gambar 01. Tampilan Halaman Depan (Landing Page) SEFRAME dan Demo Studio*
**Langkah Penggunaan:**
1. Buka alamat utama aplikasi di browser (`http://127.0.0.1:8000` atau domain produksi).
2. Klik kartu pratinjau **"KLIK UNTUK COBA"** di sisi kanan hero untuk mencoba simulasi demo photobooth tanpa harus membuat akun terlebih dahulu.
3. Gulir ke bawah untuk meninjau daftar frame publik terbaru yang tersedia.
4. Klik **"Buat Sesi Pertamamu"** untuk mendaftar sebagai Pengguna, atau klik **"Gabung Creator"** untuk mendaftar sebagai Kreator Frame. *(Jika sudah login, tombol otomatis berubah menjadi **"Buka Sesi Saya"**).*

---

### 2.2 Registrasi Akun Pengguna (*User*)
**URL:** `/register`

**Penjelasan Fitur:**
Formulir pembuatan akun pengguna reguler (role otomatis: `user`). Setelah berhasil mendaftar, sistem langsung membuat dompet token dan memberikan **3 token percobaan gratis**.

![Gambar 02: Halaman Registrasi Akun Pengguna (`/register`)](screenshots/02_register_user.png)
*Gambar 02. Halaman Registrasi Akun Pengguna (`/register`)*
**Langkah Penggunaan:**
1. Buka halaman `/register` atau klik tombol **"Buat Sesi Pertamamu"** dari halaman depan.
2. Isi **Nama Lengkap**, **Email** (harus unik dan belum terdaftar), **Password** (minimal 8 karakter), dan **Konfirmasi Password**.
3. Klik tombol **"Daftar Akun Pengguna & Buka Bilik →"**.
4. Sistem akan otomatis login, mencatat aktivitas pendaftaran (`auth.registered`), mengkreditkan token percobaan gratis, lalu mengarahkan Anda ke `/user/dashboard`.
5. *(Opsional)* Jika ingin mendaftar langsung menggunakan Google, klik tombol daftar/masuk dengan Google.

---

### 2.3 Registrasi Akun Kreator Frame (*Creator*)
**URL:** `/creator/register`

**Penjelasan Fitur:**
Portal pendaftaran khusus bagi desainer yang ingin mengunggah bingkai photobooth dan memperoleh royalti token (role otomatis: `creator`).

![Gambar 03: Halaman Registrasi Akun Kreator (`/creator/register`)](screenshots/03_register_creator.png)
*Gambar 03. Halaman Registrasi Akun Kreator (`/creator/register`)*
**Langkah Penggunaan:**
1. Buka halaman `/creator/register` atau klik **"Gabung Creator"** di halaman depan / tautan di halaman register biasa.
2. Masukkan **Nama Lengkap / Nama Studio**, **Email**, **Password**, dan **Konfirmasi Password**.
3. Kirim formulir pendaftaran.
4. Sistem secara otomatis menetapkan role `creator` dan mengarahkan Anda ke **Studio Desain** (`/creator/dashboard`).

---

### 2.4 Masuk ke Aplikasi (*Login Email & Google OAuth*)
**URL:** `/login` (dan Google OAuth `/auth/google/redirect`)

**Penjelasan Fitur:**
Halaman autentikasi dengan email & password (dilengkapi pembatasan *rate-limit* 10 percobaan per menit untuk keamanan *brute-force*) serta opsi masuk cepat melalui akun Google. Hanya akun dengan status **Aktif (`is_active = true`)** yang diizinkan masuk.

![Gambar 04: Halaman Login (`/login`)](screenshots/04_login.png)
*Gambar 04. Halaman Login (`/login`)*
**Langkah Penggunaan (Email & Password):**
1. Buka halaman `/login` atau klik tombol **"Masuk"** di bilah atas.
2. Masukkan **Email** dan **Password** yang terdaftar.
3. *(Opsional)* Centang opsi **Ingat Saya (*Remember Me*)** bila menggunakan perangkat pribadi.
4. Klik tombol masuk. Sistem akan memverifikasi kredensial dan status aktif akun, lalu mengarahkan otomatis ke dashboard masing-masing role (`/user/dashboard`, `/creator/dashboard`, atau `/admin/dashboard`).
5. Jika email/password salah atau akun sedang dinonaktifkan admin, pesan galat akan muncul dan percobaan gagal dicatat oleh sistem (`auth.login_failed`).

**Langkah Penggunaan (Google OAuth):**
1. Pada halaman login (atau halaman register dengan parameter `?role=creator`), klik tombol masuk dengan **Google**.
2. Pilih akun Google Anda pada jendela persetujuan Google.
3. Setelah berhasil, sistem otomatis menautkan `google_id` dan foto profil (*avatar*), lalu mengarahkan ke dashboard sesuai role akun.

---

### 2.5 Lupa & Reset Kata Sandi (*Forgot / Reset Password*)
**URL:** `/forgot-password` dan `/reset-password`

**Penjelasan Fitur:**
Fasilitas pemulihan akun apabila pengguna lupa kata sandi (dibatasi maksimal 5 kali permintaan per menit).

![Gambar 05: Halaman Lupa Kata Sandi & Reset Kata Sandi](screenshots/05_forgot_password.png)
*Gambar 05. Halaman Lupa Kata Sandi & Reset Kata Sandi*
**Langkah Penggunaan:**
1. Dari halaman `/login`, klik tautan **Lupa Password** (`/forgot-password`).
2. Masukkan alamat **Email** akun Anda dan kirim formulir.
3. Anda akan diarahkan ke halaman `/reset-password`.
4. Masukkan **Password Baru** beserta **Konfirmasi Password**, lalu simpan.
5. Jika sesi reset habis, sistem meminta Anda mengulang dari `/forgot-password`. Setelah berhasil, Anda diarahkan ke `/login` untuk masuk dengan password baru.

---

### 2.6 Pengaturan Tema (*Light / Dark Mode*) & Keluar (*Logout*)
**Lokasi:** Bilah Navigasi Atas (*Header*) di semua halaman.

**Langkah Penggunaan:**
1. **Mengubah Tema:** Klik ikon matahari/bulan pada komponen pengalih tema di pojok kanan atas untuk berpindah antara mode terang (*Light*) dan mode gelap (*Dark*). Pilihan tersimpan di memori browser (`seframe-theme`).
2. **Keluar Akun:** Klik tombol **"Keluar"** di pojok kanan atas. Sistem mencatat jejak `auth.logged_out`, mengakhiri sesi aktif, dan mengarahkan kembali ke halaman `/login`.

---

## BAB 3. Panduan Pengguna (*User* & Tamu Bilik)

### 3.1 Dashboard Pengguna & Galeri Hasil Foto
**URL:** `/user/dashboard`

**Penjelasan Fitur:**
Pusat kendali bagi pengguna dengan role `user` yang menampilkan:
- **Banner Notifikasi Penolakan Top-Up (jika ada):** Menampilkan alasan penolakan review dan panduan pengembalian dana.
- **4 Kartu Metrik:**
  1. **Status Bilik:** Menunjukkan apakah kamera siap atau terdapat bilik aktif (beserta kode sesinya).
  2. **Saldo Token:** Jumlah saldo token terkini di dompet *closed-loop*.
  3. **Sesi Selesai:** Perbandingan sesi selesai terhadap total sesi milik Anda.
  4. **Galeri Foto / Ringkasan:** Jumlah foto HD yang tersimpan pada akun Anda.
- **Galeri Strip & Foto Tersimpan:** Seluruh hasil foto HD sesi yang telah dibayar disimpan di akun Host selama **7 hari** sebelum dibersihkan otomatis.
- **Pilihan Frame Cepat:** Daftar 12 frame aktif terbaru yang dapat difilter berdasarkan jumlah kotak (*slot*).

![Gambar 06: Halaman Dashboard Pengguna (`/user/dashboard`)](screenshots/06_user_dashboard.png)
*Gambar 06. Halaman Dashboard Pengguna (`/user/dashboard`)*
**Langkah Penggunaan:**
1. Klik **"Buat Sesi Baru"** untuk memilih bingkai di katalog (`/frames`).
2. Klik **"Gabung Sesi Teman"** untuk membuka dialog input kode ruangan (`SF-XXXXX`) dan masuk ke bilik milik teman.
3. Pada bagian Galeri Strip, klik hasil sesi yang telah selesai dan dibayar untuk melihat atau mengunduh ulang foto HD (selama masih dalam masa retensi 7 hari).

---

### 3.2 Menjelajahi Katalog Frame & Sesi Terbuka
**URL:** `/frames` (Katalog Frame) dan `/user/sessions` (Daftar Sesi Terbuka)

**Penjelasan Fitur:**
- **Katalog Frame (`/frames`):** Menampilkan seluruh frame berstatus aktif yang dibuat oleh para kreator, lengkap dengan saldo token pengguna saat ini, jumlah kotak foto (*slot*), harga token (*Gratis* atau *Premium*), pencarian berdasarkan judul/deskripsi/kreator, filter rasio aspek (`1:3`, `2:3`, `1:1`, `16:9`), filter tipe (*Gratis/Premium*), dan filter pembuat (*Creator*).
- **Sesi Terbuka (`/user/sessions`):** Menampilkan hingga 30 bilik yang masih dalam status ruang tunggu (`waiting`/`ready` dan belum dimulai) beserta jumlah peserta online vs kapasitas dan sisa waktu tunggu.

![Gambar 07: Halaman Katalog Frame (`/frames`) & Sesi Terbuka (`/user/sessions`)](screenshots/07_frames_catalog.png)
*Gambar 07. Halaman Katalog Frame (`/frames`) & Sesi Terbuka (`/user/sessions`)*
**Langkah Penggunaan (Katalog Frame):**
1. Klik menu **"Koleksi Frame"** pada navigasi atas (atau tombol **"+ Buat Sesi Baru"**).
2. Gunakan bilah pencarian atau filter **Rasio**, **Tipe Harga**, dan **Creator** untuk menemukan bingkai yang sesuai.
3. Klik tombol **"Sesi Terbuka →"** di kanan atas jika ingin melihat daftar bilik terbuka yang dapat diikuti.
4. Pada kartu frame yang diinginkan, pilih untuk membuat sesi bilik baru menggunakan frame tersebut.

---

### 3.3 Top-Up Token Pembayaran (*Midtrans Snap*)
**URL:** `/topup`

**Penjelasan Fitur:**
Halaman pembelian token resmi menggunakan gateway **Midtrans Snap**. Fitur ini menerapkan perhitungan harga sisi server:
- **Quote Sekali Pakai:** Berlaku selama **10 menit**, menghitung token dasar (*pembulatan floor*) + bonus promo terbaik secara otomatis (promo tidak bertumpuk/*no stacking*).
- **Anti-Fraud & Keamanan:** Maksimal 3 transaksi *pending* bersamaan dan maksimal 10 transaksi per jam per pengguna. Transaksi dengan nominal besar (**≥ Rp2.500.000**) otomatis berstatus **`REVIEW`** untuk verifikasi manual oleh Superadmin sebelum token dikreditkan.
- **Riwayat Top-Up:** Menampilkan 15 transaksi terakhir beserta status dan tombol sinkronisasi status.

![Gambar 08: Halaman Top-Up Token (`/topup`) & Jendela Pembayaran Midtrans Snap](screenshots/08_user_topup.png)
*Gambar 08. Halaman Top-Up Token (`/topup`) & Jendela Pembayaran Midtrans Snap*
**Langkah Penggunaan:**
1. Klik menu **"Top Up Token"** pada navigasi atas (menampilkan saldo terkini Anda).
2. Pilih salah satu nominal cepat (*Rp10.000, Rp25.000, Rp50.000, Rp100.000, Rp250.000*) atau ketik nominal kustom sesuai batas min/maks & kelipatan yang tertera.
3. Tunggu kotak **Rincian Quote** muncul yang memperlihatkan **Token Dasar**, **Bonus Promo** (bila memenuhi syarat), **Total Diterima**, dan sisa pembulatan (bila ada).
4. Klik tombol **"Bayar dengan Midtrans"**.
5. Jendela **Midtrans Snap** akan terbuka. Pilih metode pembayaran (QRIS, Virtual Account, E-Wallet, Kartu, dll.) dan selesaikan pembayaran dalam batas waktu Snap (60 menit).
6. Setelah pembayaran selesai di pop-up Midtrans (atau bila menggunakan lingkungan lokal tanpa webhook), klik tombol **Sinkronkan / Cek Status** pada daftar riwayat untuk memperbarui status ke **`CREDITED`** dan menambah saldo token secara instan.
7. **Jika Transaksi Berstatus `Dalam Review`:** Tunggu verifikasi Superadmin. Apabila disetujui, token masuk ke dompet. Apabila ditolak (`Ditolak Admin`), kotak merah **"PENOLAKAN TOP-UP"** akan tampil berisi alasan penolakan dan tombol **"Lihat Cara Pengembalian Dana"**.

---

### 3.4 Alur Lengkap Bilik Photobooth Live (7 Tahap)
**URL:** `/user/sessions/{uuid}` (atau `/room/{code}` untuk bergabung lewat tautan cepat)

**Penjelasan Fitur:**
Ruang bilik foto interaktif *real-time* yang menghubungkan kamera dan mikrofon antar peserta dalam satu bingkai sinkron. Pada bagian atas bilik terdapat bilah **Progress Stepper 7 Tahap** (`1. Buat Sesi` → `2. Salin Link` → `3. Pilih Frame` → `4. Foto & Suara` → `5. Payment` → `6. Unduh HD` → `7. Selesai`), pengatur waktu hitung mundur, kode ruangan (`SF-XXXXX`), serta menu opsi titik tiga.

![Gambar 09: Tampilan Ruang Bilik Photobooth Live (`/user/sessions/{uuid}`)](screenshots/09_user_live_session.png)
*Gambar 09. Tampilan Ruang Bilik Photobooth Live (`/user/sessions/{uuid}`)*
#### Tahap 1: Membuat Sesi Bilik Baru (Host)
1. Pastikan Anda sudah login dan memiliki saldo token minimal sama dengan biaya sesi (*minimal 1 token*). Jika saldo kurang atau dompet dibekukan, sistem akan menolak pembuatan bilik dan menampilkan pesan untuk Top-Up terlebih dahulu.
2. Dari Katalog Frame (`/frames`), pilih frame yang diinginkan, isi **Judul Sesi** (opsional) dan **Nama Partner** (opsional), lalu klik buat sesi.
3. Bilik baru dibuat dalam status `ready` dengan **waktu tunggu 5 menit** (*countdown* ruang tunggu). Anda otomatis menjadi **HOST**.
   > *Catatan QA: Jika sesi tidak dimulai dalam 5 menit (peringatan muncul saat sisa ≤ 60 detik), bilik akan dihapus otomatis dan Anda perlu membuat sesi baru.*

#### Tahap 2: Mengundang & Masuk ke Bilik (Kode Sesi / Tautan)
1. **Sebagai Host:** Klik tahap **"2. Salin Link"** pada stepper atau klik menu titik tiga → **"Salin Link Undangan"**, atau salin **Kode Sesi (`SF-XXXXX`)** pada header bilik, lalu kirim ke partner/teman Anda.
2. **Sebagai Teman / Partner (User Login maupun Guest tanpa Login):**
   - **Cara A (Tautan Langsung):** Buka tautan `/room/{code}` atau `/user/sessions/{uuid}` yang dibagikan Host di browser.
   - **Cara B (Kode Ruangan):** Buka menu **"Gabung Sesi Teman"** di Dashboard atau halaman Sesi Terbuka, masukkan kode `SF-XXXXX`, lalu klik gabung.
3. Izinkan akses **Kamera** dan **Mikrofon** saat browser meminta izin.
4. Jumlah peserta akan terpantau di lencana `X / N Peserta` (kapasitas bilik selalu sama dengan jumlah kotak/slot pada frame).

#### Tahap 3: Memilih & Menukar Kotak (*Slot*) Foto
1. Sebelum sesi dimulai (selama waktu tunggu), setiap peserta **wajib memilih dan mengklaim kotak/slot foto** masing-masing pada preview bingkai.
2. Kotak yang sudah diklaim peserta lain saat waktu tunggu **tidak dapat direbut** oleh peserta lain (ditolak dengan pesan kotak sudah dipilih).
3. **Saat sesi berlangsung** (atau menggunakan mode tukar/acak): Peserta atau Host dapat melakukan **Tukar Posisi Kotak (*Swap Slots*)** atau **Acak Posisi (*Randomize*)**; sistem akan memindahkan feed kamera dan pratinjau kotak secara otomatis.

#### Tahap 4: Memulai Sesi Foto 4 Menit, Jepret Serentak, & Suara
**Syarat Wajib Sebelum Host Memulai Sesi:**
- Jumlah peserta online harus penuh sesuai kapasitas kotak frame (*room full*).
- Seluruh kotak foto pada frame sudah terpilih (*all slots selected*).
- Host memiliki saldo token minimal sebesar `unlock_cost`.

**Langkah Penggunaan:**
1. Setelah seluruh syarat terpenuhi, Host menekan tombol **Mulai Sesi** untuk mengaktifkan timer durasi sesi **4 menit (240 detik)**.
2. Gunakan fitur komunikasi **Suara (*Voice*)** di bilik untuk berkoordinasi pose dengan partner.
3. Untuk mengambil gambar bersama, Host menekan tombol **Jepret Sinkron** (`trigger_shutter`). Sistem mengirim sinyal hitung mundur server agar **semua perangkat menjepret pada milidetik yang sama**.
4. Anda dapat mengambil beberapa kali jepretan (*take*) selama 4 menit berjalan. Selama belum dibayar, hanya preview resolusi rendah yang disinkronkan agar ringan; file foto HD asli tetap aman di memori lokal perangkat peserta.
5. Setelah selesai berfoto (atau waktu 4 menit habis), klik **Selesai Pemotretan** untuk masuk ke tahap pembayaran (status berubah menjadi `awaiting_payment` dengan batas waktu bayar **2 menit / 120 detik**).

#### Kontrol Keamanan Host (Keluarkan Peserta & Hentikan Sesi)
- **Mengeluarkan Peserta (*Kick*):** Apabila partner terputus atau salah peserta masuk sehingga kotaknya terkunci, Host dapat mengeluarkan peserta tersebut. Kotak akan langsung dikosongkan kembali dan peer/user tersebut diblokir agar tidak bisa langsung masuk kembali ke bilik yang sama. *(Host tidak bisa mengeluarkan dirinya sendiri).*
- **Menghentikan Sesi:** Host dapat membuka menu titik tiga → **"Hentikan Sesi"** (sebelum bayar, sesi dibatalkan untuk semua peserta dan segera dihapus; setelah bayar, opsi berbunyi **"Tutup & Selesaikan Sesi"** sehingga hasil tetap tersimpan 7 hari).

#### Tahap 5: Pembayaran Sesi dengan Token
1. Pada tahap **`5. Payment`**, sistem menampilkan total biaya token yang harus dibayar (`unlock_cost`).
2. Pastikan pembayaran diselesaikan sebelum batas waktu **2 menit (120 detik)** berakhir, jika tidak sesi yang belum dibayar beserta fotonya akan terhapus otomatis.
3. Klik bayar dengan token. Saldo token pembayar akan dipotong melalui buku besar ledger, dan **royalti token otomatis dikirim ke dompet Kreator pemilik frame** (bila frame dibuat oleh akun `creator`).
4. Status sesi berubah menjadi `completed` (`is_paid = true`) dan jendela waktu unduh live **2 menit (120 detik)** dimulai.

#### Tahap 6 & 7: Sinkronisasi & Unduh Hasil HD
1. Sesaat setelah pembayaran berhasil, browser otomatis mengunggah foto per slot beserta **Strip HD Gabungan (*Composite*)** ke server dan banner hijau **"Pembayaran Berhasil — Foto HD Tersimpan & Siap Diunduh!"** akan muncul.
2. Klik **"Unduh Strip HD (.PNG)"** untuk mengunduh hasil akhir yang sudah terpasang rapi ke dalam bingkai.
3. Klik **"Unduh Semua Jepretan"** untuk mengunduh seluruh hasil take HD.
4. Klik **"Tutup Bilik & Ke Galeri →"** untuk kembali ke Dashboard. Apabila batas waktu unduh live 2 menit habis, bilik live otomatis ditutup, namun **hasil foto HD tetap tersimpan aman pada akun Host selama 7 hari**.

---

### 3.5 Menghapus Riwayat Sesi Bilik secara Permanen
**Lokasi:** Dashboard Pengguna (`/user/dashboard`) atau daftar sesi milik Host.

**Penjelasan Fitur:**
Menghapus satu sesi bilik secara permanen beserta seluruh berkas foto HD dari penyimpanan server/cloud dan catatan sinyal WebRTC. Hanya Host pemilik sesi (atau Superadmin) yang berhak menghapusnya.

**Langkah Penggunaan:**
1. Buka **Dashboard Pengguna** (`/user/dashboard`), cari kartu riwayat sesi yang ingin dihapus.
2. Klik tombol **Hapus Sesi**, lalu konfirmasi pada dialog peringatan.
3. Sistem langsung menghapus file fisik dan record database (`photo_session.deleted`), lalu menampilkan notifikasi bahwa bilik dan seluruh fotonya telah dihapus permanen.

---

## BAB 4. Panduan Kreator Frame (*Creator Studio*)

### 4.1 Dashboard Studio Creator
**URL:** `/creator/dashboard`

**Penjelasan Fitur:**
Halaman utama bagi akun `creator` (dan `superadmin`) yang merangkum performa desain frame dan pendapatan royalti:
- Sinkronisasi otomatis royalti sesi berbayar historis yang belum terkredit saat halaman dibuka.
- Statistik jumlah frame (Total, Aktif, Draf, Total Slot).
- Metrik pemakaian real: total pemakaian sesi, kenaikan mingguan (7 hari terakhir), jumlah sesi berbayar, total foto HD yang dihasilkan, total royalti token yang diperoleh, serta ringkasan saldo siap cair.
- Daftar 6 frame terbaru beserta jumlah sesinya.

![Gambar 10: Halaman Dashboard Studio Creator (`/creator/dashboard`)](screenshots/10_creator_dashboard.png)
*Gambar 10. Halaman Dashboard Studio Creator (`/creator/dashboard`)*
---

### 4.2 Mengelola Katalog Frame Studio
**URL:** `/creator/frames`

**Penjelasan Fitur:**
Daftar seluruh frame yang berada di bawah kendali kreator (untuk kreator biasa hanya frame miliknya sendiri; untuk superadmin dapat melihat seluruh frame kreator). Dilengkapi statistik ringkas (Total Frame, Frame Gratis, Frame Premium, Total Slot), pencarian kata kunci, filter berdasarkan rasio, harga, serta pembuat/pengubah.

![Gambar 11: Halaman Katalog Frame Kreator (`/creator/frames`)](screenshots/11_creator_frames.png)
*Gambar 11. Halaman Katalog Frame Kreator (`/creator/frames`)*
**Langkah Penggunaan:**
1. Klik menu **"Katalog Frame"** pada navigasi atas.
2. Gunakan bilah pencarian/filter untuk mencari desain tertentu.
3. Klik kartu/judul frame untuk membuka **Live Compositor Preview** (`/creator/frames/{frame}`), klik **Edit** untuk memodifikasi, atau klik **"+ Rancang Frame"** untuk membuat frame baru.

---

### 4.3 Membuat Desain Frame Baru (2 Langkah)

#### Langkah 1: Memilih Format & Rasio Aspek Bingkai
**URL:** `/creator/frames/select-ratio`

**Penjelasan Fitur:**
Halaman pemilih proporsi kanvas awal sebelum masuk ke editor visual. Tersedia 4 format standar photobooth:

| Format Rasio | Label di UI | Dimensi Kanvas Standar | Slot Ideal | Standar Cetak |
| :--- | :--- | :--- | :--- | :--- |
| **`2:3`** *(Populer)* | 2:3 Standar (Potret 4R) | `800 × 1200 px` | 2 – 4 Slot | Kertas 4R |
| **`1:3`** | 1:3 Strip (Strip Vertikal) | `600 × 1800 px` | 3 – 4 Slot | Photostrip 2×6" |
| **`1:1`** | 1:1 Square (Polaroid) | `800 × 800 px` | 1 – 2 Slot | Square Print |
| **`16:9`** | 16:9 Lebar (Landscape) | `1280 × 720 px` | 1 – 3 Slot | Layar Sinematik |

![Gambar 12: Halaman Pilih Format & Rasio Aspek Bingkai (`/creator/frames/select-ratio`)](screenshots/12_creator_select_ratio.png)
*Gambar 12. Halaman Pilih Format & Rasio Aspek Bingkai (`/creator/frames/select-ratio`)*
**Langkah Penggunaan:**
1. Klik menu **"Rancang Frame"** di navigasi atas (atau tombol buat frame di Katalog).
2. Pilih salah satu dari 4 kartu rasio (misal klik **"Pilih Rasio 2:3 →"**). Anda juga dapat mengklik **"Lewati & Gunakan Standar (2:3) →"** untuk langsung masuk ke editor.

#### Langkah 2: Visual Slot Editor & Publikasi Frame
**URL:** `/creator/frames/create`

**Penjelasan Fitur:**
Editor visual interaktif untuk mengunggah desain overlay transparan dan menentukan koordinat kotak foto tanpa menulis kode JSON secara manual. Perubahan posisi slot sementara otomatis disimpan di memori browser lokal laptop pengguna (*auto-save draft*) dan baru dikirim ke server saat tombol simpan ditekan.

![Gambar 13: Halaman Visual Slot Editor (`/creator/frames/create`)](screenshots/13_creator_frame_create.png)
*Gambar 13. Halaman Visual Slot Editor (`/creator/frames/create`)*
**Langkah Penggunaan:**
1. *(Opsional)* Anda tetap dapat mengganti tab **Rasio Aspek Bingkai** (`2:3`, `1:3`, `1:1`, `16:9`) secara langsung di atas kanvas.
2. Unggah **File Desain Frame (*Overlay*)** berformat **`.png` transparan atau `.svg`** dengan ukuran maksimal **10 MB**. Bagian transparan pada PNG akan menjadi jendela tempat foto pengguna terlihat.
3. Pada kanvas sebelah kiri:
   - Tambah atau hapus slot foto sesuai jumlah foto dalam frame (minimal 1 slot).
   - Geser (*drag*) dan ubah ukuran (*resize*) kotak slot tepat di atas area lubang transparan overlay Anda.
   - Atur urutan slot (`order`), label kotak, atau sudut rotasi bila diperlukan.
4. Pada panel detail sebelah kanan, isi:
   - **Nama Desain Frame** *(wajib, maks. 120 karakter)*.
   - **Deskripsi Frame** *(opsional, maks. 500 karakter)*.
   - **Harga Poin / Token** *(wajib, bilangan bulat ≥ 0; isi `0` untuk frame gratis atau nilai ≥ 1 untuk frame berbayar/premium)*.
5. Klik tombol **"Reset Draft"** di toolbar atas apabila ingin membuang draft browser lokal dan mengulang dari awal.
6. Klik tombol **"Simpan & Publikasikan Frame"**. Setelah tersimpan, sistem mencatat audit `frame.created` dan langsung mengarahkan Anda ke halaman **Live Compositor Preview**.

---

### 4.4 Pengujian Live Compositor (*Solo Creator Testing*)
**URL:** `/creator/frames/{frame}`

**Penjelasan Fitur:**
Halaman uji coba *rendering* 2-lapis (*2-Layer Compositor*) langsung di browser untuk memastikan foto berada tepat di dalam slot dan tidak terpotong salah oleh overlay bingkai. Dilengkapi fitur **Pengujian Sesi Foto Mandiri (*Solo Creator*)** sehingga kreator dapat menguji seluruh slot dengan kamera/foto sendiri tanpa menunggu partner lain.

![Gambar 14: Halaman Live Compositor Preview (`/creator/frames/{frame}`)](screenshots/14_creator_frame_show.png)
*Gambar 14. Halaman Live Compositor Preview (`/creator/frames/{frame}`)*
**Langkah Penggunaan:**
1. Setelah membuat atau membuka detail sebuah frame, periksa tampilan hasil render di sisi kiri.
2. Gunakan panel **Pengujian Sesi Foto Mandiri (Solo Creator)** untuk mengunggah foto uji coba atau mengambil foto kamera ke satu/semua slot.
3. Klik **"Re-Render"** untuk menyegarkan komposisi kanvas.
4. Klik **"Unduh Hasil Strip (.PNG)"** untuk mengunduh sampel hasil jadi ke perangkat Anda.
5. Jika posisi slot kurang presisi, klik tombol **"Edit Frame & Rotasi"** di kanan atas toolbar.

---

### 4.5 Mengubah Desain, Rotasi Slot, & Menghapus Frame
**URL:** `/creator/frames/{frame}/edit`

**Penjelasan Fitur:**
Editor lanjutan untuk memperbarui metadata frame, mengganti gambar overlay (file lama otomatis terhapus), mengatur sudut kemiringan (*rotasi derajat*) tiap slot, menambah/mengurangi slot, serta mengubah status aktif/nonaktif (draf) frame.

![Gambar 15: Halaman Edit Frame & Konfigurasi Rotasi Slot (`/creator/frames/{frame}/edit`)](screenshots/15_creator_frame_edit.png)
*Gambar 15. Halaman Edit Frame & Konfigurasi Rotasi Slot (`/creator/frames/{frame}/edit`)*
**Langkah Penggunaan (Edit):**
1. Buka frame yang ingin diubah lalu klik **"Edit Frame & Rotasi"**.
2. Sesuaikan posisi slot, sudut rotasi derajat, ganti gambar overlay (opsional), ubah harga token, atau ubah status **Aktif / Draf** (`is_active`).
3. Simpan perubahan. Sistem mencatat audit `frame.updated` (sebelum dan sesudah).

**Langkah Penggunaan (Hapus):**
1. Pada halaman detail/katalog frame, klik tombol **Hapus Frame** dan konfirmasi.
2. File gambar overlay dihapus dari storage dan data frame dihapus dari database (`frame.deleted`).

---

### 4.6 Penukaran Token Royalti & Riwayat Pencairan Dana
**URL:** `/creator/payouts`

**Penjelasan Fitur:**
Halaman resmi bagi Kreator untuk menukarkan saldo token hasil royalti frame berbayar menjadi uang tunai (Rupiah) ke rekening bank atau e-wallet terdaftar.

**Aturan & Batasan Sistem:**
- Minimal penukaran per pengajuan: **5 Token** *(sesuai konfigurasi `MIN_PAYOUT_TOKENS`)*.
- Maksimal pengajuan berstatus *Menunggu Approval* bersamaan: **3 pengajuan**.
- Batas maksimal frekuensi pengajuan harian: **5 kali dalam 24 jam**.
- Nilai tukar Rupiah mengikuti kurs aktif saat pengajuan dibuat (*Locked Snapshot*).
- Saldo bebas (*Saldo Siap Ditukarkan*) = Total Saldo Dompet dikurangi token yang sedang berada di antrean *Pending*.

![Gambar 16: Halaman Penukaran Token Kreator (`/creator/payouts`)](screenshots/16_creator_payouts.png)
*Gambar 16. Halaman Penukaran Token Kreator (`/creator/payouts`)*
**Langkah Penggunaan (Alur 4 Langkah):**
1. **Langkah 1 — Ajukan Penukaran Poin:**
   - Buka menu **"Penukaran Token"** di navigasi atas.
   - Periksa kartu **SALDO SIAP DITUKARKAN** dan **KURS KONVERSI AKTIF**.
   - Pada formulir pengajuan, isi:
     - **Jumlah Token** (bilangan bulat, minimal 5 token).
     - **Bank / E-Wallet Tujuan** (maks. 60 karakter, misal: BCA, Mandiri, GoPay, DANA, OVO).
     - **Nomor Rekening / Akun** (5–50 karakter, angka/huruf/spasi/tanda hubung).
     - **Nama Pemilik Rekening** (minimal 3 karakter, sesuai buku tabungan/e-wallet).
     - **Catatan Kreator** *(opsional, maks. 255 karakter)*.
   - Kirim pengajuan. Status awal pengajuan adalah **`Menunggu Approval`** (*token belum dipotong dari dompet*).
2. **Langkah 2 — Menunggu Approval & Auto-Potong Admin:**
   - Superadmin memeriksa kelayakan & sinyal keamanan. Ketika disetujui (`APPROVED`), saldo token otomatis dipotong oleh sistem dan dicatat di buku besar ledger.
3. **Langkah 3 — Transfer Manual oleh Admin SEFRAME:**
   - Tim SEFRAME mentransfer dana Rupiah sesuai nominal konversi ke rekening tujuan Anda.
4. **Langkah 4 — Lihat & Unduh Bukti Transfer:**
   - Setelah admin mengunggah resi, status di tabel **Riwayat Penukaran** berubah menjadi **`Sudah Ditransfer`** (`TRANSFERRED`).
   - Klik tombol **Lihat / Unduh Bukti Transfer** pada baris pengajuan terkait untuk membuka atau menyimpan gambar resi transfer (JPG/PNG/WEBP).
   - *(Jika pengajuan ditolak sebelum transfer, status menjadi `Ditolak`, disertai alasan penolakan. Jika sebelumnya token sempat terpotong saat status `APPROVED`, sistem otomatis mengembalikan token utuh ke dompet kreator).*

---

## BAB 5. Panduan Superadmin (*Control Plane*)

> **Catatan Akses:** Seluruh menu pada Bab 5 hanya dapat diakses oleh akun ber-role **`superadmin`**. Pengguna lain (`user`, `creator`, maupun `guest`) akan ditolak dengan respons **403 Forbidden** atau diarahkan ke halaman login.

### 5.1 Dashboard Superadmin (*Control Plane*)
**URL:** `/admin/dashboard`

**Penjelasan Fitur:**
Pusat pemantauan keuangan, ekonomi token, integritas buku besar, serta antrean tinjauan operasional secara ringkas (*snapshot statistik agregat di-cache selama 30 detik agar ringan*).

**Komponen Utama pada Dashboard:**
- **Banner Peringatan Operasional (jika ada antrean):**
  - Notifikasi transaksi Top-Up bernilai besar berstatus `REVIEW` yang menunggu keputusan.
  - Notifikasi pengajuan **Penukaran Token Creator** berstatus `Menunggu Approval` dan `Siap Ditransfer Manual`.
- **Tombol Akses Cepat Header:** `Laravel Logs`, `Log Token & Audit Fraud`, `Penukaran Creator`, dan `Kelola Top-Up`.
- **Metrik Utama:**
  - **Total Pendapatan (IDR):** Total, bulan ini, hari ini, jumlah transaksi `SETTLED`, dan sisa pembulatan.
  - **Token Beredar (*Supply*):** Total saldo dompet aktif, rincian token utama (`MAIN`) vs bonus (`BONUS`), dan total token diterbitkan (*minted*).
  - **Konsumsi Token (*Token Burn*):** Total pemakaian token pada sesi berbayar, *burn rate (%)*, dan daftar **Top 5 Frame Berbayar**.
  - **Kesehatan Buku Besar & Risiko:** Selisih (*discrepancy*) ledger vs total dompet (harus `Seimbang (0)`), jumlah dompet beku, dan jumlah kasus *clawback*.
  - **Statistik Operasional:** Kurs aktif, jumlah promo berjalan, total pengguna, 5 sesi bilik aktif terakhir, dan 6 transaksi top-up terbaru.

![Gambar 17: Halaman Dashboard Superadmin — Control Plane (`/admin/dashboard`)](screenshots/17_admin_dashboard.png)
*Gambar 17. Halaman Dashboard Superadmin — Control Plane (`/admin/dashboard`)*
---

### 5.2 Manajemen Pengguna (*User Management*)
**URL:** `/admin/users`

**Penjelasan Fitur:**
Modul CRUD penuh untuk mengelola akun seluruh pengguna (`User`, `Creator`, dan `Superadmin`) serta status aktif akun. Setiap tindakan dicatat ke jejak audit (`user.created`, `user.updated`, `user.deleted`, `user.status_toggled`).

![Gambar 18: Halaman Daftar & Form Manajemen Pengguna (`/admin/users`)](screenshots/18_admin_users.png)
*Gambar 18. Halaman Daftar & Form Manajemen Pengguna (`/admin/users`)*
**Langkah Penggunaan:**
1. **Melihat & Memfilter Daftar Pengguna:**
   - Klik menu **"User Management"** di navigasi atas.
   - Gunakan kotak **Cari Nama / Email**, dropdown **Filter Role**, dan **Filter Status** (*Aktif / Nonaktif*), lalu klik **"Cari"** (atau **"Reset"** untuk menghapus filter).
2. **Menambah User Baru (`/admin/users/create`):**
   - Klik tombol **"+ Tambah User"**.
   - Isi Nama, Email unik, Password (min. 8 karakter) + Konfirmasi Password, pilih **Role**, dan tentukan status aktif.
   - Simpan data.
3. **Melihat Detail User (`/admin/users/{user}`):**
   - Klik detail pada salah satu baris user untuk melihat info peran serta daftar sesi login perangkat milik user tersebut.
4. **Mengubah Data User (`/admin/users/{user}/edit`):**
   - Ubah Nama, Email, Role, Status Aktif, atau isi Password baru *(kosongkan jika tidak ingin mengganti password)*.
   - **Proteksi Sistem:** Superadmin **tidak diizinkan** menonaktifkan akunnya sendiri atau mengubah role dirinya sendiri menjadi selain `superadmin`. Jika akun dinonaktifkan, seluruh sesi login aktif user tersebut langsung dicabut dari tabel `sessions`.
5. **Toggle Status Cepat:**
   - Klik tombol toggle Aktif/Nonaktif langsung di tabel untuk membekukan/mengaktifkan login akun seketika.
6. **Menghapus User:**
   - Klik hapus pada baris user (selain akun sendiri). Sistem mencabut semua sesi user lalu menghapus akun (gagal apabila data masih terikat *foreign key* yang dilindungi).

---

### 5.3 Manajemen Sesi Perangkat (*Session Management*)
**URL:** `/admin/sessions`

**Penjelasan Fitur:**
Pemantauan sesi login HTTP aktif di sistem untuk mendeteksi perangkat ganda, akses mencurigakan, atau menghentikan akses perangkat secara paksa (*force logout / revoke*).

**Data yang Ditampilkan:**
- **4 Kartu Metrik:** Total Sesi Aktif, Pengguna Unik, Perangkat Unik, dan Rata-rata Durasi Sesi *(dihitung dari sampel sesi aktif terbaru)*.
- **Detail Tiap Sesi:** Nama & email user, role, browser & OS (*User-Agent parser*), tipe perangkat (`Desktop`, `Mobile`, `Tablet`), alamat IP & geolokasi kota/negara, waktu login, dan aktivitas terakhir.

![Gambar 19: Halaman Session Management (`/admin/sessions`)](screenshots/19_admin_sessions.png)
*Gambar 19. Halaman Session Management (`/admin/sessions`)*
**Langkah Penggunaan:**
1. Klik menu **"Session Management"** di navigasi atas.
2. Gunakan filter **Status** (*Aktif / Kadaluarsa / Semua*), **Pencarian** (nama/email/IP/device), **Role** (*Superadmin/Creator/User/Guest*), **Perangkat** (*Desktop/Mobile/Tablet*), atau **Rentang Tanggal**.
3. Klik salah satu baris untuk membuka **Panel Detail Sesi** berisi rincian perangkat dan riwayat halaman terakhir yang dikunjungi.
4. **Cabut Satu Sesi (*Single Revoke*):**
   - Klik tombol cabut/hapus sesi pada baris yang ditargetkan. Sistem mencatat `admin_session.revoked` dan sesi perangkat tersebut langsung dikeluarkan.
   - Jika Superadmin memilih mencabut sesinya sendiri yang sedang dipakai, sistem menampilkan peringatan dan meminta konfirmasi eksplisit (`confirm_self`) sebelum mengeluarkan Anda ke `/login`.
5. **Cabut Massal (*Bulk Revoke*):**
   - Centang beberapa sesi sekaligus lalu klik tombol cabut massal (`admin_session.batch_revoked`). Secara default, sesi aktif Anda sendiri dilewati otomatis demi keamanan kecuali konfirmasi mandiri diaktifkan.

---

### 5.4 Manajemen Pembayaran & Ekonomi Token
**Navigasi Sub-Menu Pembayaran (`/admin/payments/*`):** Tersedia tab bar di bagian atas dengan 6 menu: `Midtrans`, `Rate Token`, `Promo Bonus`, `Transaksi Top-Up`, `Penukaran Creator`, dan `Log Token & Audit Fraud`.

#### 5.4.1 Konfigurasi Gateway Pembayaran Midtrans
**URL:** `/admin/payments/settings`

**Penjelasan Fitur:**
Pengaturan kredensial API Midtrans berbasis database (mengungguli nilai fallback `.env`). **Server Key** disimpan dalam bentuk terenkripsi (`Crypt`) dan tidak pernah ditampilkan utuh atau dicatat ke audit log.

![Gambar 20: Halaman Konfigurasi Midtrans (`/admin/payments/settings`)](screenshots/20_admin_payment_settings.png)
*Gambar 20. Halaman Konfigurasi Midtrans (`/admin/payments/settings`)*
**Langkah Penggunaan:**
1. Buka menu **"Pembayaran"** → tab **"Midtrans"**.
2. Tentukan **Mode Lingkungan**: centang **"Mode Production"** untuk transaksi asli, atau hilangkan centang untuk **Sandbox** (uji coba).
3. Isi **Merchant ID** *(opsional)*, **Client Key** *(wajib diawali `Mid-client-` atau `SB-Mid-client-`)*, dan **Server Key** *(wajib diawali `Mid-server-` atau `SB-Mid-server-`; kosongkan saat edit jika tidak ingin mengganti kunci yang sudah tersimpan)*.
   > *Validasi Keamanan:* Mode Production tidak boleh diisi kunci Sandbox (`SB-`), dan Mode Sandbox tidak boleh diisi kunci Production.
4. Klik **"Simpan Konfigurasi"**.
5. Klik **"Tes Koneksi ke Midtrans"** untuk memastikan kredensial valid (HTTP 200/404 menandakan koneksi sukses & key valid; HTTP 401 menandakan key/mode salah).
6. Salin **Notification URL (Webhook)** di panel kanan (`.../midtrans/notification`) ke Dashboard Midtrans → *Settings* → *Configuration* → *Payment Notification URL*.

---

#### 5.4.2 Tata Kelola Rate Token (*Maker-Checker*)
**URL:** `/admin/payments/rates`

**Penjelasan Fitur:**
Menentukan nilai tukar standar token terhadap Rupiah serta batas minimal/maksimal/kelipatan top-up (menggunakan pembulatan ke bawah / *floor*). Menerapkan kontrol ganda:
1. **Maker-Checker:** Superadmin yang mengajukan rate baru (`PENDING`) **tidak boleh** menyetujui rate tersebut; harus disetujui oleh akun Superadmin lainnya.
2. **Guardrail Perubahan:** Perubahan kurs antar versi tidak boleh melebihi batas **50%** dari rate aktif saat ini (mencegah kesalahan ketik yang merugikan).

![Gambar 21: Halaman Rate Token (`/admin/payments/rates`)](screenshots/21_admin_payment_rates.png)
*Gambar 21. Halaman Rate Token (`/admin/payments/rates`)*
**Langkah Penggunaan:**
1. Buka tab **"Rate Token"**. Tinjau kartu **"Rate aktif sekarang"** di bagian atas.
2. *(Sebagai Maker)* Isi formulir **"Ajukan Rate Baru"**: **Token**, **Per Rupiah**, **Min Top-Up (Rp)**, **Maks Top-Up (Rp)**, **Kelipatan (Rp)**, **Berlaku Mulai** *(opsional)*, dan **Catatan**. Lalu klik **"Ajukan Rate"**.
3. *(Sebagai Checker — akun Superadmin berbeda)* Pada tabel **"Riwayat Versi Rate"**, temukan baris berstatus `PENDING`, lalu klik **"Setujui"** (rate lama otomatis ditutup pada waktu berlakunya rate baru) atau **"Tolak"**.

---

#### 5.4.3 Tata Kelola Promo Bonus Token (*Maker-Checker*)
**URL:** `/admin/payments/promotions`

**Penjelasan Fitur:**
Membuat program bonus top-up dengan sistem *Maker-Checker* (memerlukan persetujuan admin lain sebelum aktif). Mendukung tipe **`PERCENT_BONUS`** (bonus persen dalam *bps*, misal `1000` = +10%), **`FIXED_BONUS`** (bonus token tetap), **`MULTIPLIER`** (pengali, misal `10000` = 2×), dan **`TIERED_BONUS`** (bertingkat). Promo tidak bertumpuk (*non-stacking*): sistem otomatis memilih 1 promo dengan nilai bonus terbesar untuk pengguna.

![Gambar 22: Halaman Promo Bonus Token (`/admin/payments/promotions`)](screenshots/22_admin_payment_promotions.png)
*Gambar 22. Halaman Promo Bonus Token (`/admin/payments/promotions`)*
**Langkah Penggunaan:**
1. Buka tab **"Promo Bonus"**.
2. *(Sebagai Maker)* Isi **Nama Promo**, pilih **Tipe**, masukkan nilai bonus (`bonus_bps` atau `bonus_fixed_tokens`), serta batasan opsional: **Cap Bonus**, **Min Top-Up**, **Kuota Total**, **Batas per User**, **Budget Bonus**, **Prioritas**, periode **Mulai – Berakhir**, dan centang **"Hanya untuk top-up pertama"** bila berlaku untuk transaksi perdana. Klik **"Ajukan Promo"**.
3. *(Sebagai Checker — akun Superadmin lain)* Pada tabel **"Daftar Promo"**, klik **"Setujui"** agar status berubah menjadi `ACTIVE`.
4. **Mengelola Promo Berjalan:** Gunakan tombol **"Jeda"** untuk menghentikan sementara promo aktif (*reservasi kuota pada transaksi yang sudah terbuat tetap dihormati*), atau **"Aktifkan"** untuk melanjutkan promo yang dijeda (`PAUSED`).

---

#### 5.4.4 Manajemen & Review Transaksi Top-Up + Clawback
**URL:** `/admin/payments/topups`

**Penjelasan Fitur:**
Menampilkan 50 transaksi top-up terakhir serta memberi kontrol penuh atas transaksi berisiko tinggi:
- **Review Manual (`REVIEW`):** Transaksi berstatus settlement di Midtrans dengan nominal **≥ Rp2.500.000** otomatis ditahan di status `REVIEW` sampai diputuskan oleh Superadmin.
- **Clawback / Chargeback:** Penarikan balik token pada transaksi yang sudah `CREDITED` apabila terjadi sengketa pembayaran/chargeback di Midtrans.

![Gambar 23: Halaman Transaksi Top-Up & Modal Review (`/admin/payments/topups`)](screenshots/23_admin_payment_topups.png)
*Gambar 23. Halaman Transaksi Top-Up & Modal Review (`/admin/payments/topups`)*
**Langkah Penggunaan:**
1. Buka tab **"Transaksi Top-Up"**.
2. **Menyetujui Transaksi Review:**
   - Pada baris berstatus `REVIEW`, klik tombol **"Setujui Kredit"**.
   - Periksa ringkasan order pada modal **"VALIDASI APPROVAL"** dan konfirmasi persetujuan. Token dasar & bonus segera dikreditkan ke dompet pengguna (`topup.review_approved`).
3. **Menolak Transaksi Review:**
   - Klik tombol **"Tolak Review"** pada baris transaksi `REVIEW`.
   - Isi **Alasan Penolakan** *(wajib, minimal 5 karakter; ditampilkan langsung ke pengguna)* dan centang opsi **Bekukan Dompet (*Freeze Wallet*)** apabila terindikasi penipuan.
   - Simpan penolakan (`topup.review_rejected`). Status menjadi `CANCELLED`, reservasi promo dilepas, dan instruksi pengembalian dana via Midtrans Dashboard (MAP) / rekonsiliasi bank disampaikan ke pengguna.
4. **Mengeksekusi Clawback (untuk transaksi `CREDITED`):**
   - Klik tombol **"Clawback"** pada baris transaksi `CREDITED`, baca peringatan konfirmasi dengan teliti, lalu konfirmasi.
   - Sistem langsung memotong token utama & bonus dari dompet pengguna (**saldo dompet diperbolehkan menjadi negatif**), **membekukan dompet (`is_frozen = true`)**, dan **menangguhkan hak promo (`promo_suspended = true`)**.

---

#### 5.4.5 Persetujuan & Transfer Penukaran Token Kreator
**URL:** `/admin/payments/payouts`

**Penjelasan Fitur:**
Mengelola seluruh siklus pencairan dana kreator (Request → Approval & Auto-Potong Token → Transfer Manual → Unggah Bukti Transfer), dilengkapi filter status (`PENDING`, `APPROVED`, `TRANSFERRED`, `REJECTED`), filter khusus **`flagged` (Berisiko/Fraud)**, serta 4 metrik ringkasan antrean.

![Gambar 24: Halaman Pengelolaan Penukaran Token Creator (`/admin/payments/payouts`)](screenshots/24_admin_payment_payouts.png)
*Gambar 24. Halaman Pengelolaan Penukaran Token Creator (`/admin/payments/payouts`)*
**Langkah Penggunaan:**
1. Buka tab **"Penukaran Creator"**.
2. Periksa pengajuan berstatus **`PENDING`** (perhatikan apabila ada lencana peringatan risiko/fraud seperti penggunaan rekening bank yang sama oleh banyak akun atau lonjakan penukaran > 250 token).
3. **Menyetujui & Memotong Token (Langkah 2):**
   - Klik tombol **Setujui** pada pengajuan `PENDING` *(tambahkan catatan admin jika perlu)*.
   - Sistem memverifikasi integritas saldo dompet vs buku besar ledger, **memotong token kreator secara otomatis** (`PAYOUT`), lalu mengubah status ke **`APPROVED`**.
4. **Transfer Manual & Unggah Bukti Transfer (Langkah 3 & 4):**
   - Lakukan transfer dana Rupiah secara manual ke Bank/E-Wallet & Nomor Rekening yang tertera sebesar nominal `amount_idr`.
   - Kembali ke halaman ini, pada pengajuan berstatus `APPROVED`, klik tombol **Tandai Ditransfer / Unggah Bukti**.
   - Unggah file gambar **Bukti Transfer** *(wajib, format JPG/JPEG/PNG/WEBP, maksimal 5 MB)*, isi **Nomor Referensi Transfer** *(opsional)* dan **Catatan Admin** *(opsional)*, lalu simpan.
   - Status berubah menjadi **`TRANSFERRED`**, jurnal kas `PAYOUT_IDR` dicatat ke ledger, dan bukti transfer langsung dapat diakses oleh kreator.
5. **Menolak Pengajuan:**
   - Klik tombol **Tolak** pada pengajuan `PENDING` atau `APPROVED`, isi **Alasan Penolakan**, dan centang **Bekukan Dompet** bila terindikasi fraud.
   - *Penting:* Jika penolakan dilakukan pada pengajuan yang sudah berstatus **`APPROVED`**, sistem secara otomatis menerbitkan jurnal pembalik (`PAYOUT_REV`) dan **mengembalikan token secara utuh** ke dompet kreator.

---

#### 5.4.6 Audit Buku Besar Token 1 Aplikasi & Deteksi Fraud
**URL:** `/admin/payments/ledger`

**Penjelasan Fitur:**
Pusat audit terpadu (*Single Source of Truth*) yang merekam setiap token masuk dan token keluar di seluruh aplikasi beserta detektor anomali otomatis.

**Isi Halaman Ledger:**
1. **Ringkasan Token Masuk vs Keluar:** Memecah sumber token masuk (`J2` Top-Up Utama, `J3` Bonus Promo, `TRIAL`/`DEMO`, `ROYALTY` Creator, `PAYOUT_REV` Pengembalian) vs token keluar (`SPEND` Sesi Photobooth, `PAYOUT` Pencairan Kreator, `R2`/`R3` Clawback) dan membandingkannya dengan total saldo beredar di tabel `wallets`.
2. **Panel Deteksi Anomali & Fraud:**
   - **Selisih Saldo Wallet vs Ledger (`wallet_discrepancies`):** Mendeteksi dompet yang saldonya tidak cocok dengan hitungan `CREDIT - DEBIT` ledger (indikasi manipulasi database langsung).
   - **Rekening Bersama Antar Kreator (`shared_bank_accounts`):** Mendeteksi 1 nomor rekening bank yang digunakan oleh lebih dari 1 akun kreator berbeda.
   - **Pengajuan Penukaran Berisiko (`flagged_payouts`):** Daftar pencairan aktif dengan `risk_score > 0`.
   - **Dompet Beku / Saldo Negatif (`frozen_or_negative_wallets`).**
3. **Tabel Aliran Mutasi Token:** Dapat difilter berdasarkan Arah (`Masuk`/`Keluar`), Kategori Jurnal, Role Pemilik Wallet, Tanggal, atau Pencarian (nama/email/kode sesi/kode payout/order ID).
4. **Log Audit Keuangan & Keamanan Terkini (`audit_logs`).**

![Gambar 25: Halaman Log Token Masuk/Keluar & Audit Fraud (`/admin/payments/ledger`)](screenshots/25_admin_payment_ledger.png)
*Gambar 25. Halaman Log Token Masuk/Keluar & Audit Fraud (`/admin/payments/ledger`)*
**Langkah Penggunaan:**
1. Buka tab **"Log Token & Audit Fraud"** (atau klik tombol **"Log Token & Audit Fraud"** di Dashboard Superadmin).
2. Pastikan indikator rekonsiliasi global bernilai **0 (Seimbang)** dan panel anomali tidak menampilkan peringatan kritis.
3. Gunakan form filter di atas tabel untuk menelusuri mutasi token milik user/kreator tertentu atau pada rentang tanggal tertentu.

---

### 5.5 Laravel System & Activity Logs (Khusus Superadmin)
**URL:** `/admin/logs`

**Penjelasan Fitur:**
Antarmuka pemantau log runtime sistem Laravel dan jejak audit seluruh fitur aplikasi yang **dikunci ketat hanya untuk `superadmin`**. Dilengkapi proteksi anti-*path traversal* (nama berkas di luar `storage/logs` atau ekstensi selain `.log` ditolak `404`) dan penyensoran otomatis kunci sensitif (`password`, `server_key`, `token`, `snap_token`).

Terdapat **4 Kartu Metrik** di bagian atas (*Berkas Log Aktif*, *Error & Critical*, *Info & Runtime Log*, *Jejak Aktivitas DB*) dan **2 Tab Utama**:

![Gambar 26: Halaman Laravel System & Activity Logs — Tab 1 File Log (`/admin/logs?tab=system`)](screenshots/26_admin_logs_system.png)
*Gambar 26. Halaman Laravel System & Activity Logs — Tab 1 File Log (`/admin/logs?tab=system`)*
![Gambar 27: Halaman Laravel System & Activity Logs — Tab 2 Activity & Audit Trail (`/admin/logs?tab=activity`)](screenshots/27_admin_logs_activity.png)
*Gambar 27. Halaman Laravel System & Activity Logs — Tab 2 Activity & Audit Trail (`/admin/logs?tab=activity`)*
**Langkah Penggunaan — Tab 1: Laravel File Log (`storage/logs/*.log`):**
1. Klik menu **"Laravel Logs"** pada navigasi atas atau di Dashboard Superadmin.
2. Pada tab **`1. Laravel File Log`**, pilih berkas log melalui dropdown **Berkas Log** (default: `laravel.log`).
   > *Catatan Performa:* Sistem membaca maksimal **2 MB terakhir** agar penggunaan RAM server tetap ringan. Gunakan tombol **"Unduh .log"** untuk mengunduh berkas arsip utuh.
3. Saring entri dengan memilih **Level** (`ALL`, `EMERGENCY`, `ALERT`, `CRITICAL`, `ERROR`, `WARNING`, `NOTICE`, `INFO`, `DEBUG`) atau klik tombol pill level cepat di bawah filter.
4. Ketik kata kunci pada kolom **Cari Pesan / Exception / IP** (misal: `[AUDIT]`, `[SLOW QUERY]`, `SQLSTATE`, `Exception`), lalu klik **"Terapkan"**.
5. Klik **"Lihat Stack Trace / Detail Lengkap"** pada suatu baris untuk membuka isi pengecualian (*exception*) atau konteks JSON secara penuh.
6. Klik **"Muat Ulang"** untuk menyegarkan log, **"Unduh .log"** untuk mengunduh (tercatat sebagai `system_log.downloaded`), atau **"Kosongkan Log"** untuk mengosongkan isi berkas log (wajib konfirmasi dan tercatat sebagai `system_log.cleared`).

**Langkah Penggunaan — Tab 2: Activity & Audit Trail (`audit_logs`):**
1. Klik tab **`2. Activity & Audit Trail`**.
2. Filter riwayat aktivitas berdasarkan **Modul Fitur**:
   - `auth.*` — Registrasi, login sukses/gagal, logout, Google OAuth, reset password.
   - `user.*` — Pembuatan, pembaruan, toggle status, dan penghapusan user oleh admin.
   - `admin_session.*` — Pencabutan sesi perangkat tunggal/massal oleh admin.
   - `frame.*` — Pembuatan, pembaruan, dan penghapusan frame oleh kreator.
   - `photo_session.*` — Pembuatan bilik, mulai timer sesi, penghentian sesi, pengeluaran peserta, pembayaran token sesi, dan penghapusan sesi.
   - `topup.*` — Pembuatan order top-up, kegagalan Snap, flag review, pengkreditan, persetujuan/penolakan review, dan clawback.
   - `payout.*` — Pengajuan penukaran kreator, blokir anti-fraud, approval, transfer selesai, dan penolakan.
   - `token_rate.*`, `promotion.*`, `payment_settings.*`, dan `system_log.*`.
3. Tambahkan filter **Role Pelaku** (`Superadmin`, `Creator`, `User`), **Dari Tanggal**, atau kata kunci (**Aksi / Nama / Email / IP**), lalu klik **"Filter"**.
4. Periksa kolom **Perubahan Data (`BEFORE → AFTER`)** untuk mengaudit nilai sebelum dan sesudah suatu perubahan terjadi.

---

## BAB 6. Lampiran QA (Referensi Status, Timer Otomatis, & Matriks Verifikasi)

### 6.1 Daftar Batas Waktu Otomatis (*Lifecycle Timers*)

| Modul | Parameter | Durasi Bawaan | Perilaku Sistem Saat Batas Waktu Habis |
| :--- | :--- | :--- | :--- |
| **Bilik Photobooth** | Ruang Tunggu (*Waiting Room*) | **5 Menit** (300 detik) | Peringatan tampil saat sisa ≤ 60 detik. Jika sesi belum dimulai setelah 5 menit, bilik dihapus otomatis. |
| **Bilik Photobooth** | Durasi Sesi Foto | **4 Menit** (240 detik) | Timer berjalan setelah Host menekan mulai. Saat habis, status pindah ke `awaiting_payment`. |
| **Bilik Photobooth** | Batas Pembayaran Sesi | **2 Menit** (120 detik) | Jika token belum dibayar dalam 2 menit setelah pemotretan selesai, sesi & preview dihapus otomatis. |
| **Bilik Photobooth** | Waktu Unduh Live (*Download*) | **2 Menit** (120 detik) | Ruang live ditutup otomatis setelah 2 menit pasca-bayar; foto HD tetap aman di akun Host. |
| **Bilik Photobooth** | Retensi Galeri Host | **7 Hari** | Foto HD & strip pada sesi lunas tersimpan di Dashboard Host selama 7 hari, lalu terhapus otomatis. |
| **Bilik Photobooth** | TTL Koneksi Peserta (*Peer*) | **12 Detik** | Peserta yang tidak mengirim sinyal > 12 detik dianggap terputus (*offline*). |
| **Bilik Photobooth** | Jeda Sesi Dihentikan Host | **60 Detik** | Jeda singkat agar semua peserta sempat menerima notifikasi sebelum sesi dibersihkan. |
| **Top-Up Token** | Masa Berlaku *Quote* | **10 Menit** | Quote harga kadaluarsa jika belum dijadikan order dalam 10 menit (harus hitung ulang). |
| **Top-Up Token** | Masa Berlaku Halaman Snap | **60 Menit** | Batas waktu penyelesaian pembayaran pada Midtrans Snap. |

---

### 6.2 Daftar Status Transaksi Top-Up & Penukaran Kreator

**A. Status Transaksi Top-Up (`TopupStatus`):**

| Kode Status | Label di Tampilan | Penjelasan Proses |
| :--- | :--- | :--- |
| `CREATED` | Dibuat | Order tercatat di database lokal sebelum Snap Token berhasil dibuat. |
| `PENDING` | Menunggu Pembayaran | Snap Token aktif; menunggu pembayaran diselesaikan oleh pengguna di Midtrans. |
| `REVIEW` | Dalam Review | Dana sudah masuk (*settlement*), tetapi nominal ≥ Rp2.500.000 sehingga token ditahan menunggu persetujuan Superadmin. |
| `CREDITED` | Berhasil | Pembayaran sah dan token dasar + bonus sudah masuk ke dompet pengguna. |
| `FAILED` | Gagal | Pembuatan transaksi Snap gagal atau ditolak oleh gateway pembayaran. |
| `EXPIRED` | Kedaluwarsa | Batas waktu pembayaran Midtrans habis dan reservasi kuota promo dilepas. |
| `CANCELLED` | Dibatalkan / Ditolak Admin | Dibatalkan oleh Midtrans (`Dibatalkan`) atau ditolak Superadmin saat review (`Ditolak Admin`, memicu tampilan panduan refund ke pengguna). |
| `CLAWED_BACK` | Chargeback / Reversal | Token ditarik paksa oleh admin akibat chargeback/fraud; dompet dibekukan dan promo ditangguhkan. |

**B. Status Penukaran Token Kreator (`PayoutStatus`):**

| Kode Status | Label di Tampilan | Penjelasan Proses |
| :--- | :--- | :--- |
| `PENDING` | Menunggu Approval | Kreator telah mengajukan penukaran; token belum dipotong (masuk hitungan saldo antrean). |
| `APPROVED` | Disetujui • Proses Transfer | Superadmin menyetujui pengajuan dan saldo token kreator telah dipotong otomatis; menunggu transfer Rupiah manual. |
| `TRANSFERRED` | Sudah Ditransfer | Superadmin telah mentransfer dana Rupiah dan mengunggah bukti resi transfer untuk dilihat kreator. |
| `REJECTED` | Ditolak | Pengajuan ditolak oleh Superadmin disertai alasan penolakan (bila sebelumnya sudah `APPROVED`, token otomatis dikembalikan ke dompet kreator). |
