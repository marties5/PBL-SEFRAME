# Analisis Proses Bisnis & Pemetaan Peran (Role Analysis) — SEFRAME

Dokumen ini memuat analisis arsitektur proses bisnis end-to-end, alur data interaksi antar peran, serta rincian modul dan fitur operasional untuk tiga entitas utama aplikasi **SEFRAME**: **Superadmin**, **Creator**, dan **User**.

---

## 1. Ikhtisar Ekosistem Bisnis SEFRAME

**SEFRAME** (*"Jauh di peta, tetap satu frame"*) adalah platform bilik foto virtual sinkron (*real-time collaborative photobooth*) yang memungkinkan dua pengguna atau lebih di lokasi/kota berbeda masuk ke satu bilik foto digital, melakukan sinkronisasi kamera, berfoto bersama dalam satu bingkai, dan mengunduh strip foto beresolusi tinggi.

Model bisnis ini ditopang oleh ekosistem ekonomi token virtual:
1. **Creator** mendesain dan mengunggah frame artistik serta menentukan harga token (*unlock cost*).
2. **Superadmin** mengendalikan parameter moneter (kurs IDR ke Token, promo, konfigurasi Midtrans, pengawasan buku besar/ledger, dan audit penipuan).
3. **User** membeli token via Midtrans Payment Gateway, membuat bilik foto, mengundang rekan secara daring, menyewa frame kreator, dan membayar token untuk mengekspor hasil foto.

```mermaid
flowchart TD
    subgraph CreatorFlow["1. Creator (Kreator Konten)"]
        C1["Desain Overlay PNG Transparan"] --> C2["Tentukan Rasio & Visual Slot Editor"]
        C2 --> C3["Set Harga Token & Publikasikan Frame"]
    end

    subgraph AdminFlow["2. Superadmin (Tata Kelola Platform)"]
        A1["Konfigurasi Midtrans & Keamanan"] --> A2["Maker-Checker Kurs Token & Promo"]
        A2 --> A3["Audit Double-Entry Ledger & Fraud Review"]
    end

    subgraph UserFlow["3. User (Konsumen Akhir)"]
        U1["Registrasi / Login Google"] --> U2["Top-up Saldo Token via Midtrans"]
        U2 --> U3["Pilih Frame di Katalog"]
        U3 --> U4["Buat Room & Bagikan Kode / Tautan"]
        U4 --> U5["Sinkronisasi Kamera & Slot Jepret Bersama"]
        U5 --> U6["Bayar Token & Unduh Strip Foto HD"]
    end

    C3 -. "Katalog Frame Tersedia" .-> U3
    A2 -. "Aturan Kurs & Nilai Token" .-> U2
    U6 -. "Royalti Pemakaian Frame" .-> C1
```

---

## 2. Analisis Alur & Fitur Peran: Superadmin

Superadmin bertanggung jawab atas tata kelola sistem, kepatuhan finansial, pencegahan penipuan (*fraud prevention*), pengawasan sesi aktif, serta manajemen pengguna.

### A. Fitur Utama Superadmin
1. **Financial & Tokenomics Dashboard:**
   - Memantau total penerimaan kotor (*Gross Revenue IDR*) harian, bulanan, dan total.
   - Memantau *Circulating Token Supply* (token beredar yang dipecah menjadi token `MAIN` dan token `BONUS`).
   - Melacak *Token Burn Rate* (konsumsi token dari sesi foto berbayar).
   - Verifikasi kesehatan buku besar ganda (*Double-Entry Ledger Invariant Health*) untuk mendeteksi *discrepancy* saldo token vs buku besar secara otomatis.
2. **Maker-Checker Rate Management:**
   - Mengusulkan kurs konversi IDR ke Token (misal Rp 1.000 = 1 Token).
   - Memerlukan persetujuan admin kedua (*checker*) sebelum kurs berlaku secara publik guna mencegah korupsi tarif sepihak.
3. **Promotion & Bonus Engine:**
   - Pembuatan promo berbasis kuota, total anggaran token (*budget tokens*), batas per pengguna, atau bonus berjenjang (*tiering bonus basis points/bps*).
   - Mekanisme *Pause* dan *Resume* promosi aktif secara instan.
4. **Top-up Monitoring, Review & Clawback:**
   - Memeriksa transaksi top-up yang ditandai sistem berstatus `REVIEW`.
   - Mengambil tindakan *Approve*, *Reject* (dengan pengembalian kuota promo & pembekuan dompet opsional), atau *Clawback* (penarikan kembali token yang telah dikreditkan jika terjadi *chargeback* atau transaksi curang).
5. **Gateway & Payment Settings:**
   - Pengaturan kredensial Midtrans (*Server Key*, *Client Key*, *Merchant ID*, *Production/Sandbox mode*).
   - Fitur uji koneksi (*Ping/Test Connection*) ke API Midtrans.
6. **User & Session Management:**
   - Manajemen akun pengguna: Filter status (aktif/dibekukan), ubah role, dan toggle status pengguna.
   - Manajemen sesi login aktif: Pantau IP address, User-Agent, lokasi geografis (IP Geolocation), serta pencabutan (*revoke/kill*) sesi secara tunggal atau massal (*batch purge*).

### B. Flowchart Alur Operasional Superadmin
```mermaid
flowchart TD
    StartAdmin["Login Superadmin"] --> AdminDash["Dashboard Finansial & Metrik Sistem"]
    
    AdminDash --> SecRate["1. Manajemen Kurs Token"]
    SecRate --> RatePropose["Admin A Mengajukan Draft Kurs Baru"]
    RatePropose --> RateReview{"Admin B (Checker) Meninjau?"}
    RateReview -- "Approve" --> RateActive["Kurs Baru Aktif & Berlaku Publik"]
    RateReview -- "Reject" --> RateRejected["Draft Ditolak / Dibatalkan"]

    AdminDash --> SecTopup["2. Audit Top-up & Fraud Review"]
    SecTopup --> CheckReview{"Transaksi Status REVIEW?"}
    CheckReview -- "Valid" --> ApproveTopup["Approve Review: Kreditkan Token ke User"]
    CheckReview -- "Mencurigakan" --> RejectTopup["Reject: Batalkan & Opsi Freeze Wallet"]
    CheckReview -- "Fraud Setelah Terkredit" --> Clawback["Clawback: Tarik Saldo Token & Catat Ledger"]

    AdminDash --> SecPromo["3. Manajemen Promosi (Maker-Checker)"]
    SecPromo --> PromoAction["Set Kuota, Tier Bonus & Anggaran"]
    
    AdminDash --> SecUser["4. Manajemen Akun & Sesi Login"]
    SecUser --> UserControl["Filter Akun, Toggle Is_Active, Revoke Sesi Login"]
```

---

## 3. Analisis Alur & Fitur Peran: Creator

Creator adalah mitra pembuat konten visual yang memperkaya ekosistem dengan menyediakan bingkai foto unik, baik gratis maupun berbayar (monetisasi via token royalti).

### A. Fitur Utama Creator
1. **Creator Registration & Onboarding:**
   - Alur pendaftaran mandiri khusus kreator via [`/creator/register`](file:///d:/PBL-SEFRAME/routes/web.php#L68-L71) dengan penetapan peran otomatis.
2. **Creator Performance Dashboard:**
   - Pemantauan metrik portofolio: Total frame yang dibuat, rasio aktif vs draft, serta total slot foto yang tersedia.
   - Pemantauan statistik pemakaian: Jumlah sesi pengguna yang menggunakan frame kreator, pemakaian mingguan, dan total foto HD yang dihasilkan.
   - Metrik akumulasi royalti token dari sesi berbayar yang menggunakan karyanya.
3. **Aspect Ratio Selection:**
   - Pemilihan orientasi kanvas standar sebelum mengunggah:
     - `1:3` (Strip Photobooth Klasik)
     - `2:3` (Standar Vertikal / Portrait)
     - `1:1` (Persegi / Square)
     - `16:9` (Lanskap / Horizontal)
4. **Visual Interactive Slot Editor:**
   - Unggah gambar overlay berformat PNG dengan area transparan untuk foto.
   - Editor visual interaktif untuk menentukan letak koordinat slot foto: `x`, `y`, `width`, `height`, dan `rotation` untuk setiap kotak foto.
5. **Live Testing Compositor:**
   - Pengujian live sebelum dipublikasikan: Menimpa sampel foto wajah ke dalam koordinat slot untuk melihat kecocokan visual sebelum frame dirilis ke publik.
6. **Pricing & Lifecycle Management:**
   - Menetapkan harga token (`price_points` = 0 untuk gratis, >0 untuk premium).
   - Pengaktifan/penonaktifan frame (*publish/unpublish*) secara mandiri.

### B. Flowchart Alur Operasional Creator
```mermaid
flowchart TD
    StartCreator["Login Kreator"] --> CreatorDash["Dashboard Kreator & Analisis Royalti"]
    CreatorDash --> FrameMenu["Kelola Desain Frame"]
    
    FrameMenu --> RatioSelect["1. Pilih Rasio Kanvas (1:3, 2:3, 1:1, 16:9)"]
    RatioSelect --> UploadOverlay["2. Unggah Desain Overlay PNG (Transparan)"]
    UploadOverlay --> VisualEditor["3. Visual Slot Editor (Atur Koordinat Kotak Foto)"]
    VisualEditor --> SetPricing["4. Konfigurasi Metadata (Judul, Deskripsi, Harga Token)"]
    SetPricing --> LiveComp["5. Live Testing Compositor (Uji Pratinjau Foto Sampel)"]
    
    LiveComp --> PublishCheck{"Publikasikan Frame?"}
    PublishCheck -- "Aktifkan (is_active = true)" --> LiveCatalog["Tersedia di Katalog Publik"]
    PublishCheck -- "Simpan Draf (is_active = false)" --> DraftSaved["Disimpan di Koleksi Kreator"]
    
    LiveCatalog --> EarnRoyalty["Pengguna Memakai Sesi Berbayar -> Akumulasi Royalti Token"]
```

---

## 4. Analisis Alur & Fitur Peran: User (Konsumen / Guest)

User adalah pengguna akhir yang menikmati bilik foto virtual bersama pasangan, teman, atau keluarga secara interaktif meski terpisah jarak.

### A. Fitur Utama User
1. **Autentikasi & Akun:**
   - Pendaftaran email/password mandiri atau *One-Click Sign-In* via Google OAuth.
   - Dukungan *Guest Participant*: Teman dapat masuk ke bilik foto langsung menggunakan kode 6-digit atau tautan bilik (`/room/{code}`) tanpa diwajibkan mendaftar.
2. **Sistem Token & Dompet Virtual (Midtrans Top-up):**
   - Transparansi kurs konversi IDR ke Token.
   - Kalkulasi kutipan instan (*Quote Engine*) dengan estimasi bonus promo dan sisa pembulatan rupiah (*rounding remainder*).
   - Integrasi *Midtrans Snap Popup*: Pembayaran multi-channel (QRIS, Virtual Account, GoPay, Kartu Kredit).
   - Pencatatan transaksi transparan dan status mutasi saldo secara real-time.
3. **Katalog & Pemilihan Frame:**
   - Eksplorasi katalog frame publik berdasarkan kreator, tema, jumlah slot, dan biaya token.
4. **Virtual Photobooth Room (Bilik Foto Real-Time):**
   - Pembuatan bilik foto otomatis dengan status siklus hidup kamar: `waiting` $\rightarrow$ `ready` $\rightarrow$ `active/shooting` $\rightarrow$ `payment_pending` $\rightarrow$ `completed`.
   - **Klaim Slot Foto**: Host dan partner memilih kotak foto mana yang akan diisi oleh masing-masing kamera.
   - **Sinkronisasi Kamera & Sinyal WebRTC**: Pertukaran streaming video langsung antar perangkat tanpa membebani server relay.
   - **Jepret Serentak**: Tombol hitung mundur sinkron (*synchronized countdown shutter*) dengan batas jepretan (misal 10 kali jepret).
   - **Pratinjau Hasil & Seleksi**: Memilih foto terbaik untuk masing-masing slot.
5. **Buka Hasil & Pembayaran Token:**
   - Pembayaran biaya sewa frame (*unlock cost*) menggunakan saldo token host di tahap akhir sebelum unduh (*post-shoot unlock*).
   - Pemotongan token berbasis lot FIFO (`token_lots`), memprioritaskan konsumsi token bonus sebelum token utama.
6. **Ekspor & Galeri Strip Foto:**
   - Komposisi foto beresolusi tinggi dengan stempel waktu, lokasi kota (misal *Malang $\times$ Bandung*), dan branding.
   - Penyimpanan aman di Supabase Storage / S3 dengan masa retensi 7 hari sebelum auto-purge.

### B. Flowchart Alur Operasional User
```mermaid
flowchart TD
    UserStart["User Masuk ke Platform"] --> AuthCheck{"Sudah Punya Akun?"}
    AuthCheck -- "Belum" --> Reg["Registrasi Akun / Login Google"]
    AuthCheck -- "Sudah" --> UserDash["User Dashboard & Dompet Token"]
    
    UserDash --> CheckBalance{"Saldo Token Cukup untuk Sesi?"}
    CheckBalance -- "Tidak" --> TopupFlow["Top-up Token (Quote -> Midtrans Snap -> Saldo Masuk)"]
    TopupFlow --> UserDash
    CheckBalance -- "Cukup" --> BrowseFrames["Pilih Frame di Katalog"]
    
    BrowseFrames --> CreateRoom["Buat Bilik Sesi Baru (Host)"]
    CreateRoom --> ShareCode["Bagikan Kode Sesi / URL ke Rekan (Partner)"]
    ShareCode --> EnterBooth["Masuk Bilik Foto Interaktif"]
    
    EnterBooth --> ClaimSlots["Klaim Slot Kamera (Host di Kotak 1, Partner di Kotak 2)"]
    ClaimSlots --> StartSession["Mulai Sesi Jepret (Sinkronisasi WebRTC & Timer)"]
    StartSession --> ShootCycle["Ambil Foto Bersama (Hingga 10 Kali Jepret)"]
    ShootCycle --> ReviewSelection["Pilih Foto Terbaik per Slot"]
    
    ReviewSelection --> PayUnlock{"Bayar Unlock Cost Pakai Token?"}
    PayUnlock -- "Konfirmasi Bayar" --> DeductToken["Potong Token via Ledger & Selesaikan Sesi"]
    DeductToken --> GenerateCollage["Generate Komposit Strip Foto HD"]
    GenerateCollage --> DownloadStrip["Unduh Strip Foto (Tersimpan 7 Hari)"]
```

---

## 5. Matriks Ringkasan Hak Akses Antar Peran (RBAC)

| Modul & Kapabilitas | Superadmin | Creator | User | Guest / Non-Login |
| :--- | :---: | :---: | :---: | :---: |
| **Katalog Frame Publik** | Read | Read | Read | Read |
| **Upload & Desain Frame** | Full Akses | Milik Sendiri | Tidak Ada | Tidak Ada |
| **Bilik Foto (Host)** | Full Akses | Dapat Membuat | Dapat Membuat | Tidak Ada (Harus Login) |
| **Bilik Foto (Partner / Tamu)** | Ya | Ya | Ya | Ya (via Kode / Link) |
| **Top-up Saldo Token** | Ya | Ya | Ya | Tidak Ada |
| **Kelola Kurs & Promo (Maker-Checker)** | Ya (Full) | Tidak Ada | Tidak Ada | Tidak Ada |
| **Review & Clawback Pembayaran** | Ya (Full) | Tidak Ada | Tidak Ada | Tidak Ada |
| **Audit Ledger Finansial** | Ya (Full) | Tidak Ada | Tidak Ada | Tidak Ada |
| **Manajemen Pengguna & Sesi** | Ya (Full) | Tidak Ada | Tidak Ada | Tidak Ada |
| **Dashboard Metrik Royalti** | Global | Milik Sendiri | Tidak Ada | Tidak Ada |

---

## 6. Diagram Relasi Sinergi Bisnis Terintegrasi

```mermaid
sequenceDiagram
    autonumber
    actor Creator as Kreator
    actor UserHost as User (Host)
    actor UserGuest as User (Tamu)
    actor Admin as Superadmin
    participant Sys as Sistem SEFRAME
    participant Pay as Midtrans & Ledger

    Admin->>Sys: Tetapkan Kurs Token & Setujui Promo (Maker-Checker)
    Creator->>Sys: Unggah Frame PNG, Set Koordinat Slot & Harga Token
    UserHost->>Pay: Top-up Saldo Token (IDR -> Token via Midtrans)
    Pay-->>UserHost: Saldo Token Masuk ke Dompet
    UserHost->>Sys: Buat Room Foto & Pilih Frame Kreator
    UserHost->>UserGuest: Kirim Tautan Masuk / Kode 6-Digit
    UserGuest->>Sys: Masuk ke Bilik Foto (Join via Code)
    UserHost->>UserGuest: Negosiasi Sinyal Kamera & Klaim Slot Kotak
    UserHost->>Sys: Jepret Serentak (Upload Raw Photos ke Storage)
    UserHost->>Sys: Selesaikan Sesi & Konfirmasi Pembayaran Token
    Sys->>Pay: Catat Ledger SPEND (Potong Token Host, Kredit Royalti Kreator)
    Sys-->>UserHost: Rilis File Strip Foto HD untuk Diunduh
    Sys-->>UserGuest: Rilis File Strip Foto HD untuk Diunduh
```
