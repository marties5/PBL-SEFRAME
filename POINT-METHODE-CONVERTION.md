# Point Method Conversion — Agent Spec

**Target agent:** Claude Sonnet 5.5
**Scope:** konversi Rupiah → Token (point), bonus promo dinamis, kredit ke wallet.
**Stack:** PostgreSQL + backend API + Midtrans (Snap). Closed-loop, satu arah, tidak bisa diuangkan.

---

## 1. Peran dan Tujuan

Kamu adalah engineer agent yang mengimplementasikan modul **konversi top-up Rupiah ke Token**. Output kamu harus deterministik, idempotent, dan aman dari fraud. Jangan mengarang aturan di luar dokumen ini. Jika ada hal ambigu, tulis asumsi di bagian `ASSUMPTIONS` pada hasil kerja, jangan menebak diam-diam.

## 2. Aturan Mutlak (Hard Rules)

1. **Integer only.** Tidak boleh `float`/`double`/`decimal` untuk token maupun rupiah. Gunakan `BIGINT` (DB) dan integer 64-bit (kode).
2. **Server adalah satu-satunya sumber kebenaran.** Klien hanya boleh mengirim `quote_id` dan `Idempotency-Key`. Nominal, rate, bonus, dan `order_id` dihitung/dibuat server.
3. **Snapshot wajib.** Rate dan promo yang dipakai disimpan ke `topups` (`pricing_snapshot`) saat order dibuat. Perubahan konfigurasi setelahnya tidak boleh memengaruhi order berjalan.
4. **Ledger append-only.** Saldo hanya berubah lewat entri ledger. Dilarang `UPDATE`/`DELETE` pada `ledger_entries`.
5. **Idempotent di semua titik:** pembuatan order, webhook, kredit saldo, reservasi/pelepasan kuota promo.
6. **Tidak ada jalur cash-out.** Dilarang membuat endpoint, tabel, atau `ref_type` bertipe `WITHDRAW`, `PAYOUT`, atau refund ke uang.
7. **Kredit hanya setelah verifikasi:** signature webhook valid, status dikonfirmasi lewat Midtrans Status API, dan `gross_amount` cocok dengan `topups.amount`.
8. **Perubahan rate/promo memakai maker-checker.** `approved_by <> created_by` ditegakkan di level DB.

## 3. Metode Konversi

### 3.1 Rate (pecahan integer)

```
base_tokens = floor( amount_idr * token_units / idr_units )
```

| Skema | token_units | idr_units | Rp10.000 menjadi |
|---|---|---|---|
| 1 token = Rp1.000 | 1 | 1000 | 10 |
| 1 token = Rp100 | 1 | 100 | 100 |
| Rp1.000 = 15 token | 15 | 1000 | 150 |

- Pembulatan selalu **floor**.
- Sisa rupiah yang tidak terkonversi: `remainder_idr = amount_idr - ceil_div(base_tokens * idr_units, token_units)`. Simpan di `topups.rounding_remainder_idr`.
- Validasi nominal: `min_topup_idr <= amount <= max_topup_idr` dan `amount % step_idr == 0`. Jika tidak, tolak dengan `422`.
- Pada satu waktu hanya ada **satu rate `APPROVED`** per currency (exclusion constraint pada `tstzrange(effective_from, effective_to)`).
- Rate immutable setelah aktif. Perubahan = versi baru dengan `effective_from` di masa depan.

### 3.2 Bonus promo

| Tipe | Rumus | Catatan |
|---|---|---|
| `PERCENT_BONUS` | `floor(base_tokens * bonus_bps / 10000)` | `bonus_bps`: 1000 = 10% |
| `FIXED_BONUS` | `bonus_fixed_tokens` bila syarat terpenuhi | |
| `TIERED_BONUS` | pilih tier dengan `min_amount_idr <= amount < max_amount_idr` | bonus % atau fixed per tier |
| `MULTIPLIER` | pengali rate sementara | opsional, fase lanjut |

Setelah dihitung: `bonus = min(bonus, max_bonus_tokens)` jika cap ada.

### 3.3 Pemilihan promo dan stacking

1. Filter promo `ACTIVE` yang lolos: periode (`starts_at..ends_at`), `schedule` (hari/jam, zona `Asia/Jakarta`), `eligibility` (min amount, KYC, segmen, metode bayar, first top-up), kuota per user, kuota global, dan budget.
2. Default **tidak stack**: pilih bonus terbesar. Tie-break: `priority` kecil lebih dulu, lalu `created_at` tertua.
3. Jika stack diizinkan: total bonus dibatasi `global_max_bonus_ratio` terhadap `base_tokens`.
4. Total akhir: `total_tokens = base_tokens + bonus_tokens`.

## 4. Test Vector (wajib lulus)

| # | Input | Hasil yang diharapkan |
|---|---|---|
| 1 | amount 100000, rate 1/1000, tanpa promo | base 100, bonus 0, total 100, remainder 0 |
| 2 | amount 100000, rate 1/1000, bonus 1000 bps | base 100, bonus 10, total 110 |
| 3 | amount 10000, rate 15/1000 | base 150 |
| 4 | amount 1500, rate 1/1000 (step 1) | base 1, remainder 500 |
| 5 | base 105, bonus 1000 bps | bonus floor(10,5) = 10 |
| 6 | base 10000, bonus 1000 bps, cap 500 | bonus 500 |
| 7 | amount 1500, step 1000 | ditolak `422` |
| 8 | dua promo aktif, bonus 10 dan 15, tidak stackable | pilih 15 |
| 9 | kuota promo tersisa 1, dua request bersamaan | satu mendapat bonus, satu tanpa bonus |
| 10 | webhook `settlement` dikirim 2x | saldo bertambah sekali |

## 5. Skema Database Minimum

Implementasikan tabel berikut (DDL lengkap ada di dokumen *Technical Design*):

- `token_rates` — rate berversi, `status`, `effective_from/to`, maker-checker, exclusion constraint.
- `promotions`, `promotion_tiers`, `promotion_versions`, `promotion_redemptions` — kuota, budget, status lifecycle, `UNIQUE (topup_id, promotion_id)`.
- `topup_quotes` — quote sekali pakai, TTL 10 menit.
- `topups` — tambahan kolom: `rate_id`, `rate_token_units`, `rate_idr_units`, `base_tokens`, `bonus_tokens`, `total_tokens` (generated), `rounding_remainder_idr`, `promotion_id`, `pricing_snapshot`, `quote_id`.
- `wallets.token_balance` (rename dari `balance`), `CHECK (token_balance >= 0)`.
- `ledger_entries` — tambahan `unit` (`IDR`|`TOKEN`), `token_source` (`MAIN`|`BONUS`), `promotion_id`.
- `token_lots` — hanya jika bonus punya masa berlaku (opsional).

## 6. Alur yang Harus Diimplementasikan

### 6.1 Quote

```
POST /v1/topup/quote {amount}
  → auth + rate limit
  → ambil rate aktif → validasi min/max/step
  → hitung base_tokens
  → evaluasi promo → pilih terbaik
  → risk check (BLOCK → 403, step-up → OTP)
  → simpan topup_quotes (expires_at = now + 10m)
  → return {quote_id, amount, base_tokens, bonus_tokens, total_tokens, expires_at}
```

### 6.2 Buat order

```
POST /v1/topup {quote_id}  + header Idempotency-Key
  → quote ada, milik user, belum expired, belum used
  → hitung ulang di server, bandingkan dengan quote
  → TX:
      UPDATE promotions SET quota_used+1, budget_used+bonus
        WHERE status='ACTIVE' AND dalam periode
          AND (quota_total IS NULL OR quota_used+1 <= quota_total)
          AND (budget_tokens IS NULL OR budget_used+bonus <= budget_tokens)
        RETURNING id        -- 0 row → lanjut tanpa bonus, informasikan user
      INSERT promotion_redemptions (status='RESERVED')
      INSERT topups (snapshot lengkap, status='CREATED')
      UPDATE topup_quotes SET used_at = now()
  → panggil Midtrans Snap (gross_amount dari DB) → simpan snap_token → status 'PENDING'
```

### 6.3 Webhook → kredit token

```
verifikasi signature (SHA512(order_id+status_code+gross_amount+ServerKey), constant-time)
  → simpan raw payload (unique dedup)
  → enqueue worker
  → GET Midtrans /status, cocokkan order_id & gross_amount
  → settlement (atau capture + fraud_status=accept)?
  → TX:
      SELECT topup FOR UPDATE; jika CREDITED → selesai (idempotent)
      risk skor ≥ threshold → status REVIEW, berhenti
      ledger J1 (IDR):   D MIDTRANS_CLEARING  / C DEFERRED_REVENUE   = amount
      ledger J2 (TOKEN): D TOKEN_ISSUANCE     / C USER_WALLET [MAIN]  = base_tokens
      ledger J3 (TOKEN): D PROMO_EXPENSE      / C USER_WALLET [BONUS] = bonus_tokens (jika > 0)
      wallets.token_balance += total_tokens
      topups.status = CREDITED; promotion_redemptions.status = REDEEMED
```

Order `EXPIRED`/`FAILED`/`CANCELLED`: lepas reservasi sekali saja (`quota_used -= 1`, `budget_used -= bonus`, redemption `RELEASED`) dengan guard status.

### 6.4 Chargeback / reversal

Kurangi token utama dan bonus (clawback), tandai redemption `CLAWED_BACK`. Saldo boleh negatif, akun di-freeze, promo user ditangguhkan.

## 7. Anti-Fraud yang Wajib Ada

- Velocity top-up per user/device/IP; maksimal order pending bersamaan.
- Bonus farming: batasi redemption per device, nomor HP, hash identitas pembayaran, dan kluster akun.
- Quote sekali pakai dan TTL pendek; idempotency key wajib.
- Kuota/budget dipotong dengan satu `UPDATE` atomik dan dijaga `CHECK` constraint.
- Guardrail perubahan rate (batas persentase perubahan), notifikasi ke tim risk saat rate/promo berubah.
- Semua aksi admin masuk `audit_logs` dengan before/after.
- Kill switch: `PAUSE` promo; order yang sudah mereservasi kuota tetap dihormati.

## 8. Invariant yang Harus Dijaga (job berkala)

1. `wallets.token_balance = SUM(ledger TOKEN credit) - SUM(ledger TOKEN debit)` per wallet.
2. Untuk tiap top-up: `base_tokens = floor(amount * rate_token_units / rate_idr_units)` dari snapshot, dan ledger TOKEN sama dengan `total_tokens`.
3. `promotions.quota_used` dan `budget_used` sama dengan agregasi `promotion_redemptions` berstatus `RESERVED`/`REDEEMED`.
4. Rekonsiliasi harian `topups CREDITED` vs settlement Midtrans.

## 9. Format Hasil Kerja Agent

Untuk setiap tugas, kembalikan:

1. **Ringkasan** perubahan (maksimal 5 baris).
2. **Kode/migrasi** lengkap dan dapat dijalankan.
3. **Hasil test vector** pada bagian 4 (lulus/gagal per nomor).
4. **ASSUMPTIONS** dan **RISKS** yang masih terbuka.

## 10. Urutan Pengerjaan yang Disarankan

| Fase | Pekerjaan |
|---|---|
| 1 | Migrasi `token_rates`, `topups` (snapshot), ledger dua unit; fungsi konversi murni + unit test |
| 2 | Quote dan order, integrasi Snap, webhook, kredit atomik |
| 3 | Promo `PERCENT_BONUS` dan `FIXED_BONUS`, kuota atomik, maker-checker, scheduler |
| 4 | Tier, schedule berulang, eligibility segmen, clawback, job invariant dan rekonsiliasi |
| 5 | Token lot dan kedaluwarsa bonus (jika diputuskan), dashboard analitik promo |

## 11. Batasan

- Jangan menulis kode untuk fitur cash-out, transfer antar user, atau refund ke uang.
- Jangan menyimpan data kartu; serahkan ke Midtrans.
- Simpan `ServerKey` hanya di secret manager, jangan di repo atau log.
- Masalah regulasi (uang elektronik, kedaluwarsa token berbayar, perlindungan konsumen) harus ditandai sebagai **risiko untuk review hukum**, bukan diputuskan oleh agent.