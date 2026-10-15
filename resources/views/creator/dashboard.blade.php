@extends('layouts.app')
@section('title', 'Dashboard Creator - Studio Desain Frame')

@section('content')
<div class="space-y-10">
    <!-- Header Banner (DESIGN.md: Serif-Sans Split & Asymmetric Breathing Room) -->
    <div class="border border-black bg-white p-6 sm:p-8 lg:p-10">
        <div class="flex flex-col md:flex-row justify-between items-start md:items-center gap-6">
            <div class="max-w-2xl">
                <div class="flex items-center gap-2 mb-3 flex-wrap">
                    <span class="badge-mint">STUDIO KREATOR</span>
                    <span class="font-mono text-xs text-neutral-500 uppercase tracking-wider">FRAME &amp; STICKER ENGINE</span>
                </div>
                <h1 class="text-3xl sm:text-4xl text-black tracking-tight mb-3">
                    <span class="font-sans font-light">Studio Desain</span>
                    <span class="font-serif italic font-normal ml-1">Bingkai Kanvas.</span>
                </h1>
                <p class="font-sans font-light text-neutral-600 text-sm sm:text-base leading-relaxed">
                    Rancang dan terbitkan templat bingkai photobooth baru, atur koordinat slot foto secara presisi, dan pantau penggunaan desain oleh peserta bilik foto online.
                </p>
            </div>

            <div class="flex items-center gap-3 w-full sm:w-auto flex-shrink-0">
                <a href="{{ route('creator.frames.create') }}" class="btn-primary w-full sm:w-auto">
                    <svg class="w-4 h-4 mr-2" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                        <line x1="12" y1="5" x2="12" y2="19"></line>
                        <line x1="5" y1="12" x2="19" y2="12"></line>
                    </svg>
                    <span>+ Rancang Frame Baru</span>
                </a>
            </div>
        </div>
    </div>

    <!-- 4 Key Creator Metrics (Flat Hairline Cards per DESIGN.md) -->
    <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-4 sm:gap-6">
        <x-stat-card 
            title="TEMPLAT DITERBITKAN"
            value="8 Bingkai"
            subtext="6 Publik aktif, 2 Draf pengujian"
            badge="ONLINE"
            badgeType="mint"
            footer="STATUS: SEMUA AKTIF"
        />

        <x-stat-card 
            title="TOTAL DIGUNAKAN"
            value="3,490 Kali"
            subtext="Digunakan dalam sesi photobooth"
            badge="+320 MGG"
            badgeType="mint"
            footer="TREN: NAIK 18% BULAN INI"
        />

        <x-stat-card 
            title="ROYALTI &amp; TIP"
            value="Rp 840.000"
            subtext="Dari pembelian paket &amp; poin premium"
            badge="SIAP TARIK"
            badgeType="mono"
            footer="DAPAT DITARIK: RP 520.000"
        />

        <x-stat-card 
            title="RATING TEMPLAT"
            value="4.9 / 5.0"
            subtext="Dari 420 ulasan pengguna studio"
            badge="TOP TIER"
            badgeType="mint"
            footer="PRESTASI: KREATOR UTAMA"
        />
    </div>

    <!-- Creator Frame Library -->
    <div class="border border-black bg-white p-6 sm:p-8 lg:p-10">
        <div class="flex flex-col sm:flex-row justify-between items-start sm:items-center gap-4 mb-8 pb-5 border-b border-black">
            <div>
                <h2 class="font-sans font-medium text-xl sm:text-2xl text-black tracking-tight">Katalog Templat Karyamu</h2>
                <p class="text-xs sm:text-sm text-neutral-500 font-light mt-1">Kelola susunan layout, slot foto, stiker, dan skema warna bingkai aktif</p>
            </div>
            <a href="{{ route('creator.frames.index') }}" class="btn-secondary btn-sm flex-shrink-0">
                Lihat Semua Frame &rarr;
            </a>
        </div>

        <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-6">
            <!-- Frame Card 1: Duo Split LDR -->
            <div class="border border-black bg-white rounded-none flex flex-col justify-between overflow-hidden transition-colors hover:bg-neutral-50/50">
                <div>
                    <!-- Visual Mockup Canvas -->
                    <div class="relative bg-neutral-100 p-6 border-b border-black flex items-center justify-center min-h-[220px] overflow-hidden" style="background-image: radial-gradient(#d4d4d4 1px, transparent 1px); background-size: 14px 14px;">
                        <!-- Frame Graphic Container -->
                        <div class="w-36 bg-white border border-black p-2 flex flex-col gap-2">
                            <div class="h-16 bg-neutral-100 border border-black flex flex-col items-center justify-center text-[9px] font-mono text-neutral-600 font-semibold">
                                <span>SLOT 1</span>
                                <span class="text-[7px] text-neutral-400">PARTISIPAN 1</span>
                            </div>
                            <div class="h-16 bg-neutral-100 border border-black flex flex-col items-center justify-center text-[9px] font-mono text-neutral-600 font-semibold">
                                <span>SLOT 2</span>
                                <span class="text-[7px] text-neutral-400">PARTISIPAN 2</span>
                            </div>
                            <div class="text-[8px] font-mono text-center tracking-widest uppercase font-bold text-black border-t border-black pt-1">
                                SEFRAME &bull; LDR
                            </div>
                        </div>

                        <!-- Top Badges -->
                        <div class="absolute top-3 left-3">
                            <span class="badge-mono bg-white text-[10px]">2 SLOT FOTO</span>
                        </div>
                        <div class="absolute top-3 right-3">
                            <span class="badge-mint">PUBLIK</span>
                        </div>
                    </div>

                    <!-- Card Body -->
                    <div class="p-6">
                        <div class="flex items-start justify-between gap-2 mb-2">
                            <h3 class="font-medium text-base text-black font-sans">Duo Split (LDR Edition)</h3>
                            <span class="badge-mono text-[9px]">2:3</span>
                        </div>
                        <p class="text-xs text-neutral-500 font-sans font-light line-clamp-2 mb-4 leading-relaxed">
                            Format split atas-bawah khusus pasangan LDR atau sahabat jarak jauh dengan rasio portrait 2:3.
                        </p>
                        <div class="flex items-center gap-3 text-xs font-mono text-neutral-500">
                            <span class="text-black font-semibold">1,840 kali</span>
                            <span>&bull;</span>
                            <span class="text-teal-700 font-semibold">&starf; 4.9 (240 review)</span>
                        </div>
                    </div>
                </div>

                <!-- Card Footer Actions -->
                <div class="px-6 py-4 border-t border-neutral-200 bg-neutral-50/50 flex items-center justify-between gap-2">
                    <a href="{{ route('creator.frames.index') }}" class="btn-secondary btn-sm flex-1 text-center">
                        Lihat Detail
                    </a>
                    <a href="{{ route('creator.frames.create') }}" class="btn-primary btn-sm flex-1 text-center">
                        Kloning Frame
                    </a>
                </div>
            </div>

            <!-- Frame Card 2: Kodak 400 Reel -->
            <div class="border border-black bg-white rounded-none flex flex-col justify-between overflow-hidden transition-colors hover:bg-neutral-50/50">
                <div>
                    <!-- Visual Mockup Canvas -->
                    <div class="relative bg-neutral-900 p-6 border-b border-black flex items-center justify-center min-h-[220px] overflow-hidden">
                        <!-- Film Reel Graphic -->
                        <div class="w-36 bg-black border border-neutral-700 p-1.5 flex flex-col gap-1.5">
                            <div class="flex justify-between items-center px-1 text-[7px] font-mono text-amber-400">
                                <span>KODAK 400</span>
                                <span>ISO 400</span>
                            </div>
                            <div class="h-14 bg-neutral-800 border border-neutral-700 flex items-center justify-center text-[9px] font-mono text-neutral-400">
                                <span>[REEL #01]</span>
                            </div>
                            <div class="h-14 bg-neutral-800 border border-neutral-700 flex items-center justify-center text-[9px] font-mono text-neutral-400">
                                <span>[REEL #02]</span>
                            </div>
                        </div>

                        <!-- Badges -->
                        <div class="absolute top-3 left-3">
                            <span class="badge-mono bg-white text-[10px]">3 SLOT STRIP</span>
                        </div>
                        <div class="absolute top-3 right-3">
                            <span class="inline-flex items-center gap-1 px-2.5 py-0.5 rounded-full text-[10px] font-mono uppercase tracking-wider border border-amber-400 bg-amber-50 text-amber-800 font-semibold">
                                PREMIUM
                            </span>
                        </div>
                    </div>

                    <!-- Card Body -->
                    <div class="p-6">
                        <div class="flex items-start justify-between gap-2 mb-2">
                            <h3 class="font-medium text-base text-black font-sans">Kodak 400 Film Reel</h3>
                            <span class="badge-mono text-[9px]">1:3</span>
                        </div>
                        <p class="text-xs text-neutral-500 font-sans font-light line-clamp-2 mb-4 leading-relaxed">
                            Estetika strip film analog 35mm hitam klasik dengan perforasi dan penomoran frame reel vintage.
                        </p>
                        <div class="flex items-center gap-3 text-xs font-mono text-neutral-500">
                            <span class="text-black font-semibold">980 kali</span>
                            <span>&bull;</span>
                            <span class="text-teal-700 font-semibold">&starf; 5.0 (130 review)</span>
                        </div>
                    </div>
                </div>

                <div class="px-6 py-4 border-t border-neutral-200 bg-neutral-50/50 flex items-center justify-between gap-2">
                    <a href="{{ route('creator.frames.index') }}" class="btn-secondary btn-sm flex-1 text-center">
                        Lihat Detail
                    </a>
                    <a href="{{ route('creator.frames.create') }}" class="btn-primary btn-sm flex-1 text-center">
                        Kloning Frame
                    </a>
                </div>
            </div>

            <!-- Frame Card 3: Pastel Dots Romance -->
            <div class="border border-black bg-white rounded-none flex flex-col justify-between overflow-hidden transition-colors hover:bg-neutral-50/50">
                <div>
                    <!-- Visual Mockup Canvas -->
                    <div class="relative bg-amber-50/60 p-6 border-b border-black flex items-center justify-center min-h-[220px] overflow-hidden" style="background-image: radial-gradient(#f59e0b 1px, transparent 1px); background-size: 16px 16px;">
                        <!-- Frame Graphic Container -->
                        <div class="w-36 bg-[#ffedbe] border border-black p-2 flex flex-col gap-2">
                            <div class="h-16 bg-white border border-black flex items-center justify-center text-[9px] font-serif italic text-neutral-700">
                                <span>Polaroid Slot 1</span>
                            </div>
                            <div class="h-16 bg-white border border-black flex items-center justify-center text-[9px] font-serif italic text-neutral-700">
                                <span>Polaroid Slot 2</span>
                            </div>
                            <div class="text-[8px] font-mono text-center tracking-wide text-black border-t border-black pt-1">
                                &hearts; SWEET MEMORIES
                            </div>
                        </div>

                        <!-- Badges -->
                        <div class="absolute top-3 left-3">
                            <span class="badge-mono bg-white text-[10px]">2 SLOT FOTO</span>
                        </div>
                        <div class="absolute top-3 right-3">
                            <span class="badge-mint">PUBLIK</span>
                        </div>
                    </div>

                    <!-- Card Body -->
                    <div class="p-6">
                        <div class="flex items-start justify-between gap-2 mb-2">
                            <h3 class="font-medium text-base text-black font-sans">Pastel Dots Romance</h3>
                            <span class="badge-mono text-[9px]">2:3</span>
                        </div>
                        <p class="text-xs text-neutral-500 font-sans font-light line-clamp-2 mb-4 leading-relaxed">
                            Nuansa pastel lembut bernuansa hangat dengan aksen polkadot ceria dan tipografi elegan.
                        </p>
                        <div class="flex items-center gap-3 text-xs font-mono text-neutral-500">
                            <span class="text-black font-semibold">670 kali</span>
                            <span>&bull;</span>
                            <span class="text-teal-700 font-semibold">&starf; 4.8 (85 review)</span>
                        </div>
                    </div>
                </div>

                <div class="px-6 py-4 border-t border-neutral-200 bg-neutral-50/50 flex items-center justify-between gap-2">
                    <a href="{{ route('creator.frames.index') }}" class="btn-secondary btn-sm flex-1 text-center">
                        Lihat Detail
                    </a>
                    <a href="{{ route('creator.frames.create') }}" class="btn-primary btn-sm flex-1 text-center">
                        Kloning Frame
                    </a>
                </div>
            </div>
        </div>
    </div>

    <!-- Section: Panduan Spesifikasi Desain Frame (DESIGN.md: 40px top / 32px sides / 62px bottom) -->
    <div class="border border-black bg-white p-6 sm:p-8 lg:p-10">
        <div class="mb-8 pb-5 border-b border-black">
            <span class="badge-mono mb-2">SPESIFIKASI &amp; STANDAR TEKNIS</span>
            <h2 class="font-sans font-medium text-xl sm:text-2xl text-black tracking-tight mt-1">
                Panduan Pembuatan Templat Frame Kanvas SEFRAME
            </h2>
            <p class="text-xs sm:text-sm text-neutral-500 font-light mt-1 max-w-3xl leading-relaxed">
                Untuk memastikan hasil akhir photobooth tajam, presisi, dan tidak terdistorsi saat dirender di bilik foto peserta, ikuti standar teknis berikut sebelum mengunggah.
            </p>
        </div>

        <div class="grid grid-cols-1 md:grid-cols-3 gap-6">
            <!-- Pilar 1: Resolusi & Format -->
            <div class="p-6 sm:p-8 border border-black bg-white flex flex-col justify-between">
                <div>
                    <div class="w-10 h-10 border border-black bg-neutral-50 rounded-full flex items-center justify-center font-mono font-medium text-sm mb-5">
                        01
                    </div>
                    <h3 class="font-medium text-base text-black mb-2 font-sans">Dimensi &amp; Alpha Transparan</h3>
                    <p class="text-xs text-neutral-600 leading-relaxed font-light mb-5">
                        Gunakan file gambar berformat <strong class="text-black font-medium">.PNG 24-bit atau .SVG</strong> dengan area slot foto transparan (alpha channel 100%). Resolusi yang disarankan adalah <strong class="text-black font-medium">800 &times; 1200 px</strong> (rasio 2:3) atau <strong class="text-black font-medium">1200 &times; 1800 px</strong> untuk kualitas cetak lossless 300 DPI.
                    </p>
                </div>
                <div class="pt-4 border-t border-neutral-200 font-mono text-[11px] text-neutral-500">
                    FORMAT: PNG TRANSPARAN &bull; MAKS 10MB
                </div>
            </div>

            <!-- Pilar 2: Slot Koordinat & Object-Fit -->
            <div class="p-6 sm:p-8 border border-black bg-white flex flex-col justify-between">
                <div>
                    <div class="w-10 h-10 border border-black bg-neutral-50 rounded-full flex items-center justify-center font-mono font-medium text-sm mb-5">
                        02
                    </div>
                    <h3 class="font-medium text-base text-black mb-2 font-sans">Interactive Slot Coordinates</h3>
                    <p class="text-xs text-neutral-600 leading-relaxed font-light mb-5">
                        Tentukan posisi slot foto dengan menggeser kotak di <strong class="text-black font-medium">Visual Slot Editor</strong>. Engine Compositor kami secara otomatis menerapkan algoritma <strong class="text-black font-medium">object-fit: cover center-crop</strong>, sehingga foto peserta tidak akan terdistorsi meskipun kamera berbeda rasio.
                    </p>
                </div>
                <div class="pt-4 border-t border-neutral-200 font-mono text-[11px] text-teal-700 font-medium">
                    AUTO CENTER-CROP &bull; ANTI-DISTORSI
                </div>
            </div>

            <!-- Pilar 3: Monetisasi & Lisensi -->
            <div class="p-6 sm:p-8 border border-black bg-white flex flex-col justify-between">
                <div>
                    <div class="w-10 h-10 border border-black bg-neutral-50 rounded-full flex items-center justify-center font-mono font-medium text-sm mb-5">
                        03
                    </div>
                    <h3 class="font-medium text-base text-black mb-2 font-sans">Distribusi &amp; Harga Poin</h3>
                    <p class="text-xs text-neutral-600 leading-relaxed font-light mb-5">
                        Pilih status <strong class="text-black font-medium">Gratis (0 Poin)</strong> agar templatmu dapat diakses semua pengguna, atau tetapkan tarif poin untuk templat bertema khusus. Setiap kali templat premium digunakan, kreator menerima royalti koin yang dapat ditarik.
                    </p>
                </div>
                <div class="pt-4 border-t border-neutral-200 font-mono text-[11px] text-neutral-500">
                    PAYOUT ROYALTI KREATOR &bull; SETIAP SENIN
                </div>
            </div>
        </div>
    </div>
</div>
@endsection