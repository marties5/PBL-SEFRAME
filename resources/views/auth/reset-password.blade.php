@extends('layouts.guest')
@section('title', 'Perbarui Password')

@section('content')
<div class="auth-wrapper">
    <div class="auth-card">
        <div class="mb-6">
            <x-badge class="mb-2">PEMBARUAN KREDENSIAL</x-badge>
            <h1 class="font-sans font-medium text-2xl sm:text-3xl text-black tracking-tight mb-1.5 mt-2">
                Password Baru
            </h1>
            <p class="text-xs sm:text-sm font-light text-neutral-600">
                Atur kata sandi baru untuk akun <strong class="text-black font-medium">{{ $email }}</strong>.
            </p>
        </div>

        <form method="POST" action="{{ route('password.update') }}">
            @csrf

            <div class="form-group">
                <label for="password" class="form-label">Password Baru</label>
                <input id="password" type="password" name="password" placeholder="••••••••" class="form-input" required autofocus autocomplete="new-password">
                @error('password') <div class="form-error">{{ $message }}</div> @enderror
            </div>

            <div class="form-group">
                <label for="password_confirmation" class="form-label">Ulangi Password Baru</label>
                <input id="password_confirmation" type="password" name="password_confirmation" placeholder="••••••••" class="form-input" required autocomplete="new-password">
            </div>

            <x-button class="w-full h-11 text-sm" type="submit">
                Simpan &amp; Perbarui Password
            </x-button>
        </form>

        <div class="mt-6 pt-5 border-t border-neutral-200 text-center text-xs">
            <a href="{{ route('password.request') }}" class="font-mono text-neutral-600 hover:text-black transition">
                &larr; Ganti Email
            </a>
        </div>
    </div>
</div>
@endsection