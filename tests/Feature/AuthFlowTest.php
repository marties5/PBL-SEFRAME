<?php

namespace Tests\Feature;

use App\Models\User;
use Database\Seeders\PermissionSeeder;
use Database\Seeders\RoleSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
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
        $user = User::factory()->create(['email' => 'lupa@example.com']);

        $this->post('/forgot-password', ['email' => 'lupa@example.com'])
            ->assertRedirect('/reset-password');

        $this->post('/reset-password', [
            'password' => 'passwordbaru1', 'password_confirmation' => 'passwordbaru1',
        ])->assertRedirect('/login');

        $this->post('/login', ['email' => 'lupa@example.com', 'password' => 'passwordbaru1'])
            ->assertRedirect('/dashboard');
    }
}
