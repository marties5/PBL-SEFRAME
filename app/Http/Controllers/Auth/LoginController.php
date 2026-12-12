<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Http\Requests\Auth\LoginRequest;
use App\Rules\AllowedEmailDomain;
use App\Services\Payment\AuditLogger;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Validation\ValidationException;

class LoginController extends Controller
{
    public function create()
    {
        return view('auth.login');
    }

    public function store(LoginRequest $request, AuditLogger $audit)
    {
        $credentials = $request->only('email', 'password') + ['is_active' => true];

        if (! AllowedEmailDomain::isAllowed((string) $request->input('email')) || ! Auth::attempt($credentials, $request->boolean('remember'))) {
            $audit->log(null, 'auth.login_failed', null, null, [
                'email' => (string) $request->input('email'),
            ]);

            throw ValidationException::withMessages([
                'email' => 'Email atau password salah, atau akun tidak aktif.',
            ]);
        }

        $request->session()->regenerate();
        $request->session()->put('login_at', now()->timestamp);

        $audit->log(Auth::user(), 'auth.login_succeeded', Auth::user(), null, [
            'remember' => $request->boolean('remember'),
        ]);

        return redirect()->route('dashboard');
    }

    public function destroy(Request $request, AuditLogger $audit)
    {
        $actor = $request->user();
        if ($actor) {
            $audit->log($actor, 'auth.logged_out', $actor);
        }

        Auth::logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect()->route('login');
    }
}
