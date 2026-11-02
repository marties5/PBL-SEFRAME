@extends('layouts.guest')
@section('title', 'Daftar Akun Pengguna - SEFRAME')

@section('content')
<div class="auth-wrapper">
    <div class="auth-card max-w-lg">
        <!-- Header -->
        <div class="mb-6">
            <div class="flex items-center gap-2 mb-3">
                <svg class="w-5 h-5 flex-shrink-0" viewBox="0 0 24 24" fill="none" xmlns="http://www.w3.org/2000/svg">
                    <path d="M3 5C3 3.89543 3.89543 3 5 3H11V21H5C3.89543 21 3 20.1046 3 19V5Z" stroke="#000000" stroke-width="1.75"/>
                    <path d="M13 3H19C20.1046 3 21 3.89543 21 5V19C21 20.1046 20.1046 21 19 21H13V3Z" stroke="#000000" stroke-width="1.75"/>
                    <circle cx="12" cy="12" r="3" fill="#000000"/>
                    <circle cx="12" cy="12" r="1.2" fill="#3cd9b3"/>
                </svg>
                <x-badge variant="mint">REGISTRASI PENGGUNA</x-badge>
            </div>
            <h1 class="font-sans font-medium text-2xl sm:text-3xl text-black tracking-tight mb-1.5">
                Buat Akun Pengguna
            </h1>
            <p class="text-xs sm:text-sm font-light text-neutral-600">
                Mulai sesi photobooth online bareng pasangan atau sahabat walau terpisah jarak.
            </p>
        </div>

        <!-- Creator Switch Banner -->
        <div class="mb-6 p-3.5 bg-neutral-50 border border-black flex items-center justify-between gap-3 text-xs">
            <div class="flex items-center gap-2.5">
                <div class="w-8 h-8 rounded-full border border-black bg-white flex items-center justify-center flex-shrink-0 font-medium text-sm">
                    🎨
                </div>
                <div>
                    <span class="font-medium text-black">Ingin mendesain &amp; menjual frame?</span>
                    <p class="text-[11px] text-neutral-500 font-light">Daftar sebagai Creator untuk mempublikasikan karya bingkai fotomu.</p>
                </div>
            </div>
            <a href="{{ route('creator.register') }}" class="font-mono text-xs text-black underline font-semibold whitespace-nowrap hover:text-teal-700 transition">
                Daftar Creator &rarr;
            </a>
        </div>

        <form method="POST" action="{{ route('register') }}">
            @csrf

            <!-- Default Role: User -->
            <input type="hidden" name="role" value="user">

            <!-- Name -->
            <div class="form-group">
                <label for="name" class="form-label">Nama Lengkap</label>
                <input id="name" type="text" name="name" value="{{ old('name') }}" placeholder="Alex Mercer" class="form-input" required autofocus>
                @error('name') <div class="form-error">{{ $message }}</div> @enderror
            </div>

            <!-- Email -->
            <div class="form-group">
                <label for="email" class="form-label">Alamat Email</label>
                <input id="email" type="email" name="email" value="{{ old('email') }}" placeholder="alex@domain.local" class="form-input" required>
                @error('email') <div class="form-error">{{ $message }}</div> @enderror
            </div>

            <!-- Passwords Grid -->
            <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                <div class="form-group">
                    <label for="password" class="form-label">Password</label>
                    <input id="password" type="password" name="password" placeholder="••••••••" class="form-input" required>
                    @error('password') <div class="form-error">{{ $message }}</div> @enderror
                </div>

                <div class="form-group">
                    <label for="password_confirmation" class="form-label">Konfirmasi Password</label>
                    <input id="password_confirmation" type="password" name="password_confirmation" placeholder="••••••••" class="form-input" required>
                </div>
            </div>

            <x-button class="w-full h-11 text-sm mt-2" type="submit">
                Daftar Akun Pengguna &amp; Buka Bilik &rarr;
            </x-button>
        </form>

        <!-- Footer link -->
        <div class="mt-6 pt-5 border-t border-neutral-200 flex flex-col sm:flex-row items-center justify-between gap-2 text-xs">
            <span class="text-neutral-500">Sudah memiliki akun?</span>
            <div class="flex items-center gap-3">
                <a href="{{ route('login') }}" class="font-semibold text-black underline hover:text-neutral-700 transition">Masuk di sini &rarr;</a>
                <span class="text-neutral-300">|</span>
                <a href="{{ route('creator.register') }}" class="font-medium text-teal-800 hover:underline">Daftar Creator &rarr;</a>
            </div>
        </div>
    </div>
</div>
@endsection
