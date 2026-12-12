<?php

namespace Tests\Feature;

use App\Enums\RoleSlug;
use App\Models\Frame;
use App\Models\Role;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class FrameCatalogTest extends TestCase
{
    use RefreshDatabase;

    private User $user;

    private User $creator;

    protected function setUp(): void
    {
        parent::setUp();

        $userRole = Role::firstOrCreate(
            ['slug' => RoleSlug::User->value],
            ['name' => 'User', 'is_default' => true]
        );

        $creatorRole = Role::firstOrCreate(
            ['slug' => RoleSlug::Creator->value],
            ['name' => 'Creator', 'is_default' => false]
        );

        $this->user = User::factory()->create([
            'role_id' => $userRole->id,
            'is_active' => true,
        ]);

        $this->creator = User::factory()->create([
            'role_id' => $creatorRole->id,
            'is_active' => true,
        ]);
    }

    public function test_guest_is_redirected_to_login_when_accessing_catalog(): void
    {
        $response = $this->get(route('frames.index'));

        $response->assertRedirect(route('login'));
    }

    public function test_authenticated_user_can_view_frame_catalog(): void
    {
        $frame = Frame::create([
            'creator_id' => $this->creator->id,
            'title' => 'Vintage Sunset Duo',
            'slug' => 'vintage-sunset-duo',
            'aspect_ratio' => '2:3',
            'overlay_path' => 'frames/test-sunset.png',
            'preview_path' => 'frames/test-sunset.png',
            'layout_config' => ['slots' => [['x' => 10, 'y' => 10, 'width' => 100, 'height' => 100]]],
            'slot_count' => 1,
            'price_points' => 0,
            'is_active' => true,
        ]);

        $response = $this->actingAs($this->user)->get(route('frames.index'));

        $response->assertOk();
        $response->assertSee('Pilih Desain Frame untuk Sesi Photobooth');
        $response->assertSee('Vintage Sunset Duo');
    }

    public function test_frame_catalog_only_shows_active_frames(): void
    {
        $activeFrame = Frame::create([
            'creator_id' => $this->creator->id,
            'title' => 'Active Frame Visible',
            'slug' => 'active-frame-visible',
            'aspect_ratio' => '2:3',
            'overlay_path' => 'frames/active.png',
            'layout_config' => ['slots' => []],
            'slot_count' => 1,
            'price_points' => 0,
            'is_active' => true,
        ]);

        $draftFrame = Frame::create([
            'creator_id' => $this->creator->id,
            'title' => 'Draft Frame Hidden',
            'slug' => 'draft-frame-hidden',
            'aspect_ratio' => '2:3',
            'overlay_path' => 'frames/draft.png',
            'layout_config' => ['slots' => []],
            'slot_count' => 1,
            'price_points' => 0,
            'is_active' => false,
        ]);

        $response = $this->actingAs($this->user)->get(route('frames.index'));

        $response->assertOk();
        $response->assertSee('Active Frame Visible');
        $response->assertDontSee('Draft Frame Hidden');
    }

    public function test_user_dashboard_button_links_to_frame_catalog(): void
    {
        $response = $this->actingAs($this->user)->get(route('user.dashboard'));

        $response->assertOk();
        $response->assertSee(route('frames.index'));
        $response->assertSee('Buat Sesi Baru');
    }

    public function test_frame_catalog_renders_detail_button_and_modal(): void
    {
        $frame = Frame::create([
            'creator_id' => $this->creator->id,
            'title' => 'Vintage Sunset Duo with Detail',
            'slug' => 'vintage-sunset-duo-detail',
            'aspect_ratio' => '2:3',
            'overlay_path' => 'frames/test-sunset.png',
            'preview_path' => 'frames/test-sunset.png',
            'layout_config' => [
                'canvas' => ['width' => 800, 'height' => 1200],
                'slots' => [
                    ['order' => 1, 'label' => 'Kotak #1', 'x' => 10, 'y' => 10, 'width' => 300, 'height' => 400],
                    ['order' => 2, 'label' => 'Kotak #2', 'x' => 10, 'y' => 420, 'width' => 300, 'height' => 400],
                ],
            ],
            'slot_count' => 2,
            'price_points' => 0,
            'is_active' => true,
        ]);

        $response = $this->actingAs($this->user)->get(route('frames.index'));

        $response->assertOk();
        $response->assertSee('Detail');
        $response->assertSee('modal-frame-detail');
        $response->assertSee('openFrameDetailModal');
    }

    public function test_catalog_infinite_scroll_returns_next_page_cards_json(): void
    {
        for ($i = 1; $i <= 11; $i++) {
            Frame::create([
                'creator_id' => $this->creator->id,
                'title' => "Scroll Frame #{$i}",
                'slug' => "scroll-frame-{$i}",
                'aspect_ratio' => '2:3',
                'overlay_path' => "frames/scroll-{$i}.png",
                'layout_config' => ['slots' => [['order' => 1, 'x' => 10, 'y' => 10, 'width' => 100, 'height' => 100]]],
                'slot_count' => 1,
                'price_points' => 0,
                'is_active' => true,
            ]);
        }

        $response = $this->actingAs($this->user)
            ->getJson(route('frames.index', ['page' => 2, 'scroll' => 1]));

        $response->assertOk()
            ->assertJsonStructure(['html', 'has_more', 'next_page_url', 'current_page', 'last_page'])
            ->assertJsonPath('current_page', 2)
            ->assertJsonPath('has_more', false);

        $this->assertStringContainsString('Scroll Frame #', (string) $response->json('html'));
    }
}
