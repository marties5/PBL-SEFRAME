<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use LogicException;

/**
 * Ledger append-only: baris tidak boleh diubah atau dihapus.
 */
class LedgerEntry extends Model
{
    public const UPDATED_AT = null;

    protected $fillable = [
        'topup_id', 'wallet_id', 'journal', 'account', 'direction', 'unit', 'amount',
        'token_source', 'promotion_id', 'ref_type', 'ref_id',
    ];

    protected function casts(): array
    {
        return [
            'amount' => 'integer',
            'created_at' => 'datetime',
        ];
    }

    public function wallet(): BelongsTo
    {
        return $this->belongsTo(Wallet::class);
    }

    public function topup(): BelongsTo
    {
        return $this->belongsTo(Topup::class);
    }

    public function promotion(): BelongsTo
    {
        return $this->belongsTo(Promotion::class);
    }

    public function isTokenIn(): bool
    {
        return $this->unit === 'TOKEN' && $this->account === 'USER_WALLET' && $this->direction === 'CREDIT';
    }

    public function isTokenOut(): bool
    {
        return $this->unit === 'TOKEN' && $this->account === 'USER_WALLET' && $this->direction === 'DEBIT';
    }

    public function categoryLabel(): string
    {
        return match ($this->journal) {
            'J2' => 'Top-Up Token (Utama)',
            'J3' => 'Bonus Promo Top-Up',
            'TRIAL' => 'Token Percobaan Gratis',
            'DEMO' => 'Klaim Token Demo',
            'ROYALTY' => 'Royalti Frame Creator',
            'SPEND' => 'Pemakaian Sesi Photobooth',
            'PAYOUT' => 'Penukaran Token Creator',
            'R2', 'R3' => 'Clawback / Penarikan Fraud',
            default => $this->journal,
        };
    }

    protected static function booted(): void
    {
        static::updating(function (): void {
            throw new LogicException('Ledger bersifat append-only: UPDATE dilarang.');
        });

        static::deleting(function (): void {
            throw new LogicException('Ledger bersifat append-only: DELETE dilarang.');
        });
    }
}
