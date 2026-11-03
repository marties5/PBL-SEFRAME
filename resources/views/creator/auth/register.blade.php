@extends('layouts.guest')
@section('title', 'Daftar Sebagai Creator - SEFRAME')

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
                <x-badge variant="mint">STUDIO KREATOR FRAME</x-badge>
            </div>
            <h1 class="font-sans font-medium text-2xl sm:text-3xl text-black tracking-tight mb-1.5">
                Daftar Sebagai Creator
            </h1>
            <p class="text-xs sm:text-sm font-light text-neutral-600 leading-relaxed">
                Rancang templat bingkai fotomu, publikasikan ke katalog publik, dan tentukan harga poin token untuk setiap sesi pengguna.
            </p>
        </div>

        <!-- Creator Feature Highlights -->
        <div class="grid grid-cols-1 sm:grid-cols-3 gap-3.5 mb-7 text-xs">
            <div class="p-3.5 sm:p-4 border border-black bg-neutral-50 flex flex-col justify-between">
                <div>
                    <div class="w-7 h-7 rounded border border-black bg-white flex items-center justify-center text-black mb-2.5">
                        <svg class="w-3.5 h-3.5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.75" stroke-linecap="round" stroke-linejoin="round">
                            <rect x="3" y="3" width="18" height="18" rx="2" ry="2"/>
                            <circle cx="8.5" cy="8.5" r="1.5"/>
                            <polyline points="21 15 16 10 5 21"/>
                        </svg>
                    </div>
                    <strong class="block text-black font-medium mb-1">Frame Kustom</strong>
                </div>
                <span class="text-neutral-500 font-light leading-snug">Rasio 9:16, 4:3, 1:1, atau 3 cut vertical strip</span>
            </div>
            <div class="p-3.5 sm:p-4 border border-black bg-neutral-50 flex flex-col justify-between">
                <div>
                    <div class="w-7 h-7 rounded border border-black bg-white flex items-center justify-center text-black mb-2.5">
                        <svg class="w-3.5 h-3.5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.75" stroke-linecap="round" stroke-linejoin="round">
                            <path d="M6 3h12l4 6-10 12L2 9l4-6z"/>
                            <path d="M2 9h20"/>
                            <path d="M10 21l-4-12 4-6"/>
                            <path d="M14 21l4-12-4-6"/>
                        </svg>
                    </div>
                    <strong class="block text-black font-medium mb-1">Poin &amp; Royalti</strong>
                </div>
                <span class="text-neutral-500 font-light leading-snug">Gratis atau set tarif token poin per pemakaian sesi</span>
            </div>
            <div class="p-3.5 sm:p-4 border border-black bg-neutral-50 flex flex-col justify-between">
                <div>
                    <div class="w-7 h-7 rounded border border-black bg-white flex items-center justify-center text-black mb-2.5">
                        <svg class="w-3.5 h-3.5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.75" stroke-linecap="round" stroke-linejoin="round">
                            <line x1="18" y1="20" x2="18" y2="10"/>
                            <line x1="12" y1="20" x2="12" y2="4"/>
                            <line x1="6" y1="20" x2="6" y2="14"/>
                        </svg>
                    </div>
                    <strong class="block text-black font-medium mb-1">Studio Analitik</strong>
                </div>
                <span class="text-neutral-500 font-light leading-snug">Pantau statistik foto dan jumlah pengguna frame</span>
            </div>
        </div>

        <!-- Switch to Regular User Banner -->
        <div class="mb-7 p-4 bg-neutral-50 border border-neutral-300 flex items-center justify-between gap-4 text-xs">
            <div>
                <span class="font-medium text-black">Hanya ingin berfoto bersama teman/pasangan?</span>
                <p class="text-[11px] text-neutral-500 font-light mt-0.5">Gunakan pendaftaran akun pengguna biasa untuk masuk ke bilik foto.</p>
            </div>
            <a href="{{ route('register') }}" class="font-mono text-xs text-black underline font-semibold whitespace-nowrap hover:text-neutral-700 transition">
                Daftar User &rarr;
            </a>
        </div>

        <form method="POST" action="{{ route('creator.register.store') }}">
            @csrf

            <!-- Default Role: Creator -->
            <input type="hidden" name="role" value="creator">

            <!-- Creator Name / Studio -->
            <div class="form-group">
                <label for="name" class="form-label">Nama Kreator / Nama Studio</label>
                <input id="name" type="text" name="name" value="{{ old('name') }}" placeholder="Misal: Studio Imaji / Maya Design" class="form-input" required autofocus>
                @error('name') <div class="form-error">{{ $message }}</div> @enderror
            </div>

            <!-- Email -->
            <div class="form-group">
                <label for="email" class="form-label">Alamat Email</label>
                <input id="email" type="email" name="email" value="{{ old('email') }}" placeholder="kreator@studio.local" class="form-input" required>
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
                Daftar Sebagai Creator &amp; Buka Studio &rarr;
            </x-button>
        </form>

        <!-- Footer link -->
        <div class="mt-7 pt-6 border-t border-neutral-200 flex flex-col sm:flex-row items-center justify-between gap-3 text-xs">
            <span class="text-neutral-500">Sudah memiliki akun Creator?</span>
            <div class="flex items-center gap-3">
                <a href="{{ route('login') }}" class="font-semibold text-black underline hover:text-neutral-700 transition">Masuk di sini &rarr;</a>
                <span class="text-neutral-300">|</span>
                <a href="{{ route('register') }}" class="font-medium text-neutral-600 hover:text-black hover:underline">Daftar Pengguna Biasa &rarr;</a>
            </div>
        </div>
    </div>
</div>
@endsection

