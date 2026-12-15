<?php

namespace Tests\Feature;

use App\Models\Frame;
use App\Models\PhotoSession;
use App\Models\User;
use Database\Seeders\PermissionSeeder;
use Database\Seeders\RoleSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Route;
use Psr\Log\LoggerInterface;
use Tests\TestCase;

class AllPagesHealthAndErrorLoggingTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed(RoleSeeder::class);
        $this->seed(PermissionSeeder::class);
    }

    public function test_all_guest_pages_render_without_server_error(): void
    {
        $routes = [
            '/',
            '/login',
            '/register',
            '/creator/register',
            '/forgot-password',
            '/log-viewer',
            '/log-viewe',
            '/up',
        ];

        foreach ($routes as $uri) {
            $response = $this->get($uri);
            $this->assertLessThan(
                500,
                $response->getStatusCode(),
                "Guest route [{$uri}] returned HTTP {$response->getStatusCode()}"
            );
        }
    }

    public function test_all_user_pages_render_without_server_error(): void
    {
        $creator = User::factory()->creator()->create(['email' => 'creator-audit@gmail.com']);
        $user = User::factory()->create(['email' => 'user-audit@gmail.com']);

        $frame = $this->createFrame($creator, 'Audit Frame', 'audit-frame');

        $session = PhotoSession::create([
            'host_id' => $user->id,
            'frame_id' => $frame->id,
            'title' => 'Sesi Audit',
            'status' => 'waiting',
            'partner_name' => 'Menunggu Teman...',
            'duration_seconds' => 240,
            'unlock_cost' => 10,
            'is_paid' => false,
        ]);

        $this->actingAs($user)
            ->get('/dashboard')
            ->assertRedirect(route('user.dashboard'));

        $routes = [
            '/user/dashboard',
            '/frames',
            '/topup',
            '/user/sessions',
            "/user/sessions/{$session->uuid}",
            '/booth/room',
        ];

        foreach ($routes as $uri) {
            $response = $this->actingAs($user)->get($uri);
            $this->assertLessThan(
                500,
                $response->getStatusCode(),
                "User route [{$uri}] returned HTTP {$response->getStatusCode()}"
            );
        }

        $this->actingAs($user)
            ->get("/user/sessions/{$session->uuid}")
            ->assertOk()
            ->assertDontSee('STUDIO VAULT ONLINE')
            ->assertDontSee('Overview Bilik')
            ->assertDontSee('appMobileMenuBtn')
            ->assertSee('id="hostConfigSidebar" class="lg:col-span-5 space-y-4"', false)
            ->assertSee('id="studioMainColumn" class="lg:col-span-7 space-y-5"', false);

        // Guest / user undangan hanya melihat panel bilik kamera + hasil strip (berbeda dengan pemilik room)
        $invitedUser = User::factory()->create(['email' => 'invited-guest@gmail.com']);
        $this->actingAs($invitedUser)
            ->get("/user/sessions/{$session->uuid}")
            ->assertOk()
            ->assertSee('Mode Tamu Undangan')
            ->assertSee('id="sessionHeaderBar" class="hidden', false)
            ->assertSee('id="sessionStepperBar" class="hidden', false)
            ->assertSee('id="hostConfigSidebar" class="hidden"', false)
            ->assertSee('id="studioMainColumn" class="lg:col-span-12 max-w-4xl mx-auto w-full space-y-5"', false);
    }

    public function test_all_creator_pages_render_without_server_error(): void
    {
        $creator = User::factory()->creator()->create(['email' => 'creator-pages@gmail.com']);

        $frame = $this->createFrame($creator, 'Creator Audit Frame', 'creator-audit-frame');

        $this->actingAs($creator)
            ->get('/dashboard')
            ->assertRedirect(route('creator.dashboard'));

        $routes = [
            '/creator/dashboard',
            '/creator/frames',
            '/creator/frames/select-ratio',
            '/creator/frames/create?ratio=2:3',
            "/creator/frames/{$frame->id}",
            "/creator/frames/{$frame->id}/edit",
            '/creator/payouts',
        ];

        foreach ($routes as $uri) {
            $response = $this->actingAs($creator)->get($uri);
            $this->assertLessThan(
                500,
                $response->getStatusCode(),
                "Creator route [{$uri}] returned HTTP {$response->getStatusCode()}"
            );
        }
    }

    public function test_all_superadmin_pages_render_without_server_error(): void
    {
        $superadmin = User::factory()->superadmin()->create(['email' => 'superadmin-audit@gmail.com']);
        $targetUser = User::factory()->create(['email' => 'target-user@gmail.com']);

        $frame = $this->createFrame($superadmin, 'Admin Audit Frame', 'admin-audit-frame');

        $session = PhotoSession::create([
            'host_id' => $targetUser->id,
            'frame_id' => $frame->id,
            'title' => 'Sesi Admin Audit',
            'status' => 'waiting',
            'partner_name' => 'Menunggu Teman...',
            'duration_seconds' => 240,
            'unlock_cost' => 10,
            'is_paid' => false,
        ]);

        $this->actingAs($superadmin)
            ->get('/dashboard')
            ->assertRedirect(route('admin.dashboard'));

        $routes = [
            '/admin/dashboard',
            '/admin/users',
            '/admin/users/create',
            "/admin/users/{$targetUser->id}/edit",
            '/admin/sessions',
            "/admin/sessions/{$session->id}",
            '/admin/payments/settings',
            '/admin/payments/rates',
            '/admin/payments/promotions',
            '/admin/payments/topups',
            '/admin/payments/payouts',
            '/admin/payments/ledger',
            '/admin/logs',
        ];

        foreach ($routes as $uri) {
            $response = $this->actingAs($superadmin)->get($uri);
            $this->assertLessThan(
                500,
                $response->getStatusCode(),
                "Admin route [{$uri}] returned HTTP {$response->getStatusCode()}"
            );
        }
    }

    public function test_unhandled_server_errors_are_always_recorded_to_single_log_channel(): void
    {
        config(['logging.report_in_tests' => true]);

        $user = User::factory()->create(['email' => 'error-reporter@gmail.com']);

        Route::middleware('web')->get('/_audit/trigger-500', function (): never {
            throw new \RuntimeException('Simulated dashboard failure for log verification');
        })->name('audit.trigger-500');

        $singleLogger = \Mockery::mock(LoggerInterface::class);
        $singleLogger->shouldReceive('error')
            ->once()
            ->withArgs(function (string $message, array $context) use ($user): bool {
                return str_contains($message, '[APP ERROR] Simulated dashboard failure for log verification')
                    && ($context['user_id'] ?? null) === $user->id
                    && ($context['user_email'] ?? null) === 'error-reporter@gmail.com'
                    && ($context['route'] ?? null) === 'audit.trigger-500'
                    && ($context['exception'] ?? null) === \RuntimeException::class
                    && isset($context['ip'], $context['url'], $context['file'], $context['trace']);
            });

        Log::shouldReceive('shareContext')->zeroOrMoreTimes();
        Log::shouldReceive('channel')->with('single')->once()->andReturn($singleLogger);
        Log::shouldReceive('error')->zeroOrMoreTimes();

        $this->actingAs($user)
            ->get('/_audit/trigger-500')
            ->assertStatus(500);
    }

    public function test_cached_user_provider_works_with_database_cache_and_serializable_classes_disabled(): void
    {
        config([
            'cache.default' => 'database',
            'cache.serializable_classes' => false,
        ]);
        Cache::forgetDriver('database');

        $user = User::factory()->create(['email' => 'prod-cache-check@gmail.com']);
        $provider = Auth::guard('web')->getProvider();

        // Request 1: tulis user ke database cache
        $first = $provider->retrieveById($user->id);
        $this->assertInstanceOf(User::class, $first);
        $this->assertSame('user.dashboard', $first->dashboardRoute());

        // Request 2: baca & unserialize dari database cache (tanpa mengizinkan unserialize class)
        $second = $provider->retrieveById($user->id);
        $this->assertInstanceOf(User::class, $second);
        $this->assertSame($user->id, $second->id);
        $this->assertSame('user.dashboard', $second->dashboardRoute());

        $this->actingAs($second)
            ->get('/dashboard')
            ->assertRedirect(route('user.dashboard'));
    }

    private function createFrame(User $creator, string $title, string $slug): Frame
    {
        return Frame::create([
            'creator_id' => $creator->id,
            'title' => $title,
            'slug' => $slug,
            'aspect_ratio' => '2:3',
            'overlay_path' => "frames/{$slug}.png",
            'layout_config' => [
                'canvas_width' => 1200,
                'canvas_height' => 1800,
                'slots' => [
                    ['x' => 100, 'y' => 100, 'width' => 1000, 'height' => 700, 'rotation' => 0],
                    ['x' => 100, 'y' => 900, 'width' => 1000, 'height' => 700, 'rotation' => 0],
                ],
            ],
            'slot_count' => 2,
            'price_points' => 10,
            'is_active' => true,
        ]);
    }
}
