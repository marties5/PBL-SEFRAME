@extends('layouts.guest')
@section('title', 'Lupa Password')
@section('content')
    <h1>Lupa Password</h1>
    <p class="muted">Masukkan email akun Anda untuk lanjut mengatur password baru.</p>

    <form method="POST" action="{{ route('password.email') }}">
        @csrf

        <label for="email">Email</label>
        <input id="email" type="email" name="email" value="{{ old('email') }}" required autofocus>
        @error('email') <div class="error">{{ $message }}</div> @enderror

        <button class="btn" type="submit">Lanjut</button>
    </form>

    <div class="links"><a href="{{ route('login') }}">Kembali ke login</a></div>
@endsection