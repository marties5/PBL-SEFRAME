<?php

namespace App\Http\Controllers\Creator;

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
        return view('creator.auth.register');
    }

    public function store(RegisterRequest $request, RegisterService $service, AuditLogger $audit): RedirectResponse
    {
        $data = $request->validated();
        $data['role'] = 'creator';

        $user = $service->register($data);

        Auth::login($user);
        $request->session()->regenerate();

        $audit->log($user, 'auth.registered', $user, null, [
            'role' => 'creator',
            'method' => 'creator_portal',
        ]);

        return redirect()->route('dashboard');
    }
}
