@extends('layouts.app')
@section('title', 'Dashboard Superadmin')

@section('content')
<!-- Header Banner -->
<div class="bg-white border border-black p-6 md:p-8 shadow-[6px_6px_0px_#000000] mb-8">
    <div class="flex flex-col md:flex-row justify-between items-start md:items-center gap-6">
        <div>
            <div class="flex items-center gap-2 mb-2">
                <span class="badge-mint text-xs">ROOT ACCESS</span>
                <span class="font-mono text-xs text-neutral-500 uppercase tracking-wider">SYSTEM GOVERNANCE</span>
            </div>
            <h1 class="font-sans font-medium text-3xl sm:text-4xl text-black tracking-tight mb-2">
                Superadmin Control Plane
            </h1>
            <p class="font-sans font-light text-neutral-600 text-sm sm:text-base max-w-2xl leading-relaxed">
                Kelola ruang sesi photobooth, pantau koneksi WebRTC aktif, batas akses peran (Superadmin, Creator, User), dan pastikan kebijakan privasi lokal tetap terjaga.
            </p>
        </div>

        <div class="flex items-center gap-3">
            <span class="font-mono text-xs bg-emerald-50 text-teal-800 border border-[#3cd9b3]/50 px-3 py-1.5 rounded-full font-semibold">
                &bull; SISTEM BERJALAN NORMAL
            </span>
        </div>
    </div>
</div>

<!-- 4 Key Admin Metrics -->
<div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-4 mb-8">
    <div class="bg-white border border-black p-5 flex flex-col justify-between hover:shadow-[4px_4px_0px_#000000] transition">
        <span class="font-mono text-xs text-neutral-500 uppercase tracking-wider mb-2">TOTAL PENGGUNA</span>
        <div>
            <div class="text-3xl font-semibold text-black tracking-tight">1,248</div>
            <div class="text-xs font-light text-neutral-500 mt-1">Superadmin (1), Creator (3), User (1,244)</div>
        </div>
        <div class="mt-4 pt-3 border-t border-neutral-100 text-[11px] font-mono text-teal-700 font-semibold">
            +18 PENGGUNA HARI INI
        </div>
    </div>

    <div class="bg-white border border-black p-5 flex flex-col justify-between hover:shadow-[4px_4px_0px_#000000] transition">
        <span class="font-mono text-xs text-neutral-500 uppercase tracking-wider mb-2">SESI AKTIF (WEBRTC)</span>
        <div>
            <div class="text-3xl font-semibold text-black tracking-tight">42 Bilik</div>
            <div class="text-xs font-light text-neutral-500 mt-1">Kamera jarak jauh terhubung serentak</div>
        </div>
        <div class="mt-4 pt-3 border-t border-neutral-100 text-[11px] font-mono text-neutral-600">
            LATENCY AVG: 38MS
        </div>
    </div>

    <div class="bg-white border border-black p-5 flex flex-col justify-between hover:shadow-[4px_4px_0px_#000000] transition">
        <span class="font-mono text-xs text-neutral-500 uppercase tracking-wider mb-2">TEMPLAT TERPASANG</span>
        <div>
            <div class="text-3xl font-semibold text-black tracking-tight">6 Desain</div>
            <div class="text-xs font-light text-neutral-500 mt-1">Classic, Polaroid, Film, Arch, Duo, Pastel</div>
        </div>
        <div class="mt-4 pt-3 border-t border-neutral-100 text-[11px] font-mono text-neutral-600">
            POPULER: DUO SPLIT (48%)
        </div>
    </div>

    <div class="bg-white border border-black p-5 flex flex-col justify-between hover:shadow-[4px_4px_0px_#000000] transition">
        <span class="font-mono text-xs text-neutral-500 uppercase tracking-wider mb-2">KEAMANAN &amp; PRIVASI</span>
        <div>
            <div class="text-3xl font-semibold text-black tracking-tight">0 Pelanggaran</div>
            <div class="text-xs font-light text-neutral-500 mt-1">Proses render 100% di browser pengguna</div>
        </div>
        <div class="mt-4 pt-3 border-t border-neutral-100 text-[11px] font-mono text-teal-700 font-semibold">
            CLIENT-SIDE LOSSLESS
        </div>
    </div>
</div>

<!-- Admin Management Tables -->
<div class="bg-white border border-black p-6 md:p-8 mb-8 shadow-[6px_6px_0px_#000000]">
    <div class="flex justify-between items-center mb-6">
        <div>
            <h2 class="font-sans font-medium text-xl text-black">Aktivitas Bilik Photobooth Terkini</h2>
            <p class="text-xs text-neutral-500 font-light mt-0.5">Sesi foto real-time yang sedang berlangsung antar kota</p>
        </div>
        <button type="button" class="btn-secondary h-8 px-3 text-xs bg-white">Refresh Data</button>
    </div>

    <div class="overflow-x-auto">
        <table class="w-full text-left text-xs border-collapse">
            <thead>
                <tr class="border-b border-black font-mono text-neutral-500 uppercase">
                    <th class="py-3 px-3">Kode Bilik</th>
                    <th class="py-3 px-3">Host &amp; Lokasi</th>
                    <th class="py-3 px-3">Partner &amp; Lokasi</th>
                    <th class="py-3 px-3">Templat</th>
                    <th class="py-3 px-3">Take Ke</th>
                    <th class="py-3 px-3">Status</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-neutral-200">
                <tr class="hover:bg-neutral-50">
                    <td class="py-3 px-3 font-mono font-bold">SF-84920</td>
                    <td class="py-3 px-3">Rizky (Malang)</td>
                    <td class="py-3 px-3">Nadia (Bandung)</td>
                    <td class="py-3 px-3">Duo Split</td>
                    <td class="py-3 px-3 font-mono">4 / 10</td>
                    <td class="py-3 px-3"><span class="badge-mint text-[10px]">AKTIF BERFOTO</span></td>
                </tr>
                <tr class="hover:bg-neutral-50">
                    <td class="py-3 px-3 font-mono font-bold">SF-51029</td>
                    <td class="py-3 px-3">Fajar (Jakarta)</td>
                    <td class="py-3 px-3">Citra (Yogyakarta)</td>
                    <td class="py-3 px-3">Film Roll 400</td>
                    <td class="py-3 px-3 font-mono">8 / 10</td>
                    <td class="py-3 px-3"><span class="badge-mint text-[10px]">AKTIF BERFOTO</span></td>
                </tr>
                <tr class="hover:bg-neutral-50">
                    <td class="py-3 px-3 font-mono font-bold">SF-33918</td>
                    <td class="py-3 px-3">Dimas (Surabaya)</td>
                    <td class="py-3 px-3">Ayu (Bali)</td>
                    <td class="py-3 px-3">Classic Strip</td>
                    <td class="py-3 px-3 font-mono">3 / 6</td>
                    <td class="py-3 px-3"><span class="text-neutral-500 font-mono text-[10px] bg-neutral-100 px-2 py-0.5 border border-neutral-300">MENUNGGU COUNTDOWN</span></td>
                </tr>
            </tbody>
        </table>
    </div>
</div>
@endsection