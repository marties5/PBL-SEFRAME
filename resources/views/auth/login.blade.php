@extends('layouts.guest')
@section('title', 'Login')
@section('content')
    <h1>Login</h1>

    @if (session('status')) <div class="status">{{ session('status') }}</div> @endif

    <form method="POST" action="{{ route('login') }}">
        @csrf

        <label for="email">Email</label>
        <input id="email" type="email" name="email" value="{{ old('email') }}" required autofocus>
        @error('email') <div class="error">{{ $message }}</div> @enderror

        <label for="password">Password</label>
        <input id="password" type="password" name="password" required>
        @error('password') <div class="error">{{ $message }}</div> @enderror

        <label style="display:flex; gap:6px; align-items:center;">
            <input type="checkbox" name="remember"> Ingat saya
        </label>

        <button class="btn" type="submit">Login</button>
    </form>

    <div class="links">
        <a href="{{ route('password.request') }}">Lupa password?</a>
        <a href="{{ route('register') }}">Daftar</a>
    </div>
@endsection