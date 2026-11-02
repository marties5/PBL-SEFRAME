<?php

namespace App\Models;

use App\Enums\TopupStatus;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Topup extends Model
{
    protected $fillable = [
        'order_id', 'user_id', 'quote_id', 'idempotency_key', 'amount', 'rate_id', 'rate_token_units',
        'rate_idr_units', 'base_tokens', 'bonus_tokens', 'total_tokens', 'rounding_remainder_idr',
        'promotion_id', 'pricing_snapshot', 'status', 'snap_token', 'payment_type',
        'midtrans_transaction_id', 'ip_address', 'user_agent', 'credited_at',
        'rejection_reason', 'reviewed_by', 'reviewed_at',
    ];

    protected function casts(): array
    {
        return [
            'amount' => 'integer',
            'rate_token_units' => 'integer',
            'rate_idr_units' => 'integer',
            'base_tokens' => 'integer',
            'bonus_tokens' => 'integer',
            'total_tokens' => 'integer',
            'rounding_remainder_idr' => 'integer',
            'pricing_snapshot' => 'array',
            'status' => TopupStatus::class,
            'credited_at' => 'datetime',
            'reviewed_at' => 'datetime',
        ];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function reviewer(): BelongsTo
    {
        return $this->belongsTo(User::class, 'reviewed_by');
    }

    public function promotion(): BelongsTo
    {
        return $this->belongsTo(Promotion::class);
    }

    public function ledgerEntries(): HasMany
    {
        return $this->hasMany(LedgerEntry::class);
    }

    public function getRouteKeyName(): string
    {
        return 'order_id';
    }

    public function isRejectedByAdmin(): bool
    {
        return $this->status === TopupStatus::Cancelled && filled($this->rejection_reason);
    }

    public function displayStatusLabel(): string
    {
        if ($this->isRejectedByAdmin()) {
            return 'Ditolak Admin';
        }

        return $this->status->label();
    }

    /**
     * Panduan cara pengembalian dana untuk klien ketika top-up bernilai besar ditolak admin.
     */
    public function refundInstruction(): string
    {
        $amountFormatted = 'Rp'.number_format($this->amount, 0, ',', '.');
        $type = strtolower((string) $this->payment_type);

        if (in_array($type, ['credit_card', 'gopay', 'shopeepay', 'qris'], true)) {
            return "Dana {$amountFormatted} untuk Order {$this->order_id} akan dikembalikan otomatis ke metode pembayaran asal Anda ({$this->payment_type}) melalui sistem refund Midtrans dalam estimasi 1–7 hari kerja. Simpan Order ID {$this->order_id} sebagai bukti referensi.";
        }

        return "Untuk pengembalian dana {$amountFormatted} (metode ".($this->payment_type ?: 'Transfer Bank / Virtual Account')."), silakan hubungi Admin/Finance SEFRAME dengan menyertakan Order ID {$this->order_id}, bukti pembayaran, dan nomor rekening bank atas nama akun Anda. Dana akan ditransfer kembali dalam 1–3 hari kerja setelah verifikasi.";
    }
}
