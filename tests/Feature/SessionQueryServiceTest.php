<?php

namespace Tests\Feature;

use App\Enums\RoleSlug;
use App\Models\Role;
use App\Models\Session;
use App\Models\User;
use App\Services\Session\IpLocationService;
use App\Services\Session\SessionQueryService;
use App\Services\Session\UserAgentParser;
use Database\Seeders\PermissionSeeder;
use Database\Seeders\RoleSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Tests\TestCase;

class SessionQueryServiceTest extends TestCase
{
    use RefreshDatabase;

    protected SessionQueryService $service;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(RoleSeeder::class);
        $this->seed(PermissionSeeder::class);

        $this->service = app(SessionQueryService::class);
    }

    public function test_user_agent_parser_formats_desktop_and_mobile_devices(): void
    {
        $parser = new UserAgentParser;

        // 1. Chrome on Windows
        $chromeUA = 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/128.0.0.0 Safari/537.36';
        $chromeResult = $parser->parse($chromeUA);
        $this->assertStringContainsString('Chrome', $chromeResult['browser_full']);
        $this->assertEquals('desktop', $chromeResult['device_type']);
        $this->assertEquals('desktop', $chromeResult['icon']);
        $this->assertStringContainsString('Windows', $chromeResult['platform_full']);

        // 2. Mobile Safari on iPhone
        $iphoneUA = 'Mozilla/5.0 (iPhone; CPU iPhone OS 17_0 like Mac OS X) AppleWebKit/605.1.15 (KHTML, like Gecko) Version/17.0 Mobile/15E148 Safari/604.1';
        $iphoneResult = $parser->parse($iphoneUA);
        $this->assertEquals('mobile', $iphoneResult['device_type']);
        $this->assertEquals('mobile', $iphoneResult['icon']);
        $this->assertStringContainsString('Safari', $iphoneResult['browser_full']);

        // 3. Fallback jika User Agent kosong
        $emptyResult = $parser->parse(null);
        $this->assertEquals('Unknown Browser', $emptyResult['browser_full']);
        $this->assertEquals('Unknown Device', $emptyResult['summary']);
    }

    public function test_ip_location_service_handles_local_and_fallbacks(): void
    {
        $ipService = new IpLocationService;

        // Local IP
        $localResult = $ipService->resolve('127.0.0.1');
        $this->assertEquals('Lokal', $localResult['short']);

        // Private network IP
        $privateResult = $ipService->resolve('192.168.1.50');
        $this->assertEquals('Lokal', $privateResult['short']);

        // Empty IP
        $emptyResult = $ipService->resolve(null);
        $this->assertEquals('-', $emptyResult['short']);
    }

    public function test_get_metrics_calculates_correct_counts_and_average_duration(): void
    {
        $user1 = User::factory()->create();
        $user2 = User::factory()->create();

        $now = now()->timestamp;
        $oneHourAgo = now()->subHour()->timestamp;
        $twoHoursAgo = now()->subHours(2)->timestamp;

        // Session 1: User 1, durasi 1 jam (3600 detik)
        Session::create([
            'id' => 'sess_active_1',
            'user_id' => $user1->id,
            'ip_address' => '127.0.0.1',
            'user_agent' => 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) Chrome/128.0.0.0',
            'payload' => base64_encode(serialize(['login_at' => $oneHourAgo])),
            'last_activity' => $now,
        ]);

        // Session 2: User 2, durasi 2 jam (7200 detik)
        Session::create([
            'id' => 'sess_active_2',
            'user_id' => $user2->id,
            'ip_address' => '103.12.45.67',
            'user_agent' => 'Mozilla/5.0 (iPhone; CPU iPhone OS 17_0 like Mac OS X) Mobile/15E148 Safari/604.1',
            'payload' => base64_encode(serialize(['login_at' => $twoHoursAgo])),
            'last_activity' => $now,
        ]);

        // Session 3: Expired session (tidak boleh masuk metrik aktif)
        Session::create([
            'id' => 'sess_expired_3',
            'user_id' => $user1->id,
            'ip_address' => '127.0.0.1',
            'user_agent' => 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) Chrome/128.0.0.0',
            'payload' => base64_encode(serialize(['login_at' => now()->subDays(2)->timestamp])),
            'last_activity' => now()->subHours(5)->timestamp,
        ]);

        $metrics = $this->service->getMetrics();

        // 2 sesi aktif
        $this->assertEquals(2, $metrics['total_sessions']);
        // 2 user unik
        $this->assertEquals(2, $metrics['unique_users']);
        // 2 perangkat unik
        $this->assertEquals(2, $metrics['unique_devices']);
        // Rata-rata durasi: (3600 + 7200) / 2 = 5400 detik = 1 jam 30 menit (1j 30m)
        $this->assertEquals(5400, $metrics['average_duration_seconds']);
        $this->assertEquals('1j 30m', $metrics['average_duration_formatted']);
    }

    public function test_get_paginated_sessions_with_search_and_filters(): void
    {
        $superadmin = User::factory()->superadmin()->create([
            'name' => 'Super Admin SEFRAME',
            'email' => 'admin@pbl-seframe.id',
        ]);

        $regularUser = User::factory()->create([
            'name' => 'Dewi Lestari',
            'email' => 'dewi@example.com',
        ]);

        $now = now()->timestamp;

        Session::create([
            'id' => 'sess_superadmin',
            'user_id' => $superadmin->id,
            'ip_address' => '103.12.45.67',
            'user_agent' => 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) Chrome/128.0.0.0 Safari/537.36',
            'payload' => base64_encode(serialize(['login_at' => $now - 5040])), // 1j 24m
            'last_activity' => $now,
        ]);

        Session::create([
            'id' => 'sess_user',
            'user_id' => $regularUser->id,
            'ip_address' => '114.5.23.189',
            'user_agent' => 'Mozilla/5.0 (iPhone; CPU iPhone OS 17_0) Mobile Safari',
            'payload' => base64_encode(serialize(['login_at' => $now - 3360])), // 56m
            'last_activity' => $now,
        ]);

        // 1. Search by name
        $results = $this->service->getPaginatedSessions(['search' => 'Super Admin']);
        $this->assertCount(1, $results->items());
        $this->assertEquals('sess_superadmin', $results->items()[0]->id);
        $this->assertEquals('Super Admin SEFRAME', $results->items()[0]->user->name);
        $this->assertEquals('1j 24m', $results->items()[0]->duration_formatted);
        $this->assertEquals('desktop', $results->items()[0]->parsed_agent['device_type']);

        // 2. Search by email
        $resultsEmail = $this->service->getPaginatedSessions(['search' => 'dewi@example.com']);
        $this->assertCount(1, $resultsEmail->items());
        $this->assertEquals('sess_user', $resultsEmail->items()[0]->id);

        // 3. Search by IP address
        $resultsIp = $this->service->getPaginatedSessions(['search' => '103.12.45.67']);
        $this->assertCount(1, $resultsIp->items());
        $this->assertEquals('sess_superadmin', $resultsIp->items()[0]->id);

        // 4. Filter by role superadmin
        $resultsRole = $this->service->getPaginatedSessions(['role' => RoleSlug::Superadmin->value]);
        $this->assertCount(1, $resultsRole->items());
        $this->assertEquals('sess_superadmin', $resultsRole->items()[0]->id);

        // 5. Filter by device mobile
        $resultsMobile = $this->service->getPaginatedSessions(['device' => 'mobile']);
        $this->assertCount(1, $resultsMobile->items());
        $this->assertEquals('sess_user', $resultsMobile->items()[0]->id);

        // 6. Filter by date range (hari ini mencakup $now)
        $today = now()->format('Y-m-d');
        $resultsDate = $this->service->getPaginatedSessions([
            'start_date' => $today,
            'end_date' => $today,
        ]);
        $this->assertCount(2, $resultsDate->items());

        // Tanggal masa lalu tidak mencakup sesi hari ini
        $pastDate = now()->subDays(10)->format('Y-m-d');
        $pastResults = $this->service->getPaginatedSessions([
            'start_date' => $pastDate,
            'end_date' => $pastDate,
        ]);
        $this->assertCount(0, $pastResults->items());
    }

    public function test_get_paginated_sessions_filters_by_guest_role_and_status(): void
    {
        $activeUser = User::factory()->create(['name' => 'Active User']);

        $now = now()->timestamp;

        Session::create([
            'id' => 'sess_active_user',
            'user_id' => $activeUser->id,
            'ip_address' => '103.12.45.67',
            'user_agent' => 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) Chrome/128.0.0.0',
            'payload' => base64_encode(serialize(['login_at' => $now - 600])),
            'last_activity' => $now,
        ]);

        Session::create([
            'id' => 'sess_expired_user',
            'user_id' => $activeUser->id,
            'ip_address' => '103.12.45.68',
            'user_agent' => 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) Chrome/128.0.0.0',
            'payload' => base64_encode(serialize(['login_at' => now()->subDay()->timestamp])),
            'last_activity' => now()->subHours(5)->timestamp,
        ]);

        Session::create([
            'id' => 'sess_guest',
            'user_id' => null,
            'ip_address' => '114.5.23.189',
            'user_agent' => 'Mozilla/5.0 (iPhone; CPU iPhone OS 17_0) Mobile Safari',
            'payload' => base64_encode(serialize(['login_at' => $now - 300])),
            'last_activity' => $now,
        ]);

        $activeSessions = $this->service->getPaginatedSessions(['status' => 'active']);
        $this->assertEqualsCanonicalizing(
            ['sess_active_user', 'sess_guest'],
            array_column($activeSessions->items(), 'id'),
        );

        $expiredSessions = $this->service->getPaginatedSessions(['status' => 'expired']);
        $this->assertCount(1, $expiredSessions->items());
        $this->assertEquals('sess_expired_user', $expiredSessions->items()[0]->id);

        $allSessions = $this->service->getPaginatedSessions(['status' => 'all']);
        $this->assertCount(3, $allSessions->items());

        $guestSessions = $this->service->getPaginatedSessions(['role' => 'guest']);
        $this->assertCount(1, $guestSessions->items());
        $this->assertEquals('sess_guest', $guestSessions->items()[0]->id);

        $guestDetail = $this->service->getSessionDetail($guestSessions->items()[0]);
        $this->assertSame('Tamu / Guest', $guestDetail['name']);
        $this->assertSame('-', $guestDetail['email']);
        $this->assertSame('guest', $guestDetail['role_slug']);
    }

    public function test_get_paginated_sessions_filters_by_device_type_and_date_range(): void
    {
        $user = User::factory()->create();

        $now = now()->timestamp;

        Session::create([
            'id' => 'sess_desktop_today',
            'user_id' => $user->id,
            'ip_address' => '103.12.45.67',
            'user_agent' => 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) Chrome/128.0.0.0 Safari/537.36',
            'payload' => base64_encode(serialize(['login_at' => $now - 600])),
            'last_activity' => $now,
        ]);

        Session::create([
            'id' => 'sess_tablet_today',
            'user_id' => $user->id,
            'ip_address' => '103.12.45.68',
            'user_agent' => 'Mozilla/5.0 (iPad; CPU OS 17_0 like Mac OS X) AppleWebKit/605.1.15 Version/17.0 Mobile/15E148 Safari/604.1',
            'payload' => base64_encode(serialize(['login_at' => $now - 600])),
            'last_activity' => $now,
        ]);

        Session::create([
            'id' => 'sess_mobile_today',
            'user_id' => $user->id,
            'ip_address' => '114.5.23.189',
            'user_agent' => 'Mozilla/5.0 (iPhone; CPU iPhone OS 17_0 like Mac OS X) Mobile/15E148 Safari/604.1',
            'payload' => base64_encode(serialize(['login_at' => $now - 600])),
            'last_activity' => $now,
        ]);

        Session::create([
            'id' => 'sess_desktop_past',
            'user_id' => $user->id,
            'ip_address' => '103.12.45.69',
            'user_agent' => 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) Chrome/128.0.0.0 Safari/537.36',
            'payload' => base64_encode(serialize(['login_at' => now()->subDays(10)->subHour()->timestamp])),
            'last_activity' => now()->subDays(10)->timestamp,
        ]);

        $tabletSessions = $this->service->getPaginatedSessions([
            'device' => 'tablet',
            'status' => 'all',
        ]);
        $this->assertCount(1, $tabletSessions->items());
        $this->assertEquals('sess_tablet_today', $tabletSessions->items()[0]->id);

        // Perangkat tablet tidak boleh ikut terhitung sebagai mobile.
        $mobileSessions = $this->service->getPaginatedSessions([
            'device' => 'mobile',
            'status' => 'all',
        ]);
        $this->assertCount(1, $mobileSessions->items());
        $this->assertEquals('sess_mobile_today', $mobileSessions->items()[0]->id);

        $desktopSessions = $this->service->getPaginatedSessions([
            'device' => 'desktop',
            'status' => 'all',
        ]);
        $this->assertEqualsCanonicalizing(
            ['sess_desktop_today', 'sess_desktop_past'],
            array_column($desktopSessions->items(), 'id'),
        );

        // Rentang tanggal hari ini mencakup tiga sesi hari ini.
        $todayRange = $this->service->getPaginatedSessions([
            'date_range' => now()->format('Y-m-d').' to '.now()->format('Y-m-d'),
            'status' => 'all',
        ]);
        $this->assertCount(3, $todayRange->items());

        // Rentang tanggal masa lalu hanya mencakup sesi desktop lama.
        $pastRange = $this->service->getPaginatedSessions([
            'date_range' => now()->subDays(10)->format('Y-m-d').' to '.now()->subDays(10)->format('Y-m-d'),
            'status' => 'all',
        ]);
        $this->assertCount(1, $pastRange->items());
        $this->assertEquals('sess_desktop_past', $pastRange->items()[0]->id);
    }

    public function test_session_detail_parses_json_payload_and_builds_activity_history(): void
    {
        $user = User::factory()->creator()->create([
            'name' => 'Rina Kartika',
            'email' => 'rina@example.com',
        ]);

        $lastActivity = now()->timestamp;
        $loginAt = $lastActivity - 1800;

        $session = Session::create([
            'id' => 'sess_detail_json',
            'user_id' => $user->id,
            'ip_address' => '114.5.23.189',
            'user_agent' => 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) Chrome/128.0.0.0 Safari/537.36',
            'payload' => base64_encode(json_encode([
                'login_at' => $loginAt,
                '_previous' => [
                    'url' => 'http://localhost/admin/sessions?search=rina',
                    'route' => 'admin.sessions.index',
                ],
            ])),
            'last_activity' => $lastActivity,
        ]);

        $detail = $this->service->getSessionDetail($session);

        $this->assertSame('sess_detail_json', $detail['id']);
        $this->assertSame('Rina Kartika', $detail['name']);
        $this->assertSame('rina@example.com', $detail['email']);
        $this->assertSame('Creator', $detail['role']);
        $this->assertSame('creator', $detail['role_slug']);
        $this->assertTrue($detail['account_active']);
        $this->assertSame('114.5.23.189', $detail['ip']);
        $this->assertSame('Chrome 128', $detail['browser']);
        $this->assertSame('Windows 11', $detail['platform']);
        $this->assertSame('desktop', $detail['device_type']);
        $this->assertSame(
            ['path' => '/admin/sessions', 'route' => 'admin.sessions.index'],
            $detail['last_page'],
        );
        $this->assertSame(
            Carbon::createFromTimestamp($loginAt)->translatedFormat('d M Y, H:i'),
            $detail['login_at'],
        );
        $this->assertSame('30m', $detail['duration']);

        $this->assertCount(3, $detail['activity']);
        $this->assertSame('login', $detail['activity'][0]['type']);
        $this->assertSame('Login ke Sistem', $detail['activity'][0]['title']);
        $this->assertSame('activity', $detail['activity'][1]['type']);
        $this->assertSame(
            'Terakhir mengunjungi /admin/sessions.',
            $detail['activity'][1]['description'],
        );
        $this->assertSame('active', $detail['activity'][2]['type']);
        $this->assertSame('Sesi Aktif', $detail['activity'][2]['title']);
    }
}
