<?php

namespace Tests\Feature;

use App\Enums\RoleSlug;
use App\Models\Frame;
use App\Models\PhotoSession;
use App\Models\Role;
use App\Models\SessionPhoto;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Cache;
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
            'partner_name' => 'Elmira (Partner)',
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
        $this->user->walletOrCreate()->update(['token_balance' => 3]);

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

    public function test_booth_and_frame_catalog_have_no_location_picker(): void
    {
        $frame = Frame::create([
            'creator_id' => $this->user->id,
            'title' => 'Tanpa Lokasi Frame',
            'slug' => 'tanpa-lokasi-frame',
            'aspect_ratio' => '2:3',
            'overlay_path' => 'frames/tanpa-lokasi.png',
            'layout_config' => ['canvas' => ['width' => 800, 'height' => 1200], 'slots' => []],
            'slot_count' => 2,
            'price_points' => 0,
            'is_active' => true,
        ]);

        $session = PhotoSession::create([
            'host_id' => $this->user->id,
            'frame_id' => $frame->id,
            'title' => 'Bilik Tanpa Lokasi',
            'session_code' => 'SF-NOLOC',
            'status' => 'ready',
        ]);

        $booth = $this->actingAs($this->user)->get(route('user.sessions.show', $session->uuid));
        $booth->assertOk();
        $booth->assertDontSee('Acak Lokasi');
        $booth->assertDontSee('LOKASI:');

        $catalog = $this->actingAs($this->user)->get(route('frames.index'));
        $catalog->assertOk();
        $catalog->assertDontSee('Lokasi Sesi Foto');
        $catalog->assertDontSee('Acak Lokasi');
        $catalog->assertSee('Kotak #1');
        $catalog->assertSee('Kotak #2');
        $catalog->assertSee('Tempat Foto #1');
        $catalog->assertSee('Tempat / Lokasi Foto User:');

        $dashboard = $this->actingAs($this->user)->get(route('user.dashboard'));
        $dashboard->assertOk();
        $dashboard->assertDontSee('Acak Lokasi');

        $this->actingAs($this->user)
            ->postJson('/user/sessions/'.$session->uuid.'/randomize-location')
            ->assertNotFound();
    }

    public function test_complete_eight_step_live_photo_session_flow_with_local_buffer_and_token_payment(): void
    {
        Storage::fake('public');

        $frame = Frame::create([
            'creator_id' => $this->user->id,
            'title' => 'Romantic Duo Strip',
            'slug' => 'romantic-duo-strip',
            'aspect_ratio' => '2:3',
            'overlay_path' => 'frames/romantic.png',
            'layout_config' => ['canvas' => ['width' => 800, 'height' => 1200], 'slots' => []],
            'slot_count' => 2,
            'price_points' => 2,
            'is_active' => true,
        ]);

        // 1. User membuat sesi (tanpa pemilihan lokasi) dengan saldo token yang cukup
        $this->user->walletOrCreate()->update(['token_balance' => 10]);

        $createRes = $this->actingAs($this->user)->post(route('user.sessions.store'), [
            'frame_id' => $frame->id,
            'title' => 'Sesi Flow Lengkap',
        ]);

        $session = PhotoSession::where('title', 'Sesi Flow Lengkap')->firstOrFail();
        $createRes->assertRedirect(route('user.sessions.show', $session->uuid));
        $this->assertFalse($session->is_paid);
        $this->assertSame(240, $session->duration_seconds);
        $this->assertSame(2, $session->unlock_cost);

        // 2 & 3. User lain (partner) membuka link sesi yang dibagikan (/room/{code})
        $joinRes = $this->actingAs($this->otherUser)->get(route('room.join', $session->session_code));
        $joinRes->assertRedirect(route('user.sessions.show', $session->uuid));

        $this->actingAs($this->otherUser)->get(route('user.sessions.show', $session->uuid))->assertOk();
        $this->assertTrue($session->fresh()->room_state['partner_joined'] ?? false);

        // 4. Memilih tempat / kotak picture pada frame
        $claimRes = $this->actingAs($this->otherUser)->postJson(route('user.sessions.claim-slot', $session->uuid), [
            'slot_number' => 2,
            'owner_role' => 'partner',
            'owner_name' => $this->otherUser->name,
        ]);
        $claimRes->assertOk()->assertJson(['success' => true]);
        $this->assertSame($this->otherUser->name, $session->fresh()->slot_assignments['2']['owner_name']);

        // 5. Hanya pemilik room (Host) yang berhak menekan tombol mulai sesi 4 menit (240 detik)
        $nonHostStart = $this->actingAs($this->otherUser)->postJson(route('user.sessions.start', $session->uuid), [
            'action' => 'start_timer',
        ]);
        $nonHostStart->assertForbidden();

        // Semua kotak frame harus terisi peserta terhubung sebelum sesi dapat dimulai
        $this->actingAs($this->user)->postJson(route('user.sessions.start', $session->uuid), [
            'action' => 'start_timer',
        ])->assertStatus(422)->assertJson(['code' => 'room_not_full']);

        $peers = [];
        foreach (['peerhosta001', 'peerpartn002'] as $index => $peerId) {
            $peers[$peerId] = ['name' => 'Peserta '.($index + 1), 'slot' => $index + 1, 'user_id' => null, 'seen' => now()->timestamp];
        }
        Cache::put("rtc_peers:{$session->uuid}", $peers, now()->addMinutes(10));

        $hostStart = $this->actingAs($this->user)->postJson(route('user.sessions.start', $session->uuid), [
            'action' => 'start_timer',
            'duration_seconds' => 240,
        ]);
        $hostStart->assertOk()->assertJson([
            'success' => true,
            'status' => 'in_progress',
            'duration_seconds' => 240,
        ]);
        $this->assertNotNull($session->fresh()->started_at);

        // Technical Input 1, 2 & 3: Sinkronisasi suara & preview resolusi rendah TANPA menyimpan ke DB session_photos sebelum bayar
        $lowResPreview = 'data:image/jpeg;base64,/9j/4AAQSkZJRgABAQEASABIAAD/2wBDAP//////////////////////////////////////////////////////////////////////////////////////wgALCAABAAEBAREA/8QAFBABAAAAAAAAAAAAAAAAAAAAAP/aAAgBAQABPxA=';
        $syncRes = $this->actingAs($this->user)->postJson(route('user.sessions.sync-preview', $session->uuid), [
            'slot_number' => 1,
            'preview_data' => $lowResPreview,
            'voice_active' => true,
        ]);
        $syncRes->assertOk()->assertJson([
            'success' => true,
            'stored_in_db_photos' => false,
        ]);

        // Pastikan tabel session_photos di DB masih 0 (belum tersimpan sebelum membayar)
        $this->assertDatabaseCount('session_photos', 0);

        // Jika mencoba menyimpan versi HD dengan enforce_paid sebelum membayar, harus ditolak (402)
        $base64Hd = 'data:image/png;base64,iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAYAAAAfFcSJAAAADUlEQVR42mNk+M9QDwADhgGAWjR9awAAAABJRU5ErkJggg==';
        $unpaidUpload = $this->actingAs($this->user)->postJson(route('user.sessions.photos.store', $session->uuid), [
            'image_data' => $base64Hd,
            'slot_number' => 1,
            'enforce_paid' => true,
        ]);
        $unpaidUpload->assertStatus(402)->assertJson(['requires_payment' => true]);
        $this->assertDatabaseCount('session_photos', 0);

        // 6. Setelah selesai foto, lakukan payment lanjutan dengan token yang dimiliki
        $this->user->walletOrCreate()->update(['token_balance' => 10]);

        $payRes = $this->actingAs($this->user)->postJson(route('user.sessions.pay', $session->uuid));
        $payRes->assertOk()->assertJson([
            'success' => true,
            'is_paid' => true,
            'tokens_spent' => 2,
            'token_balance' => 8,
        ]);
        $this->assertTrue($session->fresh()->is_paid);

        // 7 & 8. Setelah membayar, versi HD dikumpulkan dari masing-masing device ke DB & dapat didownload oleh semua user dalam room
        $paidUpload = $this->actingAs($this->user)->postJson(route('user.sessions.photos.store', $session->uuid), [
            'image_data' => $base64Hd,
            'slot_number' => 1,
            'is_composite' => true,
            'enforce_paid' => true,
        ]);
        $paidUpload->assertOk()->assertJson(['success' => true]);
        $this->assertDatabaseCount('session_photos', 1);

        // Partner di dalam room juga dapat mengakses hasil foto HD melalui endpoint state
        $stateRes = $this->actingAs($this->otherUser)->getJson(route('user.sessions.state', $session->uuid));
        $stateRes->assertOk()
            ->assertJson([
                'is_paid' => true,
                'db_photos_count' => 1,
            ]);
        $this->assertNotEmpty($stateRes->json('photos'));

        // Pastikan User Dashboard menampilkan metrik real & kartu strip dari database
        $dashRes = $this->actingAs($this->user)->get(route('user.dashboard'));
        $dashRes->assertOk()
            ->assertSee('1 / 1 Sesi')
            ->assertSee('1 Foto HD')
            ->assertSee('Sesi Flow Lengkap')
            ->assertSee('Romantic Duo Strip');
    }

    public function test_booth_renders_live_camera_boxes_matching_frame_slot_count(): void
    {
        $frameThreeSlots = Frame::create([
            'creator_id' => $this->user->id,
            'title' => 'Trio Strip Frame',
            'slug' => 'trio-strip-frame',
            'aspect_ratio' => '2:3',
            'overlay_path' => 'frames/trio.png',
            'layout_config' => ['canvas' => ['width' => 800, 'height' => 1200], 'slots' => []],
            'slot_count' => 3,
            'price_points' => 1,
            'is_active' => true,
        ]);

        $session = PhotoSession::create([
            'host_id' => $this->user->id,
            'frame_id' => $frameThreeSlots->id,
            'title' => 'Bilik Trio 3 Kotak',
            'session_code' => 'SF-TRIO3',
            'status' => 'ready',
        ]);

        $response = $this->actingAs($this->user)->get(route('user.sessions.show', $session->uuid));
        $response->assertOk();
        $response->assertSee('cameraSlotCard-1', false);
        $response->assertSee('cameraSlotCard-2', false);
        $response->assertSee('cameraSlotCard-3', false);
        $response->assertDontSee('cameraSlotCard-4', false);
    }
}
