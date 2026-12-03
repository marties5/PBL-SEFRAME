<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Http\Requests\Auth\ResetPasswordRequest;
use App\Services\Auth\PasswordResetService;
use App\Services\Payment\AuditLogger;

class ResetPasswordController extends Controller
{
    public function create(PasswordResetService $service)
    {
        $user = $service->pendingUser();

        if (! $user) {
            return redirect()->route('password.request')
                ->withErrors(['email' => 'Sesi reset berakhir. Masukkan email kembali.']);
        }

        return view('auth.reset-password', ['email' => $user->email]);
    }

    public function store(ResetPasswordRequest $request, PasswordResetService $service, AuditLogger $audit)
    {
        $user = $service->pendingUser();

        if (! $user) {
            return redirect()->route('password.request')
                ->withErrors(['email' => 'Sesi reset berakhir. Masukkan email kembali.']);
        }

        $service->reset($user, $request->validated('password'));

        $audit->log($user, 'auth.password_reset_completed', $user);

        return redirect()->route('login')->with('status', 'Password berhasil diubah. Silakan login.');
    }
}
