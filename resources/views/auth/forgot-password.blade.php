@extends('layouts.guest')
@section('title', 'Lupa Password')

@section('content')
<div class="auth-wrapper">
    <div class="auth-card">
        <div class="mb-6">
            <span class="badge-mono mb-2">PEMULIHAN AKUN</span>
            <h1 class="font-sans font-medium text-2xl sm:text-3xl text-black tracking-tight mb-1.5 mt-2">
                Reset Password
            </h1>
            <p class="text-xs sm:text-sm font-light text-neutral-600">
                Masukkan alamat email akun Anda untuk menerima tautan pemulihan kata sandi.
            </p>
        </div>

        @if (session('status'))
            <div class="form-status">
                <span class="w-2 h-2 rounded-full bg-emerald-500 flex-shrink-0"></span>
                <span>{{ session('status') }}</span>
            </div>
        @endif

        <form method="POST" action="{{ route('password.email') }}">
            @csrf

            <div class="form-group">
                <label for="email" class="form-label">Alamat Email Terdaftar</label>
                <input id="email" type="email" name="email" value="{{ old('email') }}" placeholder="nama@email.com" class="form-input" required autofocus>
                @error('email') <div class="form-error">{{ $message }}</div> @enderror
            </div>

            <button type="submit" class="btn-primary w-full h-11 text-sm">
                Kirim Tautan Reset Password
            </button>
        </form>

        <div class="mt-6 pt-5 border-t border-neutral-200 text-center text-xs">
            <a href="{{ route('login') }}" class="font-mono text-neutral-600 hover:text-black transition">
                &larr; Kembali ke Halaman Masuk
            </a>
        </div>
    </div>
</div>
@endsection