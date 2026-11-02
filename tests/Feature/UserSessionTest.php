<?php

namespace Tests\Feature;

use App\Models\Session;
use App\Models\User;
use Database\Seeders\PermissionSeeder;
use Database\Seeders\RoleSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Schema;
use Tests\TestCase;

class UserSessionTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(RoleSeeder::class);
        $this->seed(PermissionSeeder::class);
    }

    public function test_sessions_table_has_all_required_columns(): void
    {
        $this->assertTrue(Schema::hasTable('sessions'));
        $this->assertTrue(Schema::hasColumns('sessions', [
            'id',
            'user_id',
            'ip_address',
            'user_agent',
            'payload',
            'last_activity',
        ]));
    }

    public function test_user_can_retrieve_profile_with_role_and_sessions(): void
    {
        $user = User::factory()->create([
            'name' => 'Ubay Testing',
            'email' => 'ubay@example.com',
        ]);

        $activeSession = Session::create([
            'id' => 'active_session_123',
            'user_id' => $user->id,
            'ip_address' => '127.0.0.1',
            'user_agent' => 'Mozilla/5.0 (Windows NT 10.0; Win64; x64)',
            'payload' => base64_encode('test-payload'),
            'last_activity' => now()->timestamp,
        ]);

        $expiredSession = Session::create([
            'id' => 'expired_session_456',
            'user_id' => $user->id,
            'ip_address' => '192.168.1.100',
            'user_agent' => 'Mobile Safari',
            'payload' => base64_encode('old-payload'),
            'last_activity' => now()->subHours(5)->timestamp,
        ]);

        // Eager load role and sessions
        $loadedUser = User::with(['role', 'sessions', 'activeSessions'])->find($user->id);

        $this->assertNotNull($loadedUser);
        $this->assertEquals('Ubay Testing', $loadedUser->name);
        $this->assertEquals('ubay@example.com', $loadedUser->email);
        $this->assertNotNull($loadedUser->role);
        $this->assertEquals('user', $loadedUser->role->slug);

        // Verifikasi semua sesi
        $this->assertCount(2, $loadedUser->sessions);

        // Verifikasi sesi aktif
        $this->assertCount(1, $loadedUser->activeSessions);
        $this->assertEquals('active_session_123', $loadedUser->activeSessions->first()->id);
        $this->assertEquals('127.0.0.1', $loadedUser->activeSessions->first()->ip_address);
        $this->assertTrue($loadedUser->activeSessions->first()->isActive());
        $this->assertInstanceOf(Carbon::class, $loadedUser->activeSessions->first()->last_active_at);

        // Verifikasi sesi kadaluarsa
        $this->assertFalse($expiredSession->isActive());

        // Verifikasi relasi balik dari Session ke User
        $this->assertEquals($loadedUser->id, $activeSession->user->id);
        $this->assertEquals('Ubay Testing', $activeSession->user->name);
    }
}
