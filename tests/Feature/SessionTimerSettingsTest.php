<?php

namespace Tests\Feature;

use App\Models\Frame;
use App\Models\PhotoSession;
use App\Models\User;
use Database\Seeders\PermissionSeeder;
use Database\Seeders\RoleSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class SessionTimerSettingsTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed(RoleSeeder::class);
        $this->seed(PermissionSeeder::class);
    }

    public function test_default_session_timer_settings_are_ten_five_and_five_minutes(): void
    {
        $this->assertSame(10, PhotoSession::waitingMinutes());
        $this->assertSame(5, PhotoSession::shootMinutes());
        $this->assertSame(300, PhotoSession::shootDurationSeconds());
        $this->assertSame(5, PhotoSession::paymentMinutes());
        $this->assertSame(300, PhotoSession::paymentGraceSeconds());
    }

    public function test_superadmin_can_update_session_timer_settings_and_new_sessions_use_them(): void
    {
        $superadmin = User::factory()->superadmin()->create(['email' => 'admin-timer@gmail.com']);
        $user = User::factory()->create(['email' => 'user-timer@gmail.com']);
        $frame = Frame::create([
            'creator_id' => $superadmin->id,
            'title' => 'Timer Frame',
            'slug' => 'timer-frame',
            'aspect_ratio' => '2:3',
            'overlay_path' => 'frames/timer.png',
            'layout_config' => [
                'canvas' => ['width' => 800, 'height' => 1200, 'background_color' => '#ffffff'],
                'slots' => [
                    ['id' => 1, 'order' => 1, 'x' => 50, 'y' => 100, 'width' => 700, 'height' => 450, 'rotation' => 0],
                    ['id' => 2, 'order' => 2, 'x' => 50, 'y' => 600, 'width' => 700, 'height' => 450, 'rotation' => 0],
                ],
            ],
            'slot_count' => 2,
            'price_points' => 5,
            'is_active' => true,
        ]);

        $this->actingAs($superadmin)
            ->get(route('admin.sessions.index'))
            ->assertOk()
            ->assertSee('Pengaturan Waktu Sesi');

        $this->actingAs($superadmin)
            ->put(route('admin.sessions.timer-settings.update'), [
                'waiting_minutes' => 12,
                'shoot_minutes' => 7,
                'payment_minutes' => 8,
                'download_minutes' => 4,
            ])
            ->assertRedirect()
            ->assertSessionHas('success');

        $this->assertSame(12, PhotoSession::waitingMinutes());
        $this->assertSame(7, PhotoSession::shootMinutes());
        $this->assertSame(420, PhotoSession::shootDurationSeconds());
        $this->assertSame(8, PhotoSession::paymentMinutes());
        $this->assertSame(4, PhotoSession::downloadMinutes());

        $session = PhotoSession::create([
            'host_id' => $user->id,
            'frame_id' => $frame->id,
            'title' => 'Sesi Timer Baru',
            'status' => 'ready',
            'unlock_cost' => 5,
            'is_paid' => false,
        ]);

        $this->assertSame(420, $session->duration_seconds);
        $this->assertTrue($session->waiting_expires_at->greaterThan(now()->addMinutes(11)));
    }

    public function test_non_superadmin_cannot_update_session_timer_settings(): void
    {
        $user = User::factory()->create(['email' => 'regular-timer@gmail.com']);

        $this->actingAs($user)
            ->put(route('admin.sessions.timer-settings.update'), [
                'waiting_minutes' => 20,
                'shoot_minutes' => 20,
                'payment_minutes' => 20,
            ])
            ->assertForbidden();
    }

    public function test_photo_session_cached_for_live_works_with_database_cache_and_serializable_classes_disabled(): void
    {
        config([
            'cache.default' => 'database',
            'cache.serializable_classes' => false,
        ]);
        Cache::forgetDriver('database');

        $user = User::factory()->create(['email' => 'live-cache@gmail.com']);
        $frame = Frame::create([
            'creator_id' => $user->id,
            'title' => 'Live Cache Frame',
            'slug' => 'live-cache-frame',
            'aspect_ratio' => '2:3',
            'overlay_path' => 'frames/live-cache.png',
            'layout_config' => ['canvas' => ['width' => 800, 'height' => 1200], 'slots' => []],
            'slot_count' => 2,
            'price_points' => 5,
            'is_active' => true,
        ]);

        $session = PhotoSession::create([
            'host_id' => $user->id,
            'frame_id' => $frame->id,
            'title' => 'Sesi Live Cache',
            'status' => 'ready',
            'unlock_cost' => 5,
            'is_paid' => false,
        ]);

        // Panggilan 1: simpan snapshot array ke database cache
        $first = PhotoSession::cachedForLive($session->uuid);
        $this->assertNotNull($first);
        $this->assertSame($frame->id, $first->frame?->id);

        // Panggilan 2: baca dari database cache tanpa error unserialize class
        $second = PhotoSession::cachedForLive($session->uuid);
        $this->assertNotNull($second);
        $this->assertSame($session->id, $second->id);
        $this->assertSame($frame->id, $second->frame?->id);
    }

    public function test_upload_photo_automatically_compresses_hd_strip_above_2mb(): void
    {
        Storage::fake('public');
        config(['filesystems.sessions_disk' => 'public']);

        $user = User::factory()->create(['email' => 'compress-check@gmail.com']);
        $frame = Frame::create([
            'creator_id' => $user->id,
            'title' => 'Compress Frame',
            'slug' => 'compress-frame',
            'aspect_ratio' => '2:3',
            'overlay_path' => 'frames/compress.png',
            'layout_config' => ['canvas' => ['width' => 800, 'height' => 1200], 'slots' => []],
            'slot_count' => 2,
            'price_points' => 5,
            'is_active' => true,
        ]);

        $session = PhotoSession::create([
            'host_id' => $user->id,
            'frame_id' => $frame->id,
            'title' => 'Sesi Kompresi HD',
            'status' => 'completed',
            'unlock_cost' => 5,
            'is_paid' => true,
            'paid_at' => now(),
        ]);

        // Buat PNG berisik (noise tinggi) berukuran > 2 MB agar benar-benar memicu kompresi otomatis
        $img = imagecreatetruecolor(1200, 1200);
        for ($y = 0; $y < 1200; $y += 2) {
            for ($x = 0; $x < 1200; $x += 2) {
                $col = imagecolorallocate($img, mt_rand(0, 255), mt_rand(0, 255), mt_rand(0, 255));
                imagefilledrectangle($img, $x, $y, $x + 1, $y + 1, $col);
            }
        }
        ob_start();
        imagepng($img, null, 0);
        $rawPng = (string) ob_get_clean();
        imagedestroy($img);

        $this->assertGreaterThan(2 * 1024 * 1024, strlen($rawPng));

        $response = $this->actingAs($user)
            ->postJson(route('user.sessions.photos.store', $session->uuid), [
                'image_data' => 'data:image/png;base64,'.base64_encode($rawPng),
                'slot_number' => 1,
                'take_number' => 1,
                'is_composite' => true,
                'enforce_paid' => true,
            ])
            ->assertOk()
            ->assertJson(['success' => true]);

        $storedPath = $response->json('photo.file_path');
        $this->assertNotEmpty($storedPath);
        Storage::disk('public')->assertExists($storedPath);
        $storedBytes = strlen((string) Storage::disk('public')->get($storedPath));
        $this->assertLessThanOrEqual(2 * 1024 * 1024, $storedBytes);
    }

    public function test_session_limits_photos_to_ten_even_when_time_remains(): void
    {
        $user = User::factory()->create(['email' => 'max-ten@gmail.com']);
        $user->walletOrCreate()->update(['token_balance' => 10]);

        $frame = Frame::create([
            'creator_id' => $user->id,
            'title' => 'Ten Limit Frame',
            'slug' => 'ten-limit-frame',
            'aspect_ratio' => '2:3',
            'overlay_path' => 'frames/ten-limit.png',
            'layout_config' => ['canvas' => ['width' => 800, 'height' => 1200], 'slots' => []],
            'slot_count' => 2,
            'price_points' => 5,
            'is_active' => true,
        ]);

        $session = PhotoSession::create([
            'host_id' => $user->id,
            'frame_id' => $frame->id,
            'title' => 'Sesi Maks 10 Foto',
            'status' => 'in_progress',
            'duration_seconds' => 300,
            'started_at' => now(),
            'unlock_cost' => 5,
            'room_state' => ['shutter_seq' => 9],
        ]);

        // Jepretan ke-10 masih diperbolehkan walaupun waktu masih lama
        $this->actingAs($user)
            ->postJson(route('user.sessions.start', $session->uuid), [
                'action' => 'trigger_shutter',
                'slot_number' => 1,
                'allow_guest_demo' => true,
            ])
            ->assertOk()
            ->assertJsonPath('success', true)
            ->assertJsonPath('takes_used', 10)
            ->assertJsonPath('takes_remaining', 0);

        // Jepretan ke-11 WAJIB ditolak walaupun waktu masih hampir penuh (5 menit)
        $this->actingAs($user)
            ->postJson(route('user.sessions.start', $session->uuid), [
                'action' => 'trigger_shutter',
                'slot_number' => 1,
                'allow_guest_demo' => true,
            ])
            ->assertStatus(422)
            ->assertJsonPath('success', false)
            ->assertJsonPath('limit_reached', true)
            ->assertJsonPath('max_takes', 10);

        // State API juga melaporkan sisa jepretan 0
        $this->getJson(route('user.sessions.state', $session->uuid))
            ->assertOk()
            ->assertJsonPath('max_takes', 10)
            ->assertJsonPath('takes_remaining', 0);
    }
}
