<?php

namespace App\Enums;

enum PayoutStatus: string
{
    case Pending = 'PENDING';
    case Approved = 'APPROVED';
    case Transferred = 'TRANSFERRED';
    case Rejected = 'REJECTED';

    public function label(): string
    {
        return match ($this) {
            self::Pending => 'Menunggu Approval',
            self::Approved => 'Disetujui • Proses Transfer',
            self::Transferred => 'Sudah Ditransfer',
            self::Rejected => 'Ditolak',
        };
    }

    public function badgeVariant(): string
    {
        return match ($this) {
            self::Pending => 'warning',
            self::Approved => 'mono',
            self::Transferred => 'mint',
            self::Rejected => 'danger',
        };
    }
}
