@extends('layouts.app')
@section('title', 'Session Management - Super Admin')

@section('content')
<div class="space-y-8">
    <div class="border border-black bg-white p-6 sm:p-8">
        <div class="flex items-center gap-2 mb-2">
            <x-badge variant="mint">SESSION</x-badge>
            <span class="font-mono text-xs text-neutral-500 uppercase tracking-wider">SYSTEM ADMINISTRATION</span>
        </div>
        <h1 class="text-3xl text-black tracking-tight">
            <span class="font-sans font-light">Session</span>
            <span class="font-serif italic font-normal ml-1">Management.</span>
        </h1>
        <p class="font-sans font-light text-neutral-600 text-sm mt-1">
            Pantau sesi aktif pengguna, kelola akses perangkat, dan jaga keamanan sistem.
        </p>
    </div>
</div>
@endsection
