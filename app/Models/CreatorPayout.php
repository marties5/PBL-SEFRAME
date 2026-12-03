<?php

namespace App\Models;

use App\Enums\PayoutStatus;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class CreatorPayout extends Model
{
    use HasFactory;

    protected $fillable = [
        'payout_code',
        'user_id',
        'wallet_id',
        'tokens_requested',
        'rate_id',
        'rate_token_units',
        'rate_idr_units',
        'amount_idr',
        'bank_name',
        'account_number',
        'account_number_normalized',
        'account_holder_name',
        'creator_note',
        'status',
        'risk_flags',
        'risk_score',
        'approved_by',
        'approved_at',
        'transferred_by',
        'transferred_at',
        'transfer_proof_path',
        'transfer_reference',
        'admin_note',
        'rejected_by',
        'rejected_at',
        'rejection_reason',
        'ip_address',
        'user_agent',
    ];

    protected function casts(): array
    {
        return [
            'status' => PayoutStatus::class,
            'tokens_requested' => 'integer',
            'rate_token_units' => 'integer',
            'rate_idr_units' => 'integer',
            'amount_idr' => 'integer',
            'risk_flags' => 'array',
            'risk_score' => 'integer',
            'approved_at' => 'datetime',
            'transferred_at' => 'datetime',
            'rejected_at' => 'datetime',
        ];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function wallet(): BelongsTo
    {
        return $this->belongsTo(Wallet::class);
    }

    public function rate(): BelongsTo
    {
        return $this->belongsTo(TokenRate::class, 'rate_id');
    }

    public function approver(): BelongsTo
    {
        return $this->belongsTo(User::class, 'approved_by');
    }

    public function transferrer(): BelongsTo
    {
        return $this->belongsTo(User::class, 'transferred_by');
    }

    public function rejector(): BelongsTo
    {
        return $this->belongsTo(User::class, 'rejected_by');
    }

    public function hasProof(): bool
    {
        return filled($this->transfer_proof_path);
    }

    public function hasRiskFlags(): bool
    {
        return ! empty($this->risk_flags);
    }

    public static function normalizeAccountNumber(string $raw): string
    {
        return preg_replace('/[^A-Z0-9]/', '', strtoupper(trim($raw))) ?? '';
    }
}
