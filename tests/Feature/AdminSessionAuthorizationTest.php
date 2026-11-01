<?php

namespace Tests\Feature;

use App\Models\Session;
use App\Models\User;
use Database\Seeders\PermissionSeeder;
use Database\Seeders\RoleSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AdminSessionAuthorizationTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(RoleSeeder::class);
        $this->seed(PermissionSeeder::class);
    }

    public function test_guest_is_redirected_to_login(): void
    {
        // 1. View session management
        $this->get('/admin/sessions')->assertRedirect('/login');

        // 2. View session detail
        $this->get('/admin/sessions/dummy_session')->assertRedirect('/login');

        // 3. Revoke single session
        $this->delete('/admin/sessions/dummy_session')->assertRedirect('/login');

        // 4. Revoke batch sessions
        $this->delete('/admin/sessions', ['session_ids' => ['dummy_1']])->assertRedirect('/login');
    }

    public function test_regular_user_cannot_access_or_revoke_sessions(): void
    {
        $user = User::factory()->create();

        $session = Session::create([
            'id' => 'target_session_1',
            'user_id' => $user->id,
            'ip_address' => '127.0.0.1',
            'user_agent' => 'Mozilla/5.0',
            'payload' => base64_encode(serialize([])),
            'last_activity' => now()->timestamp,
        ]);

        // 1. Coba lihat halaman session management -> 403 Forbidden
        $this->actingAs($user)->get('/admin/sessions')->assertForbidden();

        // 2. Coba lihat detail sesi -> 403 Forbidden
        $this->actingAs($user)->getJson("/admin/sessions/{$session->id}")->assertForbidden();

        // 3. Coba revoke sesi sendiri maupun orang lain lewat endpoint admin -> 403 Forbidden
        $this->actingAs($user)->delete("/admin/sessions/{$session->id}")->assertForbidden();

        // 4. Coba batch revoke -> 403 Forbidden
        $this->actingAs($user)->delete('/admin/sessions', [
            'session_ids' => [$session->id],
        ])->assertForbidden();

        // Pastikan sesi tetap ada di database (tidak terhapus)
        $this->assertDatabaseHas('sessions', ['id' => $session->id]);
    }

    public function test_creator_cannot_access_or_revoke_sessions(): void
    {
        $creator = User::factory()->creator()->create();

        $session = Session::create([
            'id' => 'target_session_creator',
            'user_id' => $creator->id,
            'ip_address' => '127.0.0.1',
            'user_agent' => 'Mozilla/5.0',
            'payload' => base64_encode(serialize([])),
            'last_activity' => now()->timestamp,
        ]);

        // Creator dilarang mengakses modul administrasi sesi
        $this->actingAs($creator)->get('/admin/sessions')->assertForbidden();
        $this->actingAs($creator)->getJson("/admin/sessions/{$session->id}")->assertForbidden();
        $this->actingAs($creator)->delete("/admin/sessions/{$session->id}")->assertForbidden();
        $this->actingAs($creator)->delete('/admin/sessions', ['session_ids' => [$session->id]])->assertForbidden();

        $this->assertDatabaseHas('sessions', ['id' => $session->id]);
    }

    public function test_superadmin_can_access_and_revoke_sessions(): void
    {
        $superadmin = User::factory()->superadmin()->create();

        $session1 = Session::create([
            'id' => 'sess_revoke_1',
            'user_id' => $superadmin->id,
            'ip_address' => '103.12.45.67',
            'user_agent' => 'Chrome on Windows',
            'payload' => base64_encode(serialize([])),
            'last_activity' => now()->timestamp,
        ]);

        $session2 = Session::create([
            'id' => 'sess_revoke_2',
            'user_id' => $superadmin->id,
            'ip_address' => '103.12.45.68',
            'user_agent' => 'Safari on Mac',
            'payload' => base64_encode(serialize([])),
            'last_activity' => now()->timestamp,
        ]);

        // 1. Superadmin boleh akses halaman
        $response = $this->actingAs($superadmin)->get('/admin/sessions');
        $response->assertOk();

        // 2. Superadmin boleh melihat detail sesi
        $detailResponse = $this->actingAs($superadmin)->getJson("/admin/sessions/{$session1->id}");
        $detailResponse->assertOk()
            ->assertJsonPath('id', $session1->id)
            ->assertJsonPath('name', $superadmin->name)
            ->assertJsonStructure([
                'id',
                'name',
                'email',
                'role',
                'ip',
                'location',
                'login_at',
                'last_active',
                'duration',
                'is_active',
                'browser',
                'platform',
                'device_type',
                'user_agent',
                'last_page',
                'activity',
            ]);

        // 3. Superadmin mencabut (delete) satu sesi
        $deleteResponse = $this->actingAs($superadmin)->delete("/admin/sessions/{$session1->id}");
        $deleteResponse->assertRedirect();
        $this->assertDatabaseMissing('sessions', ['id' => $session1->id]);

        // 4. Superadmin mencabut kumpulan sesi (batch delete)
        $batchResponse = $this->actingAs($superadmin)->delete('/admin/sessions', [
            'session_ids' => [$session2->id],
        ]);
        $batchResponse->assertRedirect();
        $this->assertDatabaseMissing('sessions', ['id' => $session2->id]);
    }

    public function test_revoke_non_existent_session_returns_404(): void
    {
        $superadmin = User::factory()->superadmin()->create();

        $this->actingAs($superadmin)
            ->getJson('/admin/sessions/non_existent_session_id')
            ->assertNotFound();

        $this->actingAs($superadmin)
            ->delete('/admin/sessions/non_existent_session_id')
            ->assertNotFound();
    }

    public function test_superadmin_cannot_revoke_own_active_session_without_confirm_self(): void
    {
        $superadmin = User::factory()->superadmin()->create();

        $currentSessionId = str_repeat('a', 40);

        Session::create([
            'id' => $currentSessionId,
            'user_id' => $superadmin->id,
            'ip_address' => '127.0.0.1',
            'user_agent' => 'Current Browser',
            'payload' => base64_encode(serialize([])),
            'last_activity' => now()->timestamp,
        ]);

        $cookieName = config('session.cookie');

        // Coba hapus sesi sendiri tanpa parameter confirm_self
        $response = $this->actingAs($superadmin)
            ->withCredentials()
            ->withCookie($cookieName, $currentSessionId)
            ->deleteJson("/admin/sessions/{$currentSessionId}");

        $response->assertStatus(422)
            ->assertJson([
                'success' => false,
                'is_current_session' => true,
                'requires_confirmation' => true,
            ]);

        // Sesi tetap aman di database
        $this->assertDatabaseHas('sessions', ['id' => $currentSessionId]);
    }

    public function test_superadmin_can_revoke_own_session_with_confirm_self(): void
    {
        $superadmin = User::factory()->superadmin()->create();

        $currentSessionId = str_repeat('b', 40);

        Session::create([
            'id' => $currentSessionId,
            'user_id' => $superadmin->id,
            'ip_address' => '127.0.0.1',
            'user_agent' => 'Current Browser',
            'payload' => base64_encode(serialize([])),
            'last_activity' => now()->timestamp,
        ]);

        $cookieName = config('session.cookie');

        // Hapus sesi sendiri dengan confirm_self=true
        $response = $this->actingAs($superadmin)
            ->withCredentials()
            ->withCookie($cookieName, $currentSessionId)
            ->deleteJson("/admin/sessions/{$currentSessionId}", [
                'confirm_self' => true,
            ]);

        $response->assertOk()
            ->assertJson([
                'success' => true,
                'is_current_session' => true,
            ]);

        $this->assertDatabaseMissing('sessions', ['id' => $currentSessionId]);
    }

    public function test_revoking_session_immediately_invalidates_target_user_authentication(): void
    {
        $superadmin = User::factory()->superadmin()->create();
        $targetUser = User::factory()->create();

        // 1. Simulasikan targetUser login dan memiliki cookie session
        $targetSessionId = str_repeat('u', 40);
        $cookieName = config('session.cookie');

        // Payload sesi autentikasi Laravel yang menyimpan login ID targetUser
        $sessionPayload = serialize([
            '_token' => 'dummy_csrf_token',
            'login_web_'.sha1('App\Models\User') => $targetUser->id,
            'login_at' => now()->timestamp,
        ]);

        Session::create([
            'id' => $targetSessionId,
            'user_id' => $targetUser->id,
            'ip_address' => '192.168.1.50',
            'user_agent' => 'Mozilla/5.0 (Windows NT 10.0; Win64; x64)',
            'payload' => base64_encode($sessionPayload),
            'last_activity' => now()->timestamp,
        ]);

        // Verifikasi bahwa sebelum dicabut, sesi ada di database
        $this->assertDatabaseHas('sessions', [
            'id' => $targetSessionId,
            'user_id' => $targetUser->id,
        ]);

        // 2. Superadmin mencabut sesi targetUser
        $response = $this->actingAs($superadmin)
            ->deleteJson("/admin/sessions/{$targetSessionId}");

        $response->assertOk()
            ->assertJson([
                'success' => true,
            ]);

        // 3. Pastikan record sesi di database sudah terhapus
        $this->assertDatabaseMissing('sessions', ['id' => $targetSessionId]);

        // 4. Pastikan user dengan session ID tersebut kini tidak lagi terautentikasi (sesi autentikasi tercabut)
        // Flush auth state dari actingAs superadmin
        auth()->logout();

        $checkResponse = $this->withCookie($cookieName, $targetSessionId)
            ->get('/dashboard');

        $checkResponse->assertRedirect('/login');
    }

    public function test_revoking_session_immediately_invalidates_target_user_authentication(): void
    {
        $superadmin = User::factory()->superadmin()->create();
        $targetUser = User::factory()->create();

        // 1. Simulasikan targetUser login dan memiliki cookie session
        $targetSessionId = str_repeat('u', 40);
        $cookieName = config('session.cookie');

        // Payload sesi autentikasi Laravel yang menyimpan login ID targetUser
        $sessionPayload = serialize([
            '_token' => 'dummy_csrf_token',
            'login_web_' . sha1('App\Models\User') => $targetUser->id,
            'login_at' => now()->timestamp,
        ]);

        Session::create([
            'id' => $targetSessionId,
            'user_id' => $targetUser->id,
            'ip_address' => '192.168.1.50',
            'user_agent' => 'Mozilla/5.0 (Windows NT 10.0; Win64; x64)',
            'payload' => base64_encode($sessionPayload),
            'last_activity' => now()->timestamp,
        ]);

        // Verifikasi bahwa sebelum dicabut, sesi ada di database
        $this->assertDatabaseHas('sessions', [
            'id' => $targetSessionId,
            'user_id' => $targetUser->id,
        ]);

        // 2. Superadmin mencabut sesi targetUser
        $response = $this->actingAs($superadmin)
            ->deleteJson("/admin/sessions/{$targetSessionId}");

        $response->assertOk()
            ->assertJson([
                'success' => true,
            ]);

        // 3. Pastikan record sesi di database sudah terhapus
        $this->assertDatabaseMissing('sessions', ['id' => $targetSessionId]);

        // 4. Pastikan user dengan session ID tersebut kini tidak lagi terautentikasi (sesi autentikasi tercabut)
        // Flush auth state dari actingAs superadmin
        auth()->logout();

        $checkResponse = $this->withCookie($cookieName, $targetSessionId)
            ->get('/dashboard');

        $checkResponse->assertRedirect('/login');
    }

    public function test_bulk_revoke_automatically_skips_self_session(): void
    {
        $superadmin = User::factory()->superadmin()->create();

        $currentSessionId = str_repeat('c', 40);

        Session::create([
            'id' => $currentSessionId,
            'user_id' => $superadmin->id,
            'ip_address' => '127.0.0.1',
            'user_agent' => 'Current Browser',
            'payload' => base64_encode(serialize([])),
            'last_activity' => now()->timestamp,
        ]);

        $otherSession = Session::create([
            'id' => str_repeat('d', 40),
            'user_id' => $superadmin->id,
            'ip_address' => '192.168.1.5',
            'user_agent' => 'Other Device',
            'payload' => base64_encode(serialize([])),
            'last_activity' => now()->timestamp,
        ]);

        $cookieName = config('session.cookie');

        // Bulk revoke mengirim kedua sesi
        $response = $this->actingAs($superadmin)
            ->withCredentials()
            ->withCookie($cookieName, $currentSessionId)
            ->deleteJson('/admin/sessions', [
                'session_ids' => [$currentSessionId, $otherSession->id],
            ]);

        $response->assertOk()
            ->assertJson([
                'success' => true,
                'count' => 1,
                'skipped_current' => true,
            ]);

        // Sesi lain terhapus, tetapi sesi sendiri tetap aman
        $this->assertDatabaseMissing('sessions', ['id' => $otherSession->id]);
        $this->assertDatabaseHas('sessions', ['id' => $currentSessionId]);
    }
}
