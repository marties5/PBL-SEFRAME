@extends('layouts.guest')
@section('title', 'Daftar Akun SEFRAME')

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
                <span class="badge-mint">DAFTAR BILIK SEFRAME</span>
            </div>
            <h1 class="font-sans font-medium text-2xl sm:text-3xl text-black tracking-tight mb-1.5">
                Buat Akun Baru
            </h1>
            <p class="text-xs sm:text-sm font-light text-neutral-600">
                Mulai sesi photobooth online bareng pasangan atau sahabat walau terpisah jarak.
            </p>
        </div>

        <form method="POST" action="{{ route('register') }}">
            @csrf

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

            <!-- Role Selector -->
            <div class="form-group">
                <label class="form-label">Pilih Peran Akun</label>
                <div class="flex flex-col gap-2.5">
                    @foreach ($roles as $role)
                        <label class="flex items-center gap-3 border border-black p-3.5 cursor-pointer transition {{ old('role', 'user') === $role ? 'bg-neutral-100 font-medium' : 'bg-white hover:bg-neutral-50' }}">
                            <input type="radio" name="role" value="{{ $role }}"
                                {{ old('role', 'user') === $role ? 'checked' : '' }}
                                class="w-4 h-4 accent-black cursor-pointer">
                            <div class="flex flex-col">
                                <span class="text-xs font-medium text-black">{{ ucfirst($role) }}</span>
                                <span class="text-[11px] text-neutral-500 font-light">
                                    @if($role === 'superadmin') Akses penuh kelola sistem &amp; WebRTC
                                    @elseif($role === 'creator') Desain &amp; publikasikan templat frame
                                    @else Ambil foto &amp; cetak strip kenangan
                                    @endif
                                </span>
                            </div>
                            <span class="badge-mono ml-auto">
                                {{ strtoupper($role) }}
                            </span>
                        </label>
                    @endforeach
                </div>
                @error('role') <div class="form-error">{{ $message }}</div> @enderror
            </div>

            <button type="submit" class="btn-primary w-full h-11 text-sm mt-2">
                Daftar &amp; Buka Bilik Foto
            </button>
        </form>

        <!-- Footer link -->
        <div class="mt-6 pt-5 border-t border-neutral-200 flex items-center justify-between text-xs">
            <span class="text-neutral-500">Sudah memiliki akun?</span>
            <a href="{{ route('login') }}" class="font-semibold text-black underline hover:text-neutral-700 transition">Masuk di sini &rarr;</a>
        </div>
    </div>
</div>
@endsection