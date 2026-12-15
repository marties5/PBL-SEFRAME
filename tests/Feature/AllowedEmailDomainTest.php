<?php

namespace Tests\Feature;

use App\Enums\RoleSlug;
use App\Models\Role;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AllowedEmailDomainTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        Role::firstOrCreate(['slug' => RoleSlug::User->value], ['name' => 'User', 'is_default' => true]);
        Role::firstOrCreate(['slug' => RoleSlug::Creator->value], ['name' => 'Creator', 'is_default' => false]);
    }

    public function test_register_allows_gmail_and_mail_domains(): void
    {
        $this->post(route('register'), [
            'name' => 'User Gmail',
            'email' => 'user1@gmail.com',
            'password' => 'Password123!',
            'password_confirmation' => 'Password123!',
        ])->assertRedirect(route('dashboard'));

        $this->assertDatabaseHas('users', ['email' => 'user1@gmail.com']);

        auth()->logout();

        $this->post(route('register'), [
            'name' => 'User Mail',
            'email' => 'user2@MAIL.COM',
            'password' => 'Password123!',
            'password_confirmation' => 'Password123!',
        ])->assertRedirect(route('dashboard'));

        $this->assertDatabaseHas('users', ['email' => 'user2@MAIL.COM']);

        auth()->logout();

        $this->post(route('register'), [
            'name' => 'Creator Seframe',
            'email' => 'creator@seframe.id',
            'password' => 'Password123!',
            'password_confirmation' => 'Password123!',
        ])->assertRedirect(route('dashboard'));

        $this->assertDatabaseHas('users', ['email' => 'creator@seframe.id']);
    }

    public function test_register_rejects_disallowed_domains_without_leaking_rule(): void
    {
        foreach (['hacker@yahoo.com', 'fake@evil-gmail.com', 'test@gmail.com.evil.com', 'test@seframe.id.evil.com'] as $email) {
            $response = $this->from(route('register'))->post(route('register'), [
                'name' => 'Blocked User',
                'email' => $email,
                'password' => 'Password123!',
                'password_confirmation' => 'Password123!',
            ]);

            $response->assertRedirect(route('register'));
            $response->assertSessionHasErrors('email');

            $errorMessage = (string) session('errors')->first('email');
            $this->assertStringNotContainsStringIgnoringCase('gmail', $errorMessage);
            $this->assertStringNotContainsStringIgnoringCase('mail.com', $errorMessage);
            $this->assertDatabaseMissing('users', ['email' => $email]);
        }
    }

    public function test_login_rejects_disallowed_domain_with_generic_error(): void
    {
        $userRoleId = Role::where('slug', RoleSlug::User->value)->value('id');

        $allowedUser = User::factory()->create([
            'role_id' => $userRoleId,
            'email' => 'valid@gmail.com',
            'password' => 'Password123!',
            'is_active' => true,
        ]);

        $seframeUser = User::factory()->create([
            'role_id' => $userRoleId,
            'email' => 'creator@seframe.id',
            'password' => 'Password123!',
            'is_active' => true,
        ]);

        $blockedUser = User::factory()->create([
            'role_id' => $userRoleId,
            'email' => 'blocked@company.id',
            'password' => 'Password123!',
            'is_active' => true,
        ]);

        $blockedResponse = $this->from(route('login'))->post(route('login'), [
            'email' => $blockedUser->email,
            'password' => 'Password123!',
        ]);

        $blockedResponse->assertRedirect(route('login'));
        $blockedResponse->assertSessionHasErrors(['email' => 'Email atau password salah, atau akun tidak aktif.']);
        $this->assertGuest();

        $allowedResponse = $this->post(route('login'), [
            'email' => $allowedUser->email,
            'password' => 'Password123!',
        ]);

        $allowedResponse->assertRedirect(route('dashboard'));
        $this->assertAuthenticatedAs($allowedUser);

        auth()->logout();

        $this->post(route('login'), [
            'email' => $seframeUser->email,
            'password' => 'Password123!',
        ])->assertRedirect(route('dashboard'));
        $this->assertAuthenticatedAs($seframeUser);
    }
}
