@extends('layouts.guest')
@section('title', 'Daftar')
@section('content')
    <h1>Daftar Akun</h1>

    <form method="POST" action="{{ route('register') }}">
        @csrf

        <label for="name">Nama</label>
        <input id="name" type="text" name="name" value="{{ old('name') }}" required autofocus>
        @error('name') <div class="error">{{ $message }}</div> @enderror

        <label for="email">Email</label>
        <input id="email" type="email" name="email" value="{{ old('email') }}" required>
        @error('email') <div class="error">{{ $message }}</div> @enderror

        <label for="password">Password</label>
        <input id="password" type="password" name="password" required>
        @error('password') <div class="error">{{ $message }}</div> @enderror

        <label for="password_confirmation">Konfirmasi Password</label>
        <input id="password_confirmation" type="password" name="password_confirmation" required>

        <label>Daftar sebagai</label>
        <div class="radio-row">
            @foreach ($roles as $role)
                <label>
                    <input type="radio" name="role" value="{{ $role }}"
                        {{ old('role', 'user') === $role ? 'checked' : '' }}>
                    {{ ucfirst($role) }}
                </label>
            @endforeach
        </div>
        @error('role') <div class="error">{{ $message }}</div> @enderror

        <button class="btn" type="submit">Daftar</button>
    </form>

    <div class="links"><span class="muted">Sudah punya akun?</span> <a href="{{ route('login') }}">Login</a></div>
@endsection