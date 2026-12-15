<?php

namespace Tests\Feature;

use App\Models\User;
use Database\Seeders\PermissionSeeder;
use Database\Seeders\RoleSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Socialite\Facades\Socialite;
use Laravel\Socialite\Two\User as SocialiteUser;
use RuntimeException;
use Tests\TestCase;

class AuthFlowTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(RoleSeeder::class);
        $this->seed(PermissionSeeder::class);
    }

    public function test_register_as_creator_redirects_to_creator_dashboard(): void
    {
        $this->post('/register', [
            'name' => 'Budi', 'email' => 'budi@example.com',
            'password' => 'password123', 'password_confirmation' => 'password123',
            'role' => 'creator',
        ])->assertRedirect('/dashboard');

        $this->assertTrue(User::where('email', 'budi@example.com')->first()->hasRole('creator'));
        $this->get('/dashboard')->assertRedirect('/creator/dashboard');
    }

    public function test_default_register_page_is_for_user_and_defaults_to_user_role(): void
    {
        $this->get('/register')
            ->assertOk()
            ->assertSee('Buat Akun Pengguna')
            ->assertSee('REGISTRASI PENGGUNA')
            ->assertSee(route('creator.register'));

        $this->post('/register', [
            'name' => 'User Biasa',
            'email' => 'userbiasa@example.com',
            'password' => 'password123',
            'password_confirmation' => 'password123',
        ])->assertRedirect('/dashboard');

        $user = User::where('email', 'userbiasa@example.com')->firstOrFail();
        $this->assertTrue($user->hasRole('user'));
        $this->actingAs($user)->get('/dashboard')->assertRedirect('/user/dashboard');
    }

    public function test_creator_register_page_is_for_creator_and_defaults_to_creator_role(): void
    {
        $this->get('/creator/register')
            ->assertOk()
            ->assertSee('Daftar Sebagai Creator')
            ->assertSee('STUDIO KREATOR FRAME')
            ->assertSee(route('register'));

        $this->post('/creator/register', [
            'name' => 'Studio Kreator',
            'email' => 'studiokreator@example.com',
            'password' => 'password123',
            'password_confirmation' => 'password123',
        ])->assertRedirect('/dashboard');

        $creator = User::where('email', 'studiokreator@example.com')->firstOrFail();
        $this->assertTrue($creator->hasRole('creator'));
        $this->actingAs($creator)->get('/dashboard')->assertRedirect('/creator/dashboard');
    }

    public function test_home_page_contains_buttons_to_creator_register(): void
    {
        $this->get('/')
            ->assertOk()
            ->assertSee(route('creator.register'))
            ->assertSee('Gabung Creator');
    }

    public function test_cannot_register_as_superadmin(): void
    {
        $this->post('/register', [
            'name' => 'Hacker', 'email' => 'h@example.com',
            'password' => 'password123', 'password_confirmation' => 'password123',
            'role' => 'superadmin',
        ])->assertSessionHasErrors('role');
    }

    public function test_user_cannot_open_admin_page(): void
    {
        $user = User::factory()->create();

        $this->actingAs($user)->get('/admin/dashboard')->assertForbidden();
    }

    public function test_forgot_password_flow(): void
    {
        $user = User::factory()->create(['email' => 'lupa@gmail.com']);

        $this->post('/forgot-password', ['email' => 'lupa@gmail.com'])
            ->assertRedirect('/reset-password');

        $this->get('/reset-password')
            ->assertOk()
            ->assertSee('lupa@gmail.com')
            ->assertSee('Ulangi Password Baru');

        $this->post('/reset-password', [
            'password' => 'passwordbaru1', 'password_confirmation' => 'passwordbaru1',
        ])->assertRedirect('/login');

        $this->post('/login', ['email' => 'lupa@gmail.com', 'password' => 'passwordbaru1'])
            ->assertRedirect('/dashboard');
    }

    public function test_reset_password_requires_matching_confirmation(): void
    {
        $user = User::factory()->create(['email' => 'beda@gmail.com']);
        $oldHash = $user->password;

        $this->post('/forgot-password', ['email' => 'beda@gmail.com']);

        $this->from('/reset-password')
            ->post('/reset-password', [
                'password' => 'passwordbaru1', 'password_confirmation' => 'passwordlain1',
            ])
            ->assertRedirect('/reset-password')
            ->assertSessionHasErrors('password');

        $this->assertSame($oldHash, $user->fresh()->password);
    }

    public function test_reset_page_without_email_step_redirects_back_to_forgot_password(): void
    {
        $this->get('/reset-password')->assertRedirect('/forgot-password');

        $this->post('/reset-password', [
            'password' => 'passwordbaru1', 'password_confirmation' => 'passwordbaru1',
        ])->assertRedirect('/forgot-password');
    }

    public function test_forgot_password_rejects_unknown_disallowed_domain_and_superadmin_emails_without_detail(): void
    {
        User::factory()->create(['email' => 'luar@example.com']);
        User::factory()->superadmin()->create(['email' => 'root@gmail.com']);

        foreach (['tidakada@gmail.com', 'luar@example.com', 'root@gmail.com'] as $email) {
            $this->post('/forgot-password', ['email' => $email])
                ->assertSessionHasErrors(['email' => 'Permintaan tidak dapat diproses.']);
        }

        $this->get('/reset-password')->assertRedirect('/forgot-password');
    }

    public function test_google_login_redirects_and_creates_new_user_and_logs_out(): void
    {
        Socialite::fake('google', (new SocialiteUser)->map([
            'id' => 'google-12345',
            'name' => 'Rina Google',
            'email' => 'rina.google@example.com',
            'avatar' => 'https://example.com/avatar.png',
        ]));

        $this->get('/auth/google/redirect')->assertRedirect();

        $this->get('/auth/google/callback')
            ->assertRedirect('/dashboard');

        $user = User::where('email', 'rina.google@example.com')->firstOrFail();
        $this->assertSame('google-12345', $user->google_id);
        $this->assertSame('https://example.com/avatar.png', $user->avatar);
        $this->assertTrue($user->hasRole('user'));
        $this->assertNotNull($user->wallet);
        $this->assertAuthenticatedAs($user);

        // Logout flow
        $this->post('/logout')
            ->assertRedirect('/login');

        $this->assertGuest();
    }

    public function test_google_login_as_creator_registers_creator_role(): void
    {
        Socialite::fake('google', (new SocialiteUser)->map([
            'id' => 'google-creator-99',
            'name' => 'Kreator Google',
            'email' => 'kreator.google@example.com',
            'avatar' => 'https://example.com/creator.png',
        ]));

        $this->get('/auth/google/redirect?role=creator')->assertRedirect();

        $this->get('/auth/google/callback')
            ->assertRedirect('/dashboard');

        $creator = User::where('email', 'kreator.google@example.com')->firstOrFail();
        $this->assertTrue($creator->hasRole('creator'));
        $this->assertAuthenticatedAs($creator);
    }

    public function test_google_login_links_existing_user_by_email(): void
    {
        $existingUser = User::factory()->create([
            'email' => 'existing@example.com',
            'google_id' => null,
        ]);

        Socialite::fake('google', (new SocialiteUser)->map([
            'id' => 'google-linked-777',
            'name' => 'Existing User',
            'email' => 'existing@example.com',
            'avatar' => 'https://example.com/linked.png',
        ]));

        $this->get('/auth/google/callback')
            ->assertRedirect('/dashboard');

        $existingUser->refresh();
        $this->assertSame('google-linked-777', $existingUser->google_id);
        $this->assertSame('https://example.com/linked.png', $existingUser->avatar);
        $this->assertAuthenticatedAs($existingUser);
    }

    public function test_google_login_rejects_inactive_user(): void
    {
        User::factory()->inactive()->create([
            'email' => 'nonaktif@example.com',
            'google_id' => 'google-inactive-1',
        ]);

        Socialite::fake('google', (new SocialiteUser)->map([
            'id' => 'google-inactive-1',
            'name' => 'Inactive User',
            'email' => 'nonaktif@example.com',
        ]));

        $this->get('/auth/google/callback')
            ->assertRedirect('/login')
            ->assertSessionHasErrors('email');

        $this->assertGuest();
    }

    public function test_google_login_handles_provider_exception_gracefully(): void
    {
        Socialite::fake('google', function () {
            throw new RuntimeException('OAuth state mismatch');
        });

        $this->get('/auth/google/callback')
            ->assertRedirect('/login')
            ->assertSessionHasErrors('email');

        $this->assertGuest();
    }
}
