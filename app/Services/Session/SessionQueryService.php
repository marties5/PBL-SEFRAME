<?php

namespace App\Services\Session;

use App\Models\Session;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Carbon;

class SessionQueryService
{
    /**
     * Batas sampel sesi aktif yang payload-nya diurai untuk menghitung rata-rata durasi.
     */
    private const METRIC_SAMPLE_LIMIT = 300;

    public function __construct(
        protected UserAgentParser $agentParser,
        protected IpLocationService $locationService,
    ) {}

    /**
     * Hitung metrik statistik sesi untuk widget atas dashboard:
     * - Total Sesi Aktif
     * - Pengguna Unik
     * - Perangkat Unik
     * - Rata-rata Durasi
     *
     * @return array{
     *     total_sessions: int,
     *     unique_users: int,
     *     unique_devices: int,
     *     average_duration_seconds: int,
     *     average_duration_formatted: string
     * }
     */
    public function getMetrics(): array
    {
        $threshold = $this->getActiveThreshold();

        $activeSessionsQuery = Session::query()->where('last_activity', '>=', $threshold);

        // Tiga hitungan digabung menjadi satu query agregat
        $counts = (clone $activeSessionsQuery)->toBase()->selectRaw(
            'COUNT(*) AS total, COUNT(DISTINCT user_id) AS unique_users, COUNT(DISTINCT user_agent) AS unique_devices'
        )->first();

        $totalSessions = (int) $counts->total;
        $uniqueUsers = (int) $counts->unique_users;
        $uniqueDevices = (int) $counts->unique_devices;

        // Durasi rata-rata dihitung dari sampel sesi aktif terbaru saja (payload bisa besar; batasi memori/CPU)
        $totalDuration = 0;
        $sessionCount = 0;

        (clone $activeSessionsQuery)
            ->orderByDesc('last_activity')
            ->limit(self::METRIC_SAMPLE_LIMIT)
            ->get(['payload', 'last_activity'])
            ->each(function ($session) use (&$totalDuration, &$sessionCount) {
                $totalDuration += $this->calculateSessionDuration($session->payload, $session->last_activity);
                $sessionCount++;
            });

        $averageSeconds = $sessionCount > 0 ? (int) round($totalDuration / $sessionCount) : 0;

        return [
            'total_sessions' => $totalSessions,
            'unique_users' => $uniqueUsers,
            'unique_devices' => $uniqueDevices,
            'average_duration_seconds' => $averageSeconds,
            'average_duration_formatted' => $this->formatDuration($averageSeconds),
        ];
    }

    /**
     * Query data sesi dengan filter pencarian, role, perangkat, status, dan rentang waktu.
     *
     * @param  array{
     *     search?: ?string,
     *     role?: ?string,
     *     device?: ?string,
     *     status?: ?string,
     *     date_range?: ?string,
     *     start_date?: ?string,
     *     end_date?: ?string
     * }  $filters
     */
    public function getSessionsQuery(array $filters = []): Builder
    {
        $threshold = $this->getActiveThreshold();

        $query = Session::query()
            ->with(['user.role'])
            ->orderByDesc('last_activity');

        // Filter status: active (default), expired, all
        $status = $filters['status'] ?? 'active';
        if ($status === 'active') {
            $query->where('last_activity', '>=', $threshold);
        } elseif ($status === 'expired') {
            $query->where('last_activity', '<', $threshold);
        }

        // Filter pencarian: nama, email, ip, device/user agent
        if (! empty($filters['search'])) {
            $search = trim($filters['search']);
            $query->where(function (Builder $q) use ($search) {
                $q->where('ip_address', 'like', "%{$search}%")
                    ->orWhere('user_agent', 'like', "%{$search}%")
                    ->orWhereHas('user', function (Builder $userQuery) use ($search) {
                        $userQuery->where('name', 'like', "%{$search}%")
                            ->orWhere('email', 'like', "%{$search}%");
                    });
            });
        }

        // Filter role pengguna
        if (! empty($filters['role']) && $filters['role'] !== 'all') {
            $role = strtolower($filters['role']);
            if ($role === 'guest') {
                $query->whereNull('user_id');
            } else {
                $query->whereHas('user.role', function (Builder $roleQuery) use ($role) {
                    $roleQuery->where('slug', $role);
                });
            }
        }

        // Filter tipe perangkat (desktop, mobile, tablet)
        if (! empty($filters['device']) && $filters['device'] !== 'all') {
            $device = strtolower($filters['device']);
            if ($device === 'mobile') {
                $query->where(function (Builder $q) {
                    $q->where(function (Builder $q) {
                        $q->where('user_agent', 'like', '%Mobile%')
                            ->orWhere('user_agent', 'like', '%iPhone%');
                    })
                        ->where('user_agent', 'not like', '%iPad%')
                        ->where('user_agent', 'not like', '%Tablet%');
                });
            } elseif ($device === 'tablet') {
                $query->where(function (Builder $q) {
                    $q->where('user_agent', 'like', '%iPad%')
                        ->orWhere('user_agent', 'like', '%Tablet%');
                });
            } elseif ($device === 'desktop') {
                $query->where(function (Builder $q) {
                    $q->where('user_agent', 'not like', '%Mobile%')
                        ->where('user_agent', 'not like', '%iPhone%')
                        ->where('user_agent', 'not like', '%iPad%')
                        ->where('user_agent', 'not like', '%Tablet%')
                        ->where('user_agent', 'not like', '%Android%');
                });
            }
        }

        // Filter rentang tanggal (berdasarkan last_activity)
        if (! empty($filters['date_range'])) {
            $parts = preg_split('/\s+(to|-)\s+/i', trim($filters['date_range']));
            if (! empty($parts[0])) {
                $filters['start_date'] = $parts[0];
            }
            if (! empty($parts[1])) {
                $filters['end_date'] = $parts[1];
            }
        }

        if (! empty($filters['start_date'])) {
            try {
                $startTime = Carbon::parse($filters['start_date'])->startOfDay()->timestamp;
                $query->where('last_activity', '>=', $startTime);
            } catch (\Throwable) {
            }
        }

        if (! empty($filters['end_date'])) {
            try {
                $endTime = Carbon::parse($filters['end_date'])->endOfDay()->timestamp;
                $query->where('last_activity', '<=', $endTime);
            } catch (\Throwable) {
            }
        }

        return $query;
    }

    /**
     * Ambil data sesi terpaginasi lengkap dengan data hasil olahan (parsed UA, lokasi, durasi).
     *
     * @param  array{
     *     search?: ?string,
     *     role?: ?string,
     *     device?: ?string,
     *     status?: ?string,
     *     date_range?: ?string,
     *     start_date?: ?string,
     *     end_date?: ?string
     * }  $filters
     */
    public function getPaginatedSessions(array $filters = [], int $perPage = 10): LengthAwarePaginator
    {
        $paginator = $this->getSessionsQuery($filters)->paginate($perPage)->withQueryString();

        $paginator->getCollection()->transform(function (Session $session) {
            return $this->enrichSessionData($session);
        });

        return $paginator;
    }

    /**
     * Memperkaya model Session dengan properti tambahan untuk tampilan dashboard.
     */
    public function enrichSessionData(Session $session): Session
    {
        // 1. Parsing User Agent
        $parsedAgent = $this->agentParser->parse($session->user_agent);
        $session->parsed_agent = $parsedAgent;

        // 2. Resolving Lokasi Geolocation IP
        $location = $this->locationService->resolve($session->ip_address);
        $session->location_short = $location['short'];
        $session->location_full = $location['full'];

        // 3. Menghitung Durasi Sesi & Login Pada
        $durationSeconds = $this->calculateSessionDuration($session->payload, $session->last_activity);
        $session->duration_seconds = $durationSeconds;
        $session->duration_formatted = $this->formatDuration($durationSeconds);

        // 4. Status Aktif
        $threshold = $this->getActiveThreshold();
        $session->is_active_session = ($session->last_activity >= $threshold);

        // 5. Terakhir Aktif
        $session->last_active_human = $session->last_activity
            ? Carbon::createFromTimestamp($session->last_activity)->diffForHumans()
            : '-';

        // 6. Tanggal Login
        $loginTimestamp = $this->extractLoginTimestamp($session->payload);
        $session->login_at = $loginTimestamp ? Carbon::createFromTimestamp($loginTimestamp) : null;
        $session->login_at_formatted = $session->login_at
            ? $session->login_at->translatedFormat('d M Y, H:i')
            : ($session->last_activity ? Carbon::createFromTimestamp($session->last_activity)->translatedFormat('d M Y, H:i') : '-');

        // 7. Penanda apakah ini sesi yang sedang digunakan oleh user saat ini
        $currentSessionId = request()->hasSession() ? request()->session()->getId() : null;
        $session->is_current = ($currentSessionId !== null && $session->id === $currentSessionId);

        return $session;
    }

    /**
     * Ambil detail lengkap satu sesi untuk panel detail admin.
     *
     * @return array<string, mixed>
     */
    public function getSessionDetail(Session $session): array
    {
        $session->loadMissing('user.role');
        $session = $this->enrichSessionData($session);
        $lastPage = $this->extractLastPage($session->payload);

        return [
            'id' => $session->id,
            'name' => $session->user?->name ?? 'Tamu / Guest',
            'email' => $session->user?->email ?? '-',
            'role' => $session->user?->role?->name ?? 'Guest',
            'role_slug' => $session->user?->role?->slug ?? 'guest',
            'account_active' => (bool) ($session->user?->is_active ?? false),
            'ip' => $session->ip_address ?? '-',
            'location' => $session->location_full,
            'location_short' => $session->location_short,
            'login_at' => $session->login_at_formatted,
            'last_active' => $session->last_active_human,
            'duration' => $session->duration_formatted,
            'duration_seconds' => $session->duration_seconds,
            'is_active' => $session->is_active_session,
            'is_current' => $session->is_current,
            'browser' => $session->parsed_agent['browser_full'],
            'platform' => $session->parsed_agent['platform_full'],
            'device_type' => $session->parsed_agent['device_type'],
            'device_summary' => $session->parsed_agent['summary'],
            'user_agent' => $session->user_agent ?? '-',
            'last_page' => $lastPage,
            'activity' => $this->buildActivityHistory($session, $lastPage),
        ];
    }

    /**
     * Susun riwayat aktivitas yang tersedia dari payload dan timestamp sesi.
     *
     * @param  array{path: string, route: ?string}|null  $lastPage
     * @return array<int, array{
     *     type: string,
     *     title: string,
     *     description: string,
     *     timestamp: ?string,
     *     at: ?string,
     *     at_human: ?string
     * }>
     */
    protected function buildActivityHistory(Session $session, ?array $lastPage): array
    {
        $events = [];
        $lastActiveAt = $session->last_activity
            ? Carbon::createFromTimestamp($session->last_activity)
            : null;

        if ($session->login_at) {
            $events[] = $this->makeActivityEvent(
                type: 'login',
                title: 'Login ke Sistem',
                description: 'Sesi dibuat setelah pengguna berhasil masuk.',
                timestamp: $session->login_at,
            );
        }

        if ($lastActiveAt) {
            if ($session->login_at) {
                $description = $lastPage
                    ? "Terakhir mengunjungi {$lastPage['path']}."
                    : 'Permintaan terakhir yang tercatat pada sesi ini.';
            } else {
                $description = $session->user_id
                    ? 'Aktivitas terakhir yang tersedia; waktu login tidak tercatat pada payload sesi.'
                    : 'Sesi tamu dibuat pada aktivitas terakhir yang tersedia.';

                if ($lastPage) {
                    $description .= " Halaman terakhir: {$lastPage['path']}.";
                }
            }

            $events[] = $this->makeActivityEvent(
                type: $session->login_at ? 'activity' : ($session->user_id ? 'login' : 'guest'),
                title: 'Aktivitas Terakhir',
                description: $description,
                timestamp: $lastActiveAt,
            );
        }

        $events[] = [
            'type' => $session->is_active_session ? 'active' : 'expired',
            'title' => $session->is_active_session ? 'Sesi Aktif' : 'Sesi Kadaluarsa',
            'description' => $session->is_active_session
                ? 'Perangkat masih terhubung dan sesi dapat digunakan.'
                : 'Sesi telah melewati batas waktu aktif dan tidak lagi terhubung.',
            'timestamp' => null,
            'at' => null,
            'at_human' => null,
        ];

        return $events;
    }

    /**
     * @return array{
     *     type: string,
     *     title: string,
     *     description: string,
     *     timestamp: ?string,
     *     at: ?string,
     *     at_human: ?string
     * }
     */
    protected function makeActivityEvent(string $type, string $title, string $description, Carbon $timestamp): array
    {
        return [
            'type' => $type,
            'title' => $title,
            'description' => $description,
            'timestamp' => $timestamp->toIso8601String(),
            'at' => $timestamp->translatedFormat('d M Y, H:i'),
            'at_human' => $timestamp->diffForHumans(),
        ];
    }

    /**
     * Ambil halaman terakhir yang tercatat pada payload sesi (jika tersedia).
     *
     * @return array{path: string, route: ?string}|null
     */
    protected function extractLastPage(?string $payload): ?array
    {
        $data = $this->parseSessionPayload($payload);
        $previous = $data['_previous'] ?? null;

        if (! is_array($previous) || empty($previous['url']) || ! is_string($previous['url'])) {
            return null;
        }

        $path = parse_url($previous['url'], PHP_URL_PATH);

        if (! is_string($path) || $path === '') {
            return null;
        }

        return [
            'path' => $path,
            'route' => is_string($previous['route'] ?? null) ? $previous['route'] : null,
        ];
    }

    /**
     * Decode payload sesi Laravel yang dapat berupa JSON maupun PHP serialization.
     *
     * @return array<string, mixed>
     */
    protected function parseSessionPayload(?string $payload): array
    {
        if (empty($payload)) {
            return [];
        }

        $decoded = base64_decode($payload, true);

        if ($decoded === false) {
            return [];
        }

        $data = json_decode($decoded, true);

        if (is_array($data)) {
            return $data;
        }

        $data = @unserialize($decoded, ['allowed_classes' => false]);

        return is_array($data) ? $data : [];
    }

    /**
     * Hapus sebuah sesi berdasarkan ID.
     */
    public function deleteSession(string $sessionId): bool
    {
        return (bool) Session::where('id', $sessionId)->delete();
    }

    /**
     * Hapus beberapa sesi sekaligus berdasarkan kumpulan ID.
     *
     * @param  array<int, string>  $sessionIds
     */
    public function deleteMultipleSessions(array $sessionIds): int
    {
        return Session::whereIn('id', $sessionIds)->delete();
    }

    /**
     * Threshold Unix timestamp untuk sesi aktif.
     */
    public function getActiveThreshold(): int
    {
        $lifetime = config('session.lifetime', 120);

        return now()->subMinutes($lifetime)->getTimestamp();
    }

    /**
     * Hitung durasi sesi dalam detik dari payload atau last_activity.
     */
    protected function calculateSessionDuration(?string $payload, ?int $lastActivity): int
    {
        if (! $lastActivity) {
            return 0;
        }

        $loginTimestamp = $this->extractLoginTimestamp($payload);

        if ($loginTimestamp && $loginTimestamp <= $lastActivity) {
            return max(0, $lastActivity - $loginTimestamp);
        }

        // Estimasi fallback: selisih antara waktu sekarang dan last_activity jika login_at tidak ada
        return max(60, now()->getTimestamp() - $lastActivity);
    }

    /**
     * Ekstrak timestamp login dari payload sesi jika ada.
     */
    protected function extractLoginTimestamp(?string $payload): ?int
    {
        $data = $this->parseSessionPayload($payload);

        if (! isset($data['login_at']) || ! is_numeric($data['login_at'])) {
            return null;
        }

        return (int) $data['login_at'];
    }

    /**
     * Format durasi dalam detik ke format ringkas (misal: "2j 18m" atau "42m").
     */
    protected function formatDuration(int $seconds): string
    {
        $hours = intdiv($seconds, 3600);
        $minutes = intdiv($seconds % 3600, 60);

        if ($hours > 0) {
            return "{$hours}j {$minutes}m";
        }

        return max(1, $minutes).'m';
    }
}
