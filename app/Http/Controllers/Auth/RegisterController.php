<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Http\Requests\Auth\RegisterRequest;
use App\Services\Auth\RegisterService;
use App\Services\Payment\AuditLogger;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\Auth;
use Illuminate\View\View;

class RegisterController extends Controller
{
    public function create(): View
    {
        return view('auth.register', ['roles' => config('auth_flow.registrable_roles')]);
    }

    public function store(RegisterRequest $request, RegisterService $service, AuditLogger $audit): RedirectResponse
    {
        $user = $service->register($request->validated());

        Auth::login($user);
        $request->session()->regenerate();

        $audit->log($user, 'auth.registered', $user, null, [
            'role' => $user->role?->slug ?? 'user',
            'method' => 'email',
        ]);

        return redirect()->route('dashboard');
    }
}
