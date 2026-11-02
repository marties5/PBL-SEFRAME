<?php

namespace Tests\Feature;

use App\Models\Frame;
use App\Models\User;
use Database\Seeders\PermissionSeeder;
use Database\Seeders\RoleSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class FrameSearchFilterTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(RoleSeeder::class);
        $this->seed(PermissionSeeder::class);
    }

    public function test_catalog_search_matches_title_description_and_creator_name(): void
    {
        $user = User::factory()->create();
        $creator = User::factory()->creator()->create(['name' => 'Ayu Frame']);
        $otherCreator = User::factory()->creator()->create(['name' => 'Budi Frame']);

        $this->createFrame($creator, ['title' => 'Neon Retro', 'description' => 'Bingkai malam']);
        $this->createFrame($creator, ['title' => 'Minimalis', 'description' => 'Sentuhan vintage']);
        $this->createFrame($otherCreator, ['title' => 'Ocean Blue']);

        $this->actingAs($user)
            ->get(route('frames.index', ['search' => 'Neon']))
            ->assertOk()
            ->assertSee('Neon Retro')
            ->assertDontSee('Ocean Blue');

        $this->actingAs($user)
            ->get(route('frames.index', ['search' => 'vintage']))
            ->assertOk()
            ->assertSee('Minimalis')
            ->assertDontSee('Neon Retro');

        $this->actingAs($user)
            ->get(route('frames.index', ['search' => 'Ayu Frame']))
            ->assertOk()
            ->assertSee('Neon Retro')
            ->assertSee('Minimalis')
            ->assertDontSee('Ocean Blue');
    }

    public function test_catalog_can_filter_by_initial_creator_and_last_editor(): void
    {
        $user = User::factory()->create();
        $creatorA = User::factory()->creator()->create(['name' => 'Creator Alpha']);
        $creatorB = User::factory()->creator()->create(['name' => 'Creator Beta']);
        $editor = User::factory()->superadmin()->create(['name' => 'Editor Admin']);

        $this->createFrame($creatorA, ['title' => 'Frame Alpha', 'updated_by' => $creatorA->id]);
        $this->createFrame($creatorB, ['title' => 'Frame Beta', 'updated_by' => $editor->id]);

        $this->actingAs($user)
            ->get(route('frames.index', ['creator' => $creatorA->id]))
            ->assertOk()
            ->assertSee('Frame Alpha')
            ->assertDontSee('Frame Beta');

        $this->actingAs($user)
            ->get(route('frames.index', ['creator' => $editor->id, 'creator_field' => 'updated']))
            ->assertOk()
            ->assertSee('Frame Beta')
            ->assertDontSee('Frame Alpha');

        $this->actingAs($user)
            ->get(route('frames.index', ['creator' => $editor->id, 'creator_field' => 'created']))
            ->assertOk()
            ->assertDontSee('Frame Beta')
            ->assertSee('Tidak Ada Frame yang Sesuai');
    }

    public function test_catalog_search_and_creator_filter_can_be_combined(): void
    {
        $user = User::factory()->create();
        $creatorA = User::factory()->creator()->create();
        $creatorB = User::factory()->creator()->create();

        $this->createFrame($creatorA, ['title' => 'Sunset Duo']);
        $this->createFrame($creatorA, ['title' => 'Ocean Duo']);
        $this->createFrame($creatorB, ['title' => 'Sunset Solo']);

        $this->actingAs($user)
            ->get(route('frames.index', ['search' => 'Sunset', 'creator' => $creatorA->id]))
            ->assertOk()
            ->assertSee('Sunset Duo')
            ->assertDontSee('Ocean Duo')
            ->assertDontSee('Sunset Solo');
    }

    public function test_catalog_creator_filter_is_ignored_when_no_creator_is_selected(): void
    {
        $user = User::factory()->create();
        $creatorA = User::factory()->creator()->create();
        $creatorB = User::factory()->creator()->create();

        $this->createFrame($creatorA, ['title' => 'Frame First']);
        $this->createFrame($creatorB, ['title' => 'Frame Second']);

        $this->actingAs($user)
            ->get(route('frames.index', ['creator_field' => 'updated']))
            ->assertOk()
            ->assertSee('Frame First')
            ->assertSee('Frame Second');
    }

    public function test_catalog_shows_empty_state_and_reset_restores_accessible_frames(): void
    {
        $user = User::factory()->create();
        $creator = User::factory()->creator()->create();
        $this->createFrame($creator, ['title' => 'Only Visible Frame']);

        $this->actingAs($user)
            ->get(route('frames.index', ['search' => 'tidak-ada-frame-ini']))
            ->assertOk()
            ->assertSee('Tidak Ada Frame yang Sesuai')
            ->assertSee('Reset Semua Filter');

        $this->actingAs($user)
            ->get(route('frames.index'))
            ->assertOk()
            ->assertSee('Only Visible Frame');
    }

    public function test_creator_management_filters_stay_within_creator_scope(): void
    {
        $creatorA = User::factory()->creator()->create();
        $creatorB = User::factory()->creator()->create();

        $this->createFrame($creatorA, ['title' => 'Owned Frame']);
        $this->createFrame($creatorB, ['title' => 'Hidden Frame']);

        $this->actingAs($creatorA)
            ->get(route('creator.frames.index', ['creator' => $creatorB->id]))
            ->assertOk()
            ->assertDontSee('Hidden Frame')
            ->assertSee('Tidak Ada Frame yang Sesuai');

        $this->actingAs($creatorA)
            ->get(route('creator.frames.index', ['search' => 'Hidden Frame']))
            ->assertOk()
            ->assertSee('Tidak Ada Frame yang Sesuai')
            ->assertViewHas('frames', fn ($frames) => $frames->total() === 0);

        $this->actingAs($creatorA)
            ->get(route('creator.frames.index', ['creator' => $creatorA->id]))
            ->assertOk()
            ->assertSee('Owned Frame')
            ->assertDontSee('Hidden Frame');
    }

    public function test_superadmin_can_filter_frames_across_creators(): void
    {
        $admin = User::factory()->superadmin()->create();
        $creatorA = User::factory()->creator()->create();
        $creatorB = User::factory()->creator()->create();

        $this->createFrame($creatorA, ['title' => 'Admin Filter Alpha']);
        $this->createFrame($creatorB, ['title' => 'Admin Filter Beta']);

        $this->actingAs($admin)
            ->get(route('creator.frames.index'))
            ->assertOk()
            ->assertSee('Admin Filter Alpha')
            ->assertSee('Admin Filter Beta');

        $this->actingAs($admin)
            ->get(route('creator.frames.index', ['creator' => $creatorA->id, 'creator_field' => 'created']))
            ->assertOk()
            ->assertSee('Admin Filter Alpha')
            ->assertDontSee('Admin Filter Beta');
    }

    public function test_creator_options_are_unique_and_keep_inactive_creator_data(): void
    {
        $admin = User::factory()->superadmin()->create();
        $creator = User::factory()->creator()->inactive()->create(['name' => 'Inactive Frame Maker']);
        $fallbackCreator = User::factory()->creator()->create(['name' => 'Fallback Frame Maker']);

        $this->createFrame($creator, ['title' => 'Inactive Creator Frame', 'updated_by' => $creator->id]);
        $this->createFrame($creator, ['title' => 'Inactive Creator Second Frame', 'updated_by' => $creator->id]);
        $this->createFrame($fallbackCreator, ['title' => 'Frame Without Updater', 'updated_by' => null]);

        $response = $this->actingAs($admin)->get(route('creator.frames.index'));

        $response->assertOk();
        $response->assertSee('Inactive Frame Maker (Nonaktif)');
        $response->assertViewHas('creators', function ($creators) use ($creator, $fallbackCreator) {
            return $creators->filter(fn ($option) => $option->id === $creator->id)->count() === 1
                && $creators->contains('id', $fallbackCreator->id);
        });
    }

    public function test_updating_frame_records_the_last_editor(): void
    {
        Storage::fake('public');

        $admin = User::factory()->superadmin()->create();
        $creator = User::factory()->creator()->create();
        $frame = $this->createFrame($creator, ['updated_by' => $creator->id]);

        $response = $this->actingAs($admin)->put(route('creator.frames.update', $frame), [
            'title' => 'Edited By Admin',
            'aspect_ratio' => '2:3',
            'price_points' => 0,
            'layout_config' => json_encode(['slots' => []]),
            'overlay_image' => UploadedFile::fake()->image('edited.png', 800, 1200),
        ]);

        $response->assertRedirect(route('creator.frames.show', $frame));

        $this->assertDatabaseHas('frames', [
            'id' => $frame->id,
            'updated_by' => $admin->id,
        ]);
    }

    /**
     * @param  array<string, mixed>  $attributes
     */
    private function createFrame(User $creator, array $attributes = []): Frame
    {
        return Frame::create(array_merge([
            'creator_id' => $creator->id,
            'updated_by' => $creator->id,
            'title' => 'Frame '.uniqid(),
            'slug' => 'frame-'.uniqid(),
            'description' => null,
            'aspect_ratio' => '2:3',
            'overlay_path' => 'frames/test.png',
            'preview_path' => 'frames/test.png',
            'layout_config' => ['slots' => []],
            'slot_count' => 1,
            'price_points' => 0,
            'is_active' => true,
        ], $attributes));
    }
}
