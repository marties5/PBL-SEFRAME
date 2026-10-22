# Analisis Kebutuhan Bisnis, Roadmap & Korelasi Task Masa Depan (PBL-SEFRAME)

Dokumen ini memuat analisis mendalam berdasarkan aturan bisnis pada [BUSINESS_RULES.md](file:///d:/PBL-SEFRAME/BUSINESS_RULES.md), memetakan fitur yang telah ada (*existing*) dengan kebutuhan mendatang (*backlog*), menyusun rincian task teknis masa depan yang komprehensif, serta memvisualisasikan **Data Flow** dan **Korelasi Antar-Task**.

---

## 1. PEMETAAN FITUR: EXISTING VS FUTURE BACKLOG

| Domain Fitur | Status Saat Ini | Kebutuhan Masa Depan (*Future Backlog*) |
|---|---|---|
| **Manajemen Pengguna & RBAC** | ✅ Selesai (Dynamic RBAC, Permissions, Roles, Middleware, Auth Views) | Penambahan profil bank kreator untuk penarikan dana (*disbursement*), status blokir akun pelanggar moderasi. |
| **Katalog & Template Frame** | ✅ Selesai (Model `Frame`, CRUD Creator, Visual Canvas Slot Editor, Form Requests) | Integrasi harga poin dengan dompet, seleksi frame langsung dari dalam bilik sesi (*in-booth frame selector*). |
| **Sesi Photobooth Multi-Lokasi** | ❌ Belum Ada | Skema database sesi, kode undangan (`SF-XXXXX`), status bilik, batas kuota peserta (Duo/Group). |
| **Kamera & Real-Time Signaling** | ❌ Belum Ada | Akses kamera browser (`getUserMedia`), signaling WebRTC / Laravel Reverb WebSockets untuk sinkronisasi state antar-peserta. |
| **Mesin Shutter & Kurasi** | ❌ Belum Ada | Hitung mundur sinkron (*synchronized countdown*), kuota *take limit* (10-20 take), galeri voting kurasi foto terbaik, filter warna. |
| **Compositing & Export Engine** | ❌ Belum Ada | Penggabungan foto peserta ke dalam slot koordinat frame template (Canvas / Intervention Image), ekspor cetak 300 DPI / mobile strip. |
| **Ekonomi Poin & Payment Gateway** | ❌ Belum Ada | Skema dompet (`wallets`), transaksi (`transactions`), integrasi Payment Gateway (Midtrans/Xendit) via Webhook, sistem bagi hasil 80/20. |
| **Moderasi & Privasi Otomatis** | ❌ Belum Ada | Pelaporan (*report & instant block*), panel moderasi superadmin, cron scheduled command pembersihan otomatis (*auto-purge* foto mentah 24 jam). |

---

## 2. ARSITEKTUR ALIRAN DATA (DATA FLOW DIAGRAMS)

### A. Alur Sesi Bilik Foto Real-Time (Core Photobooth Lifecycle)

```mermaid
flowchart TD
    subgraph PreSession ["1. Inisiasi Sesi"]
        A[Host User] -->|1. Pilih Mode & Frame| B(SessionController::create)
        B -->|2. Generate session_code & Token| C[(photo_sessions)]
        C -->|3. Bagikan Tautan| D[Guest Participant]
        D -->|4. Input Kode / Buka Link| E(SessionController::join)
        E -->|5. Catat Peserta| F[(session_participants)]
    end

    subgraph RoomReady ["2. Persiapan Bilik & Kamera"]
        A & D -->|6. Minta Izin Media| G[Browser getUserMedia API]
        G -->|7. Kamera Aktif| H[WebRTC / WebSocket Signaling]
        H -->|8. Status Camera Ready| F
    end

    subgraph CaptureLoop ["3. Siklus Pengambilan Foto (Take Limit 10-20)"]
        A -->|9. Host Tekan Mulai Shutter| I[Broadcast Event: trigger_countdown]
        I -->|10. Timer 3s/5s Serentak| J[Countdown Ticker UI]
        J -->|11. Countdown = 0| K[Capture Frame Video lokal ke Canvas]
        K -->|12. Upload Snapshot Sementara| L[(session_photos)]
        L -->|13. Increment current_take| C
        C -->|14. Cek current_take >= take_limit| M{Batas Tercapai?}
        M -- Belum --> I
        M -- Ya --> N[Kunci Shutter Kamera]
    end

    subgraph SelectionAndCompositing ["4. Kurasi & Penggabungan Frame"]
        N --> O[Halaman Kurasi: booth/select]
        A & D -->|15. Musyawarah & Pilih 1 Set Foto Terbaik| P[Set is_selected = true]
        P --> Q[Pilih Filter Warna: B&W/Vintage/Pastel]
        Q --> R[Compositing Engine: Gabungkan Foto ke Slot Frame]
        R --> S[(frames.overlay_path & layout_config)]
        S --> T[Render File Hasil Akhir 300 DPI / Strip]
    end

    subgraph PostSession ["5. Distribusi & Pembersihan Privasi"]
        T -->|16. Unduh Langsung| U[Download PNG/JPG Lossless]
        T -->|17. Catat Sesi Selesai| C
        V[Cron Job: sessions:purge-expired] -->|18. Hapus Snapshot Mentah > 24 Jam| L
    end

    style PreSession fill:#1E293B,stroke:#38BDF8,stroke-width:2px,color:#FFF
    style RoomReady fill:#1E293B,stroke:#A855F7,stroke-width:2px,color:#FFF
    style CaptureLoop fill:#1E293B,stroke:#F59E0B,stroke-width:2px,color:#FFF
    style SelectionAndCompositing fill:#1E293B,stroke:#10B981,stroke-width:2px,color:#FFF
    style PostSession fill:#1E293B,stroke:#EF4444,stroke-width:2px,color:#FFF
```

---

### B. Alur Aliran Keuangan & Bagi Hasil (Financial & Revenue Share Flow)

```mermaid
sequenceDiagram
    autonumber
    actor Customer as User (Customer)
    participant App as Web Application (SEFRAME)
    participant PG as Payment Gateway (Midtrans/Xendit)
    participant Wallet as Wallets & Transactions DB
    actor Creator as Frame Creator
    actor Admin as Superadmin

    %% Top-up Flow
    Customer->>App: Pilih Paket Top-Up (Contoh: 100 Poin = Rp 100.000)
    App->>PG: Request Snap Token / Payment URL
    PG-->>Customer: Tampilkan Pembayaran QRIS / VA / E-Wallet
    Customer->>PG: Bayar Tagihan
    PG->>App: Webhook Notifikasi Pembayaran (Settlement)
    App->>Wallet: DB::transaction -> Tambah Saldo Poin Customer & Catat Transaksi

    %% Frame Purchase / Usage
    Customer->>App: Gunakan Frame Premium Creator (Harga: 20 Poin)
    App->>Wallet: Potong 20 Poin Customer
    App->>Wallet: Bagi Hasil: 80% Creator (+16 Poin), 20% Platform Fee (+4 Poin)
    App-->>Creator: Notifikasi Pendapatan Baru di Creator Dashboard

    %% Disbursement Flow
    Creator->>App: Ajukan Penarikan Saldo (Min. Rp 50.000)
    App->>Wallet: Kunci Poin Penarikan (Status: Pending Disbursement)
    Admin->>App: Tinjau Permintaan Penarikan di Admin Panel
    Admin->>App: Setujui & Lakukan Transfer Bank
    App->>Wallet: Status: Transferred -> Potong Saldo Permanen
    App-->>Creator: Notifikasi Dana Berhasil Masuk Rekening
```

---

## 3. PETA KORELASI & DEPENDENSI ANTAR-TASK (TASK DEPENDENCY GRAPH)

```mermaid
graph TD
    %% Existing Assets
    subgraph EXISTING ["Aset Selesai (Baseline ab00906)"]
        EX_AUTH[User Auth & Multi-Role]
        EX_RBAC[Dynamic RBAC & Permissions]
        EX_FRAME[Frame Model & Creator CRUD]
        EX_COMP[Blade Component Library]
        EX_STYLE[Design System & CSS Tokens]
    end

    %% Phase 1
    subgraph PHASE1 ["Fase 1: Domain Bilik Sesi"]
        T1_1[Task 1.1: Migration photo_sessions]
        T1_2[Task 1.2: Migration session_participants]
        T1_3[Task 1.3: Migration session_photos]
        T1_4[Task 1.4: Eloquent Models & Scopes]
    end

    %% Phase 2
    subgraph PHASE2 ["Fase 2: Real-Time & Kamera"]
        T2_1[Task 2.1: Booth Room View UI]
        T2_2[Task 2.2: Camera Manager JS]
        T2_3[Task 2.3: WebSocket / Signaling Server]
    end

    %% Phase 3
    subgraph PHASE3 ["Fase 3: Shutter, Take Limit & Kurasi"]
        T3_1[Task 3.1: Countdown Sync Engine]
        T3_2[Task 3.2: Multi-Take Counter Guard]
        T3_3[Task 3.3: Selection & Filter Color Studio]
    end

    %% Phase 4
    subgraph PHASE4 ["Fase 4: Compositing & Export"]
        T4_1[Task 4.1: High-Res Canvas Compositing Engine]
        T4_2[Task 4.2: Print-Ready 300DPI Renderer]
        T4_3[Task 4.3: Secure Download & Share Route]
    end

    %% Phase 5
    subgraph PHASE5 ["Fase 5: Finansial & Wallet"]
        T5_1[Task 5.1: Wallet & Transaction Schema]
        T5_2[Task 5.2: Payment Gateway Webhook]
        T5_3[Task 5.3: Revenue Share & Creator Tipping]
        T5_4[Task 5.4: Disbursement & Payout Approval]
    end

    %% Phase 6
    subgraph PHASE6 ["Fase 6: Moderasi & Privasi"]
        T6_1[Task 6.1: Report & Instant Block System]
        T6_2[Task 6.2: Auto-Purge Scheduled Command]
        T6_3[Task 6.3: End-to-End Test Suite]
    end

    %% Dependencies
    EX_AUTH --> T1_1
    EX_AUTH --> T1_2
    EX_FRAME --> T1_1
    T1_1 --> T1_4
    T1_2 --> T1_4
    T1_3 --> T1_4

    EX_COMP --> T2_1
    EX_STYLE --> T2_1
    T1_4 --> T2_1
    T2_2 --> T2_1
    T2_3 --> T2_1

    T2_1 --> T3_1
    T1_4 --> T3_2
    T3_1 --> T3_2
    T3_2 --> T3_3

    EX_FRAME --> T4_1
    T3_3 --> T4_1
    T4_1 --> T4_2
    T4_2 --> T4_3

    EX_AUTH --> T5_1
    T5_1 --> T5_2
    EX_FRAME --> T5_3
    T5_1 --> T5_3
    T5_3 --> T5_4
    EX_RBAC --> T5_4

    EX_COMP --> T6_1
    T1_4 --> T6_1
    EX_RBAC --> T6_1
    T1_3 --> T6_2
    T4_3 --> T6_3
    T5_4 --> T6_3
```

---

## 4. DAFTAR TASK DETAIL MASA DEPAN (DETAILED FUTURE WORK PACKAGES)

---

### **FASE 1: Fondasi Domain Sesi Bilik Foto**

#### **TASK 1.1: Database Migration `photo_sessions`**
- **Judul**: Migrasi Tabel Sesi Bilik Foto (`photo_sessions`)
- **Objective**: Menyimpan data identitas bilik foto digital, kode akses unik, relasi host, konfigurasi batasan pengambilan foto, dan status siklus sesi.
- **Description**:
  Membuat migration dengan spesifikasi kolom:
  - `id`: bigIncrements
  - `uuid`: uuid (unik, untuk rujukan URL publik aman)
  - `host_id`: foreignId merujuk ke `users.id` (onDelete cascade)
  - `frame_id`: foreignId merujuk ke `frames.id` (nullable, dapat dipilih di awal atau akhir sesi)
  - `session_code`: string(8) (unik, index, e.g. `SF-74921`)
  - `status`: enum(`waiting`, `ready`, `in_progress`, `selection`, `completed`, `expired`, `terminated`) default `waiting`
  - `take_limit`: unsignedSmallInteger default 10 (rentang 10 - 20 take)
  - `current_take`: unsignedSmallInteger default 0
  - `allow_guests`: boolean default true
  - `expires_at`: timestamp (default `now() + 60 minutes`)
  - `timestamps`
- **Kebutuhan Task**: Migration tabel `users` dan `frames` existing.
- **Deliverables**: `database/migrations/2026_10_16_000001_create_photo_sessions_table.php`
- **Acceptance Criteria**: Session code otomatis terindeks unik dan memiliki TTL kedaluwarsa 60 menit.

#### **TASK 1.2: Database Migration `session_participants`**
- **Judul**: Migrasi Tabel Partisipan Bilik Foto (`session_participants`)
- **Objective**: Mencatat siapa saja user atau tamu yang terhubung dalam satu bilik sesi aktif.
- **Description**:
  Membuat migration dengan kolom:
  - `id`: bigIncrements
  - `session_id`: foreignId merujuk ke `photo_sessions.id` (onDelete cascade)
  - `user_id`: foreignId merujuk ke `users.id` (nullable untuk tamu tanpa login)
  - `guest_name`: string(100) (nama samaran jika tamu)
  - `device_peer_id`: string(100) nullable (ID sesi WebRTC / socket)
  - `is_host`: boolean default false
  - `camera_ready`: boolean default false
  - `joined_at`: timestamp default `now()`
  - `left_at`: timestamp nullable
  - `timestamps`
- **Kebutuhan Task**: Migration `photo_sessions`.
- **Deliverables**: `database/migrations/2026_10_16_000002_create_session_participants_table.php`

#### **TASK 1.3: Database Migration `session_photos`**
- **Judul**: Migrasi Tabel Snapshot Foto Sementara (`session_photos`)
- **Objective**: Menyimpan metadata file snapshot hasil setiap take per peserta sebelum proses kurasi.
- **Description**:
  Membuat migration dengan kolom:
  - `id`: bigIncrements
  - `session_id`: foreignId merujuk ke `photo_sessions.id` (onDelete cascade)
  - `participant_id`: foreignId merujuk ke `session_participants.id` (onDelete cascade)
  - `take_number`: unsignedSmallInteger (1 s/d `take_limit`)
  - `slot_index`: unsignedSmallInteger (posisi slot frame yang dituju)
  - `photo_path`: string (path penyimpanan sementara di storage lokal/disk)
  - `is_selected`: boolean default false (tanda foto terpilih untuk di-flatten)
  - `timestamps`
- **Kebutuhan Task**: Migration `photo_sessions` & `session_participants`.
- **Deliverables**: `database/migrations/2026_10_16_000003_create_session_photos_table.php`

#### **TASK 1.4: Eloquent Domain Models & Local Scopes**
- **Judul**: Implementasi Model Domain `PhotoSession`, `SessionParticipant`, `SessionPhoto`
- **Objective**: Menyediakan layer model Eloquent dengan enkapsulasi relasi dan logika status sesi.
- **Description**:
  Membangun model Eloquent:
  - `PhotoSession`: Relasi `belongsTo(User::class, 'host_id')`, `belongsTo(Frame::class)`, `hasMany(SessionParticipant::class)`, `hasMany(SessionPhoto::class)`. Local scopes: `scopeActive()`, `scopeWaiting()`, `scopeByCode($code)`. Method helper: `isExpired(): bool`, `canTakeMore(): bool`, `isHost(User $user): bool`.
  - `SessionParticipant`: Relasi `belongsTo(PhotoSession::class)`, `belongsTo(User::class)`.
  - `SessionPhoto`: Relasi `belongsTo(PhotoSession::class)`, local scope `scopeSelected()`.
- **Kebutuhan Task**: Migrations Fase 1.1 - 1.3.
- **Deliverables**: `app/Models/PhotoSession.php`, `app/Models/SessionParticipant.php`, `app/Models/SessionPhoto.php`.
- **Acceptance Criteria**: Relasi dua arah berjalan mulus, scope aktif memfilter sesi yang belum kedaluwarsa.

---

### **FASE 2: Antarmuka Bilik Sesi, Kamera & Real-Time Signaling**

#### **TASK 2.1: Antarmuka Bilik Foto Bilateral (`booth/room.blade.php`)**
- **Judul**: Pembuatan Tampilan Bilik Foto Responsif Split-Screen
- **Objective**: Menyediakan viewport interaktif yang menampilkan feed kamera lokal (Host) dan feed kamera mitra (Guest).
- **Description**:
  Merancang halaman bilik foto dengan layout brutalist modern:
  - Header sesi: Kode sesi (`SF-XXXXX`), timer kedaluwarsa, tombol copy link undangan, tombol darurat keluar/tutup bilik.
  - Area Utama: Dual video player (kamera diri sendiri & kamera mitra), overlay watermark preview frame (opsional), indikator status koneksi (Pill badge "Ready" / "Connecting").
  - Control Bar Bawah: Tombol izin kamera, tombol mic toggle, status kuota take (`Take 0 / 10`), tombol utama shutter countdown (hanya aktif untuk Host saat kedua peserta "Ready").
- **Kebutuhan Task**: Komponen `<x-card>`, `<x-button>`, `<x-badge>`, `<x-modal>`, layout `layouts/app.blade.php`.
- **Deliverables**: `resources/views/booth/room.blade.php`.
- **Acceptance Criteria**: Tampilan rapi pada rasio split horizontal desktop dan stacked vertical pada mobile.

#### **TASK 2.2: Modul Browser Camera Manager (`camera-manager.js`)**
- **Judul**: Pengembangan Modul Akses Media Kamera & Streaming Lokal
- **Objective**: Menginisialisasi stream kamera perangkat pengguna dengan aman, menangani izin browser, dan mengikat stream ke video element.
- **Description**:
  Membangun script JavaScript client-side:
  - Memanggil `navigator.mediaDevices.getUserMedia({ video: { width: { ideal: 1920 }, height: { ideal: 1080 } }, audio: false })`.
  - Mengikat stream ke elemen `<video id="local-video" autoplay playsinline muted>`.
  - Penanganan kondisi error: kamera tidak ditemukan, kamera diblokir browser, atau sedang digunakan aplikasi lain.
  - Fungsi utilitas snapshot: Mengambil satu frame gambar dari feed `<video>` langsung ke offscreen `<canvas>` dengan resolusi asli sensor kamera.
- **Kebutuhan Task**: Browser Web API `MediaDevices`.
- **Deliverables**: `resources/js/booth/camera-manager.js`.
- **Acceptance Criteria**: Kamera aktif dalam < 2 detik setelah izin diberikan, pesan error ramah muncul jika izin ditolak.

#### **TASK 2.3: Real-Time Signaling & State Synchronizer**
- **Judul**: Integrasi Sinkronisasi Real-Time (Laravel Reverb / WebSockets / WebRTC)
- **Objective**: Menyinkronkan status kesiapan kamera, pemicu hitung mundur, dan sinyal shutter antar-pengguna secara instan (< 100ms latency).
- **Description**:
  Mengonfigurasi channel siaran privat `presence-session.{session_code}`:
  - Event `ParticipantJoined` & `ParticipantLeft`.
  - Event `CameraReadyStateChanged` (ketika peserta selesai menyalakan kamera).
  - Event `CountdownTriggered` (ketika Host memulai sesi foto).
  - Event `PhotoCapturedSignal` (konfirmasi foto telah tersimpan di buffer).
- **Kebutuhan Task**: Laravel Broadcasting (Reverb / Pusher driver), Laravel Echo.
- **Deliverables**: `app/Events/Booth/CountdownTriggered.php`, `app/Events/Booth/ParticipantReadyState.php`, `resources/js/booth/signaling.js`.
- **Acceptance Criteria**: Tombol shutter Host otomatis berubah dari disabled ke enabled setelah event `CameraReadyStateChanged` diterima dari seluruh peserta.

---

### **FASE 3: Mesin Bilik Foto (Countdown, Multi-Take & Kurasi)**

#### **TASK 3.1: Countdown Synchronization Engine & Audio-Visual Ticker**
- **Judul**: Pembuatan Komponen Hitung Mundur Serentak & Audio Ticker
- **Objective**: Memberikan hitungan mundur 3 detik / 5 detik yang sinkron di layar seluruh peserta sebelum shutter mengambil gambar.
- **Description**:
  Membangun animasi visual angka countdown besar di tengah layar (3... 2... 1... Flash!) disertai efek suara ketukan (audio bip) dan simulasi kilatan cahaya putih (*screen flash effect*) tepat saat foto diambil.
- **Kebutuhan Task**: Web Audio API / audio assets bebas royalti, CSS keyframe flash effect.
- **Deliverables**: `resources/js/booth/countdown-engine.js`.
- **Acceptance Criteria**: Waktu eksekusi snapshot di semua browser peserta terjadi serentak dengan deviasi kurang dari 150 milidetik.

#### **TASK 3.2: Take Limit Enforcement & Buffer Storage API**
- **Judul**: Backend API Pengawasan Kuota Foto & Penyimpanan Buffer Sementara
- **Objective**: Membatasi jumlah pengambilan foto maksimal 10-20 kali sesuai aturan BR-07 dan mengamankan upload file snapshot.
- **Description**:
  Membuat controller `BoothCaptureController::store`:
  - Menerima payload base64 / multipart blob foto dari browser masing-masing peserta.
  - Memeriksa apakah `current_take < take_limit`. Jika sudah mencapai batas, kunci sesi dan ubah status menjadi `selection`.
  - Menyimpan file ke temporary storage disk (`storage/app/temp/sessions/{code}/take_{n}_{user_id}.jpg`).
  - Mencatat record ke tabel `session_photos`.
- **Kebutuhan Task**: Form Request `CapturePhotoRequest`, Model `PhotoSession`.
- **Deliverables**: `app/Http/Controllers/Booth/CaptureController.php`, `app/Http/Requests/Booth/CapturePhotoRequest.php`.
- **Acceptance Criteria**: Permintaan capture ke-11 pada sesi berkuota 10 otomatis ditolak dengan status HTTP 422.

#### **TASK 3.3: Halaman Kurasi Foto & Studio Filter Warna (`booth/select.blade.php`)**
- **Judul**: Implementasi Antarmuka Kurasi Hasil Take & Pemilihan Filter
- **Objective**: Memfasilitasi musyawarah partisipan untuk memilih 1 set foto terbaik dan menerapkan filter estetik sebelum digabung dengan bingkai.
- **Description**:
  Membangun halaman kurasi foto:
  - Tampilan grid carousel dari seluruh take (misal 10 take yang telah diambil).
  - Indikator pemilihan: Host memilih take terbaik untuk dimasukkan ke template.
  - Opsi filter warna instan via CSS filter / Canvas: Normal, Black & White (Mono), Vintage Warm, Pastel Glow, Soft Moody.
  - Tombol aksi final: "Proses & Pasang ke Frame" (`Proceed to Compositing`).
- **Kebutuhan Task**: Reusable component `<x-card>`, Blade view kurasi, data relasi `session_photos`.
- **Deliverables**: `resources/views/booth/select.blade.php`, `resources/js/booth/filter-studio.js`.
- **Acceptance Criteria**: Foto terpilih ter-update di database (`is_selected = true`) dan filter yang dipilih tersimpan di metadata sesi.

---

### **FASE 4: Mesin Penggabungan Frame (Compositing Engine) & Output**

#### **TASK 4.1: Client-Side & Server-Side Canvas Compositing Engine**
- **Judul**: Mesin Penggabungan Foto Partisipan ke Slot Layout Frame
- **Objective**: Menggabungkan foto-foto peserta yang terpilih ke dalam koordinat lubang slot yang telah didefinisikan pada `frames.layout_config` dan menimpa overlay PNG frame di atasnya.
- **Description**:
  Mengembangkan modul compositing:
  1. Membaca data koordinat slot frame (`x`, `y`, `width`, `height`) dari tabel `frames`.
  2. Melakukan clipping & penyesuaian rasio foto peserta ke dalam setiap slot.
  3. Menempelkan layer gambar overlay PNG transparan karya creator di atas layer foto.
  4. Menerapkan watermark subtle / footer tanggal sesi jika diaktifkan.
- **Kebutuhan Task**: HTML5 Canvas API (client-side) atau Intervention Image v3 (server-side backup).
- **Deliverables**: `resources/js/booth/compositor.js`, `app/Services/PhotoCompositorService.php`.
- **Acceptance Criteria**: Hasil penggabungan presisi mengikuti koordinat slot tanpa ada celah bocor (*pixel leakage*).

#### **TASK 4.2: Print-Ready 300 DPI High-Resolution Renderer**
- **Judul**: Rendering Aset Resolusi Tinggi Siap Cetak
- **Objective**: Menghasilkan file foto beresolusi tajam sesuai standar cetak foto fisik (300 DPI) maupun format mobile strip vertikal (1080x1920).
- **Description**:
  Menyusun generator gambar final yang merender canvas dalam dimensi skala penuh (contoh: 4R = 1200x1800 px pada 300 DPI, Strip 1:3 = 1200x3600 px) dengan kompresi lossless PNG dan high-quality JPEG 95%.
- **Kebutuhan Task**: PHP GD / Imagick extension, Intervention Image.
- **Deliverables**: `app/Services/HighResExportService.php`.
- **Acceptance Criteria**: File akhir memiliki ukuran piksel tajam tanpa artefak blur dan siap dicetak ke printer foto mini.

#### **TASK 4.3: Secure Download & Shareable Session Summary**
- **Judul**: Endpoint Unduhan Aman & Halaman Hasil Akhir (`booth/summary.blade.php`)
- **Objective**: Menyediakan akses unduh bagi seluruh partisipan sesi yang sah dan membagikan kartu ringkasan photobooth.
- **Description**:
  - Halaman ringkasan: Menampilkan hasil frame final, statistik sesi (durasi, jumlah take), tombol unduh `.PNG` dan `.JPG`.
  - Tautan download dilindungi Signed Route (`URL::signedRoute`) untuk mencegah akses pihak ketiga yang tidak berwenang.
- **Kebutuhan Task**: Signed URLs Laravel, Controller `BoothSummaryController`.
- **Deliverables**: `resources/views/booth/summary.blade.php`, `app/Http/Controllers/Booth/SummaryController.php`.
- **Acceptance Criteria**: Tombol download menghasilkan file gambar lossless dengan penamaan rapi (`SEFRAME-SF-XXXXX.png`).

---

### **FASE 5: Sistem Finansial (Dompet Poin, Payment Gateway & Disbursement)**

#### **TASK 5.1: Skema Database Dompet & Transaksi (`wallets` & `transactions`)**
- **Judul**: Migrasi Tabel Dompet Pengguna & Buku Kas Transaksi
- **Objective**: Menangani pencatatan saldo poin pengguna dan histori mutasi saldo secara aman dan terlacak.
- **Description**:
  Membuat migration:
  - `wallets`: `id`, `user_id` (unik, FK users), `balance_points` (unsignedInteger default 0), `timestamps`.
  - `transactions`: `id`, `reference_id` (string unik, e.g. `TRX-20261016-XXXX`), `user_id`, `type` enum(`topup`, `purchase_frame`, `gift`, `payout`, `platform_fee`), `points` (integer), `amount_idr` (decimal 12,2), `status` enum(`pending`, `settled`, `failed`, `expired`), `payment_method`, `payload_response` (json), `timestamps`.
- **Kebutuhan Task**: Model `User`.
- **Deliverables**: `database/migrations/2026_10_16_000004_create_wallets_and_transactions_tables.php`, `app/Models/Wallet.php`, `app/Models/Transaction.php`.
- **Acceptance Criteria**: Setiap perubahan saldo wajib memiliki baris histori di tabel `transactions` (`double-entry audit trail`).

#### **TASK 5.2: Integrasi Payment Gateway Top-Up Poin (Midtrans / Xendit)**
- **Judul**: Implementasi Alur Top-Up Poin & Callback Webhook Controller
- **Objective**: Mengonversi Rupiah menjadi Saldo Poin secara otomatis via pembayaran digital (QRIS, VA, E-Wallet).
- **Description**:
  - Halaman Top-Up: Pilihan paket nominal poin (contoh: 20 Poin = Rp 20.000, 50 Poin = Rp 50.000).
  - Pembuatan invoice / Snap Token ke API Payment Gateway.
  - Endpoint Webhook Controller (`PaymentCallbackController`): Menerima notifikasi settlement, memverifikasi cryptographic signature, dan mengeksekusi penambahan saldo poin dalam `DB::transaction` atomic.
- **Kebutuhan Task**: Package HTTP Client Laravel, environment variable `PAYMENT_GATEWAY_SERVER_KEY`.
- **Deliverables**: `app/Http/Controllers/Finance/TopUpController.php`, `app/Http/Controllers/Finance/PaymentCallbackController.php`, `resources/views/user/wallet/topup.blade.php`.
- **Acceptance Criteria**: Saldo poin bertambah secara instan begitu webhook valid menerima status lunas dari Payment Gateway.

#### **TASK 5.3: Mesin Pembagian Hasil (Revenue Share) & Saweran Gift Kreator**
- **Judul**: Logika Bagi Hasil Penjualan Frame (80/20) & Kirim Gift Poin
- **Objective**: Membagi pendapatan secara proporsional kepada kreator saat template berbayar digunakan dan mendukung pemberian tip/gift.
- **Description**:
  Membangun service `RevenueShareService`:
  - Saat sesi menggunakan frame berbayar (misal 20 poin): potong saldo pembuat sesi 20 poin, alokasikan 80% (16 poin) ke dompet Creator pemilik frame, alokasikan 20% (4 poin) ke kas platform.
  - Fitur Gift: Tombol "Beri Apresiasi Poin" di profil kreator atau di akhir sesi bilik untuk menyawer kreator secara langsung.
- **Kebutuhan Task**: `RevenueShareService`, Model `Wallet`, Model `Frame`.
- **Deliverables**: `app/Services/Finance/RevenueShareService.php`, `app/Http/Controllers/Finance/GiftController.php`.
- **Acceptance Criteria**: Transaksi pembagian hasil gagal total (*rollback*) jika saldo poin pengguna tidak mencukupi.

#### **TASK 5.4: Modul Pencairan Royalti Kreator (*Creator Disbursement*)**
- **Judul**: Alur Pengajuan & Persetujuan Penarikan Saldo Kreator ke Bank
- **Objective**: Memfasilitasi kreator menarik poin royalti menjadi uang tunai ke rekening bank resmi setelah disetujui platform.
- **Description**:
  - Creator: Form penarikan dana dengan validasi saldo minimum (Rp 50.000), input nama bank, nomor rekening, dan nama pemilik.
  - Saldo poin yang ditarik otomatis dikunci (*held points*) agar tidak dapat dipakai dobel.
  - Admin Panel: Antarmuka Superadmin untuk menginspeksi mutasi poin, memverifikasi rekening, menyetujui (*approve*) atau menolak (*reject* dengan alasan) pencairan dana.
- **Kebutuhan Task**: Middleware `role:creator`, `role:superadmin`, RBAC permission `payouts.manage`.
- **Deliverables**: `app/Http/Controllers/Creator/DisbursementController.php`, `app/Http/Controllers/Admin/PayoutManagementController.php`, `resources/views/creator/wallet/withdraw.blade.php`, `resources/views/admin/payouts/index.blade.php`.
- **Acceptance Criteria**: Poin yang ditolak otomatis dikembalikan ke saldo aktif kreator; poin yang disetujui berubah status menjadi settled transfer.

---

### **FASE 6: Keamanan, Moderasi, Privasi & Uji Terpadu**

#### **TASK 6.1: Sistem Pelaporan Pelanggaran & Instant Block Bilik**
- **Judul**: Fitur Report & Pemutusan Sesi Darurat (*Safety Control*)
- **Objective**: Melindungi partisipan dari perilaku tidak pantas, pelecehan, atau konten vulgar selama bilik foto berlangsung.
- **Description**:
  - Modal Report (`<x-modal name="report-modal">`): Opsi alasan pelanggaran (Pelecehan, Konten Tak Pantas, Spam) dengan opsi lampiran tangkapan layar bukti.
  - Fitur *Terminate & Block*: Host dapat memutus sesi secara paksa, mencatat laporan ke tabel `session_reports`, dan memblokir ID pelanggar agar tidak dapat memasuki sesi Host tersebut di masa depan.
  - Panel Admin Moderasi: Tinjauan laporan masuk untuk tindakan suspend akun atau blokir permanen.
- **Kebutuhan Task**: Migration `session_reports`, Model `SessionReport`.
- **Deliverables**: `app/Http/Controllers/Booth/ReportController.php`, `app/Models/SessionReport.php`, `resources/views/admin/moderation/reports.blade.php`.
- **Acceptance Criteria**: Sesi langsung tertutup seketika untuk kedua belah pihak saat Host menekan tombol "Putus & Laporkan".

#### **TASK 6.2: Otomasi Pemusnahan Data Privasi (*Privacy Auto-Purge*)**
- **Judul**: Scheduled Command Pembersihan File Mentah & Sesi Kedaluwarsa (> 24 Jam)
- **Objective**: Memenuhi prinsip *Zero Cloud Exposure* dan retensi privasi dengan menghapus seluruh file foto snapshot yang tidak terpilih setelah 24 jam.
- **Description**:
  Menulis Laravel Artisan Command `sessions:purge-expired`:
  - Mencari sesi yang berstatus `completed` atau `expired` lebih dari 24 jam yang lalu.
  - Menghapus file fisik snapshot mentah di storage disk yang bertanda `is_selected = false`.
  - Mengosongkan record sementara untuk menghemat kapasitas storage server.
  - Mendaftarkan command ke Laravel Scheduler (`routes/console.php` dijalankan setiap jam).
- **Kebutuhan Task**: Laravel Console Schedule, File Storage API.
- **Deliverables**: `app/Console/Commands/PurgeExpiredSessionPhotos.php`, `routes/console.php`.
- **Acceptance Criteria**: File foto mentah berhasil terhapus dari storage fisik tanpa merusak file foto final yang telah diunduh.

#### **TASK 6.3: Automated Feature & End-to-End Test Suite**
- **Judul**: Penulisan Pengujian Otomatis Alur Sesi, Dompet & Keamanan
- **Objective**: Menjamin seluruh alur bisnis yang saling terhubung bekerja tanpa regresi atau celah keamanan.
- **Description**:
  Mengembangkan automated feature tests:
  - `PhotoSessionLifecycleTest`: Tes pembuatan sesi, pembatasan take limit 10x, dan perpindahan status ke selection.
  - `WalletTransactionTest`: Tes atomic balance, integrasi webhook payment callback, dan kalkulasi bagi hasil 80/20.
  - `SessionSecurityTest`: Tes isolasi akses bilik antar-user dan pemutusan darurat via fitur report.
- **Kebutuhan Task**: PHPUnit / Pest runner, DatabaseTransactions trait.
- **Deliverables**: `tests/Feature/PhotoSessionLifecycleTest.php`, `tests/Feature/WalletTransactionTest.php`, `tests/Feature/SessionSecurityTest.php`.
- **Acceptance Criteria**: 100% test cases berjalan hijau (passed).

---

## 5. REKOMENDASI TAHAPAN EKSEKUSI (PRIORITAS SPRINT)

Berdasarkan dependensi arsitektur:
1. **Sprint 2 (Prioritas Tertinggi)**: **Fase 1 (Domain Model Sesi) + Fase 2 (Akses Kamera & Viewport Bilik)**  
   *Alasan*: Tanpa domain sesi dan akses kamera, bilik photobooth tidak dapat diuji interaksinya.
2. **Sprint 3**: **Fase 3 (Countdown, Take Limit & Kurasi) + Fase 4 (Compositing Engine)**  
   *Alasan*: Ini adalah *core value proposition* dari SEFRAME (menghasilkan cetak strip foto).
3. **Sprint 4**: **Fase 5 (Dompet Poin & Integrasi Payment Gateway)**  
   *Alasan*: Mengaktifkan ekonomi komersial bagi kreator dan monetisasi platform.
4. **Sprint 5**: **Fase 6 (Moderasi, Privasi Auto-Purge & QA End-to-End)**  
   *Alasan*: Pengamanan platform sebelum peluncuran publik (*public release*).
