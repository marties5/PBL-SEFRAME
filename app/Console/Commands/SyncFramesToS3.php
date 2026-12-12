<?php

namespace App\Console\Commands;

use App\Models\Frame;
use Illuminate\Console\Attributes\Description;
use Illuminate\Console\Attributes\Signature;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

#[Signature('frames:sync-s3 {--delete-local : Hapus file frame lokal setelah sukses diunggah ke S3}')]
#[Description('Sinkronkan seluruh file gambar frame dari storage lokal ke disk S3 (s3_frames)')]
class SyncFramesToS3 extends Command
{
    /**
     * Jalankan migrasi file frame lokal ke S3 bucket.
     */
    public function handle(): int
    {
        $targetDisk = (string) config('filesystems.frames_disk', 'public');
        if ($targetDisk === 'public') {
            $targetDisk = 's3_frames';
        }

        $diskConfig = config("filesystems.disks.{$targetDisk}");
        if (empty($diskConfig['key']) || empty($diskConfig['secret']) || empty($diskConfig['bucket'])) {
            $this->error("Konfigurasi kredensial S3 ({$targetDisk}) belum lengkap. Pastikan AWS_ACCESS_KEY_ID, AWS_SECRET_ACCESS_KEY, dan AWS_FRAME_BUCKET sudah diisi di .env.");

            return self::FAILURE;
        }

        $localDisk = Storage::disk('public');
        $s3Disk = Storage::disk($targetDisk);
        $deleteLocal = (bool) $this->option('delete-local');

        $paths = collect($localDisk->allFiles('frames'));
        $dbPaths = Frame::query()
            ->pluck('overlay_path')
            ->filter(fn (?string $path): bool => is_string($path) && $path !== '' && ! Str::startsWith($path, ['http://', 'https://']))
            ->map(fn (string $path): string => ltrim($path, '/'));

        $allPaths = $paths->merge($dbPaths)->unique()->values();

        if ($allPaths->isEmpty()) {
            $this->info('Tidak ada file frame lokal yang perlu disinkronkan.');

            return self::SUCCESS;
        }

        $uploaded = 0;
        $skipped = 0;
        $failed = 0;

        foreach ($allPaths as $path) {
            if (! $localDisk->exists($path)) {
                if ($s3Disk->exists($path)) {
                    $skipped++;
                } else {
                    $this->warn("File tidak ditemukan di lokal maupun S3: {$path}");
                    $failed++;
                }

                continue;
            }

            try {
                $contents = $localDisk->get($path);
                $ok = $s3Disk->put($path, $contents, [
                    'visibility' => 'public',
                    'ContentType' => Str::endsWith(Str::lower($path), '.png') ? 'image/png' : 'image/jpeg',
                ]);

                if (! $ok) {
                    $this->error("Gagal mengunggah ke S3: {$path}");
                    $failed++;

                    continue;
                }

                if ($deleteLocal) {
                    $localDisk->delete($path);
                }

                $uploaded++;
                $this->line("✓ {$path} -> {$targetDisk}");
            } catch (\Throwable $e) {
                $this->error("Error mengunggah {$path}: {$e->getMessage()}");
                $failed++;
            }
        }

        $this->newLine();
        $this->info("Selesai: {$uploaded} diunggah, {$skipped} sudah ada di S3, {$failed} gagal.");

        return $failed > 0 ? self::FAILURE : self::SUCCESS;
    }
}
