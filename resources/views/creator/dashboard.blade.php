@extends('layouts.app')
@section('title', 'Dashboard Creator')

@section('content')
<!-- Header Banner -->
<div class="bg-white border border-black p-6 md:p-8 shadow-[6px_6px_0px_#000000] mb-8">
    <div class="flex flex-col md:flex-row justify-between items-start md:items-center gap-6">
        <div>
            <div class="flex items-center gap-2 mb-2">
                <span class="badge-mint text-xs">STUDIO KREATOR</span>
                <span class="font-mono text-xs text-neutral-500 uppercase tracking-wider">FRAME &amp; STICKER DESIGN</span>
            </div>
            <h1 class="font-sans font-medium text-3xl sm:text-4xl text-black tracking-tight mb-2">
                Creator Design Studio
            </h1>
            <p class="font-sans font-light text-neutral-600 text-sm sm:text-base max-w-2xl leading-relaxed">
                Rancang dan terbitkan templat bingkai photobooth baru, buat stiker doodle tematik untuk LDR, dan pantau seberapa sering karya desainmu dipakai pengguna.
            </p>
        </div>

        <button type="button" onclick="alert('Membuka Canvas Frame Builder...')" class="btn-primary h-11 px-6 text-sm gap-2 shadow-[2px_2px_0px_#000000]">
            <svg class="w-4 h-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><line x1="12" y1="5" x2="12" y2="19"></line><line x1="5" y1="12" x2="19" y2="12"></line></svg>
            <span>+ Rancang Frame Baru</span>
        </button>
    </div>
</div>

<!-- 4 Key Creator Metrics -->
<div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-4 mb-8">
    <div class="bg-white border border-black p-5 flex flex-col justify-between hover:shadow-[4px_4px_0px_#000000] transition">
        <span class="font-mono text-xs text-neutral-500 uppercase tracking-wider mb-2">TEMPLAT DITERBITKAN</span>
        <div>
            <div class="text-3xl font-semibold text-black tracking-tight">8 Bingkai</div>
            <div class="text-xs font-light text-neutral-500 mt-1">6 Publik, 2 Draf Pengujian</div>
        </div>
        <div class="mt-4 pt-3 border-t border-neutral-100 text-[11px] font-mono text-neutral-600">
            STATUS: SEMUA AKTIF
        </div>
    </div>

    <div class="bg-white border border-black p-5 flex flex-col justify-between hover:shadow-[4px_4px_0px_#000000] transition">
        <span class="font-mono text-xs text-neutral-500 uppercase tracking-wider mb-2">TOTAL DIGUNAKAN</span>
        <div>
            <div class="text-3xl font-semibold text-black tracking-tight">3,490 Kali</div>
            <div class="text-xs font-light text-neutral-500 mt-1">Digunakan dalam sesi photobooth</div>
        </div>
        <div class="mt-4 pt-3 border-t border-neutral-100 text-[11px] font-mono text-teal-700 font-semibold">
            +320 MINGGU INI
        </div>
    </div>

    <div class="bg-white border border-black p-5 flex flex-col justify-between hover:shadow-[4px_4px_0px_#000000] transition">
        <span class="font-mono text-xs text-neutral-500 uppercase tracking-wider mb-2">ROYALTI &amp; TIP</span>
        <div>
            <div class="text-3xl font-semibold text-black tracking-tight">Rp 840.000</div>
            <div class="text-xs font-light text-neutral-500 mt-1">Dari pembelian paket Premium</div>
        </div>
        <div class="mt-4 pt-3 border-t border-neutral-100 text-[11px] font-mono text-neutral-600">
            DAPAT DITARIK: RP 520.000
        </div>
    </div>

    <div class="bg-white border border-black p-5 flex flex-col justify-between hover:shadow-[4px_4px_0px_#000000] transition">
        <span class="font-mono text-xs text-neutral-500 uppercase tracking-wider mb-2">RATING TEMPLAT</span>
        <div>
            <div class="text-3xl font-semibold text-black tracking-tight">4.9 / 5.0</div>
            <div class="text-xs font-light text-neutral-500 mt-1">Dari 420 review pengguna</div>
        </div>
        <div class="mt-4 pt-3 border-t border-neutral-100 text-[11px] font-mono text-teal-700 font-semibold">
            TOP CREATOR TIER
        </div>
    </div>
</div>

<!-- Creator Frame Library -->
<div class="bg-white border border-black p-6 md:p-8 mb-8 shadow-[6px_6px_0px_#000000]">
    <div class="flex justify-between items-center mb-6">
        <div>
            <h2 class="font-sans font-medium text-xl text-black">Katalog Templat Karyamu</h2>
            <p class="text-xs text-neutral-500 font-light mt-0.5">Kelola susunan layout, slot foto, stiker, dan skema warna bingkai</p>
        </div>
    </div>

    <div class="grid grid-cols-1 md:grid-cols-3 gap-6">
        <!-- Frame Card 1 -->
        <div class="border border-black p-4 bg-neutral-50 flex flex-col justify-between">
            <div>
                <div class="h-32 bg-white border border-neutral-300 mb-3 flex items-center justify-center font-mono text-xs text-neutral-500">
                    [Preview Duo Split LDR]
                </div>
                <div class="flex justify-between items-center mb-1">
                    <h3 class="font-medium text-sm text-black">Duo Split (LDR Edition)</h3>
                    <span class="badge-mint text-[10px]">PUBLIK</span>
                </div>
                <p class="text-xs text-neutral-500 font-light">Dipakai 1,840 kali &bull; Rating 4.9</p>
            </div>
            <div class="mt-4 pt-3 border-t border-neutral-200 flex gap-2">
                <button type="button" class="btn-secondary flex-1 h-7 text-xs bg-white">Edit Layout</button>
            </div>
        </div>

        <!-- Frame Card 2 -->
        <div class="border border-black p-4 bg-neutral-50 flex flex-col justify-between">
            <div>
                <div class="h-32 bg-neutral-900 text-white border border-black mb-3 flex items-center justify-center font-mono text-xs">
                    [Preview Kodak 400 Reel]
                </div>
                <div class="flex justify-between items-center mb-1">
                    <h3 class="font-medium text-sm text-black">Kodak 400 Film Reel</h3>
                    <span class="badge-mint text-[10px]">PREMIUM</span>
                </div>
                <p class="text-xs text-neutral-500 font-light">Dipakai 980 kali &bull; Rating 5.0</p>
            </div>
            <div class="mt-4 pt-3 border-t border-neutral-200 flex gap-2">
                <button type="button" class="btn-secondary flex-1 h-7 text-xs bg-white">Edit Layout</button>
            </div>
        </div>

        <!-- Frame Card 3 -->
        <div class="border border-black p-4 bg-neutral-50 flex flex-col justify-between">
            <div>
                <div class="h-32 bg-[#ffedbe] border border-black mb-3 flex items-center justify-center font-serif italic text-xs">
                    [Pastel Dots Romance]
                </div>
                <div class="flex justify-between items-center mb-1">
                    <h3 class="font-medium text-sm text-black">Pastel Dots Romance</h3>
                    <span class="badge-mint text-[10px]">PUBLIK</span>
                </div>
                <p class="text-xs text-neutral-500 font-light">Dipakai 670 kali &bull; Rating 4.8</p>
            </div>
            <div class="mt-4 pt-3 border-t border-neutral-200 flex gap-2">
                <button type="button" class="btn-secondary flex-1 h-7 text-xs bg-white">Edit Layout</button>
            </div>
        </div>
    </div>
</div>
@endsection