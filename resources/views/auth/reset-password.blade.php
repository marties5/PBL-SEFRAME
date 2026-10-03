@extends('layouts.guest')
@section('title', 'Reset Password')
@section('content')
    <h1>Password Baru</h1>
    <p class="muted">Akun: <strong>{{ $email }}</strong></p>

    <form method="POST" action="{{ route('password.update') }}">
        @csrf

        <label for="password">Password Baru</label>
        <input id="password" type="password" name="password" required autofocus>
        @error('password') <div class="error">{{ $message }}</div> @enderror

        <label for="password_confirmation">Konfirmasi Password</label>
        <input id="password_confirmation" type="password" name="password_confirmation" required>

        <button class="btn" type="submit">Simpan Password</button>
    </form>
@endsection