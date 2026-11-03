@extends('layouts.app')
@section('title', 'Dashboard Photobooth')

@section('content')
<div class="space-y-10">
    @if (session('success'))
        <x-alert type="success">
            {{ session('success') }}
        </x-alert>
    @endif

    @if (!empty($latestRejectedTopup))
        <div class="border border-rose-600 bg-rose-50/80 p-6 sm:p-7 flex flex-col sm:flex-row sm:items-center justify-between gap-5 text-xs text-rose-950">
            <div class="space-y-1.5">
                <div class="flex items-center gap-2">
                    <span class="px-2 py-0.5 text-[10px] font-mono uppercase tracking-wider font-semibold bg-rose-600 text-white">INFO PENGEMBALIAN DANA</span>
                    <strong class="font-mono">{{ $latestRejectedTopup->order_id }} (Rp{{ number_format($latestRejectedTopup->amount, 0, ',', '.') }}) Ditolak Saat Review</strong>
                </div>
                <div><strong>Alasan:</strong> {{ $latestRejectedTopup->rejection_reason }}</div>
                <div class="text-rose-900 leading-relaxed">{{ $latestRejectedTopup->refundInstruction() }}</div>
            </div>
            <x-button size="sm" variant="secondary" class="border-rose-600 text-rose-800 hover:bg-rose-100 whitespace-nowrap" href="{{ route('topup.index') }}">
                Detail Top-Up &amp; Refund &rarr;
            </x-button>
        </div>
    @endif

    <!-- Hero Welcome Section with Quick Actions (DESIGN.md: Serif-Sans Split & Asymmetric Breathing Room) -->
    <div class="border border-black bg-white p-6 sm:p-8 lg:p-10">
        <div class="flex flex-col lg:flex-row justify-between items-start lg:items-center gap-6">
            <div>
                <div class="flex items-center gap-2 mb-3">
                    <x-badge variant="mint">STUDIO PRIBADI</x-badge>
                    <span class="font-mono text-xs text-neutral-500 uppercase tracking-wider">LDR PHOTOROOM</span>
                </div>
                <h1 class="text-3xl sm:text-4xl text-black tracking-tight mb-2">
                    <span class="font-sans font-light">Halo, {{ auth()->user()->name }}</span>
                    <span class="font-serif italic font-normal ml-1">Studio.</span>
                </h1>
                <p class="font-sans font-light text-neutral-600 text-sm sm:text-base max-w-2xl leading-relaxed">
                    Bilik photobooth online-mu siap. Hubungkan dua kamera dari lokasi berbeda, sinkronkan hitung mundur, dan abadikan momen berdua dalam satu bingkai.
                </p>
            </div>

            <!-- Quick CTAs -->
            <div class="flex flex-wrap sm:flex-nowrap items-center gap-3 w-full lg:w-auto">
                <x-button class="w-full sm:w-auto h-11 px-6 text-sm gap-2" href="{{ route('frames.index') }}">
                    <svg class="w-4 h-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                        <line x1="12" y1="5" x2="12" y2="19"></line>
                        <line x1="5" y1="12" x2="19" y2="12"></line>
                    </svg>
                    <span>+ Buat Sesi Baru</span>
                </x-button>

                <x-button variant="secondary" class="w-full sm:w-auto h-11 px-5 text-sm gap-2" type="button" onclick="openJoinSessionModal()">
                    <svg class="w-4 h-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                        <path d="M15 3h4a2 2 0 0 1 2 2v14a2 2 0 0 1-2 2h-4"></path>
                        <polyline points="10 17 15 12 10 7"></polyline>
                        <line x1="15" y1="12" x2="3" y2="12"></line>
                    </svg>
                    <span>Gabung Sesi Teman</span>
                </x-button>
            </div>
        </div>
    </div>

    <!-- 4 Key Stat Metrics -->
    <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-4 sm:gap-6">
        <x-stat-card
            title="STATUS BILIK"
            value="Kamera Siap"
            subtext="WebRTC &amp; Canvas Sinkron"
            badge="AKTIF"
            badgeType="mint"
            footer="PERAMBAN: CHROME / SAFARI"
        />

        <x-stat-card
            title="SALDO TOKEN"
            value="{{ number_format($wallet->token_balance ?? 0, 0, ',', '.') }} Token"
            subtext="Dompet closed-loop untuk frame &amp; sesi"
            badge="WALLET"
            badgeType="mint"
            footer="TOP UP VIA MIDTRANS SNAP"
        />

        <x-stat-card
            title="SESI SELESAI"
            value="4 Sesi"
            subtext="Malang &times; Bandung &amp; Sahabat"
            badge="RIWAYAT"
            badgeType="mono"
            footer="TERAKHIR: 2 HARI LALU"
        />

        <x-stat-card
            title="STRIP TERSIMPAN"
            value="16 Foto HD"
            subtext="Siap dicetak ukuran strip fisik"
            badge="UNDUH"
            badgeType="mono"
            footer="FORMAT: PNG LOSSLESS 300DPI"
        />
    </div>

    <!-- Active Room Spotlight (Terhubung ke Database) -->
    @if ($activeSession)
        <div class="border border-black bg-white p-6 sm:p-8 lg:p-10 relative">
            <div class="flex flex-col md:flex-row justify-between items-start md:items-center gap-4 pb-6 border-b border-black">
                <div class="flex items-center gap-3">
                    <div class="w-10 h-10 rounded-full border border-black flex items-center justify-center bg-[#cdffea]">
                        <svg class="w-5 h-5 text-black" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                            <polygon points="23 7 16 12 23 17 23 7"></polygon>
                            <rect x="1" y="5" width="15" height="14" rx="2" ry="2"></rect>
                        </svg>
                    </div>
                    <div>
                        <div class="flex items-center gap-2">
                            <h2 class="text-lg font-medium text-black">Bilik Foto Aktif: {{ $activeSession->title }}</h2>
                            <x-badge variant="mint">LIVE ROOM</x-badge>
                        </div>
                        <p class="text-xs text-neutral-500 font-light mt-0.5">
                            Kode Ruangan: <span class="font-mono font-medium text-black">{{ $activeSession->session_code }}</span> 
                            &bull; Dibuat oleh Anda ({{ $activeSession->photos->count() }} Foto Terambil)
                        </p>
                    </div>
                </div>

                <div class="flex flex-wrap items-center gap-2.5 w-full md:w-auto">
                    <!-- Tombol Salin Tautan -->
                    <x-button variant="secondary" size="sm" class="gap-2 flex-1 md:flex-initial" type="button" onclick="copySessionLink('{{ url('/room/' . $activeSession->session_code) }}')">
                        <svg class="w-3.5 h-3.5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><rect x="9" y="9" width="13" height="13" rx="2" ry="2"></rect><path d="M5 15H4a2 2 0 0 1-2-2V4a2 2 0 0 1 2-2h9a2 2 0 0 1 2 2v1"></path></svg>
                        <span>Salin Tautan</span>
                    </x-button>

                    <!-- Tombol Masuk Bilik Foto -->
                    <x-button size="sm" class="gap-2 flex-1 md:flex-initial" href="{{ route('user.sessions.show', $activeSession->uuid) }}">
                        <span>Masuk Bilik Foto &rarr;</span>
                    </x-button>

                    <!-- Tombol Hapus Sesi & Foto (Terhubung ke Database) -->
                    <form id="delete-session-form" method="POST" action="{{ route('user.sessions.destroy', $activeSession) }}" class="inline">
                        @csrf
                        @method('DELETE')
                        <x-button 
                            variant="secondary" 
                            size="sm" 
                            type="button" 
                            class="gap-1.5 text-rose-600 hover:text-rose-700 hover:bg-rose-50 border-rose-300 hover:border-rose-600 transition" 
                            onclick="confirmDeleteSession('{{ addslashes($activeSession->title) }}')"
                            title="Hapus sesi aktif ini beserta seluruh foto yang ada di dalamnya secara permanen dari database"
                        >
                            <svg class="w-3.5 h-3.5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                                <path d="M3 6h18"></path>
                                <path d="M19 6v14a2 2 0 0 1-2 2H7a2 2 0 0 1-2-2V6m3 0V4a2 2 0 0 1 2-2h4a2 2 0 0 1 2 2v2"></path>
                                <line x1="10" y1="11" x2="10" y2="17"></line>
                                <line x1="14" y1="11" x2="14" y2="17"></line>
                            </svg>
                            <span>Hapus Sesi &amp; Foto</span>
                        </x-button>
                    </form>
                </div>
            </div>

            <!-- Active Room Participants & Cam Feeds -->
            <div class="grid grid-cols-1 md:grid-cols-2 gap-5 mt-6">
                <!-- Participant 1 -->
                <div class="bg-neutral-50 border border-neutral-300 p-5 flex items-center justify-between">
                    <div class="flex items-center gap-3.5">
                        <div class="w-10 h-10 rounded-full border border-black bg-white flex items-center justify-center font-medium text-sm">
                            {{ strtoupper(substr(auth()->user()->name, 0, 1)) }}
                        </div>
                        <div>
                            <div class="text-sm font-medium text-black">{{ auth()->user()->name }} (Kamu)</div>
                            <div class="text-xs font-mono text-neutral-500">Kamera Depan 1080p &bull; {{ $activeSession->host_city }}</div>
                        </div>
                    </div>
                    <x-badge variant="mint">TERHUBUNG</x-badge>
                </div>

                <!-- Participant 2 -->
                <div class="bg-neutral-50 border border-neutral-300 p-5 flex items-center justify-between">
                    <div class="flex items-center gap-3.5">
                        <div class="w-10 h-10 rounded-full border border-black bg-white flex items-center justify-center font-medium text-sm">
                            {{ strtoupper(substr($activeSession->partner_name ?? 'E', 0, 1)) }}
                        </div>
                        <div>
                            <div class="text-sm font-medium text-black">{{ $activeSession->partner_name }}</div>
                            <div class="text-xs font-mono text-neutral-500">Kamera Laptop &bull; {{ $activeSession->partner_city }}</div>
                        </div>
                    </div>
                    <x-badge variant="mint">TERHUBUNG</x-badge>
                </div>
            </div>
        </div>
    @else
        <!-- Empty State ketika sesi sudah dihapus dari Database -->
        <div class="border border-black bg-white p-6 sm:p-8 flex flex-col sm:flex-row items-center justify-between gap-6">
            <div class="flex items-center gap-4">
                <div class="w-12 h-12 rounded-full border border-black bg-neutral-100 flex items-center justify-center flex-shrink-0 text-black">
                    <svg class="w-5 h-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.75" stroke-linecap="round" stroke-linejoin="round">
                        <path d="M23 19a2 2 0 0 1-2 2H3a2 2 0 0 1-2-2V8a2 2 0 0 1 2-2h4l2-3h6l2 3h4a2 2 0 0 1 2 2z"/>
                        <circle cx="12" cy="13" r="4"/>
                    </svg>
                </div>
                <div>
                    <div class="flex items-center gap-2">
                        <h2 class="text-base font-medium text-black font-sans">Belum Ada Bilik Foto Aktif</h2>
                        <x-badge variant="mono">TIDAK ADA SESI</x-badge>
                    </div>
                    <p class="text-xs text-neutral-500 font-light mt-1">
                        Sesi bilik foto Anda saat ini kosong atau telah dihapus. Pilih bingkai dari koleksi kreator untuk membuka bilik baru.
                    </p>
                </div>
            </div>

            <x-button class="h-10 px-5 text-xs whitespace-nowrap gap-1.5 flex-shrink-0" href="{{ route('frames.index') }}">
                <svg class="w-3.5 h-3.5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                    <line x1="12" y1="5" x2="12" y2="19"></line>
                    <line x1="5" y1="12" x2="19" y2="12"></line>
                </svg>
                <span>Buka Sesi Baru</span>
            </x-button>
        </div>
    @endif

    <!-- Section: Galeri Strip Kenangan -->
    <div id="galeri-strip" class="space-y-6">
        <div class="flex flex-wrap justify-between items-end gap-4 pb-4 border-b border-black">
            <div>
                <span class="text-xs uppercase tracking-widest text-neutral-500 font-mono">KOLEKSI KENANGAN</span>
                <h2 class="font-sans font-medium text-2xl text-black tracking-tight mt-1">Galeri Strip Foto Terakhir</h2>
                <p class="font-sans font-light text-neutral-600 text-xs sm:text-sm">Hasil jepretan yang berhasil disinkronkan dan siap diunduh dalam resolusi penuh.</p>
            </div>

            <x-button variant="secondary" size="sm" href="{{ route('home') }}#frame">
                Lihat Semua Foto (16)
            </x-button>
        </div>

        <!-- Strip Cards Grid -->
        <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-6">
            <!-- Strip Item 1: Classic Strip -->
            <div class="bg-white border border-black p-4 flex flex-col justify-between transition-colors hover:bg-neutral-50/50">
                <div>
                    <!-- Mock Strip Preview -->
                    <div class="bg-neutral-100 border border-neutral-300 p-3 mb-3 flex flex-col items-center">
                        <div class="w-36 bg-white border border-black p-2 flex flex-col gap-1.5">
                            <div class="h-10 bg-neutral-100 border border-neutral-200 flex items-center justify-around px-2 text-[11px] font-mono">
                                <span class="inline-flex items-center gap-1">
                                    <svg class="w-3 h-3 text-neutral-800" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                                        <circle cx="12" cy="12" r="10"/>
                                        <path d="M8 14s1.5 2 4 2 4-2 4-2"/>
                                        <line x1="9" y1="9" x2="9.01" y2="9"/>
                                        <line x1="15" y1="9" x2="15.01" y2="9"/>
                                    </svg>
                                    MLG
                                </span>
                                <span class="text-neutral-300">|</span>
                                <span class="inline-flex items-center gap-1">
                                    <svg class="w-3 h-3 text-neutral-800" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                                        <circle cx="12" cy="12" r="10"/>
                                        <path d="M8 14s1.5 2 4 2 4-2 4-2"/>
                                        <line x1="9" y1="9" x2="9.01" y2="9"/>
                                        <line x1="15" y1="9" x2="15.01" y2="9"/>
                                    </svg>
                                    BDG
                                </span>
                            </div>
                            <div class="h-10 bg-neutral-100 border border-neutral-200 flex items-center justify-around px-2 text-[11px] font-mono">
                                <span class="inline-flex items-center gap-1">
                                    <svg class="w-3 h-3 text-neutral-800" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                                        <path d="M23 19a2 2 0 0 1-2 2H3a2 2 0 0 1-2-2V8a2 2 0 0 1 2-2h4l2-3h6l2 3h4a2 2 0 0 1 2 2z"/>
                                        <circle cx="12" cy="13" r="4"/>
                                    </svg>
                                    MLG
                                </span>
                                <span class="text-neutral-300">|</span>
                                <span class="inline-flex items-center gap-1">
                                    <svg class="w-3 h-3 text-neutral-800" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                                        <path d="M23 19a2 2 0 0 1-2 2H3a2 2 0 0 1-2-2V8a2 2 0 0 1 2-2h4l2-3h6l2 3h4a2 2 0 0 1 2 2z"/>
                                        <circle cx="12" cy="13" r="4"/>
                                    </svg>
                                    BDG
                                </span>
                            </div>
                            <div class="h-10 bg-neutral-100 border border-neutral-200 flex items-center justify-around px-2 text-[11px] font-mono">
                                <span class="inline-flex items-center gap-1">
                                    <svg class="w-3 h-3 text-neutral-800" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                                        <path d="M20.84 4.61a5.5 5.5 0 0 0-7.78 0L12 5.67l-1.06-1.06a5.5 5.5 0 0 0-7.78 7.78l1.06 1.06L12 21.23l7.78-7.78 1.06-1.06a5.5 5.5 0 0 0 0-7.78z"/>
                                    </svg>
                                    MLG
                                </span>
                                <span class="text-neutral-300">|</span>
                                <span class="inline-flex items-center gap-1">
                                    <svg class="w-3 h-3 text-neutral-800" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                                        <path d="M20.84 4.61a5.5 5.5 0 0 0-7.78 0L12 5.67l-1.06-1.06a5.5 5.5 0 0 0-7.78 7.78l1.06 1.06L12 21.23l7.78-7.78 1.06-1.06a5.5 5.5 0 0 0 0-7.78z"/>
                                    </svg>
                                    BDG
                                </span>
                            </div>
                            <div class="text-[7px] font-mono text-center pt-1 border-t border-neutral-200">
                                SEFRAME &bull; 03 OKT 2026
                            </div>
                        </div>
                    </div>

                    <div class="flex items-center justify-between mb-1">
                        <h3 class="text-sm font-medium text-black">Classic Strip #04</h3>
                        <x-badge>3 TAKE</x-badge>
                    </div>
                    <p class="text-xs text-neutral-500 font-light">Malang &times; Bandung &bull; 03 Okt 2026</p>
                </div>

                <div class="mt-4 pt-3 border-t border-neutral-200 flex items-center justify-between gap-2">
                    <x-button size="sm" class="flex-1" type="button" onclick="showToast('Mengunduh strip foto PNG resolusi penuh...', 'success')">
                        Unduh PNG
                    </x-button>
                    <x-button variant="secondary" size="sm" class="px-2.5" type="button" onclick="copySessionLink('https://seframe.local/strip/SF-C4920')" title="Salin tautan">
                        <svg class="w-3.5 h-3.5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M10 13a5 5 0 0 0 7.54.54l3-3a5 5 0 0 0-7.07-7.07l-1.72 1.71"></path><path d="M14 11a5 5 0 0 0-7.54-.54l-3 3a5 5 0 0 0 7.07 7.07l1.71-1.71"></path></svg>
                    </x-button>
                </div>
            </div>

            <!-- Strip Item 2: Duo Split -->
            <div class="bg-white border border-black p-4 flex flex-col justify-between transition-colors hover:bg-neutral-50/50">
                <div>
                    <div class="bg-neutral-100 border border-neutral-300 p-3 mb-3 flex flex-col items-center">
                        <div class="w-36 bg-white border border-black p-2 flex flex-col gap-1.5">
                            <div class="grid grid-cols-2 gap-1 bg-neutral-50 border border-neutral-200 h-16 items-center p-1 text-center">
                                <div class="font-mono text-[9px] bg-neutral-200 h-full flex items-center justify-center">KAMU</div>
                                <div class="font-mono text-[9px] bg-neutral-200 h-full flex items-center justify-center">Elmira</div>
                            </div>
                            <div class="grid grid-cols-2 gap-1 bg-neutral-50 border border-neutral-200 h-16 items-center p-1 text-center">
                                <div class="font-mono text-[9px] bg-neutral-200 h-full flex items-center justify-center">KAMU</div>
                                <div class="font-mono text-[9px] bg-neutral-200 h-full flex items-center justify-center">Elmira</div>
                            </div>
                            <div class="text-[7px] font-serif italic text-center pt-1 border-t border-neutral-200">
                                Dua Kota Satu Cerita
                            </div>
                        </div>
                    </div>

                    <div class="flex items-center justify-between mb-1">
                        <h3 class="text-sm font-medium text-black">Duo Split Edition</h3>
                        <x-badge variant="mint">LDR BEST</x-badge>
                    </div>
                    <p class="text-xs text-neutral-500 font-light">Malang &times; Bandung &bull; 01 Okt 2026</p>
                </div>

                <div class="mt-4 pt-3 border-t border-neutral-200 flex items-center justify-between gap-2">
                    <x-button size="sm" class="flex-1" type="button" onclick="showToast('Mengunduh strip foto PNG resolusi penuh...', 'success')">
                        Unduh PNG
                    </x-button>
                    <x-button variant="secondary" size="sm" class="px-2.5" type="button" onclick="copySessionLink('https://seframe.local/strip/SF-D8820')" title="Salin tautan">
                        <svg class="w-3.5 h-3.5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M10 13a5 5 0 0 0 7.54.54l3-3a5 5 0 0 0-7.07-7.07l-1.72 1.71"></path><path d="M14 11a5 5 0 0 0-7.54-.54l-3 3a5 5 0 0 0 7.07 7.07l1.71-1.71"></path></svg>
                    </x-button>
                </div>
            </div>

            <!-- Strip Item 3: Film Roll -->
            <div class="bg-white border border-black p-4 flex flex-col justify-between transition-colors hover:bg-neutral-50/50">
                <div>
                    <div class="bg-neutral-100 border border-neutral-300 p-3 mb-3 flex flex-col items-center">
                        <div class="w-36 bg-neutral-900 text-white border border-black p-2 flex flex-col gap-1.5">
                            <div class="flex justify-between text-[7px] font-mono text-neutral-400">
                                <span>KODAK 400</span><span>#24A</span>
                            </div>
                            <div class="h-14 bg-neutral-800 border border-neutral-700 flex items-center justify-around px-2 text-[11px] font-mono">
                                <span class="inline-flex items-center gap-1 text-neutral-300">
                                    <svg class="w-3 h-3 text-neutral-300" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                                        <rect x="2" y="2" width="20" height="20" rx="2.18" ry="2.18"/>
                                        <line x1="7" y1="2" x2="7" y2="22"/>
                                        <line x1="17" y1="2" x2="17" y2="22"/>
                                        <line x1="2" y1="12" x2="22" y2="12"/>
                                    </svg>
                                    MLG
                                </span>
                                <span class="inline-flex items-center gap-1 text-neutral-300">
                                    <svg class="w-3 h-3 text-neutral-300" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                                        <rect x="2" y="2" width="20" height="20" rx="2.18" ry="2.18"/>
                                        <line x1="7" y1="2" x2="7" y2="22"/>
                                        <line x1="17" y1="2" x2="17" y2="22"/>
                                        <line x1="2" y1="12" x2="22" y2="12"/>
                                    </svg>
                                    BDG
                                </span>
                            </div>
                            <div class="h-14 bg-neutral-800 border border-neutral-700 flex items-center justify-around px-2 text-[11px] font-mono">
                                <span class="inline-flex items-center gap-1 text-neutral-300">
                                    <svg class="w-3 h-3 text-amber-300" viewBox="0 0 24 24" fill="currentColor">
                                        <polygon points="12 2 15.09 8.26 22 9.27 17 14.14 18.18 21.02 12 17.77 5.82 21.02 7 14.14 2 9.27 8.91 8.26 12 2"/>
                                    </svg>
                                    MLG
                                </span>
                                <span class="inline-flex items-center gap-1 text-neutral-300">
                                    <svg class="w-3 h-3 text-amber-300" viewBox="0 0 24 24" fill="currentColor">
                                        <polygon points="12 2 15.09 8.26 22 9.27 17 14.14 18.18 21.02 12 17.77 5.82 21.02 7 14.14 2 9.27 8.91 8.26 12 2"/>
                                    </svg>
                                    BDG
                                </span>
                            </div>
                            <div class="text-[7px] font-mono text-neutral-400 text-center pt-0.5">
                                35MM FILM STRIP
                            </div>
                        </div>
                    </div>

                    <div class="flex items-center justify-between mb-1">
                        <h3 class="text-sm font-medium text-black">Film Reel Vintage</h3>
                        <x-badge>ANALOG</x-badge>
                    </div>
                    <p class="text-xs text-neutral-500 font-light">Surabaya &times; Jakarta &bull; 28 Sep 2026</p>
                </div>

                <div class="mt-4 pt-3 border-t border-neutral-200 flex items-center justify-between gap-2">
                    <x-button size="sm" class="flex-1" type="button" onclick="showToast('Mengunduh strip foto PNG resolusi penuh...', 'success')">
                        Unduh PNG
                    </x-button>
                    <x-button variant="secondary" size="sm" class="px-2.5" type="button" onclick="copySessionLink('https://seframe.local/strip/SF-F1049')" title="Salin tautan">
                        <svg class="w-3.5 h-3.5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M10 13a5 5 0 0 0 7.54.54l3-3a5 5 0 0 0-7.07-7.07l-1.72 1.71"></path><path d="M14 11a5 5 0 0 0-7.54-.54l-3 3a5 5 0 0 0 7.07 7.07l1.71-1.71"></path></svg>
                    </x-button>
                </div>
            </div>

            <!-- Strip Item 4: Polaroid Memory -->
            <div class="bg-white border border-black p-4 flex flex-col justify-between transition-colors hover:bg-neutral-50/50">
                <div>
                    <div class="bg-neutral-100 border border-neutral-300 p-3 mb-3 flex flex-col items-center">
                        <div class="w-32 bg-white border border-black p-2 pb-6">
                            <div class="h-24 bg-neutral-200 border border-neutral-300 flex items-center justify-around px-2 text-xs">
                                <svg class="w-4 h-4 text-neutral-700" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.75" stroke-linecap="round" stroke-linejoin="round">
                                    <path d="M23 19a2 2 0 0 1-2 2H3a2 2 0 0 1-2-2V8a2 2 0 0 1 2-2h4l2-3h6l2 3h4a2 2 0 0 1 2 2z"/>
                                    <circle cx="12" cy="13" r="4"/>
                                </svg>
                                <span class="font-serif italic text-xs">Always close &hearts;</span>
                            </div>
                        </div>
                    </div>

                    <div class="flex items-center justify-between mb-1">
                        <h3 class="text-sm font-medium text-black">Polaroid Keepsake</h3>
                        <x-badge>SQUARE</x-badge>
                    </div>
                    <p class="text-xs text-neutral-500 font-light">Malang &times; Bandung &bull; 25 Sep 2026</p>
                </div>

                <div class="mt-4 pt-3 border-t border-neutral-200 flex items-center justify-between gap-2">
                    <x-button size="sm" class="flex-1" type="button" onclick="showToast('Mengunduh strip foto PNG resolusi penuh...', 'success')">
                        Unduh PNG
                    </x-button>
                    <x-button variant="secondary" size="sm" class="px-2.5" type="button" onclick="copySessionLink('https://seframe.local/strip/SF-P9932')" title="Salin tautan">
                        <svg class="w-3.5 h-3.5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M10 13a5 5 0 0 0 7.54.54l3-3a5 5 0 0 0-7.07-7.07l-1.72 1.71"></path><path d="M14 11a5 5 0 0 0-7.54-.54l-3 3a5 5 0 0 0 7.07 7.07l1.71-1.71"></path></svg>
                    </x-button>
                </div>
            </div>
        </div>
    </div>

    <!-- Section: Templat Bingkai Tersedia -->
    <div id="templat-tersedia" class="border border-black bg-white p-6 sm:p-8 lg:p-10">
        <div class="flex justify-between items-center mb-6 pb-4 border-b border-black">
            <div>
                <span class="text-xs uppercase tracking-widest text-neutral-500 font-mono">DESAIN SIAP PAKAI</span>
                <h2 class="font-sans font-medium text-2xl text-black tracking-tight mt-1">Pilih Frame untuk Sesi Berikutnya</h2>
            </div>
            <a href="{{ route('frames.index') }}" class="text-xs font-mono font-medium text-black underline">Lihat Semua Frame &rarr;</a>
        </div>

        <div class="grid grid-cols-2 sm:grid-cols-3 lg:grid-cols-6 gap-3">
            <div class="border border-black p-3 text-center bg-neutral-50 hover:bg-white cursor-pointer transition">
                <span class="text-xs font-medium block text-black">Classic Strip</span>
                <span class="text-[10px] text-neutral-500 font-mono">3 Take Vertikal</span>
            </div>
            <div class="border border-black p-3 text-center bg-neutral-50 hover:bg-white cursor-pointer transition">
                <span class="text-xs font-medium block text-black">Duo Split</span>
                <span class="text-[10px] text-teal-700 font-mono font-medium">Special LDR</span>
            </div>
            <div class="border border-black p-3 text-center bg-neutral-50 hover:bg-white cursor-pointer transition">
                <span class="text-xs font-medium block text-black">Film Roll</span>
                <span class="text-[10px] text-neutral-500 font-mono">Kodak 400</span>
            </div>
            <div class="border border-black p-3 text-center bg-neutral-50 hover:bg-white cursor-pointer transition">
                <span class="text-xs font-medium block text-black">Polaroid</span>
                <span class="text-[10px] text-neutral-500 font-mono">Square 1:1</span>
            </div>
            <div class="border border-black p-3 text-center bg-neutral-50 hover:bg-white cursor-pointer transition">
                <span class="text-xs font-medium block text-black">Arch Modern</span>
                <span class="text-[10px] text-neutral-500 font-mono">Lengkung Estetik</span>
            </div>
            <div class="border border-black p-3 text-center bg-neutral-50 hover:bg-white cursor-pointer transition">
                <span class="text-xs font-medium block text-black">Pastel Dots</span>
                <span class="text-[10px] text-neutral-500 font-mono">Warna Ceria</span>
            </div>
        </div>
    </div>

    <!-- Section: Paket & Kuota -->
    <div id="paket-kuota" class="border border-black p-6 sm:p-8 lg:p-10 flex flex-col md:flex-row justify-between items-start md:items-center gap-6 bg-gradient-to-r from-neutral-50 via-white to-emerald-50/30">
        <div>
            <div class="flex items-center gap-2 mb-2">
                <x-badge variant="mint">DOMPET TOKEN</x-badge>
                <span class="font-mono text-xs text-neutral-500">SALDO: {{ number_format($wallet->token_balance ?? 0, 0, ',', '.') }} TOKEN</span>
            </div>
            <h3 class="font-sans font-medium text-xl text-black">Ingin menggunakan bingkai eksklusif kreator &amp; bonus promo?</h3>
            <p class="font-sans font-light text-neutral-600 text-sm mt-1 max-w-xl leading-relaxed">
                Top-up token instan via Midtrans Snap (QRIS, Virtual Account, e-Wallet) dan dapatkan bonus token otomatis dari promo yang sedang aktif.
            </p>
        </div>

        <x-button class="h-11 px-6 text-xs whitespace-nowrap" href="{{ route('topup.index') }}">
            Top Up Token Sekarang &rarr;
        </x-button>
    </div>

    <!-- Modal Buat Sesi Baru (DESIGN.md: Flat Hairline Border, Rounded 16px Inputs) -->
    <div id="modal-create-session" class="fixed inset-0 z-50 hidden items-center justify-center p-4 bg-black/60 backdrop-blur-xs">
        <div class="bg-white border border-black max-w-md w-full p-6 sm:p-8 flex flex-col animate-modal-in">
            <div class="flex items-center justify-between pb-3 border-b border-black mb-5">
                <h3 class="font-sans font-medium text-lg text-black">Buat Sesi Photobooth Baru</h3>
                <button type="button" onclick="closeCreateSessionModal()" class="w-7 h-7 rounded-full border border-black flex items-center justify-center text-sm hover:bg-black hover:text-white transition">&times;</button>
            </div>

            <p class="text-xs text-neutral-600 font-light mb-5 leading-relaxed">
                Tautan unik sesi akan dibuatkan secara instan. Kirim tautan ke pasangan atau temanmu agar bisa foto serentak.
            </p>

            <div class="form-group">
                <label class="form-label">Pilih Templat Awal</label>
                <select class="form-input">
                    <option value="classic">Classic Strip (3 Cut Vertikal)</option>
                    <option value="duo" selected>Duo Split (LDR Special)</option>
                    <option value="film">Film Roll 400</option>
                    <option value="polaroid">Polaroid</option>
                    <option value="arch">Arch Edition</option>
                </select>
            </div>

            <div class="form-group mb-6">
                <label class="form-label">Nama Sesi (Opsional)</label>
                <input type="text" placeholder="Contoh: Kencan Virtual Malang - Bandung" class="form-input" value="Kencan Virtual #{{ rand(100, 999) }}">
            </div>

            <div class="flex gap-2.5">
                <x-button variant="secondary" class="flex-1" type="button" onclick="closeCreateSessionModal()">Batal</x-button>
                <x-button class="flex-1 text-center justify-center" href="{{ route('home') }}#frame">Mulai Sesi &rarr;</x-button>
            </div>
        </div>
    </div>

    <!-- Modal Gabung Sesi -->
    <div id="modal-join-session" class="fixed inset-0 z-50 hidden items-center justify-center p-4 bg-black/60 backdrop-blur-xs">
        <div class="bg-white border border-black max-w-md w-full p-6 sm:p-8 flex flex-col animate-modal-in">
            <div class="flex items-center justify-between pb-3 border-b border-black mb-5">
                <h3 class="font-sans font-medium text-lg text-black">Gabung ke Sesi Teman</h3>
                <button type="button" onclick="closeJoinSessionModal()" class="w-7 h-7 rounded-full border border-black flex items-center justify-center text-sm hover:bg-black hover:text-white transition">&times;</button>
            </div>

            <p class="text-xs text-neutral-600 font-light mb-5 leading-relaxed">
                Masukkan 6 karakter kode ruangan yang dibagikan oleh pasangan atau sahabatmu.
            </p>

            <form method="POST" action="{{ route('user.sessions.join') }}">
                @csrf
                <div class="form-group mb-6">
                    <label class="form-label">Kode Ruangan</label>
                    <input type="text" name="code" placeholder="Misal: SF-84920" class="form-input font-mono uppercase tracking-wider text-base" maxlength="10" required>
                </div>

                <div class="flex gap-2.5">
                    <x-button variant="secondary" class="flex-1" type="button" onclick="closeJoinSessionModal()">Batal</x-button>
                    <x-button class="flex-1 text-center justify-center" type="submit">Masuk Ruangan &rarr;</x-button>
                </div>
            </form>
        </div>
    </div>

    <script>
        function openCreateSessionModal() {
            const modal = document.getElementById('modal-create-session');
            if (modal) {
                modal.classList.remove('hidden');
                modal.classList.add('flex');
            }
        }
        function closeCreateSessionModal() {
            const modal = document.getElementById('modal-create-session');
            if (modal) {
                modal.classList.add('hidden');
                modal.classList.remove('flex');
            }
        }

        function openJoinSessionModal() {
            const modal = document.getElementById('modal-join-session');
            if (modal) {
                modal.classList.remove('hidden');
                modal.classList.add('flex');
            }
        }
        function closeJoinSessionModal() {
            const modal = document.getElementById('modal-join-session');
            if (modal) {
                modal.classList.add('hidden');
                modal.classList.remove('flex');
            }
        }

        function copySessionLink(url) {
            if (navigator.clipboard) {
                navigator.clipboard.writeText(url).then(() => {
                    showToast('Tautan sesi berhasil disalin ke clipboard!', 'success');
                }).catch(() => {
                    modalAlert({
                        title: 'Tautan Sesi Bilik',
                        message: 'Tautan sesi Anda:\n' + url,
                        type: 'info'
                    });
                });
            } else {
                modalAlert({
                    title: 'Tautan Sesi Bilik',
                    message: 'Tautan sesi Anda:\n' + url,
                    type: 'info'
                });
            }
        }

        async function confirmDeleteSession(title) {
            const confirmed = await modalConfirm({
                title: 'Hapus Sesi Bilik Foto?',
                message: `Apakah Anda yakin ingin menghapus "${title}" beserta seluruh foto di dalamnya secara permanen dari database?\n\nTindakan ini tidak dapat dibatalkan.`,
                confirmText: 'Ya, Hapus Permanen',
                cancelText: 'Batal',
                type: 'danger',
                isDanger: true,
                badge: 'HAPUS SESI'
            });

            if (confirmed) {
                document.getElementById('delete-session-form').submit();
            }
        }
    </script>
</div>
@endsection