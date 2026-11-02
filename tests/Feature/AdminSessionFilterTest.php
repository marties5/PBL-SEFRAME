<?php

namespace Tests\Feature;

use App\Models\Session;
use App\Models\User;
use Database\Seeders\PermissionSeeder;
use Database\Seeders\RoleSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AdminSessionFilterTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed(RoleSeeder::class);
        $this->seed(PermissionSeeder::class);
    }

    public function test_admin_can_filter_sessions_by_search_role_device_status_and_date_range(): void
    {
        $superadmin = User::factory()->superadmin()->create([
            'name' => 'Budi Hartono',
            'email' => 'budi@example.com',
        ]);

        $creator = User::factory()->creator()->create([
            'name' => 'Rina Kartika',
            'email' => 'rina@example.com',
        ]);

        $now = now()->timestamp;

        Session::create([
            'id' => 'sess_filter_superadmin',
            'user_id' => $superadmin->id,
            'ip_address' => '103.12.45.67',
            'user_agent' => 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) Chrome/128.0.0.0 Safari/537.36',
            'payload' => base64_encode(serialize(['login_at' => $now - 600])),
            'last_activity' => $now,
        ]);

        Session::create([
            'id' => 'sess_filter_creator',
            'user_id' => $creator->id,
            'ip_address' => '114.5.23.189',
            'user_agent' => 'Mozilla/5.0 (iPhone; CPU iPhone OS 17_0 like Mac OS X) Mobile/15E148 Safari/604.1',
            'payload' => base64_encode(serialize(['login_at' => $now - 600])),
            'last_activity' => $now,
        ]);

        $response = $this->actingAs($superadmin)->get(route('admin.sessions.index', [
            'search' => 'rina',
            'role' => 'creator',
            'device' => 'mobile',
            'status' => 'active',
            'start_date' => now()->format('Y-m-d'),
            'end_date' => now()->format('Y-m-d'),
        ]));

        $response->assertOk();
        $response->assertSee('Rina Kartika');
        $response->assertSee('rina@example.com');
        $response->assertDontSee('budi@example.com');
    }

    public function test_admin_can_search_sessions_by_ip_address(): void
    {
        $superadmin = User::factory()->superadmin()->create([
            'name' => 'Budi Hartono',
            'email' => 'budi@example.com',
        ]);

        $creator = User::factory()->creator()->create([
            'name' => 'Rina Kartika',
            'email' => 'rina@example.com',
        ]);

        $now = now()->timestamp;

        Session::create([
            'id' => 'sess_filter_superadmin',
            'user_id' => $superadmin->id,
            'ip_address' => '103.12.45.67',
            'user_agent' => 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) Chrome/128.0.0.0 Safari/537.36',
            'payload' => base64_encode(serialize(['login_at' => $now - 600])),
            'last_activity' => $now,
        ]);

        Session::create([
            'id' => 'sess_filter_creator',
            'user_id' => $creator->id,
            'ip_address' => '114.5.23.189',
            'user_agent' => 'Mozilla/5.0 (iPhone; CPU iPhone OS 17_0 like Mac OS X) Mobile/15E148 Safari/604.1',
            'payload' => base64_encode(serialize(['login_at' => $now - 600])),
            'last_activity' => $now,
        ]);

        $response = $this->actingAs($superadmin)->get(route('admin.sessions.index', [
            'search' => '114.5.23.189',
        ]));

        $response->assertOk();
        $response->assertSee('Rina Kartika');
        $response->assertDontSee('budi@example.com');
    }
}
