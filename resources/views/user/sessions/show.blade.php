@extends('layouts.app')
@section('title', 'Bilik Photobooth Live - ' . $session->title)
@section('hide_header', '1')

@section('content')
<div class="space-y-6 pb-28">
    <!-- ======================================================================
         1. SESSION HEADER: Breadcrumb, Title, Live Status, Duration & Room Code
         ====================================================================== -->
    <div class="flex flex-col lg:flex-row justify-between items-start lg:items-center gap-4 bg-white dark:bg-[#141416] p-4 sm:p-5 rounded-none border border-black dark:border-[#2e2e33] shadow-sm transition">
        <div class="flex items-center gap-3 flex-wrap">
            <a href="{{ auth()->check() ? route('user.dashboard') : route('home') }}" class="inline-flex items-center gap-1.5 text-xs text-neutral-600 hover:text-black dark:text-neutral-400 dark:hover:text-white transition font-medium">
                <svg class="w-3.5 h-3.5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M19 12H5M12 19l-7-7 7-7"/></svg>
                <span>{{ auth()->check() ? 'Dashboard' : 'Beranda' }}</span>
            </a>
            <span class="text-neutral-300 dark:text-neutral-700">&bull;</span>
            <h1 class="text-lg sm:text-xl font-bold tracking-tight text-neutral-900 dark:text-white truncate max-w-xs sm:max-w-md font-sans" title="{{ $session->title }}">
                {{ $session->title }}
            </h1>

            <!-- Live Status Badge -->
            <span class="inline-flex items-center gap-1.5 px-3 py-1 rounded-full text-xs font-semibold bg-emerald-50 dark:bg-emerald-950/40 text-emerald-800 dark:text-emerald-300 border border-black dark:border-emerald-700 shadow-xs">
                <span class="w-2 h-2 rounded-full bg-emerald-500 animate-pulse"></span>
                BILIK LIVE AKTIF
            </span>

            <!-- Role Badge -->
            @if ($isHost)
                <span class="inline-flex items-center gap-1.5 px-3 py-1 rounded-full text-xs font-semibold bg-amber-50 dark:bg-amber-950/40 text-amber-900 dark:text-amber-300 border border-black dark:border-amber-700">
                    <svg class="w-3.5 h-3.5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><polygon points="12 2 15.09 8.26 22 9.27 17 14.14 18.18 21.02 12 17.77 5.82 21.02 7 14.14 2 9.27 8.91 8.26 12 2"/></svg>
                    HOST (ANDA)
                </span>
            @else
                <span class="inline-flex items-center gap-1.5 px-3 py-1 rounded-full text-xs font-semibold bg-neutral-100 dark:bg-neutral-800 text-neutral-800 dark:text-neutral-200 border border-black dark:border-neutral-700">
                    <svg class="w-3.5 h-3.5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M20 21v-2a4 4 0 0 0-4-4H8a4 4 0 0 0-4 4v2"/><circle cx="12" cy="7" r="4"/></svg>
                    TAMU BILIK (GUEST)
                </span>
            @endif
        </div>

        <!-- Right: Duration Timer, Room Code Box & Options Menu -->
        <div class="flex items-center gap-2.5 flex-wrap w-full lg:w-auto justify-start lg:justify-end">
            <!-- Countdown Timer 4 Menit -->
            <div id="sessionTimerBox" class="inline-flex items-center gap-2 px-3.5 py-1.5 rounded-full bg-neutral-900 dark:bg-neutral-950 text-white text-xs font-mono font-medium shadow-sm border border-black dark:border-neutral-800">
                <span class="w-2 h-2 rounded-full bg-emerald-400 animate-ping" id="timerDot"></span>
                <span class="text-neutral-400 text-[11px] font-sans">Durasi Sesi</span>
                <span id="sessionTimerDisplay" class="font-bold text-emerald-400 tracking-wider">04:00</span>
            </div>

            <!-- Kode Ruangan & Tombol Salin -->
            <div class="inline-flex items-center gap-2 px-3 py-1.5 rounded-full bg-neutral-100 dark:bg-neutral-800 border border-black dark:border-neutral-700 text-xs font-mono">
                <span class="text-neutral-500 dark:text-neutral-400 text-[11px] font-sans">Kode Sesi</span>
                <span class="font-bold tracking-wider text-black dark:text-white select-all" id="roomCodeText">{{ $session->session_code }}</span>
                <button type="button" onclick="copyRoomCode()" class="text-neutral-500 hover:text-black dark:hover:text-white transition p-0.5" title="Salin Kode Bilik">
                    <svg class="w-3.5 h-3.5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                        <rect x="9" y="9" width="13" height="13" rx="2" ry="2"></rect>
                        <path d="M5 15H4a2 2 0 0 1-2-2V4a2 2 0 0 1 2-2h9a2 2 0 0 1 2 2v1"></path>
                    </svg>
                </button>
            </div>

            <!-- Options Menu Popup / Dropdown -->
            <div class="relative" id="sessionOptionsMenuContainer">
                <button type="button" onclick="toggleOptionsMenu()" class="w-9 h-9 rounded-full border border-black dark:border-neutral-700 bg-white dark:bg-neutral-800 hover:bg-neutral-100 dark:hover:bg-neutral-700 flex items-center justify-center text-neutral-800 dark:text-neutral-200 transition shadow-xs" title="Menu Opsi">
                    <svg class="w-4 h-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                        <circle cx="12" cy="12" r="1"></circle>
                        <circle cx="19" cy="12" r="1"></circle>
                        <circle cx="5" cy="12" r="1"></circle>
                    </svg>
                </button>
                <div id="sessionOptionsMenuDropdown" class="hidden absolute right-0 mt-2 w-56 bg-white dark:bg-[#141416] border border-black dark:border-[#2e2e33] rounded-none shadow-xl py-1.5 z-50 text-xs">
                    <button type="button" onclick="copyInviteLink()" class="w-full text-left px-3.5 py-2 hover:bg-neutral-100 dark:hover:bg-neutral-800 flex items-center gap-2 text-neutral-800 dark:text-neutral-200 transition">
                        <svg class="w-3.5 h-3.5 text-neutral-500" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M10 13a5 5 0 0 0 7.54.54l3-3a5 5 0 0 0-7.07-7.07l-1.72 1.71"/><path d="M14 11a5 5 0 0 0-7.54-.54l-3 3a5 5 0 0 0 7.07 7.07l1.71-1.71"/></svg>
                        <span id="copyLinkBtnText">Salin Link Undangan</span>
                    </button>
                    <button type="button" onclick="toggleFullscreen()" class="w-full text-left px-3.5 py-2 hover:bg-neutral-100 dark:hover:bg-neutral-800 flex items-center gap-2 text-neutral-800 dark:text-neutral-200 transition">
                        <svg class="w-3.5 h-3.5 text-neutral-500" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M8 3H5a2 2 0 0 0-2 2v3m18 0V5a2 2 0 0 0-2-2h-3m0 18h3a2 2 0 0 0 2-2v-3M3 16v3a2 2 0 0 0 2 2h3"/></svg>
                        <span>Layar Penuh (Fokus Foto)</span>
                    </button>
                    @if ($isHost)
                        <div class="border-t border-neutral-200 dark:border-neutral-800 my-1"></div>
                        <button type="button" onclick="stopSessionByHost()" class="w-full text-left px-3.5 py-2 hover:bg-rose-50 dark:hover:bg-rose-950/40 text-rose-600 dark:text-rose-400 flex items-center gap-2 transition">
                            <svg class="w-3.5 h-3.5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><rect x="3" y="3" width="18" height="18" rx="2" ry="2"/></svg>
                            <span>{{ $session->is_paid ? 'Tutup & Selesaikan Sesi' : 'Hentikan Sesi' }}</span>
                        </button>
                    @endif
                </div>
            </div>
        </div>
    </div>

    <!-- ======================================================================
         2. SESSION PROGRESS NAVIGATION STEPPER (7 STEPS)
         ====================================================================== -->
    <div class="bg-white dark:bg-[#141416] border border-black dark:border-[#2e2e33] rounded-none p-2.5 shadow-sm overflow-x-auto">
        <div class="flex items-center justify-between min-w-[700px] gap-2 text-xs font-medium" id="flowStepTracker">
            <!-- Step 1: Buat Sesi (Completed / Active) -->
            <div id="flowStep-1" class="flex-1 px-3 py-2 rounded-full bg-emerald-50 dark:bg-emerald-950/40 text-emerald-900 dark:text-emerald-200 border border-black dark:border-emerald-700/60 flex items-center gap-2 transition">
                <span class="w-5 h-5 rounded-full bg-emerald-600 text-white flex items-center justify-center text-[10px] font-bold shrink-0">1</span>
                <span class="truncate">Buat Sesi</span>
            </div>

            <!-- Step 2: Salin Link -->
            <div id="flowStep-2" onclick="copyInviteLink()" class="flex-1 px-3 py-2 rounded-full bg-neutral-50 dark:bg-neutral-800/60 text-neutral-800 dark:text-neutral-200 border border-neutral-300 dark:border-neutral-700 hover:bg-neutral-100 dark:hover:bg-neutral-700 cursor-pointer flex items-center gap-2 transition">
                <span class="w-5 h-5 rounded-full bg-neutral-200 dark:bg-neutral-700 text-neutral-800 dark:text-neutral-200 flex items-center justify-center text-[10px] font-bold shrink-0">2</span>
                <span class="truncate">Salin Link</span>
            </div>

            <!-- Step 3: Pilih Frame -->
            <div id="flowStep-3" class="flex-1 px-3 py-2 rounded-full bg-neutral-50 dark:bg-neutral-800/60 text-neutral-800 dark:text-neutral-200 border border-neutral-300 dark:border-neutral-700 flex items-center gap-2 transition">
                <span class="w-5 h-5 rounded-full bg-neutral-200 dark:bg-neutral-700 text-neutral-800 dark:text-neutral-200 flex items-center justify-center text-[10px] font-bold shrink-0">3</span>
                <span class="truncate">Pilih Frame</span>
            </div>

            <!-- Step 4: Foto & Suara -->
            <div id="flowStep-4" class="flex-1 px-3 py-2 rounded-full bg-neutral-50 dark:bg-neutral-800/60 text-neutral-800 dark:text-neutral-200 border border-neutral-300 dark:border-neutral-700 flex items-center gap-2 transition">
                <span class="w-5 h-5 rounded-full bg-neutral-200 dark:bg-neutral-700 text-neutral-800 dark:text-neutral-200 flex items-center justify-center text-[10px] font-bold shrink-0">4</span>
                <span class="truncate">Foto &amp; Suara</span>
            </div>

            <!-- Step 5: Payment -->
            <div id="flowStep-5" onclick="openPaymentModal()" class="flex-1 px-3 py-2 rounded-full bg-neutral-50 dark:bg-neutral-800/60 text-neutral-800 dark:text-neutral-200 border border-neutral-300 dark:border-neutral-700 hover:bg-neutral-100 dark:hover:bg-neutral-700 cursor-pointer flex items-center gap-2 transition">
                <span class="w-5 h-5 rounded-full bg-neutral-200 dark:bg-neutral-700 text-neutral-800 dark:text-neutral-200 flex items-center justify-center text-[10px] font-bold shrink-0">5</span>
                <span class="truncate">Payment</span>
            </div>

            <!-- Step 6: Unduh HD -->
            <div id="flowStep-6" onclick="handleDownloadOrPayAction()" class="flex-1 px-3 py-2 rounded-full bg-neutral-50 dark:bg-neutral-800/60 text-neutral-800 dark:text-neutral-200 border border-neutral-300 dark:border-neutral-700 hover:bg-neutral-100 dark:hover:bg-neutral-700 cursor-pointer flex items-center gap-2 transition">
                <span class="w-5 h-5 rounded-full bg-neutral-200 dark:bg-neutral-700 text-neutral-800 dark:text-neutral-200 flex items-center justify-center text-[10px] font-bold shrink-0">6</span>
                <span class="truncate">Unduh HD</span>
            </div>

            <!-- Step 7: Selesai -->
            <div id="flowStep-7" class="flex-1 px-3 py-2 rounded-full bg-neutral-50 dark:bg-neutral-800/60 text-neutral-800 dark:text-neutral-200 border border-neutral-300 dark:border-neutral-700 flex items-center gap-2 transition">
                <span class="w-5 h-5 rounded-full bg-neutral-200 dark:bg-neutral-700 text-neutral-800 dark:text-neutral-200 flex items-center justify-center text-[10px] font-bold shrink-0">7</span>
                <span class="truncate">Selesai</span>
            </div>
        </div>
    </div>

    <!-- Alert / Banner Notifikasi Penting (Download & Ruang Tunggu) -->
    <div id="postPaymentDownloadBanner" class="{{ $session->is_paid ? 'flex' : 'hidden' }} p-5 rounded-none bg-emerald-50 dark:bg-emerald-950/40 border border-black dark:border-emerald-700 text-emerald-950 dark:text-emerald-100 flex-col sm:flex-row sm:items-center justify-between gap-4 shadow-sm">
        <div class="space-y-1">
            <div class="font-bold text-sm flex items-center gap-2">
                <span class="w-2.5 h-2.5 rounded-full bg-emerald-500 animate-pulse"></span>
                <span>Pembayaran Berhasil — Foto HD Tersimpan &amp; Siap Diunduh!</span>
            </div>
            <p class="text-xs text-emerald-900/80 dark:text-emerald-200/80 leading-relaxed">
                Seluruh foto HD telah disinkronkan ke server. Anda dapat langsung mengunduh di sini atau <strong>menutup bilik foto sekarang</strong> dan mengunduhnya kapan saja melalui Galeri (tersimpan 7 hari pada Host).
            </p>
        </div>
        <div class="flex items-center gap-2 shrink-0 flex-wrap">
            <button type="button" onclick="downloadCompositeImage()" class="px-4 py-2 rounded-full text-xs font-semibold bg-emerald-600 hover:bg-emerald-700 text-white border border-black transition flex items-center gap-1.5 shadow-xs">
                <svg class="w-3.5 h-3.5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M21 15v4a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2v-4"/><polyline points="7 10 12 15 17 10"/><line x1="12" y1="15" x2="12" y2="3"/></svg>
                <span>Unduh Strip HD (.PNG)</span>
            </button>
            <button type="button" onclick="downloadAllSessionTakes()" class="px-4 py-2 rounded-full text-xs font-semibold bg-white dark:bg-neutral-800 border border-black hover:bg-neutral-100 text-neutral-800 dark:text-neutral-200 transition flex items-center gap-1.5">
                <svg class="w-3.5 h-3.5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M21 15v4a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2v-4"/><polyline points="7 10 12 15 17 10"/><line x1="12" y1="15" x2="12" y2="3"/></svg>
                <span>Unduh Semua Jepretan</span>
            </button>
            <a href="{{ auth()->check() ? route('user.dashboard') : route('home') }}" class="px-4 py-2 rounded-full text-xs font-semibold bg-black text-white hover:opacity-80 border border-black transition flex items-center gap-1.5">
                <span>Tutup Bilik &amp; Ke Galeri &rarr;</span>
            </a>
        </div>
    </div>

    <!-- Peringatan Ruang Tunggu & Syarat Memulai -->
    <div id="waitingWarningBox" class="hidden p-4 rounded-none border border-black bg-amber-50 dark:bg-amber-950/40 dark:border-amber-700 text-xs text-amber-950 dark:text-amber-200 flex flex-col sm:flex-row sm:items-center justify-between gap-3 shadow-xs">
        <div class="flex items-center gap-2">
            <span class="w-2 h-2 rounded-full bg-amber-500 animate-ping"></span>
            <span>Ruang tunggu hampir habis! Jika sesi tidak dimulai, sesi akan <strong>dihapus otomatis</strong> dan Anda wajib membuat sesi baru.</span>
        </div>
        @if ($isHost)
            <button type="button" onclick="stopSessionByHost()" class="px-3.5 py-1.5 rounded-full text-xs font-semibold border border-black bg-white dark:bg-neutral-800 text-amber-900 dark:text-amber-200 hover:bg-amber-100 transition shrink-0">
                Hapus Sesi Sekarang
            </button>
        @endif
    </div>

   

    <div id="startBlockedHint" class="hidden p-3 rounded-none border border-black dark:border-neutral-800 bg-neutral-50 dark:bg-neutral-900 text-xs text-neutral-600 dark:text-neutral-400 font-mono"></div>

    <!-- Toast Notification Popup -->
    <div id="toastAlert" class="fixed top-5 right-5 z-50 hidden items-center gap-2.5 bg-neutral-900 text-white px-4 py-3 rounded-none text-xs font-mono shadow-2xl border border-black transition animate-fade-in">
        <span class="w-2 h-2 rounded-full bg-emerald-400"></span>
        <span id="toastMessage">Tautan berhasil disalin ke clipboard!</span>
    </div>

    <!-- ======================================================================
         3. MAIN WORKSPACE (TWO-COLUMN STUDIO LAYOUT)
         ====================================================================== -->
    <div class="grid grid-cols-1 lg:grid-cols-12 gap-6 items-start">
        <!-- ==================================================================
             LEFT COLUMN — LIVE STUDIO & STRIP PREVIEW (7 COLS)
             ================================================================== -->
        <div class="lg:col-span-7 space-y-5">
            <!-- Studio Stage Card -->
            <div class="bg-white dark:bg-[#141416] p-4 sm:p-5 rounded-none border border-black dark:border-[#2e2e33] shadow-sm space-y-4">
                <!-- Studio Stage Top Header -->
                <div class="flex items-center justify-between gap-2 flex-wrap">
                    <!-- Participant Count Badge -->
                    <div class="flex items-center gap-2">
                        <div class="inline-flex items-center gap-1.5 px-3 py-1.5 rounded-full bg-neutral-100 dark:bg-neutral-800 border border-black dark:border-neutral-700 text-xs font-medium text-neutral-800 dark:text-neutral-200">
                            <svg class="w-3.5 h-3.5 text-neutral-500" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M17 21v-2a4 4 0 0 0-4-4H5a4 4 0 0 0-4 4v2"/><circle cx="9" cy="7" r="4"/><path d="M23 21v-2a4 4 0 0 0-3-3.87"/><path d="M16 3.13a4 4 0 0 1 0 7.75"/></svg>
                            <span id="roomFillBadge">0 / {{ $frame->slot_count ?: 2 }} Peserta</span>
                        </div>
                    </div>

                    <!-- Center & Right: Ruang Tunggu Timer & Quick Settings Toggle -->
                    <div class="flex items-center gap-2">
                        <span id="waitingTimerBadge" class="hidden inline-flex items-center gap-1.5 px-3 py-1.5 rounded-full bg-amber-100 dark:bg-amber-950/60 border border-black dark:border-amber-700 text-amber-900 dark:text-amber-200 text-xs font-mono font-bold">
                            <span class="w-1.5 h-1.5 rounded-full bg-amber-500 animate-pulse"></span>
                            Ruang Tunggu <span id="waitingTimerText">05:00</span>
                        </span>

                        <span id="paymentTimerBadge" class="hidden inline-flex items-center gap-1.5 px-3 py-1.5 rounded-full bg-rose-100 dark:bg-rose-950/60 border border-black dark:border-rose-700 text-rose-900 dark:text-rose-200 text-xs font-mono font-bold">
                            Batas Bayar <span id="paymentTimerText">02:00</span>
                        </span>

                        <span id="downloadTimerBadge" class="hidden inline-flex items-center gap-1.5 px-3 py-1.5 rounded-full bg-emerald-100 dark:bg-emerald-950/60 border border-black dark:border-emerald-700 text-emerald-900 dark:text-emerald-200 text-xs font-mono font-bold">
                            Waktu Unduh <span id="downloadTimerText">02:00</span>
                        </span>

                        <button type="button" onclick="openStudioSettings()" class="w-8 h-8 rounded-full border border-black dark:border-neutral-700 bg-white dark:bg-neutral-800 hover:bg-neutral-100 dark:hover:bg-neutral-700 flex items-center justify-center text-neutral-800 dark:text-neutral-200 transition" title="Pengaturan Studio &amp; Teknis">
                            <svg class="w-4 h-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><circle cx="12" cy="12" r="3"/><path d="M19.4 15a1.65 1.65 0 0 0 .33 1.82l.06.06a2 2 0 0 1 0 2.83 2 2 0 0 1-2.83 0l-.06-.06a1.65 1.65 0 0 0-1.82-.33 1.65 1.65 0 0 0-1 1.51V21a2 2 0 0 1-2 2 2 2 0 0 1-2-2v-.09A1.65 1.65 0 0 0 9 19.4a1.65 1.65 0 0 0-1.82.33l-.06.06a2 2 0 0 1-2.83 0 2 2 0 0 1 0-2.83l.06-.06a1.65 1.65 0 0 0 .33-1.82 1.65 1.65 0 0 0-1.51-1H3a2 2 0 0 1-2-2 2 2 0 0 1 2-2h.09A1.65 1.65 0 0 0 4.6 9a1.65 1.65 0 0 0-.33-1.82l-.06-.06a2 2 0 0 1 0-2.83 2 2 0 0 1 2.83 0l.06.06a1.65 1.65 0 0 0 1.82.33H9a1.65 1.65 0 0 0 1-1.51V3a2 2 0 0 1 2-2 2 2 0 0 1 2 2v.09a1.65 1.65 0 0 0 1 1.51 1.65 1.65 0 0 0 1.82-.33l.06-.06a2 2 0 0 1 2.83 0 2 2 0 0 1 0 2.83l-.06.06a1.65 1.65 0 0 0-.33 1.82V9a1.65 1.65 0 0 0 1.51 1H21a2 2 0 0 1 2 2 2 2 0 0 1-2 2h-.09a1.65 1.65 0 0 0-1.51 1z"/></svg>
                        </button>
                    </div>
                </div>

                <!-- Guidance banner for slot selection & Start Session CTA -->
                <div id="waitingSlotNotice" class="p-3 rounded-none bg-emerald-50/70 dark:bg-emerald-950/30 border border-black dark:border-emerald-800/50 text-xs text-neutral-800 dark:text-neutral-200 flex flex-col sm:flex-row sm:items-center justify-between gap-2.5">
                    <span id="waitingSlotNoticeText">
                        📌 <strong>Waktu Tunggu:</strong> Pilih <strong>Kotak Foto (#1 .. #{{ $frame->slot_count ?: 2 }})</strong> terlebih dahulu, lalu Host klik <strong>Mulai Sesi</strong> untuk mengaktifkan tombol jepret foto.
                    </span>
                    @if ($isHost)
                        <button
                            type="button"
                            id="startTimerBtn"
                            onclick="startFourMinuteSession()"
                            class="{{ $session->status === 'in_progress' || $session->is_paid ? 'hidden' : 'inline-flex' }} shrink-0 items-center justify-center gap-1.5 px-4 py-2 rounded-full bg-black hover:bg-emerald-600 text-white text-xs font-semibold border border-black transition cursor-pointer shadow-xs"
                        >
                            <svg class="w-3.5 h-3.5" viewBox="0 0 24 24" fill="currentColor"><polygon points="6 4 20 12 6 20 6 4"/></svg>
                            <span class="start-btn-label">Mulai Sesi Foto</span>
                        </button>
                    @endif
                </div>

                <!-- Multi-Box Live Video Stage Grid (Dynamic per slot count) -->
                @php
                    $totalSlots = max(1, (int) ($frame->slot_count ?: 2));
                    $stageGridCols = match (true) {
                        $totalSlots === 1 => 'grid-cols-1 max-w-lg mx-auto',
                        $totalSlots === 2 => 'grid-cols-1 sm:grid-cols-2',
                        $totalSlots === 3 => 'grid-cols-1 sm:grid-cols-3',
                        $totalSlots === 4 => 'grid-cols-1 sm:grid-cols-2 lg:grid-cols-4',
                        default => 'grid-cols-1 sm:grid-cols-2 lg:grid-cols-3',
                    };
                @endphp
                <div id="videoStageGrid" class="grid {{ $stageGridCols }} gap-3.5" data-slot-count="{{ $totalSlots }}">
                    @for ($s = 1; $s <= $totalSlots; $s++)
                        @php
                            $slotAssign = $session->slot_assignments[(string) $s] ?? null;
                            $slotOwnerName = $slotAssign['owner_name'] ?? "Kotak #{$s} (Belum Dipilih)";
                        @endphp
                        <div
                            id="cameraSlotCard-{{ $s }}"
                            data-slot="{{ $s }}"
                            class="relative bg-neutral-900 rounded-none border border-black dark:border-[#2e2e33] aspect-[4/3] overflow-hidden flex flex-col items-center justify-center transition shadow-md group"
                        >
                            <!-- Stream Video Live Peserta -->
                            <video id="slotVideo-{{ $s }}" autoplay playsinline class="w-full h-full object-cover hidden"></video>

                            <!-- Live Frame Sinkronisasi Cepat -->
                            <img id="slotLiveImg-{{ $s }}" src="" alt="Live Kotak #{{ $s }}" class="w-full h-full object-cover hidden" />

                            <!-- Placeholder Avatar saat belum ditempati -->
                            <div id="slotPlaceholder-{{ $s }}" class="w-full h-full flex flex-col items-center justify-center p-4 text-center bg-gradient-to-b from-neutral-900 to-neutral-950 text-neutral-300 space-y-2">
                                <div class="w-16 h-16 rounded-full bg-neutral-800/90 border border-neutral-700/60 flex items-center justify-center text-neutral-400 mb-1 shadow-inner">
                                    <svg class="w-8 h-8" viewBox="0 0 24 24" fill="currentColor">
                                        <path d="M12 12c2.21 0 4-1.79 4-4s-1.79-4-4-4-4 1.79-4 4 1.79 4 4 4zm0 2c-2.67 0-8 1.34-8 4v2h16v-2c0-2.66-5.33-4-8-4z"/>
                                    </svg>
                                </div>
                                <div>
                                    <h3 class="font-medium text-xs text-neutral-200 tracking-wide" id="slotPlaceholderTitle-{{ $s }}">
                                        {{ $slotOwnerName }}
                                    </h3>
                                    <p class="text-[10px] text-neutral-400 font-mono mt-0.5">
                                        Kotak #{{ $s }}
                                    </p>
                                </div>
                                <div class="pt-1">
                                    <button
                                        type="button"
                                        id="slotPlaceholderClaimBtn-{{ $s }}"
                                        onclick="selectAndClaimSlot({{ $s }})"
                                        class="px-3.5 py-1.5 text-xs font-semibold rounded-full border border-black bg-emerald-500 hover:bg-emerald-400 text-black transition shadow-xs"
                                    >
                                        Pilih Kotak #{{ $s }}
                                    </button>
                                </div>
                            </div>

                            <!-- Badge Identitas Kotak & Indikator Sinyal (Kiri Atas) -->
                            <div class="absolute top-2.5 left-2.5 flex items-center gap-1.5 px-2.5 py-1 bg-black/70 backdrop-blur-xs text-white rounded-none text-xs font-medium border border-white/20 z-10">
                                <span class="w-2 h-2 rounded-full bg-amber-400" id="slotCameraDot-{{ $s }}"></span>
                                <span id="slotCameraBadge-{{ $s }}">Kotak #{{ $s }} &bull; {{ $slotOwnerName }}</span>
                                <span class="text-emerald-400 text-[10px] tracking-tighter ml-1">ıll</span>
                            </div>

                            <!-- Penanda Kamera Milik Sendiri (Kanan Atas) -->
                            <div id="slotMyBadge-{{ $s }}" class="hidden absolute top-2.5 right-2.5 px-2 py-0.5 rounded-none bg-emerald-500 text-black font-bold text-[10px] z-10 border border-black shadow-xs">
                                KAMERA ANDA
                            </div>

                            <!-- Tombol Mikrofon Cepat (Kiri Bawah) - Red when off, base when on -->
                            <div class="absolute bottom-2.5 left-2.5 flex items-center gap-2 z-10">
                                <button type="button" id="slotMicBtn-{{ $s }}" onclick="toggleVoiceCommunication()" class="w-8 h-8 rounded-full bg-rose-600/90 hover:bg-rose-700 text-white flex items-center justify-center transition border border-rose-400 shadow-xs" title="Toggle Mikrofon (Merah = Mati, Base = Aktif)">
                                    <svg class="w-4 h-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                                        <path d="M12 1a3 3 0 0 0-3 3v8a3 3 0 0 0 6 0V4a3 3 0 0 0-3-3z"></path>
                                        <path d="M19 10v2a7 7 0 0 1-14 0v-2"></path>
                                        <line x1="12" y1="19" x2="12" y2="23"></line>
                                        <line x1="8" y1="23" x2="16" y2="23"></line>
                                    </svg>
                                </button>
                                <div id="slotSpeakingBadge-{{ $s }}" class="hidden px-2 py-0.5 rounded-none bg-emerald-500 text-black text-[10px] font-bold border border-black">
                                    🔊 BICARA
                                </div>
                            </div>

                            <!-- Tombol Kamera Cepat (Kanan Bawah) - Red when off, base when on -->
                            <div class="absolute bottom-2.5 right-2.5 z-10">
                                <button type="button" id="slotCamBtn-{{ $s }}" onclick="toggleLocalCamera()" class="w-8 h-8 rounded-full bg-rose-600/90 hover:bg-rose-700 text-white flex items-center justify-center transition border border-rose-400 shadow-xs" title="Toggle Kamera (Merah = Mati, Base = Aktif)">
                                    <svg class="w-4 h-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                                        <path d="M23 19a2 2 0 0 1-2 2H3a2 2 0 0 1-2-2V8a2 2 0 0 1 2-2h4l2-3h6l2 3h4a2 2 0 0 1 2 2z"></path>
                                        <circle cx="12" cy="13" r="4"></circle>
                                    </svg>
                                </button>
                            </div>

                            <!-- Fallback saat kamera dimatikan -->
                            <div id="slotCamOffState-{{ $s }}" class="hidden absolute inset-0 bg-neutral-900/95 flex flex-col items-center justify-center text-neutral-400 p-4 text-center z-20">
                                <svg class="w-10 h-10 text-rose-500 mb-2" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.5">
                                    <line x1="1" y1="1" x2="23" y2="23"></line>
                                    <path d="M21 21H3a2 2 0 0 1-2-2V8a2 2 0 0 1 2-2h3m3-3h6l2 3h4a2 2 0 0 1 2 2v9.34"></path>
                                    <circle cx="12" cy="13" r="4"></circle>
                                </svg>
                                <span class="text-xs text-rose-300 font-medium">Kamera Dinonaktifkan (Mati)</span>
                                <button type="button" onclick="startLocalCamera()" class="mt-2.5 px-3 py-1 bg-white text-black text-xs font-semibold rounded-full border border-black hover:bg-neutral-100 transition">
                                    Aktifkan Kamera
                                </button>
                            </div>
                        </div>
                    @endfor
                </div>
            </div>

            <!-- Preview Hasil Strip & Compositor Section -->
            <div class="bg-white dark:bg-[#141416] p-4 sm:p-5 rounded-none border border-black dark:border-[#2e2e33] shadow-sm space-y-4">
                <!-- Tab Bar & Controls -->
                <div class="flex items-center justify-between border-b border-black dark:border-neutral-800 pb-3">
                    <div class="flex items-center gap-4 text-xs font-medium">
                        <button type="button" id="tabBtnCanvas" onclick="switchBoothView('canvas')" class="pb-2 border-b-2 border-black dark:border-emerald-400 text-black dark:text-white font-semibold inline-flex items-center gap-1.5 transition">
                            <svg class="w-4 h-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><rect x="3" y="3" width="18" height="18" rx="2" ry="2"/><circle cx="8.5" cy="8.5" r="1.5"/><polyline points="21 15 16 10 5 21"/></svg>
                            <span>Hasil Render Strip Photobooth</span>
                        </button>
                        <button type="button" id="tabBtnCameras" onclick="switchBoothView('cameras')" class="pb-2 text-neutral-500 hover:text-black dark:hover:text-white inline-flex items-center gap-1.5 transition">
                            <svg class="w-4 h-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M23 19a2 2 0 0 1-2 2H3a2 2 0 0 1-2-2V8a2 2 0 0 1 2-2h4l2-3h6l2 3h4a2 2 0 0 1 2 2z"/><circle cx="12" cy="13" r="4"/></svg>
                            <span>Live Strip</span>
                        </button>
                        <button type="button" id="tabBtnSplit" onclick="switchBoothView('split')" class="pb-2 text-neutral-500 hover:text-black dark:hover:text-white hidden sm:inline-flex items-center gap-1.5 transition">
                            <svg class="w-4 h-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><rect x="3" y="3" width="18" height="18" rx="2" ry="2"/><line x1="12" y1="3" x2="12" y2="21"/></svg>
                            <span>Split View</span>
                        </button>
                    </div>

                    <div class="flex items-center gap-2">
                        <button type="button" onclick="renderComposite()" class="px-3 py-1.5 rounded-xl border border-neutral-200 dark:border-neutral-700 hover:bg-neutral-50 dark:hover:bg-neutral-800 text-xs font-medium text-neutral-700 dark:text-neutral-300 transition inline-flex items-center gap-1.5 shadow-xs">
                            <svg class="w-3.5 h-3.5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M21.5 2v6h-6M21.34 15.57a10 10 0 1 1-.57-8.38l5.67-5.67"/></svg>
                            <span>Re-render</span>
                        </button>
                    </div>
                </div>

                <!-- Compositor Canvas Workspace -->
                <div id="boothCanvasView" class="space-y-3">
                    <div class="bg-neutral-50 dark:bg-neutral-900/40 p-4 sm:p-6 rounded-2xl border border-neutral-200 dark:border-neutral-800 flex flex-col items-center justify-center relative overflow-hidden min-h-[400px]">
                        <!-- Screen Flash Animation Overlay -->
                        <div id="screenFlash" class="pointer-events-none absolute inset-0 bg-white opacity-0 transition-opacity duration-150 z-40"></div>

                        <!-- Big Countdown Display Overlay -->
                        <div id="countdownOverlay" class="pointer-events-none absolute inset-0 z-50 flex items-center justify-center hidden bg-black/40 backdrop-blur-xs">
                            <span id="countdownNumber" class="text-8xl sm:text-9xl font-mono font-bold text-white drop-shadow-[0_4px_16px_rgba(0,0,0,0.5)] animate-bounce">
                                3
                            </span>
                        </div>

                        <!-- HTML5 Canvas Utama -->
                        <canvas 
                            id="compositorCanvas" 
                            width="{{ $frame->layout_config['canvas']['width'] ?? 800 }}" 
                            height="{{ $frame->layout_config['canvas']['height'] ?? 1200 }}"
                            class="max-w-full h-auto max-h-[480px] rounded-xl border border-neutral-200 dark:border-neutral-700 bg-white select-none shadow-md"
                        ></canvas>
                    </div>

                    <!-- Bottom Strip Pagination & Status -->
                    <div class="flex items-center justify-between text-xs pt-1 px-1">
                        <div class="flex items-center gap-2">
                            <button type="button" onclick="navigateTakes(-1)" class="w-7 h-7 rounded-lg border border-neutral-200 dark:border-neutral-700 hover:bg-neutral-100 dark:hover:bg-neutral-800 flex items-center justify-center text-neutral-600 dark:text-neutral-400 transition" title="Jepretan Sebelumnya">
                                &larr;
                            </button>
                            <span id="takePaginationDisplay" class="font-mono text-xs text-neutral-600 dark:text-neutral-400">1 / 1</span>
                            <button type="button" onclick="navigateTakes(1)" class="w-7 h-7 rounded-lg border border-neutral-200 dark:border-neutral-700 hover:bg-neutral-100 dark:hover:bg-neutral-800 flex items-center justify-center text-neutral-600 dark:text-neutral-400 transition" title="Jepretan Berikutnya">
                                &rarr;
                            </button>
                        </div>
                        <div class="flex items-center gap-2 font-mono text-[11px] text-neutral-500">
                            <span id="canvasStatusText">Live 2-Layer Render</span>
                            <span id="paymentStatusBadge" class="px-2 py-0.5 rounded-md text-[10px] font-mono {{ $session->is_paid ? 'bg-emerald-100 text-emerald-800 dark:bg-emerald-950 dark:text-emerald-300' : 'bg-amber-100 text-amber-800 dark:bg-amber-950 dark:text-amber-300' }}">
                                {{ $session->is_paid ? '✓ HD Terbuka' : 'Preview Lokal' }}
                            </span>
                        </div>
                    </div>
                </div>

                <!-- Booth Cameras View (Hidden tab container) -->
                <div id="boothCamerasView" class="hidden"></div>
            </div>
        </div>

        <!-- ==================================================================
             RIGHT COLUMN — SESSION CONFIGURATION & ACTIONS (5 COLS)
             ================================================================== -->
        <div class="lg:col-span-5 space-y-4">
            <!-- Card 1: Frame & Tata Letak -->
            <div class="bg-white dark:bg-[#141416] p-4 sm:p-5 rounded-none border border-black dark:border-[#2e2e33] shadow-sm space-y-3.5">
                <div class="flex items-center justify-between">
                    <div class="flex items-center gap-2">
                        <svg class="w-4 h-4 text-emerald-500" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><rect x="3" y="3" width="18" height="18" rx="2" ry="2"/><line x1="3" y1="9" x2="21" y2="9"/><line x1="9" y1="21" x2="9" y2="9"/></svg>
                        <h2 class="font-bold text-sm text-neutral-900 dark:text-white">Frame &amp; Tata Letak</h2>
                    </div>
                    <a href="{{ route('frames.index') }}" class="text-xs font-semibold text-emerald-600 dark:text-emerald-400 hover:underline flex items-center gap-1 transition">
                        <span>Lihat Semua</span>
                        <svg class="w-3.5 h-3.5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M5 12h14M12 5l7 7-7 7"/></svg>
                    </a>
                </div>

                <!-- Frame Preview Card -->
                <div class="p-3 rounded-none border border-neutral-300 dark:border-neutral-700 bg-neutral-50 dark:bg-neutral-900/50 flex items-center justify-between gap-3 hover:border-black dark:hover:border-neutral-500 transition">
                    <div class="flex items-center gap-3 min-w-0">
                        <img src="{{ $frame->overlay_url }}" alt="{{ $frame->title }}" class="w-16 h-12 object-contain rounded-none border border-black dark:border-neutral-700 bg-white dark:bg-neutral-800 p-0.5 shrink-0" onerror="this.onerror=null; this.src='{{ asset('images/default-photo.jpg') }}';" />
                        <div class="min-w-0">
                            <div class="flex items-center gap-2">
                                <h3 class="font-bold text-xs text-neutral-900 dark:text-white truncate">{{ $frame->title }}</h3>
                                <span class="px-2 py-0.5 rounded-full text-[10px] font-mono font-medium border border-black bg-neutral-200 dark:bg-neutral-800 text-neutral-800 dark:text-neutral-200 shrink-0">
                                    {{ $frame->slot_count }} Slot
                                </span>
                            </div>
                            <p class="text-[11px] text-neutral-500 dark:text-neutral-400 truncate mt-0.5">
                                Frame fotostrip {{ strtolower($frame->category ?? 'natural') }} &bull; {{ $frame->aspect_ratio }}
                            </p>
                        </div>
                    </div>
                    <a href="{{ route('frames.index') }}" class="text-neutral-500 hover:text-black dark:hover:text-white transition p-1" title="Ganti Frame">
                        <svg class="w-4 h-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M9 18l6-6-6-6"/></svg>
                    </a>
                </div>
            </div>

            <!-- Card 2: Kotak Picture -->
            <div class="bg-white dark:bg-[#141416] p-4 sm:p-5 rounded-none border border-black dark:border-[#2e2e33] shadow-sm space-y-3.5">
                <div class="flex items-center justify-between">
                    <div class="flex items-center gap-2">
                        <svg class="w-4 h-4 text-emerald-500" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M23 19a2 2 0 0 1-2 2H3a2 2 0 0 1-2-2V8a2 2 0 0 1 2-2h4l2-3h6l2 3h4a2 2 0 0 1 2 2z"/><circle cx="12" cy="13" r="4"/></svg>
                        <h2 class="font-bold text-sm text-neutral-900 dark:text-white">Kotak Picture</h2>
                    </div>
                    <span class="text-xs px-2.5 py-0.5 rounded-full border border-black bg-neutral-100 dark:bg-neutral-800 text-neutral-800 dark:text-neutral-200 font-mono font-medium" id="slotFilledCount">
                        0 / {{ $frame->slot_count ?: 2 }} Terisi
                    </span>
                </div>

                <!-- Slot Rows List -->
                <div class="space-y-2.5" id="slotCardsContainer">
                    @php
                        $slotsConfig = $frame->layout_config['slots'] ?? [];
                        $totalSlots = max($frame->slot_count ?: 2, count($slotsConfig));
                        $slotAssignments = $session->slot_assignments ?? [];
                    @endphp

                    @for ($i = 1; $i <= $totalSlots; $i++)
                        @php
                            $slotConf = $slotsConfig[$i - 1] ?? null;
                            $label = $slotConf['label'] ?? "Slot {$i} (" . ($i === 1 ? 'Kiri' : ($i === 2 ? 'Kanan' : '#' . $i)) . ")";
                            $assigned = $slotAssignments[(string) $i] ?? null;
                            $ownerName = $assigned['owner_name'] ?? "Belum dipilih";
                        @endphp
                        <div id="slotRow-{{ $i }}" class="p-3 rounded-none border border-neutral-300 dark:border-neutral-700 bg-neutral-50 dark:bg-neutral-900/50 flex items-center justify-between gap-3 transition">
                            <div class="flex items-center gap-3 min-w-0">
                                <span class="w-7 h-7 rounded-none border border-black bg-neutral-200 dark:bg-neutral-800 text-neutral-800 dark:text-neutral-200 flex items-center justify-center text-xs font-mono font-bold shrink-0">
                                    #{{ $i }}
                                </span>
                                <div class="w-10 h-10 rounded-none border border-black dark:border-neutral-700 bg-white dark:bg-neutral-800 flex items-center justify-center shrink-0 overflow-hidden relative shadow-xs">
                                    <img id="slotThumb-{{ $i }}" src="" alt="Slot {{ $i }}" class="w-full h-full object-cover hidden" />
                                    <span id="slotEmptyIcon-{{ $i }}" class="text-neutral-400 text-xs font-mono">
                                        <svg class="w-4 h-4 text-neutral-400" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.5"><rect x="3" y="3" width="18" height="18" rx="2" ry="2"/><circle cx="8.5" cy="8.5" r="1.5"/><polyline points="21 15 16 10 5 21"/></svg>
                                    </span>
                                </div>
                                <div class="min-w-0">
                                    <div class="flex items-center gap-1.5 flex-wrap">
                                        <h4 class="font-semibold text-xs text-neutral-900 dark:text-white truncate">{{ $label }}</h4>
                                        <span id="slotStatusBadge-{{ $i }}" class="text-[9px] font-mono px-1.5 py-0.2 rounded-none border border-neutral-400 bg-neutral-200 dark:bg-neutral-800 text-neutral-700 dark:text-neutral-300">
                                            KOSONG
                                        </span>
                                    </div>
                                    <p class="text-[11px] text-neutral-500 dark:text-neutral-400 truncate mt-0.5" id="slotOwnerText-{{ $i }}">
                                        {{ $ownerName }}
                                    </p>
                                </div>
                            </div>

                            <div class="flex items-center gap-1.5 shrink-0">
                                <button type="button" id="slotRowClaimBtn-{{ $i }}" onclick="selectAndClaimSlot({{ $i }})" class="px-3 py-1.5 rounded-full text-xs font-medium border border-black dark:border-neutral-600 bg-white dark:bg-neutral-800 hover:border-emerald-500 hover:text-emerald-600 transition flex items-center gap-1 shadow-xs" title="Pilih Kotak Ini">
                                    <svg class="w-3.5 h-3.5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><rect x="3" y="3" width="18" height="18" rx="2" ry="2"/><circle cx="8.5" cy="8.5" r="1.5"/><polyline points="21 15 16 10 5 21"/></svg>
                                    <span>Pilih</span>
                                </button>
                                <label id="slotUploadLabel-{{ $i }}" class="p-1.5 rounded-full border border-black dark:border-neutral-700 bg-white dark:bg-neutral-800 hover:bg-neutral-100 dark:hover:bg-neutral-700 cursor-pointer text-neutral-700 dark:text-neutral-300 transition" title="Unggah Foto Perangkat">
                                    <svg class="w-3.5 h-3.5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                                        <path d="M21 15v4a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2v-4"/>
                                        <polyline points="17 8 12 3 7 8"/>
                                        <line x1="12" y1="3" x2="12" y2="15"/>
                                    </svg>
                                    <input type="file" accept="image/*" class="hidden" onchange="uploadPhotoToSlot(event, {{ $i }})">
                                </label>
                                <button type="button" id="slotClearBtn-{{ $i }}" onclick="clearSlotPhoto({{ $i }})" class="p-1 text-neutral-400 hover:text-rose-500 transition" title="Hapus Foto">
                                    &times;
                                </button>
                            </div>
                        </div>
                    @endfor
                </div>

                <!-- Acak Posisi Kotak -->
                <button type="button" onclick="randomizeSlotPositions()" class="w-full py-2 px-3 rounded-full border border-dashed border-black dark:border-neutral-700 hover:border-emerald-500 text-xs font-medium text-neutral-700 dark:text-neutral-300 hover:text-emerald-600 transition flex items-center justify-center gap-1.5">
                    <svg class="w-3.5 h-3.5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><rect x="2" y="2" width="20" height="20" rx="5" ry="5"/><path d="M16 8h.01M8 8h.01M8 16h.01M16 16h.01M12 12h.01"/></svg>
                    <span>Acak Posisi Kotak</span>
                </button>
            </div>

            <!-- Card 3: Pembayaran Token -->
            <div class="bg-white dark:bg-[#141416] p-4 sm:p-5 rounded-none border border-black dark:border-[#2e2e33] shadow-sm space-y-3.5">
                <div class="flex items-center justify-between">
                    <div class="flex items-center gap-2">
                        <svg class="w-4 h-4 text-emerald-500" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><rect x="1" y="4" width="22" height="16" rx="2" ry="2"/><line x1="1" y1="10" x2="23" y2="10"/></svg>
                        <h2 class="font-bold text-sm text-neutral-900 dark:text-white">Pembayaran Token</h2>
                    </div>
                    <span class="px-2.5 py-1 rounded-full border border-black bg-neutral-900 dark:bg-neutral-800 text-white text-xs font-mono font-bold">
                        Tarif: {{ $session->unlock_cost ?: 1 }} Token
                    </span>
                </div>

                <p class="text-xs text-neutral-500 dark:text-neutral-400 leading-relaxed">
                    Foto akan disimpan ke akun Anda setelah pembayaran. Anda dapat langsung mengunduh hasil foto atau menutup bilik foto setelah pembayaran.
                </p>

                <div class="space-y-2 pt-1">
                    <!-- Primary Button: Bayar & Simpan HD -->
                    <button type="button" onclick="handleSaveToDatabaseAction()" class="w-full py-3 px-4 rounded-full bg-emerald-600 hover:bg-emerald-700 active:scale-[0.99] text-white border border-black font-semibold text-xs sm:text-sm shadow-sm flex items-center justify-center gap-2 transition">
                        <svg class="w-4 h-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><rect x="1" y="4" width="22" height="16" rx="2" ry="2"/><line x1="1" y1="10" x2="23" y2="10"/></svg>
                        <span id="saveBtnText">{{ $session->is_paid ? 'Simpan & Kumpulkan Strip HD' : 'Bayar & Simpan HD' }}</span>
                    </button>

                    <!-- Secondary Button: Unduh Strip HD -->
                    <button type="button" id="topBarDownloadBtn" onclick="handleDownloadOrPayAction()" class="w-full py-2.5 px-4 rounded-full border border-black dark:border-neutral-700 hover:bg-neutral-100 dark:hover:bg-neutral-800 text-neutral-800 dark:text-neutral-200 font-medium text-xs sm:text-sm flex items-center justify-center gap-2 transition">
                        <svg class="w-4 h-4 text-neutral-600 dark:text-neutral-400" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M21 15v4a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2v-4"/><polyline points="7 10 12 15 17 10"/><line x1="12" y1="15" x2="12" y2="3"/></svg>
                        <span id="downloadBtnText">{{ $session->is_paid ? 'Unduh Strip HD (.PNG)' : 'Unduh Strip HD (.PNG)' }}</span>
                    </button>
                    <!-- Alias text holder for compatibility -->
                    <span id="topBarDownloadText" class="hidden">{{ $session->is_paid ? 'Unduh Strip HD (.PNG)' : 'Bayar & Unduh HD' }}</span>
                </div>
            </div>

            <!-- Card 4: Accordion Presets Warna & Filter -->
            <details class="group bg-white dark:bg-[#141416] border border-black dark:border-[#2e2e33] rounded-none p-4 shadow-sm transition">
                <summary class="flex items-center justify-between cursor-pointer list-none select-none font-medium text-xs text-neutral-900 dark:text-white">
                    <div class="flex items-center gap-2">
                        <svg class="w-4 h-4 text-emerald-500" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><circle cx="13.5" cy="6.5" r=".5"/><circle cx="17.5" cy="10.5" r=".5"/><circle cx="8.5" cy="7.5" r=".5"/><circle cx="6.5" cy="12.5" r=".5"/><path d="M12 2C6.5 2 2 6.5 2 12s4.5 10 10 10c.926 0 1.648-.746 1.648-1.688 0-.437-.18-.835-.437-1.125-.29-.289-.438-.652-.438-1.125a1.64 1.64 0 0 1 1.668-1.668h1.996c3.051 0 5.555-2.503 5.555-5.554C21.965 6.012 17.461 2 12 2z"/></svg>
                        <span class="font-bold">Presets Warna &amp; Filter</span>
                    </div>
                    <svg class="w-4 h-4 text-neutral-400 transform transition-transform duration-200 group-open:rotate-180" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M6 9l6 6 6-6"/></svg>
                </summary>

                <div class="pt-3.5 space-y-3">
                    <div class="grid grid-cols-2 sm:grid-cols-4 gap-2">
                        <button type="button" onclick="setPhotoFilter('normal')" id="filterBtn-normal" class="p-2 rounded-full border border-black bg-neutral-900 dark:bg-white text-white dark:text-black text-xs font-semibold text-center transition shadow-xs">
                            Natural
                        </button>
                        <button type="button" onclick="setPhotoFilter('grayscale')" id="filterBtn-grayscale" class="p-2 rounded-full border border-neutral-300 dark:border-neutral-700 bg-neutral-50 dark:bg-neutral-800 text-neutral-700 dark:text-neutral-300 text-xs font-medium text-center hover:border-black transition">
                            B&amp;W Studio
                        </button>
                        <button type="button" onclick="setPhotoFilter('vintage')" id="filterBtn-vintage" class="p-2 rounded-full border border-neutral-300 dark:border-neutral-700 bg-neutral-50 dark:bg-neutral-800 text-neutral-700 dark:text-neutral-300 text-xs font-medium text-center hover:border-black transition">
                            Retro 90s
                        </button>
                        <button type="button" onclick="setPhotoFilter('sepia')" id="filterBtn-sepia" class="p-2 rounded-full border border-neutral-300 dark:border-neutral-700 bg-neutral-50 dark:bg-neutral-800 text-neutral-700 dark:text-neutral-300 text-xs font-medium text-center hover:border-black transition">
                            Sepia Warm
                        </button>
                    </div>

                    <div class="pt-2 border-t border-neutral-200 dark:border-neutral-800">
                        <div class="flex items-center justify-between mb-2">
                            <span class="text-[11px] text-neutral-500 font-medium">Susunan Lapisan:</span>
                            <span class="text-[11px] font-semibold text-neutral-800 dark:text-neutral-200" id="activeLayerText">Foto di atas Frame</span>
                        </div>
                        <div class="flex gap-2">
                            <button type="button" onclick="setLayerZIndex('photo_on_top')" id="layerBtnPhotoTop" class="flex-1 py-1.5 rounded-full text-xs font-medium border border-black bg-neutral-900 dark:bg-white text-white dark:text-black transition">
                                Foto Di Atas
                            </button>
                            <button type="button" onclick="setLayerZIndex('frame_on_top')" id="layerBtnFrameTop" class="flex-1 py-1.5 rounded-full text-xs font-medium border border-neutral-300 dark:border-neutral-700 bg-white dark:bg-neutral-800 text-neutral-700 dark:text-neutral-300 hover:border-black transition">
                                Frame Di Atas
                            </button>
                        </div>
                    </div>
                </div>
            </details>

            <!-- Card 5: Accordion Info Sesi & Pengaturan Teknis -->
            <details class="group bg-white dark:bg-[#141416] border border-black dark:border-[#2e2e33] rounded-none p-4 shadow-sm transition">
                <summary class="flex items-center justify-between cursor-pointer list-none select-none font-medium text-xs text-neutral-900 dark:text-white">
                    <div class="flex items-center gap-2">
                        <svg class="w-4 h-4 text-emerald-500" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><circle cx="12" cy="12" r="10"/><line x1="12" y1="16" x2="12" y2="12"/><line x1="12" y1="8" x2="12.01" y2="8"/></svg>
                        <span class="font-bold">Info Sesi &amp; Teknis</span>
                    </div>
                    <svg class="w-4 h-4 text-neutral-400 transform transition-transform duration-200 group-open:rotate-180" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M6 9l6 6 6-6"/></svg>
                </summary>

                <div class="pt-3.5 space-y-3.5 text-xs">
                    <!-- Status Penyimpanan Foto -->
                    <div class="p-3 rounded-none border border-neutral-300 dark:border-neutral-800 bg-neutral-50 dark:bg-neutral-900/50 space-y-2">
                        <div class="flex items-center justify-between">
                            <span class="font-medium text-neutral-700 dark:text-neutral-300">Penyimpanan Foto</span>
                            <span id="vaultModeBadge" class="text-[10px] font-mono px-2 py-0.5 rounded-none border border-black bg-neutral-900 text-white font-bold">
                                {{ $session->is_paid ? 'MODE: CLOUD HD SYNCED' : 'MODE: LOCAL BUFFER (24 JAM)' }}
                            </span>
                        </div>
                        <div class="grid grid-cols-2 gap-2 text-xs font-mono">
                            <div class="p-2 rounded-none bg-white dark:bg-neutral-800 border border-black dark:border-neutral-700">
                                <span class="text-[10px] text-neutral-500 block">BUFFER LOKAL (24 JAM)</span>
                                <strong id="localVaultCountText" class="text-sm text-black dark:text-white">0 Foto HD</strong>
                            </div>
                            <div class="p-2 rounded-none bg-white dark:bg-neutral-800 border border-black dark:border-neutral-700">
                                <span class="text-[10px] text-neutral-500 block">DATABASE SERVER</span>
                                <strong id="dbPhotosCountText" class="text-sm text-black dark:text-white">{{ $session->photos->count() }} Foto HD</strong>
                            </div>
                        </div>
                        <span id="dbStorageNote" class="text-[10px] text-neutral-500 block">
                            {{ $session->is_paid ? 'Tersimpan di Host (7 hari) & siap unduh' : 'Tersimpan lokal 24 jam sebelum pembayaran' }}
                        </span>
                    </div>

                    <!-- Resolusi Preview Stream -->
                    <div class="p-3 rounded-none border border-neutral-300 dark:border-neutral-800 bg-neutral-50 dark:bg-neutral-900/50 flex items-center justify-between gap-2">
                        <div>
                            <span class="font-medium text-neutral-800 dark:text-neutral-200 block">Kualitas Live Preview</span>
                            <span class="text-[10px] text-neutral-500 font-mono" id="activeStreamResBadge">360p Hemat Koneksi</span>
                        </div>
                        <select id="streamResolutionSelect" onchange="changeStreamResolution(this.value)" class="text-xs rounded-full border border-black dark:border-neutral-700 bg-white dark:bg-neutral-800 px-3 py-1 outline-none">
                            <option value="low" selected>360p Hemat Suara</option>
                            <option value="medium">480p Standar</option>
                        </select>
                    </div>

                    <!-- Daftar Peserta Roster -->
                    <div class="space-y-1.5">
                        <span class="font-bold text-[11px] text-neutral-700 dark:text-neutral-300 uppercase tracking-wider block">Daftar Peserta Sesi</span>
                        <ul id="rosterList" class="space-y-1.5">
                            <li class="text-[11px] text-neutral-500">Memuat peserta...</li>
                        </ul>
                    </div>

                    @if ($isHost)
                        <div class="pt-2">
                            <button type="button" id="stopSessionBtn" onclick="stopSessionByHost()" class="w-full py-2.5 rounded-full text-xs font-semibold border border-rose-500 bg-rose-50 hover:bg-rose-600 hover:text-white text-rose-700 transition">
                                {{ $session->is_paid ? 'Selesaikan & Tutup Sesi' : 'Hentikan Sesi' }}
                            </button>
                        </div>
                    @endif
                </div>
            </details>
        </div>
    </div>

    <!-- Hidden / compatibility elements referenced by JS state -->
    <div class="hidden">
        <div id="lifecyclePanel">
            <span id="slotsSelectedBadge"></span>
        </div>
        <div id="slotPickerChips">
            @for ($s = 1; $s <= ($frame->slot_count ?: 2); $s++)
                <button type="button" id="slotChip-{{ $s }}"></button>
            @endfor
        </div>
        <div id="voiceCodecBadge"></div>
        <button type="button" id="toggleCamBtn" onclick="toggleLocalCamera()">Kamera</button>
        <span id="shutterBtnLabel">JEPRET FOTO</span>
        <div id="paymentActionBox"></div>
        <div id="allTakesSection">
            <span id="allTakesCountBadge"></span>
            <div id="allTakesGrid"></div>
        </div>
    </div>
</div>

<!-- ==========================================================================
     4. PERSISTENT FLOATING BOTTOM CONTROL BAR (FIXED DOCK)
     ========================================================================== -->
<div class="fixed bottom-4 left-1/2 -translate-x-1/2 z-50 w-[95%] max-w-4xl bg-white/95 dark:bg-[#141416]/95 backdrop-blur-md border border-black dark:border-[#2e2e33] rounded-full shadow-[0_12px_40px_rgba(0,0,0,0.15)] px-3.5 py-2 sm:px-6 sm:py-2.5 flex items-center justify-between gap-2 sm:gap-4 transition">
    <!-- Kiri: Kamera & Mikrofon Selector (Merah = Mati, Base = Aktif) -->
    <div class="flex items-center gap-1.5 sm:gap-2">
        <!-- Camera Selector / Toggle -->
        <div class="relative">
            <button type="button" id="bottomCameraToggleBtn" onclick="toggleLocalCamera()" class="h-9 px-3.5 rounded-full border border-rose-500 bg-rose-50 text-rose-600 dark:bg-rose-950/40 dark:border-rose-500 dark:text-rose-400 hover:bg-rose-100 text-xs font-medium flex items-center gap-1.5 transition shadow-xs" title="Kamera (Merah = Mati, Base = Aktif)">
                <span id="bottomCameraDot" class="w-2 h-2 rounded-full bg-rose-500"></span>
                <svg id="bottomCameraIcon" class="w-4 h-4 text-rose-500" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                    <path d="M23 19a2 2 0 0 1-2 2H3a2 2 0 0 1-2-2V8a2 2 0 0 1 2-2h4l2-3h6l2 3h4a2 2 0 0 1 2 2z"></path>
                    <circle cx="12" cy="13" r="4"></circle>
                </svg>
                <span class="hidden sm:inline">Kamera</span>
                <span id="bottomCameraStatusText" class="text-[11px] font-mono">Mati</span>
            </button>
        </div>

        <!-- Microphone Selector / Toggle -->
        <div class="relative">
            <button type="button" id="voiceToggleBtn" onclick="toggleVoiceCommunication()" class="h-9 px-3.5 rounded-full border border-rose-500 bg-rose-50 text-rose-600 dark:bg-rose-950/40 dark:border-rose-500 dark:text-rose-400 hover:bg-rose-100 text-xs font-medium flex items-center gap-1.5 transition shadow-xs" title="Mikrofon (Merah = Mati, Base = Aktif)">
                <span id="voiceMicDot" class="w-2 h-2 rounded-full bg-rose-500"></span>
                <svg id="voiceMicIcon" class="w-4 h-4 text-rose-500" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                    <path d="M12 1a3 3 0 0 0-3 3v8a3 3 0 0 0 6 0V4a3 3 0 0 0-3-3z"></path>
                    <path d="M19 10v2a7 7 0 0 1-14 0v-2"></path>
                    <line x1="12" y1="19" x2="12" y2="23"></line>
                    <line x1="8" y1="23" x2="16" y2="23"></line>
                </svg>
                <span id="voiceToggleText" class="hidden sm:inline">Mikrofon Mati</span>
            </button>
            <!-- Push-to-Talk hidden anchor -->
            <button type="button" id="pttBtn" class="hidden"></button>
        </div>

        <!-- Audio Volume Indicator Bar -->
        <div class="hidden xl:flex items-center gap-1.5 px-2.5 py-1 bg-neutral-100 dark:bg-neutral-800 border border-black dark:border-neutral-700 rounded-full text-[10px]">
            <div class="w-12 h-1.5 bg-neutral-200 dark:bg-neutral-700 rounded-full overflow-hidden">
                <div id="voiceVolumeBar" class="h-full bg-emerald-500 transition-all duration-75" style="width: 0%"></div>
            </div>
        </div>
    </div>

    <!-- Tengah: Start Sesi / Live Badge & Primary Shutter Button -->
    <div class="flex items-center gap-2.5 sm:gap-3">
        @if ($isHost)
            <button
                type="button"
                id="dockStartSessionBtn"
                onclick="startFourMinuteSession()"
                class="{{ $session->status === 'in_progress' || $session->is_paid ? 'hidden' : 'inline-flex' }} items-center gap-1.5 px-3.5 py-2 rounded-full text-xs font-semibold bg-black hover:bg-emerald-600 text-white border border-black dark:border-white transition cursor-pointer shadow-xs shrink-0"
                title="Mulai Sesi Foto 4 Menit untuk mengaktifkan tombol jepret"
            >
                <svg class="w-3.5 h-3.5" viewBox="0 0 24 24" fill="currentColor"><polygon points="6 4 20 12 6 20 6 4"/></svg>
                <span class="start-btn-label">Mulai Sesi</span>
            </button>
        @else
            <span id="dockGuestWaitBadge" class="{{ $session->status === 'in_progress' || $session->is_paid ? 'hidden' : 'inline-flex' }} items-center gap-1.5 px-3 py-1 rounded-full text-[11px] font-semibold bg-amber-50 dark:bg-amber-950/60 text-amber-900 dark:text-amber-300 border border-black dark:border-amber-700">
                <span class="w-2 h-2 rounded-full bg-amber-500 animate-pulse"></span>
                <span>Menunggu Host</span>
            </span>
        @endif

        <span id="dockLiveBadge" class="{{ $session->status === 'in_progress' ? 'inline-flex' : 'hidden' }} items-center gap-1.5 px-3 py-1 rounded-full text-xs font-semibold bg-emerald-50 dark:bg-emerald-950/60 text-emerald-800 dark:text-emerald-300 border border-black dark:border-emerald-700">
            <span class="w-2 h-2 rounded-full bg-emerald-500 animate-pulse"></span>
            <span>Live</span>
        </span>

        <!-- Primary Capture Button (Aktif setelah Host menekan Mulai Sesi) -->
        <button
            type="button"
            id="shutterBtn"
            onclick="handleHostShutterClick()"
            aria-label="Jepret Foto"
            {{ $session->status === 'in_progress' ? '' : 'disabled' }}
            title="{{ $session->status === 'in_progress' ? 'Jepret Foto (Klik untuk memotret serentak)' : 'Tekan Mulai Sesi terlebih dahulu untuk mengaktifkan tombol jepret' }}"
            class="w-13 h-13 sm:w-14 sm:h-14 rounded-full border-2 flex items-center justify-center transition-all transform shrink-0 {{ $session->status === 'in_progress' ? 'bg-emerald-500 hover:bg-emerald-600 active:scale-95 shadow-lg border-black dark:border-white text-white ring-4 ring-emerald-500/20 cursor-pointer' : 'bg-neutral-200 dark:bg-neutral-800 border-neutral-400 dark:border-neutral-600 text-neutral-400 dark:text-neutral-500 cursor-not-allowed opacity-70' }}"
        >
            <svg class="w-6 h-6 sm:w-7 sm:h-7" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                <path d="M23 19a2 2 0 0 1-2 2H3a2 2 0 0 1-2-2V8a2 2 0 0 1 2-2h4l2-3h6l2 3h4a2 2 0 0 1 2 2z"></path>
                <circle cx="12" cy="13" r="4"></circle>
            </svg>
        </button>
    </div>

    <!-- Kanan: Timer, Volume & Fullscreen -->
    <div class="flex items-center gap-2 sm:gap-3">
        <!-- Session Countdown Timer in Dock -->
        <div class="flex items-center gap-1.5 text-neutral-800 dark:text-neutral-200">
            <svg class="w-4 h-4 text-neutral-500" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                <circle cx="12" cy="12" r="10"></circle>
                <polyline points="12 6 12 12 16 14"></polyline>
            </svg>
            <span id="bottomTimerDisplay" class="font-mono font-bold text-xs sm:text-sm text-neutral-900 dark:text-white">04:00</span>
        </div>

        <!-- Volume Range Slider -->
        <div class="hidden md:flex items-center gap-2 pl-2 border-l border-neutral-300 dark:border-neutral-800">
            <svg class="w-4 h-4 text-neutral-500 shrink-0" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                <polygon points="11 5 6 9 2 9 2 15 6 15 11 19 11 5"></polygon>
                <path d="M15.54 8.46a5 5 0 0 1 0 7.07"></path>
                <path d="M19.07 4.93a10 10 0 0 1 0 14.14"></path>
            </svg>
            <input type="range" min="0" max="100" value="80" oninput="setRoomVolume(this.value)" class="w-16 lg:w-20 accent-emerald-500 h-1.5 bg-neutral-200 dark:bg-neutral-700 rounded-lg cursor-pointer" title="Volume Suara Ruangan">
        </div>

        <!-- Fullscreen Button (Hides Header & Footer) -->
        <button type="button" onclick="toggleFullscreen()" class="w-9 h-9 rounded-full border border-black dark:border-neutral-700 hover:bg-neutral-100 dark:hover:bg-neutral-800 flex items-center justify-center text-neutral-800 dark:text-neutral-200 transition" title="Layar Penuh (Fokus Foto)">
            <svg class="w-4 h-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                <path d="M8 3H5a2 2 0 0 0-2 2v3m18 0V5a2 2 0 0 0-2-2h-3m0 18h3a2 2 0 0 0 2-2v-3M3 16v3a2 2 0 0 0 2 2h3"></path>
            </svg>
        </button>
    </div>
</div>

<!-- ==========================================================================
     MODAL STEP 6: PAYMENT TOKEN
     ========================================================================== -->
<div id="modal-token-payment" class="fixed inset-0 z-50 hidden items-center justify-center p-4 bg-black/60 backdrop-blur-xs">
    <div class="bg-white dark:bg-[#141416] border border-black dark:border-[#2e2e33] rounded-none max-w-md w-full p-6 sm:p-7 flex flex-col shadow-2xl animate-fade-in space-y-4">
        <div class="flex items-center justify-between pb-3 border-b border-black dark:border-neutral-800">
            <div class="flex items-center gap-2">
                <span class="w-2.5 h-2.5 rounded-full bg-emerald-500"></span>
                <h3 class="font-bold text-lg text-neutral-900 dark:text-white font-sans">Pembayaran Token Sesi Foto</h3>
            </div>
            <button type="button" onclick="closePaymentModal()" class="w-8 h-8 rounded-full border border-black dark:border-neutral-700 flex items-center justify-center text-neutral-600 hover:text-black dark:hover:text-white transition">&times;</button>
        </div>

        <div class="p-4 rounded-none bg-neutral-50 dark:bg-neutral-900/60 border border-black dark:border-neutral-800 space-y-2.5 text-xs">
            <div class="flex items-center justify-between">
                <span class="text-neutral-500">NAMA SESI:</span>
                <strong class="text-neutral-900 dark:text-white">{{ $session->title }}</strong>
            </div>
            <div class="flex items-center justify-between">
                <span class="text-neutral-500">BIAYA UNLOCK &amp; SIMPAN HD:</span>
                <span class="font-mono font-bold px-2 py-0.5 rounded-full border border-black bg-emerald-100 dark:bg-emerald-950 text-emerald-800 dark:text-emerald-200">{{ $session->unlock_cost ?: 1 }} Token</span>
            </div>
            <div class="flex items-center justify-between pt-2 border-t border-neutral-300 dark:border-neutral-700">
                <span class="text-neutral-500">SALDO DOMPET ANDA:</span>
                <strong class="font-mono text-sm text-neutral-900 dark:text-white" id="userWalletBalanceText">{{ $walletBalance }} Token</strong>
            </div>
        </div>

        <div class="p-3 rounded-none bg-emerald-50/80 dark:bg-emerald-950/40 border border-black dark:border-emerald-800 text-[11px] text-emerald-950 dark:text-emerald-200 leading-relaxed">
            Setelah pembayaran selesai, Anda dapat langsung mengunduh hasil foto HD di bilik ini atau <strong>langsung menutup bilik foto</strong> dan mengunduhnya kapan saja dari Galeri akun Host.
        </div>

        <div class="p-2.5 rounded-none bg-rose-50 dark:bg-rose-950/40 border border-rose-500 text-[11px] font-mono text-rose-900 dark:text-rose-200">
            ⏱ Sisa waktu pembayaran: <strong id="paymentModalTimer">--:--</strong> &bull; jika belum dibayar, foto tersimpan di perangkat lokal selama 24 jam.
        </div>

        <div id="paymentErrorBox" class="hidden p-3 rounded-none bg-rose-50 border border-rose-500 text-xs text-rose-800 font-mono"></div>

        <div class="space-y-2 pt-1">
            <button type="button" id="confirmPayBtn" onclick="processTokenPayment(false)" class="w-full py-3 rounded-full text-xs font-bold bg-emerald-600 hover:bg-emerald-700 text-white border border-black shadow-sm flex items-center justify-center gap-2 transition">
                <span>Bayar {{ $session->unlock_cost ?: 1 }} Token &amp; Kumpulkan Foto HD &rarr;</span>
            </button>

            <div class="flex items-center gap-2">
                <button type="button" onclick="processTokenPayment(true)" class="flex-1 py-2 rounded-full text-[11px] font-medium border border-black dark:border-neutral-700 bg-neutral-100 dark:bg-neutral-800 hover:bg-neutral-200 text-neutral-800 dark:text-neutral-200 transition">
                    🎁 Klaim 5 Token Demo
                </button>
                @auth
                    <a href="{{ route('topup.index') }}" class="flex-1 py-2 rounded-full text-[11px] font-medium border border-black dark:border-neutral-700 bg-white dark:bg-neutral-800 text-center text-neutral-800 dark:text-neutral-200 hover:bg-neutral-100 transition">
                        Top-Up Token &rarr;
                    </a>
                @endauth
            </div>
        </div>
    </div>
</div>

<script>
    // --- Data Konfigurasi Sesi & Frame ---
    const sessionUuid = "{{ $session->uuid }}";
    const sessionCode = "{{ $session->session_code }}";
    const isHostUser = @json($isHost);
    const frameOverlayUrl = "{{ $frame->overlay_url }}";
    const layoutConfig = @json($frame->layout_config ?? ['canvas' => ['width' => 800, 'height' => 1200], 'slots' => []]);
    const totalSlotCount = {{ $frame->slot_count ?: 2 }};
    let isSessionPaid = @json((bool) $session->is_paid);
    let sessionStatus = "{{ $session->status }}";
    let remainingSeconds = {{ $session->remainingSeconds() }};
    let timerRunning = @json($session->status === 'in_progress' && $session->started_at !== null);
    let lastShutterTriggerId = null;

    // State Bilik Foto & Local-First HD Buffer (IndexedDB + Memory)
    let activeSlotIndex = 1;
    let localStream = null;
    let isCameraRunning = false;
    let isMirrored = true;
    let layerZIndex = layoutConfig?.layer_mode || 'frame_on_top';
    let currentFilter = 'normal';
    let currentStreamRes = 'low'; // 'low' = 480x360 @ 15fps
    let slotPhotos = {};      // Image objects untuk render kanvas
    let localHdVault = {};    // Buffer HD DataURL terbaru per slot
    let currentTakeNumber = {{ (int) ($session->current_take ?: 0) }};
    let allSessionTakes = []; // Menyimpan seluruh hasil jepretan selama sesi 4 menit
    const uploadedTakeKeys = new Set();
    let frameOverlayImage = null;

    // Komunikasi Suara Efisien (WebRTC Audio + AudioContext Analyzer + BroadcastChannel)
    let voiceStream = null;
    let isVoiceActive = false;
    let audioCtx = null;
    let analyser = null;
    let voiceAnimFrame = null;
    let peerConn = null;
    const roomChannel = ('BroadcastChannel' in window) ? new BroadcastChannel(`seframe_room_${sessionUuid}`) : null;

    const canvas = document.getElementById('compositorCanvas');
    const ctx = canvas.getContext('2d');
    let currentSlotAssignments = @json($session->slot_assignments ?? []);
    const peerSlotMap = {};

    function getMySlotVideoElement() {
        if (!mySlotNumber) return null;
        return document.getElementById(`slotVideo-${mySlotNumber}`);
    }

    // Toggle dropdown menu opsi sesi
    function toggleOptionsMenu() {
        const dd = document.getElementById('sessionOptionsMenuDropdown');
        if (dd) dd.classList.toggle('hidden');
    }

    document.addEventListener('click', (e) => {
        const container = document.getElementById('sessionOptionsMenuContainer');
        const dd = document.getElementById('sessionOptionsMenuDropdown');
        if (container && dd && !container.contains(e.target)) {
            dd.classList.add('hidden');
        }
    });

    function updateFullscreenLayout() {
        const isFs = Boolean(document.fullscreenElement);
        const appHeader = document.querySelector('header');
        const appFooter = document.querySelector('footer');
        if (appHeader) {
            appHeader.classList.toggle('hidden', isFs);
        }
        if (appFooter) {
            appFooter.classList.toggle('hidden', isFs);
        }
    }

    async function toggleFullscreen() {
        try {
            if (!document.fullscreenElement) {
                await document.documentElement.requestFullscreen();
            } else {
                if (document.exitFullscreen) {
                    await document.exitFullscreen();
                }
            }
        } catch (e) {
            console.warn('Fullscreen toggle:', e);
        }
        updateFullscreenLayout();
    }

    document.addEventListener('fullscreenchange', updateFullscreenLayout);
    document.addEventListener('webkitfullscreenchange', updateFullscreenLayout);

    function setRoomVolume(val) {
        const pct = val / 100;
        for (let s = 1; s <= totalSlotCount; s++) {
            const v = document.getElementById(`slotVideo-${s}`);
            if (v && v !== getMySlotVideoElement()) {
                v.volume = pct;
            }
        }
    }

    function openStudioSettings() {
        const details = document.querySelector('details.group:last-of-type');
        if (details) {
            details.open = !details.open;
            details.scrollIntoView({ behavior: 'smooth' });
        }
    }

    let currentTakeViewIndex = 0;
    function navigateTakes(direction) {
        if (!allSessionTakes.length) return;
        currentTakeViewIndex = Math.max(0, Math.min(allSessionTakes.length - 1, currentTakeViewIndex + direction));
        const item = allSessionTakes[currentTakeViewIndex];
        const display = document.getElementById('takePaginationDisplay');
        if (display) {
            display.textContent = `${currentTakeViewIndex + 1} / ${allSessionTakes.length}`;
        }
        if (item && !item.is_composite && item.slot_number) {
            loadPhotoIntoSlot(item.slot_number, item.hd_data_url, false);
        }
    }

    // =========================================================================
    // INISIALISASI INDEXEDDB UNTUK PENYIMPANAN LOKAL PERANGKAT SEBELUM BAYAR
    // =========================================================================
    const IDB_NAME = 'seframe_local_hd_vault';
    const IDB_STORE = 'hd_photos';
    let idbDatabase = null;

    function initIndexedDbVault() {
        if (!('indexedDB' in window)) return;
        const req = indexedDB.open(IDB_NAME, 1);
        req.onupgradeneeded = (e) => {
            const db = e.target.result;
            if (!db.objectStoreNames.contains(IDB_STORE)) {
                db.createObjectStore(IDB_STORE, { keyPath: 'id' });
            }
        };
        req.onsuccess = (e) => {
            idbDatabase = e.target.result;
            restoreLocalHdPhotosFromIndexedDb();
        };
    }

    function saveHdToLocalIndexedDb(slotNum, hdDataUrl, takeNum = null, isComposite = false) {
        const effectiveTake = takeNum || Math.max(1, currentTakeNumber);
        if (!isComposite) {
            localHdVault[slotNum] = hdDataUrl;
        }

        const takeEntryId = isComposite
            ? `${sessionUuid}_take_${effectiveTake}_composite`
            : `${sessionUuid}_take_${effectiveTake}_slot_${slotNum}`;

        const existingIdx = allSessionTakes.findIndex(t => t.id === takeEntryId);
        const takeRecord = {
            id: takeEntryId,
            session_uuid: sessionUuid,
            slot_number: slotNum,
            take_number: effectiveTake,
            is_composite: isComposite,
            hd_data_url: hdDataUrl,
            saved_at: Date.now()
        };
        if (existingIdx >= 0) {
            allSessionTakes[existingIdx] = takeRecord;
        } else {
            allSessionTakes.push(takeRecord);
        }

        updateLocalVaultCounter();
        renderAllTakesGallery();

        if (!idbDatabase) return;
        try {
            const tx = idbDatabase.transaction([IDB_STORE], 'readwrite');
            const store = tx.objectStore(IDB_STORE);
            store.put(takeRecord);
            if (!isComposite) {
                store.put({
                    id: `${sessionUuid}_slot_${slotNum}`,
                    session_uuid: sessionUuid,
                    slot_number: slotNum,
                    take_number: effectiveTake,
                    is_composite: false,
                    hd_data_url: hdDataUrl,
                    saved_at: Date.now()
                });
            }
        } catch (err) {
            console.warn('IndexedDB write fallback to memory:', err);
        }
    }

    function restoreLocalHdPhotosFromIndexedDb() {
        if (!idbDatabase) return;
        try {
            const tx = idbDatabase.transaction([IDB_STORE], 'readwrite');
            const store = tx.objectStore(IDB_STORE);
            const allReq = store.getAll();
            allReq.onsuccess = () => {
                const now = Date.now();
                const rawRows = (allReq.result || []).filter(r => r && r.session_uuid === sessionUuid);
                const validRows = [];

                rawRows.forEach(r => {
                    const isExpired = !isSessionPaid && r.saved_at && (now - r.saved_at > 24 * 3600 * 1000);
                    if (isExpired) {
                        try { store.delete(r.id); } catch (err) {}
                    } else if (r.hd_data_url) {
                        validRows.push(r);
                    }
                });

                validRows.sort((a, b) => (a.saved_at || 0) - (b.saved_at || 0));
                validRows.forEach(r => {
                    if (r.id && r.id.includes('_take_')) {
                        if (!allSessionTakes.some(t => t.id === r.id)) {
                            allSessionTakes.push(r);
                        }
                        if (r.take_number && r.take_number > currentTakeNumber) {
                            currentTakeNumber = r.take_number;
                        }
                    }
                    if (!r.is_composite && r.slot_number >= 1 && r.slot_number <= totalSlotCount) {
                        localHdVault[r.slot_number] = r.hd_data_url;
                        loadPhotoIntoSlot(r.slot_number, r.hd_data_url, false);
                    }
                });
                updateLocalVaultCounter();
                updateLocalVault24hDisplay();
                renderAllTakesGallery();
            };
        } catch (e) {}
    }

    function updateLocalVaultCounter() {
        const count = Math.max(Object.keys(localHdVault).length, allSessionTakes.length);
        const el = document.getElementById('localVaultCountText');
        if (el) el.textContent = `${count} Foto HD`;
        const pagination = document.getElementById('takePaginationDisplay');
        if (pagination) {
            pagination.textContent = `${Math.min(1, allSessionTakes.length)} / ${Math.max(1, allSessionTakes.length)}`;
        }
        updateLocalVault24hDisplay();
    }

    function updateLocalVault24hDisplay() {
        const el = document.getElementById('localExpiryCountdown');
        const box = document.getElementById('localVaultNoticeBox');
        if (!el || !box) return;

        if (isSessionPaid) {
            box.classList.add('hidden');
            box.classList.remove('flex');
            return;
        }

        box.classList.remove('hidden');
        box.classList.add('flex');

        if (!allSessionTakes.length) {
            el.textContent = '24 Jam Tersedia';
            return;
        }

        const oldest = allSessionTakes.reduce((min, t) => Math.min(min, t.saved_at || Date.now()), Date.now());
        const elapsedSec = Math.floor((Date.now() - oldest) / 1000);
        const total24hSec = 24 * 3600;
        const leftSec = Math.max(0, total24hSec - elapsedSec);

        if (leftSec === 0) {
            el.textContent = 'Kedaluwarsa (24 Jam Habis)';
            el.className = 'font-mono text-[11px] text-rose-500 font-bold shrink-0';
            purgeExpiredLocalIndexedDb();
        } else {
            const hours = Math.floor(leftSec / 3600);
            const mins = Math.floor((leftSec % 3600) / 60);
            const secs = leftSec % 60;
            el.textContent = `${hours}j ${mins}m ${secs}d tersisa`;
            el.className = 'font-mono text-[11px] text-neutral-600 dark:text-neutral-400 font-semibold shrink-0';
        }
    }

    function purgeExpiredLocalIndexedDb() {
        if (!idbDatabase || isSessionPaid) return;
        try {
            const tx = idbDatabase.transaction([IDB_STORE], 'readwrite');
            const store = tx.objectStore(IDB_STORE);
            const allReq = store.getAll();
            allReq.onsuccess = () => {
                const rows = allReq.result || [];
                rows.forEach(r => {
                    if (r && r.session_uuid === sessionUuid) {
                        store.delete(r.id);
                    }
                });
            };
        } catch (e) {}
        allSessionTakes = [];
        localHdVault = {};
        renderAllTakesGallery();
        updateLocalVaultCounter();
    }

    function renderAllTakesGallery() {
        const grid = document.getElementById('allTakesGrid');
        const badge = document.getElementById('allTakesCountBadge');
        if (!grid) return;

        const items = allSessionTakes.slice().sort((a, b) => (b.saved_at || 0) - (a.saved_at || 0));
        if (badge) {
            badge.textContent = `${items.length} Jepretan`;
        }

        grid.replaceChildren();
        if (!items.length) {
            const empty = document.createElement('div');
            empty.className = 'col-span-full text-xs text-neutral-400 text-center py-2';
            empty.textContent = 'Belum ada jepretan tersimpan.';
            grid.appendChild(empty);
            return;
        }

        items.forEach((item) => {
            const card = document.createElement('div');
            card.className = 'border border-neutral-200 dark:border-neutral-700 bg-white dark:bg-neutral-800 p-1 rounded-lg flex flex-col gap-1 shadow-xs';

            const img = document.createElement('img');
            img.src = item.hd_data_url;
            img.alt = item.is_composite ? `Strip #${item.take_number}` : `Take #${item.take_number} Kotak #${item.slot_number}`;
            img.className = 'w-full h-12 object-cover rounded border border-neutral-100 cursor-pointer';
            img.title = 'Klik untuk memuat ke Kotak #' + item.slot_number;
            img.addEventListener('click', () => {
                if (!item.is_composite && item.slot_number) {
                    loadPhotoIntoSlot(item.slot_number, item.hd_data_url, false);
                    showToast(`Memuat Jepretan #${item.take_number} ke Kotak #${item.slot_number}`);
                }
            });

            const meta = document.createElement('div');
            meta.className = 'flex items-center justify-between gap-1 text-[9px] font-mono';
            const label = document.createElement('span');
            label.className = 'truncate font-bold text-neutral-700 dark:text-neutral-300';
            label.textContent = item.is_composite
                ? `Strip #${item.take_number}`
                : `Take #${item.take_number}•K${item.slot_number}`;

            const dlBtn = document.createElement('button');
            dlBtn.type = 'button';
            dlBtn.className = 'px-1 py-0.2 bg-emerald-100 rounded text-emerald-800 font-bold hover:bg-emerald-200';
            dlBtn.textContent = '⬇';
            dlBtn.title = 'Unduh jepretan ini';
            dlBtn.addEventListener('click', () => {
                if (!isSessionPaid) {
                    openPaymentModal();
                    return;
                }
                const a = document.createElement('a');
                const ext = item.is_composite ? 'png' : 'jpg';
                a.download = `SEFRAME-${sessionCode}-TAKE${item.take_number}-${item.is_composite ? 'STRIP' : 'KOTAK' + item.slot_number}.${ext}`;
                a.href = item.hd_data_url;
                a.click();
            });

            meta.append(label, dlBtn);
            card.append(img, meta);
            grid.appendChild(card);
        });
    }

    function downloadAllSessionTakes() {
        if (!isSessionPaid) {
            openPaymentModal();
            return;
        }
        downloadCompositeImage();
        const slotTakes = allSessionTakes.filter(t => !t.is_composite);
        slotTakes.forEach((item, idx) => {
            setTimeout(() => {
                const a = document.createElement('a');
                a.download = `SEFRAME-${sessionCode}-TAKE${item.take_number}-KOTAK${item.slot_number}.jpg`;
                a.href = item.hd_data_url;
                a.click();
            }, (idx + 1) * 220);
        });
        showToast(`📥 Mengunduh strip HD & ${slotTakes.length} hasil jepretan sesi!`);
    }

    // Inisialisasi Kanvas & Loop Kamera
    window.addEventListener('DOMContentLoaded', async () => {
        updateCameraUI(false);
        updateVoiceUI(false);
        initIndexedDbVault();
        loadFrameOverlay();
        setLayerZIndex(layerZIndex);
        initTimerLoop();
        initRoomSyncPolling();
        setupSpacebarPushToTalk();
        applySlotAssignmentsUI(currentSlotAssignments);
        if (isSessionPaid) {
            unlockPaidUiState();
        }
        await startLocalCamera();
        startLiveCall();
        startLiveFrameSyncLoop();
    });

    // 1. Muat Gambar Bingkai PNG
    function loadFrameOverlay() {
        frameOverlayImage = new Image();
        frameOverlayImage.crossOrigin = 'anonymous';
        frameOverlayImage.onload = () => renderComposite();
        frameOverlayImage.onerror = () => {
            frameOverlayImage.src = "{{ asset('images/default-photo.jpg') }}";
        };
        frameOverlayImage.src = frameOverlayUrl;
    }

    // =========================================================================
    // KAMERA KONTROL & SINKRONISASI BINDING
    // =========================================================================
    function bindLocalCameraToMySlot(previousSlot = null) {
        if (previousSlot && previousSlot !== mySlotNumber) {
            const oldVideo = document.getElementById(`slotVideo-${previousSlot}`);
            if (oldVideo && (!oldVideo.dataset.peer || oldVideo.dataset.peer === rtcPeerId)) {
                oldVideo.srcObject = null;
                oldVideo.classList.add('hidden');
                delete oldVideo.dataset.peer;
            }
            document.getElementById(`slotMyBadge-${previousSlot}`)?.classList.add('hidden');
            document.getElementById(`slotCamOffState-${previousSlot}`)?.classList.add('hidden');
            document.getElementById(`slotSpeakingBadge-${previousSlot}`)?.classList.add('hidden');
            document.getElementById(`cameraSlotCard-${previousSlot}`)?.classList.remove('ring-2', 'ring-emerald-500');

            const oldImg = document.getElementById(`slotLiveImg-${previousSlot}`);
            const hasRemoteImg = oldImg && !oldImg.classList.contains('hidden') && oldImg.getAttribute('src');
            if (!hasRemoteImg) {
                document.getElementById(`slotPlaceholder-${previousSlot}`)?.classList.remove('hidden');
                const oldDot = document.getElementById(`slotCameraDot-${previousSlot}`);
                if (oldDot) oldDot.className = 'w-2 h-2 rounded-full bg-amber-400';
                const assignName = currentSlotAssignments[String(previousSlot)]?.owner_name || `Kotak #${previousSlot}`;
                const oldBadge = document.getElementById(`slotCameraBadge-${previousSlot}`);
                if (oldBadge) oldBadge.textContent = `Kotak #${previousSlot} • ${assignName}`;
            }
        }

        for (let s = 1; s <= totalSlotCount; s++) {
            const card = document.getElementById(`cameraSlotCard-${s}`);
            if (card) {
                if (s === mySlotNumber) {
                    card.classList.add('ring-2', 'ring-emerald-500');
                } else {
                    card.classList.remove('ring-2', 'ring-emerald-500');
                }
            }
            const badge = document.getElementById(`slotMyBadge-${s}`);
            if (badge) {
                badge.classList.toggle('hidden', s !== mySlotNumber);
            }
        }

        if (!mySlotNumber) {
            return;
        }

        const myVideo = getMySlotVideoElement();
        const myPlaceholder = document.getElementById(`slotPlaceholder-${mySlotNumber}`);
        const myLiveImg = document.getElementById(`slotLiveImg-${mySlotNumber}`);
        const myCamBadge = document.getElementById(`slotCameraBadge-${mySlotNumber}`);
        const myDot = document.getElementById(`slotCameraDot-${mySlotNumber}`);
        const myCamOff = document.getElementById(`slotCamOffState-${mySlotNumber}`);

        if (myCamBadge) {
            myCamBadge.textContent = `Kotak #${mySlotNumber} • ${myDisplayName} (Anda)`;
        }
        if (myDot) {
            myDot.className = isCameraRunning
                ? 'w-2 h-2 rounded-full bg-emerald-400'
                : 'w-2 h-2 rounded-full bg-rose-400';
        }

        if (myLiveImg) {
            myLiveImg.classList.add('hidden');
        }

        if (isCameraRunning && localStream && myVideo) {
            myVideo.dataset.peer = rtcPeerId;
            myVideo.muted = true;
            myVideo.style.transform = isMirrored ? 'scaleX(-1)' : 'scaleX(1)';
            if (myVideo.srcObject !== localStream) {
                myVideo.srcObject = localStream;
            }
            myVideo.classList.remove('hidden');
            myVideo.play().catch(() => {});
            myPlaceholder?.classList.add('hidden');
            myCamOff?.classList.add('hidden');
        } else {
            if (myVideo) {
                myVideo.srcObject = null;
                myVideo.classList.add('hidden');
            }
            myPlaceholder?.classList.add('hidden');
            myCamOff?.classList.remove('hidden');
        }

        updateCameraUI(isCameraRunning);
        updateVoiceUI(isVoiceActive);
    }

    function updateCameraUI(isRunning) {
        const btn = document.getElementById('bottomCameraToggleBtn');
        const txt = document.getElementById('bottomCameraStatusText');
        const dot = document.getElementById('bottomCameraDot');
        const icon = document.getElementById('bottomCameraIcon');

        if (isRunning) {
            if (btn) {
                btn.className = 'h-9 px-3.5 rounded-full border border-black dark:border-neutral-700 bg-white dark:bg-neutral-800 text-neutral-900 dark:text-neutral-100 hover:bg-neutral-50 dark:hover:bg-neutral-700 text-xs font-medium flex items-center gap-1.5 transition shadow-xs';
            }
            if (dot) dot.className = 'w-2 h-2 rounded-full bg-emerald-500 animate-pulse';
            if (icon) icon.className = 'w-4 h-4 text-neutral-900 dark:text-white';
            if (txt) txt.textContent = 'Aktif';
        } else {
            if (btn) {
                btn.className = 'h-9 px-3.5 rounded-full border border-rose-500 bg-rose-50 text-rose-600 dark:bg-rose-950/40 dark:border-rose-500 dark:text-rose-400 hover:bg-rose-100 text-xs font-medium flex items-center gap-1.5 transition shadow-xs';
            }
            if (dot) dot.className = 'w-2 h-2 rounded-full bg-rose-500';
            if (icon) icon.className = 'w-4 h-4 text-rose-500';
            if (txt) txt.textContent = 'Mati';
        }

        for (let s = 1; s <= totalSlotCount; s++) {
            const slotBtn = document.getElementById(`slotCamBtn-${s}`);
            if (slotBtn) {
                if (s === mySlotNumber && isRunning) {
                    slotBtn.className = 'w-8 h-8 rounded-full bg-white/95 hover:bg-white text-neutral-900 border border-black dark:border-neutral-700 flex items-center justify-center transition shadow-xs';
                } else if (s === mySlotNumber) {
                    slotBtn.className = 'w-8 h-8 rounded-full bg-rose-600/90 hover:bg-rose-700 text-white border border-rose-400 flex items-center justify-center transition shadow-xs';
                }
            }
        }
    }

    function updateVoiceUI(isActive) {
        const btn = document.getElementById('voiceToggleBtn');
        const txt = document.getElementById('voiceToggleText');
        const dot = document.getElementById('voiceMicDot');
        const icon = document.getElementById('voiceMicIcon');

        if (isActive) {
            if (btn) {
                btn.className = 'h-9 px-3.5 rounded-full border border-black dark:border-neutral-700 bg-white dark:bg-neutral-800 text-neutral-900 dark:text-neutral-100 hover:bg-neutral-50 dark:hover:bg-neutral-700 text-xs font-medium flex items-center gap-1.5 transition shadow-xs';
            }
            if (dot) dot.className = 'w-2 h-2 rounded-full bg-emerald-500 animate-pulse';
            if (icon) icon.className = 'w-4 h-4 text-neutral-900 dark:text-white';
            if (txt) txt.textContent = 'Mikrofon Aktif';
        } else {
            if (btn) {
                btn.className = 'h-9 px-3.5 rounded-full border border-rose-500 bg-rose-50 text-rose-600 dark:bg-rose-950/40 dark:border-rose-500 dark:text-rose-400 hover:bg-rose-100 text-xs font-medium flex items-center gap-1.5 transition shadow-xs';
            }
            if (dot) dot.className = 'w-2 h-2 rounded-full bg-rose-500';
            if (icon) icon.className = 'w-4 h-4 text-rose-500';
            if (txt) txt.textContent = 'Mikrofon Mati';
        }

        for (let s = 1; s <= totalSlotCount; s++) {
            const slotBtn = document.getElementById(`slotMicBtn-${s}`);
            if (slotBtn) {
                if (s === mySlotNumber && isActive) {
                    slotBtn.className = 'w-8 h-8 rounded-full bg-white/95 hover:bg-white text-neutral-900 border border-black dark:border-neutral-700 flex items-center justify-center transition shadow-xs';
                } else if (s === mySlotNumber) {
                    slotBtn.className = 'w-8 h-8 rounded-full bg-rose-600/90 hover:bg-rose-700 text-white border border-rose-400 flex items-center justify-center transition shadow-xs';
                }
            }
        }
    }

    async function startLocalCamera() {
        try {
            if (!navigator.mediaDevices || typeof navigator.mediaDevices.getUserMedia !== 'function') {
                isCameraRunning = false;
                bindLocalCameraToMySlot();
                updateCameraUI(false);
                if (typeof showToast === 'function') {
                    showToast('Kamera diblokir browser pada HTTP lokal. Gunakan HTTPS (herd share / cloudflared) atau unggah foto.', 'warning', 6000);
                }
                return;
            }

            if (localStream) {
                localStream.getTracks().forEach(t => t.stop());
            }

            const videoConstraints = currentStreamRes === 'low'
                ? { width: { ideal: 480 }, height: { ideal: 360 }, frameRate: { ideal: 15, max: 15 }, facingMode: 'user' }
                : { width: { ideal: 640 }, height: { ideal: 480 }, frameRate: { ideal: 20, max: 24 }, facingMode: 'user' };

            localStream = await navigator.mediaDevices.getUserMedia({
                video: videoConstraints,
                audio: false
            });
            isCameraRunning = true;
            bindLocalCameraToMySlot();
            syncOutgoingVideoTrack();
            updateCameraUI(true);

            const activeResBadge = document.getElementById('activeStreamResBadge');
            if (activeResBadge) {
                activeResBadge.textContent = currentStreamRes === 'low'
                    ? '360p Hemat Koneksi'
                    : '480p Standar';
            }
        } catch (err) {
            console.warn('Gagal mengakses kamera:', err);
            isCameraRunning = false;
            bindLocalCameraToMySlot();
            updateCameraUI(false);
        }
    }

    function changeStreamResolution(mode) {
        currentStreamRes = mode;
        if (isCameraRunning) {
            startLocalCamera();
            showToast(mode === 'low'
                ? 'Resolusi live disesuaikan ke 360p (15fps) agar suara tetap lancar.'
                : 'Resolusi live disesuaikan ke 480p.');
        }
    }

    function toggleLocalCamera() {
        if (isCameraRunning && localStream) {
            localStream.getTracks().forEach(t => t.stop());
            localStream = null;
            isCameraRunning = false;
            syncOutgoingVideoTrack();
            bindLocalCameraToMySlot();
            updateCameraUI(false);
            showToast('Kamera dimatikan.');
        } else {
            startLocalCamera();
            showToast('Kamera diaktifkan.');
        }
    }

    function flipLocalCamera() {
        isMirrored = !isMirrored;
        const myVideo = getMySlotVideoElement();
        if (myVideo) {
            myVideo.style.transform = isMirrored ? 'scaleX(-1)' : 'scaleX(1)';
        }
    }

    // =========================================================================
    // KOMUNIKASI SUARA (VOICE CHAT & PTT)
    // =========================================================================
    async function toggleVoiceCommunication() {
        if (!isVoiceActive) {
            try {
                voiceStream = await ensureMicStream();
                voiceStream.getAudioTracks().forEach(t => t.enabled = true);

                isVoiceActive = true;
                updateVoiceUI(true);

                startVoiceLevelMonitor(voiceStream);

                if (currentStreamRes !== 'low') {
                    const sel = document.getElementById('streamResolutionSelect');
                    if (sel) sel.value = 'low';
                    changeStreamResolution('low');
                }

                syncPreviewAndVoiceToServer({ voice_active: true });
                showToast('Mikrofon aktif.');
            } catch (e) {
                showToast('Gagal mengakses mikrofon. Pastikan izin mikrofon diberikan.');
            }
        } else {
            stopVoiceCommunication();
        }
    }

    function stopVoiceCommunication() {
        if (voiceStream) {
            voiceStream.getAudioTracks().forEach(t => t.enabled = false);
        }
        if (voiceAnimFrame) cancelAnimationFrame(voiceAnimFrame);
        isVoiceActive = false;
        updateVoiceUI(false);

        const vol = document.getElementById('voiceVolumeBar');
        if (vol) vol.style.width = '0%';
        for (let s = 1; s <= totalSlotCount; s++) {
            document.getElementById(`slotSpeakingBadge-${s}`)?.classList.add('hidden');
        }

        syncPreviewAndVoiceToServer({ voice_active: false });
        showToast('Mikrofon dimatikan (Muted).');
    }

    function startVoiceLevelMonitor(stream) {
        try {
            const AudioContextClass = window.AudioContext || window.webkitAudioContext;
            if (!AudioContextClass) return;
            audioCtx = new AudioContextClass();
            const source = audioCtx.createMediaStreamSource(stream);
            analyser = audioCtx.createAnalyser();
            analyser.fftSize = 64;
            source.connect(analyser);

            const dataArray = new Uint8Array(analyser.frequencyBinCount);
            const bar = document.getElementById('voiceVolumeBar');

            const tick = () => {
                if (!isVoiceActive) return;
                analyser.getByteFrequencyData(dataArray);
                let sum = 0;
                for (let i = 0; i < dataArray.length; i++) sum += dataArray[i];
                const avg = sum / dataArray.length;
                const pct = Math.min(100, Math.round((avg / 120) * 100));
                if (bar) bar.style.width = `${pct}%`;

                const badge = document.getElementById(`slotSpeakingBadge-${mySlotNumber}`);
                if (badge) {
                    if (pct > 18) {
                        badge.classList.remove('hidden');
                    } else {
                        badge.classList.add('hidden');
                    }
                }
                voiceAnimFrame = requestAnimationFrame(tick);
            };
            tick();
        } catch (e) {}
    }

    function startPushToTalk() {
        if (!isVoiceActive) {
            toggleVoiceCommunication();
        } else if (voiceStream) {
            voiceStream.getAudioTracks().forEach(t => t.enabled = true);
        }
    }

    function stopPushToTalk() {
        if (isVoiceActive && voiceStream) {}
    }

    function setupSpacebarPushToTalk() {
        document.addEventListener('keydown', (e) => {
            if (e.code === 'Space' && e.target.tagName !== 'INPUT' && e.target.tagName !== 'TEXTAREA') {
                if (voiceStream) {
                    voiceStream.getAudioTracks().forEach(t => t.enabled = true);
                }
            }
        });
    }

    // =========================================================================
    // WEBRTC SIGNALING & PEER CONNECTION MESH
    // =========================================================================
    const signalsPollUrl = "{{ route('user.sessions.signals.poll', $session->uuid) }}";
    const signalsSendUrl = "{{ route('user.sessions.signals.send', $session->uuid) }}";
    const myDisplayName = @json(auth()->user()?->name ?? ($isHost ? ($session->host->name ?? 'Host') : ($session->partner_name ?: 'Partner')));
    const RTC_CONFIG = { iceServers: [{ urls: 'stun:stun.l.google.com:19302' }] };
    const RTC_STALE_MS = 12000;

    const peerStorageKey = `seframe_peer_${sessionUuid}`;
    let prevRtcPeerId = '';
    try { prevRtcPeerId = sessionStorage.getItem(peerStorageKey) || ''; } catch (e) {}
    const rtcPeerId = Array.from(crypto.getRandomValues(new Uint8Array(8)), b => b.toString(16).padStart(2, '0')).join('');
    try { sessionStorage.setItem(peerStorageKey, rtcPeerId); } catch (e) {}

    const rtcPeers = {};
    const knownPeerNames = {};
    const peerFirstSeenAt = {};
    let micStream = null;
    let lastSignalId = 0;
    let rtcRoomFull = false;
    let mySlotNumber = (() => {
        for (const k of Object.keys(currentSlotAssignments || {})) {
            const item = currentSlotAssignments[k];
            if (item && prevRtcPeerId && item.owner_peer === prevRtcPeerId) {
                return item.slot_number;
            }
        }
        if (['ready', 'waiting'].includes(sessionStatus)) {
            return null;
        }
        return isHostUser ? 1 : Math.min(2, totalSlotCount);
    })();
    let serverClockOffsetMs = 0;
    let autoClaimDone = false;
    let liveFrameCanvas = null;
    let lastSeenSlotSwapId = null;

    function isSlotClaimedByOther(slotNum) {
        const item = currentSlotAssignments?.[String(slotNum)];
        if (!item) return false;
        const hasClaim = Boolean(item.claimed || item.owner_peer);
        if (!hasClaim) return false;
        if (item.owner_peer && (item.owner_peer === rtcPeerId || (prevRtcPeerId && item.owner_peer === prevRtcPeerId))) {
            return false;
        }
        return true;
    }

    function swapSlotLocalMedia(slotA, slotB) {
        if (!slotA || !slotB || slotA === slotB) return;
        const tempPhoto = slotPhotos[slotA];
        if (slotPhotos[slotB]) {
            slotPhotos[slotA] = slotPhotos[slotB];
        } else {
            delete slotPhotos[slotA];
        }
        if (tempPhoto) {
            slotPhotos[slotB] = tempPhoto;
        } else {
            delete slotPhotos[slotB];
        }

        const tempHd = localHdVault[slotA];
        if (localHdVault[slotB]) {
            localHdVault[slotA] = localHdVault[slotB];
        } else {
            delete localHdVault[slotA];
        }
        if (tempHd) {
            localHdVault[slotB] = tempHd;
        } else {
            delete localHdVault[slotB];
        }

        updateSlotUI(slotA, localHdVault[slotA] || (slotPhotos[slotA] ? slotPhotos[slotA].src : null));
        updateSlotUI(slotB, localHdVault[slotB] || (slotPhotos[slotB] ? slotPhotos[slotB].src : null));
        renderComposite();
    }

    async function ensureMicStream() {
        if (micStream && micStream.getAudioTracks().some(t => t.readyState === 'live')) return micStream;
        if (!navigator.mediaDevices || typeof navigator.mediaDevices.getUserMedia !== 'function') {
            throw new Error('Mikrofon membutuhkan koneksi HTTPS.');
        }
        micStream = await navigator.mediaDevices.getUserMedia({
            audio: { echoCancellation: true, noiseSuppression: true, autoGainControl: true, sampleRate: { ideal: 16000 }, channelCount: 1 },
            video: false
        });
        Object.values(rtcPeers).forEach(e => e.audioSender.replaceTrack(micStream.getAudioTracks()[0] || null).catch(() => {}));
        return micStream;
    }

    function syncOutgoingVideoTrack() {
        const track = localStream ? (localStream.getVideoTracks()[0] || null) : null;
        Object.values(rtcPeers).forEach(e => e.videoSender.replaceTrack(track).catch(() => {}));
    }

    function startLiveCall() {
        window.addEventListener('pagehide', () => Object.keys(rtcPeers).forEach(id => closeRtcPeer(id)));
        pollRtcSignals();
    }

    function resolveRemotePeerSlot(peerId, hintSlot = null) {
        if (!peerId || peerId === rtcPeerId) return null;

        const numericHint = hintSlot ? parseInt(hintSlot, 10) : null;
        if (numericHint && numericHint >= 1 && numericHint <= totalSlotCount && numericHint !== mySlotNumber) {
            peerSlotMap[peerId] = numericHint;
            return numericHint;
        }

        for (const k of Object.keys(currentSlotAssignments || {})) {
            const item = currentSlotAssignments[k];
            if (item && item.owner_peer === peerId && item.slot_number !== mySlotNumber) {
                peerSlotMap[peerId] = item.slot_number;
                return item.slot_number;
            }
        }

        if (peerSlotMap[peerId] && peerSlotMap[peerId] !== mySlotNumber) {
            return peerSlotMap[peerId];
        }

        const usedByOtherPeers = new Set(
            Object.entries(peerSlotMap)
                .filter(([id, s]) => id !== peerId && s !== mySlotNumber)
                .map(([, s]) => s)
        );
        for (let s = 1; s <= totalSlotCount; s++) {
            if (s !== mySlotNumber && !usedByOtherPeers.has(s)) {
                peerSlotMap[peerId] = s;
                return s;
            }
        }

        for (let s = 1; s <= totalSlotCount; s++) {
            if (s !== mySlotNumber) {
                peerSlotMap[peerId] = s;
                return s;
            }
        }

        return null;
    }

    function renderRemoteLiveFrame(peerId, peerName, frameDataUrl, slotHint = null) {
        if (!frameDataUrl || !peerId || peerId === rtcPeerId) return;

        const targetSlot = resolveRemotePeerSlot(peerId, slotHint);
        if (!targetSlot || targetSlot === mySlotNumber) return;

        const dot = document.getElementById(`slotCameraDot-${targetSlot}`);
        if (dot) dot.className = 'w-2 h-2 rounded-full bg-emerald-400';

        const badge = document.getElementById(`slotCameraBadge-${targetSlot}`);
        if (badge) badge.textContent = `Kotak #${targetSlot} • ${peerName || 'Peserta'}`;

        document.getElementById(`slotPlaceholder-${targetSlot}`)?.classList.add('hidden');

        const slotVideo = document.getElementById(`slotVideo-${targetSlot}`);
        const slotImg = document.getElementById(`slotLiveImg-${targetSlot}`);
        const rtcPlaying = slotVideo && !slotVideo.classList.contains('hidden') && slotVideo.videoWidth > 0 && !slotVideo.paused;

        if (!rtcPlaying && slotImg) {
            slotImg.src = frameDataUrl;
            slotImg.classList.remove('hidden');
        }
    }

    function captureLowResLiveFrame() {
        const myVideo = getMySlotVideoElement();
        if (!isCameraRunning || !myVideo || myVideo.videoWidth === 0) return null;
        if (!liveFrameCanvas) {
            liveFrameCanvas = document.createElement('canvas');
            liveFrameCanvas.width = 320;
            liveFrameCanvas.height = 240;
        }
        const lCtx = liveFrameCanvas.getContext('2d');
        lCtx.save();
        if (isMirrored) {
            lCtx.translate(320, 0);
            lCtx.scale(-1, 1);
        }
        lCtx.drawImage(myVideo, 0, 0, 320, 240);
        lCtx.restore();
        return liveFrameCanvas.toDataURL('image/jpeg', 0.42);
    }

    let liveFramePushInFlight = false;
    let latestRemotePeerCount = 0;

    function allRemotePeersHaveRtcVideo() {
        if (latestRemotePeerCount <= 0) return false;
        const peerList = Object.values(rtcPeers);
        if (peerList.length < latestRemotePeerCount) return false;
        return peerList.every(entry => entry && entry.pc && entry.pc.connectionState === 'connected' && entry.remoteStream && entry.remoteStream.getVideoTracks().length > 0);
    }

    function startLiveFrameSyncLoop() {
        setInterval(() => {
            if (sessionEnded || document.hidden) return;
            const frame = captureLowResLiveFrame();
            if (frame && roomChannel) {
                roomChannel.postMessage({
                    type: 'LIVE_CAMERA_FRAME',
                    peer_id: rtcPeerId,
                    name: myDisplayName,
                    slot_number: mySlotNumber,
                    frame
                });
            }
        }, 450);

        const scheduleNextPush = async () => {
            if (sessionEnded) return;
            const shouldPush = !document.hidden && latestRemotePeerCount > 0 && !allRemotePeersHaveRtcVideo();
            if (shouldPush) {
                await pushLiveFrameToServer();
            }
            setTimeout(scheduleNextPush, document.hidden ? 4000 : (allRemotePeersHaveRtcVideo() ? 3500 : 1400));
        };
        setTimeout(scheduleNextPush, 600);
    }

    async function pushLiveFrameToServer() {
        if (liveFramePushInFlight || sessionEnded) return;
        const frame = captureLowResLiveFrame();
        if (!frame) return;
        liveFramePushInFlight = true;
        try {
            const res = await fetch("{{ route('user.sessions.sync-preview', $session->uuid) }}", {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json',
                    'Accept': 'application/json',
                    'X-CSRF-TOKEN': '{{ csrf_token() }}'
                },
                body: JSON.stringify({
                    peer_id: rtcPeerId,
                    peer_name: myDisplayName,
                    peer_role: isHostUser ? 'host' : 'partner',
                    live_slot: mySlotNumber,
                    live_frame: frame
                })
            });
            if (!res.ok) return;
            const data = await res.json();
            const frames = data.live_frames || {};
            Object.values(frames).forEach(item => {
                if (item && item.peer_id && item.peer_id !== rtcPeerId && item.frame) {
                    renderRemoteLiveFrame(item.peer_id, item.name, item.frame, item.slot_number);
                }
            });
        } catch (e) {} finally {
            liveFramePushInFlight = false;
        }
    }

    async function pollRtcSignals() {
        if (sessionEnded) return;
        let delay = document.hidden ? 4000 : (allRemotePeersHaveRtcVideo() ? 2500 : 1200);
        try {
            const prevParam = prevRtcPeerId ? `&prev_peer=${encodeURIComponent(prevRtcPeerId)}` : '';
            const slotParam = mySlotNumber ? `&slot=${mySlotNumber}` : '';
            const res = await fetch(`${signalsPollUrl}?peer=${rtcPeerId}${prevParam}${slotParam}&after=${lastSignalId}`, { headers: { 'Accept': 'application/json' } });
            if (res.status === 403 || res.status === 410) {
                const endBody = await res.json().catch(() => ({}));
                handleSessionEnded(endBody.message || (res.status === 403 ? 'Anda dikeluarkan dari sesi oleh host.' : 'Sesi telah berakhir.'));
                return;
            }
            if (res.status === 409) {
                if (!rtcRoomFull) {
                    rtcRoomFull = true;
                    const body = await res.json().catch(() => ({}));
                    showToast(body.message || 'Room penuh, jumlah peserta sudah sesuai slot frame.');
                }
                delay = 4000;
            } else if (res.ok) {
                rtcRoomFull = false;
                const data = await res.json();
                serverClockOffsetMs = data.server_time_ms - Date.now();
                const peers = data.peers || [];
                latestRemotePeerCount = peers.length;
                peers.forEach(p => {
                    if (p.slot && p.slot !== mySlotNumber) {
                        peerSlotMap[p.id] = p.slot;
                    }
                    if (p.live_frame) {
                        renderRemoteLiveFrame(p.id, p.name, p.live_frame, p.slot);
                    }
                });
                await reconcileRtcPeers(peers);
                for (const sig of (data.signals || [])) {
                    lastSignalId = Math.max(lastSignalId, sig.id);
                    await handleRtcSignal(sig);
                }
                if (!autoClaimDone) {
                    autoClaimDone = true;
                    autoClaimFreeSlot();
                }
                delay = document.hidden ? 4000 : (allRemotePeersHaveRtcVideo() ? 2500 : 1200);
            }
        } catch (e) {}
        if (!sessionEnded) {
            setTimeout(pollRtcSignals, delay);
        }
    }

    async function reconcileRtcPeers(peers) {
        const activeIds = new Set(peers.map(p => p.id));
        const now = Date.now();

        for (const p of peers) {
            knownPeerNames[p.id] = p.name;
            if (!peerFirstSeenAt[p.id]) peerFirstSeenAt[p.id] = now;
            const existing = rtcPeers[p.id];
            if (existing) {
                existing.name = p.name;
                if (existing.tile && existing.tile.label) existing.tile.label.textContent = p.name;
                if (now - existing.createdAt > RTC_STALE_MS && existing.pc.connectionState !== 'connected') {
                    closeRtcPeer(p.id);
                }
            } else if (rtcPeerId < p.id || (now - peerFirstSeenAt[p.id] > 2500)) {
                createRtcPeer(p.id, p.name);
                makeRtcOffer(p.id);
            }
        }

        Object.keys(rtcPeers).forEach(id => {
            if (!activeIds.has(id)) {
                delete peerFirstSeenAt[id];
                closeRtcPeer(id);
            }
        });
    }

    function createRtcPeer(peerId, name) {
        closeRtcPeer(peerId);
        const pc = new RTCPeerConnection(RTC_CONFIG);
        const entry = {
            pc, name, createdAt: Date.now(), pendingIce: [], remoteReady: false,
            remoteStream: new MediaStream(), tile: null, videoSender: null, audioSender: null
        };

        const videoTrack = localStream ? (localStream.getVideoTracks()[0] || null) : null;
        const audioTrack = micStream ? (micStream.getAudioTracks()[0] || null) : null;

        entry.videoSender = pc.addTransceiver(videoTrack || 'video', {
            direction: 'sendrecv',
            streams: localStream ? [localStream] : []
        }).sender;
        entry.audioSender = pc.addTransceiver(audioTrack || 'audio', {
            direction: 'sendrecv',
            streams: micStream ? [micStream] : []
        }).sender;

        pc.onicecandidate = (e) => {
            if (e.candidate) sendRtcSignal(peerId, 'ice', e.candidate.toJSON());
        };
        pc.ontrack = (e) => {
            if (e.streams && e.streams[0]) {
                e.streams[0].getTracks().forEach(t => {
                    if (!entry.remoteStream.getTracks().includes(t)) entry.remoteStream.addTrack(t);
                });
            } else if (e.track && !entry.remoteStream.getTracks().includes(e.track)) {
                entry.remoteStream.addTrack(e.track);
            }
            attachRemoteTile(peerId, true);
        };
        pc.onconnectionstatechange = () => {
            if (['failed', 'closed'].includes(pc.connectionState) && rtcPeers[peerId] === entry) {
                closeRtcPeer(peerId);
            }
        };

        rtcPeers[peerId] = entry;
        return entry;
    }

    async function makeRtcOffer(peerId) {
        const entry = rtcPeers[peerId];
        if (!entry) return;
        try {
            const offer = await entry.pc.createOffer();
            await entry.pc.setLocalDescription(offer);
            applyRtcSenderLimits(entry);
            sendRtcSignal(peerId, 'offer', { type: offer.type, sdp: offer.sdp });
        } catch (e) {
            console.warn('Gagal membuat offer WebRTC:', e);
        }
    }

    async function handleRtcSignal(sig) {
        const from = sig.from_peer;
        try {
            if (sig.type === 'offer') {
                const entry = createRtcPeer(from, knownPeerNames[from] || 'Peserta');
                await entry.pc.setRemoteDescription(sig.payload);
                await flushPendingIce(entry);
                const answer = await entry.pc.createAnswer();
                await entry.pc.setLocalDescription(answer);
                applyRtcSenderLimits(entry);
                sendRtcSignal(from, 'answer', { type: answer.type, sdp: answer.sdp });
            } else if (sig.type === 'answer') {
                const entry = rtcPeers[from];
                if (!entry || entry.pc.signalingState !== 'have-local-offer') return;
                await entry.pc.setRemoteDescription(sig.payload);
                await flushPendingIce(entry);
            } else if (sig.type === 'ice') {
                const entry = rtcPeers[from];
                if (!entry) return;
                if (entry.remoteReady) {
                    await entry.pc.addIceCandidate(sig.payload);
                } else {
                    entry.pendingIce.push(sig.payload);
                }
            }
        } catch (e) {
            console.warn('Gagal memproses sinyal WebRTC:', sig.type, e);
        }
    }

    async function flushPendingIce(entry) {
        entry.remoteReady = true;
        const queued = entry.pendingIce.splice(0);
        for (const candidate of queued) {
            try { await entry.pc.addIceCandidate(candidate); } catch (e) {}
        }
    }

    async function applyRtcSenderLimits(entry) {
        const tune = async (sender, maxBitrate, maxFramerate) => {
            try {
                const params = sender.getParameters();
                if (!params.encodings || !params.encodings.length) params.encodings = [{}];
                params.encodings[0].maxBitrate = maxBitrate;
                if (maxFramerate) params.encodings[0].maxFramerate = maxFramerate;
                await sender.setParameters(params);
            } catch (e) {}
        };
        await tune(entry.videoSender, 300000, 15);
        await tune(entry.audioSender, 24000);
    }

    function sendRtcSignal(to, type, payload) {
        return fetch(signalsSendUrl, {
            method: 'POST',
            headers: { 'Content-Type': 'application/json', 'Accept': 'application/json', 'X-CSRF-TOKEN': '{{ csrf_token() }}' },
            body: JSON.stringify({ from: rtcPeerId, to, type, payload })
        }).catch(() => {});
    }

    function attachRemoteTile(peerId, forceRebind = false) {
        const entry = rtcPeers[peerId];
        if (!entry) return;

        const targetSlot = resolveRemotePeerSlot(peerId);
        if (!targetSlot || targetSlot === mySlotNumber) return;

        const slotVideo = document.getElementById(`slotVideo-${targetSlot}`);
        const badge = document.getElementById(`slotCameraBadge-${targetSlot}`);
        const dot = document.getElementById(`slotCameraDot-${targetSlot}`);

        if (!slotVideo) return;

        slotVideo.dataset.peer = peerId;
        slotVideo.muted = false;
        slotVideo.style.transform = 'scaleX(1)';
        if (badge && entry.name) badge.textContent = `Kotak #${targetSlot} • ${entry.name}`;
        if (dot) dot.className = 'w-2 h-2 rounded-full bg-emerald-400';

        slotVideo.onloadeddata = () => {
            if (slotVideo.videoWidth > 0) {
                slotVideo.classList.remove('hidden');
                document.getElementById(`slotLiveImg-${targetSlot}`)?.classList.add('hidden');
                document.getElementById(`slotPlaceholder-${targetSlot}`)?.classList.add('hidden');
            }
        };

        entry.tile = { video: slotVideo, slot: targetSlot, label: badge };

        if (forceRebind || slotVideo.srcObject !== entry.remoteStream) {
            slotVideo.srcObject = null;
            slotVideo.srcObject = entry.remoteStream;
        }
        slotVideo.play().then(() => {
            if (slotVideo.videoWidth > 0) {
                slotVideo.classList.remove('hidden');
                document.getElementById(`slotLiveImg-${targetSlot}`)?.classList.add('hidden');
                document.getElementById(`slotPlaceholder-${targetSlot}`)?.classList.add('hidden');
            }
        }).catch(() => {});
    }

    function closeRtcPeer(peerId) {
        const entry = rtcPeers[peerId];
        if (!entry) return;
        delete rtcPeers[peerId];
        try { entry.pc.close(); } catch (e) {}

        const targetSlot = entry.tile?.slot || peerSlotMap[peerId];
        if (targetSlot && targetSlot !== mySlotNumber) {
            const video = document.getElementById(`slotVideo-${targetSlot}`);
            if (video && video.dataset.peer === peerId) {
                video.srcObject = null;
                video.classList.add('hidden');
                delete video.dataset.peer;
            }
            const liveImg = document.getElementById(`slotLiveImg-${targetSlot}`);
            if (!liveImg || liveImg.classList.contains('hidden')) {
                document.getElementById(`slotPlaceholder-${targetSlot}`)?.classList.remove('hidden');
            }
        }
    }

    async function autoClaimFreeSlot() {
        try {
            const stateRes = await fetch("{{ route('user.sessions.state', $session->uuid) }}");
            const state = await stateRes.json();
            const assignments = state.slot_assignments || {};
            currentSlotAssignments = assignments;
            applySlotAssignmentsUI(assignments);

            for (let slot = 1; slot <= totalSlotCount; slot++) {
                const ownerPeer = assignments[String(slot)]?.owner_peer;
                if (ownerPeer === rtcPeerId) {
                    const prev = mySlotNumber;
                    mySlotNumber = slot;
                    setActiveSlot(slot);
                    bindLocalCameraToMySlot(prev);
                    return;
                }
                if (prevRtcPeerId && ownerPeer === prevRtcPeerId) {
                    await claimSlotForMe(slot, false);
                    return;
                }
            }

            if (['ready', 'waiting'].includes(state.status)) {
                showToast('📌 Silakan pilih Kotak Foto Anda terlebih dahulu sebelum sesi dimulai!');
            }
        } catch (e) {}
    }

    async function claimSlotForMe(slotNum, announce = true, swapSlots = false) {
        try {
            const prevSlot = mySlotNumber;
            const res = await fetch("{{ route('user.sessions.claim-slot', $session->uuid) }}", {
                method: 'POST',
                headers: { 'Content-Type': 'application/json', 'Accept': 'application/json', 'X-CSRF-TOKEN': '{{ csrf_token() }}' },
                body: JSON.stringify({
                    slot_number: slotNum,
                    owner_role: isHostUser ? 'host' : 'partner',
                    owner_name: myDisplayName,
                    owner_peer: rtcPeerId,
                    prev_peer: prevRtcPeerId || undefined,
                    swap_slots: swapSlots
                })
            });
            prevRtcPeerId = '';
            const data = await res.json();
            if (res.ok && data.success) {
                if (data.swapped && prevSlot && prevSlot !== slotNum) {
                    swapSlotLocalMedia(prevSlot, slotNum);
                }
                mySlotNumber = slotNum;
                setActiveSlot(slotNum);
                if (data.slot_assignments) applySlotAssignmentsUI(data.slot_assignments);
                bindLocalCameraToMySlot(prevSlot);
                Object.keys(rtcPeers).forEach(pid => attachRemoteTile(pid, true));
                pushLiveFrameToServer();
                if (announce) {
                    showToast(data.message || `Kotak #${slotNum} berhasil dipilih!`);
                }
                return true;
            }
            if (data.slot_assignments) applySlotAssignmentsUI(data.slot_assignments);
            if (announce && data.message) showToast(data.message);
        } catch (e) {}
        return false;
    }

    // =========================================================================
    // STEP 4: PILIH KOTAK PICTURE
    // =========================================================================
    async function selectAndClaimSlot(slotNum) {
        if (slotNum === mySlotNumber) {
            setActiveSlot(slotNum);
            showToast(`Anda sudah berada di Kotak #${slotNum}.`);
            return;
        }

        const claimedByOther = isSlotClaimedByOther(slotNum);
        const otherOwnerName = currentSlotAssignments?.[String(slotNum)]?.owner_name || 'peserta lain';

        if (claimedByOther && sessionStatus !== 'in_progress') {
            showToast(`🔒 Kotak #${slotNum} sudah dipilih oleh ${otherOwnerName}.`);
            return;
        }

        updateFlowStepUI(4);
        const wantSwap = (sessionStatus === 'in_progress' && claimedByOther);
        await claimSlotForMe(slotNum, true, wantSwap);
    }

    async function randomizeSlotPositions() {
        try {
            const res = await fetch("{{ route('user.sessions.claim-slot', $session->uuid) }}", {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json',
                    'X-CSRF-TOKEN': '{{ csrf_token() }}'
                },
                body: JSON.stringify({ randomize_slots: true })
            });
            const data = await res.json();
            if (data.success) {
                applySlotAssignmentsUI(data.slot_assignments || {});
                Object.keys(rtcPeers).forEach(pid => attachRemoteTile(pid, true));
                pushLiveFrameToServer();
                updateFlowStepUI(4);
                showToast('🎲 Posisi kotak foto berhasil diacak!');
            }
        } catch (e) {}
    }

    function applySlotAssignmentsUI(assignments) {
        currentSlotAssignments = assignments || {};
        let claimedSlot = null;
        let selectedCount = 0;

        for (let s = 1; s <= totalSlotCount; s++) {
            const item = currentSlotAssignments[String(s)];
            const isClaimed = Boolean(item && (item.claimed || item.owner_peer));
            const isMine = Boolean(item && item.owner_peer && (item.owner_peer === rtcPeerId || (prevRtcPeerId && item.owner_peer === prevRtcPeerId)));
            const isOther = isClaimed && !isMine;
            const ownerLabel = isClaimed ? (item.owner_name || `Peserta Kotak #${s}`) : `Belum dipilih`;

            if (isClaimed) {
                selectedCount++;
            }
            if (isMine) {
                claimedSlot = s;
            } else if (item && item.owner_peer) {
                peerSlotMap[item.owner_peer] = s;
            }

            const el = document.getElementById(`slotOwnerText-${s}`);
            if (el) {
                el.textContent = isMine
                    ? `${item.owner_name} (Anda)`
                    : (isOther ? `🔒 ${ownerLabel}` : `Belum dipilih`);
            }
            const titleEl = document.getElementById(`slotPlaceholderTitle-${s}`);
            if (titleEl && s !== mySlotNumber) {
                titleEl.textContent = ownerLabel;
            }
            const camBadge = document.getElementById(`slotCameraBadge-${s}`);
            if (camBadge && s !== mySlotNumber) {
                camBadge.textContent = `Kotak #${s} • ${ownerLabel}`;
            }

            const placeholderBtn = document.getElementById(`slotPlaceholderClaimBtn-${s}`);
            const rowBtn = document.getElementById(`slotRowClaimBtn-${s}`);
            const uploadLabel = document.getElementById(`slotUploadLabel-${s}`);
            const clearBtn = document.getElementById(`slotClearBtn-${s}`);

            if (isMine) {
                if (placeholderBtn) {
                    placeholderBtn.textContent = `✓ Kotak Anda`;
                    placeholderBtn.disabled = false;
                    placeholderBtn.className = 'px-3 py-1.5 text-xs font-semibold rounded-xl bg-emerald-500 text-black';
                }
                if (rowBtn) {
                    rowBtn.innerHTML = `<span>✓ Terpilih</span>`;
                    rowBtn.disabled = false;
                    rowBtn.className = 'px-3 py-1.5 rounded-xl text-xs font-semibold border border-emerald-500 bg-emerald-50 text-emerald-800 dark:bg-emerald-950/60 dark:text-emerald-300';
                }
                uploadLabel?.classList.remove('opacity-40', 'pointer-events-none');
                if (clearBtn) clearBtn.disabled = false;
            } else if (isOther) {
                const canSwapNow = (sessionStatus === 'in_progress');
                if (placeholderBtn) {
                    placeholderBtn.textContent = canSwapNow ? `⇄ Tukar Posisi #${s}` : `🔒 Terkunci (${item.owner_name})`;
                    placeholderBtn.disabled = !canSwapNow;
                    placeholderBtn.className = canSwapNow
                        ? 'px-3 py-1.5 text-xs font-semibold rounded-xl bg-amber-400 text-black hover:bg-amber-300 transition'
                        : 'px-3 py-1.5 text-xs rounded-xl bg-neutral-800 text-neutral-500 cursor-not-allowed opacity-75';
                }
                if (rowBtn) {
                    rowBtn.innerHTML = `<span>${canSwapNow ? '⇄ Tukar' : '🔒 Terisi'}</span>`;
                    rowBtn.disabled = !canSwapNow;
                    rowBtn.className = canSwapNow
                        ? 'px-3 py-1.5 rounded-xl text-xs font-semibold border border-amber-300 bg-amber-50 text-amber-900 hover:bg-amber-100 dark:bg-amber-950/60 dark:text-amber-300 transition'
                        : 'px-3 py-1.5 rounded-xl text-xs border border-neutral-200 dark:border-neutral-800 bg-neutral-100 dark:bg-neutral-800 text-neutral-400 cursor-not-allowed';
                }
                uploadLabel?.classList.add('opacity-40', 'pointer-events-none');
                if (clearBtn) clearBtn.disabled = true;
            } else {
                if (placeholderBtn) {
                    placeholderBtn.textContent = sessionStatus === 'in_progress' ? `⇄ Pindah ke Kotak #${s}` : `Pilih Kotak #${s}`;
                    placeholderBtn.disabled = false;
                    placeholderBtn.className = 'px-3 py-1.5 text-xs font-semibold rounded-xl bg-emerald-500 hover:bg-emerald-400 text-black transition';
                }
                if (rowBtn) {
                    rowBtn.innerHTML = `<svg class="w-3.5 h-3.5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><rect x="3" y="3" width="18" height="18" rx="2" ry="2"/><circle cx="8.5" cy="8.5" r="1.5"/><polyline points="21 15 16 10 5 21"/></svg><span>${sessionStatus === 'in_progress' ? 'Pindah' : 'Pilih'}</span>`;
                    rowBtn.disabled = false;
                    rowBtn.className = 'px-3 py-1.5 rounded-xl text-xs font-medium border border-neutral-300 dark:border-neutral-700 bg-white dark:bg-neutral-800 hover:border-emerald-500 hover:text-emerald-600 transition flex items-center gap-1 shadow-xs';
                }
                uploadLabel?.classList.remove('opacity-40', 'pointer-events-none');
                if (clearBtn) clearBtn.disabled = false;
            }
        }

        const slotFilledEl = document.getElementById('slotFilledCount');
        if (slotFilledEl) {
            slotFilledEl.textContent = `${selectedCount} / ${totalSlotCount} Terisi`;
        }

        if (claimedSlot && claimedSlot !== mySlotNumber) {
            const prev = mySlotNumber;
            mySlotNumber = claimedSlot;
            setActiveSlot(claimedSlot);
            bindLocalCameraToMySlot(prev);
        } else {
            setActiveSlot(mySlotNumber || activeSlotIndex);
        }
    }

    // =========================================================================
    // STEP 5: MULAI SESI & JEPRET FOTO
    // =========================================================================
    function syncStartAndShutterControls() {
        const isInProgress = sessionStatus === 'in_progress';
        const isWaiting = ['waiting', 'ready'].includes(sessionStatus) && !isSessionPaid;

        const bannerStartBtn = document.getElementById('startTimerBtn');
        const dockStartBtn = document.getElementById('dockStartSessionBtn');
        const guestWaitBadge = document.getElementById('dockGuestWaitBadge');
        const liveBadge = document.getElementById('dockLiveBadge');
        const shutterBtn = document.getElementById('shutterBtn');

        if (bannerStartBtn) {
            bannerStartBtn.classList.toggle('hidden', !isWaiting);
            bannerStartBtn.classList.toggle('inline-flex', isWaiting);
        }
        if (dockStartBtn) {
            dockStartBtn.classList.toggle('hidden', !isWaiting);
            dockStartBtn.classList.toggle('inline-flex', isWaiting);
        }
        if (guestWaitBadge) {
            guestWaitBadge.classList.toggle('hidden', !isWaiting);
            guestWaitBadge.classList.toggle('inline-flex', isWaiting);
        }
        if (liveBadge) {
            liveBadge.classList.toggle('hidden', !isInProgress);
            liveBadge.classList.toggle('inline-flex', isInProgress);
        }

        if (shutterBtn && !isCountingDown) {
            shutterBtn.disabled = !isInProgress;
            if (isInProgress) {
                shutterBtn.title = 'Jepret Foto (Klik untuk memotret serentak)';
                shutterBtn.className = 'w-13 h-13 sm:w-14 sm:h-14 rounded-full bg-emerald-500 hover:bg-emerald-600 active:scale-95 shadow-lg border-2 border-black dark:border-white flex items-center justify-center text-white transition-all transform shrink-0 ring-4 ring-emerald-500/20 cursor-pointer';
            } else {
                shutterBtn.title = isWaiting
                    ? 'Tekan Mulai Sesi terlebih dahulu untuk mengaktifkan tombol jepret'
                    : 'Sesi pemotretan telah berakhir';
                shutterBtn.className = 'w-13 h-13 sm:w-14 sm:h-14 rounded-full bg-neutral-200 dark:bg-neutral-800 border-2 border-neutral-400 dark:border-neutral-600 flex items-center justify-center text-neutral-400 dark:text-neutral-500 transition-all transform shrink-0 cursor-not-allowed opacity-70';
            }
        }
    }

    let startingSessionInFlight = false;
    async function startFourMinuteSession() {
        if (startingSessionInFlight) return;
        startingSessionInFlight = true;
        const startBtns = [document.getElementById('startTimerBtn'), document.getElementById('dockStartSessionBtn')].filter(Boolean);
        startBtns.forEach(btn => {
            btn.disabled = true;
            btn.classList.add('opacity-60', 'cursor-wait');
            const lbl = btn.querySelector('.start-btn-label');
            if (lbl) lbl.textContent = 'Memulai...';
        });

        try {
            const res = await fetch("{{ route('user.sessions.start', $session->uuid) }}", {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json',
                    'Accept': 'application/json',
                    'X-CSRF-TOKEN': '{{ csrf_token() }}'
                },
                body: JSON.stringify({
                    action: 'start_timer',
                    duration_seconds: 240,
                    allow_guest_demo: true
                })
            });
            const data = await res.json();
            if (data.success) {
                sessionStatus = 'in_progress';
                remainingSeconds = data.remaining_seconds || 240;
                timerRunning = true;
                waitingLeft = null;
                renderLifecycleTimers(false);
                syncStartAndShutterControls();
                applySlotAssignmentsUI(currentSlotAssignments);
                updateFlowStepUI(4);
                showToast('⏱️ Sesi foto 4 menit dimulai! Tombol Jepret Foto sekarang AKTIF.');
                if (roomChannel) {
                    roomChannel.postMessage({ type: 'TIMER_STARTED', remaining_seconds: remainingSeconds });
                }
            } else {
                showToast(data.message || 'Pastikan semua peserta sudah terhubung & memilih kotak foto terlebih dahulu.', 'warning');
            }
        } catch (e) {
            showToast('Gagal memulai sesi.', 'error');
        } finally {
            startingSessionInFlight = false;
            startBtns.forEach(btn => {
                btn.disabled = false;
                btn.classList.remove('opacity-60', 'cursor-wait');
                const lbl = btn.querySelector('.start-btn-label');
                if (lbl) lbl.textContent = btn.id === 'startTimerBtn' ? 'Mulai Sesi Foto' : 'Mulai Sesi';
            });
        }
    }

    function initTimerLoop() {
        syncStartAndShutterControls();
        renderTimerDisplay(remainingSeconds);
        setInterval(() => {
            if (timerRunning && remainingSeconds > 0) {
                remainingSeconds--;
                renderTimerDisplay(remainingSeconds);

                if (remainingSeconds === 0) {
                    timerRunning = false;
                    syncStartAndShutterControls();
                    showToast('⏰ Waktu sesi 4 menit selesai! Silakan lanjut ke pembayaran token.');
                    finishShootingAndOpenPayment();
                }
            }
        }, 1000);
    }

    function renderTimerDisplay(sec) {
        const m = String(Math.floor(sec / 60)).padStart(2, '0');
        const s = String(sec % 60).padStart(2, '0');
        const timeStr = `${m}:${s}`;

        const el = document.getElementById('sessionTimerDisplay');
        if (el) {
            el.textContent = timeStr;
            if (sec <= 30 && sec > 0) {
                el.className = 'font-bold text-rose-400 tracking-wider animate-pulse';
            } else {
                el.className = 'font-bold text-emerald-400 tracking-wider';
            }
        }

        const bEl = document.getElementById('bottomTimerDisplay');
        if (bEl) {
            bEl.textContent = timeStr;
            if (sec <= 30 && sec > 0) {
                bEl.className = 'font-mono font-bold text-xs sm:text-sm text-rose-500 animate-pulse';
            } else {
                bEl.className = 'font-mono font-bold text-xs sm:text-sm text-neutral-900 dark:text-white';
            }
        }
    }

    async function handleHostShutterClick() {
        if (sessionStatus !== 'in_progress') {
            showToast('Tekan tombol "Mulai Sesi" terlebih dahulu untuk mengaktifkan tombol jepret foto.', 'warning');
            return;
        }
        try {
            const res = await fetch("{{ route('user.sessions.start', $session->uuid) }}", {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json',
                    'Accept': 'application/json',
                    'X-CSRF-TOKEN': '{{ csrf_token() }}'
                },
                body: JSON.stringify({
                    action: 'trigger_shutter',
                    slot_number: mySlotNumber || activeSlotIndex || 1,
                    allow_guest_demo: true
                })
            });
            const data = await res.json();
            if (data.success === false) {
                showToast(data.message || 'Sesi belum bisa dimulai.');
                if (data.ended) handleSessionEnded(data.message);
                return;
            }
            if (data.success && data.shutter_trigger) {
                sessionStatus = 'in_progress';
                lastShutterTriggerId = data.shutter_trigger.id;
                timerRunning = true;
                syncStartAndShutterControls();
                applySlotAssignmentsUI(currentSlotAssignments);
                updateFlowStepUI(4);
                const triggeredTake = data.shutter_trigger.take_number || data.current_take || (currentTakeNumber + 1);
                if (roomChannel) {
                    roomChannel.postMessage({
                        type: 'SHUTTER_TRIGGER',
                        id: data.shutter_trigger.id,
                        slot_number: mySlotNumber || activeSlotIndex || 1,
                        take_number: triggeredTake,
                        fire_at_ms: data.shutter_trigger.fire_at_ms
                    });
                }
                triggerCountdownAndCapture(data.shutter_trigger.fire_at_ms, triggeredTake);
                return;
            }
        } catch (e) {}

        triggerCountdownAndCapture();
    }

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

    let isCountingDown = false;
    function triggerCountdownAndCapture(fireAtServerMs = null, takeNumFromServer = null) {
        if (isCountingDown) return;
        isCountingDown = true;

        const shutterBtn = document.getElementById('shutterBtn');
        if (shutterBtn) {
            shutterBtn.disabled = true;
            shutterBtn.classList.add('opacity-50', 'scale-95');
        }

        const countdownOverlay = document.getElementById('countdownOverlay');
        const countdownNumber = document.getElementById('countdownNumber');
        countdownOverlay.classList.remove('hidden');

        const fireAtLocalMs = fireAtServerMs ? fireAtServerMs - serverClockOffsetMs : Date.now() + 3000;
        let lastShown = null;

        const timer = setInterval(() => {
            const secondsLeft = Math.ceil((fireAtLocalMs - Date.now()) / 1000);
            if (secondsLeft > 0) {
                if (secondsLeft !== lastShown) {
                    lastShown = secondsLeft;
                    countdownNumber.textContent = Math.min(secondsLeft, 5);
                    playBeep(520, 0.1);
                }
            } else {
                clearInterval(timer);
                countdownOverlay.classList.add('hidden');
                executeFlashAndCapture(takeNumFromServer);
                isCountingDown = false;
                if (shutterBtn) {
                    shutterBtn.disabled = false;
                    shutterBtn.classList.remove('opacity-50', 'scale-95');
                }
            }
        }, 50);
    }

    function executeFlashAndCapture(takeNumFromServer = null) {
        const flash = document.getElementById('screenFlash');
        flash.style.opacity = '0.9';
        playShutterSound();
        setTimeout(() => { flash.style.opacity = '0'; }, 180);

        const takeNum = takeNumFromServer || (currentTakeNumber + 1);
        currentTakeNumber = Math.max(currentTakeNumber, takeNum);

        const targetSlot = mySlotNumber || activeSlotIndex || 1;
        captureVideoFrameToSlot(targetSlot, takeNum);

        for (let s = 1; s <= totalSlotCount; s++) {
            if (s !== targetSlot) {
                captureRemoteBoxPreviewToSlot(s, takeNum);
            }
        }

        setTimeout(() => {
            renderComposite();
            const stripDataUrl = canvas.toDataURL('image/png');
            saveHdToLocalIndexedDb(1, stripDataUrl, takeNum, true);
        }, 120);

        if (mySlotNumber) {
            setActiveSlot(mySlotNumber);
        }
    }

    function captureRemoteBoxPreviewToSlot(slotNum, takeNum = null) {
        const remoteVideo = document.getElementById(`slotVideo-${slotNum}`);
        const remoteImg = document.getElementById(`slotLiveImg-${slotNum}`);
        let sourceEl = null;

        if (remoteVideo && !remoteVideo.classList.contains('hidden') && remoteVideo.videoWidth > 0) {
            sourceEl = remoteVideo;
        } else if (remoteImg && !remoteImg.classList.contains('hidden') && remoteImg.complete && remoteImg.naturalWidth > 0) {
            sourceEl = remoteImg;
        }

        if (!sourceEl) return;

        try {
            const pCanvas = document.createElement('canvas');
            pCanvas.width = 1280;
            pCanvas.height = 960;
            pCanvas.getContext('2d').drawImage(sourceEl, 0, 0, 1280, 960);
            const dataUrl = pCanvas.toDataURL('image/jpeg', 0.90);
            saveHdToLocalIndexedDb(slotNum, dataUrl, takeNum || currentTakeNumber, false);
            loadPhotoIntoSlot(slotNum, dataUrl, false);
        } catch (e) {}
    }

    function captureVideoFrameToSlot(slotNum, takeNum = null) {
        const effectiveTake = takeNum || Math.max(1, currentTakeNumber);

        const hdCanvas = document.createElement('canvas');
        const hdW = 1280;
        const hdH = 960;
        hdCanvas.width = hdW;
        hdCanvas.height = hdH;
        const hdCtx = hdCanvas.getContext('2d');

        if (isMirrored) {
            hdCtx.translate(hdW, 0);
            hdCtx.scale(-1, 1);
        }

        const myVideo = getMySlotVideoElement();
        if (isCameraRunning && myVideo && myVideo.videoWidth > 0) {
            hdCtx.drawImage(myVideo, 0, 0, hdW, hdH);
        } else {
            hdCtx.fillStyle = '#e7d4ff';
            hdCtx.fillRect(0, 0, hdW, hdH);
            hdCtx.fillStyle = '#000000';
            hdCtx.font = 'bold 42px monospace';
            hdCtx.textAlign = 'center';
            hdCtx.fillText(`JEPRETAN #${effectiveTake} • KOTAK #${slotNum}`, hdW / 2, hdH / 2 - 20);
        }

        const hdDataUrl = hdCanvas.toDataURL('image/jpeg', 0.92);

        saveHdToLocalIndexedDb(slotNum, hdDataUrl, effectiveTake, false);
        loadPhotoIntoSlot(slotNum, hdDataUrl, true);

        const thumbCanvas = document.createElement('canvas');
        thumbCanvas.width = 240;
        thumbCanvas.height = 180;
        thumbCanvas.getContext('2d').drawImage(hdCanvas, 0, 0, 240, 180);
        const lowResPreviewUrl = thumbCanvas.toDataURL('image/jpeg', 0.35);

        syncPreviewAndVoiceToServer({
            slot_number: slotNum,
            take_number: effectiveTake,
            preview_data: lowResPreviewUrl
        });

        if (roomChannel) {
            roomChannel.postMessage({
                type: 'SLOT_PREVIEW',
                slot_number: slotNum,
                take_number: effectiveTake,
                preview_data: lowResPreviewUrl
            });
        }

        showToast(`📸 Jepretan #${effectiveTake} tersimpan!`);
    }

    function loadPhotoIntoSlot(slotNum, dataUrl, showNotification = false) {
        const img = new Image();
        img.onload = () => {
            slotPhotos[slotNum] = img;
            updateSlotUI(slotNum, dataUrl);
            renderComposite();
        };
        img.src = dataUrl;
    }

    function uploadPhotoToSlot(event, slotNum) {
        if (isSlotClaimedByOther(slotNum)) {
            showToast(`🔒 Kotak #${slotNum} sudah dipilih peserta lain!`);
            event.target.value = '';
            return;
        }
        const file = event.target.files[0];
        if (!file) return;

        const reader = new FileReader();
        reader.onload = (e) => {
            const hdDataUrl = e.target.result;
            currentTakeNumber = Math.max(1, currentTakeNumber + 1);
            saveHdToLocalIndexedDb(slotNum, hdDataUrl, currentTakeNumber, false);
            loadPhotoIntoSlot(slotNum, hdDataUrl, true);
            showToast(`Foto perangkat dimuat ke Kotak #${slotNum}!`);
        };
        reader.readAsDataURL(file);
    }

    function clearSlotPhoto(slotNum) {
        if (isSlotClaimedByOther(slotNum)) {
            showToast(`🔒 Kotak #${slotNum} milik peserta lain!`);
            return;
        }
        delete slotPhotos[slotNum];
        delete localHdVault[slotNum];
        updateLocalVaultCounter();
        updateSlotUI(slotNum, null);
        renderComposite();
    }

    function setActiveSlot(slotNum) {
        activeSlotIndex = slotNum;
        for (let s = 1; s <= totalSlotCount; s++) {
            const row = document.getElementById(`slotRow-${s}`);
            if (row) {
                if (s === (mySlotNumber || slotNum)) {
                    row.classList.add('border-emerald-500', 'bg-emerald-50/40', 'dark:bg-emerald-950/20');
                    row.classList.remove('border-neutral-200', 'dark:border-neutral-800');
                } else {
                    row.classList.remove('border-emerald-500', 'bg-emerald-50/40', 'dark:bg-emerald-950/20');
                    row.classList.add('border-neutral-200', 'dark:border-neutral-800');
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
            badge.textContent = isSessionPaid ? 'HD SYNCED' : 'TERISI';
            badge.className = 'text-[9px] font-mono px-1.5 py-0.2 rounded-md bg-emerald-100 dark:bg-emerald-950 text-emerald-800 dark:text-emerald-200 font-bold';
        } else {
            thumb.src = '';
            thumb.classList.add('hidden');
            emptyIcon.classList.remove('hidden');
            badge.textContent = 'KOSONG';
            badge.className = 'text-[9px] font-mono px-1.5 py-0.2 rounded-md bg-neutral-200 dark:bg-neutral-800 text-neutral-600 dark:text-neutral-400';
        }

        const filledCount = Object.keys(slotPhotos).length;
        const slotFilledEl = document.getElementById('slotFilledCount');
        if (slotFilledEl) {
            slotFilledEl.textContent = `${filledCount} / ${totalSlotCount} Terisi`;
        }
    }

    // =========================================================================
    // ENGINE RENDER KANVAS COMPOSITOR
    // =========================================================================
    function renderComposite() {
        const cWidth = layoutConfig?.canvas?.width || 800;
        const cHeight = layoutConfig?.canvas?.height || 1200;

        canvas.width = cWidth;
        canvas.height = cHeight;

        ctx.fillStyle = layoutConfig?.canvas?.background_color || '#ffffff';
        ctx.fillRect(0, 0, cWidth, cHeight);

        if (layerZIndex === 'photo_on_top') {
            drawFrameOverlay(cWidth, cHeight);
            drawSlotPhotos();
        } else {
            drawSlotPhotos();
            drawFrameOverlay(cWidth, cHeight);
        }

        ctx.save();
        ctx.fillStyle = '#000000';
        ctx.font = 'italic 18px Georgia, serif';
        ctx.textAlign = 'center';
        ctx.fillText('SEFRAME', cWidth / 2, cHeight - 22);
        ctx.restore();

        if (!isSessionPaid) {
            ctx.save();
            ctx.fillStyle = 'rgba(0, 0, 0, 0.65)';
            ctx.fillRect(cWidth / 2 - 170, cHeight / 2 - 24, 340, 48);
            ctx.strokeStyle = '#3cd9b3';
            ctx.lineWidth = 2;
            ctx.strokeRect(cWidth / 2 - 170, cHeight / 2 - 24, 340, 48);
            ctx.fillStyle = '#ffffff';
            ctx.font = 'bold 14px monospace';
            ctx.textAlign = 'center';
            ctx.fillText('PREVIEW LOKAL • BAYAR TOKEN UNTUK HD', cWidth / 2, cHeight / 2 + 5);
            ctx.restore();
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

            const centerX = slot.x + (slot.width / 2);
            const centerY = slot.y + (slot.height / 2);

            if (photo && photo.complete && photo.naturalWidth > 0) {
                ctx.save();
                ctx.translate(centerX, centerY);
                if (slot.rotation) {
                    ctx.rotate((slot.rotation * Math.PI) / 180);
                }

                ctx.beginPath();
                ctx.rect(-slot.width / 2, -slot.height / 2, slot.width, slot.height);
                ctx.clip();

                applyFilterToCtx(ctx, currentFilter);
                drawImageCover(ctx, photo, -slot.width / 2, -slot.height / 2, slot.width, slot.height);
                ctx.restore();
            } else {
                ctx.save();
                ctx.translate(centerX, centerY);
                if (slot.rotation) {
                    ctx.rotate((slot.rotation * Math.PI) / 180);
                }

                ctx.beginPath();
                ctx.rect(-slot.width / 2, -slot.height / 2, slot.width, slot.height);
                ctx.clip();

                ctx.fillStyle = '#f3f4f6';
                ctx.fillRect(-slot.width / 2, -slot.height / 2, slot.width, slot.height);
                ctx.strokeStyle = '#d1d5db';
                ctx.lineWidth = 1;
                ctx.strokeRect(-slot.width / 2, -slot.height / 2, slot.width, slot.height);

                ctx.fillStyle = '#9ca3af';
                ctx.font = '14px monospace';
                ctx.textAlign = 'center';
                ctx.textBaseline = 'middle';
                ctx.fillText(`[ KOTAK #${slotNum} ]`, 0, 0);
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
                    btn.className = 'p-2 rounded-xl border border-neutral-900 dark:border-neutral-100 bg-neutral-900 dark:bg-white text-white dark:text-black text-xs font-semibold text-center transition shadow-xs';
                } else {
                    btn.className = 'p-2 rounded-xl border border-neutral-200 dark:border-neutral-700 bg-neutral-50 dark:bg-neutral-800 text-neutral-700 dark:text-neutral-300 text-xs font-medium text-center hover:border-black transition';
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
            if (btnPhoto) btnPhoto.className = 'flex-1 py-1.5 rounded-full text-xs font-medium border border-black bg-neutral-900 dark:bg-white text-white dark:text-black transition';
            if (btnFrame) btnFrame.className = 'flex-1 py-1.5 rounded-full text-xs font-medium border border-neutral-300 dark:border-neutral-700 bg-white dark:bg-neutral-800 text-neutral-700 dark:text-neutral-300 hover:border-black transition';
            if (label) label.textContent = 'Foto di atas Frame';
        } else {
            if (btnPhoto) btnPhoto.className = 'flex-1 py-1.5 rounded-full text-xs font-medium border border-neutral-300 dark:border-neutral-700 bg-white dark:bg-neutral-800 text-neutral-700 dark:text-neutral-300 hover:border-black transition';
            if (btnFrame) btnFrame.className = 'flex-1 py-1.5 rounded-full text-xs font-medium border border-black bg-neutral-900 dark:bg-white text-white dark:text-black transition';
            if (label) label.textContent = 'Frame di atas Foto';
        }
        renderComposite();
    }

    function switchBoothView(view) {
        const btnCam = document.getElementById('tabBtnCameras');
        const btnCanv = document.getElementById('tabBtnCanvas');
        const btnSplit = document.getElementById('tabBtnSplit');

        [btnCam, btnCanv, btnSplit].forEach(b => {
            if (b) {
                b.className = 'pb-2 text-neutral-500 hover:text-black dark:hover:text-white inline-flex items-center gap-1.5 transition';
            }
        });

        if (view === 'canvas') {
            if (btnCanv) btnCanv.className = 'pb-2 border-b-2 border-emerald-500 text-emerald-600 dark:text-emerald-400 font-semibold inline-flex items-center gap-1.5 transition';
            renderComposite();
        } else if (view === 'cameras') {
            if (btnCam) btnCam.className = 'pb-2 border-b-2 border-emerald-500 text-emerald-600 dark:text-emerald-400 font-semibold inline-flex items-center gap-1.5 transition';
        } else if (view === 'split') {
            if (btnSplit) btnSplit.className = 'pb-2 border-b-2 border-emerald-500 text-emerald-600 dark:text-emerald-400 font-semibold inline-flex items-center gap-1.5 transition';
            renderComposite();
        }
    }

    // =========================================================================
    // STEP 6 & 7: PEMBAYARAN TOKEN & UNDUH HD
    // =========================================================================
    async function finishShootingAndOpenPayment() {
        try {
            await fetch("{{ route('user.sessions.finish-shoot', $session->uuid) }}", {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json',
                    'X-CSRF-TOKEN': '{{ csrf_token() }}'
                }
            });
        } catch (e) {}

        sessionStatus = isSessionPaid ? 'completed' : 'awaiting_payment';
        timerRunning = false;
        syncStartAndShutterControls();
        updateFlowStepUI(5);
        openPaymentModal();
    }

    function openPaymentModal() {
        if (isSessionPaid) {
            showToast('Sesi sudah lunas! Anda dapat langsung mengunduh hasil HD.');
            return;
        }
        const modal = document.getElementById('modal-token-payment');
        if (modal) {
            modal.classList.remove('hidden');
            modal.classList.add('flex');
        }
    }

    function closePaymentModal() {
        const modal = document.getElementById('modal-token-payment');
        if (modal) {
            modal.classList.add('hidden');
            modal.classList.remove('flex');
        }
    }

    async function processTokenPayment(claimDemo = false) {
        const btn = document.getElementById('confirmPayBtn');
        const errBox = document.getElementById('paymentErrorBox');
        errBox.classList.add('hidden');
        btn.disabled = true;

        try {
            const res = await fetch("{{ route('user.sessions.pay', $session->uuid) }}", {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json',
                    'X-CSRF-TOKEN': '{{ csrf_token() }}'
                },
                body: JSON.stringify({
                    claim_demo_tokens: claimDemo
                })
            });

            const data = await res.json();
            if (!res.ok || !data.success) {
                const msg = data.message || (data.errors?.token ? data.errors.token[0] : 'Pembayaran gagal.');
                errBox.textContent = msg;
                errBox.classList.remove('hidden');
                btn.disabled = false;
                return;
            }

            isSessionPaid = true;
            if (typeof data.token_balance !== 'undefined') {
                const wal = document.getElementById('userWalletBalanceText');
                if (wal) wal.textContent = `${data.token_balance} Token`;
            }
            if (typeof data.download_remaining_seconds === 'number') {
                downloadLeft = data.download_remaining_seconds;
                paymentLeft = null;
                renderLifecycleTimers();
            }

            closePaymentModal();
            unlockPaidUiState();
            updateFlowStepUI(6);
            showToast(data.message || '🎉 Pembayaran berhasil! Silakan unduh hasil foto HD sekarang.');

            if (roomChannel) {
                roomChannel.postMessage({
                    type: 'SESSION_PAID',
                    download_remaining_seconds: data.download_remaining_seconds || 120
                });
            }

            await collectAndUploadLocalHdPhotosToServer();
        } catch (err) {
            errBox.textContent = 'Gagal menghubungi server pembayaran.';
            errBox.classList.remove('hidden');
        } finally {
            btn.disabled = false;
        }
    }

    function unlockPaidUiState() {
        isSessionPaid = true;

        const dlBanner = document.getElementById('postPaymentDownloadBanner');
        if (dlBanner) {
            dlBanner.classList.remove('hidden');
            dlBanner.classList.add('flex');
        }

        const stopBtn = document.getElementById('stopSessionBtn');
        if (stopBtn) {
            stopBtn.textContent = 'Selesaikan & Tutup Sesi';
        }

        const badge = document.getElementById('paymentStatusBadge');
        if (badge) {
            badge.textContent = '✓ LUNAS (HD TERBUKA)';
            badge.className = 'text-[10px] font-mono px-2 py-0.5 rounded-md bg-emerald-100 text-emerald-800 dark:bg-emerald-950 dark:text-emerald-300 font-bold';
        }

        const vaultMode = document.getElementById('vaultModeBadge');
        if (vaultMode) vaultMode.textContent = 'MODE: CLOUD HD SYNCED';

        const dlBtnText = document.getElementById('downloadBtnText');
        if (dlBtnText) dlBtnText.textContent = 'Unduh Strip HD (.PNG)';

        const saveBtnText = document.getElementById('saveBtnText');
        if (saveBtnText) saveBtnText.textContent = 'Simpan Strip HD ke Riwayat Database';

        renderComposite();
    }

    async function collectAndUploadLocalHdPhotosToServer() {
        const saveBtnText = document.getElementById('saveBtnText');
        if (saveBtnText) saveBtnText.textContent = 'Mengumpulkan Semua Jepretan HD ke Server...';

        try {
            let uploadedCount = 0;

            for (const slotKey of Object.keys(localHdVault)) {
                const sNum = parseInt(slotKey, 10);
                const hdData = localHdVault[slotKey];
                if (hdData && !allSessionTakes.some(t => !t.is_composite && t.slot_number === sNum)) {
                    saveHdToLocalIndexedDb(sNum, hdData, Math.max(1, currentTakeNumber), false);
                }
            }

            for (const takeItem of allSessionTakes) {
                if (!takeItem || !takeItem.hd_data_url || uploadedTakeKeys.has(takeItem.id)) {
                    continue;
                }
                const r = await fetch("{{ route('user.sessions.photos.store', $session->uuid) }}", {
                    method: 'POST',
                    headers: {
                        'Content-Type': 'application/json',
                        'X-CSRF-TOKEN': '{{ csrf_token() }}'
                    },
                    body: JSON.stringify({
                        image_data: takeItem.hd_data_url,
                        slot_number: parseInt(takeItem.slot_number || 1, 10),
                        take_number: parseInt(takeItem.take_number || 1, 10),
                        is_composite: Boolean(takeItem.is_composite),
                        enforce_paid: true
                    })
                });
                if (r.ok) {
                    uploadedTakeKeys.add(takeItem.id);
                    uploadedCount++;
                }
            }

            renderComposite();
            const compositeHdDataUrl = canvas.toDataURL('image/png');
            const finalTake = Math.max(1, currentTakeNumber + 1);
            const compRes = await fetch("{{ route('user.sessions.photos.store', $session->uuid) }}", {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json',
                    'X-CSRF-TOKEN': '{{ csrf_token() }}'
                },
                body: JSON.stringify({
                    image_data: compositeHdDataUrl,
                    slot_number: 1,
                    take_number: finalTake,
                    is_composite: true,
                    enforce_paid: true
                })
            });

            const compJson = await compRes.json();
            if (compJson.success) {
                const dbCount = document.getElementById('dbPhotosCountText');
                if (dbCount) dbCount.textContent = `${uploadedCount + 1} Foto HD`;
                const dbNote = document.getElementById('dbStorageNote');
                if (dbNote) dbNote.textContent = 'Tersimpan di Host (7 Hari) & siap diunduh semua peserta';
                updateFlowStepUI(7);
                showToast('✅ Semua hasil jepretan HD berhasil disimpan! Silakan klik Unduh.');
            }
        } catch (e) {
            console.error('Gagal mengumpulkan foto HD:', e);
        } finally {
            if (saveBtnText) saveBtnText.textContent = 'Simpan Strip HD ke Riwayat Database';
        }
    }

    function handleSaveToDatabaseAction() {
        if (!isSessionPaid) {
            openPaymentModal();
            return;
        }
        collectAndUploadLocalHdPhotosToServer();
    }

    function handleDownloadOrPayAction() {
        if (!isSessionPaid) {
            openPaymentModal();
            return;
        }
        downloadCompositeImage();
    }

    function downloadCompositeImage() {
        renderComposite();
        const link = document.createElement('a');
        link.download = `SEFRAME-HD-STRIP-${sessionCode}-${Date.now()}.png`;
        link.href = canvas.toDataURL('image/png');
        link.click();
        updateFlowStepUI(7);
        showToast('📥 Mengunduh strip foto versi HD...');
    }

    // =========================================================================
    // SINKRONISASI REAL-TIME ANTAR PESERTA ROOM
    // =========================================================================
    async function syncPreviewAndVoiceToServer(payload) {
        try {
            await fetch("{{ route('user.sessions.sync-preview', $session->uuid) }}", {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json',
                    'X-CSRF-TOKEN': '{{ csrf_token() }}'
                },
                body: JSON.stringify(payload)
            });
        } catch (e) {}
    }

    function initRoomSyncPolling() {
        if (roomChannel) {
            roomChannel.onmessage = (event) => {
                const msg = event.data || {};
                if (msg.type === 'LIVE_CAMERA_FRAME' && msg.frame && msg.peer_id !== rtcPeerId) {
                    renderRemoteLiveFrame(msg.peer_id, msg.name, msg.frame, msg.slot_number);
                } else if (msg.type === 'TIMER_STARTED') {
                    sessionStatus = 'in_progress';
                    remainingSeconds = msg.remaining_seconds || 240;
                    timerRunning = true;
                    waitingLeft = null;
                    renderLifecycleTimers(false);
                    syncStartAndShutterControls();
                    applySlotAssignmentsUI(currentSlotAssignments);
                    updateFlowStepUI(4);
                    showToast('⏱️ Host memulai sesi foto 4 menit!');
                } else if (msg.type === 'SHUTTER_TRIGGER' && msg.id !== lastShutterTriggerId) {
                    lastShutterTriggerId = msg.id;
                    sessionStatus = 'in_progress';
                    timerRunning = true;
                    syncStartAndShutterControls();
                    applySlotAssignmentsUI(currentSlotAssignments);
                    triggerCountdownAndCapture(msg.fire_at_ms || null, msg.take_number || null);
                } else if (msg.type === 'SLOT_PREVIEW' && msg.slot_number && msg.preview_data) {
                    const tNum = msg.take_number || Math.max(1, currentTakeNumber);
                    if (msg.slot_number !== mySlotNumber) {
                        saveHdToLocalIndexedDb(msg.slot_number, msg.preview_data, tNum, false);
                        loadPhotoIntoSlot(msg.slot_number, msg.preview_data, false);
                        const slotImg = document.getElementById(`slotLiveImg-${msg.slot_number}`);
                        if (slotImg) {
                            slotImg.src = msg.preview_data;
                            slotImg.classList.remove('hidden');
                            document.getElementById(`slotPlaceholder-${msg.slot_number}`)?.classList.add('hidden');
                        }
                    }
                } else if (msg.type === 'SESSION_PAID') {
                    if (typeof msg.download_remaining_seconds === 'number') {
                        downloadLeft = msg.download_remaining_seconds;
                        paymentLeft = null;
                        renderLifecycleTimers();
                    }
                    unlockPaidUiState();
                    collectAndUploadLocalHdPhotosToServer();
                    showToast('🎉 Pembayaran berhasil! Silakan unduh hasil foto HD Anda.');
                }
            };
        }

        const pollRoomState = async () => {
            if (sessionEnded) return;
            try {
                const res = await fetch("{{ route('user.sessions.state', $session->uuid) }}", { headers: { 'Accept': 'application/json' } });
                if (res.status === 410) {
                    const endBody = await res.json().catch(() => ({}));
                    handleSessionEnded(endBody.message || 'Sesi telah berakhir dan dihapus.', endBody.redirect || null);
                    return;
                }
                if (res.status === 404) {
                    handleSessionEnded('Sesi telah dihapus. Silakan buat sesi baru.');
                    return;
                }
                if (res.ok) {
                    const state = await res.json();
                    serverClockOffsetMs = state.server_time_ms - Date.now();
                    sessionStatus = state.status || sessionStatus;
                    if (typeof state.current_take === 'number' && state.current_take > currentTakeNumber) {
                        currentTakeNumber = state.current_take;
                    }
                    applyLifecycleState(state);

                    const lastSwap = state.room_state?.last_slot_swap;
                    if (lastSwap && lastSwap.id && lastSwap.id !== lastSeenSlotSwapId) {
                        const isFirstLoad = (lastSeenSlotSwapId === null);
                        lastSeenSlotSwapId = lastSwap.id;
                        if (!isFirstLoad && lastSwap.from_slot && lastSwap.to_slot) {
                            swapSlotLocalMedia(parseInt(lastSwap.from_slot, 10), parseInt(lastSwap.to_slot, 10));
                            Object.keys(rtcPeers).forEach(pid => attachRemoteTile(pid, true));
                        }
                    }

                    if (state.slot_assignments) {
                        applySlotAssignmentsUI(state.slot_assignments);
                    }

                    if (state.live_frames) {
                        Object.values(state.live_frames).forEach(item => {
                            if (item && item.peer_id && item.peer_id !== rtcPeerId && item.frame) {
                                renderRemoteLiveFrame(item.peer_id, item.name, item.frame, item.slot_number);
                            }
                        });
                    }

                    const trigger = state.room_state?.shutter_trigger;
                    if (trigger && trigger.id && trigger.id !== lastShutterTriggerId) {
                        lastShutterTriggerId = trigger.id;
                        const staleMs = trigger.fire_at_ms ? (state.server_time_ms - trigger.fire_at_ms) : 0;
                        if (staleMs < 10000) {
                            triggerCountdownAndCapture(trigger.fire_at_ms || null, trigger.take_number || state.current_take || null);
                        }
                    }

                    const serverTakes = state.room_state?.takes || {};
                    Object.values(serverTakes).forEach(t => {
                        if (t && t.slot_number && t.take_number && t.preview_data) {
                            const takeId = `${sessionUuid}_take_${t.take_number}_slot_${t.slot_number}`;
                            if (!allSessionTakes.some(item => item.id === takeId)) {
                                saveHdToLocalIndexedDb(parseInt(t.slot_number, 10), t.preview_data, parseInt(t.take_number, 10), false);
                            }
                        }
                    });

                    const previews = state.room_state?.previews || {};
                    Object.keys(previews).forEach(sNum => {
                        const p = previews[sNum];
                        if (p && p.preview_data && !slotPhotos[sNum]) {
                            loadPhotoIntoSlot(parseInt(sNum, 10), p.preview_data, false);
                        }
                    });

                    if (typeof state.db_photos_count !== 'undefined') {
                        const dbCount = document.getElementById('dbPhotosCountText');
                        if (dbCount) dbCount.textContent = `${state.db_photos_count} Foto HD`;
                    }

                    if (state.is_paid && !isSessionPaid) {
                        unlockPaidUiState();
                        collectAndUploadLocalHdPhotosToServer();
                        updateFlowStepUI(7);
                        showToast('🎉 Pembayaran token selesai! Silakan unduh hasil foto HD.');
                    }
                }
            } catch (e) {}
            if (!sessionEnded) {
                setTimeout(pollRoomState, document.hidden ? 4000 : 2000);
            }
        };

        setTimeout(pollRoomState, 250);
    }

    // =========================================================================
    // SIKLUS HIDUP SESI & ROSTER
    // =========================================================================
    const stopSessionUrl = "{{ route('user.sessions.stop', $session->uuid) }}";
    const kickSessionUrl = "{{ route('user.sessions.kick', $session->uuid) }}";
    const afterSessionUrl = "{{ auth()->check() ? route('user.dashboard') : route('home') }}";
    let sessionEnded = false;
    let waitingLeft = null;
    let paymentLeft = null;
    let downloadLeft = @json($session->is_paid && $session->downloadDeadline() ? max(0, (int) ceil(now()->diffInSeconds($session->downloadDeadline(), false))) : null);

    function formatClock(totalSeconds) {
        const sec = Math.max(0, Math.floor(totalSeconds));
        return `${String(Math.floor(sec / 60)).padStart(2, '0')}:${String(sec % 60).padStart(2, '0')}`;
    }

    function handleSessionEnded(message, customRedirect = null) {
        if (sessionEnded) return;
        sessionEnded = true;
        showToast(message || 'Sesi telah berakhir.');
        try { if (localStream) localStream.getTracks().forEach(t => t.stop()); } catch (e) {}
        try { Object.keys(rtcPeers).forEach(id => closeRtcPeer(id)); } catch (e) {}
        setTimeout(() => { window.location.href = customRedirect || afterSessionUrl; }, 2200);
    }

    function applyLifecycleState(state) {
        if (state.status === 'cancelled') {
            handleSessionEnded('Host telah menghentikan sesi. Silakan buat sesi baru.');
            return;
        }

        const fill = document.getElementById('roomFillBadge');
        if (fill) {
            fill.textContent = `${state.room_online ?? 0} / ${state.room_capacity ?? totalSlotCount} Peserta`;
        }

        const noticeText = document.getElementById('waitingSlotNoticeText');
        if (noticeText) {
            if (state.status === 'in_progress') {
                noticeText.innerHTML = '🔄 <strong>Sesi Berlangsung:</strong> Anda dapat <strong>bertukar posisi (⇄ Tukar Posisi)</strong> dengan klik tombol tukar pada kotak peserta lain.';
            } else if (state.is_paid) {
                noticeText.innerHTML = '✅ <strong>Sesi Selesai & Lunas:</strong> Silakan unduh seluruh hasil jepretan HD Anda dalam waktu 2 menit.';
            } else {
                noticeText.innerHTML = `📌 <strong>Waktu Tunggu:</strong> Pilih <strong>Kotak Foto (#1 .. #${state.room_capacity ?? totalSlotCount})</strong> terlebih dahulu sebelum sesi dimulai.`;
            }
        }

        if (state.status === 'in_progress') {
            if (!timerRunning && typeof state.remaining_seconds === 'number') {
                remainingSeconds = state.remaining_seconds;
                renderTimerDisplay(remainingSeconds);
            }
            timerRunning = true;
        } else {
            timerRunning = false;
        }
        syncStartAndShutterControls();

        waitingLeft = (typeof state.waiting_remaining_seconds === 'number') ? state.waiting_remaining_seconds : null;
        paymentLeft = (typeof state.payment_remaining_seconds === 'number' && !state.is_paid) ? state.payment_remaining_seconds : null;
        downloadLeft = (typeof state.download_remaining_seconds === 'number' && state.is_paid) ? state.download_remaining_seconds : (state.is_paid ? downloadLeft : null);
        renderLifecycleTimers(state.waiting_warning === true);

        const hint = document.getElementById('startBlockedHint');
        if (hint) {
            const notStarted = ['ready', 'waiting'].includes(state.status);
            if (notStarted && !state.room_full) {
                hint.textContent = `Sesi belum bisa dimulai: tunggu semua peserta terhubung (${state.room_online ?? 0} dari ${state.room_capacity ?? totalSlotCount} peserta) dan memilih Kotak Foto.`;
                hint.classList.remove('hidden');
            } else if (notStarted && !state.all_slots_selected) {
                hint.textContent = `Langkah Ruang Tunggu: Semua peserta wajib memilih Kotak Foto (${state.slots_selected ?? 0} dari ${state.room_capacity ?? totalSlotCount} kotak terpilih) sebelum Host memulai sesi.`;
                hint.classList.remove('hidden');
            } else {
                hint.classList.add('hidden');
            }
        }

        renderRoster(state.participants || []);
    }

    function renderLifecycleTimers(forceWarning = false) {
        const waitBadge = document.getElementById('waitingTimerBadge');
        const waitText = document.getElementById('waitingTimerText');
        const warnBox = document.getElementById('waitingWarningBox');
        const payBadge = document.getElementById('paymentTimerBadge');
        const payText = document.getElementById('paymentTimerText');
        const dlBadge = document.getElementById('downloadTimerBadge');
        const dlText = document.getElementById('downloadTimerText');
        const bannerDlText = document.getElementById('bannerDownloadTimer');

        if (waitBadge) {
            if (waitingLeft === null) {
                waitBadge.classList.add('hidden');
            } else {
                waitBadge.classList.remove('hidden');
                waitText.textContent = formatClock(waitingLeft);
            }
        }
        if (warnBox) {
            const warn = waitingLeft !== null && (forceWarning || waitingLeft <= 60);
            warnBox.classList.toggle('hidden', !warn);
            warnBox.classList.toggle('flex', warn);
        }
        if (payBadge) {
            if (paymentLeft === null) {
                payBadge.classList.add('hidden');
            } else {
                payBadge.classList.remove('hidden');
                payText.textContent = formatClock(paymentLeft);
            }
        }
        if (dlBadge) {
            if (downloadLeft === null) {
                dlBadge.classList.add('hidden');
            } else {
                dlBadge.classList.remove('hidden');
                dlText.textContent = formatClock(downloadLeft);
            }
        }
        if (bannerDlText && downloadLeft !== null) {
            bannerDlText.textContent = formatClock(downloadLeft);
        }
        const modalTimer = document.getElementById('paymentModalTimer');
        if (modalTimer) {
            modalTimer.textContent = paymentLeft === null ? '--:--' : formatClock(paymentLeft);
        }
    }

    function renderRoster(participants) {
        const list = document.getElementById('rosterList');
        if (!list) return;
        list.replaceChildren();

        if (!participants.length) {
            const empty = document.createElement('li');
            empty.className = 'text-xs text-neutral-400 font-mono';
            empty.textContent = 'Belum ada peserta terhubung.';
            list.appendChild(empty);
            return;
        }

        participants.forEach(p => {
            const li = document.createElement('li');
            li.className = 'flex items-center justify-between gap-2 p-2 rounded-xl border text-xs font-mono '
                + (p.online ? 'border-neutral-200 dark:border-neutral-800 bg-white dark:bg-neutral-800' : 'border-rose-300 bg-rose-50 dark:bg-rose-950/40');

            const left = document.createElement('div');
            left.className = 'flex items-center gap-2 min-w-0';
            const dot = document.createElement('span');
            dot.className = 'w-2 h-2 rounded-full shrink-0 ' + (p.online ? 'bg-emerald-500' : 'bg-rose-500');
            const label = document.createElement('span');
            label.className = 'truncate';
            const isMe = p.peer_id === rtcPeerId;
            label.textContent = `${p.slot ? 'Kotak #' + p.slot + ' • ' : 'Belum Pilih • '}${p.name}${p.is_host ? ' (Host)' : ''}${isMe ? ' (Anda)' : ''}`;
            const status = document.createElement('span');
            status.className = p.online ? 'text-emerald-600 font-semibold' : 'text-rose-600 font-bold';
            status.textContent = p.online ? 'Online' : 'Terputus';
            left.append(dot, label, status);
            li.appendChild(left);

            if (isHostUser && !p.is_host && !isMe && p.peer_id) {
                const btn = document.createElement('button');
                btn.type = 'button';
                btn.className = 'px-2 py-0.5 text-[10px] font-bold rounded-lg border border-rose-300 text-rose-600 hover:bg-rose-600 hover:text-white transition shrink-0';
                btn.textContent = p.online ? 'Keluarkan' : 'Hapus';
                btn.addEventListener('click', () => kickParticipant(p.peer_id, p.name));
                li.appendChild(btn);
            }

            list.appendChild(li);
        });
    }

    async function confirmAction(title, message, confirmText) {
        if (typeof modalConfirm === 'function') {
            return await modalConfirm({ title, message, confirmText, cancelText: 'Batal', type: 'warning', isDanger: true, badge: 'KONFIRMASI' });
        }
        return window.confirm(message);
    }

    async function kickParticipant(peerId, name) {
        const ok = await confirmAction('Keluarkan Peserta', `Keluarkan ${name} dari sesi? Kotaknya akan dikosongkan.`, 'Ya, Keluarkan');
        if (!ok) return;

        try {
            const res = await fetch(kickSessionUrl, {
                method: 'POST',
                headers: { 'Content-Type': 'application/json', 'Accept': 'application/json', 'X-CSRF-TOKEN': '{{ csrf_token() }}' },
                body: JSON.stringify({ peer_id: peerId })
            });
            const data = await res.json();
            showToast(data.message || (res.ok ? 'Peserta dikeluarkan.' : 'Gagal mengeluarkan peserta.'));
            if (res.ok && data.participants) {
                renderRoster(data.participants);
                if (data.slot_assignments) applySlotAssignmentsUI(data.slot_assignments);
            }
        } catch (e) {
            showToast('Gagal menghubungi server.');
        }
    }

    async function stopSessionByHost() {
        const title = isSessionPaid ? 'Selesaikan & Tutup Sesi' : 'Hentikan Sesi';
        const msg = isSessionPaid
            ? 'Tutup ruang live sesi sekarang? Seluruh hasil foto tetap tersimpan di akun Host selama 7 hari.'
            : 'Hentikan sesi ini untuk semua peserta? Sesi akan dihapus dan tidak bisa dilanjutkan.';
        const btnLabel = isSessionPaid ? 'Ya, Tutup Sesi' : 'Ya, Hentikan Sesi';

        const ok = await confirmAction(title, msg, btnLabel);
        if (!ok) return;

        try {
            const res = await fetch(stopSessionUrl, {
                method: 'POST',
                headers: { 'Content-Type': 'application/json', 'Accept': 'application/json', 'X-CSRF-TOKEN': '{{ csrf_token() }}' }
            });
            const data = await res.json();
            if (res.ok && data.success) {
                handleSessionEnded(data.message, data.redirect || afterSessionUrl);
                return;
            }
            showToast(data.message || 'Gagal menghentikan sesi.');
        } catch (e) {
            showToast('Gagal menghubungi server.');
        }
    }

    setInterval(() => {
        if (sessionEnded) return;
        if (waitingLeft !== null && waitingLeft > 0) waitingLeft--;
        if (paymentLeft !== null && paymentLeft > 0) paymentLeft--;
        if (downloadLeft !== null && downloadLeft > 0) {
            downloadLeft--;
            if (downloadLeft === 0) {
                handleSessionEnded('Waktu unduh 2 menit selesai. Sesi ditutup dan hasil foto disimpan di akun Host selama 7 hari.');
            }
        }
        renderLifecycleTimers();
    }, 1000);

    function updateFlowStepUI(activeStep) {
        // Map step 1..8 gracefully into 7 stepper elements
        const mappedStep = Math.min(7, Math.max(1, activeStep <= 5 ? activeStep : (activeStep >= 8 ? 7 : activeStep)));
        for (let i = 1; i <= 7; i++) {
            const el = document.getElementById(`flowStep-${i}`);
            if (!el) continue;
            if (i <= mappedStep) {
                el.className = 'flex-1 px-3 py-2 rounded-xl bg-emerald-50 dark:bg-emerald-950/40 text-emerald-900 dark:text-emerald-200 border border-emerald-300 dark:border-emerald-700/60 flex items-center gap-2 transition font-semibold';
                const badge = el.querySelector('span');
                if (badge) {
                    badge.className = 'w-5 h-5 rounded-full bg-emerald-600 text-white flex items-center justify-center text-[10px] font-bold shrink-0';
                }
            }
        }
    }

    function copyRoomCode() {
        navigator.clipboard.writeText(sessionCode).then(() => {
            showToast(`Kode bilik ${sessionCode} berhasil disalin!`);
        });
    }

    function copyInviteLink() {
        const inviteUrl = "{{ url('/room/' . $session->session_code) }}";
        navigator.clipboard.writeText(inviteUrl).then(() => {
            const btnText = document.getElementById('copyLinkBtnText');
            if (btnText) {
                btnText.textContent = 'Link Disalin!';
                setTimeout(() => { btnText.textContent = 'Salin Link Undangan'; }, 2000);
            }
            updateFlowStepUI(2);
            showToast('🔗 Link sesi berhasil disalin! Bagikan ke teman Anda.');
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
        }, 3500);
    }
</script>
@endsection
