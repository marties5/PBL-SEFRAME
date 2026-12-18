@extends('layouts.guest')

@section('title', 'SEFRAME - Photobooth Online Bareng, Beda Kota Tetap Satu Frame')
@section('meta_description', 'Foto bareng pasangan, keluarga, dan sahabat secara real-time walau beda lokasi. Pilih frame, jepret serentak, unduh hasilnya. Gratis dicoba.')

@section('content')

<section class="relative bg-white overflow-hidden border-b border-black">
    <div class="absolute right-0 bottom-0 left-0 h-[55%] pointer-events-none z-0 opacity-80 blur-3xl bg-[radial-gradient(circle_at_75%_90%,#e7d4ff_0%,#b9eeff_20%,#cdffea_40%,#ffedbe_65%,rgba(255,255,255,0)_95%)]"></div>

    <div class="relative z-10 max-w-7xl mx-auto w-full px-4 sm:px-6 lg:px-8 pt-7 pb-6 sm:pt-9 sm:pb-8 flex flex-col lg:flex-row lg:items-end justify-between gap-5">
        <div class="max-w-2xl">
            <h1 class="leading-[0.96] tracking-tight">
                <span class="block font-serif italic font-light text-black text-4xl sm:text-5xl lg:text-[62px] tracking-[-0.04em]">Jauh di peta,</span>
                <span class="block font-serif italic font-normal text-black text-4xl sm:text-5xl lg:text-[66px] tracking-[-0.03em] mt-1">tetap satu frame.</span>
            </h1>
        </div>

        <!-- Dominant Primary CTA (Von Restorff + Hick's Law) -->
        <div class="flex flex-col sm:flex-row items-stretch sm:items-center gap-2.5 shrink-0">
            @auth
                <a
                    href="{{ route('dashboard') }}"
                    class="inline-flex items-center justify-center gap-2.5 h-12 px-6 bg-black text-white border border-black font-sans font-semibold text-xs sm:text-sm shadow-[4px_4px_0px_#3cd9b3] hover:-translate-y-0.5 hover:shadow-[6px_6px_0px_#3cd9b3] active:translate-y-0 transition cursor-pointer"
                >
                    <span class="w-2.5 h-2.5 rounded-full bg-[#3cd9b3] animate-pulse"></span>
                    <span>Mulai Sesi Foto Sekarang</span>
                    <span>&rarr;</span>
                </a>
            @else
                <a
                    href="{{ route('register') }}"
                    class="inline-flex items-center justify-center gap-2.5 h-12 px-6 bg-black text-white border border-black font-sans font-semibold text-xs sm:text-sm shadow-[4px_4px_0px_#3cd9b3] hover:-translate-y-0.5 hover:shadow-[6px_6px_0px_#3cd9b3] active:translate-y-0 transition cursor-pointer"
                >
                    <span class="w-2.5 h-2.5 rounded-full bg-[#3cd9b3] animate-pulse"></span>
                    <span>Mulai Sesi Foto Sekarang</span>
                    <span>&rarr;</span>
                </a>
            @endauth

            <button
                type="button"
                onclick="openPreStudioModal('duo')"
                class="inline-flex items-center justify-center gap-2 h-12 px-5 bg-white hover:bg-neutral-100 text-black border border-black font-sans font-medium text-xs sm:text-sm transition cursor-pointer"
            >
                <svg class="w-4 h-4 text-emerald-600 shrink-0" viewBox="0 0 24 24" fill="currentColor">
                    <polygon points="5 3 19 12 5 21 5 3"></polygon>
                </svg>
                <span>Coba Sendiri</span>
            </button>

            <a
                href="{{ auth()->check() ? route('frames.index') : '#frame' }}"
                class="inline-flex items-center justify-center gap-2 h-12 px-5 bg-[#cdffea] hover:bg-emerald-200 text-black border border-black font-sans font-medium text-xs sm:text-sm transition cursor-pointer"
            >
                <svg class="w-4 h-4 text-black shrink-0" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                    <rect x="3" y="3" width="18" height="18" rx="2" ry="2"></rect>
                    <line x1="3" y1="9" x2="21" y2="9"></line>
                    <line x1="9" y1="21" x2="9" y2="9"></line>
                </svg>
                <span>Lihat Frame</span>
            </a>
        </div>
    </div>
</section>

<section id="frame" class="py-10 md:py-14 bg-neutral-50 border-b border-black">
    <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
        <div class="grid grid-cols-1 md:grid-cols-12 gap-8 items-start">
            <!-- KIRI (Tablet & Desktop): Simulasi Bilik Foto Live -->
            <div class="md:col-span-5 lg:col-span-4 md:sticky md:top-16 space-y-4">
                <div
                    class="group w-full max-w-[400px] mx-auto md:max-w-none bg-white border-2 border-black p-4 sm:p-5 cursor-pointer shadow-[6px_6px_0px_#000] hover:-translate-y-1 hover:shadow-[8px_8px_0px_#000] transition-all duration-200"
                    onclick="openPreStudioModal('duo')"
                    title="Klik untuk memilih jumlah kotak sebelum masuk simulasi"
                >
                    <div class="flex items-center justify-between border-b border-black pb-3 mb-3.5">
                        <div class="flex items-center gap-2">
                            <span class="w-2.5 h-2.5 rounded-full bg-emerald-500 animate-ping"></span>
                            <span class="font-mono text-[11px] font-bold tracking-wider text-black">BILIK FOTO LIVE &bull; SIAP DIBUKA</span>
                        </div>
                    </div>

                    <!-- Step Pill Mini Flow -->
                    <div class="grid grid-cols-3 gap-1.5 mb-3 text-[10px] font-mono text-center">
                        <div class="py-1 px-1.5 border border-black bg-black text-white font-bold">1. Buka Sesi</div>
                        <div class="py-1 px-1.5 border border-neutral-300 bg-neutral-50 text-neutral-700">2. Kirim Link</div>
                        <div class="py-1 px-1.5 border border-neutral-300 bg-neutral-50 text-neutral-700">3. Jepret!</div>
                    </div>

                    <div class="relative flex flex-col gap-2.5">
                        <!-- Floating Synchronized Countdown Badge -->
                        <div class="pointer-events-none absolute inset-x-0 top-1/2 -translate-y-6 z-20 flex justify-center">
                            <span class="px-3 py-1 rounded-full bg-black text-[#3cd9b3] border border-white font-mono text-[11px] font-bold shadow-md">
                                &#9201; SINKRON 3 &bull; 2 &bull; 1 &bull; JEPRET!
                            </span>
                        </div>

                        <div class="grid grid-cols-2 gap-2 bg-neutral-900 p-2.5 border border-black">
                            <div class="bg-neutral-800 border border-neutral-700 h-28 flex flex-col items-center justify-center relative overflow-hidden">
                                <span class="absolute top-1.5 left-1.5 bg-[#3cd9b3] text-black text-[9px] font-mono px-1.5 py-0.5 font-bold">KAMU (HOST)</span>
                                <svg class="w-11 h-11 text-white/90 mt-2" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.5" stroke-linecap="round" stroke-linejoin="round">
                                    <circle cx="12" cy="7" r="4"/>
                                    <path d="M5.5 21a6.5 6.5 0 0 1 13 0"/>
                                    <path d="M10 7h.01M14 7h.01"/>
                                    <path d="M11 9.5c.6.4 1.4.4 2 0"/>
                                </svg>
                            </div>
                            <div class="bg-neutral-800 border border-neutral-700 h-28 flex flex-col items-center justify-center relative overflow-hidden">
                                <span class="absolute top-1.5 left-1.5 bg-[#ffedbe] text-black text-[9px] font-mono px-1.5 py-0.5 font-bold">DIA (UNDANGAN)</span>
                                <svg class="w-11 h-11 text-white/90 mt-2" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.5" stroke-linecap="round" stroke-linejoin="round">
                                    <circle cx="12" cy="7" r="4"/>
                                    <path d="M5.5 21a6.5 6.5 0 0 1 13 0"/>
                                    <path d="M10 7h.01M14 7h.01"/>
                                    <path d="M10.5 9.5c.8.6 2.2.6 3 0"/>
                                </svg>
                            </div>
                        </div>

                        <div class="grid grid-cols-2 gap-2 bg-[#ffedbe]/45 p-2.5 border border-black">
                            <div class="bg-white border border-black/30 h-24 flex flex-col items-center justify-center relative overflow-hidden">
                                <span class="absolute top-1 left-1.5 text-[8px] font-mono font-bold text-neutral-500">TAKE #1</span>
                                <span class="text-[9px] font-mono text-emerald-700 font-bold absolute top-1 right-1.5">HD &#10003;</span>
                                <svg class="w-9 h-9 text-neutral-800 mt-2" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.5">
                                    <circle cx="12" cy="7" r="4"/><path d="M5.5 21a6.5 6.5 0 0 1 13 0"/>
                                </svg>
                            </div>
                            <div class="bg-white border border-black/30 h-24 flex flex-col items-center justify-center relative overflow-hidden">
                                <span class="absolute top-1 left-1.5 text-[8px] font-mono font-bold text-neutral-500">TAKE #2</span>
                                <span class="text-[9px] font-mono text-emerald-700 font-bold absolute top-1 right-1.5">HD &#10003;</span>
                                <svg class="w-9 h-9 text-neutral-800 mt-2" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.5">
                                    <circle cx="12" cy="7" r="4"/><path d="M5.5 21a6.5 6.5 0 0 1 13 0"/>
                                </svg>
                            </div>
                        </div>
                    </div>

                    <div class="mt-3.5 bg-black group-hover:bg-emerald-600 text-white text-center py-2.5 px-4 text-xs font-semibold tracking-wide flex items-center justify-center gap-2 border border-black transition-colors">
                        <svg class="w-3.5 h-3.5 text-[#3cd9b3] group-hover:text-white" viewBox="0 0 24 24" fill="currentColor">
                            <polygon points="5 3 19 12 5 21 5 3"></polygon>
                        </svg>
                        <span>Coba Sendiri</span>
                    </div>
                </div>

                <!-- Compact Simulation Quick Card -->
                <div class="hidden md:block border border-black bg-white p-4 shadow-[4px_4px_0px_#000] space-y-2.5">
                    <div class="flex items-center gap-2">
                        <span class="px-2 py-0.5 text-[10px] font-mono font-bold bg-[#ffedbe] border border-black text-black">COBA TANPA LOGIN</span>
                        <span class="font-mono text-[10px] text-neutral-500">SIMULASI</span>
                    </div>
                    <p class="text-xs font-sans text-neutral-700 leading-snug">Ingin tes jepret &amp; pilih kotak frame dulu sebelum undang teman?</p>
                    <div class="flex flex-wrap gap-1.5">
                        <button type="button" onclick="openPreStudioModal('duo')" class="px-2.5 py-1 text-[11px] font-mono font-bold border border-black bg-[#cdffea] hover:bg-black hover:text-white text-black transition cursor-pointer">Duo Split &rarr;</button>
                        <button type="button" onclick="openPreStudioModal('classic')" class="px-2.5 py-1 text-[11px] font-mono border border-black bg-white hover:bg-black hover:text-white text-black transition cursor-pointer">Classic Strip</button>
                        <button type="button" onclick="openPreStudioModal('polaroid')" class="px-2.5 py-1 text-[11px] font-mono border border-black bg-white hover:bg-black hover:text-white text-black transition cursor-pointer">Polaroid</button>
                    </div>
                </div>
            </div>

            <!-- KANAN (Tablet & Desktop) / BAWAH (Mobile Horizontal Scroll): Koleksi Frame -->
            <div class="md:col-span-7 lg:col-span-8 min-w-0">
                <div class="flex flex-wrap items-end justify-between gap-4 mb-6">
                    <div class="max-w-xl">
                        <h2 class="font-sans font-medium text-2xl sm:text-3xl tracking-tight text-black">
                            Pilih bingkai favorit, langsung mulai sesi foto
                        </h2>
                    </div>

                    <div class="flex flex-wrap items-center gap-2">
                        <a
                            href="{{ auth()->check() ? route('frames.index') : route('register') }}"
                            class="inline-flex items-center gap-2 px-4 py-2 bg-black text-white border border-black text-xs font-semibold shadow-[3px_3px_0px_#3cd9b3] hover:-translate-y-0.5 transition"
                        >
                            <span>Mulai Sesi Foto Baru</span>
                            <span>&rarr;</span>
                        </a>
                        <x-button variant="secondary" class="gap-2 bg-white text-xs" type="button" onclick="openPreStudioModal('classic')">
                            <svg class="w-4 h-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                                <path d="M23 19a2 2 0 0 1-2 2H3a2 2 0 0 1-2-2V8a2 2 0 0 1 2-2h4l2-3h6l2 3h4a2 2 0 0 1 2 2z"/>
                                <circle cx="12" cy="13" r="4"/>
                            </svg>
                            <span>Tes Simulasi Kamera</span>
                        </x-button>
                    </div>
                </div>

                @if (!empty($publicFrames) && $publicFrames->isNotEmpty())
                    @php
                        $isGuestLimited = (bool) ($isGuestFrameLimit ?? false);
                        $frameTotalCount = (int) ($totalActiveFrames ?? (method_exists($publicFrames, 'total') ? $publicFrames->total() : $publicFrames->count()));
                        $hasMoreFrames = ! $isGuestLimited && method_exists($publicFrames, 'hasMorePages') && $publicFrames->hasMorePages();
                        $nextFramesUrl = (! $isGuestLimited && method_exists($publicFrames, 'nextPageUrl')) ? $publicFrames->nextPageUrl() : null;
                    @endphp
                    <div class="mb-6">
                       

                        <div class="flex items-center justify-between mb-2 md:hidden">
                            <span class="font-mono text-[10px] text-neutral-500 uppercase tracking-wider">Geser frame ke samping &rarr;</span>
                        </div>

                        <div id="homeFramesGrid" class="flex flex-nowrap overflow-x-auto snap-x snap-mandatory gap-4 pb-3 -mx-1 px-1 md:mx-0 md:px-0 md:grid md:grid-cols-2 xl:grid-cols-3 md:gap-5 md:overflow-visible md:pb-0" style="-webkit-overflow-scrolling: touch;">
                            @include('partials.home-frame-cards', ['publicFrames' => $publicFrames])
                        </div>

                        @if ($isGuestLimited)
                            @if ($frameTotalCount > $publicFrames->count())
                                <div class="pt-7 flex flex-col items-center gap-2 text-center">
                                    <a
                                        href="{{ route('login') }}"
                                        class="inline-flex items-center justify-center gap-2.5 px-6 py-3 border border-black bg-white hover:bg-black text-black hover:text-white font-mono text-xs font-bold uppercase tracking-wider shadow-[3px_3px_0px_#000] transition"
                                    >
                                        <span>Show More Frame ({{ $frameTotalCount - $publicFrames->count() }} Lainnya)</span>
                                        <span>&rarr;</span>
                                    </a>
                                    <span class="font-mono text-[11px] text-neutral-600">
 <a href="{{ route('login') }}" class="underline font-bold text-black">login untuk lainnya</a>.
                                    </span>
                                </div>
                            @endif
                        @else
                            <!-- Infinite Scroll Loader -->
                            <div id="homeScrollLoader" class="hidden pt-6 flex justify-center" aria-live="polite" aria-busy="true">
                                <div class="inline-flex items-center gap-3 px-5 py-2.5 border border-black bg-black text-white shadow-[3px_3px_0px_#3cd9b3] font-mono text-xs tracking-wide">
                                    <span class="w-4 h-4 rounded-full border-2 border-[#3cd9b3] border-t-transparent animate-spin"></span>
                                    <span class="font-bold uppercase">Memuat Frame Berikutnya...</span>
                                </div>
                            </div>

                            <!-- Sentinel + Show More Button -->
                            <div
                                id="homeScrollSentinel"
                                class="pt-6 flex flex-col items-center gap-3"
                                data-next-url="{{ $nextFramesUrl }}"
                                data-has-more="{{ $hasMoreFrames ? '1' : '0' }}"
                            >
                                @if ($hasMoreFrames)
                                    <button
                                        type="button"
                                        id="homeShowMoreBtn"
                                        onclick="loadMoreHomeFrames()"
                                        class="px-6 py-2.5 border border-black bg-white text-black font-mono text-xs font-bold uppercase tracking-wider shadow-[2px_2px_0px_#000] hover:bg-black hover:text-white transition cursor-pointer"
                                    >
                                        Show More Frame &darr;
                                    </button>
                                @endif

                                <div id="homeScrollEnd" class="{{ $hasMoreFrames ? 'hidden' : '' }}">
                                    <span class="inline-flex items-center gap-2 px-4 py-1.5 border border-black bg-[#cdffea] text-black font-mono text-xs font-bold">
                                        Semua {{ $frameTotalCount }} frame telah ditampilkan
                                    </span>
                                </div>
                            </div>
                        @endif
                    </div>
                @endif

                <!-- Mobile Interactive Simulation Bar -->
                <div class="md:hidden border border-black bg-white p-4 shadow-[4px_4px_0px_#000] flex flex-col gap-3">
                    <div>
                        <div class="inline-flex items-center gap-2 mb-1">
                            <span class="px-2 py-0.5 text-[10px] font-mono font-bold bg-[#ffedbe] border border-black text-black">COBA TANPA LOGIN</span>
                            <span class="font-mono text-[10px] text-neutral-500">SIMULASI KAMERA</span>
                        </div>
                        <h3 class="font-sans font-medium text-sm text-black">Tes jepret &amp; pilih kotak frame dulu sebelum undang teman?</h3>
                    </div>
                    <div class="flex flex-wrap items-center gap-1.5">
                        <button type="button" onclick="openPreStudioModal('duo')" class="px-3 py-1.5 text-xs font-mono font-bold border border-black bg-[#cdffea] hover:bg-black hover:text-white text-black transition cursor-pointer">Duo Split &rarr;</button>
                        <button type="button" onclick="openPreStudioModal('classic')" class="px-3 py-1.5 text-xs font-mono border border-black bg-white hover:bg-black hover:text-white text-black transition cursor-pointer">Classic Strip</button>
                        <button type="button" onclick="openPreStudioModal('polaroid')" class="px-3 py-1.5 text-xs font-mono border border-black bg-white hover:bg-black hover:text-white text-black transition cursor-pointer">Polaroid</button>
                    </div>
                </div>
            </div>
        </div>
    </div>
</section>


<section id="cara-kerja" class="py-16 md:py-24 bg-white border-b border-black">
    <div class="max-w-7xl mx-auto px-6">
        <div class="max-w-2xl mx-auto text-center mb-14">
            <span class="text-xs uppercase tracking-widest text-neutral-500 font-mono">LANGKAH SEDERHANA</span>
            <h2 class="font-sans font-medium text-3xl sm:text-4xl tracking-tight text-black mt-2 mb-3">
                Empat langkah, satu kenangan
            </h2>
            <p class="font-sans font-light text-neutral-600 text-base sm:text-lg">
                Tidak perlu unduh aplikasi. Tidak perlu setup rumit. Cukup bagikan tautan sesi.
            </p>
        </div>

        <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-0 border border-black">
            <div class="p-8 border-b sm:border-b-0 sm:border-r border-black flex flex-col justify-between hover:bg-neutral-50 transition">
                <div>
                    <div class="w-10 h-10 rounded-full border border-black flex items-center justify-center mb-4">
                        <svg class="w-5 h-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.75" stroke-linecap="round" stroke-linejoin="round">
                            <rect x="3" y="3" width="18" height="18" rx="2" ry="2"></rect>
                            <line x1="12" y1="8" x2="12" y2="16"></line>
                            <line x1="8" y1="12" x2="16" y2="12"></line>
                        </svg>
                    </div>
                    <div class="font-mono text-xs text-neutral-400 font-bold mb-2">01</div>
                    <h3 class="text-lg font-medium text-black mb-2">Buat Sesi</h3>
                    <p class="text-sm font-light text-neutral-600 leading-relaxed">
                        Klik buat sesi, dapatkan tautan unik dalam 5 detik. Tidak perlu isi form panjang.
                    </p>
                </div>
                <div class="mt-8 pt-4 border-t border-neutral-200">
                    <span class="text-[11px] font-mono uppercase tracking-wider text-neutral-500">GRATIS DICOBA</span>
                </div>
            </div>

            <div class="p-8 border-b sm:border-b-0 lg:border-r border-black flex flex-col justify-between hover:bg-neutral-50 transition">
                <div>
                    <div class="w-10 h-10 rounded-full border border-black flex items-center justify-center mb-4">
                        <svg class="w-5 h-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.75" stroke-linecap="round" stroke-linejoin="round">
                            <path d="M10 13a5 5 0 0 0 7.54.54l3-3a5 5 0 0 0-7.07-7.07l-1.72 1.71"></path>
                            <path d="M14 11a5 5 0 0 0-7.54-.54l-3 3a5 5 0 0 0 7.07 7.07l1.71-1.71"></path>
                        </svg>
                    </div>
                    <div class="font-mono text-xs text-neutral-400 font-bold mb-2">02</div>
                    <h3 class="text-lg font-medium text-black mb-2">Ajak Dia Masuk</h3>
                    <p class="text-sm font-light text-neutral-600 leading-relaxed">
                        Kirim tautannya lewat chat. Dia tinggal klik dari ponsel atau laptop tanpa instal aplikasi apa pun.
                    </p>
                </div>
                <div class="mt-8 pt-4 border-t border-neutral-200">
                    <span class="text-[11px] font-mono uppercase tracking-wider text-neutral-500">INSTANT ACCESS</span>
                </div>
            </div>

            <div class="p-8 border-b sm:border-b-0 sm:border-r border-black flex flex-col justify-between hover:bg-neutral-50 transition">
                <div>
                    <div class="w-10 h-10 rounded-full border border-black flex items-center justify-center mb-4">
                        <svg class="w-5 h-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.75" stroke-linecap="round" stroke-linejoin="round">
                            <circle cx="12" cy="12" r="10"></circle>
                            <circle cx="12" cy="12" r="3"></circle>
                        </svg>
                    </div>
                    <div class="font-mono text-xs text-neutral-400 font-bold mb-2">03</div>
                    <h3 class="text-lg font-medium text-black mb-2">Jepret Bareng</h3>
                    <p class="text-sm font-light text-neutral-600 leading-relaxed">
                        Hitung mundur muncul di layar kalian berdua secara sinkron. Bersiaplah, tertawa, lalu senyum serentak!
                    </p>
                </div>
                <div class="mt-8 pt-4 border-t border-neutral-200">
                    <span class="text-[11px] font-mono uppercase tracking-wider text-neutral-500">10 KALI KESEMPATAN</span>
                </div>
            </div>

            <div class="p-8 flex flex-col justify-between hover:bg-neutral-50 transition">
                <div>
                    <div class="w-10 h-10 rounded-full border border-black flex items-center justify-center mb-4">
                        <svg class="w-5 h-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.75" stroke-linecap="round" stroke-linejoin="round">
                            <path d="M21 15v4a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2v-4"></path>
                            <polyline points="7 10 12 15 17 10"></polyline>
                            <line x1="12" y1="15" x2="12" y2="3"></line>
                        </svg>
                    </div>
                    <div class="font-mono text-xs text-neutral-400 font-bold mb-2">04</div>
                    <h3 class="text-lg font-medium text-black mb-2">Pilih dan Simpan</h3>
                    <p class="text-sm font-light text-neutral-600 leading-relaxed">
                        Review semua hasil take, pilih foto terbaik, pasang frame favorit, dan unduh kenangan kalian.
                    </p>
                </div>
                <div class="mt-8 pt-4 border-t border-neutral-200">
                    <span class="text-[11px] font-mono uppercase tracking-wider text-neutral-500">SIAP DICETAK &amp; DIUNGGAH</span>
                </div>
            </div>
        </div>

        <!-- Goal-Gradient Trigger right after Step 1-4 -->
        <div class="mt-10 flex flex-col sm:flex-row items-center justify-between gap-4 border border-black bg-[#cdffea]/45 p-5 sm:p-6">
            <div>
                <div class="font-mono text-[11px] font-bold uppercase tracking-wider text-teal-900">LANGKAH 01 DIMULAI DARI SINI</div>
                <p class="text-sm sm:text-base font-medium text-black mt-0.5">Hanya butuh 1 orang untuk membuka sesi &mdash; temanmu tinggal klik link tanpa daftar.</p>
            </div>
            <a
                href="{{ auth()->check() ? route('dashboard') : route('register') }}"
                class="w-full sm:w-auto inline-flex items-center justify-center gap-2 px-6 py-3 bg-black text-white border border-black font-sans text-xs sm:text-sm font-semibold shadow-[3px_3px_0px_#000] hover:-translate-y-0.5 transition whitespace-nowrap"
            >
                <span>Buka Sesi Foto Sekarang</span>
                <span>&rarr;</span>
            </a>
        </div>
    </div>
</section>
<section id="fitur" class="py-16 md:py-24 bg-white border-b border-black">
    <div class="max-w-7xl mx-auto px-6">
        <div class="max-w-2xl mx-auto text-center mb-14">
            <span class="text-xs uppercase tracking-widest text-neutral-500 font-mono">DIRANCANG UNTUK RASA DEKAT</span>
            <h2 class="font-sans font-medium text-3xl sm:text-4xl tracking-tight text-black mt-2 mb-3">
                Bukan sekadar kamera, ini momen kalian
            </h2>
            <p class="font-sans font-light text-neutral-600 text-base sm:text-lg">
                Setiap detail dibangun agar pengalaman foto bareng tetap sakral, hangat, dan seru walau ratusan kilometer memisahkan.
            </p>
        </div>

        <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-6">
            <div class="bg-white border border-black p-8 hover:bg-neutral-50/50 transition">
                <div class="w-10 h-10 rounded-full border border-black flex items-center justify-center mb-5">
                    <svg class="w-5 h-5 text-black" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.75" stroke-linecap="round" stroke-linejoin="round">
                        <polygon points="13 2 3 14 12 14 11 22 21 10 12 10 13 2"></polygon>
                    </svg>
                </div>
                <h3 class="text-lg font-medium text-black mb-2">Sinkronisasi Real-Time</h3>
                <p class="text-sm font-light text-neutral-600 leading-relaxed">
                    Hitung mundur bersamaan sampai ke milidetik. Kalian tersenyum di saat yang persis sama tanpa tertinggal jaringan.
                </p>
            </div>

            <div class="bg-white border border-black p-8 hover:bg-neutral-50/50 transition">
                <div class="w-10 h-10 rounded-full border border-black flex items-center justify-center mb-5">
                    <svg class="w-5 h-5 text-black" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.75" stroke-linecap="round" stroke-linejoin="round">
                        <rect x="2" y="2" width="20" height="20" rx="2.18" ry="2.18"></rect>
                        <line x1="7" y1="2" x2="7" y2="22"></line>
                        <line x1="17" y1="2" x2="17" y2="22"></line>
                        <line x1="2" y1="12" x2="22" y2="12"></line>
                    </svg>
                </div>
                <h3 class="text-lg font-medium text-black mb-2">Batas 10 Kesempatan</h3>
                <p class="text-sm font-light text-neutral-600 leading-relaxed">
                    Bukan keterbatasan, tapi justru menciptakan antisipasi seperti di bilik photobooth asli. Setiap jepretan jadi berharga.
                </p>
            </div>

            <div class="bg-white border border-black p-8 hover:bg-neutral-50/50 transition">
                <div class="w-10 h-10 rounded-full border border-black flex items-center justify-center mb-5">
                    <svg class="w-5 h-5 text-black" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.75" stroke-linecap="round" stroke-linejoin="round">
                        <path d="M21 16V8a2 2 0 0 0-1-1.73l-7-4a2 2 0 0 0-2 0l-7 4A2 2 0 0 0 3 8v8a2 2 0 0 0 1 1.73l7 4a2 2 0 0 0 2 0l7-4A2 2 0 0 0 21 16z"></path>
                    </svg>
                </div>
                <h3 class="text-lg font-medium text-black mb-2">Koleksi Frame Estetik</h3>
                <p class="text-sm font-light text-neutral-600 leading-relaxed">
                    Pilihan bingkai strip, polaroid, film analog, hingga arch modern. Bisa disesuaikan dengan warna kesukaan kalian.
                </p>
            </div>

            <div class="bg-white border border-black p-8 hover:bg-neutral-50/50 transition">
                <div class="w-10 h-10 rounded-full border border-black flex items-center justify-center mb-5">
                    <svg class="w-5 h-5 text-black" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.75" stroke-linecap="round" stroke-linejoin="round">
                        <rect x="5" y="2" width="14" height="20" rx="2" ry="2"></rect>
                        <line x1="12" y1="18" x2="12.01" y2="18"></line>
                    </svg>
                </div>
                <h3 class="text-lg font-medium text-black mb-2">Tanpa Instalasi Aplikasi</h3>
                <p class="text-sm font-light text-neutral-600 leading-relaxed">
                    Cukup browser di HP atau laptop apa pun. Chrome, Safari, Firefox langsung berjalan lancar tanpa makan memori.
                </p>
            </div>
            <div class="bg-white border border-black p-8 hover:bg-neutral-50/50 transition">
                <div class="w-10 h-10 rounded-full border border-black flex items-center justify-center mb-5">
                    <svg class="w-5 h-5 text-black" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.75" stroke-linecap="round" stroke-linejoin="round">
                        <circle cx="12" cy="12" r="10"></circle>
                        <polygon points="12 8 8 12 12 16 12 8"></polygon>
                        <polygon points="16 12 12 8 12 16 16 12"></polygon>
                    </svg>
                </div>
                <h3 class="text-lg font-medium text-black mb-2">Sticker &amp; Tanggal Khusus</h3>
                <p class="text-sm font-light text-neutral-600 leading-relaxed">
                    Sematkan tanggal jadian, nama kota kalian berdua, atau stiker doodle lucu untuk menandai hari bersejarah.
                </p>
            </div>

            <div class="bg-white border border-black p-8 hover:bg-neutral-50/50 transition">
                <div class="w-10 h-10 rounded-full border border-black flex items-center justify-center mb-5">
                    <svg class="w-5 h-5 text-black" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.75" stroke-linecap="round" stroke-linejoin="round">
                        <path d="M21 15v4a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2v-4"></path>
                        <polyline points="7 10 12 15 17 10"></polyline>
                        <line x1="12" y1="15" x2="12" y2="3"></line>
                    </svg>
                </div>
                <h3 class="text-lg font-medium text-black mb-2">Unduh Resolusi Penuh</h3>
                <p class="text-sm font-light text-neutral-600 leading-relaxed">
                    Kualitas cetak tanpa kompresi berlebih. Siap dicetak untuk casing HP, album kenangan, atau feed Instagram.
                </p>
            </div>
        </div>
    </div>
</section>


<section class="py-16 md:py-24 bg-white border-b border-black">
    <div class="max-w-4xl mx-auto px-6 text-center">
        <span class="text-xs uppercase tracking-widest text-neutral-500 font-mono">CERITA MEREKA</span>
        <blockquote class="font-serif italic text-2xl sm:text-3xl lg:text-4xl text-black leading-snug mt-6 mb-8 max-w-3xl mx-auto">
            &ldquo;Aku di Malang, dia di Bandung. Selama dua tahun LDR, foto bareng kami cuma hasil screenshot yang pecah. Waktu pertama kali coba SEFRAME dan cetak hasilnya, rasanya seperti kami habis kencan betulan.&rdquo;
        </blockquote>
        <div class="flex flex-col items-center gap-1">
            <span class="font-medium text-base text-black">Budi &amp; Rizky</span>
            <span class="text-xs text-neutral-500 font-mono">LDR Malang &ndash; Bandung &bull; 2 Tahun Bersama</span>
        </div>
    </div>
</section>


<section id="faq" class="py-16 md:py-24 bg-white border-b border-black">
    <div class="max-w-4xl mx-auto px-6">
        <div class="text-center mb-14">
            <span class="text-xs uppercase tracking-widest text-neutral-500 font-mono">PERTANYAAN UMUM</span>
            <h2 class="font-sans font-medium text-3xl sm:text-4xl tracking-tight text-black mt-2 mb-3">
                Semua yang perlu kamu ketahui
            </h2>
            <p class="font-sans font-light text-neutral-600 text-base sm:text-lg">
                Masih ada yang belum jelas? Berikut jawaban atas hal-hal yang paling sering ditanyakan.
            </p>
        </div>

        <div class="divide-y divide-black border-y border-black">
            <details class="group py-6 cursor-pointer">
                <summary class="flex items-center justify-between font-sans font-medium text-lg text-black list-none select-none">
                    <span>Apakah pasangan saya harus instal aplikasi juga?</span>
                    <span class="text-xl transition-transform duration-200 group-open:rotate-45 font-mono">+</span>
                </summary>
                <div class="mt-4 text-sm font-light text-neutral-600 leading-relaxed pr-6">
                    Tidak sama sekali! Pasanganmu cukup membuka tautan sesi di browser HP atau laptopnya (Chrome, Safari, atau browser lainnya). Satu klik langsung masuk ke bilik foto bersama.
                </div>
            </details>

            <details class="group py-6 cursor-pointer">
                <summary class="flex items-center justify-between font-sans font-medium text-lg text-black list-none select-none">
                    <span>Bagaimana jika koneksi internet salah satu lambat?</span>
                    <span class="text-xl transition-transform duration-200 group-open:rotate-45 font-mono">+</span>
                </summary>
                <div class="mt-4 text-sm font-light text-neutral-600 leading-relaxed pr-6">
                    SEFRAME menggunakan sinkronisasi berbasis timestamp dengan toleransi jeda cerdas. Hitung mundur disesuaikan agar kamera mengambil gambar pada momen yang tepat, bukan saat sinyal terkirim. Jadi senyum kalian tetap serentak!
                </div>
            </details>

            <details class="group py-6 cursor-pointer">
                <summary class="flex items-center justify-between font-sans font-medium text-lg text-black list-none select-none">
                    <span>Apakah foto kami disimpan oleh SEFRAME?</span>
                    <span class="text-xl transition-transform duration-200 group-open:rotate-45 font-mono">+</span>
                </summary>
                <div class="mt-4 text-sm font-light text-neutral-600 leading-relaxed pr-6">
                    Tidak. Privasi adalah komitmen utama kami. Foto diproses langsung di browser kalian . Kami tidak menyimpan salinan foto kalian di server publik mana pun.
                </div>
            </details>

            <details class="group py-6 cursor-pointer">
                <summary class="flex items-center justify-between font-sans font-medium text-lg text-black list-none select-none">
                    <span>Kenapa dibatasi maksimal 10 kali jepret?</span>
                    <span class="text-xl transition-transform duration-200 group-open:rotate-45 font-mono">+</span>
                </summary>
                <div class="mt-4 text-sm font-light text-neutral-600 leading-relaxed pr-6">
                    Karena momen terbaik lahir saat ada rasa antisipasi. Batas 10 take membuat setiap jepretan terasa berharga, sama seperti ketika kalian masuk ke bilik photobooth fisik sungguhan.
                </div>
            </details>

            <details class="group py-6 cursor-pointer">
                <summary class="flex items-center justify-between font-sans font-medium text-lg text-black list-none select-none">
                    <span>Apakah hasilnya bisa dicetak fisik?</span>
                    <span class="text-xl transition-transform duration-200 group-open:rotate-45 font-mono">+</span>
                </summary>
                <div class="mt-4 text-sm font-light text-neutral-600 leading-relaxed pr-6">
                    Bisa banget! Unduhan berformat PNG resolusi tinggi siap dicetak di percetakan foto lokal ukuran strip photobooth standar, polaroid, atau kertas foto 4R tanpa pecah.
                </div>
            </details>
        </div>
    </div>
</section>


<section class="py-20 md:py-28 bg-gradient-to-b from-white via-[#cdffea]/25 to-[#e7d4ff]/30 text-center border-b border-black">
    <div class="max-w-4xl mx-auto px-6">
        <span class="text-xs uppercase tracking-widest text-neutral-500 font-mono">SAATNYA BERSAMA</span>
        <h2 class="font-serif italic font-normal text-3xl sm:text-5xl lg:text-6xl text-black mt-3 mb-6">
            Kapan terakhir kali kalian punya foto berdua yang rapi?
        </h2>
        <p class="font-sans font-light text-neutral-600 text-base sm:text-lg max-w-xl mx-auto mb-8">
            Jangan tunggu sampai tiket liburan terbeli. Buat satu momen hari ini, dari tempat kalian masing-masing.
        </p>

        <div class="flex flex-col sm:flex-row items-center justify-center gap-3.5">
            <a
                href="{{ auth()->check() ? route('dashboard') : route('register') }}"
                class="w-full sm:w-auto inline-flex items-center justify-center gap-2.5 h-13 px-8 bg-black text-white border border-black font-sans font-semibold text-base shadow-[4px_4px_0px_#3cd9b3] hover:-translate-y-0.5 hover:shadow-[6px_6px_0px_#3cd9b3] transition"
            >
                <span class="w-2.5 h-2.5 rounded-full bg-[#3cd9b3] animate-pulse"></span>
                <span>Mulai Sesi Foto Sekarang</span>
                <span>&rarr;</span>
            </a>
            <button
                type="button"
                onclick="openStudioModal('classic')"
                class="w-full sm:w-auto inline-flex items-center justify-center gap-2 h-13 px-7 bg-white hover:bg-neutral-100 text-black border border-black font-sans font-medium text-base transition cursor-pointer"
            >
                <span>Tes Kamera Simulasi</span>
            </button>
        </div>
        <p class="text-xs font-light text-neutral-600 mt-4">
            Gratis 3 Token Percobaan &middot; Tidak butuh kartu kredit &middot; Link sesi siap dalam 5 detik
        </p>
        @guest
            <p class="text-xs font-mono text-neutral-500 mt-2">
                Desainer atau ilustrator? <a href="{{ route('creator.register') }}" class="text-black font-semibold underline hover:text-teal-800">Daftar Sebagai Creator &rarr;</a>
            </p>
        @endguest
    </div>
</section>

<footer class="py-12 md:py-16 bg-white border-t border-black text-neutral-600 text-sm">
    <div class="max-w-7xl mx-auto px-6 flex flex-col md:flex-row justify-between items-start md:items-center gap-8">
        <div>
            <div class="flex items-center gap-2 mb-2">
                <svg class="w-5 h-5 shrink-0" viewBox="0 0 24 24" fill="none" xmlns="http://www.w3.org/2000/svg">
                    <path d="M3 5C3 3.89543 3.89543 3 5 3H11V21H5C3.89543 21 3 20.1046 3 19V5Z" stroke="#000000" stroke-width="1.75"/>
                    <path d="M13 3H19C20.1046 3 21 3.89543 21 5V19C21 20.1046 20.1046 21 19 21H13V3Z" stroke="#000000" stroke-width="1.75"/>
                    <circle cx="12" cy="12" r="3" fill="#000000"/>
                    <circle cx="12" cy="12" r="1.2" fill="#3cd9b3"/>
                </svg>
                <span class="font-semibold tracking-tight text-black text-base">SEFRAME</span>
            </div>
            <p class="font-light text-xs text-neutral-500">
                Photobooth online kolaboratif untuk menghubungkan yang terpisah jarak.
            </p>
        </div>

        <div class="flex flex-wrap items-center gap-6 text-xs text-neutral-500 font-mono">
            <span>&copy; {{ date('Y') }} SEFRAME. ALL RIGHTS RESERVED.</span>
            <span class="text-black">&bull;</span>
            <a href="#cara-kerja" class="hover:text-black transition">CARA KERJA</a>
            <a href="#frame" class="hover:text-black transition">FRAME</a>
            <a href="#fitur" class="hover:text-black transition">FITUR</a>
            <a href="#faq" class="hover:text-black transition">FAQ</a>
            <a href="{{ route('creator.register') }}" class="hover:text-black text-black font-semibold transition">GABUNG CREATOR &rarr;</a>
        </div>
    </div>

<!-- Modal Pilihan Sebelum Masuk Sesi Simulasi -->
<div id="pre-studio-modal" class="fixed inset-0 z-50 hidden items-center justify-center p-2.5 sm:p-4 bg-black/60 backdrop-blur-sm" onclick="if (event.target === this) closePreStudioModal();">
    <div class="bg-white border-2 border-black max-w-2xl w-full max-h-[92dvh] flex flex-col overflow-hidden shadow-[6px_6px_0px_#000] animate-modal-in" onclick="event.stopPropagation()">
        <div class="px-4 sm:px-6 py-3.5 sm:py-4 border-b border-black flex items-center justify-between bg-white flex-shrink-0">
            <div>
                <div class="flex items-center gap-2">
                    <span id="pre-studio-step-badge" class="font-mono text-[10px] font-bold uppercase tracking-wider px-2 py-0.5 border border-black bg-[#cdffea] text-black">LANGKAH 1 / 2</span>
                    <span class="font-mono text-[10px] text-neutral-500 uppercase">SEBELUM MASUK SESI</span>
                </div>
                <h3 id="pre-studio-modal-title" class="font-sans font-semibold text-base sm:text-lg text-black mt-1">Pilih Jumlah Kotak Frame</h3>
            </div>
            <button type="button" class="w-8 h-8 rounded-full border border-black flex items-center justify-center text-sm hover:bg-black hover:text-white transition cursor-pointer shrink-0" onclick="closePreStudioModal()">
                &times;
            </button>
        </div>

        <div class="p-4 sm:p-6 min-h-0 flex-1 overflow-y-auto overscroll-contain bg-neutral-50" style="-webkit-overflow-scrolling: touch;">
            <!-- Step 1: Pilih Jumlah Kotak -->
            <div id="pre-studio-step-1" class="space-y-3">
                <p class="text-xs font-mono text-neutral-600">Pilih jumlah kotak foto terlebih dahulu (1&ndash;8 kotak), lalu pilih desain frame yang sesuai.</p>
                <div class="grid grid-cols-2 sm:grid-cols-4 gap-2.5">
                    @for ($boxNum = 1; $boxNum <= 8; $boxNum++)
                        @php $slotDbCount = (int) ($slotFrameCounts[$boxNum] ?? 0); @endphp
                        <button
                            type="button"
                            id="pre-box-btn-{{ $boxNum }}"
                            onclick="selectPreStudioBoxCount({{ $boxNum }}, true)"
                            class="p-3 border border-black text-left transition cursor-pointer flex flex-col justify-between gap-1.5 {{ $boxNum === 4 ? 'bg-black text-white shadow-[3px_3px_0px_#3cd9b3]' : 'bg-white text-black hover:bg-neutral-100' }}"
                        >
                            <div class="flex items-center justify-between w-full">
                                <span class="font-mono text-sm font-bold">{{ $boxNum }} Kotak</span>
                                <span class="text-[10px] font-mono opacity-80">{{ $boxNum }} Take</span>
                            </div>
                            <span class="inline-block w-fit px-1.5 py-0.5 text-[10px] font-mono font-bold border border-current {{ $boxNum === 4 ? 'bg-[#3cd9b3] text-black border-black' : 'bg-[#cdffea] text-black border-black/50' }}">
                                {{ $slotDbCount }} Frame
                            </span>
                        </button>
                    @endfor
                </div>
            </div>

            <!-- Step 2: Pilih Frame Sesuai Isi Kotak -->
            <div id="pre-studio-step-2" class="hidden space-y-3">
                <div class="flex flex-wrap items-center justify-between gap-2 pb-2.5 border-b border-neutral-200">
                    <div class="flex items-center gap-2">
                        <span id="pre-studio-chosen-box-label" class="text-xs font-mono font-bold uppercase tracking-wider text-black">Frame untuk 4 Kotak</span>
                        <span id="pre-studio-frame-count-badge" class="text-[11px] font-mono font-bold px-2 py-0.5 border border-black bg-[#cdffea] text-black">0 Frame</span>
                    </div>
                    <button type="button" onclick="goToPreStudioStep(1)" class="text-xs font-mono font-bold underline text-black hover:text-emerald-700 cursor-pointer">
                        &larr; Ganti Jumlah Kotak
                    </button>
                </div>

                <div id="pre-studio-frame-list" class="grid grid-cols-2 sm:grid-cols-3 gap-2.5 max-h-72 overflow-y-auto pr-1"></div>

                <div id="pre-studio-fallback-styles" class="hidden pt-2">
                    <span class="block text-[11px] font-mono text-neutral-500 mb-2">Belum ada frame database untuk jumlah kotak ini. Pilih gaya strip simulasi:</span>
                    <div class="grid grid-cols-2 sm:grid-cols-3 gap-2">
                        @foreach ([
                            'classic' => 'Classic Strip',
                            'polaroid' => 'Polaroid',
                            'film' => 'Film Roll',
                            'arch' => 'Arch',
                            'duo' => 'Duo Split',
                            'pastel' => 'Pastel Dots',
                        ] as $fKey => $fLabel)
                            <button
                                type="button"
                                id="pre-frame-btn-{{ $fKey }}"
                                onclick="selectPreStudioFrame('{{ $fKey }}')"
                                class="px-3 py-2 border border-black text-xs font-mono font-bold transition cursor-pointer text-center {{ $fKey === 'duo' ? 'bg-black text-white' : 'bg-white text-black hover:bg-neutral-100' }}"
                            >
                                {{ $fLabel }}
                            </button>
                        @endforeach
                    </div>
                </div>
            </div>
        </div>

        <div class="px-6 py-4 border-t border-black bg-white flex flex-col sm:flex-row items-stretch sm:items-center justify-between gap-3">
            <div class="text-xs font-mono text-neutral-600">
                Pilihan: <strong id="pre-studio-summary" class="text-black">4 Kotak</strong>
            </div>
            <div class="flex items-center gap-2.5">
                <button type="button" id="pre-studio-back-btn" onclick="goToPreStudioStep(1)" class="hidden px-4 py-2.5 border border-black bg-white text-black text-xs font-mono font-bold hover:bg-neutral-100 transition cursor-pointer">
                    &larr; Kembali
                </button>
                <button type="button" id="pre-studio-cancel-btn" onclick="closePreStudioModal()" class="px-4 py-2.5 border border-black bg-white text-black text-xs font-mono font-bold hover:bg-neutral-100 transition cursor-pointer">
                    Batal
                </button>
                <button type="button" id="pre-studio-next-btn" onclick="goToPreStudioStep(2)" class="px-5 py-2.5 border border-black bg-black text-white text-xs sm:text-sm font-sans font-semibold shadow-[3px_3px_0px_#3cd9b3] hover:-translate-y-0.5 transition cursor-pointer">
                    Lanjut Pilih Frame &rarr;
                </button>
                <button type="button" id="pre-studio-enter-btn" onclick="confirmPreStudioAndEnter()" class="hidden px-5 py-2.5 border border-black bg-black text-white text-xs sm:text-sm font-sans font-semibold shadow-[3px_3px_0px_#3cd9b3] hover:-translate-y-0.5 transition cursor-pointer">
                    Masuk Sesi &amp; Aktifkan Kamera &rarr;
                </button>
            </div>
        </div>
    </div>
</div>

<div id="photo-studio-modal" class="fixed inset-0 z-50 hidden items-center justify-center p-2 sm:p-4 bg-black/60 backdrop-blur-sm" onclick="handleBackdropClick(event)">
    <div class="bg-white border border-black max-w-5xl w-full max-h-[92dvh] flex flex-col overflow-hidden animate-modal-in" onclick="event.stopPropagation()">
        <div class="px-4 sm:px-6 py-3.5 sm:py-4 border-b border-black flex items-center justify-between bg-white flex-shrink-0">
            <div class="flex items-center gap-3 min-w-0">
                <span class="w-3 h-3 rounded-full bg-mint-teal inline-block animate-ping shrink-0"></span>
                <div class="min-w-0">
                    <h3 class="font-sans font-medium text-sm sm:text-base text-black flex items-center gap-2 truncate">
                        <span>SEFRAME Live Simulation Studio</span>
                    </h3>
                </div>
            </div>

            <button type="button" class="w-8 h-8 rounded-full border border-black flex items-center justify-center text-sm hover:bg-black hover:text-white transition shrink-0 cursor-pointer" onclick="closeStudioModal()">
                &times;
            </button>
        </div>

        <div id="photo-studio-scroll-body" class="grid grid-cols-1 md:grid-cols-12 gap-5 md:gap-6 p-4 sm:p-5 md:p-6 min-h-0 flex-1 overflow-y-auto overscroll-contain bg-neutral-50" style="-webkit-overflow-scrolling: touch;">
            <!-- KIRI (Tablet & Desktop) / ATAS (Mobile Scroll): Simulasi Foto -->
            <div class="md:col-span-7 min-w-0 flex flex-col justify-between">
                <div>
                    <div class="mb-3">
                        <span class="block text-[11px] font-mono uppercase tracking-wider text-neutral-500 mb-2">PILIH TEMPLAT FRAME:</span>
                        <div class="flex flex-nowrap md:flex-wrap gap-2 overflow-x-auto pb-1">
                            <button type="button" id="tab-classic" class="frame-tab-btn active shrink-0 px-3 py-1 rounded-full text-xs font-medium border border-black transition" onclick="switchStudioFrame('classic')">Classic Strip</button>
                            <button type="button" id="tab-polaroid" class="frame-tab-btn shrink-0 px-3 py-1 rounded-full text-xs font-medium border border-black transition" onclick="switchStudioFrame('polaroid')">Polaroid</button>
                            <button type="button" id="tab-film" class="frame-tab-btn shrink-0 px-3 py-1 rounded-full text-xs font-medium border border-black transition" onclick="switchStudioFrame('film')">Film Roll</button>
                            <button type="button" id="tab-arch" class="frame-tab-btn shrink-0 px-3 py-1 rounded-full text-xs font-medium border border-black transition" onclick="switchStudioFrame('arch')">Arch</button>
                            <button type="button" id="tab-duo" class="frame-tab-btn shrink-0 px-3 py-1 rounded-full text-xs font-medium border border-black transition" onclick="switchStudioFrame('duo')">Duo Split</button>
                            <button type="button" id="tab-pastel" class="frame-tab-btn shrink-0 px-3 py-1 rounded-full text-xs font-medium border border-black transition" onclick="switchStudioFrame('pastel')">Pastel Dots</button>
                        </div>
                    </div>

                    <div class="mb-4">
                        <span class="block text-[11px] font-mono uppercase tracking-wider text-neutral-500 mb-2">JUMLAH KOTAK FRAME (1&ndash;8 KOTAK):</span>
                        <div id="studio-box-count-tabs" class="flex flex-nowrap md:flex-wrap gap-1.5 overflow-x-auto pb-1">
                            @for ($boxCount = 1; $boxCount <= 8; $boxCount++)
                                <button
                                    type="button"
                                    id="box-count-btn-{{ $boxCount }}"
                                    onclick="setStudioBoxCount({{ $boxCount }})"
                                    class="shrink-0 px-3 py-1 rounded-full text-xs font-mono font-bold border border-black transition cursor-pointer {{ $boxCount === 4 ? 'bg-black text-white' : 'bg-white text-black hover:bg-neutral-100' }}"
                                >
                                    {{ $boxCount }} Kotak
                                </button>
                            @endfor
                        </div>
                    </div>

                    <div class="mb-2.5 flex flex-wrap items-center justify-between gap-2 text-xs">
                        <span id="studio-cam-status" class="inline-flex items-center gap-1.5 font-mono text-[11px] text-neutral-600">
                            <span id="studio-cam-dot" class="w-2 h-2 rounded-full bg-amber-400"></span>
                            <span id="studio-cam-status-text">Menghubungkan kamera Anda...</span>
                        </span>
                        <div class="flex items-center gap-1.5">
                            <button type="button" id="btn-studio-mirror" onclick="toggleStudioMirror()" class="px-2.5 py-1 rounded-full text-[11px] font-mono border border-black bg-white hover:bg-neutral-100 text-black transition cursor-pointer">
                                Mirror: ON
                            </button>
                            <button type="button" id="btn-studio-cam-toggle" onclick="toggleStudioCamera()" class="px-2.5 py-1 rounded-full text-[11px] font-mono border border-black bg-black text-white hover:bg-neutral-800 transition cursor-pointer">
                                Matikan Kamera
                            </button>
                        </div>
                    </div>

                    <div id="camera-booth-stage" class="relative bg-black border border-neutral-800 p-2.5 sm:p-4 rounded-none grid grid-cols-2 gap-2.5 sm:gap-4">
                        <div id="studio-flash" class="absolute inset-0 bg-white opacity-0 pointer-events-none transition-opacity duration-75 z-40"></div>

                        <div id="studio-countdown" class="absolute inset-0 hidden items-center justify-center font-sans font-bold text-7xl text-white z-30 pointer-events-none drop-shadow-[0_4px_12px_rgba(0,0,0,0.9)]">3</div>

                        <!-- Kotak #1: Kamera Sendiri -->
                        <div class="bg-neutral-900 border border-neutral-700 p-2.5 flex flex-col items-center relative">
                            <div class="w-full flex justify-between text-[10px] font-mono text-neutral-400 mb-2">
                                <span class="bg-black text-mint-teal px-1.5 py-0.5 font-bold">KOTAK #1 &bull; KAMERA ANDA</span>
                                <span class="text-emerald-400 font-semibold">LIVE</span>
                            </div>

                            <div class="w-full aspect-[4/3] bg-black border border-neutral-800 relative overflow-hidden flex items-center justify-center">
                                <video id="studio-video-user" autoplay muted playsinline class="hidden w-full h-full object-cover"></video>
                                <div id="avatar-user" class="flex flex-col items-center justify-center gap-1.5 text-neutral-400 p-3 text-center">
                                    <svg class="w-12 h-12 text-white/80" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.5" stroke-linecap="round" stroke-linejoin="round">
                                        <circle cx="12" cy="7" r="4"/>
                                        <path d="M5.5 21a6.5 6.5 0 0 1 13 0"/>
                                        <path d="M10 7h.01M14 7h.01"/>
                                        <path id="mouth-user" d="M11 9.5c.6.4 1.4.4 2 0"/>
                                    </svg>
                                    <span class="text-[10px] font-mono">Kamera belum aktif</span>
                                </div>
                            </div>
                        </div>

                        <!-- Kotak #2: Kamera Sendiri -->
                        <div class="bg-neutral-900 border border-neutral-700 p-2.5 flex flex-col items-center relative">
                            <div class="w-full flex justify-between text-[10px] font-mono text-neutral-400 mb-2">
                                <span class="bg-black text-mint-teal px-1.5 py-0.5 font-bold">KOTAK #2 &bull; KAMERA ANDA</span>
                                <span class="text-emerald-400 font-semibold">LIVE</span>
                            </div>

                            <div class="w-full aspect-[4/3] bg-black border border-neutral-800 relative overflow-hidden flex items-center justify-center">
                                <video id="studio-video-partner" autoplay muted playsinline class="hidden w-full h-full object-cover"></video>
                                <div id="avatar-partner" class="flex flex-col items-center justify-center gap-1.5 text-neutral-400 p-3 text-center">
                                    <svg class="w-12 h-12 text-white/80" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.5" stroke-linecap="round" stroke-linejoin="round">
                                        <circle cx="12" cy="7" r="4"/>
                                        <path d="M5.5 21a6.5 6.5 0 0 1 13 0"/>
                                        <path d="M10 7h.01M14 7h.01"/>
                                        <path id="mouth-partner" d="M10.5 9.5c.8.6 2.2.6 3 0"/>
                                    </svg>
                                    <span class="text-[10px] font-mono">Kamera belum aktif</span>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>

                <div class="mt-4 flex flex-col gap-2.5">
                    <x-button class="w-full h-11 text-sm font-medium gap-2" type="button" id="btn-studio-shutter" onclick="triggerStudioShutter()">
                        <svg id="btn-studio-shutter-icon" class="w-4 h-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                            <circle cx="12" cy="12" r="10"></circle>
                            <circle cx="12" cy="12" r="3"></circle>
                        </svg>
                        <span id="btn-studio-shutter-label">Jepret Otomatis (Kotak <span id="btn-take-num">1</span>/<span id="btn-take-max">4</span>)</span>
                    </x-button>

                    <div class="flex gap-2">
                        <x-button variant="secondary" class="flex-1 h-8 text-xs bg-white" type="button" onclick="resetStudioTakes()">
                            Reset Ulang
                        </x-button>
                        <x-button variant="secondary" class="flex-1 h-8 text-xs bg-white" type="button" onclick="fillAllRandomTakes()">
                            <span id="btn-studio-autofill-label">Auto-Fill 4 Take</span>
                        </x-button>
                    </div>
                </div>
            </div>

            <!-- KANAN (Tablet & Desktop) / BAWAH (Mobile Scroll): Hasil Frame & Unduh -->
            <div class="md:col-span-5 min-w-0 flex flex-col items-center md:sticky md:top-0 md:self-start pt-2 md:pt-0 border-t border-black/15 md:border-t-0">
                <div class="w-full flex justify-between items-center mb-3">

                    <div class="flex items-center gap-1.5">
                        <span class="w-5 h-5 rounded-full border border-black cursor-pointer bg-white transition hover:scale-110 active-swatch ring-2 ring-black" onclick="setStudioPaperColor('#ffffff')" title="Putih"></span>
                        <span class="w-5 h-5 rounded-full border border-black cursor-pointer bg-neutral-900 transition hover:scale-110" onclick="setStudioPaperColor('#1a1a1a')" title="Hitam"></span>
                        <span class="w-5 h-5 rounded-full border border-black cursor-pointer bg-[#ffedbe] transition hover:scale-110" onclick="setStudioPaperColor('#ffedbe')" title="Pastel Cream"></span>
                        <span class="w-5 h-5 rounded-full border border-black cursor-pointer bg-[#cdffea] transition hover:scale-110" onclick="setStudioPaperColor('#cdffea')" title="Pastel Mint"></span>
                        <span class="w-5 h-5 rounded-full border border-black cursor-pointer bg-[#e7d4ff] transition hover:scale-110" onclick="setStudioPaperColor('#e7d4ff')" title="Pastel Lavender"></span>
                    </div>
                </div>

                <div id="studio-active-db-frame-badge" class="hidden w-full max-w-[320px] mb-2 px-2.5 py-1 border border-black bg-[#cdffea] text-[11px] font-mono font-bold text-black flex items-center justify-between gap-2">
                    <span id="studio-active-db-frame-name" class="truncate">Frame Terpilih</span>
                </div>

                <div id="studio-rendered-strip" class="w-full max-w-[320px] bg-white border border-black p-4 flex flex-col transition-colors duration-200">
                    <!-- Frame Database Stage (Aktif ketika frame database terpilih) -->
                    <div id="studio-db-frame-stage" class="hidden relative w-full bg-white border border-black overflow-hidden mx-auto">
                        <div id="studio-db-frame-slots" class="absolute inset-0 z-10"></div>
                        <img id="studio-db-frame-overlay" src="" alt="Frame Terpilih" class="relative z-20 w-full h-full object-fill block pointer-events-none" />
                    </div>

                    <div id="studio-classic-strip-body">
                        <div id="rendered-strip-header" class="text-center pb-2 mb-2 border-b border-neutral-200">
                            <div id="rendered-strip-title" class="font-mono text-[10px] font-bold tracking-wider text-black">
                                SEFRAME PHOTOBOOTH &bull; CLASSIC STRIP
                            </div>
                        </div>

                        <div id="rendered-slots-container" class="flex flex-col gap-2">
                            <div class="rendered-photo-slot bg-neutral-100 border border-neutral-300 h-24 flex items-center justify-center relative overflow-hidden" id="slot-1">
                                <span class="text-neutral-400 text-xs font-light">Take 1 Kosong</span>
                            </div>
                            <div class="rendered-photo-slot bg-neutral-100 border border-neutral-300 h-24 flex items-center justify-center relative overflow-hidden" id="slot-2">
                                <span class="text-neutral-400 text-xs font-light">Take 2 Kosong</span>
                            </div>
                            <div class="rendered-photo-slot bg-neutral-100 border border-neutral-300 h-24 flex items-center justify-center relative overflow-hidden" id="slot-3">
                                <span class="text-neutral-400 text-xs font-light">Take 3 Kosong</span>
                            </div>
                            <div class="rendered-photo-slot bg-neutral-100 border border-neutral-300 h-24 flex items-center justify-center relative overflow-hidden" id="slot-4">
                                <span class="text-neutral-400 text-xs font-light">Take 4 Kosong</span>
                            </div>
                        </div>
                    </div>

                    <!-- Pratinjau Animasi Hasil Jepretan (Muncul saat Play Animasi aktif) -->
                    <div id="studio-anim-preview" class="hidden relative bg-black border border-black aspect-[4/3] overflow-hidden">
                        <img id="studio-anim-img" src="" alt="Animasi Hasil Jepretan" class="w-full h-full object-cover transition-transform duration-300" />
                        <span id="studio-anim-badge" class="absolute top-2 left-2 px-2 py-0.5 bg-black/80 text-[#3cd9b3] font-mono text-[10px] font-bold border border-white/20">
                            ▶ ANIMASI • TAKE 1
                        </span>
                    </div>

                    <div id="rendered-strip-footer" class="text-center pt-2.5 mt-2 border-t border-neutral-200">
                        <div id="rendered-strip-caption" class="font-serif italic text-xs text-black">
                            Malang &times; Bandung &bull; 03 Okt 2026
                        </div>
                        <div class="font-mono text-[9px] text-neutral-500 tracking-wider mt-0.5 uppercase">
                            Dekat itu soal rasa, bukan jarak
                        </div>
                    </div>
                </div>

                <div class="mt-4 w-full max-w-[320px] flex flex-col gap-2">
                    <div class="grid grid-cols-2 gap-2">
                        <button
                            type="button"
                            id="btn-studio-anim-toggle"
                            onclick="toggleStudioAnimation()"
                            class="h-9 px-3 rounded-full border border-black bg-[#cdffea] hover:bg-emerald-300 text-black text-xs font-semibold inline-flex items-center justify-center gap-1.5 transition cursor-pointer"
                        >
                            <span id="studio-anim-toggle-icon">&#9654;</span>
                            <span id="studio-anim-toggle-text">Live Photo</span>
                        </button>
                        <button
                            type="button"
                            id="btn-studio-anim-download"
                            onclick="downloadStudioAnimation()"
                            class="h-9 px-3 rounded-full border border-black bg-white hover:bg-neutral-100 text-black text-xs font-semibold inline-flex items-center justify-center gap-1.5 transition cursor-pointer"
                        >
                            <span>&#8681;</span>
                            <span id="studio-anim-dl-text">Unduh Animasi</span>
                        </button>
                    </div>

                    <x-button class="w-full h-10 text-xs gap-2" type="button" onclick="downloadStudioStrip()">
                        <svg class="w-4 h-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                            <path d="M21 15v4a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2v-4"></path>
                            <polyline points="7 10 12 15 17 10"></polyline>
                            <line x1="12" y1="15" x2="12" y2="3"></line>
                        </svg>
                        <span>Unduh Foto (PNG Canvas)</span>
                    </x-button>

                    <x-button variant="secondary" class="w-full h-9 text-xs text-center bg-white" href="{{ route('register') }}">
                        Buat Sesi Asli Bareng Dia &rarr;
                    </x-button>
                </div>
            </div>
        </div>
    </div>
</div>

<canvas id="studio-export-canvas" width="600" height="960" class="hidden"></canvas>
@include('partials.animation-exporter')


<script>
    // Studio State (Simulasi Kamera Sendiri untuk Seluruh Kotak)
    const studioState = {
        activeFrame: 'classic',
        paperColor: '#ffffff',
        currentTake: 1,
        maxTakes: 4,
        userPose: 'smile',
        partnerPose: 'smile',
        takes: [null, null, null, null],
        isShutterActive: false,
        autoSequenceActive: false,
        countdownTimer: null,
        nextTakeTimer: null,
        cameraStream: null,
        cameraActive: false,
        isMirrored: true
    };

    function updateStudioCameraUI(active, statusText = '') {
        const videoUser = document.getElementById('studio-video-user');
        const videoPartner = document.getElementById('studio-video-partner');
        const avatarUser = document.getElementById('avatar-user');
        const avatarPartner = document.getElementById('avatar-partner');
        const dot = document.getElementById('studio-cam-dot');
        const textEl = document.getElementById('studio-cam-status-text');
        const toggleBtn = document.getElementById('btn-studio-cam-toggle');
        const mirrorBtn = document.getElementById('btn-studio-mirror');

        const transformVal = studioState.isMirrored ? 'scaleX(-1)' : 'scaleX(1)';
        [videoUser, videoPartner].forEach((v) => {
            if (!v) return;
            v.style.transform = transformVal;
            v.classList.toggle('hidden', !active);
        });
        [avatarUser, avatarPartner].forEach((a) => {
            if (a) a.classList.toggle('hidden', active);
        });

        if (dot) {
            dot.className = active
                ? 'w-2 h-2 rounded-full bg-emerald-500 animate-pulse'
                : 'w-2 h-2 rounded-full bg-rose-500';
        }
        if (textEl) {
            textEl.textContent = statusText || (active ? 'Kamera aktif di semua kotak' : 'Kamera nonaktif');
        }
        if (toggleBtn) {
            toggleBtn.textContent = active ? 'Matikan Kamera' : 'Aktifkan Kamera';
        }
        if (mirrorBtn) {
            mirrorBtn.textContent = `Mirror: ${studioState.isMirrored ? 'ON' : 'OFF'}`;
        }
    }

    async function startStudioCamera() {
        if (!navigator.mediaDevices || typeof navigator.mediaDevices.getUserMedia !== 'function') {
            studioState.cameraActive = false;
            updateStudioCameraUI(false, '');
            return false;
        }

        try {
            stopStudioCamera(false);
            updateStudioCameraUI(false, 'Meminta izin kamera...');

            const stream = await navigator.mediaDevices.getUserMedia({
                video: { width: { ideal: 960 }, height: { ideal: 720 }, facingMode: 'user' },
                audio: false
            });

            studioState.cameraStream = stream;
            studioState.cameraActive = true;

            const videoUser = document.getElementById('studio-video-user');
            const videoPartner = document.getElementById('studio-video-partner');
            [videoUser, videoPartner].forEach((v) => {
                if (!v) return;
                v.srcObject = stream;
                v.muted = true;
                v.playsInline = true;
                v.play().catch(() => {});
            });

            updateStudioCameraUI(true, 'Kamera Anda aktif di semua kotak');
            return true;
        } catch (err) {
            studioState.cameraActive = false;
            updateStudioCameraUI(false, 'Izin kamera ditolak / tidak tersedia');
            return false;
        }
    }

    function stopStudioCamera(updateUi = true) {
        if (studioState.cameraStream) {
            studioState.cameraStream.getTracks().forEach((t) => t.stop());
            studioState.cameraStream = null;
        }
        studioState.cameraActive = false;
        ['studio-video-user', 'studio-video-partner'].forEach((id) => {
            const v = document.getElementById(id);
            if (v) v.srcObject = null;
        });
        if (updateUi) {
            updateStudioCameraUI(false, 'Kamera dimatikan');
        }
    }

    function toggleStudioCamera() {
        if (studioState.cameraActive) {
            stopStudioCamera(true);
        } else {
            startStudioCamera();
        }
    }

    function toggleStudioMirror() {
        studioState.isMirrored = !studioState.isMirrored;
        updateStudioCameraUI(studioState.cameraActive);
    }

    function captureStudioCameraSnapshot() {
        const video = document.getElementById('studio-video-user');
        if (!studioState.cameraActive || !video || video.videoWidth === 0 || video.videoHeight === 0) {
            return null;
        }
        const capCanvas = document.createElement('canvas');
        capCanvas.width = video.videoWidth;
        capCanvas.height = video.videoHeight;
        const capCtx = capCanvas.getContext('2d');
        if (studioState.isMirrored) {
            capCtx.translate(capCanvas.width, 0);
            capCtx.scale(-1, 1);
        }
        capCtx.drawImage(video, 0, 0, capCanvas.width, capCanvas.height);
        return capCanvas.toDataURL('image/jpeg', 0.9);
    }

    // Daftar Frame Aktif dari Database untuk dipilih sesuai jumlah kotak (di-load lazy agar halaman / ringan & cepat)
    let studioCatalogFrames = [];
    let studioCatalogLoaded = false;
    let studioCatalogPromise = null;

    async function ensureStudioCatalogLoaded() {
        if (studioCatalogLoaded) return studioCatalogFrames;
        if (studioCatalogPromise) return studioCatalogPromise;

        studioCatalogPromise = fetch('{{ route('studio.frames') }}', {
            headers: { 'Accept': 'application/json' }
        })
            .then((res) => (res.ok ? res.json() : []))
            .then((data) => {
                studioCatalogFrames = Array.isArray(data) ? data : [];
                studioCatalogLoaded = true;
                return studioCatalogFrames;
            })
            .catch(() => {
                studioCatalogFrames = [];
                studioCatalogLoaded = true;
                return studioCatalogFrames;
            });

        return studioCatalogPromise;
    }

    // Ubah jumlah kotak frame simulasi (1-8 kotak)
    function setStudioBoxCount(count) {
        const clamped = Math.max(1, Math.min(8, parseInt(count, 10) || 4));
        stopStudioShutterSequence();
        stopStudioAnimation();
        studioState.maxTakes = clamped;

        if (!studioState.selectedDbFrame || Number(studioState.selectedDbFrame.slot_count) !== clamped) {
            const matched = studioCatalogFrames.find((f) => Number(f.slot_count) === clamped) || null;
            studioState.selectedDbFrame = matched;
        }

        const nextTakes = [];
        for (let i = 0; i < clamped; i++) {
            nextTakes.push(studioState.takes[i] || null);
        }
        studioState.takes = nextTakes;
        if (studioState.currentTake > clamped) {
            studioState.currentTake = 1;
        }

        updateStudioShutterButtonUI();

        const autoFillLabel = document.getElementById('btn-studio-autofill-label');
        if (autoFillLabel) autoFillLabel.textContent = `Auto-Fill ${clamped} Take`;

        for (let n = 1; n <= 8; n++) {
            const btn = document.getElementById(`box-count-btn-${n}`);
            if (!btn) continue;
            if (n === clamped) {
                btn.className = 'shrink-0 px-3 py-1 rounded-full text-xs font-mono font-bold border border-black transition cursor-pointer bg-black text-white';
            } else {
                btn.className = 'shrink-0 px-3 py-1 rounded-full text-xs font-mono font-bold border border-black transition cursor-pointer bg-white text-black hover:bg-neutral-100';
            }
        }

        renderAllTakes();
    }

    // Pre-Session State & Modal (Sebelum Masuk Sesi Simulasi)
    const preStudioState = {
        step: 1,
        boxCount: 4,
        frameType: 'duo',
        selectedDbFrameId: null,
    };

    const preStudioFrameLabels = {
        classic: 'Classic Strip',
        polaroid: 'Polaroid',
        film: 'Film Roll',
        arch: 'Arch',
        duo: 'Duo Split',
        pastel: 'Pastel Dots',
    };

    function getPreSelectedDbFrame() {
        if (!preStudioState.selectedDbFrameId) return null;
        return studioCatalogFrames.find((f) => Number(f.id) === Number(preStudioState.selectedDbFrameId)) || null;
    }

    function updatePreStudioSummary() {
        const el = document.getElementById('pre-studio-summary');
        if (!el) return;
        if (preStudioState.step === 1) {
            el.textContent = `${preStudioState.boxCount} Kotak`;
            return;
        }
        const dbFrame = getPreSelectedDbFrame();
        const label = dbFrame ? dbFrame.title : (preStudioFrameLabels[preStudioState.frameType] || 'Classic Strip');
        el.textContent = `${preStudioState.boxCount} Kotak • ${label}`;
    }

    function goToPreStudioStep(stepNum) {
        preStudioState.step = stepNum === 2 ? 2 : 1;
        const step1El = document.getElementById('pre-studio-step-1');
        const step2El = document.getElementById('pre-studio-step-2');
        const badgeEl = document.getElementById('pre-studio-step-badge');
        const titleEl = document.getElementById('pre-studio-modal-title');
        const backBtn = document.getElementById('pre-studio-back-btn');
        const cancelBtn = document.getElementById('pre-studio-cancel-btn');
        const nextBtn = document.getElementById('pre-studio-next-btn');
        const enterBtn = document.getElementById('pre-studio-enter-btn');
        const chosenBoxLabel = document.getElementById('pre-studio-chosen-box-label');

        const isStep2 = preStudioState.step === 2;
        if (step1El) step1El.classList.toggle('hidden', isStep2);
        if (step2El) step2El.classList.toggle('hidden', !isStep2);
        if (backBtn) backBtn.classList.toggle('hidden', !isStep2);
        if (cancelBtn) cancelBtn.classList.toggle('hidden', isStep2);
        if (nextBtn) nextBtn.classList.toggle('hidden', isStep2);
        if (enterBtn) enterBtn.classList.toggle('hidden', !isStep2);
        if (badgeEl) badgeEl.textContent = isStep2 ? 'LANGKAH 2 / 2' : 'LANGKAH 1 / 2';
        if (titleEl) titleEl.textContent = isStep2 ? `Pilih Frame (${preStudioState.boxCount} Kotak)` : 'Pilih Jumlah Kotak Frame';
        if (chosenBoxLabel) chosenBoxLabel.textContent = `Frame untuk ${preStudioState.boxCount} Kotak`;

        if (isStep2) {
            renderPreStudioFramesForBox(preStudioState.boxCount, true);
            if (!studioCatalogLoaded) {
                ensureStudioCatalogLoaded().then(() => {
                    if (preStudioState.step === 2) {
                        renderPreStudioFramesForBox(preStudioState.boxCount, false);
                    }
                });
            }
        }
        updatePreStudioSummary();
    }

    function selectPreStudioDbFrame(frameId) {
        preStudioState.selectedDbFrameId = Number(frameId);
        renderPreStudioFramesForBox(preStudioState.boxCount, true);
        updatePreStudioSummary();
    }

    function renderPreStudioFramesForBox(boxCount, keepSelected = false) {
        const listEl = document.getElementById('pre-studio-frame-list');
        const badgeEl = document.getElementById('pre-studio-frame-count-badge');
        const fallbackEl = document.getElementById('pre-studio-fallback-styles');
        if (!listEl) return;

        if (!studioCatalogLoaded) {
            listEl.classList.remove('hidden');
            if (fallbackEl) fallbackEl.classList.add('hidden');
            if (badgeEl) badgeEl.textContent = 'Memuat...';
            listEl.innerHTML = '<div class="col-span-full py-6 text-center text-xs font-mono text-neutral-500">Memuat daftar frame...</div>';
            return;
        }

        const matching = studioCatalogFrames.filter((f) => Number(f.slot_count) === Number(boxCount));
        if (badgeEl) badgeEl.textContent = `${matching.length} Frame`;

        if (matching.length === 0) {
            preStudioState.selectedDbFrameId = null;
            listEl.innerHTML = '';
            listEl.classList.add('hidden');
            if (fallbackEl) fallbackEl.classList.remove('hidden');
            updatePreStudioSummary();
            return;
        }

        listEl.classList.remove('hidden');
        if (fallbackEl) fallbackEl.classList.add('hidden');

        const stillValid = keepSelected && matching.some((f) => Number(f.id) === Number(preStudioState.selectedDbFrameId));
        if (!stillValid) {
            preStudioState.selectedDbFrameId = matching[0].id;
        }

        listEl.innerHTML = '';
        matching.forEach((f) => {
            const isSelected = Number(f.id) === Number(preStudioState.selectedDbFrameId);
            const card = document.createElement('button');
            card.type = 'button';
            card.onclick = () => selectPreStudioDbFrame(f.id);
            card.className = `p-2 border border-black text-left transition cursor-pointer flex flex-col gap-1.5 ${
                isSelected ? 'bg-black text-white shadow-[3px_3px_0px_#3cd9b3]' : 'bg-white text-black hover:bg-neutral-100'
            }`;
            card.innerHTML = `
                <div class="w-full h-24 bg-neutral-100 border border-black/30 flex items-center justify-center overflow-hidden p-1">
                    <img src="${f.overlay_url}" alt="${f.title}" class="max-h-full max-w-full object-contain" />
                </div>
                <div class="w-full">
                    <div class="text-[11px] font-sans font-semibold truncate">${f.title}</div>
                    <div class="flex items-center justify-between text-[9px] font-mono opacity-80 mt-0.5">
                        <span>${f.slot_count} Kotak</span>
                        <span>${f.aspect_ratio || 'Strip'}</span>
                    </div>
                </div>
            `;
            listEl.appendChild(card);
        });
        updatePreStudioSummary();
    }

    function selectPreStudioBoxCount(count, advanceToStep2 = false) {
        preStudioState.boxCount = Math.max(1, Math.min(8, parseInt(count, 10) || 4));
        for (let n = 1; n <= 8; n++) {
            const btn = document.getElementById(`pre-box-btn-${n}`);
            if (!btn) continue;
            if (n === preStudioState.boxCount) {
                btn.className = 'p-3 border border-black text-left transition cursor-pointer flex flex-col justify-between gap-1.5 bg-black text-white shadow-[3px_3px_0px_#3cd9b3]';
            } else {
                btn.className = 'p-3 border border-black text-left transition cursor-pointer flex flex-col justify-between gap-1.5 bg-white text-black hover:bg-neutral-100';
            }
        }
        renderPreStudioFramesForBox(preStudioState.boxCount, false);
        if (advanceToStep2) {
            goToPreStudioStep(2);
        } else {
            updatePreStudioSummary();
        }
    }

    function selectPreStudioFrame(frameType) {
        preStudioState.frameType = frameType || 'duo';
        Object.keys(preStudioFrameLabels).forEach((k) => {
            const btn = document.getElementById(`pre-frame-btn-${k}`);
            if (!btn) return;
            if (k === preStudioState.frameType) {
                btn.className = 'px-3 py-2 border border-black text-xs font-mono font-bold transition cursor-pointer text-center bg-black text-white';
            } else {
                btn.className = 'px-3 py-2 border border-black text-xs font-mono font-bold transition cursor-pointer text-center bg-white text-black hover:bg-neutral-100';
            }
        });
        updatePreStudioSummary();
    }

    function openPreStudioModal(defaultFrame = 'duo') {
        const defaultSlot = studioState.maxTakes || 2;
        selectPreStudioFrame(defaultFrame || 'duo');
        selectPreStudioBoxCount(defaultSlot, false);
        goToPreStudioStep(1);
        const modal = document.getElementById('pre-studio-modal');
        if (modal) {
            modal.classList.remove('hidden');
            modal.classList.add('flex');
            document.body.style.overflow = 'hidden';
        }
        if (!studioCatalogLoaded) {
            ensureStudioCatalogLoaded().then(() => {
                if (preStudioState.step === 2) {
                    renderPreStudioFramesForBox(preStudioState.boxCount, false);
                }
            });
        }
    }

    function closePreStudioModal() {
        const modal = document.getElementById('pre-studio-modal');
        if (modal) {
            modal.classList.add('hidden');
            modal.classList.remove('flex');
            document.body.style.overflow = 'auto';
        }
    }

    function confirmPreStudioAndEnter() {
        const chosenFrame = preStudioState.frameType;
        const chosenBox = preStudioState.boxCount;
        const chosenDbFrame = getPreSelectedDbFrame();
        closePreStudioModal();
        openStudioModal(chosenFrame, chosenBox, chosenDbFrame);
    }

    // Open Modal
    function openStudioModal(frameType = 'classic', boxCount = null, dbFrame = null) {
        const modal = document.getElementById('photo-studio-modal');
        if (modal) {
            modal.classList.remove('hidden');
            modal.classList.add('flex');
            document.body.style.overflow = 'hidden';
            studioState.selectedDbFrame = dbFrame || null;
            setStudioBoxCount(boxCount !== null ? boxCount : (studioState.maxTakes || 4));
            switchStudioFrame(frameType);
            startStudioCamera();
        }
    }

    // Close Modal
    function closeStudioModal() {
        stopStudioShutterSequence();
        stopStudioAnimation();
        stopStudioCamera(true);
        const modal = document.getElementById('photo-studio-modal');
        if (modal) {
            modal.classList.add('hidden');
            modal.classList.remove('flex');
            document.body.style.overflow = 'auto';
        }
    }

    // Play / Stop & Download Animasi dari Hasil Jepretan Simulasi
    let studioAnimTimer = null;
    let studioAnimIdx = 0;

    function getStudioCapturedPhotoUrls() {
        return studioState.takes
            .filter((t) => t && t.photoUrl)
            .map((t) => t.photoUrl);
    }

    function stopStudioAnimation() {
        if (studioAnimTimer) {
            clearInterval(studioAnimTimer);
            studioAnimTimer = null;
        }
        const slotsBox = document.getElementById('rendered-slots-container');
        const dbStage = document.getElementById('studio-db-frame-stage');
        const animBox = document.getElementById('studio-anim-preview');
        const btn = document.getElementById('btn-studio-anim-toggle');
        const icon = document.getElementById('studio-anim-toggle-icon');
        const txt = document.getElementById('studio-anim-toggle-text');

        if (studioState.selectedDbFrame && dbStage) {
            dbStage.classList.remove('hidden');
        } else if (slotsBox) {
            slotsBox.classList.remove('hidden');
        }
        if (animBox) animBox.classList.add('hidden');
        if (btn) {
            btn.classList.remove('bg-rose-500', 'text-white', 'hover:bg-rose-600');
            btn.classList.add('bg-[#cdffea]', 'text-black', 'hover:bg-emerald-300');
        }
        if (icon) icon.innerHTML = '&#9654;';
        if (txt) txt.textContent = 'Play Animasi';
    }

    function toggleStudioAnimation() {
        if (studioAnimTimer) {
            stopStudioAnimation();
            return;
        }

        const urls = getStudioCapturedPhotoUrls();
        if (!urls.length) {
            alert('Belum ada foto hasil jepretan kamera. Tekan "Jepret Serentak" terlebih dahulu.');
            return;
        }

        const slotsBox = document.getElementById('rendered-slots-container');
        const dbStage = document.getElementById('studio-db-frame-stage');
        const animBox = document.getElementById('studio-anim-preview');
        const animImg = document.getElementById('studio-anim-img');
        const animBadge = document.getElementById('studio-anim-badge');
        const btn = document.getElementById('btn-studio-anim-toggle');
        const icon = document.getElementById('studio-anim-toggle-icon');
        const txt = document.getElementById('studio-anim-toggle-text');

        if (slotsBox) slotsBox.classList.add('hidden');
        if (dbStage) dbStage.classList.add('hidden');
        if (animBox) animBox.classList.remove('hidden');
        if (btn) {
            btn.classList.remove('bg-[#cdffea]', 'text-black', 'hover:bg-emerald-300');
            btn.classList.add('bg-rose-500', 'text-white', 'hover:bg-rose-600');
        }
        if (icon) icon.innerHTML = '&#9632;';
        if (txt) txt.textContent = 'Stop Animasi';

        studioAnimIdx = 0;
        const paint = () => {
            const currentUrls = getStudioCapturedPhotoUrls();
            if (!currentUrls.length) {
                stopStudioAnimation();
                return;
            }
            studioAnimIdx = studioAnimIdx % currentUrls.length;
            if (animImg) {
                animImg.src = currentUrls[studioAnimIdx];
                animImg.style.transform = studioAnimIdx % 2 === 0 ? 'scale(1)' : 'scale(1.03)';
            }
            if (animBadge) {
                animBadge.textContent = `▶ ANIMASI • TAKE ${studioAnimIdx + 1}/${currentUrls.length}`;
            }
            studioAnimIdx = (studioAnimIdx + 1) % currentUrls.length;
        };

        paint();
        studioAnimTimer = setInterval(paint, 200);
    }

    async function downloadStudioAnimation() {
        const urls = getStudioCapturedPhotoUrls();
        if (!urls.length) {
            alert('Belum ada foto hasil jepretan kamera untuk diunduh sebagai animasi.');
            return;
        }

        const btn = document.getElementById('btn-studio-anim-download');
        const txt = document.getElementById('studio-anim-dl-text');
        if (btn) btn.disabled = true;
        if (txt) txt.textContent = 'Merender 0%';

        try {
            await window.SeframeAnimator.exportVideo(urls, {
                filename: `SEFRAME-simulasi-animasi-${Date.now()}`,
                holdMs: 200,
                fadeMs: 45,
                cycles: 4,
                boomerang: true,
                maxDim: 720,
                onProgress: (pct) => {
                    if (txt) txt.textContent = `Merender ${pct}%`;
                }
            });
        } catch (err) {
            alert(err?.message || 'Gagal membuat animasi video.');
        } finally {
            if (btn) btn.disabled = false;
            if (txt) txt.textContent = 'Unduh Animasi';
        }
    }

    function handleBackdropClick(e) {
        if (e.target.id === 'photo-studio-modal') {
            closeStudioModal();
        }
    }

    document.addEventListener('keydown', function(e) {
        if (e.key === 'Escape') {
            closePreStudioModal();
            closeStudioModal();
        }
    });

    // Switch Frame
    function switchStudioFrame(frameKey) {
        studioState.activeFrame = frameKey;
        
        // Update tab styling
        const tabs = ['classic', 'polaroid', 'film', 'arch', 'duo', 'pastel'];
        tabs.forEach(t => {
            const btn = document.getElementById(`tab-${t}`);
            if (btn) {
                if (t === frameKey) {
                    btn.classList.add('bg-black', 'text-white');
                    btn.classList.remove('bg-white', 'text-black');
                } else {
                    btn.classList.remove('bg-black', 'text-white');
                    btn.classList.add('bg-white', 'text-black');
                }
            }
        });

        // Update Strip Title & Layout
        const stripTitle = document.getElementById('rendered-strip-title');
        const stripEl = document.getElementById('studio-rendered-strip');
        const captionEl = document.getElementById('rendered-strip-caption');

        if (!stripEl) return;

        // Reset custom borders
        stripEl.style.borderRadius = '0px';

        if (frameKey === 'classic') {
            stripTitle.innerHTML = 'SEFRAME &bull; CLASSIC STRIP';
            captionEl.innerText = 'Malang × Bandung • 03 Okt 2026';
        } else if (frameKey === 'polaroid') {
            stripTitle.innerHTML = 'SEFRAME &bull; POLAROID MEMORY';
            captionEl.innerText = 'Always close in our hearts';
        } else if (frameKey === 'film') {
            stripTitle.innerHTML = '&bull; KODAK 400 SAFETY FILM &bull; #24A';
            captionEl.innerText = 'MALANG & BANDUNG / 35MM REEL';
        } else if (frameKey === 'arch') {
            stripTitle.innerHTML = 'SEFRAME &bull; ARCH EDITION';
            captionEl.innerText = 'Together in One Frame';
            stripEl.style.borderRadius = '48px 48px 0 0';
        } else if (frameKey === 'duo') {
            stripTitle.innerHTML = 'SEFRAME &bull; DUO SPLIT (LDR)';
            captionEl.innerText = 'Dua Kota, Satu Cerita • 2026';
        } else if (frameKey === 'pastel') {
            stripTitle.innerHTML = 'SEFRAME &bull; PASTEL PLAYFUL';
            captionEl.innerText = 'Best Moments Together';
        }

        renderAllTakes();
    }

    // Set Paper Color
    function setStudioPaperColor(colorHex) {
        studioState.paperColor = colorHex;
        const stripEl = document.getElementById('studio-rendered-strip');
        const titleEl = document.getElementById('rendered-strip-title');
        const captionEl = document.getElementById('rendered-strip-caption');

        if (stripEl) {
            stripEl.style.backgroundColor = colorHex;
            const isDark = (colorHex === '#1a1a1a');
            stripEl.style.color = isDark ? '#ffffff' : '#000000';
            if (titleEl) titleEl.style.color = isDark ? '#ffffff' : '#000000';
            if (captionEl) captionEl.style.color = isDark ? '#ffffff' : '#000000';
        }
    }

    // Poses
    function setUserPose(pose) {
        studioState.userPose = pose;
        const mouth = document.getElementById('mouth-user');
        if (!mouth) return;
        if (pose === 'smile') mouth.setAttribute('d', 'M11 9.5c.6.4 1.4.4 2 0');
        if (pose === 'peace') mouth.setAttribute('d', 'M10.5 10c1 .8 2 .8 3 0');
        if (pose === 'love') mouth.setAttribute('d', 'M11 9.2a1 1 0 0 1 2 0c0 .8-1 1.3-1 1.3s-1-.5-1-1.3z');
    }

    function setPartnerPose(pose) {
        studioState.partnerPose = pose;
        const mouth = document.getElementById('mouth-partner');
        if (!mouth) return;
        if (pose === 'smile') mouth.setAttribute('d', 'M10.5 9.5c.8.6 2.2.6 3 0');
        if (pose === 'wink') mouth.setAttribute('d', 'M11 10.2c.8.4 1.8.4 2.5 0');
        if (pose === 'love') mouth.setAttribute('d', 'M11 9.2a1 1 0 0 1 2 0c0 .8-1 1.3-1 1.3s-1-.5-1-1.3z');
    }

    // Web Audio Synthesizer Beep (Zero external asset dependency)
    function playBeep(freq = 600, duration = 0.1) {
        try {
            const ctx = new (window.AudioContext || window.webkitAudioContext)();
            const osc = ctx.createOscillator();
            const gain = ctx.createGain();
            osc.type = 'sine';
            osc.frequency.setValueAtTime(freq, ctx.currentTime);
            gain.gain.setValueAtTime(0.12, ctx.currentTime);
            gain.gain.exponentialRampToValueAtTime(0.001, ctx.currentTime + duration);
            osc.connect(gain);
            gain.connect(ctx.destination);
            osc.start();
            osc.stop(ctx.currentTime + duration);
        } catch (e) {}
    }

    function updateStudioShutterButtonUI() {
        const shutterBtn = document.getElementById('btn-studio-shutter');
        const labelEl = document.getElementById('btn-studio-shutter-label');
        if (labelEl) {
            if (studioState.autoSequenceActive) {
                labelEl.innerHTML = `Hentikan Jepretan (Kotak <span id="btn-take-num">${studioState.currentTake}</span>/<span id="btn-take-max">${studioState.maxTakes}</span>)`;
            } else {
                labelEl.innerHTML = `Jepret Otomatis (Kotak <span id="btn-take-num">${studioState.currentTake}</span>/<span id="btn-take-max">${studioState.maxTakes}</span>)`;
            }
        }
        if (shutterBtn) {
            shutterBtn.classList.toggle('bg-rose-600', studioState.autoSequenceActive);
            shutterBtn.classList.toggle('hover:bg-rose-700', studioState.autoSequenceActive);
        }
    }

    function stopStudioShutterSequence() {
        if (studioState.countdownTimer) {
            clearInterval(studioState.countdownTimer);
            studioState.countdownTimer = null;
        }
        if (studioState.nextTakeTimer) {
            clearTimeout(studioState.nextTakeTimer);
            studioState.nextTakeTimer = null;
        }
        studioState.autoSequenceActive = false;
        studioState.isShutterActive = false;
        const countdownEl = document.getElementById('studio-countdown');
        if (countdownEl) {
            countdownEl.classList.add('hidden');
            countdownEl.classList.remove('flex');
        }
        updateStudioShutterButtonUI();
    }

    function runStudioSingleTakeCountdown() {
        if (!studioState.autoSequenceActive || studioState.isShutterActive) return;
        studioState.isShutterActive = true;

        const countdownEl = document.getElementById('studio-countdown');
        const flashEl = document.getElementById('studio-flash');
        updateStudioShutterButtonUI();

        let count = 3;
        if (countdownEl) {
            countdownEl.classList.remove('hidden');
            countdownEl.classList.add('flex');
            countdownEl.innerText = count;
        }
        playBeep(520, 0.15);

        studioState.countdownTimer = setInterval(() => {
            if (!studioState.autoSequenceActive) {
                clearInterval(studioState.countdownTimer);
                studioState.countdownTimer = null;
                studioState.isShutterActive = false;
                return;
            }

            count--;
            if (count > 0) {
                if (countdownEl) countdownEl.innerText = count;
                playBeep(520, 0.15);
            } else {
                clearInterval(studioState.countdownTimer);
                studioState.countdownTimer = null;
                if (countdownEl) {
                    countdownEl.classList.add('hidden');
                    countdownEl.classList.remove('flex');
                }

                // Shutter sound
                playBeep(980, 0.25);

                // Flash Animation
                if (flashEl) {
                    flashEl.classList.remove('opacity-0');
                    flashEl.classList.add('opacity-95');
                    setTimeout(() => {
                        flashEl.classList.remove('opacity-95');
                        flashEl.classList.add('opacity-0');
                    }, 120);
                }

                // Record Take (tangkap gambar kamera asli; fallback ke pose jika kamera mati)
                const takeIdx = studioState.currentTake - 1;
                const snapshotUrl = captureStudioCameraSnapshot();
                studioState.takes[takeIdx] = {
                    photoUrl: snapshotUrl,
                    userPose: studioState.userPose,
                    partnerPose: studioState.partnerPose,
                    timestamp: new Date().toLocaleTimeString('id-ID', { hour: '2-digit', minute: '2-digit' })
                };

                renderAllTakes();
                studioState.isShutterActive = false;

                // Langsung lanjut ke kotak berikutnya hingga seluruh kotak terisi
                if (studioState.autoSequenceActive && studioState.currentTake < studioState.maxTakes) {
                    studioState.currentTake++;
                    updateStudioShutterButtonUI();
                    studioState.nextTakeTimer = setTimeout(() => {
                        if (studioState.autoSequenceActive) {
                            runStudioSingleTakeCountdown();
                        }
                    }, 650);
                } else {
                    studioState.currentTake = 1;
                    stopStudioShutterSequence();
                }
            }
        }, 750);
    }

    // Shutter Trigger: langsung lanjut jepret dari kotak saat ini hingga habis jumlah kotak (klik ulang untuk hentikan)
    function triggerStudioShutter() {
        if (studioState.autoSequenceActive || studioState.isShutterActive) {
            stopStudioShutterSequence();
            return;
        }
        stopStudioAnimation();
        if (studioState.currentTake > studioState.maxTakes || studioState.currentTake < 1) {
            studioState.currentTake = 1;
        }
        studioState.autoSequenceActive = true;
        runStudioSingleTakeCountdown();
    }

    // Render Takes into Slots (Frame Database Terpilih atau Fallback 1-8 Kotak)
    function renderAllTakes() {
        const container = document.getElementById('rendered-slots-container');
        const dbStage = document.getElementById('studio-db-frame-stage');
        const dbSlotsEl = document.getElementById('studio-db-frame-slots');
        const dbOverlayEl = document.getElementById('studio-db-frame-overlay');
        const classicBody = document.getElementById('studio-classic-strip-body');
        const dbBadge = document.getElementById('studio-active-db-frame-badge');
        const dbBadgeName = document.getElementById('studio-active-db-frame-name');
        const footerEl = document.getElementById('rendered-strip-footer');

        const dbFrame = studioState.selectedDbFrame;
        if (dbFrame && dbStage && dbSlotsEl && dbOverlayEl) {
            if (classicBody) classicBody.classList.add('hidden');
            if (footerEl) footerEl.classList.add('hidden');
            dbStage.classList.remove('hidden');
            if (dbBadge && dbBadgeName) {
                dbBadge.classList.remove('hidden');
                dbBadgeName.textContent = `${dbFrame.title} (${dbFrame.slot_count} Kotak)`;
            }

            const cw = Math.max(100, Number(dbFrame.canvas?.width || 800));
            const ch = Math.max(100, Number(dbFrame.canvas?.height || 1200));
            dbStage.style.aspectRatio = `${cw} / ${ch}`;
            dbOverlayEl.src = dbFrame.overlay_url;

            dbSlotsEl.innerHTML = '';
            const slots = Array.isArray(dbFrame.slots) ? dbFrame.slots : [];
            slots.forEach((slot, idx) => {
                const takeData = studioState.takes[idx];
                const slotDiv = document.createElement('div');
                slotDiv.className = 'absolute overflow-hidden flex items-center justify-center bg-neutral-100';
                slotDiv.style.left = `${(slot.x / cw) * 100}%`;
                slotDiv.style.top = `${(slot.y / ch) * 100}%`;
                slotDiv.style.width = `${(slot.width / cw) * 100}%`;
                slotDiv.style.height = `${(slot.height / ch) * 100}%`;
                if (slot.rotation) {
                    slotDiv.style.transform = `rotate(${slot.rotation}deg)`;
                    slotDiv.style.transformOrigin = 'center center';
                }

                if (takeData && takeData.photoUrl) {
                    slotDiv.innerHTML = `<img src="${takeData.photoUrl}" alt="Kotak #${idx + 1}" class="w-full h-full object-cover block" />`;
                } else if (takeData) {
                    slotDiv.innerHTML = `<span class="font-mono text-[10px] font-bold text-neutral-700 bg-white/80 px-1.5 py-0.5 border border-black/30">#${idx + 1} ${takeData.userPose.toUpperCase()}</span>`;
                } else {
                    slotDiv.innerHTML = `<span class="font-mono text-[10px] text-neutral-400">Kotak #${idx + 1}</span>`;
                }
                dbSlotsEl.appendChild(slotDiv);
            });
            return;
        }

        if (dbStage) dbStage.classList.add('hidden');
        if (dbBadge) dbBadge.classList.add('hidden');
        if (classicBody) classicBody.classList.remove('hidden');
        if (footerEl) footerEl.classList.remove('hidden');

        if (!container) return;

        const count = studioState.maxTakes;
        container.className = count > 4 ? 'grid grid-cols-2 gap-2' : 'flex flex-col gap-2';
        container.innerHTML = '';

        for (let i = 1; i <= count; i++) {
            const slotEl = document.createElement('div');
            slotEl.id = `slot-${i}`;
            slotEl.className = `rendered-photo-slot bg-neutral-100 border border-neutral-300 ${count > 4 ? 'h-20' : (count <= 2 ? 'h-32' : 'h-24')} flex items-center justify-center relative overflow-hidden`;

            const takeData = studioState.takes[i - 1];
            if (!takeData) {
                slotEl.innerHTML = `<span class="text-neutral-400 text-xs font-light">Take ${i} Kosong</span>`;
                container.appendChild(slotEl);
                continue;
            }

            if (takeData.photoUrl) {
                slotEl.innerHTML = `
                    <div class="w-full h-full grid grid-cols-2 gap-1 p-1 bg-black/90">
                        <img src="${takeData.photoUrl}" alt="Take ${i} Kotak 1" class="w-full h-full object-cover" />
                        <img src="${takeData.photoUrl}" alt="Take ${i} Kotak 2" class="w-full h-full object-cover" />
                    </div>
                `;
                container.appendChild(slotEl);
                continue;
            }

            // Fallback bila kamera tidak diaktifkan
            let slotContent = '';
            if (studioState.activeFrame === 'film') {
                slotContent = `
                    <div class="w-full h-full bg-neutral-900 text-white flex items-center justify-between px-2 text-[10px]">
                        <span class="font-mono text-mint-teal">K1 [${takeData.userPose}]</span>
                        <span class="font-serif italic text-neutral-300">#${i}</span>
                        <span class="font-mono text-mint-teal">K2 [${takeData.partnerPose}]</span>
                    </div>
                `;
            } else if (studioState.activeFrame === 'duo') {
                slotContent = `
                    <div class="w-full h-full grid grid-cols-2 gap-1 p-1 bg-neutral-100">
                        <div class="bg-white border border-neutral-300 flex items-center justify-center font-mono text-[9px] text-neutral-800">
                            K1: ${takeData.userPose}
                        </div>
                        <div class="bg-white border border-neutral-300 flex items-center justify-center font-mono text-[9px] text-neutral-800">
                            K2: ${takeData.partnerPose}
                        </div>
                    </div>
                `;
            } else {
                slotContent = `
                    <div class="w-full h-full flex items-center justify-around px-2 bg-white border border-neutral-200">
                        <div class="flex flex-col items-center">
                            <span class="text-[8px] font-mono font-bold text-neutral-600 mb-0.5">KOTAK #1</span>
                            <span class="text-[10px] font-mono font-medium text-neutral-800 bg-neutral-100 px-1.5 py-0.5 border border-neutral-300 rounded uppercase">${takeData.userPose}</span>
                        </div>
                        <div class="h-6 w-px bg-neutral-300"></div>
                        <div class="flex flex-col items-center">
                            <span class="text-[8px] font-mono font-bold text-neutral-600 mb-0.5">KOTAK #2</span>
                            <span class="text-[10px] font-mono font-medium text-neutral-800 bg-neutral-100 px-1.5 py-0.5 border border-neutral-300 rounded uppercase">${takeData.partnerPose}</span>
                        </div>
                    </div>
                `;
            }

            slotEl.innerHTML = slotContent;
            container.appendChild(slotEl);
        }
    }

    // Auto Fill N Takes (mengambil foto kamera saat ini ke seluruh kotak 1-8)
    function fillAllRandomTakes() {
        const posesUser = ['smile', 'peace', 'love', 'smile', 'peace', 'love', 'smile', 'peace'];
        const posesPartner = ['smile', 'wink', 'love', 'smile', 'wink', 'love', 'smile', 'wink'];
        const liveSnap = captureStudioCameraSnapshot();

        studioState.takes = [];
        for (let i = 0; i < studioState.maxTakes; i++) {
            studioState.takes.push({
                photoUrl: liveSnap,
                userPose: posesUser[i % posesUser.length],
                partnerPose: posesPartner[i % posesPartner.length],
                timestamp: new Date().toLocaleTimeString('id-ID', { hour: '2-digit', minute: '2-digit' })
            });
        }
        studioState.currentTake = 1;
        const takeNumEl = document.getElementById('btn-take-num');
        if (takeNumEl) takeNumEl.innerText = '1';
        renderAllTakes();
    }

    // Reset Takes
    function resetStudioTakes() {
        stopStudioShutterSequence();
        stopStudioAnimation();
        studioState.takes = Array.from({ length: studioState.maxTakes }, () => null);
        studioState.currentTake = 1;
        updateStudioShutterButtonUI();
        renderAllTakes();
    }

    function drawStudioImageCover(ctx, img, x, y, w, h) {
        const imgRatio = img.naturalWidth / img.naturalHeight;
        const boxRatio = w / h;
        let sx = 0, sy = 0, sw = img.naturalWidth, sh = img.naturalHeight;
        if (imgRatio > boxRatio) {
            sw = img.naturalHeight * boxRatio;
            sx = (img.naturalWidth - sw) / 2;
        } else {
            sh = img.naturalWidth / boxRatio;
            sy = (img.naturalHeight - sh) / 2;
        }
        ctx.drawImage(img, sx, sy, sw, sh, x, y, w, h);
    }

    async function downloadStudioStrip() {
        const canvas = document.getElementById('studio-export-canvas');
        if (!canvas) return;

        const dbFrame = studioState.selectedDbFrame;
        if (dbFrame) {
            const cw = Math.max(100, Number(dbFrame.canvas?.width || 800));
            const ch = Math.max(100, Number(dbFrame.canvas?.height || 1200));
            canvas.width = cw;
            canvas.height = ch;
            const ctx = canvas.getContext('2d');

            ctx.fillStyle = studioState.paperColor || '#ffffff';
            ctx.fillRect(0, 0, cw, ch);

            const slots = Array.isArray(dbFrame.slots) ? dbFrame.slots : [];
            const loadedImages = await Promise.all(slots.map((_, idx) => {
                const take = studioState.takes[idx];
                if (!take || !take.photoUrl) return Promise.resolve(null);
                return new Promise((resolve) => {
                    const img = new Image();
                    img.onload = () => resolve(img);
                    img.onerror = () => resolve(null);
                    img.src = take.photoUrl;
                });
            }));

            slots.forEach((slot, idx) => {
                const img = loadedImages[idx];
                const sx = Number(slot.x || 0);
                const sy = Number(slot.y || 0);
                const sw = Number(slot.width || 200);
                const sh = Number(slot.height || 200);
                ctx.save();
                if (slot.rotation) {
                    ctx.translate(sx + sw / 2, sy + sh / 2);
                    ctx.rotate((Number(slot.rotation) * Math.PI) / 180);
                    ctx.translate(-(sx + sw / 2), -(sy + sh / 2));
                }
                if (img) {
                    drawStudioImageCover(ctx, img, sx, sy, sw, sh);
                } else {
                    ctx.fillStyle = '#f5f5f5';
                    ctx.fillRect(sx, sy, sw, sh);
                }
                ctx.restore();
            });

            const overlayImg = await new Promise((resolve) => {
                const img = new Image();
                img.crossOrigin = 'anonymous';
                img.onload = () => resolve(img);
                img.onerror = () => resolve(null);
                img.src = dbFrame.overlay_url;
            });
            if (overlayImg) {
                ctx.drawImage(overlayImg, 0, 0, cw, ch);
            }

            try {
                const link = document.createElement('a');
                link.download = `SEFRAME-${dbFrame.slot_count}-KOTAK-${Date.now()}.png`;
                link.href = canvas.toDataURL('image/png');
                link.click();
            } catch (err) {
                alert('Gagal mengunduh PNG frame.');
            }
            return;
        }

        const count = studioState.maxTakes;
        const cols = count > 4 ? 2 : 1;
        const rows = Math.ceil(count / cols);
        const slotYStart = 80;
        const slotHeight = count <= 2 ? 260 : (count > 4 ? 175 : 175);
        const slotGap = 18;
        const w = cols === 2 ? 960 : 600;
        const h = slotYStart + rows * (slotHeight + slotGap) + 85;
        canvas.width = w;
        canvas.height = h;

        const ctx = canvas.getContext('2d');

        // Preload semua gambar kamera yang sudah dijepret
        const loadedImages = await Promise.all(studioState.takes.slice(0, count).map((take) => {
            if (!take || !take.photoUrl) return Promise.resolve(null);
            return new Promise((resolve) => {
                const img = new Image();
                img.onload = () => resolve(img);
                img.onerror = () => resolve(null);
                img.src = take.photoUrl;
            });
        }));

        // Background
        ctx.fillStyle = studioState.paperColor;
        ctx.fillRect(0, 0, w, h);

        // Border
        ctx.strokeStyle = '#000000';
        ctx.lineWidth = 4;
        ctx.strokeRect(2, 2, w - 4, h - 4);

        // Header Title
        ctx.fillStyle = (studioState.paperColor === '#1a1a1a') ? '#ffffff' : '#000000';
        ctx.font = 'bold 16px monospace';
        ctx.textAlign = 'center';
        ctx.fillText(`SEFRAME PHOTOBOOTH • ${studioState.activeFrame.toUpperCase()} (${count} KOTAK)`, w / 2, 45);

        // Header divider
        ctx.beginPath();
        ctx.moveTo(30, 60);
        ctx.lineTo(w - 30, 60);
        ctx.strokeStyle = '#cccccc';
        ctx.lineWidth = 1;
        ctx.stroke();

        const marginX = 40;
        const colGap = 18;
        const cellW = cols === 2 ? (w - marginX * 2 - colGap) / 2 : (w - marginX * 2);
        const halfGap = 6;

        for (let i = 0; i < count; i++) {
            const colIdx = i % cols;
            const rowIdx = Math.floor(i / cols);
            const cellX = marginX + colIdx * (cellW + colGap);
            const y = slotYStart + rowIdx * (slotHeight + slotGap);
            const take = studioState.takes[i];
            const img = loadedImages[i];
            const halfW = (cellW - halfGap) / 2;

            // Slot Background
            ctx.fillStyle = (studioState.paperColor === '#1a1a1a') ? '#2a2a2a' : '#f5f5f5';
            ctx.fillRect(cellX, y, cellW, slotHeight);

            if (img) {
                drawStudioImageCover(ctx, img, cellX, y, halfW, slotHeight);
                drawStudioImageCover(ctx, img, cellX + halfW + halfGap, y, halfW, slotHeight);
            } else if (take) {
                ctx.beginPath();
                ctx.moveTo(cellX + cellW / 2, y);
                ctx.lineTo(cellX + cellW / 2, y + slotHeight);
                ctx.strokeStyle = '#dddddd';
                ctx.stroke();

                ctx.fillStyle = (studioState.paperColor === '#1a1a1a') ? '#ffffff' : '#000000';
                ctx.font = 'bold 12px monospace';
                ctx.textAlign = 'center';
                ctx.fillText('KOTAK #1', cellX + cellW * 0.25, y + 34);
                ctx.fillText('KOTAK #2', cellX + cellW * 0.75, y + 34);

                ctx.font = 'bold 13px monospace';
                ctx.fillText(`[${take.userPose.toUpperCase()}]`, cellX + cellW * 0.25, y + slotHeight * 0.6);
                ctx.fillText(`[${take.partnerPose.toUpperCase()}]`, cellX + cellW * 0.75, y + slotHeight * 0.6);
            } else {
                ctx.fillStyle = '#999999';
                ctx.font = 'italic 14px sans-serif';
                ctx.textAlign = 'center';
                ctx.fillText(`Take ${i + 1} Kosong`, cellX + cellW / 2, y + slotHeight / 2);
            }

            ctx.strokeStyle = '#999999';
            ctx.lineWidth = 1.5;
            ctx.strokeRect(cellX, y, cellW, slotHeight);
        }

        // Footer Caption
        const footerY = slotYStart + rows * (slotHeight + slotGap) + 12;
        ctx.beginPath();
        ctx.moveTo(30, footerY);
        ctx.lineTo(w - 30, footerY);
        ctx.strokeStyle = '#cccccc';
        ctx.lineWidth = 1;
        ctx.stroke();

        ctx.fillStyle = (studioState.paperColor === '#1a1a1a') ? '#ffffff' : '#000000';
        ctx.font = 'italic 20px Georgia, serif';
        ctx.textAlign = 'center';
        ctx.fillText('SEFRAME Live Simulation • Kamera Sendiri', w / 2, footerY + 32);

        ctx.font = 'bold 11px monospace';
        ctx.fillStyle = (studioState.paperColor === '#1a1a1a') ? '#aaaaaa' : '#666666';
        ctx.fillText('DEKAT ITU SOAL RASA, BUKAN JARAK', w / 2, footerY + 52);

        // Download trigger
        const link = document.createElement('a');
        link.download = `SEFRAME-simulation-${Date.now()}.png`;
        link.href = canvas.toDataURL('image/png');
        link.click();
    }

    // Infinite Scroll Pagination pada Home Frame Grid
    let isHomeLoadingMore = false;
    const homeSentinel = document.getElementById('homeScrollSentinel');
    const homeGrid = document.getElementById('homeFramesGrid');
    const homeLoader = document.getElementById('homeScrollLoader');
    const homeShowMoreBtn = document.getElementById('homeShowMoreBtn');
    const homeEnd = document.getElementById('homeScrollEnd');

    async function loadMoreHomeFrames() {
        if (!homeSentinel || !homeGrid || isHomeLoadingMore) return;
        const hasMore = homeSentinel.getAttribute('data-has-more') === '1';
        const nextUrl = homeSentinel.getAttribute('data-next-url');
        if (!hasMore || !nextUrl) return;

        isHomeLoadingMore = true;
        if (homeShowMoreBtn) homeShowMoreBtn.classList.add('hidden');
        if (homeLoader) homeLoader.classList.remove('hidden');

        try {
            const url = new URL(nextUrl, window.location.origin);
            url.searchParams.set('scroll', '1');
            const res = await fetch(url.toString(), {
                headers: { 'X-Requested-With': 'XMLHttpRequest', 'Accept': 'application/json' }
            });
            if (!res.ok) throw new Error('HTTP ' + res.status);

            const data = await res.json();
            if (data.html) homeGrid.insertAdjacentHTML('beforeend', data.html);

            homeSentinel.setAttribute('data-has-more', data.has_more ? '1' : '0');
            homeSentinel.setAttribute('data-next-url', data.next_page_url || '');

            if (data.has_more) {
                if (homeShowMoreBtn) homeShowMoreBtn.classList.remove('hidden');
            } else {
                if (homeShowMoreBtn) homeShowMoreBtn.classList.add('hidden');
                if (homeEnd) homeEnd.classList.remove('hidden');
            }
        } catch (e) {
            if (homeShowMoreBtn) homeShowMoreBtn.classList.remove('hidden');
        } finally {
            if (homeLoader) homeLoader.classList.add('hidden');
            isHomeLoadingMore = false;
            requestAnimationFrame(checkHomeScrollNearSentinel);
        }
    }

    function checkHomeScrollNearSentinel() {
        if (!homeSentinel || isHomeLoadingMore) return;
        if (homeSentinel.getAttribute('data-has-more') !== '1') return;
        const rect = homeSentinel.getBoundingClientRect();
        if (rect.top <= window.innerHeight + 360) {
            loadMoreHomeFrames();
        }
    }

    if (homeSentinel) {
        if ('IntersectionObserver' in window) {
            new IntersectionObserver((entries) => {
                entries.forEach((entry) => {
                    if (entry.isIntersecting) {
                        loadMoreHomeFrames();
                    }
                });
            }, { rootMargin: '360px 0px' }).observe(homeSentinel);
        }

        let homeScrollTicking = false;
        window.addEventListener('scroll', () => {
            if (!homeScrollTicking) {
                homeScrollTicking = true;
                requestAnimationFrame(() => {
                    homeScrollTicking = false;
                    checkHomeScrollNearSentinel();
                });
            }
        }, { passive: true });
    }
</script>
@endsection
