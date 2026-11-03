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
        <div class="mb-7 p-4 bg-neutral-50 border border-black flex items-center justify-between gap-4 text-xs">
            <div class="flex items-center gap-3">
                <div class="w-8 h-8 rounded-full border border-black bg-white flex items-center justify-center flex-shrink-0 text-black">
                    <svg class="w-4 h-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.75" stroke-linecap="round" stroke-linejoin="round">
                        <circle cx="13.5" cy="6.5" r=".5" fill="currentColor"/>
                        <circle cx="17.5" cy="10.5" r=".5" fill="currentColor"/>
                        <circle cx="8.5" cy="7.5" r=".5" fill="currentColor"/>
                        <circle cx="6.5" cy="12.5" r=".5" fill="currentColor"/>
                        <path d="M12 2C6.5 2 2 6.5 2 12s4.5 10 10 10c.926 0 1.648-.746 1.648-1.688 0-.437-.18-.835-.437-1.125-.29-.289-.438-.652-.438-1.125a1.64 1.64 0 0 1 1.668-1.668h1.996c3.051 0 5.555-2.503 5.555-5.554C21.965 6.012 17.461 2 12 2z"/>
                    </svg>
                </div>
                <div>
                    <span class="font-medium text-black">Ingin mendesain &amp; menjual frame?</span>
                    <p class="text-[11px] text-neutral-500 font-light mt-0.5">Daftar sebagai Creator untuk mempublikasikan karya bingkai fotomu.</p>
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
            <div class="grid grid-cols-1 sm:grid-cols-2 gap-5">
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

            <x-button class="w-full h-11 text-sm mt-3" type="submit">
                Daftar Akun Pengguna &amp; Buka Bilik &rarr;
            </x-button>
        </form>

        <!-- Footer link -->
        <div class="mt-7 pt-6 border-t border-neutral-200 flex flex-col sm:flex-row items-center justify-between gap-3 text-xs">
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
