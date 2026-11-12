<?php

namespace Tests\Feature;

use App\Enums\RoleSlug;
use App\Models\Frame;
use App\Models\Role;
use App\Models\User;
use Database\Seeders\PermissionSeeder;
use Database\Seeders\RoleSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class CreatorFrameTest extends TestCase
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
        $response = $this->get(route('creator.dashboard'));
        $response->assertRedirect(route('login'));

        $response = $this->get(route('creator.frames.index'));
        $response->assertRedirect(route('login'));
    }

    public function test_regular_user_cannot_access_creator_portal(): void
    {
        $user = User::factory()->create([
            'role_id' => Role::idOf(RoleSlug::User),
        ]);

        $response = $this->actingAs($user)->get(route('creator.dashboard'));
        $response->assertForbidden();

        $response = $this->actingAs($user)->get(route('creator.frames.index'));
        $response->assertForbidden();
    }

    public function test_creator_can_access_dashboard_and_frame_views(): void
    {
        $creator = User::factory()->creator()->create();

        $response = $this->actingAs($creator)->get(route('creator.dashboard'));
        $response->assertOk();
        $response->assertSee('Studio Desain');
        $response->assertDontSee('Galeri Strip');
        $response->assertDontSee('Paket Kuota');

        $response = $this->actingAs($creator)->get(route('creator.frames.index'));
        $response->assertOk();
        $response->assertSee('TOTAL FRAME ANDA');
        $response->assertSee('+ Desain Frame Baru');
        $response->assertDontSee('Galeri Strip');
        $response->assertDontSee('Paket Kuota');

        $response = $this->actingAs($creator)->get(route('creator.frames.create'));
        $response->assertOk();
        $response->assertSee('Kanvas Penentu Lokasi Foto');
        $response->assertSee('Lokal Laptop User');
        $response->assertSee('Simpan &amp; Publikasikan Frame', false);
        $response->assertDontSee('Galeri Strip');
        $response->assertDontSee('Paket Kuota');
    }

    public function test_creator_can_create_and_view_frame(): void
    {
        Storage::fake('public');

        $creator = User::factory()->creator()->create();

        $payload = [
            'title' => 'Minimalist Anytype Frame',
            'aspect_ratio' => '2:3',
            'price_points' => 0,
            'description' => 'A clean monochrome frame layout',
            'overlay_image' => UploadedFile::fake()->image('frame.png', 800, 1200),
            'layout_config' => json_encode([
                'canvas' => ['width' => 800, 'height' => 1200, 'background_color' => '#ffffff'],
                'slots' => [
                    ['id' => 1, 'order' => 1, 'label' => 'Slot 1', 'x' => 50, 'y' => 100, 'width' => 700, 'height' => 450],
                    ['id' => 2, 'order' => 2, 'label' => 'Slot 2', 'x' => 50, 'y' => 600, 'width' => 700, 'height' => 450],
                ],
            ]),
        ];

        $response = $this->actingAs($creator)->post(route('creator.frames.store'), $payload);
        $frame = Frame::where('title', 'Minimalist Anytype Frame')->first();
        $this->assertNotNull($frame);

        $response->assertRedirect(route('creator.frames.show', $frame));
        $response->assertSessionHas('success');

        $this->assertDatabaseHas('frames', [
            'title' => 'Minimalist Anytype Frame',
            'creator_id' => $creator->id,
            'slot_count' => 2,
        ]);

        $response = $this->actingAs($creator)->get(route('creator.frames.show', $frame));
        $response->assertOk();
        $response->assertSee('Minimalist Anytype Frame');
    }

    public function test_creator_can_edit_frame_and_configure_slot_rotation(): void
    {
        Storage::fake('public');

        $creator = User::factory()->creator()->create();

        $frame = Frame::create([
            'creator_id' => $creator->id,
            'title' => 'Original Frame',
            'slug' => 'original-frame-'.uniqid(),
            'aspect_ratio' => '2:3',
            'overlay_path' => 'frames/test.png',
            'preview_path' => 'frames/test.png',
            'layout_config' => [
                'canvas' => ['width' => 800, 'height' => 1200, 'background_color' => '#ffffff'],
                'slots' => [
                    ['id' => 1, 'order' => 1, 'label' => 'Slot 1', 'x' => 50, 'y' => 100, 'width' => 700, 'height' => 450, 'rotation' => 0],
                ],
            ],
            'slot_count' => 1,
            'price_points' => 0,
            'is_active' => true,
        ]);

        // 1. Creator dapat mengakses formulir edit
        $response = $this->actingAs($creator)->get(route('creator.frames.edit', $frame));
        $response->assertOk();
        $response->assertSee('Edit Desain Frame');
        $response->assertSee('Konfigurasi Rotasi');
        $response->assertSee('Lokal Laptop User');
        $response->assertSee('Simpan &amp; Publikasikan Frame', false);
        $response->assertSee('Rasio Aspek Bingkai');
        $response->assertDontSee('Susunan Z-Index Frame &amp; Foto', false);
        $response->assertDontSee('Sudut Rotasi Slot');
        $response->assertDontSee('SLOT AKTIF');

        // 2. Creator memperbarui frame dengan slot dan rotasi baru
        $updatePayload = [
            'title' => 'Frame Miring Artsy Modern',
            'aspect_ratio' => '2:3',
            'price_points' => 10,
            'description' => 'Frame estetik dengan sudut kemiringan rotasi dinamis',
            'layout_config' => json_encode([
                'canvas' => ['width' => 800, 'height' => 1200, 'background_color' => '#ffffff'],
                'slots' => [
                    ['id' => 1, 'order' => 1, 'label' => 'Slot Kiri Miring', 'x' => 60, 'y' => 110, 'width' => 680, 'height' => 450, 'rotation' => -15],
                    ['id' => 2, 'order' => 2, 'label' => 'Slot Kanan Miring', 'x' => 60, 'y' => 620, 'width' => 680, 'height' => 450, 'rotation' => 15],
                ],
            ]),
        ];

        $response = $this->actingAs($creator)->put(route('creator.frames.update', $frame), $updatePayload);
        $response->assertRedirect(route('creator.frames.show', $frame));
        $response->assertSessionHas('success');

        $frame->refresh();
        $this->assertEquals('Frame Miring Artsy Modern', $frame->title);
        $this->assertEquals(2, $frame->slot_count);
        $this->assertEquals(-15, $frame->layout_config['slots'][0]['rotation']);
        $this->assertEquals(15, $frame->layout_config['slots'][1]['rotation']);

        // 3. Tampilan show menampilkan rotasi sudut
        $response = $this->actingAs($creator)->get(route('creator.frames.show', $frame));
        $response->assertOk();
        $response->assertSee('Frame Miring Artsy Modern');
        $response->assertSee('-15');
        $response->assertSee('15');
    }

    public function test_creator_can_update_frame_with_new_image_file(): void
    {
        Storage::fake('public');

        $creator = User::factory()->creator()->create();

        $frame = Frame::create([
            'creator_id' => $creator->id,
            'title' => 'Original Frame',
            'slug' => 'original-frame-'.uniqid(),
            'aspect_ratio' => '2:3',
            'overlay_path' => 'frames/old.png',
            'preview_path' => 'frames/old.png',
            'layout_config' => ['slots' => []],
            'slot_count' => 1,
            'price_points' => 0,
            'is_active' => true,
        ]);

        $updatePayload = [
            'title' => 'Updated Frame With New Image',
            'aspect_ratio' => '2:3',
            'price_points' => 5,
            'layout_config' => json_encode([
                'canvas' => ['width' => 800, 'height' => 1200, 'background_color' => '#ffffff'],
                'slots' => [
                    ['id' => 1, 'order' => 1, 'label' => 'Slot 1', 'x' => 50, 'y' => 100, 'width' => 700, 'height' => 450, 'rotation' => 0],
                ],
            ]),
            'overlay_image' => UploadedFile::fake()->image('new-frame.png', 800, 1200),
        ];

        $response = $this->actingAs($creator)->put(route('creator.frames.update', $frame), $updatePayload);
        $response->assertRedirect(route('creator.frames.show', $frame));
        $response->assertSessionHas('success');

        $frame->refresh();
        $this->assertEquals('Updated Frame With New Image', $frame->title);
        $this->assertNotEquals('frames/old.png', $frame->overlay_path);
        Storage::disk('public')->assertExists($frame->overlay_path);
    }

    public function test_creator_cannot_edit_another_creators_frame(): void
    {
        $creatorA = User::factory()->creator()->create();
        $creatorB = User::factory()->creator()->create();

        $frameA = Frame::create([
            'creator_id' => $creatorA->id,
            'title' => 'Frame Creator A',
            'slug' => 'frame-creator-a-'.uniqid(),
            'aspect_ratio' => '2:3',
            'overlay_path' => 'frames/test.png',
            'preview_path' => 'frames/test.png',
            'layout_config' => ['slots' => []],
            'slot_count' => 1,
            'price_points' => 0,
            'is_active' => true,
        ]);

        $response = $this->actingAs($creatorB)->get(route('creator.frames.edit', $frameA));
        $response->assertForbidden();

        $response = $this->actingAs($creatorB)->put(route('creator.frames.update', $frameA), [
            'title' => 'Hacked Frame',
            'aspect_ratio' => '2:3',
            'price_points' => 0,
            'layout_config' => json_encode(['slots' => []]),
        ]);
        $response->assertForbidden();
    }

    public function test_creator_can_view_own_draft_frame(): void
    {
        $creator = User::factory()->creator()->create();

        $draft = Frame::create([
            'creator_id' => $creator->id,
            'title' => 'Draft Frame Uji Coba',
            'slug' => 'draft-frame-'.uniqid(),
            'aspect_ratio' => '2:3',
            'overlay_path' => 'frames/test.png',
            'preview_path' => 'frames/test.png',
            'layout_config' => ['canvas' => ['width' => 800, 'height' => 1200], 'slots' => []],
            'slot_count' => 1,
            'price_points' => 0,
            'is_active' => false,
        ]);

        // Pemilik bisa melihat frame draft miliknya sendiri
        $response = $this->actingAs($creator)->get(route('creator.frames.show', $draft));
        $response->assertOk();
        $response->assertSee('Draft Frame Uji Coba');
        $response->assertSee('DRAF');
    }

    public function test_other_creator_cannot_view_draft_frame(): void
    {
        $creatorA = User::factory()->creator()->create();
        $creatorB = User::factory()->creator()->create();

        $draftFrame = Frame::create([
            'creator_id' => $creatorA->id,
            'title' => 'Private Draft Frame',
            'slug' => 'private-draft-'.uniqid(),
            'aspect_ratio' => '2:3',
            'overlay_path' => 'frames/test.png',
            'preview_path' => 'frames/test.png',
            'layout_config' => ['canvas' => ['width' => 800, 'height' => 1200], 'slots' => []],
            'slot_count' => 1,
            'price_points' => 0,
            'is_active' => false,
        ]);

        // Creator B tidak boleh melihat draft frame milik Creator A
        $response = $this->actingAs($creatorB)->get(route('creator.frames.show', $draftFrame));
        $response->assertNotFound();
    }

    public function test_superadmin_can_edit_any_frame(): void
    {
        $creator = User::factory()->creator()->create();
        $admin = User::factory()->superadmin()->create();

        $frame = Frame::create([
            'creator_id' => $creator->id,
            'title' => 'Creator Original Frame',
            'slug' => 'creator-original-frame-'.uniqid(),
            'aspect_ratio' => '2:3',
            'overlay_path' => 'frames/test.png',
            'preview_path' => 'frames/test.png',
            'layout_config' => ['slots' => []],
            'slot_count' => 1,
            'price_points' => 0,
            'is_active' => true,
        ]);

        $response = $this->actingAs($admin)->get(route('creator.frames.edit', $frame));
        $response->assertOk();

        $response = $this->actingAs($admin)->put(route('creator.frames.update', $frame), [
            'title' => 'Admin Updated Frame',
            'aspect_ratio' => '2:3',
            'price_points' => 0,
            'layout_config' => json_encode([
                'canvas' => ['width' => 800, 'height' => 1200],
                'slots' => [
                    ['id' => 1, 'order' => 1, 'label' => 'Slot 1', 'x' => 50, 'y' => 50, 'width' => 700, 'height' => 500, 'rotation' => 90],
                ],
            ]),
        ]);
        $response->assertRedirect(route('creator.frames.show', $frame));

        $frame->refresh();
        $this->assertEquals('Admin Updated Frame', $frame->title);
        $this->assertEquals(90, $frame->layout_config['slots'][0]['rotation']);
    }

    public function test_creator_can_access_select_ratio_and_create_with_selected_ratio(): void
    {
        $creator = User::factory()->creator()->create();

        // 1. Creator dapat mengakses halaman pilih ratio
        $response = $this->actingAs($creator)->get(route('creator.frames.select-ratio'));
        $response->assertOk();
        $response->assertSee('Pilih Format Rasio Bingkai Photobooth');
        $response->assertSee('2:3 Standar');
        $response->assertSee('1:3 Strip');
        $response->assertSee('1:1 Square');
        $response->assertSee('16:9 Lebar');

        // 2. Creator membuka create dengan parameter ratio=1:3
        $response = $this->actingAs($creator)->get(route('creator.frames.create', ['ratio' => '1:3']));
        $response->assertOk();
        $response->assertDontSee('Susunan Z-Index Frame &amp; Foto', false);
        $response->assertDontSee('Sudut Rotasi Slot');
        $response->assertDontSee('SLOT AKTIF');
    }

    public function test_creator_can_filter_frames_by_free_and_premium_in_database(): void
    {
        $creator = User::factory()->creator()->create();

        Frame::create([
            'creator_id' => $creator->id,
            'title' => 'Frame Gratis Kreator',
            'slug' => 'frame-gratis-'.uniqid(),
            'aspect_ratio' => '2:3',
            'overlay_path' => 'frames/free.png',
            'preview_path' => 'frames/free.png',
            'layout_config' => ['slots' => []],
            'slot_count' => 2,
            'price_points' => 0,
            'is_active' => true,
        ]);

        Frame::create([
            'creator_id' => $creator->id,
            'title' => 'Frame Eksklusif Berbayar',
            'slug' => 'frame-premium-'.uniqid(),
            'aspect_ratio' => '2:3',
            'overlay_path' => 'frames/premium.png',
            'preview_path' => 'frames/premium.png',
            'layout_config' => ['slots' => []],
            'slot_count' => 2,
            'price_points' => 25,
            'is_active' => true,
        ]);

        $freeRes = $this->actingAs($creator)->get(route('creator.frames.index', ['type' => 'free']));
        $freeRes->assertOk()
            ->assertSee('Frame Gratis Kreator')
            ->assertDontSee('Frame Eksklusif Berbayar');

        $premiumRes = $this->actingAs($creator)->get(route('creator.frames.index', ['type' => 'premium']));
        $premiumRes->assertOk()
            ->assertSee('Frame Eksklusif Berbayar')
            ->assertDontSee('Frame Gratis Kreator');
    }
}
