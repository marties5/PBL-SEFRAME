@extends('layouts.guest')
@section('title', 'Beranda')
@section('content')
    <h1>{{ config('app.name') }}</h1>
    <p class="muted">Selamat datang.</p>

    @auth
        <a class="btn" href="{{ route('dashboard') }}">Ke Dashboard</a>
    @else
        <a class="btn" href="{{ route('login') }}">Login</a>
        <a class="btn" href="{{ route('register') }}" style="background:#111827">Daftar</a>
    @endauth
@endsection