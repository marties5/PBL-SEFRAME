<?php

namespace App\Console\Commands;

use App\Models\PhotoSession;
use Illuminate\Console\Command;

class CleanupExpiredPhotoSessions extends Command
{
    protected $signature = 'sessions:cleanup';

    protected $description = 'Hapus otomatis sesi photobooth yang ruang tunggunya habis, batas bayarnya lewat, atau sudah dihentikan host.';

    public function handle(): int
    {
        $purged = PhotoSession::purgeExpired();

        $this->info("{$purged} sesi kedaluwarsa dihapus.");

        return self::SUCCESS;
    }
}
