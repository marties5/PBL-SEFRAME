@extends('layouts.app')
@section('title', 'Dashboard Photobooth')

@section('content')
<!-- Hero Welcome Section with Quick Actions -->
<div class="bg-white border border-black p-6 md:p-8 shadow-[6px_6px_0px_#000000] mb-8">
    <div class="flex flex-col lg:flex-row justify-between items-start lg:items-center gap-6">
        <div>
            <div class="flex items-center gap-2 mb-2">
                <span class="badge-mint text-xs">STUDIO PRIBADI</span>
                <span class="font-mono text-xs text-neutral-500 uppercase tracking-wider">LDR PHOTOROOM</span>
            </div>
            <h1 class="font-sans font-medium text-3xl sm:text-4xl text-black tracking-tight mb-2">
                Halo, {{ auth()->user()->name }} ✨
            </h1>
            <p class="font-sans font-light text-neutral-600 text-sm sm:text-base max-w-2xl leading-relaxed">
                Bilik photobooth online-mu siap. Hubungkan dua kamera dari lokasi berbeda, sinkronkan hitung mundur, dan abadikan momen berdua dalam satu bingkai.
            </p>
        </div>

        <!-- Quick CTAs -->
        <div class="flex flex-wrap sm:flex-nowrap items-center gap-3 w-full lg:w-auto">
            <button type="button" onclick="openCreateSessionModal()" class="btn-primary w-full sm:w-auto text-sm h-11 px-6 gap-2 shadow-[2px_2px_0px_#000000]">
                <svg class="w-4 h-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                    <line x1="12" y1="5" x2="12" y2="19"></line>
                    <line x1="5" y1="12" x2="19" y2="12"></line>
                </svg>
                <span>+ Buat Sesi Baru</span>
            </button>

            <button type="button" onclick="openJoinSessionModal()" class="btn-secondary w-full sm:w-auto text-sm h-11 px-5 gap-2 bg-white">
                <svg class="w-4 h-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                    <path d="M15 3h4a2 2 0 0 1 2 2v14a2 2 0 0 1-2 2h-4"></path>
                    <polyline points="10 17 15 12 10 7"></polyline>
                    <line x1="15" y1="12" x2="3" y2="12"></line>
                </svg>
                <span>Gabung Sesi Teman</span>
            </button>
        </div>
    </div>
</div>

<!-- 4 Key Stat Metrics -->
<div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-4 mb-8">
    <!-- Stat 1 -->
    <div class="bg-white border border-black p-5 flex flex-col justify-between hover:shadow-[4px_4px_0px_#000000] transition">
        <div class="flex justify-between items-start mb-3">
            <span class="font-mono text-xs text-neutral-500 uppercase tracking-wider">STATUS BILIK</span>
            <span class="w-2.5 h-2.5 rounded-full bg-[#3cd9b3] animate-pulse"></span>
        </div>
        <div>
            <div class="text-2xl font-semibold text-black tracking-tight">Kamera Siap</div>
            <div class="text-xs font-light text-neutral-500 mt-1">WebRTC &amp; Canvas Sinkron</div>
        </div>
        <div class="mt-4 pt-3 border-t border-neutral-100 flex items-center justify-between text-[11px] font-mono text-neutral-600">
            <span>PERAMBAN</span>
            <span class="font-semibold text-black">CHROME / SAFARI</span>
        </div>
    </div>

    <!-- Stat 2 -->
    <div class="bg-white border border-black p-5 flex flex-col justify-between hover:shadow-[4px_4px_0px_#000000] transition">
        <div class="flex justify-between items-start mb-3">
            <span class="font-mono text-xs text-neutral-500 uppercase tracking-wider">SISA KUOTA TAKE</span>
            <span class="text-xs font-mono font-bold text-teal-800 bg-emerald-50 px-2 py-0.5 rounded border border-[#3cd9b3]/40">8 / 10</span>
        </div>
        <div>
            <div class="text-2xl font-semibold text-black tracking-tight">8 Jepretan</div>
            <div class="text-xs font-light text-neutral-500 mt-1">Paket Gratis (Reset tiap 24 jam)</div>
        </div>
        <div class="mt-4 pt-3 border-t border-neutral-100 flex items-center justify-between text-[11px] font-mono text-neutral-600">
            <span>UPGRADE</span>
            <a href="#paket-kuota" class="font-semibold text-black underline">UNLIMITED &rarr;</a>
        </div>
    </div>

    <!-- Stat 3 -->
    <div class="bg-white border border-black p-5 flex flex-col justify-between hover:shadow-[4px_4px_0px_#000000] transition">
        <div class="flex justify-between items-start mb-3">
            <span class="font-mono text-xs text-neutral-500 uppercase tracking-wider">SESI SELESAI</span>
            <svg class="w-4 h-4 text-neutral-400" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><circle cx="12" cy="12" r="10"/><polyline points="12 6 12 12 14 14"/></svg>
        </div>
        <div>
            <div class="text-2xl font-semibold text-black tracking-tight">4 Sesi</div>
            <div class="text-xs font-light text-neutral-500 mt-1">Malang &times; Bandung &amp; Sahabat</div>
        </div>
        <div class="mt-4 pt-3 border-t border-neutral-100 flex items-center justify-between text-[11px] font-mono text-neutral-600">
            <span>TERAKHIR</span>
            <span class="font-semibold text-black">2 HARI LALU</span>
        </div>
    </div>

    <!-- Stat 4 -->
    <div class="bg-white border border-black p-5 flex flex-col justify-between hover:shadow-[4px_4px_0px_#000000] transition">
        <div class="flex justify-between items-start mb-3">
            <span class="font-mono text-xs text-neutral-500 uppercase tracking-wider">STRIP TERSIMPAN</span>
            <svg class="w-4 h-4 text-neutral-400" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M21 15v4a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2v-4"/><polyline points="7 10 12 15 17 10"/><line x1="12" y1="15" x2="12" y2="3"/></svg>
        </div>
        <div>
            <div class="text-2xl font-semibold text-black tracking-tight">16 Foto HD</div>
            <div class="text-xs font-light text-neutral-500 mt-1">Siap dicetak ukuran strip fisik</div>
        </div>
        <div class="mt-4 pt-3 border-t border-neutral-100 flex items-center justify-between text-[11px] font-mono text-neutral-600">
            <span>FORMAT</span>
            <span class="font-semibold text-black">PNG LOSSLESS</span>
        </div>
    </div>
</div>

<!-- Active Room Spotlight -->
<div class="bg-white border border-black p-6 md:p-8 mb-8 relative shadow-[6px_6px_0px_#000000]">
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
                    <h2 class="text-lg font-medium text-black">Bilik Foto Aktif: Sesi LDR #MLG-BDG</h2>
                    <span class="badge-mint text-[10px] py-0.5 px-2">LIVE ROOM</span>
                </div>
                <p class="text-xs text-neutral-500 font-light mt-0.5">Kode Ruangan: <span class="font-mono font-bold text-black">SF-84920</span> &bull; Dibuat oleh Anda</p>
            </div>
        </div>

        <div class="flex items-center gap-2.5 w-full md:w-auto">
            <button type="button" onclick="copySessionLink('https://seframe.local/room/SF-84920')" class="btn-secondary h-9 px-4 text-xs bg-white gap-2 flex-1 md:flex-initial">
                <svg class="w-3.5 h-3.5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><rect x="9" y="9" width="13" height="13" rx="2" ry="2"></rect><path d="M5 15H4a2 2 0 0 1-2-2V4a2 2 0 0 1 2-2h9a2 2 0 0 1 2 2v1"></path></svg>
                <span>Salin Tautan Undangan</span>
            </button>
            <a href="{{ route('home') }}#frame" class="btn-primary h-9 px-5 text-xs gap-2 flex-1 md:flex-initial">
                <span>Masuk Bilik Foto &rarr;</span>
            </a>
        </div>
    </div>

    <!-- Active Room Participants & Cam Feeds -->
    <div class="grid grid-cols-1 md:grid-cols-2 gap-4 mt-6">
        <!-- Participant 1 -->
        <div class="bg-neutral-50 border border-neutral-300 p-4 flex items-center justify-between">
            <div class="flex items-center gap-3">
                <div class="w-10 h-10 rounded-full border border-black bg-white flex items-center justify-center font-bold text-sm">
                    {{ strtoupper(substr(auth()->user()->name, 0, 1)) }}
                </div>
                <div>
                    <div class="text-sm font-medium text-black">{{ auth()->user()->name }} (Kamu)</div>
                    <div class="text-xs font-mono text-neutral-500">Kamera Depan 1080p &bull; Malang</div>
                </div>
            </div>
            <span class="inline-flex items-center gap-1.5 text-xs text-teal-700 font-mono font-semibold">
                <span class="w-2 h-2 rounded-full bg-[#3cd9b3]"></span> TERHUBUNG
            </span>
        </div>

        <!-- Participant 2 -->
        <div class="bg-neutral-50 border border-neutral-300 p-4 flex items-center justify-between">
            <div class="flex items-center gap-3">
                <div class="w-10 h-10 rounded-full border border-black bg-white flex items-center justify-center font-bold text-sm">
                    N
                </div>
                <div>
                    <div class="text-sm font-medium text-black">Nadia (Partner)</div>
                    <div class="text-xs font-mono text-neutral-500">Kamera Laptop &bull; Bandung</div>
                </div>
            </div>
            <span class="inline-flex items-center gap-1.5 text-xs text-teal-700 font-mono font-semibold">
                <span class="w-2 h-2 rounded-full bg-[#3cd9b3]"></span> TERHUBUNG
            </span>
        </div>
    </div>
</div>

<!-- Section: Galeri Strip Kenangan -->
<div id="galeri-strip" class="mb-12">
    <div class="flex flex-wrap justify-between items-end gap-4 mb-6">
        <div>
            <span class="text-xs uppercase tracking-widest text-neutral-500 font-mono">KOLEKSI KENANGAN</span>
            <h2 class="font-sans font-medium text-2xl text-black tracking-tight mt-1">Galeri Strip Foto Terakhir</h2>
            <p class="font-sans font-light text-neutral-600 text-xs sm:text-sm">Hasil jepretan yang berhasil disinkronkan dan siap diunduh dalam resolusi penuh.</p>
        </div>

        <a href="{{ route('home') }}#frame" class="btn-secondary h-8 px-4 text-xs bg-white">
            Lihat Semua Foto (16)
        </a>
    </div>

    <!-- Strip Cards Grid -->
    <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-6">
        <!-- Strip Item 1: Classic Strip -->
        <div class="bg-white border border-black p-4 flex flex-col justify-between hover:shadow-[5px_5px_0px_#000000] transition group">
            <div>
                <!-- Mock Strip Preview -->
                <div class="bg-neutral-100 border border-neutral-300 p-2 mb-3 flex flex-col items-center">
                    <div class="w-36 bg-white border border-black p-2 flex flex-col gap-1.5 shadow-[2px_2px_0px_#000000]">
                        <div class="h-10 bg-neutral-100 border border-neutral-200 flex items-center justify-around px-2 text-xs">
                            <span>😊 MLG</span><span class="text-neutral-400">|</span><span>😊 BDG</span>
                        </div>
                        <div class="h-10 bg-neutral-100 border border-neutral-200 flex items-center justify-around px-2 text-xs">
                            <span>✌️ MLG</span><span class="text-neutral-400">|</span><span>✌️ BDG</span>
                        </div>
                        <div class="h-10 bg-neutral-100 border border-neutral-200 flex items-center justify-around px-2 text-xs">
                            <span>🫶 MLG</span><span class="text-neutral-400">|</span><span>🫶 BDG</span>
                        </div>
                        <div class="text-[7px] font-mono text-center pt-1 border-t border-neutral-200">
                            SEFRAME &bull; 03 OKT 2026
                        </div>
                    </div>
                </div>

                <div class="flex items-center justify-between mb-1">
                    <h3 class="text-sm font-medium text-black">Classic Strip #04</h3>
                    <span class="text-[10px] font-mono bg-neutral-100 border border-neutral-300 px-2 py-0.5">3 TAKE</span>
                </div>
                <p class="text-xs text-neutral-500 font-light">Malang &times; Bandung &bull; 03 Okt 2026</p>
            </div>

            <div class="mt-4 pt-3 border-t border-neutral-200 flex items-center justify-between gap-2">
                <button type="button" onclick="alert('Mengunduh strip foto PNG resolusi penuh...')" class="btn-primary flex-1 h-8 text-[11px]">
                    Unduh PNG
                </button>
                <button type="button" onclick="copySessionLink('https://seframe.local/strip/SF-C4920')" class="btn-secondary h-8 px-2.5 text-[11px] bg-white" title="Salin tautan">
                    <svg class="w-3.5 h-3.5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M10 13a5 5 0 0 0 7.54.54l3-3a5 5 0 0 0-7.07-7.07l-1.72 1.71"></path><path d="M14 11a5 5 0 0 0-7.54-.54l-3 3a5 5 0 0 0 7.07 7.07l1.71-1.71"></path></svg>
                </button>
            </div>
        </div>

        <!-- Strip Item 2: Duo Split -->
        <div class="bg-white border border-black p-4 flex flex-col justify-between hover:shadow-[5px_5px_0px_#000000] transition group">
            <div>
                <div class="bg-neutral-100 border border-neutral-300 p-2 mb-3 flex flex-col items-center">
                    <div class="w-36 bg-white border border-black p-2 flex flex-col gap-1.5 shadow-[2px_2px_0px_#000000]">
                        <div class="grid grid-cols-2 gap-1 bg-neutral-50 border border-neutral-200 h-16 items-center p-1 text-center">
                            <div class="font-mono text-[9px] bg-neutral-200 h-full flex items-center justify-center">KAMU</div>
                            <div class="font-mono text-[9px] bg-neutral-200 h-full flex items-center justify-center">NADIA</div>
                        </div>
                        <div class="grid grid-cols-2 gap-1 bg-neutral-50 border border-neutral-200 h-16 items-center p-1 text-center">
                            <div class="font-mono text-[9px] bg-neutral-200 h-full flex items-center justify-center">KAMU</div>
                            <div class="font-mono text-[9px] bg-neutral-200 h-full flex items-center justify-center">NADIA</div>
                        </div>
                        <div class="text-[7px] font-serif italic text-center pt-1 border-t border-neutral-200">
                            Dua Kota Satu Cerita
                        </div>
                    </div>
                </div>

                <div class="flex items-center justify-between mb-1">
                    <h3 class="text-sm font-medium text-black">Duo Split Edition</h3>
                    <span class="text-[10px] font-mono bg-emerald-50 text-teal-800 border border-[#3cd9b3]/40 px-2 py-0.5">LDR BEST</span>
                </div>
                <p class="text-xs text-neutral-500 font-light">Malang &times; Bandung &bull; 01 Okt 2026</p>
            </div>

            <div class="mt-4 pt-3 border-t border-neutral-200 flex items-center justify-between gap-2">
                <button type="button" onclick="alert('Mengunduh strip foto PNG resolusi penuh...')" class="btn-primary flex-1 h-8 text-[11px]">
                    Unduh PNG
                </button>
                <button type="button" onclick="copySessionLink('https://seframe.local/strip/SF-D8820')" class="btn-secondary h-8 px-2.5 text-[11px] bg-white" title="Salin tautan">
                    <svg class="w-3.5 h-3.5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M10 13a5 5 0 0 0 7.54.54l3-3a5 5 0 0 0-7.07-7.07l-1.72 1.71"></path><path d="M14 11a5 5 0 0 0-7.54-.54l-3 3a5 5 0 0 0 7.07 7.07l1.71-1.71"></path></svg>
                </button>
            </div>
        </div>

        <!-- Strip Item 3: Film Roll -->
        <div class="bg-white border border-black p-4 flex flex-col justify-between hover:shadow-[5px_5px_0px_#000000] transition group">
            <div>
                <div class="bg-neutral-100 border border-neutral-300 p-2 mb-3 flex flex-col items-center">
                    <div class="w-36 bg-neutral-900 text-white border border-black p-2 flex flex-col gap-1.5 shadow-[2px_2px_0px_#000000]">
                        <div class="flex justify-between text-[7px] font-mono text-neutral-400">
                            <span>KODAK 400</span><span>#24A</span>
                        </div>
                        <div class="h-14 bg-neutral-800 border border-neutral-700 flex items-center justify-around px-2 text-xs">
                            <span>🎬 MLG</span><span>🎬 BDG</span>
                        </div>
                        <div class="h-14 bg-neutral-800 border border-neutral-700 flex items-center justify-around px-2 text-xs">
                            <span>✨ MLG</span><span>✨ BDG</span>
                        </div>
                        <div class="text-[7px] font-mono text-neutral-400 text-center pt-0.5">
                            35MM FILM STRIP
                        </div>
                    </div>
                </div>

                <div class="flex items-center justify-between mb-1">
                    <h3 class="text-sm font-medium text-black">Film Reel Vintage</h3>
                    <span class="text-[10px] font-mono bg-neutral-100 border border-neutral-300 px-2 py-0.5">ANALOG</span>
                </div>
                <p class="text-xs text-neutral-500 font-light">Surabaya &times; Jakarta &bull; 28 Sep 2026</p>
            </div>

            <div class="mt-4 pt-3 border-t border-neutral-200 flex items-center justify-between gap-2">
                <button type="button" onclick="alert('Mengunduh strip foto PNG resolusi penuh...')" class="btn-primary flex-1 h-8 text-[11px]">
                    Unduh PNG
                </button>
                <button type="button" onclick="copySessionLink('https://seframe.local/strip/SF-F1049')" class="btn-secondary h-8 px-2.5 text-[11px] bg-white" title="Salin tautan">
                    <svg class="w-3.5 h-3.5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M10 13a5 5 0 0 0 7.54.54l3-3a5 5 0 0 0-7.07-7.07l-1.72 1.71"></path><path d="M14 11a5 5 0 0 0-7.54-.54l-3 3a5 5 0 0 0 7.07 7.07l1.71-1.71"></path></svg>
                </button>
            </div>
        </div>

        <!-- Strip Item 4: Polaroid Memory -->
        <div class="bg-white border border-black p-4 flex flex-col justify-between hover:shadow-[5px_5px_0px_#000000] transition group">
            <div>
                <div class="bg-neutral-100 border border-neutral-300 p-2 mb-3 flex flex-col items-center">
                    <div class="w-32 bg-white border border-black p-2 pb-6 shadow-[2px_2px_0px_#000000]">
                        <div class="h-24 bg-neutral-200 border border-neutral-300 flex items-center justify-around px-2 text-xs">
                            <span class="text-base">📸</span>
                            <span class="font-serif italic text-xs">Always close ♥</span>
                        </div>
                    </div>
                </div>

                <div class="flex items-center justify-between mb-1">
                    <h3 class="text-sm font-medium text-black">Polaroid Keepsake</h3>
                    <span class="text-[10px] font-mono bg-neutral-100 border border-neutral-300 px-2 py-0.5">SQUARE</span>
                </div>
                <p class="text-xs text-neutral-500 font-light">Malang &times; Bandung &bull; 25 Sep 2026</p>
            </div>

            <div class="mt-4 pt-3 border-t border-neutral-200 flex items-center justify-between gap-2">
                <button type="button" onclick="alert('Mengunduh strip foto PNG resolusi penuh...')" class="btn-primary flex-1 h-8 text-[11px]">
                    Unduh PNG
                </button>
                <button type="button" onclick="copySessionLink('https://seframe.local/strip/SF-P9932')" class="btn-secondary h-8 px-2.5 text-[11px] bg-white" title="Salin tautan">
                    <svg class="w-3.5 h-3.5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M10 13a5 5 0 0 0 7.54.54l3-3a5 5 0 0 0-7.07-7.07l-1.72 1.71"></path><path d="M14 11a5 5 0 0 0-7.54-.54l-3 3a5 5 0 0 0 7.07 7.07l1.71-1.71"></path></svg>
                </button>
            </div>
        </div>
    </div>
</div>

<!-- Section: Templat Bingkai Tersedia -->
<div id="templat-tersedia" class="bg-white border border-black p-6 md:p-8 mb-8 shadow-[6px_6px_0px_#000000]">
    <div class="flex justify-between items-center mb-6">
        <div>
            <span class="text-xs uppercase tracking-widest text-neutral-500 font-mono">DESAIN SIAP PAKAI</span>
            <h2 class="font-sans font-medium text-2xl text-black tracking-tight mt-1">Pilih Frame untuk Sesi Berikutnya</h2>
        </div>
        <a href="{{ route('home') }}#frame" class="text-xs font-mono font-medium text-black underline">Lihat Semua Frame &rarr;</a>
    </div>

    <div class="grid grid-cols-2 sm:grid-cols-3 lg:grid-cols-6 gap-3">
        <div class="border border-black p-3 text-center bg-neutral-50 hover:bg-white hover:shadow-[3px_3px_0px_#000000] cursor-pointer transition">
            <span class="text-xs font-medium block text-black">Classic Strip</span>
            <span class="text-[10px] text-neutral-500 font-mono">3 Take Vertikal</span>
        </div>
        <div class="border border-black p-3 text-center bg-neutral-50 hover:bg-white hover:shadow-[3px_3px_0px_#000000] cursor-pointer transition">
            <span class="text-xs font-medium block text-black">Duo Split</span>
            <span class="text-[10px] text-teal-700 font-mono font-semibold">Special LDR</span>
        </div>
        <div class="border border-black p-3 text-center bg-neutral-50 hover:bg-white hover:shadow-[3px_3px_0px_#000000] cursor-pointer transition">
            <span class="text-xs font-medium block text-black">Film Roll</span>
            <span class="text-[10px] text-neutral-500 font-mono">Kodak 400</span>
        </div>
        <div class="border border-black p-3 text-center bg-neutral-50 hover:bg-white hover:shadow-[3px_3px_0px_#000000] cursor-pointer transition">
            <span class="text-xs font-medium block text-black">Polaroid</span>
            <span class="text-[10px] text-neutral-500 font-mono">Square 1:1</span>
        </div>
        <div class="border border-black p-3 text-center bg-neutral-50 hover:bg-white hover:shadow-[3px_3px_0px_#000000] cursor-pointer transition">
            <span class="text-xs font-medium block text-black">Arch Modern</span>
            <span class="text-[10px] text-neutral-500 font-mono">Lengkung Estetik</span>
        </div>
        <div class="border border-black p-3 text-center bg-neutral-50 hover:bg-white hover:shadow-[3px_3px_0px_#000000] cursor-pointer transition">
            <span class="text-xs font-medium block text-black">Pastel Dots</span>
            <span class="text-[10px] text-neutral-500 font-mono">Warna Ceria</span>
        </div>
    </div>
</div>

<!-- Section: Paket & Kuota -->
<div id="paket-kuota" class="bg-gradient-to-r from-neutral-50 via-white to-emerald-50/40 border border-black p-6 md:p-8 flex flex-col md:flex-row justify-between items-start md:items-center gap-6">
    <div>
        <div class="flex items-center gap-2 mb-1">
            <span class="badge-mint text-[11px]">PAKET AKTIF</span>
            <span class="font-mono text-xs text-neutral-500">GRATIS (8/10 TAKE TERSISA)</span>
        </div>
        <h3 class="font-sans font-medium text-xl text-black">Ingin jepret sepuasnya tanpa batas take?</h3>
        <p class="font-sans font-light text-neutral-600 text-sm mt-1 max-w-xl">
            Upgrade ke Paket Satu Momen (Rp 15.000) untuk mendapatkan akses ke semua filter film analog, resolusi ultra HD cetak fisik, dan tanpa watermark.
        </p>
    </div>

    <a href="{{ route('home') }}#harga" class="btn-primary h-11 px-6 text-xs shadow-[3px_3px_0px_#000000] whitespace-nowrap">
        Upgrade Rp 15.000 / Sesi &rarr;
    </a>
</div>

<!-- Modal Buat Sesi Baru -->
<div id="modal-create-session" class="fixed inset-0 z-50 hidden items-center justify-center p-4 bg-black/60 backdrop-blur-sm">
    <div class="bg-white border border-black max-w-md w-full p-6 shadow-[8px_8px_0px_#000000] flex flex-col">
        <div class="flex items-center justify-between pb-3 border-b border-black mb-4">
            <h3 class="font-sans font-medium text-lg text-black">Buat Sesi Photobooth Baru</h3>
            <button type="button" onclick="closeCreateSessionModal()" class="w-7 h-7 rounded-full border border-black flex items-center justify-center text-sm hover:bg-black hover:text-white transition">&times;</button>
        </div>

        <p class="text-xs text-neutral-600 font-light mb-4">
            Tautan unik sesi akan dibuatkan secara instan. Kirim tautan ke pasangan atau temanmu agar bisa foto serentak.
        </p>

        <div class="mb-4">
            <label class="block text-xs font-mono uppercase text-neutral-500 mb-1">Pilih Templat Awal</label>
            <select class="w-full h-10 px-3 border border-black rounded-none text-xs bg-white focus:outline-none">
                <option value="classic">Classic Strip (3 Cut Vertikal)</option>
                <option value="duo" selected>Duo Split (LDR Special)</option>
                <option value="film">Film Roll 400</option>
                <option value="polaroid">Polaroid</option>
                <option value="arch">Arch Edition</option>
            </select>
        </div>

        <div class="mb-5">
            <label class="block text-xs font-mono uppercase text-neutral-500 mb-1">Nama Sesi (Opsional)</label>
            <input type="text" placeholder="Contoh: Kencan Virtual Malang - Bandung" class="w-full h-10 px-3 border border-black rounded-none text-xs focus:outline-none" value="Kencan Virtual #{{ rand(100, 999) }}">
        </div>

        <div class="flex gap-2">
            <button type="button" onclick="closeCreateSessionModal()" class="btn-secondary flex-1 h-10 text-xs bg-white">Batal</button>
            <a href="{{ route('home') }}#frame" class="btn-primary flex-1 h-10 text-xs text-center justify-center">Mulai Sesi Sekarang &rarr;</a>
        </div>
    </div>
</div>

<!-- Modal Gabung Sesi -->
<div id="modal-join-session" class="fixed inset-0 z-50 hidden items-center justify-center p-4 bg-black/60 backdrop-blur-sm">
    <div class="bg-white border border-black max-w-md w-full p-6 shadow-[8px_8px_0px_#000000] flex flex-col">
        <div class="flex items-center justify-between pb-3 border-b border-black mb-4">
            <h3 class="font-sans font-medium text-lg text-black">Gabung ke Sesi Teman</h3>
            <button type="button" onclick="closeJoinSessionModal()" class="w-7 h-7 rounded-full border border-black flex items-center justify-center text-sm hover:bg-black hover:text-white transition">&times;</button>
        </div>

        <p class="text-xs text-neutral-600 font-light mb-4">
            Masukkan 6 karakter kode ruangan yang dibagikan oleh pasangan atau sahabatmu.
        </p>

        <div class="mb-5">
            <label class="block text-xs font-mono uppercase text-neutral-500 mb-1">Kode Ruangan</label>
            <input type="text" placeholder="Misal: SF-84920" class="w-full h-11 px-3 border border-black rounded-none text-base font-mono uppercase tracking-wider focus:outline-none" maxlength="8">
        </div>

        <div class="flex gap-2">
            <button type="button" onclick="closeJoinSessionModal()" class="btn-secondary flex-1 h-10 text-xs bg-white">Batal</button>
            <a href="{{ route('home') }}#frame" class="btn-primary flex-1 h-10 text-xs text-center justify-center">Masuk ke Ruangan &rarr;</a>
        </div>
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
                alert('Tautan sesi berhasil disalin ke clipboard: ' + url);
            });
        } else {
            alert('Tautan sesi: ' + url);
        }
    }
</script>
@endsection