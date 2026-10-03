@extends('layouts.guest')
@section('title', 'Lupa Password')
@section('content')
<div class="center-screen">
    <div class="auth-card">
        <div style="margin-bottom: 24px;">
            <span class="label-caps" style="font-size:12px; color:var(--ink-muted);">KEY RECOVERY</span>
            <h1 class="heading-md" style="margin-top:6px; margin-bottom:6px;">Reset Password</h1>
            <p class="body-sm muted">Enter your account email to receive a password reset authorization link.</p>
        </div>

        @if (session('status'))
            <div class="status">{{ session('status') }}</div>
        @endif

        <form method="POST" action="{{ route('password.email') }}">
            @csrf

            <div style="margin-bottom: 20px;">
                <label for="email">Email</label>
                <input id="email" type="email" name="email" value="{{ old('email') }}" placeholder="name@domain.local" required autofocus>
                @error('email') <div class="error">{{ $message }}</div> @enderror
            </div>

            <button class="btn-primary" type="submit" style="width:100%;">Send Reset Link</button>
        </form>

        <div style="margin-top:28px; padding-top:20px; border-top:1px solid #f0f0f0; text-align:center; font-size:14px;">
            <a href="{{ route('login') }}" class="muted">&larr; Return to Sign In</a>
        </div>
    </div>
</div>
@endsection