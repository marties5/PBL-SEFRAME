# 🧪 QA Report — PBL-SEFRAME

| Item | Keterangan |
|---|---|
| **Tanggal** | 02 Desember 2026 |
| **Commit diuji** | `5596016` — *solve merge conflict admin/frames* |
| **Environment** | PHP 8.3.33 · Composer 2.10.3 · Node v24.21.0 · SQLite |
| **Status working tree** | Bersih (tanpa perubahan belum di-commit) |
| **Metode** | Regression test (PHPUnit feature/unit), analisis akar masalah, review view & alur bisnis |

---

## 1. Ringkasan Eksekutif

```text
php artisan test  →  138 test | 133 lulus | 5 gagal | 783 assertions (±7 detik)
```

**Kesimpulan:** Suite test 96,4% hijau. Kegagalan terbagi dalam dua kategori:

1. **4 test basi (stale)** — aplikasi sengaja berubah (copywriting & alur bayar) tetapi test tidak disesuaikan.
2. **1 regresi UI nyata** — halaman *create frame* kehilangan label penjelasan yang masih dimiliki halaman *edit*.

Di luar suite test, ditemukan **1 bug branding** pada `.env` yang memengaruhi seluruh halaman dashboard.

> ⚠️ **Tidak ada perubahan kode yang dilakukan** saat penyusunan laporan ini. Semua rekomendasi menunggu keputusan tim.

---

## 2. Detail 5 Kegagalan Test

### 2.1 `AuthFlowTest::test_default_register_page_is_for_user_and_defaults_to_user_role`
- **Lokasi:** `tests/Feature/AuthFlowTest.php:42`
- **Assertion gagal:** `assertSee('REGISTRASI PENGGUNA')`
- **Fakta:** `resources/views/auth/register.blade.php:105` kini menampilkan eyebrow **`AKUN PENGGUNA`** (heading `Buat Akun Pengguna` masih ada dan lolos di baris 41).
- **Riwayat:** String `REGISTRASI PENGGUNA` dihapus dari view pada commit `6342e89` (*standarisasi and looks better*, 09-11-2026).
- **Klasifikasi:** 🟡 **Test basi** — perubahan copy sengaja, test tidak diupdate.
- **Rekomendasi:** Ganti ekspektasi menjadi `AKUN PENGGUNA`, atau kembalikan label lama jika itu yang diinginkan produk.

### 2.2 `AuthFlowTest::test_creator_register_page_is_for_creator_and_defaults_to_creator_role`
- **Lokasi:** `tests/Feature/AuthFlowTest.php:62`
- **Assertion gagal:** `assertSee('STUDIO KREATOR FRAME')`
- **Fakta:** `resources/views/creator/auth/register.blade.php` tidak lagi memuat string tersebut; halaman kini berjudul *Daftar Sebagai Creator* + *Rancang bingkai & raih royalti.*
- **Riwayat:** Dihapus pada commit `6342e89` (09-11-2026).
- **Klasifikasi:** 🟡 **Test basi**.
- **Rekomendasi:** Perbarui ekspektasi ke copy terbaru (mis. `KATALOG FRAME PREVIEW` atau heading halaman).

### 2.3 `CreatorFrameTest::test_creator_can_access_dashboard_and_frame_views`
- **Lokasi:** `tests/Feature/CreatorFrameTest.php:69`
- **Assertion gagal:** `assertSee('Lokal Laptop User')` pada halaman `creator.frames.create`
- **Fakta:**

  | View | Label penjelasan penyimpanan |
  |---|---|
  | `creator/frames/edit.blade.php:55` | `Penyimpanan: **Lokal Laptop User**` + info popover ✅ |
  | `creator/frames/create.blade.php:49-53` | Hanya badge `Siap` — label & popover **hilang** ❌ |

  Halaman create tetap punya logika draft lokal (`localSaveTime`, `localDraftAlert`, `STORAGE_KEY`) — hanya *label penjelasannya* yang hilang.
- **Riwayat:** Hilang saat rewrite halaman create pada commit `5e9bb59` (*Pengembangan Module create Frame - CREATOR*, 09-11-2026). Test edit (`CreatorFrameTest.php:143`) masih lolos karena view edit belum berubah.
- **Klasifikasi:** 🔴 **Regresi UI / inkonsistensi antar-halaman** — view yang perlu diperbaiki, bukan test-nya.
- **Dampak:** User di halaman create tidak mengetahui draft koordinat slot tersimpan di *browser*, bukan di server (kebingungan potensial soal privasi & penyimpanan).
- **Rekomendasi:** Tambahkan kembali blok label serupa dengan `edit.blade.php:52-60` ke halaman create.

### 2.4 `PaymentAdminTest::test_superadmin_dashboard_displays_revenue_circulating_tokens_and_spent_tokens`
- **Lokasi:** `tests/Feature/PaymentAdminTest.php:274`
- **Assertion gagal:** `assertViewHas('totalSpentTokens', 35)` — aktual **`0`**
- **Fakta:** Test hanya melakukan `POST /user/sessions` (buat sesi) lalu langsung memeriksa dashboard. Sejak commit `6342e89`, `PhotoSessionController::store()` **tidak memotong token**:

  > `PhotoSessionController.php:56-58` — *"Step 1: Buat sesi bilik foto (**tanpa potong token di awal**; pembayaran dilakukan di Step 6 setelah sesi foto)."*

  Potongan token kini terjadi di endpoint penyelesaian sesi (`PhotoSessionController.php:969-974`, `TopupCreditService::spend(...)` dipanggil saat sesi berbayar diselesaikan).
- **Klasifikasi:** 🟡 **Test basi / spesifikasi berubah** — **perlu keputusan produk** (lihat §3).
- **Rekomendasi:** Jika alur "bayar di akhir sesi" benar, ubah test agar menyelesaikan sesi (Step 6) sebelum memeriksa `totalSpentTokens` / `circulatingTokens`.

### 2.5 `TopupPaymentTest::test_clawback_deducts_tokens_allows_negative_balance_freezes_wallet_and_suspends_promo`
- **Lokasi:** `tests/Feature/TopupPaymentTest.php:427`
- **Assertion gagal:** `assertSame(80, ...token_balance)` — aktual **`110`**
- **Fakta:** Sama seperti §2.4 — top-up 110 token sukses (baris 412 lolos), tetapi pembuatan sesi frame berbayar 30 poin **tidak memotong saldo** karena alur bayar dipindah ke akhir sesi.
- **Klasifikasi:** 🟡 **Test basi / spesifikasi berubah** — **perlu keputusan produk**.
- **Rekomendasi:** Skenario test perlu diselesaikan sesinya dulu (memicu `spend`), baru klaim clawback dan asersi saldo `-30`.

---

## 3. ⚖️ Keputusan yang Dibutuhkan (Alur Bayar)

Perubahan commit `6342e89` (09-11-2026) memindahkan pemotongan token:

```text
ALUR LAMA (diasumsikan test):                ALUR BARU (kondisi kode sekarang):
Buat sesi  →  potong token langsung           Buat sesi  →  cek saldo saja (tidak potong)
                                              Selesai sesi (Step 6)  →  potong token
```

- **Jika alur baru benar** (sesuai komentar controller): perbarui **2 test** (§2.4, §2.5) + pastikan `BUSINESS_RULES.md` mendokumentasikan aturan ini (saat ini **tidak** menyebut kapan token sesi dipotong).
- **Jika alur lama benar**: ini **regresi bisnis berkelas High** — user bisa membuat sesi berbayar tanpa pernah terpotong selama sesi tidak diselesaikan.

> Catatan: `BUSINESS_RULES.md` saat ini tidak memuat aturan waktu pemotongan token sesi (hanya komisi penjualan template, baris 104). Dokumentasi spesifikasi perlu dilengkapi apapun keputusannya.

---

## 4. Temuan Tambahan (Di Luar Suite Test)

| ID | Temuan | Severity | Bukti | Rekomendasi |
|----|--------|----------|-------|-------------|
| **F-01** | `APP_NAME=Laravel` di `.env` | 🟠 **Medium** | `.env:1` → `APP_NAME=Laravel`; `layouts/app.blade.php:6` → `<title>@yield('title') - {{ config('app.name','SEFRAME') }}</title>` | Set `APP_NAME=SEFRAME` — berdampak pada judul tab **semua** halaman dashboard, `MAIL_FROM_NAME` (nama pengirim email), dan `VITE_APP_NAME` |
| **F-02** | Judul tab halaman create tampil *"... - Laravel"* | 🟡 Low (dampak F-01) | Dump response test: `<title>Visual Slot Editor - Buat Desain Frame - Laravel</title>` | Teratasi otomatis oleh perbaikan F-01 |
| **F-03** | Inkonsistensi UI create vs edit (label penyimpanan) | 🔴 Medium | Tabel pada §2.3 | Samakan komponen header kedua halaman |
| **F-04** | Gap spesifikasi: aturan potong token tidak didokumentasikan | 🟡 Medium | `BUSINESS_RULES.md` tanpa aturan token sesi | Tulis aturannya setelah keputusan §3 |

---

## 5. Cakupan yang Sudah Terbukti Aman (133 test lulus)

Berikut area inti terverifikasi hijau — tidak perlu dikhawatirkan dalam regresi ini:

- ✅ **Autentikasi & RBAC** — login, register multi-role, Google OAuth, reset password, proteksi halaman admin (`AuthFlowTest`, `DynamicRbacTest`)
- ✅ **Otorisasi superadmin/admin** — filter sesi, akses panel (`AdminSessionAuthorizationTest`, `AdminSessionFilterTest`)
- ✅ **Katalog & CRUD frame creator** — create, edit (termasuk rotasi slot), hapus, filter free/premium, pencarian (`FrameCatalogTest`, `FrameSearchFilterTest`, `CreatorFrameTest` sebagian)
- ✅ **Lifecycle sesi foto** — pembuatan, sinyal realtime, query service (`SessionLifecycleTest`, `SessionSignalTest`, `PhotoSessionTest`, `SessionQueryServiceTest`)
- ✅ **Top-up & ledger token** — quote, webhook Midtrans, idempotensi, invarian pembukuan (`TopupPaymentTest` sebagian, `TokenConverterTest`)
- ✅ **UI & akses user biasa** (`UserSessionTest`)

---

## 6. Rencana Perbaikan yang Diusulkan (belum dikerjakan)

**Prioritas 1 — Bug aplikasi:**
1. Kembalikan label `Penyimpanan: Lokal Laptop User` + popover ke `resources/views/creator/frames/create.blade.php` (selaraskan dengan `edit.blade.php:52-60`). → menyelesaikan test §2.3
2. Ubah `APP_NAME` di `.env` menjadi `SEFRAME`. → menyelesaikan F-01/F-02

**Prioritas 2 — Test (menunggu keputusan §3):**
3. Perbarui ekspektasi copy di `AuthFlowTest.php:42` dan `:62`.
4. Sesuaikan `PaymentAdminTest.php:274` dan `TopupPaymentTest.php:427` dengan alur bayar yang benar.

**Prioritas 3 — Dokumentasi:**
5. Tulis aturan pemotongan token sesi ke `BUSINESS_RULES.md`.

**Target akhir:** `php artisan test` → **138/138 hijau**.

---

## 7. Cara Mereproduksi

```powershell
cd "E:\Semester 5\PBL-SEFRAME"
php artisan test            # seluruh suite
php artisan test --filter=AuthFlowTest        # 2 kegagalan copy
php artisan test --filter=CreatorFrameTest    # 1 kegagalan label create
php artisan test --filter=PaymentAdminTest    # 1 kegagalan dashboard
php artisan test --filter=TopupPaymentTest    # 1 kegagalan clawback
```

---