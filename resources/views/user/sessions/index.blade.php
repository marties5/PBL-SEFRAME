@extends('layouts.app')
@section('title', 'Sesi Terbuka - Ruang Tunggu Photobooth')

@section('content')
<div class="space-y-6">
    @if (session('error') || session('success') || $errors->any())
        <div class="border border-black p-3.5 text-xs font-mono {{ session('success') ? 'bg-[#cdffea]' : 'bg-rose-50 text-rose-900' }}">
            {{ session('error') ?? session('success') ?? $errors->first() }}
        </div>
    @endif

    <div class="border border-black bg-white p-6 shadow-[3px_3px_0px_0px_rgba(0,0,0,1)] flex flex-col md:flex-row justify-between items-start md:items-center gap-4">
        <div>
            <h1 class="text-2xl text-black tracking-tight font-medium font-sans">Sesi Terbuka</h1>
            <p class="text-xs sm:text-sm text-neutral-500 font-light mt-1">
                Daftar ruang tunggu yang belum dimulai. Sesi dihapus otomatis bila tidak dimulai dalam {{ config('photobooth.waiting_minutes', 5) }} menit.
                Muat ulang halaman untuk memperbarui daftar.
            </p>
        </div>
        <div class="flex items-center gap-2">
            <a href="{{ route('user.sessions.index') }}" class="px-3 py-2 text-xs font-mono font-bold border border-black bg-white hover:bg-neutral-100 transition">&#8635; Muat Ulang</a>
            @auth
                <a href="{{ route('frames.index') }}" class="px-3 py-2 text-xs font-mono font-bold border border-black bg-black text-white hover:bg-neutral-800 transition">+ Buat Sesi Baru</a>
            @endauth
        </div>
    </div>

    @if ($openSessions->isEmpty())
        <div class="border border-black bg-white p-12 text-center space-y-2">
            <h3 class="font-sans font-medium text-lg text-black">Belum Ada Sesi Terbuka</h3>
            <p class="text-xs text-neutral-500 max-w-md mx-auto">Buat sesi baru dari katalog frame, lalu bagikan kode atau tautannya ke teman Anda.</p>
        </div>
    @else
        <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-5">
            @foreach ($openSessions as $row)
                @php($openSession = $row['session'])
                <div class="border border-black bg-white p-4 flex flex-col justify-between gap-3">
                    <div class="space-y-2">
                        <div class="flex items-center justify-between gap-2">
                            <span class="font-mono text-[11px] font-bold px-2 py-0.5 border border-black bg-neutral-50">{{ $openSession->session_code }}</span>
                            <span class="font-mono text-[11px] px-2 py-0.5 border border-black {{ $row['is_full'] ? 'bg-rose-100 text-rose-900' : 'bg-[#cdffea]' }}">
                                {{ $row['online'] }} / {{ $row['capacity'] }} peserta
                            </span>
                        </div>
                        <h3 class="font-sans font-medium text-base text-black truncate" title="{{ $openSession->title }}">{{ $openSession->title }}</h3>
                        <p class="text-xs text-neutral-500 font-mono truncate">
                            Frame: {{ $openSession->frame?->title ?? '-' }} &bull; Host: {{ $openSession->host?->name ?? '-' }}
                        </p>
                        <p class="text-[11px] font-mono text-amber-800">
                            Sisa ruang tunggu: {{ sprintf('%02d:%02d', intdiv($row['waiting_seconds'], 60), $row['waiting_seconds'] % 60) }}
                        </p>
                    </div>

                    <div class="flex items-center gap-2 pt-3 border-t border-neutral-100">
                        <a href="{{ route('room.join', $openSession->session_code) }}" class="flex-1 text-center px-3 py-2 text-xs font-mono font-bold border border-black bg-black text-white hover:bg-neutral-800 transition {{ $row['is_full'] ? 'pointer-events-none opacity-40' : '' }}">
                            {{ $row['is_full'] ? 'Penuh' : 'Gabung' }}
                        </a>
                        @auth
                            @if (auth()->id() === $openSession->host_id)
                                <form method="POST" action="{{ route('user.sessions.destroy', $openSession) }}" data-confirm="Hapus sesi '{{ addslashes($openSession->title) }}'?" data-confirm-title="Hapus Sesi" data-confirm-danger="true" data-confirm-button="Ya, Hapus Sesi">
                                    @csrf
                                    @method('DELETE')
                                    <button type="submit" class="px-3 py-2 text-xs font-mono font-bold border border-rose-600 text-rose-700 hover:bg-rose-600 hover:text-white transition">Hapus</button>
                                </form>
                            @endif
                        @endauth
                    </div>
                </div>
            @endforeach
        </div>
    @endif
</div>
@endsection

