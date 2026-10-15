@extends('layouts.guest')
@section('title', 'Masuk ke SEFRAME')

@section('content')
<div class="auth-wrapper">
    <div class="auth-card">
        <!-- Brand / Header -->
        <div class="mb-6">
            <div class="flex items-center gap-2 mb-3">
                <svg class="w-5 h-5 flex-shrink-0" viewBox="0 0 24 24" fill="none" xmlns="http://www.w3.org/2000/svg">
                    <path d="M3 5C3 3.89543 3.89543 3 5 3H11V21H5C3.89543 21 3 20.1046 3 19V5Z" stroke="#000000" stroke-width="1.75"/>
                    <path d="M13 3H19C20.1046 3 21 3.89543 21 5V19C21 20.1046 20.1046 21 19 21H13V3Z" stroke="#000000" stroke-width="1.75"/>
                    <circle cx="12" cy="12" r="3" fill="#000000"/>
                    <circle cx="12" cy="12" r="1.2" fill="#3cd9b3"/>
                </svg>
                <span class="badge-mint">AKSES BILIK SEFRAME</span>
            </div>
            <h1 class="font-sans font-medium text-2xl sm:text-3xl text-black tracking-tight mb-1.5">
                Masuk ke Akun
            </h1>
            <p class="text-xs sm:text-sm font-light text-neutral-600">
                Akses bilik photobooth online, koleksi strip foto, dan riwayat sesi.
            </p>
        </div>

        @if (session('status'))
            <div class="form-status">
                <span class="w-2 h-2 rounded-full bg-emerald-500 flex-shrink-0"></span>
                <span>{{ session('status') }}</span>
            </div>
        @endif

        <form method="POST" action="{{ route('login') }}">
            @csrf

            <!-- Email -->
            <div class="form-group">
                <label for="email" class="form-label">Alamat Email</label>
                <input id="email" type="email" name="email" value="{{ old('email') }}" placeholder="nama@email.com" class="form-input" required autofocus>
                @error('email') <div class="form-error">{{ $message }}</div> @enderror
            </div>

            <!-- Password -->
            <div class="form-group">
                <div class="flex items-center justify-between mb-1.5">
                    <label for="password" class="form-label mb-0">Password</label>
                    <a href="{{ route('password.request') }}" class="text-xs font-mono text-neutral-500 hover:text-black transition">Lupa password?</a>
                </div>
                <input id="password" type="password" name="password" placeholder="••••••••" class="form-input" required>
                @error('password') <div class="form-error">{{ $message }}</div> @enderror
            </div>

            <!-- Remember Me -->
            <div class="flex items-center mb-6">
                <label class="flex items-center gap-2 cursor-pointer text-xs text-neutral-700 select-none">
                    <input type="checkbox" name="remember" class="w-4 h-4 accent-black rounded-none cursor-pointer">
                    <span>Ingat saya di perangkat ini</span>
                </label>
            </div>

            <button type="submit" class="btn-primary w-full h-11 text-sm">
                Masuk ke Bilik Foto
            </button>
        </form>

        <!-- Footer link -->
        <div class="mt-6 pt-5 border-t border-neutral-200 flex items-center justify-between text-xs">
            <span class="text-neutral-500">Belum punya akun?</span>
            <a href="{{ route('register') }}" class="font-semibold text-black underline hover:text-neutral-700 transition">Daftar sekarang &rarr;</a>
        </div>
    </div>
</div>
@endsection