@extends('layouts.guest')
@section('title', 'Reset Password')
@section('content')
<div class="center-screen">
    <div class="auth-card">
        <div style="margin-bottom: 24px;">
            <span class="label-caps" style="font-size:12px; color:var(--ink-muted);">KEY UPDATE</span>
            <h1 class="heading-md" style="margin-top:6px; margin-bottom:6px;">New Password</h1>
            <p class="body-sm muted">Setting new credentials for <strong style="color:var(--ink);">{{ $email }}</strong></p>
        </div>

        <form method="POST" action="{{ route('password.update') }}">
            @csrf

            <input type="hidden" name="token" value="{{ $token }}">
            <input type="hidden" name="email" value="{{ $email }}">

            <div style="margin-bottom: 16px;">
                <label for="password">New Password</label>
                <input id="password" type="password" name="password" required autofocus>
                @error('password') <div class="error">{{ $message }}</div> @enderror
            </div>

            <div style="margin-bottom: 24px;">
                <label for="password_confirmation">Confirm Password</label>
                <input id="password_confirmation" type="password" name="password_confirmation" required>
            </div>

            <button class="btn-primary" type="submit" style="width:100%;">Save Password</button>
        </form>
    </div>
</div>
@endsection