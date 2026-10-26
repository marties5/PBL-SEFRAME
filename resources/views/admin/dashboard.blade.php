@extends('layouts.app')
@section('title', 'Dashboard Superadmin - Control Plane')

@section('content')
<div class="space-y-10">
    <!-- Header Banner (DESIGN.md: Serif-Sans Split & Asymmetric Breathing Room) -->
    <div class="border border-black bg-white p-6 sm:p-8 lg:p-10">
        <div class="flex flex-col md:flex-row justify-between items-start md:items-center gap-6">
            <div class="max-w-2xl">
                <div class="flex items-center gap-2 mb-3 flex-wrap">
                    <x-badge variant="mint">ROOT ACCESS</x-badge>
                    <span class="font-mono text-xs text-neutral-500 uppercase tracking-wider">SYSTEM GOVERNANCE</span>
                </div>
                <h1 class="text-3xl sm:text-4xl text-black tracking-tight mb-2">
                    <span class="font-sans font-light">Superadmin</span>
                    <span class="font-serif italic font-normal ml-1">Control Plane.</span>
                </h1>
                <p class="font-sans font-light text-neutral-600 text-sm sm:text-base leading-relaxed">
                    Kelola ruang sesi photobooth, pantau koneksi WebRTC aktif, batas akses peran (Superadmin, Creator, User), dan pastikan kebijakan privasi lokal tetap terjaga.
                </p>
            </div>

            <div class="flex items-center gap-3 flex-shrink-0">
                <span class="badge-mint text-xs font-medium py-1.5 px-3.5">
                    <span class="inline-block w-1.5 h-1.5 rounded-full bg-teal-500 animate-pulse mr-1.5"></span>
                    SISTEM BERJALAN NORMAL
                </span>
            </div>
        </div>
    </div>

    <!-- 4 Key Admin Metrics (Flat Hairline Cards per DESIGN.md) -->
    <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-4 sm:gap-6">
        <x-stat-card 
            title="TOTAL PENGGUNA"
            value="1,248"
            subtext="Superadmin (1), Creator (3), User (1,244)"
            badge="+18 HARI INI"
            badgeType="mint"
            footer="TREN: NAIK 12% BULAN INI"
        />

        <x-stat-card 
            title="SESI AKTIF (WEBRTC)"
            value="42 Bilik"
            subtext="Kamera jarak jauh terhubung serentak"
            badge="LIVE"
            badgeType="mint"
            footer="LATENCY AVG: 38MS P99"
        />

        <x-stat-card 
            title="TEMPLAT TERPASANG"
            value="6 Desain"
            subtext="Classic, Polaroid, Film, Arch, Duo, Pastel"
            badge="AKTIF"
            badgeType="mono"
            footer="POPULER: DUO SPLIT (48%)"
        />

        <x-stat-card 
            title="KEAMANAN &amp; PRIVASI"
            value="0 Pelanggaran"
            subtext="Proses render 100% di browser pengguna"
            badge="AMAN"
            badgeType="mint"
            footer="CLIENT-SIDE LOSSLESS RENDER"
        />
    </div>

    <!-- Admin Activity Table -->
    <div class="border border-black bg-white p-6 sm:p-8 lg:p-10">
        <div class="flex flex-col sm:flex-row justify-between items-start sm:items-center gap-4 mb-6 pb-5 border-b border-black">
            <div>
                <h2 class="font-sans font-medium text-xl sm:text-2xl text-black tracking-tight">Aktivitas Bilik Photobooth Terkini</h2>
                <p class="text-xs sm:text-sm text-neutral-500 font-light mt-1">Sesi foto real-time yang sedang berlangsung antar kota</p>
            </div>
            <x-button variant="secondary" size="sm" class="flex-shrink-0" type="button">
                <svg class="w-3.5 h-3.5 mr-1.5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                    <polyline points="23 4 23 10 17 10"></polyline>
                    <polyline points="1 20 1 14 7 14"></polyline>
                    <path d="M3.51 9a9 9 0 0 1 14.85-3.36L23 10M1 14l4.64 4.36A9 9 0 0 0 20.49 15"></path>
                </svg>
                Refresh Data
            </x-button>
        </div>

        <div class="overflow-x-auto">
            <table class="w-full text-left text-xs border-collapse">
                <thead>
                    <tr class="border-b border-black font-mono text-neutral-500 uppercase bg-neutral-50">
                        <th class="py-3 px-4">Kode Bilik</th>
                        <th class="py-3 px-4">Host &amp; Lokasi</th>
                        <th class="py-3 px-4">Partner &amp; Lokasi</th>
                        <th class="py-3 px-4">Templat</th>
                        <th class="py-3 px-4">Take Ke</th>
                        <th class="py-3 px-4">Status</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-neutral-200">
                    <tr class="hover:bg-neutral-50 transition">
                        <td class="py-3.5 px-4 font-mono font-medium">SF-84920</td>
                        <td class="py-3.5 px-4 font-light">Rizky (Malang)</td>
                        <td class="py-3.5 px-4 font-light">Elmira (Bandung)</td>
                        <td class="py-3.5 px-4">Duo Split</td>
                        <td class="py-3.5 px-4 font-mono">4 / 10</td>
                        <td class="py-3.5 px-4"><x-badge variant="mint">AKTIF BERFOTO</x-badge></td>
                    </tr>
                    <tr class="hover:bg-neutral-50 transition">
                        <td class="py-3.5 px-4 font-mono font-medium">SF-51029</td>
                        <td class="py-3.5 px-4 font-light">Fajar (Jakarta)</td>
                        <td class="py-3.5 px-4 font-light">Citra (Yogyakarta)</td>
                        <td class="py-3.5 px-4">Film Roll 400</td>
                        <td class="py-3.5 px-4 font-mono">8 / 10</td>
                        <td class="py-3.5 px-4"><x-badge variant="mint">AKTIF BERFOTO</x-badge></td>
                    </tr>
                    <tr class="hover:bg-neutral-50 transition">
                        <td class="py-3.5 px-4 font-mono font-medium">SF-33918</td>
                        <td class="py-3.5 px-4 font-light">Dimas (Surabaya)</td>
                        <td class="py-3.5 px-4 font-light">Ayu (Bali)</td>
                        <td class="py-3.5 px-4">Classic Strip</td>
                        <td class="py-3.5 px-4 font-mono">3 / 6</td>
                        <td class="py-3.5 px-4"><x-badge>MENUNGGU COUNTDOWN</x-badge></td>
                    </tr>
                </tbody>
            </table>
        </div>
    </div>

    <!-- System Status Grid -->
    <div class="grid grid-cols-1 md:grid-cols-3 gap-4 sm:gap-6">
        <!-- WebRTC Health -->
        <div class="border border-black bg-white p-6 flex flex-col justify-between">
            <div>
                <div class="flex items-center justify-between mb-3">
                    <h3 class="font-mono text-[11px] text-neutral-500 uppercase font-semibold tracking-widest">WebRTC Engine</h3>
                    <x-badge variant="mint">ONLINE</x-badge>
                </div>
                <div class="text-3xl font-medium text-black font-sans">99.8%</div>
            </div>
            <div class="pt-4 border-t border-neutral-200 font-mono text-[11px] text-neutral-500 mt-4">
                UPTIME BULAN INI &bull; 0 DOWNTIME
            </div>
        </div>

        <!-- Canvas Compositor Health -->
        <div class="border border-black bg-white p-6 flex flex-col justify-between">
            <div>
                <div class="flex items-center justify-between mb-3">
                    <h3 class="font-mono text-[11px] text-neutral-500 uppercase font-semibold tracking-widest">Canvas Compositor</h3>
                    <x-badge variant="mint">AKTIF</x-badge>
                </div>
                <div class="text-3xl font-medium text-black font-sans">Client-Side</div>
            </div>
            <div class="pt-4 border-t border-neutral-200 font-mono text-[11px] text-neutral-500 mt-4">
                ZERO SERVER RENDER &bull; LOSSLESS 300DPI
            </div>
        </div>

        <!-- Privacy Compliance -->
        <div class="border border-black bg-white p-6 flex flex-col justify-between">
            <div>
                <div class="flex items-center justify-between mb-3">
                    <h3 class="font-mono text-[11px] text-neutral-500 uppercase font-semibold tracking-widest">Privacy Compliance</h3>
                    <x-badge variant="mint">AMAN</x-badge>
                </div>
                <div class="text-3xl font-medium text-black font-sans">0 Insiden</div>
            </div>
            <div class="pt-4 border-t border-neutral-200 font-mono text-[11px] text-teal-700 font-medium mt-4">
                ZERO CLOUD STORAGE EXPOSURE
            </div>
        </div>
    </div>
</div>
@endsection