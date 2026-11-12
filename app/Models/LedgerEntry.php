<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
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
        return ['amount' => 'integer'];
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
