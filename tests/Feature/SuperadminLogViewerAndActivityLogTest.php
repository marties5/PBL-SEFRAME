<?php

namespace Tests\Feature;

use App\Models\AuditLog;
use App\Models\Frame;
use App\Models\PhotoSession;
use App\Models\Role;
use App\Models\User;
use App\Models\Wallet;
use Database\Seeders\PermissionSeeder;
use Database\Seeders\RoleSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class SuperadminLogViewerAndActivityLogTest extends TestCase
{
    use RefreshDatabase;

    private string $tempLogPath;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(RoleSeeder::class);
        $this->seed(PermissionSeeder::class);

        File::ensureDirectoryExists(storage_path('logs'));
        $this->tempLogPath = storage_path('logs'.DIRECTORY_SEPARATOR.'phpunit-superadmin-viewer.log');
    }

    protected function tearDown(): void
    {
        if (isset($this->tempLogPath) && is_file($this->tempLogPath)) {
            @unlink($this->tempLogPath);
        }

        parent::tearDown();
    }

    public function test_log_viewer_endpoints_are_strictly_locked_to_superadmin(): void
    {
        file_put_contents($this->tempLogPath, "[2026-12-03 10:00:00] testing.INFO: Boot check\n");

        // 1. Guest diarahkan ke halaman login
        $this->get(route('admin.logs.index'))->assertRedirect(route('login'));
        $this->get(route('admin.logs.download', ['file' => 'phpunit-superadmin-viewer.log']))->assertRedirect(route('login'));
        $this->delete(route('admin.logs.clear'), ['file' => 'phpunit-superadmin-viewer.log'])->assertRedirect(route('login'));

        // 2. Role User biasa ditolak (403 Forbidden) & tidak melihat menu Laravel Logs
        $regularUser = User::factory()->create();
        $this->actingAs($regularUser)->get(route('admin.logs.index'))->assertForbidden();
        $this->actingAs($regularUser)->get(route('admin.logs.download', ['file' => 'phpunit-superadmin-viewer.log']))->assertForbidden();
        $this->actingAs($regularUser)->delete(route('admin.logs.clear'), ['file' => 'phpunit-superadmin-viewer.log'])->assertForbidden();
        $this->actingAs($regularUser)->get(route('frames.index'))->assertOk()->assertDontSee(route('admin.logs.index'));

        // 3. Role Creator ditolak (403 Forbidden) & tidak melihat menu Laravel Logs
        $creator = User::factory()->creator()->create();
        $this->actingAs($creator)->get(route('admin.logs.index'))->assertForbidden();
        $this->actingAs($creator)->get(route('admin.logs.download', ['file' => 'phpunit-superadmin-viewer.log']))->assertForbidden();
        $this->actingAs($creator)->delete(route('admin.logs.clear'), ['file' => 'phpunit-superadmin-viewer.log'])->assertForbidden();
        $this->actingAs($creator)->get(route('frames.index'))->assertOk()->assertDontSee(route('admin.logs.index'));

        // 4. Role Superadmin diizinkan penuh (200 OK) & melihat menu Laravel Logs
        $superadmin = User::factory()->superadmin()->create();
        $this->actingAs($superadmin)
            ->get(route('admin.logs.index', ['file' => 'phpunit-superadmin-viewer.log']))
            ->assertOk()
            ->assertSee('System &amp; Activity Logs', false)
            ->assertSee('Boot check');
    }

    public function test_superadmin_can_filter_download_clear_logs_and_blocks_path_traversal(): void
    {
        $superadmin = User::factory()->superadmin()->create();

        $sampleLog = implode("\n", [
            '[2026-12-03 11:00:00] production.INFO: Regular info heartbeat',
            '[2026-12-03 11:05:00] production.ERROR: Database connection timeout',
            '#0 /var/www/html/app/Services/Test.php(42): PDO->__construct()',
            '[2026-12-03 11:10:00] production.WARNING: [AUDIT] auth.login_failed {"email":"intruder@example.test"}',
            '',
        ]);
        file_put_contents($this->tempLogPath, $sampleLog);

        // Filter khusus ERROR menampilkan baris ERROR beserta stack trace, dan menyembunyikan baris INFO biasa
        $this->actingAs($superadmin)
            ->get(route('admin.logs.index', [
                'file' => 'phpunit-superadmin-viewer.log',
                'level' => 'ERROR',
            ]))
            ->assertOk()
            ->assertSee('Database connection timeout')
            ->assertSee('PDO-&gt;__construct()', false)
            ->assertDontSee('Regular info heartbeat');

        // Proteksi Path Traversal wajib mengembalikan 404
        $this->actingAs($superadmin)->get(route('admin.logs.index', ['file' => '../../.env']))->assertNotFound();
        $this->actingAs($superadmin)->get(route('admin.logs.download', ['file' => '../../.env']))->assertNotFound();
        $this->actingAs($superadmin)->delete(route('admin.logs.clear'), ['file' => '../composer.json'])->assertNotFound();

        // Download berkas log valid & tercatat ke audit_logs
        $downloadResponse = $this->actingAs($superadmin)
            ->get(route('admin.logs.download', ['file' => 'phpunit-superadmin-viewer.log']));
        $downloadResponse->assertOk();
        $this->assertDatabaseHas('audit_logs', [
            'user_id' => $superadmin->id,
            'action' => 'system_log.downloaded',
        ]);

        // Clear berkas log valid mengosongkan isi file & mencatat system_log.cleared
        $this->actingAs($superadmin)
            ->delete(route('admin.logs.clear'), ['file' => 'phpunit-superadmin-viewer.log'])
            ->assertRedirect(route('admin.logs.index', ['file' => 'phpunit-superadmin-viewer.log']));

        $this->assertSame('', file_get_contents($this->tempLogPath));
        $this->assertDatabaseHas('audit_logs', [
            'user_id' => $superadmin->id,
            'action' => 'system_log.cleared',
        ]);
    }

    public function test_previously_unlogged_features_record_sanitized_activity_logs(): void
    {
        Storage::fake('public');
        config(['filesystems.frames_disk' => 'public']);

        // 1. Registrasi User baru, gagal login, berhasil login, dan logout
        $this->post('/register', [
            'name' => 'Budi Photobooth',
            'email' => 'budi@seframe.test',
            'password' => 'SecretPass123!',
            'password_confirmation' => 'SecretPass123!',
        ])->assertRedirect();

        $budi = User::where('email', 'budi@seframe.test')->firstOrFail();
        $this->assertDatabaseHas('audit_logs', [
            'user_id' => $budi->id,
            'action' => 'auth.registered',
        ]);

        $this->post(route('logout'))->assertRedirect(route('login'));
        $this->assertDatabaseHas('audit_logs', [
            'user_id' => $budi->id,
            'action' => 'auth.logged_out',
        ]);

        $this->post('/login', [
            'email' => 'budi@seframe.test',
            'password' => 'WrongPassword999',
        ]);
        $this->assertDatabaseHas('audit_logs', [
            'action' => 'auth.login_failed',
        ]);

        $this->post('/login', [
            'email' => 'budi@seframe.test',
            'password' => 'SecretPass123!',
        ])->assertRedirect(route('dashboard'));
        $this->assertDatabaseHas('audit_logs', [
            'user_id' => $budi->id,
            'action' => 'auth.login_succeeded',
        ]);

        // 2. Admin User Management (Create, Toggle Status, Delete)
        $superadmin = User::factory()->superadmin()->create();
        $userRoleId = Role::where('slug', 'user')->value('id');

        $this->actingAs($superadmin)->post(route('admin.users.store'), [
            'name' => 'Target Managed User',
            'email' => 'managed@seframe.test',
            'password' => 'ManagedPass123!',
            'password_confirmation' => 'ManagedPass123!',
            'role_id' => $userRoleId,
        ])->assertRedirect(route('admin.users.index'));

        $managedUser = User::where('email', 'managed@seframe.test')->firstOrFail();
        $this->assertDatabaseHas('audit_logs', [
            'user_id' => $superadmin->id,
            'action' => 'user.created',
            'auditable_id' => $managedUser->id,
        ]);

        // Pastikan password tidak pernah bocor ke kolom JSON audit_logs
        $rawJson = json_encode(AuditLog::all()->pluck('after')->all());
        $this->assertStringNotContainsString('ManagedPass123!', (string) $rawJson);
        $this->assertStringNotContainsString('SecretPass123!', (string) $rawJson);

        $this->actingAs($superadmin)
            ->patch(route('admin.users.toggle-status', $managedUser))
            ->assertRedirect();
        $this->assertDatabaseHas('audit_logs', [
            'user_id' => $superadmin->id,
            'action' => 'user.status_toggled',
            'auditable_id' => $managedUser->id,
        ]);

        $this->actingAs($superadmin)
            ->delete(route('admin.users.destroy', $managedUser))
            ->assertRedirect(route('admin.users.index'));
        $this->assertDatabaseHas('audit_logs', [
            'user_id' => $superadmin->id,
            'action' => 'user.deleted',
        ]);

        // 3. Creator Frame Studio (Create & Delete Frame)
        $creator = User::factory()->creator()->create();
        $layoutJson = json_encode([
            'canvas' => ['width' => 800, 'height' => 1200],
            'slots' => [
                ['order' => 1, 'x' => 50, 'y' => 50, 'width' => 700, 'height' => 500],
            ],
        ]);

        $this->actingAs($creator)->post(route('creator.frames.store'), [
            'title' => 'Retro Brutalist Strip',
            'description' => 'Frame uji audit log',
            'aspect_ratio' => '2:3',
            'price_points' => 2,
            'layout_config' => $layoutJson,
            'overlay_image' => UploadedFile::fake()->image('overlay.png', 800, 1200),
        ])->assertRedirect();

        $frame = Frame::where('creator_id', $creator->id)->firstOrFail();
        $this->assertDatabaseHas('audit_logs', [
            'user_id' => $creator->id,
            'action' => 'frame.created',
            'auditable_id' => $frame->id,
        ]);

        // 4. User Photo Session (Create, Stop, Delete)
        Wallet::updateOrCreate(['user_id' => $budi->id], ['token_balance' => 10]);

        $this->actingAs($budi)->post(route('user.sessions.store'), [
            'frame_id' => $frame->id,
            'title' => 'Sesi Audit Bersama',
        ])->assertRedirect();

        $photoSession = PhotoSession::where('host_id', $budi->id)->firstOrFail();
        $this->assertDatabaseHas('audit_logs', [
            'user_id' => $budi->id,
            'action' => 'photo_session.created',
            'auditable_id' => $photoSession->id,
        ]);

        $this->actingAs($budi)
            ->postJson(route('user.sessions.stop', $photoSession->uuid))
            ->assertOk();
        $this->assertDatabaseHas('audit_logs', [
            'user_id' => $budi->id,
            'action' => 'photo_session.stopped',
            'auditable_id' => $photoSession->id,
        ]);

        $this->actingAs($budi)
            ->delete(route('user.sessions.destroy', $photoSession))
            ->assertRedirect(route('user.dashboard'));
        $this->assertDatabaseHas('audit_logs', [
            'user_id' => $budi->id,
            'action' => 'photo_session.deleted',
        ]);

        // Hapus frame oleh creator setelah sesi selesai dihapus
        $this->actingAs($creator)
            ->delete(route('creator.frames.destroy', $frame))
            ->assertRedirect(route('creator.frames.index'));
        $this->assertDatabaseHas('audit_logs', [
            'user_id' => $creator->id,
            'action' => 'frame.deleted',
        ]);

        // 5. Superadmin dapat memfilter tab Activity & Audit Trail per modul
        $this->actingAs($superadmin)
            ->get(route('admin.logs.index', ['tab' => 'activity', 'module' => 'frame.']))
            ->assertOk()
            ->assertSee('frame.created')
            ->assertSee('frame.deleted')
            ->assertDontSee('auth.login_failed');
    }
}
