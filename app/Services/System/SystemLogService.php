<?php

namespace App\Services\System;

use App\Models\AuditLog;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\File;

class SystemLogService
{
    /**
     * Maksimal byte terakhir berkas log yang dibaca agar tetap ringan di memori (2 MB).
     */
    private const MAX_READ_BYTES = 2_097_152;

    /**
     * Daftar level standar RFC 5424 / Monolog.
     *
     * @var array<int, string>
     */
    public const LEVELS = [
        'EMERGENCY',
        'ALERT',
        'CRITICAL',
        'ERROR',
        'WARNING',
        'NOTICE',
        'INFO',
        'DEBUG',
    ];

    /**
     * Ambil daftar berkas .log yang valid di dalam storage/logs (diurutkan terbaru lebih dulu).
     *
     * @return array<int, array{name: string, size_bytes: int, size_human: string, modified_at: int}>
     */
    public function availableLogFiles(): array
    {
        $logDir = storage_path('logs');
        if (! is_dir($logDir)) {
            return [];
        }

        $files = [];
        foreach (File::files($logDir) as $file) {
            if (strtolower($file->getExtension()) !== 'log') {
                continue;
            }

            $size = (int) $file->getSize();
            $files[] = [
                'name' => $file->getFilename(),
                'size_bytes' => $size,
                'size_human' => $this->formatBytes($size),
                'modified_at' => (int) $file->getMTime(),
            ];
        }

        usort($files, static fn (array $a, array $b) => $b['modified_at'] <=> $a['modified_at']);

        return $files;
    }

    /**
     * Resolusi aman nama berkas log (mencegah path traversal di luar storage/logs).
     */
    public function resolveSafeLogPath(?string $requestedFile = null): ?string
    {
        $available = $this->availableLogFiles();
        if ($available === []) {
            return null;
        }

        $allowedNames = array_column($available, 'name');

        if ($requestedFile === null || trim($requestedFile) === '') {
            $chosen = in_array('laravel.log', $allowedNames, true) ? 'laravel.log' : $available[0]['name'];

            return storage_path('logs'.DIRECTORY_SEPARATOR.$chosen);
        }

        $safeName = basename(trim($requestedFile));
        if ($safeName !== trim($requestedFile) || ! in_array($safeName, $allowedNames, true)) {
            return null;
        }

        return storage_path('logs'.DIRECTORY_SEPARATOR.$safeName);
    }

    /**
     * Baca dan urai entri log Laravel terbaru dari berkas .log beserta statistik per level.
     *
     * @return array{
     *     entries: array<int, array{timestamp: string, env: string, level: string, message: string, details: string}>,
     *     level_counts: array<string, int>,
     *     truncated: bool
     * }
     */
    public function readEntries(?string $filePath, ?string $levelFilter = null, ?string $search = null, int $limit = 150): array
    {
        $counts = array_fill_keys(self::LEVELS, 0);

        if (! $filePath || ! is_file($filePath) || ! is_readable($filePath)) {
            return [
                'entries' => [],
                'level_counts' => $counts,
                'truncated' => false,
            ];
        }

        $fileSize = (int) filesize($filePath);
        $truncated = $fileSize > self::MAX_READ_BYTES;

        $handle = fopen($filePath, 'rb');
        if ($handle === false) {
            return [
                'entries' => [],
                'level_counts' => $counts,
                'truncated' => false,
            ];
        }

        if ($truncated) {
            fseek($handle, -self::MAX_READ_BYTES, SEEK_END);
            fgets($handle); // Lewati baris terpotong pertama
        }

        $content = stream_get_contents($handle) ?: '';
        fclose($handle);

        $pattern = '/^\[(\d{4}-\d{2}-\d{2}[T\s]\d{2}:\d{2}:\d{2}(?:\.\d+)?(?:[+-]\d{2}:?\d{2}|Z)?)\]\s+([A-Za-z0-9_.-]+)\.([A-Z]+):\s*(.*)$/m';

        preg_match_all($pattern, $content, $matches, PREG_OFFSET_CAPTURE);

        if (empty($matches[0])) {
            return [
                'entries' => [],
                'level_counts' => $counts,
                'truncated' => $truncated,
            ];
        }

        $parsed = [];
        $totalMatches = count($matches[0]);

        for ($i = 0; $i < $totalMatches; $i++) {
            $headerStart = $matches[0][$i][1];
            $headerLen = strlen($matches[0][$i][0]);
            $bodyStart = $headerStart + $headerLen;
            $nextStart = ($i + 1 < $totalMatches) ? $matches[0][$i + 1][1] : strlen($content);

            $timestamp = $matches[1][$i][0];
            $env = $matches[2][$i][0];
            $level = strtoupper($matches[3][$i][0]);
            $headline = trim($matches[4][$i][0]);
            $extraLines = trim(substr($content, $bodyStart, $nextStart - $bodyStart));

            if (isset($counts[$level])) {
                $counts[$level]++;
            }

            $parsed[] = [
                'timestamp' => $timestamp,
                'env' => $env,
                'level' => $level,
                'message' => mb_substr($headline, 0, 500),
                'details' => $extraLines !== '' ? $extraLines : (mb_strlen($headline) > 500 ? $headline : ''),
            ];
        }

        // Terbaru di atas
        $parsed = array_reverse($parsed);

        $normalizedLevel = strtoupper(trim((string) $levelFilter));
        $normalizedSearch = mb_strtolower(trim((string) $search));

        $filtered = array_filter($parsed, static function (array $entry) use ($normalizedLevel, $normalizedSearch): bool {
            if ($normalizedLevel !== '' && $normalizedLevel !== 'ALL' && $entry['level'] !== $normalizedLevel) {
                return false;
            }

            if ($normalizedSearch !== '') {
                $haystack = mb_strtolower($entry['timestamp'].' '.$entry['level'].' '.$entry['message'].' '.$entry['details']);

                return str_contains($haystack, $normalizedSearch);
            }

            return true;
        });

        return [
            'entries' => array_slice(array_values($filtered), 0, $limit),
            'level_counts' => $counts,
            'truncated' => $truncated,
        ];
    }

    /**
     * Kosongkan isi berkas log tanpa menghapus file-nya.
     */
    public function clearLogFile(string $filePath): void
    {
        file_put_contents($filePath, '');
    }

    /**
     * Daftar Audit Log aplikasi (audit_logs) dengan filter modul, role, tanggal, dan kata kunci.
     *
     * @param  array{module?: ?string, role?: ?string, search?: ?string, date_from?: ?string, date_to?: ?string}  $filters
     */
    public function paginatedAuditLogs(array $filters, int $perPage = 25): LengthAwarePaginator
    {
        $module = trim((string) ($filters['module'] ?? ''));
        $role = strtolower(trim((string) ($filters['role'] ?? '')));
        $search = trim((string) ($filters['search'] ?? ''));

        return AuditLog::query()
            ->with('user.role')
            ->when($module !== '', fn (Builder $q) => $q->where('action', 'like', "{$module}%"))
            ->when(in_array($role, ['user', 'creator', 'superadmin'], true), function (Builder $q) use ($role) {
                $q->whereHas('user.role', fn (Builder $rq) => $rq->where('slug', $role));
            })
            ->when($search !== '', function (Builder $q) use ($search) {
                $q->where(function (Builder $sub) use ($search) {
                    $sub->where('action', 'like', "%{$search}%")
                        ->orWhere('ip_address', 'like', "%{$search}%")
                        ->orWhere('auditable_type', 'like', "%{$search}%")
                        ->orWhereHas('user', fn (Builder $uq) => $uq->where('name', 'like', "%{$search}%")->orWhere('email', 'like', "%{$search}%"));
                });
            })
            ->when(! empty($filters['date_from']), fn (Builder $q) => $q->whereDate('created_at', '>=', $filters['date_from']))
            ->when(! empty($filters['date_to']), fn (Builder $q) => $q->whereDate('created_at', '<=', $filters['date_to']))
            ->orderByDesc('created_at')
            ->orderByDesc('id')
            ->paginate($perPage, ['*'], 'audit_page')
            ->withQueryString();
    }

    private function formatBytes(int $bytes): string
    {
        if ($bytes < 1024) {
            return $bytes.' B';
        }
        if ($bytes < 1_048_576) {
            return round($bytes / 1024, 1).' KB';
        }

        return round($bytes / 1_048_576, 2).' MB';
    }
}
