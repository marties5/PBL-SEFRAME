@extends('layouts.app')
@section('title', 'Bilik Photobooth Live - ' . $session->title)

@section('content')
<div class="space-y-6">
    <!-- Top Bar: Breadcrumb, Room Status, Room Code & Actions -->
    <div class="border border-black bg-white p-4 sm:p-5 shadow-[3px_3px_0px_0px_rgba(0,0,0,1)]">
        <div class="flex flex-col lg:flex-row justify-between items-start lg:items-center gap-4">
            <div class="flex items-center gap-2.5 flex-wrap">
                <a href="{{ auth()->check() ? route('user.dashboard') : route('home') }}" class="font-mono text-xs text-neutral-600 hover:text-black transition flex items-center gap-1">
                    &larr; {{ auth()->check() ? 'Dashboard' : 'Beranda' }}
                </a>
                <span class="text-neutral-300">&bull;</span>
                <span class="inline-flex items-center gap-1.5 px-2.5 py-0.5 border border-black bg-[#cdffea] text-black text-xs font-mono font-bold shadow-[1px_1px_0px_#000]">
                    <span class="w-2 h-2 rounded-full bg-emerald-500 animate-pulse"></span>
                    BILIK LIVE AKTIF
                </span>
                <h1 class="text-lg sm:text-xl font-medium text-black font-sans truncate max-w-xs sm:max-w-md" title="{{ $session->title }}">
                    {{ $session->title }}
                </h1>
            </div>

            <!-- Kode Ruangan & Tautan Undangan -->
            <div class="flex items-center gap-2 flex-wrap w-full lg:w-auto justify-start lg:justify-end">
                <div class="flex items-center border border-black bg-neutral-50 px-3 py-1.5 shadow-[1px_1px_0px_#000]">
                    <span class="font-mono text-[10px] text-neutral-500 uppercase mr-2">KODE BILIK:</span>
                    <span class="font-mono font-bold text-sm tracking-wider text-black select-all" id="roomCodeText">{{ $session->session_code }}</span>
                    <button type="button" onclick="copyRoomCode()" class="ml-2.5 text-neutral-500 hover:text-black transition" title="Salin Kode Bilik">
                        <svg class="w-3.5 h-3.5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                            <rect x="9" y="9" width="13" height="13" rx="2" ry="2"></rect>
                            <path d="M5 15H4a2 2 0 0 1-2-2V4a2 2 0 0 1 2-2h9a2 2 0 0 1 2 2v1"></path>
                        </svg>
                    </button>
                </div>

                <x-button variant="secondary" size="sm" type="button" class="h-9 text-xs gap-1.5" onclick="copyInviteLink()">
                    <svg class="w-3.5 h-3.5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                        <path d="M10 13a5 5 0 0 0 7.54.54l3-3a5 5 0 0 0-7.07-7.07l-1.72 1.71"></path>
                        <path d="M14 11a5 5 0 0 0-7.54-.54l-3 3a5 5 0 0 0 7.07 7.07l1.71-1.71"></path>
                    </svg>
                    <span id="copyLinkBtnText">Bagikan Tautan</span>
                </x-button>

                <x-button size="sm" type="button" class="h-9 text-xs gap-1.5" onclick="downloadCompositeImage()">
                    <svg class="w-3.5 h-3.5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                        <path d="M21 15v4a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2v-4"></path>
                        <polyline points="7 10 12 15 17 10"></polyline>
                        <line x1="12" y1="15" x2="12" y2="3"></line>
                    </svg>
                    <span>Unduh Strip (.PNG)</span>
                </x-button>
            </div>
        </div>
    </div>

    <!-- Toast Notification Popup -->
    <div id="toastAlert" class="fixed top-5 right-5 z-50 hidden items-center gap-2 bg-black text-white px-4 py-2.5 text-xs font-mono shadow-[4px_4px_0px_#000] border border-white animate-modal-in">
        <span class="w-2 h-2 rounded-full bg-emerald-400"></span>
        <span id="toastMessage">Tautan berhasil disalin ke clipboard!</span>
    </div>

    <!-- Main Workspace Bilik: Split 12 Kolom -->
    <div class="grid grid-cols-1 lg:grid-cols-12 gap-6 items-start">
        <!-- Kolom Kiri: Live Bilik Kamera & Kanvas Strip (7 Kolom) -->
        <div class="lg:col-span-7 space-y-6">
            <!-- Mode Switcher Tabs -->
            <div class="border border-black bg-white p-3 flex items-center justify-between gap-2 shadow-[2px_2px_0px_0px_rgba(0,0,0,1)]">
                <div class="flex items-center gap-2">
                    <button type="button" id="tabBtnCameras" onclick="switchBoothView('cameras')" class="px-3 py-1.5 text-xs font-mono font-bold border border-black bg-black text-white shadow-[1px_1px_0px_#000] transition inline-flex items-center gap-1.5">
                        <svg class="w-3.5 h-3.5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                            <path d="M23 19a2 2 0 0 1-2 2H3a2 2 0 0 1-2-2V8a2 2 0 0 1 2-2h4l2-3h6l2 3h4a2 2 0 0 1 2 2z"/>
                            <circle cx="12" cy="13" r="4"/>
                        </svg>
                        <span>Kamera Bilik (WebRTC)</span>
                    </button>
                    <button type="button" id="tabBtnCanvas" onclick="switchBoothView('canvas')" class="px-3 py-1.5 text-xs font-mono border border-neutral-300 bg-white text-neutral-700 hover:border-black hover:text-black transition inline-flex items-center gap-1.5">
                        <svg class="w-3.5 h-3.5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                            <rect x="3" y="3" width="18" height="18" rx="2" ry="2"/>
                            <circle cx="8.5" cy="8.5" r="1.5"/>
                            <polyline points="21 15 16 10 5 21"/>
                        </svg>
                        <span>Live Strip Canvas</span>
                    </button>
                    <button type="button" id="tabBtnSplit" onclick="switchBoothView('split')" class="px-3 py-1.5 text-xs font-mono border border-neutral-300 bg-white text-neutral-700 hover:border-black hover:text-black transition hidden sm:inline-flex items-center gap-1.5">
                        <svg class="w-3.5 h-3.5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                            <rect x="3" y="3" width="18" height="18" rx="2" ry="2"/>
                            <line x1="12" y1="3" x2="12" y2="21"/>
                        </svg>
                        <span>Split Berdampingan</span>
                    </button>
                </div>

                <div class="text-[11px] font-mono text-neutral-500 hidden sm:block">
                    Frame: <strong class="text-black">{{ $frame->aspect_ratio }}</strong> ({{ $frame->slot_count }} Slot)
                </div>
            </div>

            <!-- View 1: Kamera Bilik (Dual Stream LDR) -->
            <div id="boothCamerasView" class="border border-black bg-white p-4 sm:p-5 shadow-[3px_3px_0px_0px_rgba(0,0,0,1)] space-y-4">
                <div class="flex items-center justify-between pb-3 border-b border-neutral-200">
                    <div class="flex items-center gap-2">
                        <span class="w-2 h-2 rounded-full bg-emerald-500"></span>
                        <h2 class="font-sans font-medium text-sm text-black">Bilik Foto Kamera Sinkron</h2>
                    </div>

                    <!-- Tombol Kontrol Kamera Host -->
                    <div class="flex items-center gap-2 text-xs">
                        <button type="button" onclick="toggleLocalCamera()" id="toggleCamBtn" class="px-2.5 py-1 text-[11px] font-mono border border-black bg-white hover:bg-neutral-100 transition">
                            Matikan Kamera
                        </button>
                        <button type="button" onclick="flipLocalCamera()" class="px-2.5 py-1 text-[11px] font-mono border border-black bg-white hover:bg-neutral-100 transition" title="Cermin / Flip Horizontal">
                            ⇄ Cermin
                        </button>
                    </div>
                </div>

                <!-- Dual Video Stage Grid (Host & Remote Partner) -->
                <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                    <!-- Kamera 1: Host (Anda) -->
                    <div class="relative bg-neutral-900 aspect-[4/3] border border-black overflow-hidden flex flex-col items-center justify-center">
                        <video id="hostVideo" autoplay playsinline muted class="w-full h-full object-cover transform -scale-x-100"></video>
                        
                        <!-- Overlay Identitas Host -->
                        <div class="absolute top-2.5 left-2.5 flex items-center gap-1.5 px-2 py-0.5 bg-black/80 text-white font-mono text-[10px] border border-neutral-700">
                            <span class="w-1.5 h-1.5 rounded-full bg-emerald-400"></span>
                            <span>{{ $session->host->name ?? 'Host' }} (Host)</span>
                        </div>
                        <div class="absolute bottom-2.5 right-2.5 px-2 py-0.5 bg-black/80 text-neutral-300 font-mono text-[9px]">
                            LOKASI: {{ $session->host_city ?? 'Malang' }}
                        </div>

                        <!-- Fallback jika kamera dimatikan / tidak diizinkan -->
                        <div id="hostCamOffState" class="hidden absolute inset-0 bg-neutral-900 flex flex-col items-center justify-center text-neutral-400 p-4 text-center">
                            <svg class="w-10 h-10 mb-2 text-neutral-400" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.75" stroke-linecap="round" stroke-linejoin="round">
                                <line x1="1" y1="1" x2="23" y2="23"/>
                                <path d="M21 21H3a2 2 0 0 1-2-2V8a2 2 0 0 1 2-2h3m3-3h6l2 3h4a2 2 0 0 1 2 2v9.34m-7.72-2.06a4 4 0 1 1-5.56-5.56"/>
                            </svg>
                            <span class="font-mono text-xs text-white">Kamera Dimatikan</span>
                            <button type="button" onclick="startLocalCamera()" class="mt-3 px-3 py-1 bg-white text-black font-mono text-xs border border-black hover:bg-neutral-100">
                                Aktifkan Kamera
                            </button>
                        </div>
                    </div>

                    <!-- Kamera 2: Partner / Remote Guest (Tamu) -->
                    <div class="relative bg-neutral-900 aspect-[4/3] border border-black overflow-hidden flex flex-col items-center justify-center">
                        <!-- Simulated / Remote Stream Container -->
                        <div id="remotePartnerArea" class="w-full h-full flex flex-col items-center justify-center p-6 text-center bg-gradient-to-br from-neutral-900 to-neutral-800 text-white space-y-3">
                            <div class="w-12 h-12 rounded-full border border-neutral-600 bg-neutral-800 flex items-center justify-center text-neutral-300">
                                <svg class="w-6 h-6" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.75" stroke-linecap="round" stroke-linejoin="round">
                                    <path d="M16 21v-2a4 4 0 0 0-4-4H5a4 4 0 0 0-4 4v2"/>
                                    <circle cx="8.5" cy="7" r="4"/>
                                    <line x1="20" y1="8" x2="20" y2="14"/>
                                    <line x1="23" y1="11" x2="17" y2="11"/>
                                </svg>
                            </div>
                            <div>
                                <h3 class="font-sans font-medium text-xs text-neutral-200">
                                    {{ $session->partner_name ?? 'Menunggu Partner Bergabung' }}
                                </h3>
                                <p class="text-[10px] text-neutral-400 font-mono mt-1">
                                    Bagikan kode <span class="text-emerald-400 font-bold">{{ $session->session_code }}</span> ke teman Anda
                                </p>
                            </div>
                            <x-button variant="secondary" size="sm" type="button" class="text-[11px] h-8 bg-neutral-800 text-white border-neutral-600 hover:bg-neutral-700 hover:text-white" onclick="copyInviteLink()">
                                Salin Link Undangan
                            </x-button>
                        </div>

                        <!-- Overlay Identitas Partner -->
                        <div class="absolute top-2.5 left-2.5 flex items-center gap-1.5 px-2 py-0.5 bg-black/80 text-white font-mono text-[10px] border border-neutral-700">
                            <span class="w-1.5 h-1.5 rounded-full bg-amber-400 animate-pulse"></span>
                            <span>Partner Bilik LDR</span>
                        </div>
                        <div class="absolute bottom-2.5 right-2.5 px-2 py-0.5 bg-black/80 text-neutral-300 font-mono text-[9px]">
                            LOKASI: {{ $session->partner_city ?? 'Bandung' }}
                        </div>
                    </div>
                </div>

                <!-- Shutter & Countdown Station -->
                <div class="p-4 bg-neutral-50 border border-black flex flex-col sm:flex-row items-center justify-between gap-4">
                    <div class="flex items-center gap-2">
                        <span class="font-mono text-xs uppercase font-semibold text-neutral-700">Target Jepret:</span>
                        <div class="flex items-center gap-1" id="slotPickerChips">
                            @for ($s = 1; $s <= ($frame->slot_count ?: 2); $s++)
                                <button 
                                    type="button" 
                                    onclick="setActiveSlot({{ $s }})" 
                                    id="slotChip-{{ $s }}" 
                                    class="px-2.5 py-1 text-xs font-mono border transition {{ $s === 1 ? 'border-black bg-black text-white font-bold' : 'border-neutral-300 bg-white text-neutral-700 hover:border-black' }}"
                                >
                                    Slot {{ $s }}
                                </button>
                            @endfor
                        </div>
                    </div>

                    <!-- Tombol Jepret Utama -->
                    <div class="flex items-center gap-2 w-full sm:w-auto">
                        <x-button size="lg" type="button" id="shutterBtn" onclick="triggerCountdownAndCapture()" class="w-full sm:w-auto h-12 px-6 text-sm font-bold gap-2 justify-center shadow-[3px_3px_0px_#000]">
                            <svg class="w-5 h-5 text-emerald-400" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                                <circle cx="12" cy="12" r="3"></circle>
                                <path d="M23 19a2 2 0 0 1-2 2H3a2 2 0 0 1-2-2V8a2 2 0 0 1 2-2h4l2-3h6l2 3h4a2 2 0 0 1 2 2z"></path>
                            </svg>
                            <span>JEPRET FOTO (3s)</span>
                        </x-button>
                    </div>
                </div>
            </div>

            <!-- View 2: Live Kanvas Strip Hasil Render (HTML5 Compositor) -->
            <div id="boothCanvasView" class="border border-black bg-white p-5 shadow-[3px_3px_0px_0px_rgba(0,0,0,1)] space-y-4">
                <div class="flex items-center justify-between pb-3 border-b border-neutral-200">
                    <div class="flex items-center gap-2">
                        <span class="w-2 h-2 rounded-full bg-teal-500"></span>
                        <h2 class="font-sans font-medium text-sm text-black">Hasil Render Strip Photobooth</h2>
                    </div>

                    <div class="flex items-center gap-2 text-xs font-mono">
                        <span id="canvasStatusText" class="text-neutral-500">Live 2-Layer Render</span>
                        <button type="button" onclick="renderComposite()" class="px-2.5 py-1 text-[11px] border border-black bg-white hover:bg-neutral-100">
                            Re-Render
                        </button>
                    </div>
                </div>

                <!-- Canvas Display Box -->
                <div class="bg-neutral-100 p-6 border border-black flex flex-col items-center justify-center overflow-x-auto min-h-[460px] relative" style="background-image: radial-gradient(#d4d4d4 1px, transparent 1px); background-size: 14px 14px;">
                    <!-- Screen Flash Animation Overlay -->
                    <div id="screenFlash" class="pointer-events-none absolute inset-0 bg-white opacity-0 transition-opacity duration-150 z-40"></div>

                    <!-- Big Countdown Display Overlay -->
                    <div id="countdownOverlay" class="pointer-events-none absolute inset-0 z-50 flex items-center justify-center hidden bg-black/40 backdrop-blur-xs">
                        <span id="countdownNumber" class="text-8xl sm:text-9xl font-mono font-bold text-white drop-shadow-[4px_4px_0px_#000] animate-bounce">
                            3
                        </span>
                    </div>

                    <!-- Kanvas HTML5 Utama -->
                    <canvas 
                        id="compositorCanvas" 
                        width="{{ $frame->layout_config['canvas']['width'] ?? 800 }}" 
                        height="{{ $frame->layout_config['canvas']['height'] ?? 1200 }}"
                        class="max-w-full h-auto max-h-[550px] border border-black bg-white select-none shadow-[3px_3px_0px_#000]"
                    ></canvas>
                </div>
            </div>
        </div>

        <!-- Kolom Kanan: Slot Manager, Filter, Simpan & Detail Frame (5 Kolom) -->
        <div class="lg:col-span-5 space-y-6">
            <!-- Slot Snapshot Manager -->
            <div class="border border-black bg-white p-5 shadow-[3px_3px_0px_0px_rgba(0,0,0,1)] space-y-4">
                <div class="flex items-center justify-between pb-3 border-b border-black">
                    <div>
                        <h2 class="font-sans font-medium text-sm text-black">Slot Foto Terisi</h2>
                        <p class="text-[11px] text-neutral-500 font-light">Kelola snapshot foto yang dipasang ke bingkai</p>
                    </div>
                    <span class="font-mono text-xs px-2 py-0.5 border border-black bg-neutral-50" id="slotFilledCount">
                        0 / {{ $frame->slot_count ?: 2 }} Terisi
                    </span>
                </div>

                <!-- Daftar Slot Cards -->
                <div class="space-y-2.5" id="slotCardsContainer">
                    @php
                        $slotsConfig = $frame->layout_config['slots'] ?? [];
                        $totalSlots = max($frame->slot_count ?: 2, count($slotsConfig));
                    @endphp

                    @for ($i = 1; $i <= $totalSlots; $i++)
                        @php
                            $slotConf = $slotsConfig[$i - 1] ?? null;
                            $label = $slotConf['label'] ?? "Slot {$i}";
                        @endphp
                        <div id="slotRow-{{ $i }}" class="p-3 border border-neutral-300 bg-neutral-50 flex items-center justify-between gap-3 transition">
                            <div class="flex items-center gap-3">
                                <!-- Thumbnail Preview Slot -->
                                <div class="w-12 h-12 border border-black bg-white flex items-center justify-center flex-shrink-0 overflow-hidden relative">
                                    <img id="slotThumb-{{ $i }}" src="" alt="Slot {{ $i }}" class="w-full h-full object-cover hidden" />
                                    <span id="slotEmptyIcon-{{ $i }}" class="text-xs text-neutral-400 font-mono">#{{ $i }}</span>
                                </div>
                                <div class="overflow-hidden">
                                    <div class="flex items-center gap-1.5">
                                        <h4 class="font-medium text-xs text-black truncate">{{ $label }}</h4>
                                        <span id="slotStatusBadge-{{ $i }}" class="text-[9px] font-mono px-1.5 py-0.2 bg-neutral-200 text-neutral-600">
                                            KOSONG
                                        </span>
                                    </div>
                                    <p class="text-[10px] text-neutral-500 font-mono mt-0.5">
                                        {{ $slotConf['width'] ?? 300 }} &times; {{ $slotConf['height'] ?? 300 }} px
                                    </p>
                                </div>
                            </div>

                            <div class="flex items-center gap-1.5 flex-shrink-0">
                                <button type="button" onclick="setActiveSlot({{ $i }})" class="px-2 py-1 text-[11px] font-mono border border-black bg-white hover:bg-neutral-100 transition" title="Pilih slot ini untuk dijepret">
                                    Pilih
                                </button>
                                <label class="px-2 py-1 text-[11px] font-mono border border-neutral-400 bg-white hover:border-black cursor-pointer inline-flex items-center" title="Unggah foto dari perangkat">
                                    <svg class="w-3.5 h-3.5 text-neutral-700" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.75" stroke-linecap="round" stroke-linejoin="round">
                                        <path d="M21 15v4a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2v-4"/>
                                        <polyline points="17 8 12 3 7 8"/>
                                        <line x1="12" y1="3" x2="12" y2="15"/>
                                    </svg>
                                    <input type="file" accept="image/*" class="hidden" onchange="uploadPhotoToSlot(event, {{ $i }})">
                                </label>
                                <button type="button" onclick="clearSlotPhoto({{ $i }})" class="px-2 py-1 text-[11px] font-mono text-neutral-400 hover:text-rose-600 hover:border-rose-600 border border-transparent transition" title="Hapus foto slot ini">
                                    &times;
                                </button>
                            </div>
                        </div>
                    @endfor
                </div>

                <!-- Tombol Aksi Simpan & Unduh -->
                <div class="pt-3 border-t border-neutral-200 space-y-2">
                    <x-button class="w-full justify-center text-xs h-11 gap-2 font-medium" type="button" onclick="saveCompositeToDatabase()">
                        <svg class="w-4 h-4 text-emerald-400" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                            <path d="M19 21H5a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2h11l5 5v11a2 2 0 0 1-2 2z"></path>
                            <polyline points="17 21 17 13 7 13 7 21"></polyline>
                            <polyline points="7 3 7 8 15 8"></polyline>
                        </svg>
                        <span id="saveBtnText">Simpan Strip ke Riwayat Database</span>
                    </x-button>

                    <x-button variant="secondary" class="w-full justify-center text-xs h-10 gap-2" type="button" onclick="downloadCompositeImage()">
                        <svg class="w-3.5 h-3.5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                            <path d="M21 15v4a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2v-4"></path>
                            <polyline points="7 10 12 15 17 10"></polyline>
                            <line x1="12" y1="15" x2="12" y2="3"></line>
                        </svg>
                        <span>Unduh Hasil Strip (.PNG)</span>
                    </x-button>
                </div>
            </div>

            <!-- Panel Filter Presets & Kontrol Z-Index -->
            <div class="border border-black bg-white p-5 shadow-[3px_3px_0px_0px_rgba(0,0,0,1)] space-y-4">
                <div class="pb-2 border-b border-neutral-200">
                    <h3 class="font-sans font-medium text-xs uppercase tracking-wider text-black">Preset Filter Warna Foto</h3>
                    <p class="text-[11px] text-neutral-500 font-light mt-0.5">Filter diterapkan langsung pada foto snapshot saat dijepret</p>
                </div>

                <div class="grid grid-cols-2 sm:grid-cols-4 gap-2">
                    <button type="button" onclick="setPhotoFilter('normal')" id="filterBtn-normal" class="p-2 border border-black bg-black text-white text-[11px] font-mono font-bold text-center transition">
                        Natural
                    </button>
                    <button type="button" onclick="setPhotoFilter('grayscale')" id="filterBtn-grayscale" class="p-2 border border-neutral-300 bg-white text-black text-[11px] font-mono text-center hover:border-black transition">
                        B&amp;W Studio
                    </button>
                    <button type="button" onclick="setPhotoFilter('vintage')" id="filterBtn-vintage" class="p-2 border border-neutral-300 bg-white text-black text-[11px] font-mono text-center hover:border-black transition">
                        Retro 90s
                    </button>
                    <button type="button" onclick="setPhotoFilter('sepia')" id="filterBtn-sepia" class="p-2 border border-neutral-300 bg-white text-black text-[11px] font-mono text-center hover:border-black transition">
                        Sepia Warm
                    </button>
                </div>

                <!-- Kontrol Susunan Z-Index -->
                <div class="pt-3 border-t border-neutral-200">
                    <div class="flex items-center justify-between mb-2">
                        <span class="font-mono text-[10px] text-neutral-500 uppercase font-semibold">Susunan Lapisan Kanvas:</span>
                        <span class="font-mono text-[10px] text-black" id="activeLayerText">Foto di atas Frame</span>
                    </div>
                    <div class="flex gap-2">
                        <button type="button" onclick="setLayerZIndex('photo_on_top')" id="layerBtnPhotoTop" class="flex-1 py-1.5 text-[11px] font-mono border border-black bg-black text-white font-bold transition">
                            Foto Di Atas
                        </button>
                        <button type="button" onclick="setLayerZIndex('frame_on_top')" id="layerBtnFrameTop" class="flex-1 py-1.5 text-[11px] font-mono border border-neutral-300 bg-white text-neutral-700 hover:border-black transition">
                            Frame Di Atas (Overlay)
                        </button>
                    </div>
                </div>
            </div>

            <!-- Detail Frame Bingkai Terpilih -->
            <div class="border border-black bg-white p-5 shadow-[3px_3px_0px_0px_rgba(0,0,0,1)] space-y-3 text-xs">
                <div class="flex items-center justify-between pb-2 border-b border-neutral-200">
                    <span class="font-mono text-[10px] text-neutral-500 uppercase font-bold">INFO TEMPLATE BINGKAI</span>
                    <a href="{{ route('frames.index') }}" class="font-mono text-[10px] text-neutral-600 hover:text-black underline">
                        Ganti Frame &rarr;
                    </a>
                </div>

                <div class="flex items-center gap-3">
                    <img src="{{ $frame->overlay_url }}" alt="{{ $frame->title }}" class="w-12 h-16 object-contain border border-black bg-neutral-100 flex-shrink-0" onerror="this.src='{{ asset('storage/frames/seframe-duo-strip.png') }}'" />
                    <div class="overflow-hidden">
                        <h4 class="font-medium text-sm text-black truncate">{{ $frame->title }}</h4>
                        <p class="text-[11px] text-neutral-500 font-mono mt-0.5">
                            Kreator: {{ $frame->creator->name ?? 'Studio Creator' }}
                        </p>
                        <div class="flex items-center gap-1.5 mt-1.5">
                            <span class="px-1.5 py-0.5 border border-black bg-white text-[9px] font-mono">{{ $frame->aspect_ratio }}</span>
                            <span class="px-1.5 py-0.5 border border-black bg-black text-white text-[9px] font-mono">{{ $frame->slot_count }} Slot</span>
                            @if ($frame->isFree())
                                <x-badge variant="mint" class="text-[9px]">GRATIS</x-badge>
                            @else
                                <span class="px-1.5 py-0.5 border border-amber-400 bg-amber-50 text-amber-900 text-[9px] font-mono font-bold">{{ $frame->price_points }} P</span>
                            @endif
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

<script>
    // --- Data Konfigurasi Sesi & Frame ---
    const sessionUuid = "{{ $session->uuid }}";
    const sessionCode = "{{ $session->session_code }}";
    const frameOverlayUrl = "{{ $frame->overlay_url }}";
    const layoutConfig = @json($frame->layout_config ?? ['canvas' => ['width' => 800, 'height' => 1200], 'slots' => []]);
    const totalSlotCount = {{ $frame->slot_count ?: 2 }};

    // State Bilik Foto
    let activeSlotIndex = 1;
    let localStream = null;
    let isCameraRunning = false;
    let isMirrored = true;
    let layerZIndex = 'photo_on_top';
    let currentFilter = 'normal';
    let slotPhotos = {}; // { 1: Image, 2: Image, ... }
    let frameOverlayImage = null;

    const canvas = document.getElementById('compositorCanvas');
    const ctx = canvas.getContext('2d');
    const hostVideo = document.getElementById('hostVideo');

    // Inisialisasi Kanvas & Frame
    window.addEventListener('DOMContentLoaded', () => {
        loadFrameOverlay();
        startLocalCamera();
        renderComposite();
    });

    // 1. Muat Gambar Bingkai PNG
    function loadFrameOverlay() {
        frameOverlayImage = new Image();
        frameOverlayImage.crossOrigin = 'anonymous';
        frameOverlayImage.onload = () => {
            renderComposite();
        };
        frameOverlayImage.onerror = () => {
            frameOverlayImage.src = "{{ asset('storage/frames/seframe-duo-strip.png') }}";
        };
        frameOverlayImage.src = frameOverlayUrl;
    }

    // 2. Kamera WebRTC Host
    async function startLocalCamera() {
        try {
            const constraints = {
                video: {
                    width: { ideal: 1280 },
                    height: { ideal: 720 },
                    facingMode: 'user'
                },
                audio: false
            };
            localStream = await navigator.mediaDevices.getUserMedia(constraints);
            hostVideo.srcObject = localStream;
            isCameraRunning = true;
            document.getElementById('hostCamOffState').classList.add('hidden');
            document.getElementById('toggleCamBtn').textContent = 'Matikan Kamera';
        } catch (err) {
            console.warn('Gagal mengakses kamera:', err);
            isCameraRunning = false;
            document.getElementById('hostCamOffState').classList.remove('hidden');
            document.getElementById('toggleCamBtn').textContent = 'Aktifkan Kamera';
        }
    }

    function toggleLocalCamera() {
        if (isCameraRunning && localStream) {
            localStream.getTracks().forEach(t => t.stop());
            localStream = null;
            isCameraRunning = false;
            document.getElementById('hostCamOffState').classList.remove('hidden');
            document.getElementById('toggleCamBtn').textContent = 'Aktifkan Kamera';
        } else {
            startLocalCamera();
        }
    }

    function flipLocalCamera() {
        isMirrored = !isMirrored;
        hostVideo.style.transform = isMirrored ? 'scaleX(-1)' : 'scaleX(1)';
    }

    // 3. Audio Synth Feedback (Bip Hitung Mundur & Suara Jepret)
    function playBeep(freq = 440, duration = 0.1) {
        try {
            const AudioContext = window.AudioContext || window.webkitAudioContext;
            if (!AudioContext) return;
            const ctxA = new AudioContext();
            const osc = ctxA.createOscillator();
            const gain = ctxA.createGain();
            osc.type = 'sine';
            osc.frequency.value = freq;
            osc.connect(gain);
            gain.connect(ctxA.destination);
            osc.start();
            gain.gain.exponentialRampToValueAtTime(0.00001, ctxA.currentTime + duration);
            setTimeout(() => ctxA.close(), duration * 1000 + 100);
        } catch(e) {}
    }

    function playShutterSound() {
        playBeep(880, 0.15);
    }

    // 4. Trigger Countdown & Capture
    let isCountingDown = false;
    function triggerCountdownAndCapture() {
        if (isCountingDown) return;
        isCountingDown = true;

        const shutterBtn = document.getElementById('shutterBtn');
        shutterBtn.disabled = true;
        shutterBtn.classList.add('opacity-50');

        const countdownOverlay = document.getElementById('countdownOverlay');
        const countdownNumber = document.getElementById('countdownNumber');
        countdownOverlay.classList.remove('hidden');

        let count = 3;
        countdownNumber.textContent = count;
        playBeep(520, 0.1);

        const timer = setInterval(() => {
            count--;
            if (count > 0) {
                countdownNumber.textContent = count;
                playBeep(520, 0.1);
            } else {
                clearInterval(timer);
                countdownOverlay.classList.add('hidden');
                executeFlashAndCapture();
                isCountingDown = false;
                shutterBtn.disabled = false;
                shutterBtn.classList.remove('opacity-50');
            }
        }, 1000);
    }

    function executeFlashAndCapture() {
        // Flash visual
        const flash = document.getElementById('screenFlash');
        flash.style.opacity = '0.9';
        playShutterSound();
        setTimeout(() => { flash.style.opacity = '0'; }, 180);

        // Capture snapshot frame dari video
        captureVideoFrameToSlot(activeSlotIndex);

        // Otomatis pindah ke slot berikutnya jika masih ada slot kosong
        if (activeSlotIndex < totalSlotCount) {
            setActiveSlot(activeSlotIndex + 1);
        }
    }

    // Ambil Snapshot dari Video Element ke Slot Tertentu
    function captureVideoFrameToSlot(slotNum) {
        const offCanvas = document.createElement('canvas');
        const vW = hostVideo.videoWidth || 640;
        const vH = hostVideo.videoHeight || 480;
        offCanvas.width = vW;
        offCanvas.height = vH;
        const offCtx = offCanvas.getContext('2d');

        if (isMirrored) {
            offCtx.translate(vW, 0);
            offCtx.scale(-1, 1);
        }
        offCtx.drawImage(hostVideo, 0, 0, vW, vH);

        const img = new Image();
        img.onload = () => {
            slotPhotos[slotNum] = img;
            updateSlotUI(slotNum, img.src);
            renderComposite();
            showToast(`Foto berhasil diambil untuk Slot ${slotNum}!`);
        };
        img.src = offCanvas.toDataURL('image/png');
    }

    // Unggah foto manual dari perangkat ke slot tertentu
    function uploadPhotoToSlot(event, slotNum) {
        const file = event.target.files[0];
        if (!file) return;

        const reader = new FileReader();
        reader.onload = (e) => {
            const img = new Image();
            img.onload = () => {
                slotPhotos[slotNum] = img;
                updateSlotUI(slotNum, img.src);
                renderComposite();
                showToast(`Foto perangkat dipasang pada Slot ${slotNum}!`);
            };
            img.src = e.target.result;
        };
        reader.readAsDataURL(file);
    }

    // Hapus foto pada slot
    function clearSlotPhoto(slotNum) {
        delete slotPhotos[slotNum];
        updateSlotUI(slotNum, null);
        renderComposite();
    }

    function setActiveSlot(slotNum) {
        activeSlotIndex = slotNum;
        for (let s = 1; s <= totalSlotCount; s++) {
            const chip = document.getElementById(`slotChip-${s}`);
            const row = document.getElementById(`slotRow-${s}`);
            if (chip) {
                if (s === slotNum) {
                    chip.className = 'px-2.5 py-1 text-xs font-mono border border-black bg-black text-white font-bold';
                } else {
                    chip.className = 'px-2.5 py-1 text-xs font-mono border border-neutral-300 bg-white text-neutral-700 hover:border-black';
                }
            }
            if (row) {
                if (s === slotNum) {
                    row.classList.add('border-black', 'bg-white', 'shadow-[2px_2px_0px_#000]');
                    row.classList.remove('bg-neutral-50', 'border-neutral-300');
                } else {
                    row.classList.remove('border-black', 'bg-white', 'shadow-[2px_2px_0px_#000]');
                    row.classList.add('bg-neutral-50', 'border-neutral-300');
                }
            }
        }
    }

    function updateSlotUI(slotNum, imgSrc) {
        const thumb = document.getElementById(`slotThumb-${slotNum}`);
        const emptyIcon = document.getElementById(`slotEmptyIcon-${slotNum}`);
        const badge = document.getElementById(`slotStatusBadge-${slotNum}`);

        if (imgSrc) {
            thumb.src = imgSrc;
            thumb.classList.remove('hidden');
            emptyIcon.classList.add('hidden');
            badge.textContent = 'TERISI';
            badge.className = 'text-[9px] font-mono px-1.5 py-0.2 bg-emerald-100 text-emerald-800 font-bold';
        } else {
            thumb.src = '';
            thumb.classList.add('hidden');
            emptyIcon.classList.remove('hidden');
            badge.textContent = 'KOSONG';
            badge.className = 'text-[9px] font-mono px-1.5 py-0.2 bg-neutral-200 text-neutral-600';
        }

        const filledCount = Object.keys(slotPhotos).length;
        document.getElementById('slotFilledCount').textContent = `${filledCount} / ${totalSlotCount} Terisi`;
    }

    // 5. Engine Render Kanvas Compositor (Slot Photos + Frame Overlay)
    function renderComposite() {
        const cWidth = layoutConfig?.canvas?.width || 800;
        const cHeight = layoutConfig?.canvas?.height || 1200;

        canvas.width = cWidth;
        canvas.height = cHeight;

        // Background Putih
        ctx.fillStyle = layoutConfig?.canvas?.background_color || '#ffffff';
        ctx.fillRect(0, 0, cWidth, cHeight);

        if (layerZIndex === 'photo_on_top') {
            // Z-Index: Frame di bawah, Foto di atas
            drawFrameOverlay(cWidth, cHeight);
            drawSlotPhotos();
        } else {
            // Z-Index: Foto di bawah, Frame di atas (Overlay)
            drawSlotPhotos();
            drawFrameOverlay(cWidth, cHeight);
        }
    }

    function drawFrameOverlay(w, h) {
        if (frameOverlayImage && frameOverlayImage.complete && frameOverlayImage.naturalWidth > 0) {
            ctx.drawImage(frameOverlayImage, 0, 0, w, h);
        }
    }

    function drawSlotPhotos() {
        const slots = layoutConfig?.slots || [];
        slots.forEach((slot, index) => {
            const slotNum = slot.order || (index + 1);
            const photo = slotPhotos[slotNum];

            if (photo && photo.complete && photo.naturalWidth > 0) {
                ctx.save();
                ctx.beginPath();
                ctx.rect(slot.x, slot.y, slot.width, slot.height);
                ctx.clip();

                // Terapkan Filter
                applyFilterToCtx(ctx, currentFilter);

                // Rotasi jika slot memiliki rotasi
                const centerX = slot.x + (slot.width / 2);
                const centerY = slot.y + (slot.height / 2);
                ctx.translate(centerX, centerY);
                if (slot.rotation) {
                    ctx.rotate((slot.rotation * Math.PI) / 180);
                }

                // Render dengan algoritma cover (tanpa distorsi)
                drawImageCover(ctx, photo, -slot.width / 2, -slot.height / 2, slot.width, slot.height);
                ctx.restore();
            } else {
                // Tampilan Placeholder Slot Kosong
                ctx.save();
                ctx.fillStyle = '#f3f4f6';
                ctx.fillRect(slot.x, slot.y, slot.width, slot.height);
                ctx.strokeStyle = '#d1d5db';
                ctx.lineWidth = 2;
                ctx.strokeRect(slot.x, slot.y, slot.width, slot.height);

                ctx.fillStyle = '#9ca3af';
                ctx.font = '14px monospace';
                ctx.textAlign = 'center';
                ctx.fillText(`[ SLOT #${slotNum} ]`, slot.x + (slot.width / 2), slot.y + (slot.height / 2));
                ctx.restore();
            }
        });
    }

    function drawImageCover(context, img, x, y, w, h) {
        const imgRatio = img.naturalWidth / img.naturalHeight;
        const targetRatio = w / h;
        let sX = 0, sY = 0, sW = img.naturalWidth, sH = img.naturalHeight;

        if (imgRatio > targetRatio) {
            sW = img.naturalHeight * targetRatio;
            sX = (img.naturalWidth - sW) / 2;
        } else {
            sH = img.naturalWidth / targetRatio;
            sY = (img.naturalHeight - sH) / 2;
        }

        context.drawImage(img, sX, sY, sW, sH, x, y, w, h);
    }

    function applyFilterToCtx(context, filter) {
        switch (filter) {
            case 'grayscale':
                context.filter = 'grayscale(100%) contrast(110%)';
                break;
            case 'vintage':
                context.filter = 'sepia(40%) contrast(115%) brightness(105%) saturate(120%)';
                break;
            case 'sepia':
                context.filter = 'sepia(80%) hue-rotate(-20deg) contrast(110%)';
                break;
            default:
                context.filter = 'none';
                break;
        }
    }

    function setPhotoFilter(filterName) {
        currentFilter = filterName;
        ['normal', 'grayscale', 'vintage', 'sepia'].forEach(f => {
            const btn = document.getElementById(`filterBtn-${f}`);
            if (btn) {
                if (f === filterName) {
                    btn.className = 'p-2 border border-black bg-black text-white text-[11px] font-mono font-bold text-center';
                } else {
                    btn.className = 'p-2 border border-neutral-300 bg-white text-black text-[11px] font-mono text-center hover:border-black';
                }
            }
        });
        renderComposite();
    }

    function setLayerZIndex(mode) {
        layerZIndex = mode;
        const btnPhoto = document.getElementById('layerBtnPhotoTop');
        const btnFrame = document.getElementById('layerBtnFrameTop');
        const label = document.getElementById('activeLayerText');

        if (mode === 'photo_on_top') {
            btnPhoto.className = 'flex-1 py-1.5 text-[11px] font-mono border border-black bg-black text-white font-bold';
            btnFrame.className = 'flex-1 py-1.5 text-[11px] font-mono border border-neutral-300 bg-white text-neutral-700 hover:border-black';
            label.textContent = 'Foto di atas Frame';
        } else {
            btnPhoto.className = 'flex-1 py-1.5 text-[11px] font-mono border border-neutral-300 bg-white text-neutral-700 hover:border-black';
            btnFrame.className = 'flex-1 py-1.5 text-[11px] font-mono border border-black bg-black text-white font-bold';
            label.textContent = 'Frame di atas Foto (Overlay)';
        }
        renderComposite();
    }

    // 6. View Switcher (Kamera Bilik / Kanvas Strip / Split)
    function switchBoothView(view) {
        const camView = document.getElementById('boothCamerasView');
        const canvasView = document.getElementById('boothCanvasView');
        const btnCam = document.getElementById('tabBtnCameras');
        const btnCanv = document.getElementById('tabBtnCanvas');
        const btnSplit = document.getElementById('tabBtnSplit');

        [btnCam, btnCanv, btnSplit].forEach(b => {
            if (b) b.className = 'px-3 py-1.5 text-xs font-mono border border-neutral-300 bg-white text-neutral-700 hover:border-black hover:text-black transition';
        });

        if (view === 'cameras') {
            camView.classList.remove('hidden');
            canvasView.classList.add('hidden');
            btnCam.className = 'px-3 py-1.5 text-xs font-mono font-bold border border-black bg-black text-white shadow-[1px_1px_0px_#000]';
        } else if (view === 'canvas') {
            camView.classList.add('hidden');
            canvasView.classList.remove('hidden');
            btnCanv.className = 'px-3 py-1.5 text-xs font-mono font-bold border border-black bg-black text-white shadow-[1px_1px_0px_#000]';
            renderComposite();
        } else if (view === 'split') {
            camView.classList.remove('hidden');
            canvasView.classList.remove('hidden');
            btnSplit.className = 'px-3 py-1.5 text-xs font-mono font-bold border border-black bg-black text-white shadow-[1px_1px_0px_#000]';
            renderComposite();
        }
    }

    // 7. Simpan ke Database
    async function saveCompositeToDatabase() {
        const saveBtnText = document.getElementById('saveBtnText');
        saveBtnText.textContent = 'Menyimpan ke Database...';

        try {
            renderComposite();
            const dataUrl = canvas.toDataURL('image/png');

            const response = await fetch("{{ route('user.sessions.photos.store', $session->uuid) }}", {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json',
                    'X-CSRF-TOKEN': '{{ csrf_token() }}'
                },
                body: JSON.stringify({
                    image_data: dataUrl,
                    slot_number: 1,
                    take_number: 1
                })
            });

            const result = await response.json();
            if (result.success) {
                showToast('Strip foto berhasil disimpan ke database bilik!');
            } else {
                showToast('Gagal menyimpan: ' + (result.message || 'Terjadi kesalahan'));
            }
        } catch (err) {
            console.error('Error saat menyimpan:', err);
            showToast('Gagal menghubungi server untuk menyimpan foto.');
        } finally {
            saveBtnText.textContent = 'Simpan Strip ke Riwayat Database';
        }
    }

    // 8. Unduh Strip Foto (.PNG)
    function downloadCompositeImage() {
        renderComposite();
        const link = document.createElement('a');
        link.download = `SEFRAME-STRIP-${sessionCode}-${Date.now()}.png`;
        link.href = canvas.toDataURL('image/png');
        link.click();
        showToast('Mengunduh strip foto...');
    }

    // 9. Salin Kode & Tautan Ruangan
    function copyRoomCode() {
        navigator.clipboard.writeText(sessionCode).then(() => {
            showToast(`Kode bilik ${sessionCode} berhasil disalin!`);
        });
    }

    function copyInviteLink() {
        const inviteUrl = "{{ url('/room/' . $session->session_code) }}";
        navigator.clipboard.writeText(inviteUrl).then(() => {
            const btnText = document.getElementById('copyLinkBtnText');
            btnText.textContent = 'Tautan Disalin!';
            setTimeout(() => { btnText.textContent = 'Bagikan Tautan'; }, 2000);
            showToast('Tautan ruangan bilik berhasil disalin!');
        });
    }

    function showToast(msg) {
        const toast = document.getElementById('toastAlert');
        const text = document.getElementById('toastMessage');
        text.textContent = msg;
        toast.classList.remove('hidden');
        toast.classList.add('flex');
        setTimeout(() => {
            toast.classList.add('hidden');
            toast.classList.remove('flex');
        }, 3000);
    }
</script>
@endsection
