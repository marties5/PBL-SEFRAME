@extends('layouts.guest')
@section('title', 'Perbarui Password')

@section('content')
<div class="auth-wrapper">
    <div class="auth-card">
        <div class="mb-6">
            <span class="badge-mono mb-2">PEMBARUAN KREDENSIAL</span>
            <h1 class="font-sans font-medium text-2xl sm:text-3xl text-black tracking-tight mb-1.5 mt-2">
                Password Baru
            </h1>
            <p class="text-xs sm:text-sm font-light text-neutral-600">
                Atur kata sandi baru untuk akun <strong class="text-black font-medium">{{ $email }}</strong>.
            </p>
        </div>

        <form method="POST" action="{{ route('password.update') }}">
            @csrf

            <input type="hidden" name="token" value="{{ $token }}">
            <input type="hidden" name="email" value="{{ $email }}">

            <div class="form-group">
                <label for="password" class="form-label">Password Baru</label>
                <input id="password" type="password" name="password" placeholder="••••••••" class="form-input" required autofocus>
                @error('password') <div class="form-error">{{ $message }}</div> @enderror
            </div>

            <div class="form-group">
                <label for="password_confirmation" class="form-label">Konfirmasi Password Baru</label>
                <input id="password_confirmation" type="password" name="password_confirmation" placeholder="••••••••" class="form-input" required>
            </div>

            <button type="submit" class="btn-primary w-full h-11 text-sm">
                Simpan &amp; Perbarui Password
            </button>
        </form>
    </div>
</div>
@endsection