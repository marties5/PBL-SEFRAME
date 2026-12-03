<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Http\Requests\Auth\ForgotPasswordRequest;
use App\Services\Auth\PasswordResetService;
use App\Services\Payment\AuditLogger;

class ForgotPasswordController extends Controller
{
    public function create()
    {
        return view('auth.forgot-password');
    }

    public function store(ForgotPasswordRequest $request, PasswordResetService $service, AuditLogger $audit)
    {
        $email = $request->validated('email');
        $service->start($email);

        $audit->log(null, 'auth.password_reset_requested', null, null, [
            'email' => $email,
        ]);

        return redirect()->route('password.reset');
    }
}
