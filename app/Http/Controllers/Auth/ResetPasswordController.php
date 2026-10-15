<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Http\Requests\Auth\ResetPasswordRequest;
use App\Services\Auth\PasswordResetService;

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

    public function store(ResetPasswordRequest $request, PasswordResetService $service)
    {
        $user = $service->pendingUser();

        if (! $user) {
            return redirect()->route('password.request')
                ->withErrors(['email' => 'Sesi reset berakhir. Masukkan email kembali.']);
        }

        $service->reset($user, $request->validated('password'));

        return redirect()->route('login')->with('status', 'Password berhasil diubah. Silakan login.');
    }
}
