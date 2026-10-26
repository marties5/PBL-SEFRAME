<?php

namespace Tests\Feature;

use App\Enums\RoleSlug;
use App\Models\Frame;
use App\Models\PhotoSession;
use App\Models\Role;
use App\Models\SessionPhoto;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class PhotoSessionTest extends TestCase
{
    use RefreshDatabase;

    private User $user;

    private User $otherUser;

    protected function setUp(): void
    {
        parent::setUp();

        $userRole = Role::firstOrCreate(
            ['slug' => RoleSlug::User->value],
            ['name' => 'User', 'is_default' => true]
        );

        $this->user = User::factory()->create([
            'role_id' => $userRole->id,
            'is_active' => true,
        ]);

        $this->otherUser = User::factory()->create([
            'role_id' => $userRole->id,
            'is_active' => true,
        ]);
    }

    public function test_user_can_view_active_session_on_dashboard(): void
    {
        $session = PhotoSession::create([
            'host_id' => $this->user->id,
            'title' => 'Sesi LDR #MLG-BDG',
            'session_code' => 'SF-84920',
            'status' => 'ready',
            'host_city' => 'Malang',
            'partner_name' => 'Elmira (Partner)',
            'partner_city' => 'Bandung',
        ]);

        $response = $this->actingAs($this->user)->get(route('user.dashboard'));

        $response->assertOk();
        $response->assertSee('Bilik Foto Aktif: Sesi LDR #MLG-BDG');
        $response->assertSee('SF-84920');
        $response->assertSee('Elmira (Partner)');
        $response->assertSee('Hapus Sesi &amp; Foto', false);
    }

    public function test_user_can_delete_active_session_and_its_photos_from_database(): void
    {
        $session = PhotoSession::create([
            'host_id' => $this->user->id,
            'title' => 'Sesi LDR #MLG-BDG',
            'session_code' => 'SF-84920',
            'status' => 'ready',
        ]);

        $photo1 = SessionPhoto::create([
            'photo_session_id' => $session->id,
            'user_id' => $this->user->id,
            'file_path' => 'sessions/photo1.png',
        ]);

        $photo2 = SessionPhoto::create([
            'photo_session_id' => $session->id,
            'user_id' => $this->user->id,
            'file_path' => 'sessions/photo2.png',
        ]);

        $response = $this->actingAs($this->user)->delete(route('user.sessions.destroy', $session));

        $response->assertRedirect(route('user.dashboard'));
        $response->assertSessionHas('success');

        // Pastikan record sesi dan foto benar-benar terhapus dari Database
        $this->assertDatabaseMissing('photo_sessions', ['id' => $session->id]);
        $this->assertDatabaseMissing('session_photos', ['id' => $photo1->id]);
        $this->assertDatabaseMissing('session_photos', ['id' => $photo2->id]);
    }

    public function test_dashboard_displays_empty_state_when_no_active_session_exists(): void
    {
        $response = $this->actingAs($this->user)->get(route('user.dashboard'));

        $response->assertOk();
        $response->assertSee('Belum Ada Bilik Foto Aktif');
        $response->assertDontSee('Bilik Foto Aktif: Sesi LDR #MLG-BDG');
        $response->assertDontSee('Hapus Sesi &amp; Foto', false);
    }

    public function test_user_cannot_delete_another_users_session(): void
    {
        $session = PhotoSession::create([
            'host_id' => $this->otherUser->id,
            'title' => 'Sesi Milik Orang Lain',
            'session_code' => 'SF-99999',
            'status' => 'ready',
        ]);

        $response = $this->actingAs($this->user)->delete(route('user.sessions.destroy', $session));

        $response->assertForbidden();

        // Pastikan data di database tetap aman tidak terhapus
        $this->assertDatabaseHas('photo_sessions', ['id' => $session->id]);
    }

    public function test_user_can_create_a_real_photo_session_and_is_redirected_to_booth(): void
    {
        $frame = Frame::create([
            'creator_id' => $this->user->id,
            'title' => 'Vintage Romance Strip',
            'slug' => 'vintage-romance-strip',
            'aspect_ratio' => '2:3',
            'overlay_path' => 'frames/vintage.png',
            'layout_config' => ['canvas' => ['width' => 800, 'height' => 1200], 'slots' => []],
            'slot_count' => 2,
            'price_points' => 0,
            'is_active' => true,
        ]);

        $response = $this->actingAs($this->user)->post(route('user.sessions.store'), [
            'frame_id' => $frame->id,
            'title' => 'Sesi Berdua Romantis',
        ]);

        $session = PhotoSession::where('title', 'Sesi Berdua Romantis')->first();
        $this->assertNotNull($session);
        $this->assertSame($this->user->id, $session->host_id);
        $this->assertSame($frame->id, $session->frame_id);

        $response->assertRedirect(route('user.sessions.show', $session->uuid));
    }

    public function test_user_can_view_real_photo_session_booth_page(): void
    {
        $frame = Frame::create([
            'creator_id' => $this->user->id,
            'title' => 'Duo Split Neo',
            'slug' => 'duo-split-neo',
            'aspect_ratio' => '1:3',
            'overlay_path' => 'frames/neo.png',
            'layout_config' => ['canvas' => ['width' => 600, 'height' => 1800], 'slots' => []],
            'slot_count' => 3,
            'price_points' => 0,
            'is_active' => true,
        ]);

        $session = PhotoSession::create([
            'host_id' => $this->user->id,
            'frame_id' => $frame->id,
            'title' => 'Bilik LDR Malang Bandung',
            'session_code' => 'SF-77889',
            'status' => 'ready',
        ]);

        $response = $this->actingAs($this->user)->get(route('user.sessions.show', $session->uuid));

        $response->assertOk();
        $response->assertSee('Bilik LDR Malang Bandung');
        $response->assertSee('SF-77889');
        $response->assertSee('Duo Split Neo');
        $response->assertSee('JEPRET FOTO');
        $response->assertSee('Hasil Render Strip Photobooth');
    }

    public function test_user_can_join_session_via_code(): void
    {
        $session = PhotoSession::create([
            'host_id' => $this->otherUser->id,
            'title' => 'Sesi Sahabat LDR',
            'session_code' => 'SF-55443',
            'status' => 'ready',
        ]);

        $response = $this->actingAs($this->user)->post(route('user.sessions.join'), [
            'code' => 'sf-55443', // case insensitive
        ]);

        $response->assertRedirect(route('user.sessions.show', $session->uuid));
    }

    public function test_user_can_upload_photo_to_session(): void
    {
        Storage::fake('public');

        $session = PhotoSession::create([
            'host_id' => $this->user->id,
            'title' => 'Sesi Foto Snapshot',
            'session_code' => 'SF-11223',
            'status' => 'ready',
        ]);

        // Base64 dummy 1x1 transparent PNG
        $base64Image = 'data:image/png;base64,iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAYAAAAfFcSJAAAADUlEQVR42mNk+M9QDwADhgGAWjR9awAAAABJRU5ErkJggg==';

        $response = $this->actingAs($this->user)->postJson(route('user.sessions.photos.store', $session->uuid), [
            'image_data' => $base64Image,
            'slot_number' => 1,
            'take_number' => 1,
        ]);

        $response->assertOk();
        $response->assertJson([
            'success' => true,
        ]);

        $this->assertDatabaseHas('session_photos', [
            'photo_session_id' => $session->id,
            'slot_number' => 1,
        ]);
    }

    public function test_guest_can_directly_enter_photo_session_via_invitation_link_without_login(): void
    {
        $frame = Frame::create([
            'creator_id' => $this->user->id,
            'title' => 'Guest Split Frame',
            'slug' => 'guest-split-frame',
            'aspect_ratio' => '2:3',
            'overlay_path' => 'frames/guest.png',
            'layout_config' => ['canvas' => ['width' => 800, 'height' => 1200], 'slots' => []],
            'slot_count' => 2,
            'price_points' => 0,
            'is_active' => true,
        ]);

        $session = PhotoSession::create([
            'host_id' => $this->user->id,
            'frame_id' => $frame->id,
            'title' => 'Sesi Spesial Undangan Teman',
            'session_code' => 'SF-GUEST1',
            'status' => 'ready',
        ]);

        // 1. Guest mengakses link undangan /room/SF-GUEST1 tanpa login
        $roomResponse = $this->get(route('room.join', 'SF-GUEST1'));
        $roomResponse->assertRedirect(route('user.sessions.show', $session->uuid));

        // 2. Guest diarahkan langsung ke halaman bilik sesi foto tanpa terhalang form login
        $sessionResponse = $this->get(route('user.sessions.show', $session->uuid));
        $sessionResponse->assertOk();
        $sessionResponse->assertSee('Sesi Spesial Undangan Teman');
        $sessionResponse->assertSee('SF-GUEST1');
        $sessionResponse->assertSee('TAMU BILIK (GUEST)');
        $sessionResponse->assertSee('JEPRET FOTO');
    }

    public function test_guest_can_upload_photo_to_session_without_login(): void
    {
        Storage::fake('public');

        $session = PhotoSession::create([
            'host_id' => $this->user->id,
            'title' => 'Sesi Foto Bersama Tamu',
            'session_code' => 'SF-GUEST2',
            'status' => 'ready',
        ]);

        $base64Image = 'data:image/png;base64,iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAYAAAAfFcSJAAAADUlEQVR42mNk+M9QDwADhgGAWjR9awAAAABJRU5ErkJggg==';

        // Guest mengirim foto snapshot ke bilik sesi
        $response = $this->postJson(route('user.sessions.photos.store', $session->uuid), [
            'image_data' => $base64Image,
            'slot_number' => 2,
            'take_number' => 1,
        ]);

        $response->assertOk();
        $response->assertJson([
            'success' => true,
        ]);

        $this->assertDatabaseHas('session_photos', [
            'photo_session_id' => $session->id,
            'user_id' => null, // Guest tidak memiliki user_id
            'slot_number' => 2,
        ]);
    }
}
