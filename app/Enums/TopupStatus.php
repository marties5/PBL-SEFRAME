<?php

namespace App\Enums;

enum TopupStatus: string
{
    case Created = 'CREATED';
    case Pending = 'PENDING';
    case Credited = 'CREDITED';
    case Failed = 'FAILED';
    case Expired = 'EXPIRED';
    case Cancelled = 'CANCELLED';
    case Review = 'REVIEW';
    case ClawedBack = 'CLAWED_BACK';

    public function label(): string
    {
        return match ($this) {
            self::Created => 'Dibuat',
            self::Pending => 'Menunggu Pembayaran',
            self::Credited => 'Berhasil',
            self::Failed => 'Gagal',
            self::Expired => 'Kedaluwarsa',
            self::Cancelled => 'Dibatalkan',
            self::Review => 'Dalam Review',
            self::ClawedBack => 'Chargeback / Reversal',
        };
    }

    /**
     * Status yang masih bisa berubah oleh notifikasi pembayaran.
     *
     * @return array<int, string>
     */
    public static function openValues(): array
    {
        return [self::Created->value, self::Pending->value];
    }
}
