@extends('layouts.app')
@section('title', 'Dashboard Photobooth')

@section('content')
<div class="space-y-10">
    @if (session('success'))
        <x-alert type="success">
            {{ session('success') }}
        </x-alert>
    @endif

    @if (session('error'))
        <x-alert type="error">
            {{ session('error') }}
        </x-alert>
    @endif

    @if ($errors->any())
        <x-alert type="error">
            <ul class="list-disc list-inside space-y-0.5">
                @foreach ($errors->all() as $error)
                    <li>{{ $error }}</li>
                @endforeach
            </ul>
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

    @php
        $featuredFrame = $availableFrames->sortBy('price_points')->first() ?? $availableFrames->first();
        $walletTokens = (int) ($wallet->token_balance ?? 0);
    @endphp

    <!-- 1. PRIORITAS UTAMA: Active Room Spotlight (Zeigarnik Effect — lanjutkan sesi yang sedang berjalan) -->
    @if ($activeSession)
        <div class="border-2 border-black bg-white p-6 sm:p-8 shadow-[5px_5px_0px_#000] relative">
            <div class="flex flex-col md:flex-row justify-between items-start md:items-center gap-4 pb-5 border-b border-black">
                <div class="flex items-center gap-3.5">
                    <div class="w-11 h-11 rounded-full border border-black flex items-center justify-center bg-[#cdffea] shrink-0">
                        <span class="w-3 h-3 rounded-full bg-emerald-600 animate-ping"></span>
                    </div>
                    <div>
                        <div class="flex flex-wrap items-center gap-2">
                            <h2 class="text-lg sm:text-xl font-semibold text-black">Bilik Foto Aktif: {{ $activeSession->title }}</h2>
                            <x-badge variant="mint">LIVE ROOM</x-badge>
                        </div>
                        <p class="text-xs text-neutral-600 font-light mt-0.5">
                            Kode Ruangan: <span class="font-mono font-bold text-black">{{ $activeSession->session_code }}</span>
                            &bull; Bagikan tautan ke teman lalu masuk ke bilik ({{ $activeSession->photos->count() }} Foto Terambil)
                        </p>
                    </div>
                </div>

                <div class="flex flex-wrap items-center gap-2.5 w-full md:w-auto">
                    <a
                        href="{{ route('user.sessions.show', $activeSession->uuid) }}"
                        class="inline-flex items-center justify-center gap-2 px-5 py-2.5 bg-black text-white border border-black text-xs sm:text-sm font-semibold shadow-[3px_3px_0px_#3cd9b3] hover:-translate-y-0.5 transition flex-1 md:flex-initial whitespace-nowrap"
                    >
                        <span>Lanjutkan &amp; Masuk Bilik Foto</span>
                        <span>&rarr;</span>
                    </a>

                    <x-button variant="secondary" size="sm" class="gap-2 flex-1 md:flex-initial" type="button" onclick="copySessionLink('{{ url('/room/' . $activeSession->session_code) }}')">
                        <svg class="w-3.5 h-3.5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><rect x="9" y="9" width="13" height="13" rx="2" ry="2"></rect><path d="M5 15H4a2 2 0 0 1-2-2V4a2 2 0 0 1 2-2h9a2 2 0 0 1 2 2v1"></path></svg>
                        <span>Salin Tautan</span>
                    </x-button>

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

            <div class="grid grid-cols-1 md:grid-cols-2 gap-4 mt-5">
                <div class="bg-neutral-50 border border-neutral-300 p-4 flex items-center justify-between">
                    <div class="flex items-center gap-3">
                        <div class="w-9 h-9 rounded-full border border-black bg-white flex items-center justify-center font-medium text-xs">
                            {{ strtoupper(substr(auth()->user()->name, 0, 1)) }}
                        </div>
                        <div>
                            <div class="text-sm font-medium text-black">{{ auth()->user()->name }} (Host)</div>
                            <div class="text-[11px] font-mono text-neutral-500">Kamera Siap</div>
                        </div>
                    </div>
                    <x-badge variant="mint">SIAP</x-badge>
                </div>

                <div class="bg-neutral-50 border border-neutral-300 p-4 flex items-center justify-between">
                    <div class="flex items-center gap-3">
                        <div class="w-9 h-9 rounded-full border border-black bg-white flex items-center justify-center font-medium text-xs">
                            {{ strtoupper(substr($activeSession->partner_name ?? 'P', 0, 1)) }}
                        </div>
                        <div>
                            <div class="text-sm font-medium text-black">{{ $activeSession->partner_name }}</div>
                            <div class="text-[11px] font-mono text-neutral-500">Masuk lewat tautan undangan</div>
                        </div>
                    </div>
                    <x-badge variant="mint">UNDANGAN</x-badge>
                </div>
            </div>
        </div>
    @endif

    <!-- 2. HERO ACTION LAUNCHPAD: Fokus Psikologis Langsung ke "Mulai Sesi Foto" -->
    <div class="border border-black bg-white p-6 sm:p-8 lg:p-9 shadow-[4px_4px_0px_#000] relative overflow-hidden">
        <div class="absolute right-0 top-0 bottom-0 w-1/3 pointer-events-none opacity-45 blur-3xl bg-[radial-gradient(circle_at_80%_50%,#cdffea_0%,#e7d4ff_55%,transparent_100%)]"></div>

        <!-- Micro-Journey 3 Langkah agar user langsung paham alur dalam 2 detik -->
        <div class="relative z-10 grid grid-cols-1 sm:grid-cols-3 gap-2 pb-6 mb-6 border-b border-neutral-200 text-xs font-mono">
            <div class="flex items-center gap-2.5 px-3 py-2 border border-black bg-[#cdffea] text-black font-bold">
                <span class="w-5 h-5 rounded-full bg-black text-white flex items-center justify-center text-[10px] shrink-0">1</span>
                <span>Pilih Bingkai &amp; Buka Sesi</span>
            </div>
            <div class="flex items-center gap-2.5 px-3 py-2 border border-neutral-300 bg-neutral-50 text-neutral-700">
                <span class="w-5 h-5 rounded-full border border-black bg-white text-black flex items-center justify-center text-[10px] font-bold shrink-0">2</span>
                <span>Salin Link ke Pasangan/Teman</span>
            </div>
            <div class="flex items-center gap-2.5 px-3 py-2 border border-neutral-300 bg-neutral-50 text-neutral-700">
                <span class="w-5 h-5 rounded-full border border-black bg-white text-black flex items-center justify-center text-[10px] font-bold shrink-0">3</span>
                <span>Jepret Serentak &amp; Unduh HD</span>
            </div>
        </div>

        <div class="relative z-10 flex flex-col lg:flex-row justify-between items-start lg:items-center gap-6">
            <div class="max-w-2xl">
                <div class="flex flex-wrap items-center gap-2 mb-2.5">
                    <x-badge variant="mint">KAMERA &amp; STUDIO SIAP</x-badge>
                    <a href="{{ route('topup.index') }}" class="inline-flex items-center gap-1.5 px-2.5 py-0.5 border border-black bg-amber-50 hover:bg-amber-100 text-black font-mono text-[11px] font-semibold transition">
                        <span>Saldo: {{ number_format($walletTokens, 0, ',', '.') }} Token</span>
                        <span class="text-teal-800 underline">+ Isi</span>
                    </a>
                </div>

                <h1 class="text-2xl sm:text-4xl text-black tracking-tight mb-2">
                    <span class="font-sans font-medium">Siap mulai sesi foto bareng,</span>
                    <span class="font-serif italic font-normal ml-1">{{ auth()->user()->name }}?</span>
                </h1>
                <p class="font-sans font-light text-neutral-600 text-sm sm:text-base leading-relaxed">
                    Cukup <strong class="font-medium text-black">1 orang yang membuka sesi</strong>. Klik tombol mulai di samping atau pilih salah satu bingkai di bawah &mdash; tautan room langsung aktif untuk dibagikan.
                </p>
            </div>

            <!-- Dominant Primary CTA + Secondary Join CTA -->
            <div class="flex flex-col sm:flex-row lg:flex-col xl:flex-row items-stretch sm:items-center gap-3 w-full lg:w-auto shrink-0">
                @if ($featuredFrame)
                    <button
                        type="button"
                        onclick="openCreateSessionModal('{{ $featuredFrame->id }}', '{{ addslashes($featuredFrame->title) }}', {{ max(1, (int) $featuredFrame->price_points) }})"
                        class="inline-flex items-center justify-center gap-2.5 h-12 px-6 bg-black text-white border border-black font-sans font-semibold text-sm shadow-[4px_4px_0px_#3cd9b3] hover:-translate-y-0.5 hover:shadow-[6px_6px_0px_#3cd9b3] transition cursor-pointer whitespace-nowrap"
                    >
                        <span class="w-2 h-2 rounded-full bg-[#3cd9b3] animate-pulse"></span>
                        <span>Mulai Sesi Foto Sekarang</span>
                        <span>&rarr;</span>
                    </button>
                @endif

                <a
                    href="{{ route('frames.index') }}"
                    class="inline-flex items-center justify-center gap-2 h-12 px-5 bg-white hover:bg-neutral-100 text-black border border-black font-sans font-medium text-xs sm:text-sm transition whitespace-nowrap"
                >
                    <svg class="w-4 h-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                        <line x1="12" y1="5" x2="12" y2="19"></line>
                        <line x1="5" y1="12" x2="19" y2="12"></line>
                    </svg>
                    <span>Buat Sesi Baru (Katalog)</span>
                </a>

                <button
                    type="button"
                    onclick="openJoinSessionModal()"
                    class="inline-flex items-center justify-center gap-2 h-12 px-5 bg-neutral-100 hover:bg-neutral-200 text-black border border-black font-sans font-medium text-xs sm:text-sm transition cursor-pointer whitespace-nowrap"
                >
                    <svg class="w-4 h-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                        <path d="M15 3h4a2 2 0 0 1 2 2v14a2 2 0 0 1-2 2h-4"></path>
                        <polyline points="10 17 15 12 10 7"></polyline>
                        <line x1="15" y1="12" x2="3" y2="12"></line>
                    </svg>
                    <span>Punya Kode? Gabung</span>
                </button>
            </div>
        </div>
    </div>

    <!-- 3. PILIH FRAME & LANGSUNG MULAI SESI (Diletakkan Above-the-Fold tepat di bawah Hero) -->
    <div id="templat-tersedia" class="border border-black bg-white p-5 sm:p-7">
        <div class="flex flex-col sm:flex-row sm:items-end justify-between gap-3 mb-6 pb-4 border-b border-black">
            <div>
                <span class="font-mono text-[11px] uppercase tracking-wider text-teal-800 font-bold">LANGKAH 01 &bull; PILIH BINGKAI</span>
                <h2 class="font-sans font-medium text-xl sm:text-2xl text-black tracking-tight mt-0.5">Pilih Frame untuk Mulai Sesi Foto</h2>
                <p class="text-xs text-neutral-500 font-light mt-0.5">Klik kartu bingkai mana pun untuk langsung membuat ruangan foto bersama.</p>
            </div>

            <div class="flex flex-wrap items-center gap-2">
                @php
                    $activeSlotFilter = request('slot_filter', 'all');
                    $totalAllSlotFrames = array_sum($slotFrameCounts ?? []);
                @endphp
                <a
                    href="{{ route('dashboard') }}#templat-tersedia"
                    class="px-2.5 py-1 text-[11px] font-mono font-bold border border-black transition {{ $activeSlotFilter === 'all' ? 'bg-black text-white' : 'bg-white text-black hover:bg-neutral-100' }}"
                >
                    Semua ({{ $totalAllSlotFrames }} Frame)
                </a>
                @for ($sNum = 1; $sNum <= 8; $sNum++)
                    @php $sCount = (int) ($slotFrameCounts[$sNum] ?? 0); @endphp
                    @if ($sCount > 0 || $sNum <= 4)
                        <a
                            href="{{ route('dashboard', ['slot_filter' => $sNum]) }}#templat-tersedia"
                            class="px-2.5 py-1 text-[11px] font-mono font-bold border border-black transition {{ (string) $activeSlotFilter === (string) $sNum ? 'bg-black text-white' : 'bg-white text-black hover:bg-neutral-100' }}"
                        >
                            {{ $sNum }} Kotak ({{ $sCount }})
                        </a>
                    @endif
                @endfor
                <a href="{{ route('frames.index') }}" class="text-xs font-mono font-semibold text-black underline whitespace-nowrap ml-1">Lihat Semua Katalog &rarr;</a>
            </div>
        </div>

        @if ($availableFrames->isEmpty())
            <div class="border border-dashed border-neutral-300 p-8 text-center text-xs text-neutral-500">
                Belum ada bingkai publik yang sesuai filter. <a href="{{ route('frames.index') }}" class="underline font-medium text-black">Buka Katalog Frame</a>.
            </div>
        @else
            <div id="dashboardFramesGrid" class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-6">
                @foreach ($availableFrames as $frameItem)
                    @php
                        $layoutConfig = is_array($frameItem->layout_config) ? $frameItem->layout_config : [];
                        $canvasWidth = max(100, (int) ($layoutConfig['canvas']['width'] ?? 800));
                        $canvasHeight = max(100, (int) ($layoutConfig['canvas']['height'] ?? 1200));
                        $isLandscapeCanvas = $canvasWidth > $canvasHeight;
                        $slotTotal = max(1, (int) $frameItem->slot_count);
                        $rawSlots = is_array($layoutConfig['slots'] ?? null) ? $layoutConfig['slots'] : [];
                        $displaySlots = [];

                        if (count($rawSlots) > 0) {
                            foreach ($rawSlots as $idx => $slot) {
                                $displaySlots[] = [
                                    'order' => (int) ($slot['order'] ?? ($idx + 1)),
                                    'label' => (string) ($slot['label'] ?? ('Kotak #' . ($idx + 1))),
                                    'x' => (float) ($slot['x'] ?? 50),
                                    'y' => (float) ($slot['y'] ?? 80),
                                    'width' => (float) ($slot['width'] ?? ($canvasWidth * 0.8)),
                                    'height' => (float) ($slot['height'] ?? ($canvasHeight * 0.35)),
                                    'rotation' => (float) ($slot['rotation'] ?? 0),
                                ];
                            }
                        } else {
                            for ($i = 0; $i < $slotTotal; $i++) {
                                $displaySlots[] = [
                                    'order' => $i + 1,
                                    'label' => 'Kotak #' . ($i + 1),
                                    'x' => $canvasWidth * 0.08,
                                    'y' => ($canvasHeight / $slotTotal) * $i + 24,
                                    'width' => $canvasWidth * 0.84,
                                    'height' => max(80, ($canvasHeight / $slotTotal) - 48),
                                    'rotation' => 0,
                                ];
                            }
                        }
                    @endphp

                    <div class="border border-black bg-white flex flex-col justify-between group transition-all duration-200 hover:-translate-y-1 hover:shadow-[5px_5px_0px_#000] {{ $loop->index >= 6 ? 'hidden dashboard-extra-frame' : '' }}">
                        <!-- Visual Canvas Preview Area -->
                        <div
                            onclick="openCreateSessionModal('{{ $frameItem->id }}', '{{ addslashes($frameItem->title) }}', {{ max(1, (int) $frameItem->price_points) }})"
                            class="relative bg-neutral-100 border-b border-black h-72 flex items-center justify-center p-2.5 sm:p-3 overflow-hidden cursor-pointer"
                            style="background-image: radial-gradient(#d4d4d4 1px, transparent 1px); background-size: 14px 14px;"
                        >
                            <!-- Top-Left: Aspect Ratio -->
                            <div class="absolute top-2 left-2 z-20">
                                <span class="bg-white/95 border border-black text-black font-mono text-[9px] font-bold px-1.5 py-0.5 uppercase">
                                    {{ $frameItem->aspect_ratio }}
                                </span>
                            </div>

                            <!-- Top-Right: Price -->
                            <div class="absolute top-2 right-2 z-20">
                                @if ($frameItem->isFree())
                                    <span class="bg-[#cdffea] border border-black text-teal-900 font-mono text-[9px] font-bold px-1.5 py-0.5">
                                        GRATIS
                                    </span>
                                @else
                                    <span class="bg-amber-100 border border-black text-amber-900 font-mono text-[9px] font-bold px-1.5 py-0.5">
                                        {{ $frameItem->price_points }} TOKEN
                                    </span>
                                @endif
                            </div>

                            <!-- Proportional Frame Canvas + Slot Overlay Minimal -->
                            <div
                                class="relative border border-black shadow-sm bg-white overflow-hidden group-hover:scale-[1.03] transition-transform duration-300 {{ $isLandscapeCanvas ? 'w-[94%] h-auto max-h-[88%]' : 'h-[92%] w-auto max-w-[92%]' }}"
                                style="aspect-ratio: {{ $canvasWidth }} / {{ $canvasHeight }};"
                            >
                                <img
                                    src="{{ $frameItem->overlay_url }}"
                                    alt="{{ $frameItem->title }}"
                                    class="w-full h-full object-fill block pointer-events-none"
                                    onerror="this.onerror=null; this.src='{{ asset('images/default-photo.jpg') }}';"
                                />

                                <div class="absolute inset-0 pointer-events-none z-10">
                                    @foreach ($displaySlots as $slotBox)
                                        @php
                                            $leftPct = round(($slotBox['x'] / $canvasWidth) * 100, 2);
                                            $topPct = round(($slotBox['y'] / $canvasHeight) * 100, 2);
                                            $widthPct = round(($slotBox['width'] / $canvasWidth) * 100, 2);
                                            $heightPct = round(($slotBox['height'] / $canvasHeight) * 100, 2);
                                        @endphp
                                        <div
                                            class="absolute border border-dashed border-black/20 group-hover:border-emerald-600/80 group-hover:bg-emerald-500/10 flex items-center justify-center transition-colors duration-200"
                                            style="left: {{ $leftPct }}%; top: {{ $topPct }}%; width: {{ $widthPct }}%; height: {{ $heightPct }}%; transform: rotate({{ $slotBox['rotation'] }}deg); transform-origin: center center;"
                                        >
                                            <span class="px-1 py-0.5 rounded bg-black/45 group-hover:bg-black/85 text-white group-hover:text-[#3cd9b3] font-mono font-bold text-[8px] leading-none transition-colors duration-200">
                                                #{{ $slotBox['order'] }}
                                            </span>
                                        </div>
                                    @endforeach
                                </div>
                            </div>

                            <!-- Bottom-Right: Slot Count -->
                            <div class="absolute bottom-2 right-2 z-20">
                                <span class="bg-black/90 text-white text-[9px] font-mono font-bold px-1.5 py-0.5 flex items-center gap-1 shadow-[1px_1px_0px_#ffffff]">
                                    <span>{{ $slotTotal }} KOTAK</span>
                                </span>
                            </div>
                        </div>

                        <!-- Info Deskripsi & Tombol Pilih -->
                        <div class="p-4 flex-1 flex flex-col justify-between gap-3">
                            <div>
                                <h3 class="font-sans font-medium text-base text-black tracking-tight line-clamp-1" title="{{ $frameItem->title }}">
                                    {{ $frameItem->title }}
                                </h3>
                                <p class="text-xs text-neutral-500 font-light line-clamp-2 mt-1 leading-relaxed">
                                    {{ $frameItem->description ?: 'Template desain bingkai photobooth siap pakai dengan tata letak slot foto presisi.' }}
                                </p>
                                <div class="text-[11px] font-mono text-neutral-500 mt-2">
                                    Kreator: <span class="text-black font-medium">{{ $frameItem->creator?->name ?? 'Studio Creator' }}</span>
                                </div>
                            </div>

                            <div class="pt-3 border-t border-neutral-200 flex flex-col gap-2.5">
                                <div class="flex items-center gap-1.5 flex-wrap">
                                    @foreach ($displaySlots as $slotBox)
                                        <span class="inline-flex items-center gap-1 px-2 py-0.5 text-[10px] font-mono font-semibold border border-black bg-[#cdffea]/60 text-black" title="{{ $slotBox['label'] }}">
                                            <span class="w-1.5 h-1.5 rounded-full bg-emerald-600"></span>
                                            <span>Kotak #{{ $slotBox['order'] }}</span>
                                        </span>
                                    @endforeach
                                </div>

                                <button
                                    type="button"
                                    onclick="openCreateSessionModal('{{ $frameItem->id }}', '{{ addslashes($frameItem->title) }}', {{ max(1, (int) $frameItem->price_points) }})"
                                    class="w-full py-2.5 px-4 bg-black group-hover:bg-emerald-600 text-white border border-black text-xs font-semibold flex items-center justify-center gap-1.5 transition-colors cursor-pointer"
                                >
                                    <span>Mulai Sesi dengan Frame Ini</span>
                                    <span>&rarr;</span>
                                </button>
                            </div>
                        </div>
                    </div>
                @endforeach
            </div>

            <div class="mt-6 pt-4 border-t border-neutral-200 flex flex-wrap items-center justify-center gap-3">
                @if ($availableFrames->count() > 6)
                    <x-button
                        type="button"
                        variant="secondary"
                        id="dashboardShowMoreBtn"
                        onclick="revealMoreDashboardFrames()"
                        class="px-6"
                    >
                        Show More ({{ $availableFrames->count() - 6 }} Frame Lainnya)
                    </x-button>
                @endif
                <x-button
                    href="{{ route('frames.index') }}"
                    id="dashboardAllFramesLink"
                    class="{{ $availableFrames->count() > 6 ? 'hidden' : '' }} px-6"
                >
                    Lihat Semua di Katalog Frame &rarr;
                </x-button>
            </div>
        @endif
    </div>

    <!-- 4. GALERI STRIP & RIWAYAT SESI TERAKHIR (Hanya tampil bila sudah punya sesi) -->
    @if ($recentSessions->isNotEmpty())
        <div id="galeri-strip" class="space-y-6">
            <div class="flex flex-wrap justify-between items-end gap-4 pb-4 border-b border-black">
                <div>
                    <span class="text-xs uppercase tracking-widest text-neutral-500 font-mono">KOLEKSI KENANGAN (TERSIMPAN 7 HARI PADA HOST)</span>
                    <h2 class="font-sans font-medium text-2xl text-black tracking-tight mt-1">Galeri Strip &amp; Sesi Foto Terakhir</h2>
                    <p class="font-sans font-light text-neutral-600 text-xs sm:text-sm">Seluruh hasil jepretan sesi disimpan pada akun Host pemilik selama 7 hari sebelum terhapus otomatis.</p>
                </div>

                <x-button variant="secondary" size="sm" href="{{ route('frames.index') }}">
                    Total Foto Tersimpan ({{ $savedPhotosCount }}) &bull; Mulai Sesi Lagi &rarr;
                </x-button>
            </div>

            <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-6">
                @foreach ($recentSessions as $sessionItem)
                    @php
                        $latestPhoto = $sessionItem->photos->first(fn ($p) => str_contains($p->file_path, 'hd_strip')) ?? $sessionItem->photos->first();
                        $photoUrl = $latestPhoto ? $latestPhoto->url : null;
                        $frameTitle = $sessionItem->frame?->title ?? 'Classic Strip';
                        $retentionAt = $sessionItem->retentionDeadline();
                        $retentionDaysLeft = $retentionAt ? max(0, (int) ceil(now()->diffInHours($retentionAt, false) / 24)) : null;
                    @endphp
                    <div class="bg-white border border-black p-4 flex flex-col justify-between transition-colors hover:bg-neutral-50/50">
                        <div>
                            <div class="bg-neutral-100 border border-neutral-300 p-3 mb-3 flex flex-col items-center justify-center min-h-[170px] relative overflow-hidden">
                                @if ($photoUrl)
                                    <img
                                        src="{{ $photoUrl }}"
                                        alt="{{ $sessionItem->title }}"
                                        class="max-h-[150px] w-auto object-contain border border-black bg-white"
                                        onerror="this.onerror=null; this.src='{{ asset('images/default-photo.jpg') }}';"
                                    />
                                @elseif ($sessionItem->frame)
                                    <img
                                        src="{{ $sessionItem->frame->overlay_url }}"
                                        alt="{{ $frameTitle }}"
                                        class="max-h-[140px] w-auto object-contain border border-black bg-white opacity-90"
                                        onerror="this.onerror=null; this.src='{{ asset('images/default-photo.jpg') }}';"
                                    />
                                @else
                                    <div class="w-36 bg-white border border-black p-2.5 flex flex-col gap-1.5 text-center">
                                        <div class="h-16 bg-neutral-100 border border-neutral-200 flex items-center justify-center font-mono text-[10px] text-neutral-600 px-2">
                                            {{ $sessionItem->title }}
                                        </div>
                                        <div class="text-[8px] font-mono text-neutral-500 pt-1 border-t border-neutral-200 uppercase">
                                            KODE: {{ $sessionItem->session_code }}
                                        </div>
                                    </div>
                                @endif

                                <div class="absolute top-2 right-2">
                                    @if ($sessionItem->status === 'completed' || $sessionItem->is_paid)
                                        <x-badge variant="mint">SELESAI</x-badge>
                                    @elseif ($sessionItem->status === 'payment_pending')
                                        <x-badge class="bg-amber-100 text-amber-900 border-amber-400">MENUNGGU TOKEN</x-badge>
                                    @else
                                        <x-badge variant="mono">{{ strtoupper($sessionItem->status) }}</x-badge>
                                    @endif
                                </div>
                            </div>

                            <div class="flex items-center justify-between gap-2 mb-1">
                                <h3 class="text-sm font-medium text-black line-clamp-1" title="{{ $sessionItem->title }}">
                                    {{ $sessionItem->title }}
                                </h3>
                                <x-badge class="shrink-0">{{ $sessionItem->photos_count }} FOTO</x-badge>
                            </div>
                            <p class="text-xs text-neutral-500 font-light">
                                {{ $sessionItem->created_at->format('d M Y') }}
                            </p>
                            <p class="text-[11px] font-mono text-neutral-400 mt-0.5 line-clamp-1">
                                Frame: {{ $frameTitle }} &bull; #{{ $sessionItem->session_code }}
                            </p>

                            @if ($retentionAt)
                                <p class="text-[10px] font-mono text-amber-800 bg-amber-50 border border-amber-300 px-2 py-0.5 mt-2">
                                    &#9203; Disimpan {{ $retentionDaysLeft }} hari lagi (s/d {{ $retentionAt->format('d M Y') }})
                                </p>
                            @endif

                            @if ($sessionItem->photos->count() > 1)
                                @php
                                    $previewPhotosPayload = $sessionItem->photos->values()->map(fn ($p) => [
                                        'url' => $p->url,
                                        'label' => str_contains($p->file_path, 'hd_strip')
                                            ? 'Strip #' . ($p->take_number ?: 1)
                                            : 'Take #' . $p->take_number . ' • Kotak #' . $p->slot_number,
                                        'filename' => 'SEFRAME-' . $sessionItem->session_code . '-TAKE-' . ($p->take_number ?: 1) . '-SLOT-' . ($p->slot_number ?: 1) . '.png',
                                    ])->all();
                                @endphp
                                <div class="mt-2 pt-2 border-t border-neutral-200">
                                    <span class="text-[10px] font-mono text-neutral-500 block mb-1">Semua Jepretan Sesi ({{ $sessionItem->photos->count() }}):</span>
                                    <div class="flex items-center gap-1.5 flex-wrap">
                                        @foreach ($sessionItem->photos->values()->take(5) as $idx => $takePhoto)
                                            <button
                                                type="button"
                                                data-session-title="{{ $sessionItem->title }}"
                                                data-session-code="{{ $sessionItem->session_code }}"
                                                data-photos='@json($previewPhotosPayload)'
                                                onclick="openSessionPhotoPreview(this, {{ $idx }})"
                                                class="px-2 py-0.5 text-[9px] font-mono border border-black bg-neutral-50 hover:bg-[#cdffea] text-black transition cursor-pointer"
                                                title="Preview Jepretan #{{ $takePhoto->take_number }} (Kotak #{{ $takePhoto->slot_number }})"
                                            >
                                                {{ str_contains($takePhoto->file_path, 'hd_strip') ? 'Strip #' . ($takePhoto->take_number ?: $idx + 1) : 'Take #' . $takePhoto->take_number . '•K' . $takePhoto->slot_number }}
                                            </button>
                                        @endforeach
                                        @if ($sessionItem->photos->count() > 5)
                                            <button
                                                type="button"
                                                data-session-title="{{ $sessionItem->title }}"
                                                data-session-code="{{ $sessionItem->session_code }}"
                                                data-photos='@json($previewPhotosPayload)'
                                                onclick="openSessionPhotoPreview(this, 5)"
                                                class="px-2 py-0.5 text-[9px] font-mono font-bold border border-black bg-black text-white hover:bg-neutral-800 transition cursor-pointer"
                                                title="Lihat {{ $sessionItem->photos->count() - 5 }} foto lainnya di preview popup"
                                            >
                                                +{{ $sessionItem->photos->count() - 5 }} Lainnya
                                            </button>
                                        @endif
                                    </div>
                                </div>
                            @endif
                        </div>

                        <div class="mt-4 pt-3 border-t border-neutral-200 flex items-center justify-between gap-2">
                            @if ($photoUrl)
                                <a
                                    href="{{ $photoUrl }}"
                                    download="SEFRAME-{{ $sessionItem->session_code }}.png"
                                    class="btn btn-primary btn-sm flex-1 text-center justify-center"
                                >
                                    Unduh Strip HD
                                </a>
                            @elseif (! $sessionItem->isLiveRoomClosed())
                                <x-button size="sm" class="flex-1 text-center justify-center" href="{{ route('user.sessions.show', $sessionItem->uuid) }}">
                                    Buka Bilik &rarr;
                                </x-button>
                            @else
                                <span class="text-[11px] font-mono text-neutral-500">Sesi Selesai</span>
                            @endif

                            @if (! $sessionItem->isLiveRoomClosed())
                                <x-button
                                    variant="secondary"
                                    size="sm"
                                    class="px-2.5"
                                    type="button"
                                    onclick="copySessionLink('{{ url('/room/' . $sessionItem->session_code) }}')"
                                    title="Salin tautan sesi"
                                >
                                    <svg class="w-3.5 h-3.5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M10 13a5 5 0 0 0 7.54.54l3-3a5 5 0 0 0-7.07-7.07l-1.72 1.71"></path><path d="M14 11a5 5 0 0 0-7.54-.54l-3 3a5 5 0 0 0 7.07 7.07l1.71-1.71"></path></svg>
                                </x-button>
                            @endif
                        </div>
                    </div>
                @endforeach
            </div>
        </div>
    @endif

    <!-- 5. RINGKASAN AKTIVITAS & DOMPET STUDIO (Metrik Pendukung di Bawah Aksi Utama) -->
    <div class="space-y-3">
        <div class="flex items-center justify-between">
            <span class="font-mono text-[11px] uppercase tracking-wider text-neutral-500 font-semibold">RINGKASAN AKTIVITAS &amp; DOMPET STUDIO</span>
        </div>
        <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-4 sm:gap-6">
            <x-stat-card
                title="STATUS BILIK"
                :value="$activeSession ? 'Bilik Aktif' : 'Kamera Siap'"
                :subtext="$activeSession ? 'Kode: ' . $activeSession->session_code . ' (' . strtoupper($activeSession->status) . ')' : 'WebRTC & Canvas Sinkron'"
                :badge="$activeSession ? 'LIVE' : 'SIAP'"
                badgeType="mint"
                :footer="$activeSession ? ('SESI: ' . $activeSession->title) : 'PERAMBAN: CHROME / SAFARI'"
            />

            <x-stat-card
                title="SALDO TOKEN"
                value="{{ number_format($walletTokens, 0, ',', '.') }} Token"
                subtext="Dompet closed-loop untuk frame & sesi"
                badge="WALLET"
                badgeType="mint"
                footer="TOP UP VIA MIDTRANS SNAP"
            />

            <x-stat-card
                title="SESI SELESAI"
                value="{{ $completedSessionsCount }} / {{ $totalSessionsCount }} Sesi"
                :subtext="$latestSession ? $latestSession->title : 'Belum ada riwayat sesi'"
                badge="RIWAYAT"
                badgeType="mono"
                :footer="$latestSession ? 'TERAKHIR: ' . strtoupper($latestSession->created_at->diffForHumans()) : 'TERAKHIR: BELUM ADA'"
            />

            <x-stat-card
                title="STRIP TERSIMPAN"
                value="{{ $savedPhotosCount }} Foto HD"
                subtext="Tersimpan di database & siap diunduh"
                badge="UNDUH"
                badgeType="mono"
                footer="FORMAT: PNG LOSSLESS 300DPI"
            />
        </div>
    </div>

    <!-- Modal Buat Sesi Baru (Terhubung ke Database: POST /user/sessions) -->
    <div id="modal-create-session" class="fixed inset-0 z-50 hidden items-center justify-center p-4 bg-black/60 backdrop-blur-xs">
        <div class="bg-white border border-black max-w-md w-full p-6 sm:p-8 flex flex-col animate-modal-in">
            <div class="flex items-center justify-between pb-3 border-b border-black mb-5">
                <h3 class="font-sans font-medium text-lg text-black">Buat Sesi Photobooth Baru</h3>
                <button type="button" onclick="closeCreateSessionModal()" class="w-7 h-7 rounded-full border border-black flex items-center justify-center text-sm hover:bg-black hover:text-white transition">&times;</button>
            </div>

            <p class="text-xs text-neutral-600 font-light mb-5 leading-relaxed">
                Tautan unik sesi akan dibuatkan secara instan di database. Kirim tautan ke pasangan atau temanmu agar bisa foto serentak.
            </p>

            @if (($modalFrames ?? $availableFrames)->isEmpty())
                <div class="border border-dashed border-neutral-300 p-4 text-xs text-neutral-600 mb-4">
                    Belum ada frame publik yang tersedia di database. Silakan kunjungi katalog frame terlebih dahulu.
                </div>
                <div class="flex gap-2.5">
                    <x-button variant="secondary" class="flex-1" type="button" onclick="closeCreateSessionModal()">Batal</x-button>
                    <x-button class="flex-1 text-center justify-center" href="{{ route('frames.index') }}">Buka Katalog Frame &rarr;</x-button>
                </div>
            @else
                <form method="POST" action="{{ route('user.sessions.store') }}">
                    @csrf
                    <input type="hidden" name="frame_id" id="dashboard-modal-frame-id" value="{{ ($modalFrames ?? $availableFrames)->first()->id }}">

                    <div class="form-group mb-4">
                        <label class="form-label mb-1.5 block">Pilih Jumlah Kotak Frame</label>
                        <div id="dashboard-modal-slot-pills" class="flex flex-wrap gap-1.5">
                            <button
                                type="button"
                                data-slot="all"
                                onclick="filterDashboardModalFrames('all')"
                                class="px-2.5 py-1 text-[11px] font-mono font-bold border border-black bg-black text-white transition cursor-pointer"
                            >
                                Semua ({{ array_sum($slotFrameCounts ?? []) }})
                            </button>
                            @for ($mSlot = 1; $mSlot <= 8; $mSlot++)
                                @php $mCount = (int) ($slotFrameCounts[$mSlot] ?? 0); @endphp
                                @if ($mCount > 0)
                                    <button
                                        type="button"
                                        data-slot="{{ $mSlot }}"
                                        onclick="filterDashboardModalFrames('{{ $mSlot }}')"
                                        class="px-2.5 py-1 text-[11px] font-mono font-bold border border-black bg-white text-black hover:bg-neutral-100 transition cursor-pointer"
                                    >
                                        {{ $mSlot }} Kotak ({{ $mCount }} Frame)
                                    </button>
                                @endif
                            @endfor
                        </div>
                    </div>

                    <div class="form-group mb-4">
                        <label class="form-label">Pilih Desain Frame</label>
                        <select id="dashboard-modal-frame-picker" onchange="onDashboardModalFrameSelected(this.value)" class="form-input text-xs font-sans">
                            @foreach (($modalFrames ?? $availableFrames) as $mFrame)
                                <option
                                    value="{{ $mFrame->id }}"
                                    data-slot="{{ (int) $mFrame->slot_count }}"
                                    data-title="{{ $mFrame->title }}"
                                    data-cost="{{ max(1, (int) $mFrame->price_points) }}"
                                >
                                    [{{ (int) $mFrame->slot_count }} Kotak] {{ $mFrame->title }} ({{ $mFrame->price_points <= 0 ? 'Gratis / 1 Token' : $mFrame->price_points . ' Token' }})
                                </option>
                            @endforeach
                        </select>
                    </div>

                    <div class="form-group">
                        <label class="form-label">Nama Sesi (Opsional)</label>
                        <input type="text" name="title" id="dashboard-modal-session-title" placeholder="Contoh: Kencan Virtual Malang - Bandung" class="form-input" value="Kencan Virtual #{{ rand(100, 999) }}">
                    </div>

                    <div id="dashboard-modal-token-box" class="mb-4 p-3 border border-black bg-neutral-50 text-[11px] font-mono flex items-center justify-between gap-2">
                        <span>Biaya: <strong id="dashboard-modal-token-cost">1</strong> Token &bull; Saldo: <strong>{{ (int) ($wallet->token_balance ?? 0) }}</strong></span>
                        <a id="dashboard-modal-topup-link" href="{{ route('topup.index') }}" class="hidden underline font-bold text-rose-700 whitespace-nowrap">Top-Up &rarr;</a>
                    </div>

                    <div class="flex gap-2.5">
                        <x-button variant="secondary" class="flex-1" type="button" onclick="closeCreateSessionModal()">Batal</x-button>
                        <x-button id="dashboard-modal-submit-btn" class="flex-1 text-center justify-center" type="submit">Buat &amp; Masuk Room &rarr;</x-button>
                    </div>
                </form>
            @endif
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

    <!-- Modal: Preview Foto Jepretan Sesi + Download -->
    <div id="modal-session-photo-preview" class="fixed inset-0 z-50 hidden items-center justify-center p-4 bg-black/70 backdrop-blur-xs" onclick="if (event.target === this) closeSessionPhotoPreview();">
        <div class="bg-white dark:bg-[#141416] border border-black dark:border-neutral-700 max-w-2xl w-full p-5 sm:p-6 flex flex-col max-h-[92vh] overflow-y-auto shadow-[4px_4px_0px_0px_rgba(0,0,0,1)]">
            <div class="flex items-start justify-between gap-3 pb-3.5 border-b border-black dark:border-neutral-700 mb-4">
                <div class="min-w-0">
                    <div class="flex items-center gap-2 mb-1">
                        <x-badge variant="mint">PREVIEW FOTO HD</x-badge>
                        <span id="preview-photo-counter" class="font-mono text-[11px] text-neutral-500">1 / 1</span>
                    </div>
                    <h3 id="preview-photo-title" class="font-sans font-medium text-base text-black dark:text-white truncate"></h3>
                    <p id="preview-photo-subtitle" class="font-mono text-[11px] text-neutral-500 mt-0.5"></p>
                </div>
                <button type="button" onclick="closeSessionPhotoPreview()" class="w-8 h-8 rounded-full border border-black dark:border-neutral-600 flex items-center justify-center text-base hover:bg-black hover:text-white transition cursor-pointer shrink-0" aria-label="Tutup preview">&times;</button>
            </div>

            <div class="border border-black dark:border-neutral-700 bg-neutral-100 dark:bg-black p-3 flex items-center justify-center min-h-[260px] mb-4">
                <img id="preview-photo-img" src="" alt="Preview Foto Sesi" class="max-h-[56vh] w-auto max-w-full object-contain" />
            </div>

            <div class="flex flex-col sm:flex-row items-stretch sm:items-center justify-between gap-2.5">
                <div id="preview-photo-nav" class="flex items-center gap-2 flex-wrap">
                    <button type="button" onclick="stepSessionPhotoPreview(-1)" class="px-3 py-2 text-xs font-mono border border-black bg-white hover:bg-neutral-100 text-black transition cursor-pointer">&larr; Prev</button>
                    <button type="button" onclick="stepSessionPhotoPreview(1)" class="px-3 py-2 text-xs font-mono border border-black bg-white hover:bg-neutral-100 text-black transition cursor-pointer">Next &rarr;</button>
                    <button type="button" id="preview-anim-play-btn" onclick="toggleDashboardPreviewAnimation()" class="px-3 py-2 text-xs font-mono font-bold border border-black bg-[#cdffea] hover:bg-emerald-300 text-black transition cursor-pointer inline-flex items-center gap-1">
                        <span id="preview-anim-play-icon">&#9654;</span>
                        <span id="preview-anim-play-text">Play</span>
                    </button>
                </div>
                <div class="flex items-center gap-2 flex-wrap sm:ml-auto">
                    <x-button variant="secondary" type="button" onclick="closeSessionPhotoPreview()">Tutup</x-button>
                    <button type="button" id="preview-anim-download-btn" onclick="downloadDashboardPreviewAnimation()" class="px-3 py-2 text-xs font-mono font-bold border border-black bg-neutral-900 hover:bg-black text-white transition cursor-pointer inline-flex items-center gap-1.5 whitespace-nowrap">
                        <span>&#8681;</span>
                        <span id="preview-anim-dl-text">Download Animasi</span>
                    </button>
                    <a id="preview-photo-download" href="#" download class="btn btn-primary btn-md inline-flex items-center justify-center gap-1.5 whitespace-nowrap">
                        <span>Download Foto</span>
                        <span>&darr;</span>
                    </a>
                </div>
            </div>
        </div>
    </div>

    @include('partials.animation-exporter')

    <script>
        let previewPhotosList = [];
        let previewPhotoIdx = 0;
        let previewSessionTitle = '';
        let previewSessionCode = '';
        let previewAnimTimer = null;

        function stopDashboardPreviewAnimation() {
            if (previewAnimTimer) {
                clearInterval(previewAnimTimer);
                previewAnimTimer = null;
            }
            const btn = document.getElementById('preview-anim-play-btn');
            const icon = document.getElementById('preview-anim-play-icon');
            const txt = document.getElementById('preview-anim-play-text');
            if (btn) {
                btn.classList.remove('bg-rose-500', 'text-white', 'hover:bg-rose-600');
                btn.classList.add('bg-[#cdffea]', 'text-black', 'hover:bg-emerald-300');
            }
            if (icon) icon.innerHTML = '&#9654;';
            if (txt) txt.textContent = 'Play';
        }

        function toggleDashboardPreviewAnimation() {
            if (previewAnimTimer) {
                stopDashboardPreviewAnimation();
                return;
            }
            if (!previewPhotosList.length) return;

            const btn = document.getElementById('preview-anim-play-btn');
            const icon = document.getElementById('preview-anim-play-icon');
            const txt = document.getElementById('preview-anim-play-text');
            if (btn) {
                btn.classList.remove('bg-[#cdffea]', 'text-black', 'hover:bg-emerald-300');
                btn.classList.add('bg-rose-500', 'text-white', 'hover:bg-rose-600');
            }
            if (icon) icon.innerHTML = '&#9632;';
            if (txt) txt.textContent = 'Stop';

            previewAnimTimer = setInterval(() => {
                if (previewPhotosList.length <= 1) {
                    stopDashboardPreviewAnimation();
                    return;
                }
                previewPhotoIdx = (previewPhotoIdx + 1) % previewPhotosList.length;
                renderSessionPhotoPreview();
            }, 200);
        }

        async function downloadDashboardPreviewAnimation() {
            if (!previewPhotosList.length) return;
            const btn = document.getElementById('preview-anim-download-btn');
            const txt = document.getElementById('preview-anim-dl-text');
            if (btn) btn.disabled = true;
            if (txt) txt.textContent = 'Merender 0%';

            try {
                const urls = previewPhotosList.map((p) => p.url);
                await window.SeframeAnimator.exportVideo(urls, {
                    filename: `SEFRAME-ANIMASI-${previewSessionCode || 'SESI'}-${Date.now()}`,
                    holdMs: 200,
                    fadeMs: 45,
                    cycles: 4,
                    boomerang: true,
                    maxDim: 900,
                    onProgress: (pct) => {
                        if (txt) txt.textContent = `Merender ${pct}%`;
                    }
                });
                if (typeof showToast === 'function') {
                    showToast('🎬 Animasi foto sesi berhasil diunduh!', 'success');
                }
            } catch (err) {
                if (typeof showToast === 'function') {
                    showToast(err?.message || 'Gagal merender animasi video.', 'error');
                } else {
                    alert(err?.message || 'Gagal merender animasi video.');
                }
            } finally {
                if (btn) btn.disabled = false;
                if (txt) txt.textContent = 'Download Animasi';
            }
        }

        function openSessionPhotoPreview(triggerEl, startIdx = 0) {
            stopDashboardPreviewAnimation();
            try {
                previewPhotosList = JSON.parse(triggerEl.dataset.photos || '[]');
            } catch (e) {
                previewPhotosList = [];
            }
            if (!previewPhotosList.length) return;

            previewSessionTitle = triggerEl.dataset.sessionTitle || 'Sesi Foto';
            previewSessionCode = triggerEl.dataset.sessionCode || '';
            previewPhotoIdx = Math.max(0, Math.min(previewPhotosList.length - 1, startIdx));
            renderSessionPhotoPreview();

            const modal = document.getElementById('modal-session-photo-preview');
            if (modal) {
                modal.classList.remove('hidden');
                modal.classList.add('flex');
            }
        }

        function renderSessionPhotoPreview() {
            const item = previewPhotosList[previewPhotoIdx];
            if (!item) return;

            const img = document.getElementById('preview-photo-img');
            const title = document.getElementById('preview-photo-title');
            const subtitle = document.getElementById('preview-photo-subtitle');
            const counter = document.getElementById('preview-photo-counter');
            const dl = document.getElementById('preview-photo-download');
            const nav = document.getElementById('preview-photo-nav');

            if (img) img.src = item.url;
            if (title) title.textContent = previewSessionTitle;
            if (subtitle) subtitle.textContent = `${item.label}${previewSessionCode ? ' • #' + previewSessionCode : ''}`;
            if (counter) counter.textContent = `${previewPhotoIdx + 1} / ${previewPhotosList.length}`;
            if (dl) {
                dl.href = item.url;
                dl.setAttribute('download', item.filename || 'SEFRAME-PHOTO.png');
            }
            if (nav) {
                nav.classList.toggle('hidden', previewPhotosList.length <= 1);
            }
        }

        function stepSessionPhotoPreview(dir) {
            stopDashboardPreviewAnimation();
            if (previewPhotosList.length <= 1) return;
            previewPhotoIdx = (previewPhotoIdx + dir + previewPhotosList.length) % previewPhotosList.length;
            renderSessionPhotoPreview();
        }

        function closeSessionPhotoPreview() {
            stopDashboardPreviewAnimation();
            const modal = document.getElementById('modal-session-photo-preview');
            if (modal) {
                modal.classList.add('hidden');
                modal.classList.remove('flex');
            }
            const img = document.getElementById('preview-photo-img');
            if (img) img.src = '';
        }

        document.addEventListener('keydown', (e) => {
            const modal = document.getElementById('modal-session-photo-preview');
            if (!modal || modal.classList.contains('hidden')) return;
            if (e.key === 'Escape') closeSessionPhotoPreview();
            if (e.key === 'ArrowLeft') stepSessionPhotoPreview(-1);
            if (e.key === 'ArrowRight') stepSessionPhotoPreview(1);
        });

        function updateDashboardModalTokenState(unlockCost, frameTitle = null) {
            const titleEl = document.getElementById('dashboard-modal-session-title');
            const costEl = document.getElementById('dashboard-modal-token-cost');
            const boxEl = document.getElementById('dashboard-modal-token-box');
            const topupLink = document.getElementById('dashboard-modal-topup-link');
            const submitBtn = document.getElementById('dashboard-modal-submit-btn');
            const userBalance = {{ (int) ($wallet->token_balance ?? 0) }};
            const requiredTokens = Math.max(1, parseInt(unlockCost, 10) || 1);
            const enough = userBalance >= requiredTokens;

            if (titleEl && frameTitle) {
                titleEl.value = 'Sesi ' + frameTitle + ' #' + Math.floor(100 + Math.random() * 900);
            }
            if (costEl) costEl.textContent = requiredTokens;
            if (topupLink) topupLink.classList.toggle('hidden', enough);
            if (boxEl) {
                boxEl.className = 'mb-4 p-3 border text-[11px] font-mono flex items-center justify-between gap-2 '
                    + (enough ? 'border-black bg-neutral-50' : 'border-rose-500 bg-rose-50 text-rose-900');
            }
            if (submitBtn) {
                submitBtn.disabled = !enough;
                submitBtn.classList.toggle('opacity-50', !enough);
                submitBtn.classList.toggle('cursor-not-allowed', !enough);
            }
        }

        function filterDashboardModalFrames(slotValue = 'all', preferredFrameId = null) {
            const pills = document.querySelectorAll('#dashboard-modal-slot-pills button[data-slot]');
            pills.forEach((btn) => {
                const isSelected = btn.getAttribute('data-slot') === String(slotValue);
                btn.className = isSelected
                    ? 'px-2.5 py-1 text-[11px] font-mono font-bold border border-black bg-black text-white transition cursor-pointer'
                    : 'px-2.5 py-1 text-[11px] font-mono font-bold border border-black bg-white text-black hover:bg-neutral-100 transition cursor-pointer';
            });

            const picker = document.getElementById('dashboard-modal-frame-picker');
            if (!picker) return;

            let firstVisibleVal = null;
            let preferredVisible = false;
            Array.from(picker.options).forEach((opt) => {
                const match = slotValue === 'all' || opt.getAttribute('data-slot') === String(slotValue);
                opt.hidden = !match;
                opt.disabled = !match;
                if (match && firstVisibleVal === null) {
                    firstVisibleVal = opt.value;
                }
                if (match && preferredFrameId && opt.value === String(preferredFrameId)) {
                    preferredVisible = true;
                }
            });

            const nextVal = preferredVisible ? String(preferredFrameId) : firstVisibleVal;
            if (nextVal !== null) {
                picker.value = nextVal;
                onDashboardModalFrameSelected(nextVal);
            }
        }

        function onDashboardModalFrameSelected(frameId) {
            const hiddenId = document.getElementById('dashboard-modal-frame-id');
            const picker = document.getElementById('dashboard-modal-frame-picker');
            if (hiddenId && frameId) {
                hiddenId.value = String(frameId);
            }
            if (picker) {
                const opt = Array.from(picker.options).find((o) => o.value === String(frameId));
                if (opt) {
                    updateDashboardModalTokenState(opt.getAttribute('data-cost') || 1, opt.getAttribute('data-title') || null);
                }
            }
        }

        function openCreateSessionModal(frameId = null, frameTitle = null, unlockCost = 1) {
            const modal = document.getElementById('modal-create-session');
            const hiddenId = document.getElementById('dashboard-modal-frame-id');
            const picker = document.getElementById('dashboard-modal-frame-picker');

            if (picker && frameId) {
                const targetOpt = Array.from(picker.options).find((o) => o.value === String(frameId));
                const slotVal = targetOpt ? targetOpt.getAttribute('data-slot') : 'all';
                filterDashboardModalFrames(slotVal || 'all', frameId);
            } else {
                filterDashboardModalFrames('all', frameId);
            }

            if (hiddenId && frameId) {
                hiddenId.value = String(frameId);
            }
            updateDashboardModalTokenState(unlockCost, frameTitle);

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

        function revealMoreDashboardFrames() {
            document.querySelectorAll('.dashboard-extra-frame').forEach((card) => {
                card.classList.remove('hidden');
            });
            const showMoreBtn = document.getElementById('dashboardShowMoreBtn');
            const allLink = document.getElementById('dashboardAllFramesLink');
            if (showMoreBtn) showMoreBtn.classList.add('hidden');
            if (allLink) allLink.classList.remove('hidden');
        }
    </script>
</div>
@endsection