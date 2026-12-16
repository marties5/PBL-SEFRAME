@extends('layouts.guest')

@section('title', 'SEFRAME - Photobooth Online Bareng, Beda Kota Tetap Satu Frame')
@section('meta_description', 'Foto bareng pasangan, keluarga, dan sahabat secara real-time walau beda lokasi. Pilih frame, jepret serentak, unduh hasilnya. Gratis dicoba.')

@section('content')

<section class="relative min-h-[calc(100vh-3rem)] flex flex-col justify-center bg-white overflow-hidden border-b border-black">
    <div class="absolute right-0 bottom-0 left-0 h-[52%] pointer-events-none z-0 opacity-80 blur-3xl bg-[radial-gradient(circle_at_75%_90%,#e7d4ff_0%,#b9eeff_20%,#cdffea_40%,#ffedbe_65%,rgba(255,255,255,0)_95%)]"></div>

    <div class="relative z-10 max-w-7xl mx-auto w-full px-6 py-8 sm:py-10 lg:py-12 grid grid-cols-1 lg:grid-cols-12 gap-10 lg:gap-14 items-center">
        <div class="lg:col-span-7 flex flex-col">
            <h1 class="mb-5 leading-[0.96] tracking-tight">
                <span class="block font-serif italic font-light text-black text-4xl sm:text-6xl lg:text-[76px] tracking-[-0.04em]">Jauh di peta,</span>
                <span class="block font-serif italic font-normal text-black text-4xl sm:text-6xl lg:text-[80px] tracking-[-0.03em] mt-1">tetap satu frame.</span>
            </h1>

            <p class="font-sans font-light text-neutral-600 text-base sm:text-lg leading-relaxed max-w-xl mb-7">
                Masuk ke satu sesi, jepret serentak dari kamera masing-masing, lalu pilih frame favorit kalian. Hasilnya rapi, kualitasnya jernih, dan rasanya seperti benar-benar masuk photobooth bersama.
            </p>

            <div class="flex flex-col gap-3 mb-8">
                <div class="flex flex-wrap items-center gap-3">
                    @auth
                        <x-button variant="secondary" href="{{ route('dashboard') }}">
                            Buka Sesi Saya
                        </x-button>
                    @else
                        <x-button variant="secondary" href="{{ route('register') }}">
                            Buat Sesi Pertamamu
                        </x-button>
                        <x-button variant="secondary" href="{{ route('creator.register') }}" class="gap-2 border-black hover:bg-neutral-100">
                            <svg class="w-4 h-4 text-teal-700" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                                <path d="M12 19l7-7 3 3-7 7-3-3z"></path>
                                <path d="M18 13l-1.5-7.5L2 2l3.5 14.5L13 18l5-5z"></path>
                                <path d="M2 2l7.586 7.586"></path>
                            </svg>
                            <span>Gabung Creator</span>
                        </x-button>
                    @endauth
                </div>
               
            </div>

            <div class="grid grid-cols-1 sm:grid-cols-3 gap-3 pt-6 border-t border-black/20">
                <div class="flex items-center gap-2.5 text-xs text-neutral-700 font-medium">
                    <span class="w-7 h-7 rounded-full border border-black flex items-center justify-center flex-shrink-0 bg-white">
                        <svg class="w-3.5 h-3.5 text-black" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                            <path d="M17 21v-2a4 4 0 0 0-4-4H5a4 4 0 0 0-4 4v2"></path>
                            <circle cx="9" cy="7" r="4"></circle>
                            <path d="M23 21v-2a4 4 0 0 0-3-3.87"></path>
                            <path d="M16 3.13a4 4 0 0 1 0 7.75"></path>
                        </svg>
                    </span>
                    <span>2+ orang dalam satu sesi</span>
                </div>

                <div class="flex items-center gap-2.5 text-xs text-neutral-700 font-medium">
                    <span class="w-7 h-7 rounded-full border border-black flex items-center justify-center flex-shrink-0 bg-white">
                        <svg class="w-3.5 h-3.5 text-black" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                            <rect x="2" y="2" width="20" height="20" rx="2"></rect>
                            <line x1="7" y1="2" x2="7" y2="22"></line>
                            <line x1="17" y1="2" x2="17" y2="22"></line>
                            <line x1="2" y1="12" x2="22" y2="12"></line>
                        </svg>
                    </span>
                    <span>Maks. 10 kali jepret</span>
                </div>
            </div>
        </div>
        <div class="lg:col-span-5 flex justify-center">
            <div class="w-full max-w-[380px] bg-white border border-black p-4 cursor-pointer hover:bg-neutral-50/50 transition duration-150" onclick="openStudioModal('duo')" title="Klik untuk membuka demo studio foto">
                <div class="flex items-center justify-between border-b border-black pb-2.5 mb-3.5">
                    <div class="flex items-center gap-2">
                        <span class="w-2.5 h-2.5 bg-black inline-block"></span>
                        <span class="font-mono text-[11px] font-semibold tracking-wider text-black">KLIK UNTUK COBA </span>
                    </div>
                    <div class="flex items-center gap-1.5">
                        <span class="w-4 h-4 rounded-full bg-mint-teal inline-block animate-pulse"></span>
                    </div>
                </div>

                <div class="flex flex-col gap-2.5">
                    <div class="grid grid-cols-2 gap-2 bg-neutral-100 p-2 border border-neutral-300">
                        <div class="bg-white border border-neutral-300 h-28 flex flex-col items-center justify-center relative overflow-hidden">
                            <span class="absolute top-1 left-1.5 bg-black text-mint-teal text-[9px] font-mono px-1 py-0.5 font-bold">MALANG</span>
                            <svg class="w-10 h-10 text-neutral-800" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.5" stroke-linecap="round" stroke-linejoin="round">
                                <circle cx="12" cy="7" r="4"/>
                                <path d="M5.5 21a6.5 6.5 0 0 1 13 0"/>
                                <path d="M10 7h.01M14 7h.01"/>
                                <path d="M11 9.5c.6.4 1.4.4 2 0"/>
                            </svg>
                        </div>
                        <div class="bg-white border border-neutral-300 h-28 flex flex-col items-center justify-center relative overflow-hidden">
                            <span class="absolute top-1 left-1.5 bg-black text-mint-teal text-[9px] font-mono px-1 py-0.5 font-bold">BANDUNG</span>
                            <svg class="w-10 h-10 text-neutral-800" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.5" stroke-linecap="round" stroke-linejoin="round">
                                <circle cx="12" cy="7" r="4"/>
                                <path d="M5.5 21a6.5 6.5 0 0 1 13 0"/>
                                <path d="M10 7h.01M14 7h.01"/>
                                <path d="M10.5 9.5c.8.6 2.2.6 3 0"/>
                            </svg>
                        </div>
                    </div>

                    <div class="grid grid-cols-2 gap-2 bg-neutral-100 p-2 border border-neutral-300">
                        <div class="bg-white border border-neutral-300 h-28 flex flex-col items-center justify-center relative overflow-hidden">
                            <span class="absolute top-1 left-1.5 bg-black text-mint-teal text-[9px] font-mono px-1 py-0.5 font-bold">MALANG</span>
                            <span class="text-[9px] font-mono text-neutral-400 absolute top-1 right-1.5 uppercase">Peace</span>
                            <svg class="w-10 h-10 text-neutral-800" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.5" stroke-linecap="round" stroke-linejoin="round">
                                <circle cx="12" cy="7" r="4"/>
                                <path d="M5.5 21a6.5 6.5 0 0 1 13 0"/>
                                <path d="M9 13l2 2 4-4"/>
                            </svg>
                        </div>
                        <div class="bg-white border border-neutral-300 h-28 flex flex-col items-center justify-center relative overflow-hidden">
                            <span class="absolute top-1 left-1.5 bg-black text-mint-teal text-[9px] font-mono px-1 py-0.5 font-bold">BANDUNG</span>
                            <span class="text-[9px] font-mono text-neutral-400 absolute top-1 right-1.5 uppercase">Peace</span>
                            <svg class="w-10 h-10 text-neutral-800" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.5" stroke-linecap="round" stroke-linejoin="round">
                                <circle cx="12" cy="7" r="4"/>
                                <path d="M5.5 21a6.5 6.5 0 0 1 13 0"/>
                                <path d="M9 13l2 2 4-4"/>
                            </svg>
                        </div>
                    </div>

                    <div class="pt-2 text-center border-t border-neutral-200">
                        <div class="font-serif italic text-sm text-black">Malang &times; Bandung &bull; 03 Okt 2026</div>
                        <div class="font-mono text-[9px] text-neutral-500 tracking-wider mt-0.5">SEFRAME PHOTOBOOTH ONLINE</div>
                    </div>
                </div>

                <div class="mt-3.5 bg-black text-white text-center py-2 text-xs font-medium tracking-wide flex items-center justify-center gap-1.5">
                    <svg class="w-3.5 h-3.5 text-mint-teal" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                        <polygon points="5 3 19 12 5 21 5 3"></polygon>
                    </svg>
                    <span>Coba Simulasi</span>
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
    </div>
</section>
<section id="frame" class="py-16 md:py-24 bg-neutral-50 border-b border-black">
    <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
        <div class="flex flex-wrap items-end justify-between gap-6 mb-12">
            <div class="max-w-xl">
                <span class="text-xs uppercase tracking-widest text-neutral-500 font-mono">TEMPLAT &amp; SUASANA</span>
                <h2 class="font-sans font-medium text-3xl sm:text-4xl tracking-tight text-black mt-2 mb-3">
                    Pilih bingkai yang cocok dengan cerita kalian
                </h2>
                <p class="font-sans font-light text-neutral-600 text-base sm:text-lg">
                    Dari klasik sampai estetik. Satu foto, banyak suasana. Klik kartu mana pun di bawah ini untuk mencoba simulasi langsung di browser!
                </p>
            </div>

            <x-button class="gap-2" type="button" onclick="openStudioModal('classic')">
                <svg class="w-4 h-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                    <path d="M23 19a2 2 0 0 1-2 2H3a2 2 0 0 1-2-2V8a2 2 0 0 1 2-2h4l2-3h6l2 3h4a2 2 0 0 1 2 2z"/>
                    <circle cx="12" cy="13" r="4"/>
                </svg>
                <span>Buka Simulasi Sesi Foto</span>
            </x-button>
        </div>

        <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-6">
        @if (!empty($publicFrames) && $publicFrames->isNotEmpty())
            @php
                $isGuestLimited = (bool) ($isGuestFrameLimit ?? false);
                $frameTotalCount = (int) ($totalActiveFrames ?? (method_exists($publicFrames, 'total') ? $publicFrames->total() : $publicFrames->count()));
                $hasMoreFrames = ! $isGuestLimited && method_exists($publicFrames, 'hasMorePages') && $publicFrames->hasMorePages();
                $nextFramesUrl = (! $isGuestLimited && method_exists($publicFrames, 'nextPageUrl')) ? $publicFrames->nextPageUrl() : null;
            @endphp
            <div class="mb-8 col-span-full">
                <div class="flex items-center justify-between mb-4 pb-2 border-b border-black/20">
                    <span class="font-mono text-xs text-neutral-500">
me                             Frame's Tersedia
                    </span>
                </div>
                <div id="homeFramesGrid" class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-6">
                    @include('partials.home-frame-cards', ['publicFrames' => $publicFrames])
                </div>

                @if ($isGuestLimited)
                    @if ($frameTotalCount > $publicFrames->count())
                        <div class="pt-6 flex justify-center">
                            <a
                                href="{{ route('login') }}"
                                class="inline-flex items-center gap-2 px-6 py-2.5 border border-black bg-black text-white font-mono text-xs font-bold uppercase tracking-wider shadow-[3px_3px_0px_#3cd9b3] hover:bg-neutral-800 transition"
                            >
                                Masuk untuk Lihat Semua Frame &rarr;
                            </a>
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

            <div class="bg-white border border-black p-6 flex flex-col justify-between cursor-pointer hover:bg-neutral-50/50 transition duration-150 group" onclick="openStudioModal('classic')">
                <div>
                    <div class="bg-neutral-100 border border-neutral-300 h-44 mb-5 flex items-center justify-center">
                        <div class="w-20 bg-white border border-black p-1.5 flex flex-col gap-1">
                            <div class="h-7 bg-neutral-200 border border-neutral-300 flex items-center justify-center">
                                <svg class="w-3 h-3 text-neutral-500" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.5"><circle cx="12" cy="7" r="4"/><path d="M5.5 21a6.5 6.5 0 0 1 13 0"/></svg>
                            </div>
                            <div class="h-7 bg-neutral-200 border border-neutral-300 flex items-center justify-center">
                                <svg class="w-3 h-3 text-neutral-500" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.5"><circle cx="12" cy="7" r="4"/><path d="M5.5 21a6.5 6.5 0 0 1 13 0"/></svg>
                            </div>
                            <div class="h-7 bg-neutral-200 border border-neutral-300 flex items-center justify-center">
                                <svg class="w-3 h-3 text-neutral-500" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.5"><circle cx="12" cy="7" r="4"/><path d="M5.5 21a6.5 6.5 0 0 1 13 0"/></svg>
                            </div>
                            <div class="text-[6px] font-mono text-center tracking-wider pt-0.5 text-black">SEFRAME</div>
                        </div>
                    </div>

                    <div class="flex items-center justify-between mb-2">
                        <h3 class="font-sans font-medium text-lg text-black">Classic Strip</h3>
                        <span class="text-xs px-2.5 py-0.5 rounded-full bg-neutral-100 border border-neutral-300 text-neutral-700">Dasar</span>
                    </div>
                    <p class="text-xs font-light text-neutral-600 leading-relaxed">
                        Gaya photobooth strip vertikal klasik yang selalu terasa manis dan abadi.
                    </p>
                </div>

                <div class="mt-6 pt-3 border-t border-neutral-200 flex items-center justify-between text-xs">
                    <span class="font-mono text-[10px] uppercase text-neutral-400">KLIK UNTUK COBA</span>
                    <span class="font-medium text-black group-hover:underline">Buka Studio &rarr;</span>
                </div>
            </div>

            <div class="bg-white border border-black p-6 flex flex-col justify-between cursor-pointer hover:bg-neutral-50/50 transition duration-150 group" onclick="openStudioModal('polaroid')">
                <div>
                    <div class="bg-neutral-100 border border-neutral-300 h-44 mb-5 flex items-center justify-center">
                        <div class="w-28 bg-white border border-black p-2 pb-6">
                            <div class="h-20 bg-neutral-200 border border-neutral-300 flex items-center justify-center">
                                <svg class="w-6 h-6 text-black" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.5">
                                    <circle cx="12" cy="12" r="4"/>
                                    <path d="M12 2v2M12 20v2M4.93 4.93l1.41 1.41M17.66 17.66l1.41 1.41M2 12h2M20 12h2M6.34 17.66l-1.41 1.41M19.07 4.93l-1.41 1.41"/>
                                </svg>
                            </div>
                        </div>
                    </div>

                    <div class="flex items-center justify-between mb-2">
                        <h3 class="font-sans font-medium text-lg text-black">Polaroid</h3>
                        <span class="text-xs px-2.5 py-0.5 rounded-full bg-neutral-100 border border-neutral-300 text-neutral-700">Dasar</span>
                    </div>
                    <p class="text-xs font-light text-neutral-600 leading-relaxed">
                        Hangat dan personal, seperti kenangan cetak yang dipajang di dinding kamar.
                    </p>
                </div>

                <div class="mt-6 pt-3 border-t border-neutral-200 flex items-center justify-between text-xs">
                    <span class="font-mono text-[10px] uppercase text-neutral-400">KLIK UNTUK COBA</span>
                    <span class="font-medium text-black group-hover:underline">Buka Studio &rarr;</span>
                </div>
            </div>

            <div class="bg-white border border-black p-6 flex flex-col justify-between cursor-pointer hover:bg-neutral-50/50 transition duration-150 group" onclick="openStudioModal('film')">
                <div>
                    <div class="bg-neutral-100 border border-neutral-300 h-44 mb-5 flex items-center justify-center">
                        <div class="w-36 bg-neutral-900 text-white p-2 border border-black flex flex-col gap-1">
                            <div class="flex justify-between text-[7px] font-mono text-neutral-400">
                                <span>&bull; KODAK 400 &bull;</span>
                                <span>#24A</span>
                            </div>
                            <div class="h-16 bg-neutral-800 border border-neutral-700 flex items-center justify-center">
                                <svg class="w-5 h-5 text-neutral-400" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.5">
                                    <rect x="2" y="2" width="20" height="20" rx="2"></rect>
                                    <line x1="7" y1="2" x2="7" y2="22"></line>
                                    <line x1="17" y1="2" x2="17" y2="22"></line>
                                </svg>
                            </div>
                        </div>
                    </div>

                    <div class="flex items-center justify-between mb-2">
                        <h3 class="font-sans font-medium text-lg text-black flex items-center gap-1.5">
                            <span>Film Roll</span>
                            <span class="w-2 h-2 rounded-full bg-mint-teal"></span>
                        </h3>
                        <span class="text-xs px-2.5 py-0.5 rounded-full bg-emerald-50 border border-mint-teal/50 text-teal-800 font-medium">Premium</span>
                    </div>
                    <p class="text-xs font-light text-neutral-600 leading-relaxed">
                        Nuansa sinematik berbutir lembut untuk momen yang ingin dikenang lebih lama.
                    </p>
                </div>

                <div class="mt-6 pt-3 border-t border-neutral-200 flex items-center justify-between text-xs">
                    <span class="font-mono text-[10px] uppercase text-neutral-400">KLIK UNTUK COBA</span>
                    <span class="font-medium text-black group-hover:underline">Buka Studio &rarr;</span>
                </div>
            </div>

            <div class="bg-white border border-black p-6 flex flex-col justify-between cursor-pointer hover:bg-neutral-50/50 transition duration-150 group" onclick="openStudioModal('arch')">
                <div>
                    <div class="bg-neutral-100 border border-neutral-300 h-44 mb-5 flex items-center justify-center">
                        <div class="w-24 h-32 bg-white border border-black rounded-t-full p-2 flex flex-col items-center justify-center">
                            <svg class="w-8 h-8 text-black" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.5">
                                <circle cx="12" cy="7" r="4"/>
                                <path d="M5.5 21a6.5 6.5 0 0 1 13 0"/>
                            </svg>
                        </div>
                    </div>

                    <div class="flex items-center justify-between mb-2">
                        <h3 class="font-sans font-medium text-lg text-black">Arch Modern</h3>
                        <span class="text-xs px-2.5 py-0.5 rounded-full bg-neutral-100 border border-neutral-300 text-neutral-700">Dasar</span>
                    </div>
                    <p class="text-xs font-light text-neutral-600 leading-relaxed">
                        Lengkung arsitektural kontemporer yang elegan untuk pajangan meja kerja.
                    </p>
                </div>

                <div class="mt-6 pt-3 border-t border-neutral-200 flex items-center justify-between text-xs">
                    <span class="font-mono text-[10px] uppercase text-neutral-400">KLIK UNTUK COBA</span>
                    <span class="font-medium text-black group-hover:underline">Buka Studio &rarr;</span>
                </div>
            </div>

            <div class="bg-white border border-black p-6 flex flex-col justify-between cursor-pointer hover:bg-neutral-50/50 transition duration-150 group" onclick="openStudioModal('duo')">
                <div>
                    <div class="bg-neutral-100 border border-neutral-300 h-44 mb-5 flex items-center justify-center">
                        <div class="w-36 bg-white border border-black p-2 grid grid-cols-2 gap-1.5">
                            <div class="h-16 bg-neutral-200 border border-neutral-300 flex items-center justify-center">
                                <span class="text-[8px] font-mono font-bold">KOTA A</span>
                            </div>
                            <div class="h-16 bg-neutral-200 border border-neutral-300 flex items-center justify-center">
                                <span class="text-[8px] font-mono font-bold">KOTA B</span>
                            </div>
                        </div>
                    </div>

                    <div class="flex items-center justify-between mb-2">
                        <h3 class="font-sans font-medium text-lg text-black flex items-center gap-1.5">
                            <span>Duo Split</span>
                            <span class="w-2 h-2 rounded-full bg-mint-teal"></span>
                        </h3>
                        <span class="text-xs px-2.5 py-0.5 rounded-full bg-emerald-50 border border-mint-teal/50 text-teal-800 font-medium">Favorite LDR</span>
                    </div>
                    <p class="text-xs font-light text-neutral-600 leading-relaxed">
                        Komposisi dua sisi yang menyandingkan kalian berdampingan dalam satu garis tegas.
                    </p>
                </div>

                <div class="mt-6 pt-3 border-t border-neutral-200 flex items-center justify-between text-xs">
                    <span class="font-mono text-[10px] uppercase text-neutral-400">KLIK UNTUK COBA</span>
                    <span class="font-medium text-black group-hover:underline">Buka Studio &rarr;</span>
                </div>
            </div>

            <div class="bg-white border border-black p-6 flex flex-col justify-between cursor-pointer hover:bg-neutral-50/50 transition duration-150 group" onclick="openStudioModal('pastel')">
                <div>
                    <div class="bg-neutral-100 border border-neutral-300 h-44 mb-5 flex items-center justify-center">
                        <div class="w-32 bg-[#ffedbe] border border-black p-2 flex flex-col gap-1">
                            <div class="h-12 bg-white border border-black/30 flex items-center justify-center gap-2 text-xs text-neutral-600">
                                <svg class="w-4 h-4 text-rose-500" viewBox="0 0 24 24" fill="currentColor">
                                    <path d="M12 21.35l-1.45-1.32C5.4 15.36 2 12.28 2 8.5 2 5.42 4.42 3 7.5 3c1.74 0 3.41.81 4.5 2.09C13.09 3.81 14.76 3 16.5 3 19.58 3 22 5.42 22 8.5c0 3.78-3.4 6.86-8.55 11.54L12 21.35z"/>
                                </svg>
                                <svg class="w-4 h-4 text-amber-500" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                                    <polygon points="12 2 15.09 8.26 22 9.27 17 14.14 18.18 21.02 12 17.77 5.82 21.02 7 14.14 2 9.27 8.91 8.26 12 2"/>
                                </svg>
                                <svg class="w-4 h-4 text-rose-500" viewBox="0 0 24 24" fill="currentColor">
                                    <path d="M12 21.35l-1.45-1.32C5.4 15.36 2 12.28 2 8.5 2 5.42 4.42 3 7.5 3c1.74 0 3.41.81 4.5 2.09C13.09 3.81 14.76 3 16.5 3 19.58 3 22 5.42 22 8.5c0 3.78-3.4 6.86-8.55 11.54L12 21.35z"/>
                                </svg>
                            </div>
                            <div class="text-[8px] font-serif italic text-center">Pastel Romance</div>
                        </div>
                    </div>

                    <div class="flex items-center justify-between mb-2">
                        <h3 class="font-sans font-medium text-lg text-black">Pastel Playful</h3>
                        <span class="text-xs px-2.5 py-0.5 rounded-full bg-neutral-100 border border-neutral-300 text-neutral-700">Dasar</span>
                    </div>
                    <p class="text-xs font-light text-neutral-600 leading-relaxed">
                        Warna pastel lembut dan stiker riang untuk sahabat atau perayaan tanggal jadian.
                    </p>
                </div>

                <div class="mt-6 pt-3 border-t border-neutral-200 flex items-center justify-between text-xs">
                    <span class="font-mono text-[10px] uppercase text-neutral-400">KLIK UNTUK COBA</span>
                    <span class="font-medium text-black group-hover:underline">Buka Studio &rarr;</span>
                </div>
            </div>
        </div>
    </div>
</section>
<section class="py-16 md:py-24 bg-white border-b border-black">
    <div class="max-w-7xl mx-auto px-6">
        <div class="max-w-2xl mx-auto text-center mb-12">
            <h2 class="font-sans font-medium text-3xl sm:text-4xl tracking-tight text-black mt-2 mb-4">
                Tangkapan layar video call tidak pernah terasa seperti foto berdua
            </h2>
            <p class="font-sans font-light text-neutral-600 text-base sm:text-lg">
           Kini, kita mencoba berbagai cara untuk mengabadikan momen bersama orang tersayang yang jauh. Tapi hasilnya selalu ada yang kurang.
            </p>
        </div>

        <div class="grid grid-cols-1 md:grid-cols-2 gap-8 max-w-5xl mx-auto">
            <div class="bg-neutral-50 border border-neutral-300 p-8 flex flex-col justify-between">
                <div>
                    <div class="flex items-center justify-between pb-3 border-b border-neutral-300 mb-6">
                        <span class="text-xs font-mono font-semibold tracking-wider text-neutral-500 uppercase">CARA LAMA</span>
                        <span class="w-6 h-6 rounded-full bg-red-100 text-red-600 flex items-center justify-center text-xs font-bold">&times;</span>
                    </div>
                    <ul class="space-y-4 text-sm font-light text-neutral-700">
                        <li class="flex items-start gap-3">
                            <span class="text-neutral-400 mt-0.5">&bull;</span>
                            <span>Screenshot video call: buram, pixelated, wajah tertutup ikon panggilan dan baterai.</span>
                        </li>
                        <li class="flex items-start gap-3">
                            <span class="text-neutral-400 mt-0.5">&bull;</span>
                            <span>Edit foto sendiri: repot, potong sana-sini, warna kulit dan pencahayaan tidak serasi.</span>
                        </li>
                        <li class="flex items-start gap-3">
                            <span class="text-neutral-400 mt-0.5">&bull;</span>
                            <span>Kamera terpisah: satu tersenyum, satu belum siap karena aba-aba terlambat.</span>
                        </li>
                    </ul>
                </div>
                <div class="mt-8 pt-4 border-t border-neutral-200">
                    <span class="text-xs font-serif italic text-neutral-500">"Punya foto bareng, tapi rasanya tetap jauh."</span>
                </div>
            </div>

            <div class="bg-white border border-black p-8 flex flex-col justify-between relative">
                <div>
                    <div class="flex items-center justify-between pb-3 border-b border-black mb-6">
                        <span class="text-xs font-mono font-semibold tracking-wider text-black uppercase">DENGAN SEFRAME</span>
                        <span class="w-6 h-6 rounded-full bg-emerald-100 text-teal-800 flex items-center justify-center text-xs font-bold">&#10003;</span>
                    </div>
                    <ul class="space-y-4 text-sm font-light text-neutral-800">
                        <li class="flex items-start gap-3">
                            <span class="text-teal-600 font-bold mt-0.5">&#10003;</span>
                            <span>Kamera masing-masing aktif bersamaan di dalam satu frame yang kalian pilih.</span>
                        </li>
                        <li class="flex items-start gap-3">
                            <span class="text-teal-600 font-bold mt-0.5">&#10003;</span>
                            <span>Hitung mundur sinkron: 3... 2... 1... senyum serentak tanpa jeda waktu.</span>
                        </li>
                        <li class="flex items-start gap-3">
                            <span class="text-teal-600 font-bold mt-0.5">&#10003;</span>
                            <span>Hasil beresolusi tinggi langsung siap disimpan, dicetak, atau dipajang di kamar.</span>
                        </li>
                    </ul>
                </div>
                <div class="mt-8 pt-4 border-t border-black/10">
                    <span class="text-xs font-serif italic text-black font-medium">"Satu bingkai yang benar-benar berdua."</span>
                </div>
            </div>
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


<section class="py-16 md:py-20 bg-neutral-50 border-b border-black">
    <div class="max-w-4xl mx-auto px-6">
        <div class="bg-white border border-black p-8 md:p-10 flex flex-col md:flex-row gap-8 items-start">
            <div class="w-12 h-12 rounded-full border border-black flex items-center justify-center flex-shrink-0 bg-white">
                <svg class="w-6 h-6 text-black" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.75" stroke-linecap="round" stroke-linejoin="round">
                    <rect x="3" y="11" width="18" height="11" rx="2" ry="2"></rect>
                    <path d="M7 11V7a5 5 0 0 1 10 0v4"></path>
                </svg>
            </div>
            <div>
                <span class="text-xs uppercase tracking-widest text-neutral-500 font-mono">PRIVASI ADALAH PRIORITAS UTAMA</span>
                <h3 class="font-sans font-medium text-2xl text-black mt-1 mb-3">Foto kalian adalah milik kalian berdua. Titik.</h3>
                <p class="text-sm font-light text-neutral-600 leading-relaxed mb-4">
                    Foto diproses langsung di peramban  dan tidak pernah disimpan di server kami tanpa izin. Tautan sesi kalian terenkripsi, hanya bisa diakses oleh orang yang kamu bagikan tautan, dan otomatis kedaluwarsa setelah sesi selesai.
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

        <div class="flex flex-wrap items-center justify-center gap-4">
            <x-button class="text-base h-12 px-8" type="button" onclick="openStudioModal('classic')">
                <span>Coba Simulasi Sesi Foto Sekarang</span>
            </x-button>
            @auth
                <x-button variant="secondary" class="text-base h-12 px-8 bg-white" href="{{ route('dashboard') }}">
                    Masuk ke Dashboard
                </x-button>
            @else
                <x-button variant="secondary" class="text-base h-12 px-8 bg-white" href="{{ route('register') }}">
                    Daftar Akun Gratis
                </x-button>
                <x-button variant="secondary" class="text-base h-12 px-8 bg-white border-black gap-2" href="{{ route('creator.register') }}">
                    <span>Daftar Sebagai Creator</span>
                    <span class="font-serif italic text-teal-700">&rarr;</span>
                </x-button>
            @endauth
        </div>
        <p class="text-xs font-light text-neutral-500 mt-4">
            Gratis &middot; Tidak butuh kartu kredit &middot; Siap dalam hitungan detik
        </p>
    </div>
</section>

<footer class="py-12 md:py-16 bg-white border-t border-black text-neutral-600 text-sm">
    <div class="max-w-7xl mx-auto px-6 flex flex-col md:flex-row justify-between items-start md:items-center gap-8">
        <div>
            <div class="flex items-center gap-2 mb-2">
                <svg class="w-5 h-5 flex-shrink-0" viewBox="0 0 24 24" fill="none" xmlns="http://www.w3.org/2000/svg">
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
            <a href="#harga" class="hover:text-black transition">HARGA</a>
            <a href="{{ route('creator.register') }}" class="hover:text-black text-black font-semibold transition">GABUNG CREATOR &rarr;</a>
        </div>
    </div>

<div id="photo-studio-modal" class="fixed inset-0 z-50 hidden items-center justify-center p-4 bg-black/60 backdrop-blur-sm" onclick="handleBackdropClick(event)">
    <div class="bg-white border border-black max-w-5xl w-full max-h-[92vh] flex flex-col overflow-hidden animate-modal-in" onclick="event.stopPropagation()">
        <div class="px-6 py-4 border-b border-black flex items-center justify-between bg-white flex-shrink-0">
            <div class="flex items-center gap-3">
                <span class="w-3 h-3 rounded-full bg-mint-teal inline-block animate-ping"></span>
                <div>
                    <h3 class="font-sans font-medium text-base text-black flex items-center gap-2">
                        <span>SEFRAME Live Simulation Studio</span>
                    </h3>
                    <p class="text-xs font-light text-neutral-500">Simulasi kamera langsung &mdash; seluruh kotak menggunakan kamera perangkat Anda sendiri</p>
                </div>
            </div>

            <button type="button" class="w-8 h-8 rounded-full border border-black flex items-center justify-center text-sm hover:bg-black hover:text-white transition" onclick="closeStudioModal()">
                &times;
            </button>
        </div>

        <div class="grid grid-cols-1 lg:grid-cols-12 gap-6 p-6 overflow-y-auto bg-neutral-50 flex-grow">
            <div class="lg:col-span-7 flex flex-col justify-between">
                <div>
                    <div class="mb-4">
                        <span class="block text-[11px] font-mono uppercase tracking-wider text-neutral-500 mb-2">PILIH TEMPLAT FRAME:</span>
                        <div class="flex flex-wrap gap-2">
                            <button type="button" id="tab-classic" class="frame-tab-btn active px-3 py-1 rounded-full text-xs font-medium border border-black transition" onclick="switchStudioFrame('classic')">Classic Strip</button>
                            <button type="button" id="tab-polaroid" class="frame-tab-btn px-3 py-1 rounded-full text-xs font-medium border border-black transition" onclick="switchStudioFrame('polaroid')">Polaroid</button>
                            <button type="button" id="tab-film" class="frame-tab-btn px-3 py-1 rounded-full text-xs font-medium border border-black transition" onclick="switchStudioFrame('film')">Film Roll</button>
                            <button type="button" id="tab-arch" class="frame-tab-btn px-3 py-1 rounded-full text-xs font-medium border border-black transition" onclick="switchStudioFrame('arch')">Arch</button>
                            <button type="button" id="tab-duo" class="frame-tab-btn px-3 py-1 rounded-full text-xs font-medium border border-black transition" onclick="switchStudioFrame('duo')">Duo Split</button>
                            <button type="button" id="tab-pastel" class="frame-tab-btn px-3 py-1 rounded-full text-xs font-medium border border-black transition" onclick="switchStudioFrame('pastel')">Pastel Dots</button>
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

                    <div id="camera-booth-stage" class="relative bg-black border border-neutral-800 p-4 rounded-none grid grid-cols-1 sm:grid-cols-2 gap-4">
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
                        <svg class="w-4 h-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                            <circle cx="12" cy="12" r="10"></circle>
                            <circle cx="12" cy="12" r="3"></circle>
                        </svg>
                        <span>Jepret Serentak (Take <span id="btn-take-num">1</span>)</span>
                    </x-button>

                    <div class="flex gap-2">
                        <x-button variant="secondary" class="flex-1 h-8 text-xs bg-white" type="button" onclick="resetStudioTakes()">
                            Reset Ulang
                        </x-button>
                        <x-button variant="secondary" class="flex-1 h-8 text-xs bg-white" type="button" onclick="fillAllRandomTakes()">Auto-Fill 4 Take</x-button>
                    </div>
                </div>
            </div>

            <div class="lg:col-span-5 flex flex-col items-center">
                <div class="w-full flex justify-between items-center mb-3">
                    <span class="text-[11px] font-mono uppercase tracking-wider text-neutral-500">HASIL BINGKAI LIVE</span>

                    <div class="flex items-center gap-1.5">
                        <span class="w-5 h-5 rounded-full border border-black cursor-pointer bg-white transition hover:scale-110 active-swatch ring-2 ring-black" onclick="setStudioPaperColor('#ffffff')" title="Putih"></span>
                        <span class="w-5 h-5 rounded-full border border-black cursor-pointer bg-neutral-900 transition hover:scale-110" onclick="setStudioPaperColor('#1a1a1a')" title="Hitam"></span>
                        <span class="w-5 h-5 rounded-full border border-black cursor-pointer bg-[#ffedbe] transition hover:scale-110" onclick="setStudioPaperColor('#ffedbe')" title="Pastel Cream"></span>
                        <span class="w-5 h-5 rounded-full border border-black cursor-pointer bg-[#cdffea] transition hover:scale-110" onclick="setStudioPaperColor('#cdffea')" title="Pastel Mint"></span>
                        <span class="w-5 h-5 rounded-full border border-black cursor-pointer bg-[#e7d4ff] transition hover:scale-110" onclick="setStudioPaperColor('#e7d4ff')" title="Pastel Lavender"></span>
                    </div>
                </div>

                <div id="studio-rendered-strip" class="w-full max-w-[320px] bg-white border border-black p-4 flex flex-col transition-colors duration-200">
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
                            <span id="studio-anim-toggle-text">Play Animasi</span>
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
            updateStudioCameraUI(false, 'Kamera butuh HTTPS / localhost');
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

    // Open Modal
    function openStudioModal(frameType = 'classic') {
        const modal = document.getElementById('photo-studio-modal');
        if (modal) {
            modal.classList.remove('hidden');
            modal.classList.add('flex');
            document.body.style.overflow = 'hidden';
            switchStudioFrame(frameType);
            startStudioCamera();
        }
    }

    // Close Modal
    function closeStudioModal() {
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
        const animBox = document.getElementById('studio-anim-preview');
        const btn = document.getElementById('btn-studio-anim-toggle');
        const icon = document.getElementById('studio-anim-toggle-icon');
        const txt = document.getElementById('studio-anim-toggle-text');

        if (slotsBox) slotsBox.classList.remove('hidden');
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
        const animBox = document.getElementById('studio-anim-preview');
        const animImg = document.getElementById('studio-anim-img');
        const animBadge = document.getElementById('studio-anim-badge');
        const btn = document.getElementById('btn-studio-anim-toggle');
        const icon = document.getElementById('studio-anim-toggle-icon');
        const txt = document.getElementById('studio-anim-toggle-text');

        if (slotsBox) slotsBox.classList.add('hidden');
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
        if (e.key === 'Escape') closeStudioModal();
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

    // Shutter Trigger with Synchronized Countdown
    function triggerStudioShutter() {
        if (studioState.isShutterActive) return;
        studioState.isShutterActive = true;

        const countdownEl = document.getElementById('studio-countdown');
        const flashEl = document.getElementById('studio-flash');
        const shutterBtn = document.getElementById('btn-studio-shutter');

        if (shutterBtn) shutterBtn.disabled = true;

        let count = 3;
        if (countdownEl) {
            countdownEl.classList.remove('hidden');
            countdownEl.classList.add('flex');
            countdownEl.innerText = count;
        }
        playBeep(520, 0.15);

        const timer = setInterval(() => {
            count--;
            if (count > 0) {
                if (countdownEl) countdownEl.innerText = count;
                playBeep(520, 0.15);
            } else {
                clearInterval(timer);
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

                // Record Take (tangkap gambar kamera asli untuk kedua kotak; fallback ke pose jika kamera mati)
                const takeIdx = studioState.currentTake - 1;
                const snapshotUrl = captureStudioCameraSnapshot();
                studioState.takes[takeIdx] = {
                    photoUrl: snapshotUrl,
                    userPose: studioState.userPose,
                    partnerPose: studioState.partnerPose,
                    timestamp: new Date().toLocaleTimeString('id-ID', { hour: '2-digit', minute: '2-digit' })
                };

                // Advance Take
                if (studioState.currentTake < studioState.maxTakes) {
                    studioState.currentTake++;
                } else {
                    studioState.currentTake = 1;
                }
                const takeNumEl = document.getElementById('btn-take-num');
                if (takeNumEl) takeNumEl.innerText = studioState.currentTake;

                renderAllTakes();
                studioState.isShutterActive = false;
                if (shutterBtn) shutterBtn.disabled = false;
            }
        }, 750);
    }

    // Render Takes into Slots
    function renderAllTakes() {
        for (let i = 1; i <= 4; i++) {
            const slotEl = document.getElementById(`slot-${i}`);
            if (!slotEl) continue;

            const takeData = studioState.takes[i - 1];
            if (!takeData) {
                slotEl.innerHTML = `<span class="text-neutral-400 text-xs font-light">Take ${i} Kosong</span>`;
                continue;
            }

            if (takeData.photoUrl) {
                slotEl.innerHTML = `
                    <div class="w-full h-full grid grid-cols-2 gap-1 p-1 bg-black/90">
                        <img src="${takeData.photoUrl}" alt="Take ${i} Kotak 1" class="w-full h-full object-cover" />
                        <img src="${takeData.photoUrl}" alt="Take ${i} Kotak 2" class="w-full h-full object-cover" />
                    </div>
                `;
                continue;
            }

            // Fallback bila kamera tidak diaktifkan
            let slotContent = '';
            if (studioState.activeFrame === 'film') {
                slotContent = `
                    <div class="w-full h-full bg-neutral-900 text-white flex items-center justify-between px-3 text-xs">
                        <span class="font-mono text-[9px] text-mint-teal">K1 [${takeData.userPose}]</span>
                        <div class="flex items-center gap-2">
                            <span class="font-mono text-xs text-mint-teal">REC</span>
                            <span class="font-serif italic text-xs text-neutral-300">Take #${i}</span>
                        </div>
                        <span class="font-mono text-[9px] text-mint-teal">K2 [${takeData.partnerPose}]</span>
                    </div>
                `;
            } else if (studioState.activeFrame === 'duo') {
                slotContent = `
                    <div class="w-full h-full grid grid-cols-2 gap-1 p-1 bg-neutral-100">
                        <div class="bg-white border border-neutral-300 flex items-center justify-center font-mono text-[10px] text-neutral-800">
                            K1: ${takeData.userPose}
                        </div>
                        <div class="bg-white border border-neutral-300 flex items-center justify-center font-mono text-[10px] text-neutral-800">
                            K2: ${takeData.partnerPose}
                        </div>
                    </div>
                `;
            } else {
                slotContent = `
                    <div class="w-full h-full flex items-center justify-around px-4 bg-white border border-neutral-200">
                        <div class="flex flex-col items-center">
                            <span class="text-[9px] font-mono font-bold text-neutral-600 mb-0.5">KOTAK #1</span>
                            <span class="text-xs font-mono font-medium text-neutral-800 bg-neutral-100 px-2 py-0.5 border border-neutral-300 rounded uppercase">${takeData.userPose}</span>
                        </div>
                        <div class="h-8 w-px bg-neutral-300"></div>
                        <div class="flex flex-col items-center">
                            <span class="text-[9px] font-mono font-bold text-neutral-600 mb-0.5">KOTAK #2</span>
                            <span class="text-xs font-mono font-medium text-neutral-800 bg-neutral-100 px-2 py-0.5 border border-neutral-300 rounded uppercase">${takeData.partnerPose}</span>
                        </div>
                    </div>
                `;
            }

            slotEl.innerHTML = slotContent;
        }
    }

    // Auto Fill 4 Takes (mengambil foto kamera saat ini ke 4 take jika kamera aktif)
    function fillAllRandomTakes() {
        const posesUser = ['smile', 'peace', 'love', 'smile'];
        const posesPartner = ['smile', 'wink', 'love', 'smile'];
        const liveSnap = captureStudioCameraSnapshot();

        for (let i = 0; i < 4; i++) {
            studioState.takes[i] = {
                photoUrl: liveSnap,
                userPose: posesUser[i],
                partnerPose: posesPartner[i],
                timestamp: new Date().toLocaleTimeString('id-ID', { hour: '2-digit', minute: '2-digit' })
            };
        }
        studioState.currentTake = 1;
        const takeNumEl = document.getElementById('btn-take-num');
        if (takeNumEl) takeNumEl.innerText = '1';
        renderAllTakes();
    }

    // Reset Takes
    function resetStudioTakes() {
        stopStudioAnimation();
        studioState.takes = [null, null, null, null];
        studioState.currentTake = 1;
        const takeNumEl = document.getElementById('btn-take-num');
        if (takeNumEl) takeNumEl.innerText = '1';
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
        const ctx = canvas.getContext('2d');
        const w = canvas.width;
        const h = canvas.height;

        // Preload semua gambar kamera yang sudah dijepret
        const loadedImages = await Promise.all(studioState.takes.map((take) => {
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
        ctx.fillText(`SEFRAME PHOTOBOOTH • ${studioState.activeFrame.toUpperCase()}`, w / 2, 45);

        // Header divider
        ctx.beginPath();
        ctx.moveTo(30, 60);
        ctx.lineTo(w - 30, 60);
        ctx.strokeStyle = '#cccccc';
        ctx.lineWidth = 1;
        ctx.stroke();

        // 4 Slots
        const slotYStart = 80;
        const slotHeight = 175;
        const slotGap = 20;
        const innerX = 40;
        const innerW = w - 80;
        const halfGap = 6;
        const halfW = (innerW - halfGap) / 2;

        for (let i = 0; i < 4; i++) {
            const y = slotYStart + i * (slotHeight + slotGap);
            const take = studioState.takes[i];
            const img = loadedImages[i];

            // Slot Background
            ctx.fillStyle = (studioState.paperColor === '#1a1a1a') ? '#2a2a2a' : '#f5f5f5';
            ctx.fillRect(innerX, y, innerW, slotHeight);

            if (img) {
                drawStudioImageCover(ctx, img, innerX, y, halfW, slotHeight);
                drawStudioImageCover(ctx, img, innerX + halfW + halfGap, y, halfW, slotHeight);
            } else if (take) {
                ctx.beginPath();
                ctx.moveTo(w / 2, y);
                ctx.lineTo(w / 2, y + slotHeight);
                ctx.strokeStyle = '#dddddd';
                ctx.stroke();

                ctx.fillStyle = (studioState.paperColor === '#1a1a1a') ? '#ffffff' : '#000000';
                ctx.font = 'bold 13px monospace';
                ctx.textAlign = 'center';
                ctx.fillText('KOTAK #1', w / 4 + 20, y + 34);
                ctx.fillText('KOTAK #2', (3 * w) / 4 - 20, y + 34);

                ctx.font = 'bold 14px monospace';
                ctx.fillText(`[${take.userPose.toUpperCase()}]`, w / 4 + 20, y + 105);
                ctx.fillText(`[${take.partnerPose.toUpperCase()}]`, (3 * w) / 4 - 20, y + 105);
            } else {
                ctx.fillStyle = '#999999';
                ctx.font = 'italic 15px sans-serif';
                ctx.textAlign = 'center';
                ctx.fillText(`Take ${i + 1} Kosong`, w / 2, y + 95);
            }

            ctx.strokeStyle = '#999999';
            ctx.lineWidth = 1.5;
            ctx.strokeRect(innerX, y, innerW, slotHeight);
        }

        // Footer Caption
        const footerY = slotYStart + 4 * (slotHeight + slotGap) + 15;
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
