@extends('layouts.guest')
@section('title', 'Daftar Akun')
@section('content')
<div class="center-screen">
    <div class="auth-card">
        <div style="margin-bottom: 24px;">
            <div style="display:flex; align-items:center; gap:8px; margin-bottom:12px;">
                <svg width="20" height="20" viewBox="0 0 24 24" fill="none" xmlns="http://www.w3.org/2000/svg">
                    <path d="M3 5C3 3.89543 3.89543 3 5 3H11V21H5C3.89543 21 3 20.1046 3 19V5Z" stroke="#000000" stroke-width="1.75"/>
                    <path d="M13 3H19C20.1046 3 21 3.89543 21 5V19C21 20.1046 20.1046 21 19 21H13V3Z" stroke="#000000" stroke-width="1.75"/>
                    <circle cx="12" cy="12" r="3" fill="#000000"/>
                    <circle cx="12" cy="12" r="1.2" fill="#3cd9b3"/>
                </svg>
                <span class="badge-mint">DAFTAR SESI SEFRAME</span>
            </div>
            <h1 class="heading-md" style="margin-bottom:6px;">Daftar Akun</h1>
            <p class="body-sm muted">Mulai buat sesi photobooth online bareng orang tersayang.</p>
        </div>

        <form method="POST" action="{{ route('register') }}">
            @csrf

            <div style="margin-bottom: 16px;">
                <label for="name">Full Name</label>
                <input id="name" type="text" name="name" value="{{ old('name') }}" placeholder="Alex Mercer" required autofocus>
                @error('name') <div class="error">{{ $message }}</div> @enderror
            </div>

            <div style="margin-bottom: 16px;">
                <label for="email">Email</label>
                <input id="email" type="email" name="email" value="{{ old('email') }}" placeholder="alex@domain.local" required>
                @error('email') <div class="error">{{ $message }}</div> @enderror
            </div>

            <div style="margin-bottom: 16px;">
                <label for="password">Password</label>
                <input id="password" type="password" name="password" required>
                @error('password') <div class="error">{{ $message }}</div> @enderror
            </div>

            <div style="margin-bottom: 20px;">
                <label for="password_confirmation">Confirm Password</label>
                <input id="password_confirmation" type="password" name="password_confirmation" required>
            </div>

            <div style="margin-bottom: 24px;">
                <label style="margin-bottom: 8px;">Role Space</label>
                <div style="display:flex; flex-direction:column; gap:8px;">
                    @foreach ($roles as $role)
                        <label style="display:flex; align-items:center; gap:10px; border:1px solid var(--hairline); padding:10px 14px; border-radius:var(--rounded-md); cursor:pointer; font-weight:400; font-size:14px; background: {{ old('role', 'user') === $role ? '#fafafa' : '#ffffff' }};">
                            <input type="radio" name="role" value="{{ $role }}"
                                {{ old('role', 'user') === $role ? 'checked' : '' }}
                                style="width:16px; height:16px; accent-color:var(--ink);">
                            <span style="font-weight:500;">{{ ucfirst($role) }}</span>
                            <span class="muted" style="margin-left:auto; font-size:12px;">
                                @if($role === 'superadmin') System Architect
                                @elseif($role === 'creator') Schema &amp; Content
                                @else Sovereign User
                                @endif
                            </span>
                        </label>
                    @endforeach
                </div>
                @error('role') <div class="error">{{ $message }}</div> @enderror
            </div>

            <button class="btn-primary" type="submit" style="width:100%;">Create Local Vault</button>
        </form>

        <div style="margin-top:28px; padding-top:20px; border-top:1px solid #f0f0f0; display:flex; justify-content:space-between; align-items:center; font-size:14px;">
            <span class="muted">Already registered?</span>
            <a href="{{ route('login') }}" style="font-weight:500;">Log in</a>
        </div>
    </div>
</div>
@endsection