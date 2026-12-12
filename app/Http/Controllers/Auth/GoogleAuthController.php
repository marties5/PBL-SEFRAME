<?php

namespace App\Http\Controllers\Auth;

use App\Enums\RoleSlug;
use App\Http\Controllers\Controller;
use App\Models\Role;
use App\Models\User;
use App\Rules\AllowedEmailDomain;
use App\Services\Payment\AuditLogger;
use App\Services\Payment\TrialTokenGrant;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Str;
use Laravel\Socialite\Facades\Socialite;
use Symfony\Component\HttpFoundation\RedirectResponse as SymfonyRedirectResponse;
use Throwable;

class GoogleAuthController extends Controller
{
    /**
     * Arahkan pengguna ke halaman autentikasi OAuth Google.
     */
    public function redirect(Request $request): SymfonyRedirectResponse
    {
        $role = $request->query('role', RoleSlug::User->value);
        if (in_array($role, [RoleSlug::User->value, RoleSlug::Creator->value], true)) {
            $request->session()->put('oauth_google_role', $role);
        }

        return Socialite::driver('google')->redirect();
    }

    /**
     * Tangani callback dari Google OAuth dan masuk/daftarkan pengguna.
     */
    public function callback(Request $request, AuditLogger $audit): RedirectResponse
    {
        try {
            $googleUser = Socialite::driver('google')->user();
        } catch (Throwable) {
            $audit->log(null, 'auth.google_failed', null, null, ['reason' => 'oauth_callback_exception']);

            return redirect()->route('login')->withErrors([
                'email' => 'Gagal mengautentikasi dengan Google. Silakan coba lagi.',
            ]);
        }

        $email = $googleUser->getEmail();
        $googleId = (string) $googleUser->getId();

        if (! $email || $googleId === '' || ! AllowedEmailDomain::isAllowed($email)) {
            $audit->log(null, 'auth.google_failed', null, null, ['reason' => 'rejected_email']);

            return redirect()->route('login')->withErrors([
                'email' => 'Gagal mengautentikasi dengan Google. Silakan coba lagi.',
            ]);
        }

        $user = User::where('google_id', $googleId)
            ->orWhere('email', $email)
            ->first();

        $requestedRole = $request->session()->pull('oauth_google_role', RoleSlug::User->value);
        if (! in_array($requestedRole, [RoleSlug::User->value, RoleSlug::Creator->value], true)) {
            $requestedRole = RoleSlug::User->value;
        }

        $wasCreated = false;

        if ($user) {
            $updates = [];

            if (! $user->google_id) {
                $updates['google_id'] = $googleId;
            }

            if ($googleUser->getAvatar() && $user->avatar !== $googleUser->getAvatar()) {
                $updates['avatar'] = $googleUser->getAvatar();
            }

            if ($updates !== []) {
                $user->update($updates);
            }
        } else {
            $roleId = Role::idOf($requestedRole);
            if ($roleId === 0) {
                $roleId = Role::firstOrCreate(
                    ['slug' => $requestedRole],
                    ['name' => ucfirst($requestedRole)]
                )->id;
            }

            $user = User::create([
                'role_id' => $roleId,
                'name' => $googleUser->getName() ?: Str::before($email, '@'),
                'email' => $email,
                'google_id' => $googleId,
                'avatar' => $googleUser->getAvatar(),
                'password' => Str::random(32),
                'is_active' => true,
            ]);

            $wasCreated = true;

            app(TrialTokenGrant::class)->grant($user);
        }

        if (! $user->is_active) {
            $audit->log($user, 'auth.google_blocked_inactive', $user);

            return redirect()->route('login')->withErrors([
                'email' => 'Email atau password salah, atau akun tidak aktif.',
            ]);
        }

        Auth::login($user, true);
        $request->session()->regenerate();
        $request->session()->put('login_at', now()->timestamp);

        $audit->log($user, $wasCreated ? 'auth.google_registered' : 'auth.google_login', $user, null, [
            'role' => $user->role?->slug ?? $requestedRole,
        ]);

        return redirect()->intended(route('dashboard'));
    }
}
