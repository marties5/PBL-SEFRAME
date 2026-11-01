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

        // 2. Revoke single session
        $this->delete('/admin/sessions/dummy_session')->assertRedirect('/login');

        // 3. Revoke batch sessions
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

        // 2. Coba revoke sesi sendiri maupun orang lain lewat endpoint admin -> 403 Forbidden
        $this->actingAs($user)->delete("/admin/sessions/{$session->id}")->assertForbidden();

        // 3. Coba batch revoke -> 403 Forbidden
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

        // 2. Superadmin mencabut (delete) satu sesi
        $deleteResponse = $this->actingAs($superadmin)->delete("/admin/sessions/{$session1->id}");
        $deleteResponse->assertRedirect();
        $this->assertDatabaseMissing('sessions', ['id' => $session1->id]);

        // 3. Superadmin mencabut kumpulan sesi (batch delete)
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
            ->delete('/admin/sessions/non_existent_session_id')
            ->assertNotFound();
    }
}
