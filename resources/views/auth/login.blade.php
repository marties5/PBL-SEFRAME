@extends('layouts.guest')
@section('title', 'Login')
@section('content')
<div class="center-screen">
    <div class="auth-card">
        <div style="margin-bottom: 24px;">
            <div style="display:flex; align-items:center; gap:8px; margin-bottom:12px;">
                <svg width="20" height="20" viewBox="0 0 24 24" fill="none" xmlns="http://www.w3.org/2000/svg">
                    <path d="M3 5C3 3.89543 3.89543 3 5 3H11V21H5C3.89543 21 3 20.1046 3 19V5Z" stroke="#000000" stroke-width="1.75"/>
                    <path d="M13 3H19C20.1046 3 21 3.89543 21 5V19C21 20.1046 20.1046 21 19 21H13V3Z" stroke="#000000" stroke-width="1.75"/>
                    <circle cx="12" cy="12" r="3" fill="#000000"/>
                    <circle cx="12" cy="12" r="1.2" fill="#3cd9b3"/>
                </svg>
                <span class="label-caps" style="font-size:12px; color:var(--ink-muted);">AKSES SESI SEFRAME</span>
            </div>
            <h1 class="heading-md" style="margin-bottom:6px;">Sign In</h1>
            <p class="body-sm muted">Access your local documents, network graph, and spaces.</p>
        </div>

        @if (session('status'))
            <div class="status">{{ session('status') }}</div>
        @endif

        <form method="POST" action="{{ route('login') }}">
            @csrf

            <div style="margin-bottom: 18px;">
                <label for="email">Email</label>
                <input id="email" type="email" name="email" value="{{ old('email') }}" placeholder="name@domain.local" required autofocus>
                @error('email') <div class="error">{{ $message }}</div> @enderror
            </div>

            <div style="margin-bottom: 18px;">
                <div style="display:flex; justify-content:space-between; align-items:center;">
                    <label for="password" style="margin-bottom:0;">Password</label>
                    <a href="{{ route('password.request') }}" class="body-sm" style="color:var(--ink-muted);">Forgot?</a>
                </div>
                <input id="password" type="password" name="password" style="margin-top:6px;" required>
                @error('password') <div class="error">{{ $message }}</div> @enderror
            </div>

            <div style="margin-bottom: 24px;">
                <label style="display:flex; gap:8px; align-items:center; cursor:pointer; font-weight:400; font-size:14px;">
                    <input type="checkbox" name="remember" style="width:16px; height:16px; accent-color:var(--ink);"> Remember this device
                </label>
            </div>

            <button class="btn-primary" type="submit" style="width:100%;">Sign In to Workspace</button>
        </form>

        <div style="margin-top:28px; padding-top:20px; border-top:1px solid #f0f0f0; display:flex; justify-content:space-between; align-items:center; font-size:14px;">
            <span class="muted">No local keypair yet?</span>
            <a href="{{ route('register') }}" style="font-weight:500;">Create account</a>
        </div>
    </div>
</div>
@endsection