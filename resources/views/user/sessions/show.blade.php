@extends('layouts.app')
@section('title', 'Bilik Photobooth Live - ' . $session->title)
@section('hide_header', '1')

@section('content')
@php
    $shootMinutesLabel = max(1, (int) round(($session->duration_seconds ?: \App\Models\PhotoSession::shootDurationSeconds()) / 60));
    $shootFormatted = gmdate('i:s', (int) ($session->duration_seconds ?: \App\Models\PhotoSession::shootDurationSeconds()));
    $waitingFormatted = gmdate('i:s', \App\Models\PhotoSession::waitingMinutes() * 60);
    $paymentFormatted = gmdate('i:s', \App\Models\PhotoSession::paymentGraceSeconds());
    $downloadFormatted = gmdate('i:s', \App\Models\PhotoSession::downloadGraceSeconds());
@endphp
<div class="space-y-6 pb-28">
    <!-- ======================================================================
         1. SESSION HEADER: Breadcrumb, Title, Live Status, Duration & Room Code
         (Ditampilkan khusus pemilik room / Host; disembunyikan bagi guest/undangan)
         ====================================================================== -->
    <div id="sessionHeaderBar" class="{{ $isHost ? 'flex' : 'hidden' }} flex-col lg:flex-row justify-between items-start lg:items-center gap-4 bg-white dark:bg-[#141416] p-4 sm:p-5 rounded-none border border-black dark:border-[#2e2e33] shadow-sm transition">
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
                <span id="sessionTimerDisplay" class="font-bold text-emerald-400 tracking-wider">{{ $shootFormatted }}</span>
            </div>

            <!-- Kode Ruangan & Tombol Salin -->
            <div class="inline-flex items-center gap-2 px-3 py-1.5 rounded-full bg-neutral-100 dark:bg-neutral-800 border border-black dark:border-neutral-700 text-xs font-mono">
                <span class="text-neutral-500 dark:text-neutral-400 text-[11px] font-sans">Kode Sesi</span>
                <span class="font-bold tracking-wider text-black dark:text-white select-all" id="roomCodeText">{{ $session->session_code }}</span>
                <button type="button" id="roomCodeCopyBtn" onclick="copyRoomCode()" class="text-neutral-500 hover:text-black dark:hover:text-white transition p-0.5 cursor-pointer" title="Salin Kode Bilik" aria-label="Salin Kode Bilik">
                    <svg class="w-3.5 h-3.5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                        <rect x="9" y="9" width="13" height="13" rx="2" ry="2"></rect>
                        <path d="M5 15H4a2 2 0 0 1-2-2V4a2 2 0 0 1 2-2h9a2 2 0 0 1 2 2v1"></path>
                    </svg>
                </button>
            </div>

            <!-- Tombol Utama Salin Link Undangan (Selalu Terlihat untuk Host) -->
            <button type="button" id="headerCopyLinkBtn" onclick="copyInviteLink()" class="inline-flex items-center gap-1.5 px-3.5 py-1.5 rounded-full bg-black dark:bg-white text-white dark:text-black hover:bg-neutral-800 dark:hover:bg-neutral-200 border border-black dark:border-white text-xs font-semibold transition shadow-xs cursor-pointer active:scale-95" title="Salin link undangan untuk dibagikan ke teman">
                <svg id="headerCopyLinkIcon" class="w-3.5 h-3.5 shrink-0" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                    <path d="M10 13a5 5 0 0 0 7.54.54l3-3a5 5 0 0 0-7.07-7.07l-1.72 1.71"/>
                    <path d="M14 11a5 5 0 0 0-7.54-.54l-3 3a5 5 0 0 0 7.07 7.07l1.71-1.71"/>
                </svg>
                <svg id="headerCopyLinkCheckIcon" class="w-3.5 h-3.5 shrink-0 hidden" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5">
                    <polyline points="20 6 9 17 4 12"/>
                </svg>
                <span id="headerCopyLinkBtnText">Salin Link</span>
            </button>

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
         (Khusus pemilik room / Host; disembunyikan bagi guest/undangan)
         ====================================================================== -->
    <div id="sessionStepperBar" class="{{ $isHost ? '' : 'hidden' }} bg-white dark:bg-[#141416] border border-black dark:border-[#2e2e33] rounded-none p-2.5 shadow-sm overflow-x-auto">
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
                <span class="truncate">Foto </span>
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
             LEFT COLUMN — LIVE STUDIO & STRIP PREVIEW (7 COLS HOST / FULL CENTERED GUEST)
             ================================================================== -->
        <div id="studioMainColumn" class="{{ $isHost ? 'lg:col-span-7' : 'lg:col-span-12 max-w-4xl mx-auto w-full' }} space-y-5">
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
                            Ruang Tunggu <span id="waitingTimerText">{{ $waitingFormatted }}</span>
                        </span>

                        <span id="paymentTimerBadge" class="hidden inline-flex items-center gap-1.5 px-3 py-1.5 rounded-full bg-rose-100 dark:bg-rose-950/60 border border-black dark:border-rose-700 text-rose-900 dark:text-rose-200 text-xs font-mono font-bold">
                            Batas Bayar <span id="paymentTimerText">{{ $paymentFormatted }}</span>
                        </span>

                        <span id="downloadTimerBadge" class="hidden inline-flex items-center gap-1.5 px-3 py-1.5 rounded-full bg-emerald-100 dark:bg-emerald-950/60 border border-black dark:border-emerald-700 text-emerald-900 dark:text-emerald-200 text-xs font-mono font-bold">
                            Waktu Unduh <span id="downloadTimerText">{{ $downloadFormatted }}</span>
                        </span>
                    </div>
                </div>

                <!-- Guidance banner for slot selection & Start Session CTA -->
                <div id="waitingSlotNotice" class="p-3 rounded-none bg-emerald-50/70 dark:bg-emerald-950/30 border border-black dark:border-emerald-800/50 text-xs text-neutral-800 dark:text-neutral-200 flex flex-col sm:flex-row sm:items-center justify-between gap-2.5">
                    <span id="waitingSlotNoticeText">
                        @if ($isHost)
                            📌 <strong>Waktu Tunggu:</strong> Klik langsung <strong>Kotak Foto (#1 .. #{{ $frame->slot_count ?: 2 }})</strong> di atas frame atau di bawah, lalu klik <strong>Mulai Sesi</strong> untuk mengaktifkan tombol jepret foto.
                        @else
                            📌 <strong>Mode Tamu Undangan:</strong> Klik langsung <strong>Kotak Foto (#1 .. #{{ $frame->slot_count ?: 2 }})</strong> pada <strong>frame di bawah</strong> untuk memilih posisi foto Anda, lalu tunggu Host memulai sesi.
                        @endif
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
                <!-- Sumber Video/Stream Live tersembunyi (offscreen agar decoder video tetap aktif untuk preview langsung di dalam frame) -->
                <div id="videoStageGrid" style="position: fixed; left: -9999px; top: 0; width: 640px; opacity: 0; pointer-events: none; overflow: hidden;" class="grid {{ $stageGridCols }} gap-3.5" aria-hidden="true" data-slot-count="{{ $totalSlots }}">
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

                            <!-- Placeholder Avatar saat belum ditempati (klik langsung kotak untuk memilih) -->
                            <div
                                id="slotPlaceholder-{{ $s }}"
                                onclick="selectAndClaimSlot({{ $s }})"
                                role="button"
                                tabindex="0"
                                title="Klik untuk langsung memilih Kotak #{{ $s }}"
                                class="w-full h-full flex flex-col items-center justify-center p-4 text-center bg-gradient-to-b from-neutral-900 to-neutral-950 hover:from-neutral-800 hover:to-neutral-900 text-neutral-300 space-y-2 cursor-pointer transition"
                            >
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
                                        onclick="event.stopPropagation(); selectAndClaimSlot({{ $s }})"
                                        class="px-3.5 py-1.5 text-xs font-semibold rounded-full border border-black bg-emerald-500 hover:bg-emerald-400 text-black transition shadow-xs cursor-pointer"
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

                            <!-- Indikator Bicara (Kiri Bawah) -->
                            <div class="absolute bottom-2.5 left-2.5 flex items-center gap-2 z-10">
                                <div id="slotSpeakingBadge-{{ $s }}" class="hidden px-2 py-0.5 rounded-none bg-emerald-500 text-black text-[10px] font-bold border border-black">
                                    🔊 BICARA
                                </div>
                            </div>

                            <!-- Tombol Kamera Cepat (Kanan Bawah) - Red when off, base when on -->
                            <div class="absolute bottom-2.5 right-2.5 z-10">
                                <button type="button" id="slotCamBtn-{{ $s }}" onclick="event.stopPropagation(); toggleLocalCamera()" class="w-8 h-8 rounded-full bg-rose-600/90 hover:bg-rose-700 text-white flex items-center justify-center transition border border-rose-400 shadow-xs" title="Toggle Kamera (Merah = Mati, Base = Aktif)">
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

                        <!-- HTML5 Canvas Utama + Hotspot Klik Pilih Kotak Langsung di Atas Frame -->
                        @php
                            $canvasCfgW = max(1, (int) ($frame->layout_config['canvas']['width'] ?? 800));
                            $canvasCfgH = max(1, (int) ($frame->layout_config['canvas']['height'] ?? 1200));
                            $frameSlotsList = $frame->layout_config['slots'] ?? [];
                        @endphp
                        <div id="canvasSlotStage" class="relative inline-block max-w-full leading-none">
                            <canvas
                                id="compositorCanvas"
                                width="{{ $canvasCfgW }}"
                                height="{{ $canvasCfgH }}"
                                class="block max-w-full h-auto max-h-[520px] rounded-xl border border-neutral-200 dark:border-neutral-700 bg-white select-none shadow-md"
                            ></canvas>

                            <!-- Preview Hasil Jepretan Strip (muncul saat meninjau hasil jepretan dengan tombol Prev/Next) -->
                            <img
                                id="stripTakePreviewImg"
                                src=""
                                alt="Preview Hasil Strip"
                                class="hidden absolute inset-0 w-full h-full object-contain rounded-xl z-20 pointer-events-none select-none bg-white"
                            />

                            <div id="canvasSlotHotspotsLayer" class="absolute inset-0 pointer-events-none">
                                @foreach ($frameSlotsList as $slotIdx => $slotCfg)
                                    @php
                                        $hotspotNum = (int) ($slotCfg['order'] ?? ($slotIdx + 1));
                                        $leftPct = round((((float) ($slotCfg['x'] ?? 0)) / $canvasCfgW) * 100, 4);
                                        $topPct = round((((float) ($slotCfg['y'] ?? 0)) / $canvasCfgH) * 100, 4);
                                        $widthPct = round((((float) ($slotCfg['width'] ?? 0)) / $canvasCfgW) * 100, 4);
                                        $heightPct = round((((float) ($slotCfg['height'] ?? 0)) / $canvasCfgH) * 100, 4);
                                        $slotRot = (float) ($slotCfg['rotation'] ?? 0);
                                        $rotStyle = $slotRot != 0.0 ? "transform: rotate({$slotRot}deg);" : '';
                                    @endphp
                                    <button
                                        type="button"
                                        id="canvasSlotHotspot-{{ $hotspotNum }}"
                                        data-slot="{{ $hotspotNum }}"
                                        onclick="selectAndClaimSlot({{ $hotspotNum }})"
                                        style="left: {{ $leftPct }}%; top: {{ $topPct }}%; width: {{ $widthPct }}%; height: {{ $heightPct }}%; {{ $rotStyle }}"
                                        title="Klik untuk memilih Kotak #{{ $hotspotNum }} langsung di frame"
                                        class="pointer-events-auto absolute flex items-center justify-center border-2 border-dashed border-black/30 hover:border-emerald-500 hover:bg-emerald-500/10 transition cursor-pointer group rounded-sm"
                                    >
                                        <span
                                            id="canvasSlotHotspotLabel-{{ $hotspotNum }}"
                                            class="px-3 py-1 rounded-full bg-emerald-500 group-hover:bg-emerald-400 text-black text-[11px] font-semibold border border-black shadow-sm transition whitespace-nowrap"
                                        >
                                            Pilih Kotak #{{ $hotspotNum }}
                                        </span>
                                    </button>
                                @endforeach
                            </div>
                        </div>
                    </div>

                    <!-- Bottom Strip Pagination & Status -->
                    <div class="flex items-center justify-between gap-2 flex-wrap text-xs pt-1 px-1">
                        <div class="flex items-center gap-2">
                            <button type="button" id="prevTakeBtn" onclick="navigateTakes(-1)" class="h-8 px-2.5 rounded-full border border-black dark:border-neutral-700 bg-white dark:bg-neutral-800 hover:bg-neutral-100 dark:hover:bg-neutral-700 inline-flex items-center gap-1 text-neutral-800 dark:text-neutral-200 font-medium transition cursor-pointer" title="Jepretan Sebelumnya">
                                &larr; <span class="hidden sm:inline">Prev</span>
                            </button>
                            <span id="takePaginationDisplay" class="font-mono text-xs px-2.5 py-1 rounded-full bg-neutral-100 dark:bg-neutral-800 border border-neutral-300 dark:border-neutral-700 text-neutral-800 dark:text-neutral-200 font-semibold">Live</span>
                            <button type="button" id="nextTakeBtn" onclick="navigateTakes(1)" class="h-8 px-2.5 rounded-full border border-black dark:border-neutral-700 bg-white dark:bg-neutral-800 hover:bg-neutral-100 dark:hover:bg-neutral-700 inline-flex items-center gap-1 text-neutral-800 dark:text-neutral-200 font-medium transition cursor-pointer" title="Jepretan Berikutnya">
                                <span class="hidden sm:inline">Next</span> &rarr;
                            </button>
                            <button type="button" id="toggleAnimPlayBtn" onclick="toggleSessionAnimation()" class="hidden h-8 px-3 rounded-full bg-[#cdffea] hover:bg-emerald-300 text-black border border-black font-semibold text-xs inline-flex items-center gap-1 transition cursor-pointer" title="Putar atau hentikan animasi hasil jepretan">
                                <span id="sessionAnimIcon">&#9654;</span>
                                <span id="sessionAnimLabel">Play</span>
                            </button>
                            <button type="button" id="downloadAnimBtn" onclick="downloadSessionAnimation()" class="hidden h-8 px-3 rounded-full bg-black hover:bg-neutral-800 text-white border border-black font-semibold text-xs inline-flex items-center gap-1 transition cursor-pointer" title="Unduh animasi video dari semua jepretan">
                                <span>&#8681;</span>
                                <span id="sessionAnimDlLabel">Animasi</span>
                            </button>
                            <button type="button" id="backToLiveBtn" onclick="showLivePreviewOnFrame()" class="hidden h-8 px-3 rounded-full bg-emerald-500 hover:bg-emerald-400 text-black border border-black font-semibold text-xs transition cursor-pointer" title="Kembali ke Kamera Live">
                                Live Kamera
                            </button>
                        </div>
                        <div class="flex items-center gap-2 font-mono text-[11px] text-neutral-500">
                            <span id="canvasStatusText">Live Preview (Tidak Disimpan)</span>
                        </div>
                    </div>
                </div>

                <!-- Booth Cameras View (Hidden tab container) -->
                <div id="boothCamerasView" class="hidden"></div>
            </div>
        </div>

        <!-- ==================================================================
             RIGHT COLUMN — SESSION CONFIGURATION & ACTIONS (5 COLS — KHUSUS HOST)
             ================================================================== -->
        <div id="hostConfigSidebar" class="{{ $isHost ? 'lg:col-span-5 space-y-4' : 'hidden' }}">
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
                    <button type="button" id="saveToDbPayBtn" onclick="handleSaveToDatabaseAction()" class="w-full py-3 px-4 rounded-full bg-emerald-600 hover:bg-emerald-700 active:scale-[0.99] text-white border border-black font-semibold text-xs sm:text-sm shadow-sm flex items-center justify-center gap-2 transition">
                        <svg class="w-4 h-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><rect x="1" y="4" width="22" height="16" rx="2" ry="2"/><line x1="1" y1="10" x2="23" y2="10"/></svg>
                        <span id="saveBtnText">{{ $session->is_paid ? 'Simpan & Kumpulkan Strip HD' : 'Bayar & Simpan HD' }}</span>
                    </button>

                    <!-- Secondary Button: Unduh Strip HD -->
                    <button type="button" id="topBarDownloadBtn" onclick="handleDownloadOrPayAction()" class="w-full py-2.5 px-4 rounded-full border border-black dark:border-neutral-700 hover:bg-neutral-100 dark:hover:bg-neutral-800 text-neutral-800 dark:text-neutral-200 font-medium text-xs sm:text-sm flex items-center justify-center gap-2 transition">
                        <svg class="w-4 h-4 text-neutral-600 dark:text-neutral-400" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M21 15v4a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2v-4"/><polyline points="7 10 12 15 17 10"/><line x1="12" y1="15" x2="12" y2="3"/></svg>
                        <span id="downloadBtnText">{{ $session->is_paid ? 'Unduh Strip HD (.PNG)' : 'Unduh Strip HD (.PNG)' }}</span>
                    </button>
                    <p id="paymentLockedHint" class="{{ $session->is_paid || !in_array($session->status, ['waiting', 'ready'], true) ? 'hidden' : '' }} text-[11px] font-mono text-amber-700 dark:text-amber-400 text-center">
                        Pembayaran token hanya aktif setelah sesi dimulai.
                    </p>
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
    </div>

    <!-- Tengah: Start Sesi / Live Badge & Primary Shutter Button -->
    <div class="flex items-center gap-2.5 sm:gap-3">
        @if ($isHost)
            <button
                type="button"
                id="dockStartSessionBtn"
                onclick="startFourMinuteSession()"
                class="{{ $session->status === 'in_progress' || $session->is_paid ? 'hidden' : 'inline-flex' }} items-center gap-1.5 px-3.5 py-2 rounded-full text-xs font-semibold bg-black hover:bg-emerald-600 text-white border border-black dark:border-white transition cursor-pointer shadow-xs shrink-0"
                title="Mulai Sesi Foto {{ $shootMinutesLabel }} Menit untuk mengaktifkan tombol jepret"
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

        <span id="dockAutoSeqBadge" class="hidden items-center gap-1.5 px-2.5 py-1 rounded-full text-[10px] font-mono font-bold bg-rose-600 text-white border border-black shrink-0">
            <span class="w-1.5 h-1.5 rounded-full bg-white animate-ping"></span>
            <span id="dockAutoSeqText">AUTO 1/{{ config('photobooth.max_takes_per_session', 10) }}</span>
        </span>

        <!-- Primary Capture Button (Aktif setelah Host menekan Mulai Sesi) -->
        <button
            type="button"
            id="shutterBtn"
            onclick="handleHostShutterClick()"
            aria-label="Jepret Foto"
            {{ $session->status === 'in_progress' ? '' : 'disabled' }}
            title="{{ $session->status === 'in_progress' ? 'Jepret Otomatis sampai maksimal (klik lagi untuk berhenti)' : 'Tekan Mulai Sesi terlebih dahulu untuk mengaktifkan tombol jepret' }}"
            class="w-13 h-13 sm:w-14 sm:h-14 rounded-full border-2 flex items-center justify-center transition-all transform shrink-0 {{ $session->status === 'in_progress' ? 'bg-emerald-500 hover:bg-emerald-600 active:scale-95 shadow-lg border-black dark:border-white text-white ring-4 ring-emerald-500/20 cursor-pointer' : 'bg-neutral-200 dark:bg-neutral-800 border-neutral-400 dark:border-neutral-600 text-neutral-400 dark:text-neutral-500 cursor-not-allowed opacity-70' }}"
        >
            <svg id="shutterCamIcon" class="w-6 h-6 sm:w-7 sm:h-7" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                <path d="M23 19a2 2 0 0 1-2 2H3a2 2 0 0 1-2-2V8a2 2 0 0 1 2-2h4l2-3h6l2 3h4a2 2 0 0 1 2 2z"></path>
                <circle cx="12" cy="13" r="4"></circle>
            </svg>
            <svg id="shutterStopIcon" class="hidden w-5 h-5 sm:w-6 sm:h-6" viewBox="0 0 24 24" fill="currentColor">
                <rect x="6" y="6" width="12" height="12" rx="1.5"></rect>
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
            <span id="bottomTimerDisplay" class="font-mono font-bold text-xs sm:text-sm text-neutral-900 dark:text-white">{{ $shootFormatted }}</span>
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
    const maxTakesPerSession = {{ max(1, (int) config('photobooth.max_takes_per_session', 10)) }};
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

    let currentTakeViewIndex = -1; // -1 = Mode Live Kamera; >= 0 = Indeks strip hasil jepretan

    function getCompositeTakes() {
        return allSessionTakes
            .filter(t => t && t.is_composite && t.hd_data_url)
            .sort((a, b) => (a.take_number || 0) - (b.take_number || 0));
    }

    function updateTakePreviewControls() {
        const takes = getCompositeTakes();
        const display = document.getElementById('takePaginationDisplay');
        const backBtn = document.getElementById('backToLiveBtn');
        const playBtn = document.getElementById('toggleAnimPlayBtn');
        const dlAnimBtn = document.getElementById('downloadAnimBtn');
        const statusEl = document.getElementById('canvasStatusText');
        const previewImg = document.getElementById('stripTakePreviewImg');
        const hotspots = document.getElementById('canvasSlotHotspotsLayer');

        if (playBtn) playBtn.classList.toggle('hidden', takes.length < 1);
        if (dlAnimBtn) dlAnimBtn.classList.toggle('hidden', takes.length < 1);

        if (currentTakeViewIndex >= 0 && takes[currentTakeViewIndex]) {
            const item = takes[currentTakeViewIndex];
            if (previewImg) {
                previewImg.src = item.hd_data_url;
                previewImg.classList.remove('hidden');
            }
            if (hotspots) hotspots.classList.add('hidden');
            if (backBtn) backBtn.classList.remove('hidden');
            if (display) {
                display.textContent = `Hasil ${currentTakeViewIndex + 1} / ${takes.length}`;
            }
            if (statusEl) {
                const kb = Math.round(((item.hd_data_url.length - (item.hd_data_url.indexOf(',') + 1)) * 3) / 4 / 1024);
                statusEl.textContent = `Preview Strip #${item.take_number} (${kb} KB HD)`;
            }
        } else {
            currentTakeViewIndex = -1;
            if (previewImg) {
                previewImg.classList.add('hidden');
                previewImg.src = '';
            }
            if (hotspots) hotspots.classList.remove('hidden');
            if (backBtn) backBtn.classList.add('hidden');
            if (display) {
                const usedCount = Math.min(maxTakesPerSession, takes.length);
                display.textContent = usedCount > 0 ? `Live (${usedCount}/${maxTakesPerSession})` : `Live (0/${maxTakesPerSession})`;
            }
            if (statusEl) {
                statusEl.textContent = 'Live Preview (Tidak Disimpan)';
            }
        }
    }

    let sessionAnimTimer = null;

    function stopSessionAnimation() {
        if (sessionAnimTimer) {
            clearInterval(sessionAnimTimer);
            sessionAnimTimer = null;
        }
        const playBtn = document.getElementById('toggleAnimPlayBtn');
        const icon = document.getElementById('sessionAnimIcon');
        const label = document.getElementById('sessionAnimLabel');
        if (playBtn) {
            playBtn.classList.remove('bg-rose-500', 'text-white', 'hover:bg-rose-600');
            playBtn.classList.add('bg-[#cdffea]', 'text-black', 'hover:bg-emerald-300');
        }
        if (icon) icon.innerHTML = '&#9654;';
        if (label) label.textContent = 'Play';
    }

    function toggleSessionAnimation() {
        if (sessionAnimTimer) {
            stopSessionAnimation();
            return;
        }
        const takes = getCompositeTakes();
        if (!takes.length) {
            showToast('Belum ada hasil jepretan untuk diputar sebagai animasi.');
            return;
        }

        const playBtn = document.getElementById('toggleAnimPlayBtn');
        const icon = document.getElementById('sessionAnimIcon');
        const label = document.getElementById('sessionAnimLabel');
        if (playBtn) {
            playBtn.classList.remove('bg-[#cdffea]', 'text-black', 'hover:bg-emerald-300');
            playBtn.classList.add('bg-rose-500', 'text-white', 'hover:bg-rose-600');
        }
        if (icon) icon.innerHTML = '&#9632;';
        if (label) label.textContent = 'Stop';

        if (currentTakeViewIndex < 0 || currentTakeViewIndex >= takes.length) {
            currentTakeViewIndex = 0;
        }
        updateTakePreviewControls();

        sessionAnimTimer = setInterval(() => {
            const currentTakes = getCompositeTakes();
            if (!currentTakes.length) {
                stopSessionAnimation();
                return;
            }
            currentTakeViewIndex = (currentTakeViewIndex + 1) % currentTakes.length;
            updateTakePreviewControls();
        }, 200);
    }

    async function downloadSessionAnimation() {
        if (!isSessionPaid) {
            openPaymentModal();
            return;
        }
        const takes = getCompositeTakes();
        if (!takes.length) {
            showToast('Belum ada hasil jepretan untuk diunduh sebagai animasi.');
            return;
        }
        const btn = document.getElementById('downloadAnimBtn');
        const lbl = document.getElementById('sessionAnimDlLabel');
        if (btn) btn.disabled = true;
        if (lbl) lbl.textContent = '0%';

        try {
            const urls = takes.map(t => t.hd_data_url);
            const result = await window.SeframeAnimator.exportVideo(urls, {
                filename: `SEFRAME-ANIMASI-${sessionCode}-${Date.now()}`,
                holdMs: 200,
                fadeMs: 45,
                cycles: 4,
                boomerang: true,
                maxDim: 900,
                onProgress: (pct) => {
                    if (lbl) lbl.textContent = `${pct}%`;
                }
            });
            showToast(`🎬 Animasi hasil jepretan berhasil diunduh (.${result.ext})!`);
        } catch (err) {
            showToast(err?.message || 'Gagal merender animasi video.');
        } finally {
            if (btn) btn.disabled = false;
            if (lbl) lbl.textContent = 'Animasi';
        }
    }

    function showLivePreviewOnFrame() {
        stopSessionAnimation();
        currentTakeViewIndex = -1;
        updateTakePreviewControls();
        renderComposite();
    }

    function showStripTakePreview(index) {
        const takes = getCompositeTakes();
        if (!takes.length) {
            showLivePreviewOnFrame();
            return;
        }
        currentTakeViewIndex = Math.max(0, Math.min(takes.length - 1, index));
        updateTakePreviewControls();
    }

    function navigateTakes(direction) {
        stopSessionAnimation();
        const takes = getCompositeTakes();
        if (!takes.length) {
            showToast('Belum ada hasil jepretan. Klik tombol jepret saat sesi berjalan.');
            return;
        }

        if (currentTakeViewIndex === -1) {
            // Dari mode Live: Prev menuju hasil terakhir, Next menuju hasil pertama
            currentTakeViewIndex = direction < 0 ? takes.length - 1 : 0;
        } else {
            const nextIdx = currentTakeViewIndex + direction;
            if (nextIdx >= takes.length || nextIdx < 0) {
                // Lewat batas -> kembali ke mode Live Kamera
                showLivePreviewOnFrame();
                return;
            }
            currentTakeViewIndex = nextIdx;
        }

        updateTakePreviewControls();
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
                    // Hanya simpan & pulihkan foto strip HD gabungan (bukan foto kotak terpisah)
                    if (r.is_composite && r.id && r.id.includes('_take_')) {
                        if (!allSessionTakes.some(t => t.id === r.id)) {
                            allSessionTakes.push(r);
                        }
                        if (r.take_number && r.take_number > currentTakeNumber) {
                            currentTakeNumber = r.take_number;
                        }
                    } else if (!r.is_composite) {
                        try { store.delete(r.id); } catch (err) {}
                    }
                });
                updateLocalVaultCounter();
                updateLocalVault24hDisplay();
                updateTakePreviewControls();
                renderAllTakesGallery();
            };
        } catch (e) {}
    }

    function updateLocalVaultCounter() {
        const count = getCompositeTakes().length;
        const el = document.getElementById('localVaultCountText');
        if (el) el.textContent = `${count} Strip HD`;
        updateTakePreviewControls();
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
        const stripTakes = getCompositeTakes();
        if (!stripTakes.length) {
            downloadCompositeImage();
            return;
        }
        stripTakes.forEach((item, idx) => {
            setTimeout(() => {
                const a = document.createElement('a');
                const ext = item.hd_data_url.startsWith('data:image/png') ? 'png' : 'jpg';
                a.download = `SEFRAME-${sessionCode}-STRIP-${item.take_number}.${ext}`;
                a.href = item.hd_data_url;
                a.click();
            }, idx * 240);
        });
        showToast(`📥 Mengunduh ${stripTakes.length} strip HD gabungan!`);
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

    // 1. Muat Gambar Bingkai PNG + cache versi preview ringan agar live compositor 30 FPS sangat ringan
    let previewOverlayCanvas = null;
    let previewOverlayScale = 0;

    function getPreviewRenderScale(cWidth, cHeight) {
        const maxDim = Math.max(cWidth, cHeight);
        if (maxDim <= 520) return 1;
        return 520 / maxDim;
    }

    function buildPreviewOverlayCache() {
        if (!frameOverlayImage || !frameOverlayImage.complete || frameOverlayImage.naturalWidth === 0) return;
        const cWidth = layoutConfig?.canvas?.width || 800;
        const cHeight = layoutConfig?.canvas?.height || 1200;
        const scale = getPreviewRenderScale(cWidth, cHeight);
        const pW = Math.max(1, Math.round(cWidth * scale));
        const pH = Math.max(1, Math.round(cHeight * scale));
        const off = document.createElement('canvas');
        off.width = pW;
        off.height = pH;
        const oCtx = off.getContext('2d');
        oCtx.imageSmoothingEnabled = true;
        oCtx.imageSmoothingQuality = 'medium';
        oCtx.drawImage(frameOverlayImage, 0, 0, pW, pH);
        previewOverlayCanvas = off;
        previewOverlayScale = scale;
    }

    function loadFrameOverlay() {
        frameOverlayImage = new Image();
        frameOverlayImage.crossOrigin = 'anonymous';
        frameOverlayImage.onload = () => {
            buildPreviewOverlayCache();
            renderComposite(false);
        };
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

            // Kamera lokal diambil HD-ready (untuk jepretan tajam), sementara stream WebRTC di-downscale agar live gerakan super mulus
            const videoConstraints = currentStreamRes === 'low'
                ? { width: { ideal: 960, max: 1280 }, height: { ideal: 720, max: 960 }, frameRate: { ideal: 30, max: 30 }, facingMode: 'user' }
                : { width: { ideal: 1280 }, height: { ideal: 720 }, frameRate: { ideal: 30, max: 30 }, facingMode: 'user' };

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
                    ? 'Live Ringan 24-30fps • Jepret HD'
                    : 'Live Standar • Jepret HD';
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
    const RTC_CONFIG = {
        iceServers: [
            { urls: ['stun:stun.l.google.com:19302', 'stun:stun1.l.google.com:19302', 'stun:stun.cloudflare.com:3478'] }
        ],
        iceCandidatePoolSize: 4
    };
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
        // Resolusi preview fallback sangat ringan (192x144 JPEG ~3 KB) agar gerakan lebih smooth sebelum WebRTC tersambung
        const fw = 192;
        const fh = 144;
        if (!liveFrameCanvas) {
            liveFrameCanvas = document.createElement('canvas');
            liveFrameCanvas.width = fw;
            liveFrameCanvas.height = fh;
        }
        const lCtx = liveFrameCanvas.getContext('2d');
        lCtx.save();
        if (isMirrored) {
            lCtx.translate(fw, 0);
            lCtx.scale(-1, 1);
        }
        lCtx.drawImage(myVideo, 0, 0, fw, fh);
        lCtx.restore();
        return liveFrameCanvas.toDataURL('image/jpeg', 0.32);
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
            if (sessionEnded || document.hidden || allRemotePeersHaveRtcVideo()) return;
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
        }, 160);

        const scheduleNextPush = async () => {
            if (sessionEnded) return;
            const rtcReady = allRemotePeersHaveRtcVideo();
            const shouldPush = !document.hidden && latestRemotePeerCount > 0 && !rtcReady;
            if (shouldPush) {
                await pushLiveFrameToServer();
            }
            // Saat fallback aktif (WebRTC belum tersambung), dorong frame ringan tiap ~140ms (~6-7 FPS smooth)
            setTimeout(scheduleNextPush, document.hidden ? 4000 : (rtcReady ? 4000 : 140));
        };
        setTimeout(scheduleNextPush, 250);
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
        const getNextPollDelay = () => {
            if (document.hidden) return 4000;
            if (allRemotePeersHaveRtcVideo()) return 2500;
            // Saat handshake WebRTC berlangsung, poll cepat (300ms) agar koneksi P2P langsung nyambung < 1 detik
            return latestRemotePeerCount > 0 ? 300 : 900;
        };
        let delay = getNextPollDelay();
        try {
            const prevParam = prevRtcPeerId ? `&prev_peer=${encodeURIComponent(prevRtcPeerId)}` : '';
            const slotParam = mySlotNumber ? `&slot=${mySlotNumber}` : '';
            const rtcVideoParam = allRemotePeersHaveRtcVideo() ? '&has_rtc_video=1' : '';
            const res = await fetch(`${signalsPollUrl}?peer=${rtcPeerId}${prevParam}${slotParam}${rtcVideoParam}&after=${lastSignalId}`, { headers: { 'Accept': 'application/json' } });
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
                delay = getNextPollDelay();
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
        // Prioritaskan kelancaran FPS (maintain-framerate) dengan resolusi live rendah (~240p) agar super mulus
        try {
            const vParams = entry.videoSender.getParameters();
            if (!vParams.encodings || !vParams.encodings.length) vParams.encodings = [{}];
            vParams.degradationPreference = 'maintain-framerate';
            vParams.encodings[0].scaleResolutionDownBy = currentStreamRes === 'low' ? 2.5 : 2.0;
            vParams.encodings[0].maxBitrate = currentStreamRes === 'low' ? 180000 : 280000;
            vParams.encodings[0].maxFramerate = 24;
            await entry.videoSender.setParameters(vParams);
        } catch (e) {}

        try {
            const aParams = entry.audioSender.getParameters();
            if (!aParams.encodings || !aParams.encodings.length) aParams.encodings = [{}];
            aParams.encodings[0].maxBitrate = 24000;
            await entry.audioSender.setParameters(aParams);
        } catch (e) {}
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
        // Wajib muted saat audio nonaktif agar browser/HP tidak memblokir autoplay video WebRTC!
        slotVideo.muted = !isVoiceActive;
        slotVideo.playsInline = true;
        slotVideo.autoplay = true;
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

            // Sinkronkan hotspot klik langsung di atas gambar frame canvas
            const hotspotEl = document.getElementById(`canvasSlotHotspot-${s}`);
            const hotspotLabelEl = document.getElementById(`canvasSlotHotspotLabel-${s}`);
            if (hotspotEl && hotspotLabelEl) {
                if (isMine) {
                    hotspotEl.className = 'pointer-events-auto absolute flex items-start justify-start p-1.5 border-2 border-emerald-500 bg-emerald-500/5 transition cursor-pointer rounded-sm';
                    hotspotLabelEl.className = 'px-2 py-0.5 rounded-full bg-emerald-500 text-black text-[10px] font-bold border border-black shadow-sm whitespace-nowrap';
                    hotspotLabelEl.textContent = `Kotak #${s} • Anda`;
                } else if (isOther) {
                    hotspotEl.className = 'pointer-events-auto absolute flex items-start justify-start p-1.5 border-2 border-amber-400/90 bg-black/5 transition cursor-not-allowed rounded-sm';
                    hotspotLabelEl.className = 'px-2 py-0.5 rounded-full bg-black/75 text-white text-[10px] font-semibold border border-white/25 shadow-sm whitespace-nowrap';
                    hotspotLabelEl.textContent = `Kotak #${s} • ${ownerLabel}`;
                } else {
                    hotspotEl.className = 'pointer-events-auto absolute flex items-center justify-center border-2 border-dashed border-black/30 hover:border-emerald-500 hover:bg-emerald-500/10 transition cursor-pointer group rounded-sm';
                    hotspotLabelEl.className = 'px-3 py-1 rounded-full bg-emerald-500 group-hover:bg-emerald-400 text-black text-[11px] font-semibold border border-black shadow-sm transition whitespace-nowrap';
                    hotspotLabelEl.textContent = `Pilih Kotak #${s}`;
                }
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

        const saveToDbPayBtn = document.getElementById('saveToDbPayBtn');
        const downloadBtn = document.getElementById('topBarDownloadBtn');
        const paymentLockedHint = document.getElementById('paymentLockedHint');
        const canPayOrDownload = isSessionPaid || !isWaiting;

        if (saveToDbPayBtn) {
            saveToDbPayBtn.disabled = !canPayOrDownload;
            saveToDbPayBtn.title = canPayOrDownload
                ? ''
                : 'Pembayaran token hanya aktif setelah sesi dimulai';
            saveToDbPayBtn.className = canPayOrDownload
                ? 'w-full py-3 px-4 rounded-full bg-emerald-600 hover:bg-emerald-700 active:scale-[0.99] text-white border border-black font-semibold text-xs sm:text-sm shadow-sm flex items-center justify-center gap-2 transition cursor-pointer'
                : 'w-full py-3 px-4 rounded-full bg-neutral-200 dark:bg-neutral-800 text-neutral-400 dark:text-neutral-500 border border-neutral-400 dark:border-neutral-600 font-semibold text-xs sm:text-sm flex items-center justify-center gap-2 transition cursor-not-allowed opacity-70';
        }
        if (downloadBtn) {
            downloadBtn.disabled = !canPayOrDownload;
            downloadBtn.title = canPayOrDownload
                ? ''
                : 'Pembayaran & unduh HD hanya aktif setelah sesi dimulai';
            downloadBtn.className = canPayOrDownload
                ? 'w-full py-2.5 px-4 rounded-full border border-black dark:border-neutral-700 hover:bg-neutral-100 dark:hover:bg-neutral-800 text-neutral-800 dark:text-neutral-200 font-medium text-xs sm:text-sm flex items-center justify-center gap-2 transition cursor-pointer'
                : 'w-full py-2.5 px-4 rounded-full border border-neutral-300 dark:border-neutral-700 bg-neutral-100 dark:bg-neutral-800/60 text-neutral-400 dark:text-neutral-500 font-medium text-xs sm:text-sm flex items-center justify-center gap-2 transition cursor-not-allowed opacity-70';
        }
        if (paymentLockedHint) {
            paymentLockedHint.classList.toggle('hidden', canPayOrDownload);
        }

        const autoSeqBadge = document.getElementById('dockAutoSeqBadge');
        const autoSeqText = document.getElementById('dockAutoSeqText');
        const camIcon = document.getElementById('shutterCamIcon');
        const stopIcon = document.getElementById('shutterStopIcon');
        const usedTakes = Math.max(currentTakeNumber, getCompositeTakes().length);
        const limitReached = usedTakes >= maxTakesPerSession;
        const canShoot = isInProgress && !limitReached;

        if (autoSeqBadge) {
            const showSeq = Boolean(isAutoCaptureSequence && canShoot);
            autoSeqBadge.classList.toggle('hidden', !showSeq);
            autoSeqBadge.classList.toggle('inline-flex', showSeq);
            if (autoSeqText && showSeq) {
                const nextNum = Math.min(maxTakesPerSession, usedTakes + (isCountingDown ? 0 : 1));
                autoSeqText.textContent = `AUTO ${nextNum}/${maxTakesPerSession} • STOP`;
            }
        }
        if (camIcon) camIcon.classList.toggle('hidden', Boolean(isAutoCaptureSequence && canShoot));
        if (stopIcon) stopIcon.classList.toggle('hidden', !(isAutoCaptureSequence && canShoot));

        if (shutterBtn && (!isCountingDown || isAutoCaptureSequence)) {
            if (isAutoCaptureSequence && canShoot) {
                shutterBtn.disabled = false;
                shutterBtn.title = `Klik untuk menghentikan sesi jepret otomatis (${usedTakes}/${maxTakesPerSession})`;
                shutterBtn.className = 'w-13 h-13 sm:w-14 sm:h-14 rounded-full bg-rose-600 hover:bg-rose-700 active:scale-95 shadow-lg border-2 border-black dark:border-white flex items-center justify-center text-white transition-all transform shrink-0 ring-4 ring-rose-500/30 cursor-pointer';
            } else {
                shutterBtn.disabled = !canShoot;
                if (canShoot) {
                    shutterBtn.title = `Jepret Otomatis (${usedTakes}/${maxTakesPerSession} terpakai — langsung lanjut hingga maksimal)`;
                    shutterBtn.className = 'w-13 h-13 sm:w-14 sm:h-14 rounded-full bg-emerald-500 hover:bg-emerald-600 active:scale-95 shadow-lg border-2 border-black dark:border-white flex items-center justify-center text-white transition-all transform shrink-0 ring-4 ring-emerald-500/20 cursor-pointer';
                } else {
                    shutterBtn.title = limitReached
                        ? `Batas maksimal ${maxTakesPerSession} foto per sesi telah tercapai. Silakan lanjut ke pembayaran.`
                        : (isWaiting
                            ? 'Tekan Mulai Sesi terlebih dahulu untuk mengaktifkan tombol jepret'
                            : 'Sesi pemotretan telah berakhir');
                    shutterBtn.className = 'w-13 h-13 sm:w-14 sm:h-14 rounded-full bg-neutral-200 dark:bg-neutral-800 border-2 border-neutral-400 dark:border-neutral-600 flex items-center justify-center text-neutral-400 dark:text-neutral-500 transition-all transform shrink-0 cursor-not-allowed opacity-70';
                }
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
                showToast('⏱️ Sesi foto {{ $shootMinutesLabel }} menit dimulai! Tombol Jepret Foto sekarang AKTIF.');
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
                    cancelAutoCaptureSequence(false);
                    syncStartAndShutterControls();
                    showToast('⏰ Waktu sesi {{ $shootMinutesLabel }} menit selesai! Silakan lanjut ke pembayaran token.');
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

    let isAutoCaptureSequence = false;
    let autoCaptureNextTimer = null;

    function cancelAutoCaptureSequence(announce = false) {
        if (autoCaptureNextTimer) {
            clearTimeout(autoCaptureNextTimer);
            autoCaptureNextTimer = null;
        }
        const wasActive = isAutoCaptureSequence;
        isAutoCaptureSequence = false;
        syncStartAndShutterControls();
        if (announce && wasActive) {
            showToast('⏹️ Sesi jepret otomatis dihentikan.');
        }
    }

    async function handleHostShutterClick() {
        if (sessionStatus !== 'in_progress') {
            cancelAutoCaptureSequence(false);
            showToast('Tekan tombol "Mulai Sesi" terlebih dahulu untuk mengaktifkan tombol jepret foto.', 'warning');
            return;
        }
        if (isAutoCaptureSequence) {
            cancelAutoCaptureSequence(true);
            return;
        }
        const usedTakes = Math.max(currentTakeNumber, getCompositeTakes().length);
        if (usedTakes >= maxTakesPerSession) {
            cancelAutoCaptureSequence(false);
            syncStartAndShutterControls();
            showToast(`Batas maksimal ${maxTakesPerSession} foto per sesi telah tercapai. Silakan lanjut ke pembayaran token.`, 'warning');
            return;
        }
        isAutoCaptureSequence = true;
        syncStartAndShutterControls();
        await dispatchSingleShutterTake();
    }

    async function dispatchSingleShutterTake() {
        if (sessionEnded || sessionStatus !== 'in_progress') {
            cancelAutoCaptureSequence(false);
            return;
        }
        const usedTakes = Math.max(currentTakeNumber, getCompositeTakes().length);
        if (usedTakes >= maxTakesPerSession) {
            cancelAutoCaptureSequence(false);
            syncStartAndShutterControls();
            showToast(`🎉 Batas maksimal ${maxTakesPerSession} foto per sesi telah tercapai! Silakan lanjut ke pembayaran token.`, 'warning');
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
                cancelAutoCaptureSequence(false);
                if (data.limit_reached) {
                    currentTakeNumber = Math.max(currentTakeNumber, maxTakesPerSession);
                    syncStartAndShutterControls();
                }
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
        } catch (e) {
            cancelAutoCaptureSequence(false);
            return;
        }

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

        // Kembali ke kamera live selama hitung mundur berlangsung
        currentTakeViewIndex = -1;
        const previewImg = document.getElementById('stripTakePreviewImg');
        if (previewImg) previewImg.classList.add('hidden');
        document.getElementById('backToLiveBtn')?.classList.add('hidden');
        renderComposite(false);

        const shutterBtn = document.getElementById('shutterBtn');
        if (shutterBtn && !isAutoCaptureSequence) {
            shutterBtn.disabled = true;
            shutterBtn.classList.add('opacity-50', 'scale-95');
        }
        syncStartAndShutterControls();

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
                isCountingDown = false;
                if (shutterBtn) {
                    shutterBtn.classList.remove('opacity-50', 'scale-95');
                }
                executeFlashAndCapture(takeNumFromServer);
                syncStartAndShutterControls();
            }
        }, 50);
    }

    // Kompres otomatis hasil gabungan strip HD agar selalu <= 2 MB per foto
    function estimateDataUrlBytes(dataUrl) {
        const commaIdx = dataUrl.indexOf(',');
        const base64Len = commaIdx >= 0 ? (dataUrl.length - commaIdx - 1) : dataUrl.length;
        return Math.ceil((base64Len * 3) / 4);
    }

    function exportCompressedStripDataUrl(sourceCanvas, maxBytes = 2 * 1024 * 1024) {
        // 1. Coba PNG lossless bila ukurannya sudah <= 2 MB
        const pngUrl = sourceCanvas.toDataURL('image/png');
        if (estimateDataUrlBytes(pngUrl) <= maxBytes) {
            return pngUrl;
        }

        // 2. Kompres sebagai JPEG HD dengan kualitas bertahap pada resolusi penuh
        for (const q of [0.94, 0.88, 0.82, 0.76, 0.68]) {
            const jpgUrl = sourceCanvas.toDataURL('image/jpeg', q);
            if (estimateDataUrlBytes(jpgUrl) <= maxBytes) {
                return jpgUrl;
            }
        }

        // 3. Jika masih > 2 MB, perkecil skala tipis agar tetap HD namun <= 2 MB
        let bestUrl = sourceCanvas.toDataURL('image/jpeg', 0.68);
        for (const scale of [0.85, 0.72, 0.60]) {
            const tmp = document.createElement('canvas');
            tmp.width = Math.max(400, Math.round(sourceCanvas.width * scale));
            tmp.height = Math.max(400, Math.round(sourceCanvas.height * scale));
            const tCtx = tmp.getContext('2d');
            tCtx.imageSmoothingEnabled = true;
            tCtx.imageSmoothingQuality = 'high';
            tCtx.drawImage(sourceCanvas, 0, 0, tmp.width, tmp.height);

            for (const q of [0.86, 0.78, 0.70]) {
                const candidate = tmp.toDataURL('image/jpeg', q);
                bestUrl = candidate;
                if (estimateDataUrlBytes(candidate) <= maxBytes) {
                    return candidate;
                }
            }
        }

        return bestUrl;
    }

    function composeHdStripFromSlotPhotos(slotPhotoMap, takeNum) {
        const prevPhotos = slotPhotos;
        slotPhotos = slotPhotoMap;
        renderComposite(true);
        const compressedStripUrl = exportCompressedStripDataUrl(canvas, 2 * 1024 * 1024);
        slotPhotos = {};
        // Kembalikan ukuran kanvas ke mode preview ringan agar live kamera tetap 30 FPS mulus
        renderComposite(false);
        return compressedStripUrl;
    }

    async function exchangeAndUpgradeShutterHd(takeNum, mySlot, myHdDataUrl, initialSlotDataUrls) {
        if (latestRemotePeerCount <= 0) return;

        const syncUrl = "{{ route('user.sessions.sync-preview', $session->uuid) }}";
        const headers = {
            'Content-Type': 'application/json',
            'Accept': 'application/json',
            'X-CSRF-TOKEN': '{{ csrf_token() }}'
        };

        let collectedFrames = {};
        try {
            const res = await fetch(syncUrl, {
                method: 'POST',
                headers,
                body: JSON.stringify({
                    peer_id: rtcPeerId,
                    shutter_take: takeNum,
                    shutter_slot: mySlot,
                    shutter_frame: myHdDataUrl
                })
            });
            if (res.ok) {
                const data = await res.json();
                collectedFrames = data.shutter_frames || {};
            }
        } catch (e) {}

        // Cek hingga 3 kali (jeda 550ms) untuk menunggu foto HD peserta lain masuk ke cache
        const expectedCount = Math.min(totalSlotCount, latestRemotePeerCount + 1);
        for (let attempt = 0; attempt < 3 && Object.keys(collectedFrames).length < expectedCount; attempt++) {
            await new Promise(r => setTimeout(r, 550));
            try {
                const pollRes = await fetch(syncUrl, {
                    method: 'POST',
                    headers,
                    body: JSON.stringify({
                        peer_id: rtcPeerId,
                        fetch_shutter_take: takeNum
                    })
                });
                if (pollRes.ok) {
                    const data = await pollRes.json();
                    collectedFrames = data.shutter_frames || collectedFrames;
                }
            } catch (e) {}
        }

        // Jika ada foto HD dari peserta lain, perbarui strip take ini ke kualitas HD penuh
        const hasRemoteHd = Object.keys(collectedFrames).some(sKey => parseInt(sKey, 10) !== mySlot && collectedFrames[sKey]?.frame);
        if (!hasRemoteHd) return;

        const mergedUrls = { ...initialSlotDataUrls };
        Object.entries(collectedFrames).forEach(([sKey, item]) => {
            if (item && item.frame) {
                mergedUrls[parseInt(sKey, 10)] = item.frame;
            }
        });

        const hdPhotoMap = {};
        await Promise.all(Object.entries(mergedUrls).map(([sKey, url]) => new Promise((resolve) => {
            const img = new Image();
            img.onload = () => { hdPhotoMap[parseInt(sKey, 10)] = img; resolve(); };
            img.onerror = () => resolve();
            img.src = url;
        })));

        const upgradedStripUrl = composeHdStripFromSlotPhotos(hdPhotoMap, takeNum);
        saveHdToLocalIndexedDb(1, upgradedStripUrl, takeNum, true);

        // Jika user sedang melihat preview take tersebut, langsung perbarui tampilannya dengan versi HD penuh
        const takes = getCompositeTakes();
        const takeIdx = takes.findIndex(t => t.take_number === takeNum);
        if (takeIdx >= 0 && currentTakeViewIndex === takeIdx) {
            showStripTakePreview(takeIdx);
        }
    }

    function executeFlashAndCapture(takeNumFromServer = null) {
        stopSessionAnimation();
        if (!takeNumFromServer && Math.max(currentTakeNumber, getCompositeTakes().length) >= maxTakesPerSession) {
            syncStartAndShutterControls();
            showToast(`Batas maksimal ${maxTakesPerSession} foto per sesi telah tercapai. Silakan lanjut ke pembayaran token.`, 'warning');
            return;
        }

        const flash = document.getElementById('screenFlash');
        flash.style.opacity = '0.9';
        playShutterSound();
        setTimeout(() => { flash.style.opacity = '0'; }, 180);

        const takeNum = Math.min(maxTakesPerSession, takeNumFromServer || (currentTakeNumber + 1));
        currentTakeNumber = Math.max(currentTakeNumber, takeNum);
        syncStartAndShutterControls();

        // Pastikan sedang tidak menutup canvas dengan preview lama saat memotret
        currentTakeViewIndex = -1;
        const previewImg = document.getElementById('stripTakePreviewImg');
        if (previewImg) previewImg.classList.add('hidden');

        // 1. Ambil tangkapan HD dari kamera lokal + snapshot instan dari slot lain
        const targetSlot = mySlotNumber || activeSlotIndex || 1;
        const snapshotPromises = [];
        const tempSlotPhotos = {};
        const initialSlotDataUrls = {};
        let myHdDataUrl = null;

        for (let s = 1; s <= totalSlotCount; s++) {
            const dataUrl = (s === targetSlot)
                ? captureLocalSlotSnapshotDataUrl(s, takeNum)
                : captureRemoteSlotSnapshotDataUrl(s);

            if (s === targetSlot) {
                myHdDataUrl = dataUrl;
            }

            if (dataUrl) {
                initialSlotDataUrls[s] = dataUrl;
                snapshotPromises.push(new Promise((resolve) => {
                    const img = new Image();
                    img.onload = () => {
                        tempSlotPhotos[s] = img;
                        resolve();
                    };
                    img.onerror = () => resolve();
                    img.src = dataUrl;
                }));
            }
        }

        Promise.all(snapshotPromises).then(() => {
            // 2. Gabungkan masing-masing foto ke dalam frame pada resolusi HD penuh & kompres <= 2 MB
            const compressedStripUrl = composeHdStripFromSlotPhotos(tempSlotPhotos, takeNum);
            saveHdToLocalIndexedDb(1, compressedStripUrl, takeNum, true);

            const takes = getCompositeTakes();
            const newIdx = takes.findIndex(t => t.take_number === takeNum);
            showStripTakePreview(newIdx >= 0 ? newIdx : takes.length - 1);

            const kb = Math.round(estimateDataUrlBytes(compressedStripUrl) / 1024);
            showToast(`📸 Strip HD #${takeNum} digabung & tersimpan (${kb} KB)! Gunakan Prev/Next untuk melihat.`);

            // 3. Jika ada peserta lain, tukar foto HD masing-masing perangkat di background agar hasil remote juga HD penuh
            if (myHdDataUrl && latestRemotePeerCount > 0) {
                exchangeAndUpgradeShutterHd(takeNum, targetSlot, myHdDataUrl, initialSlotDataUrls);
            }

            // 4. Jika mode jepret otomatis aktif, langsung lanjut ke jepretan berikutnya hingga batas maksimal tercapai
            if (isAutoCaptureSequence) {
                const usedCount = Math.max(currentTakeNumber, getCompositeTakes().length);
                if (!sessionEnded && sessionStatus === 'in_progress' && remainingSeconds > 0 && usedCount < maxTakesPerSession) {
                    if (autoCaptureNextTimer) clearTimeout(autoCaptureNextTimer);
                    autoCaptureNextTimer = setTimeout(() => {
                        if (isAutoCaptureSequence && !isCountingDown && !sessionEnded && sessionStatus === 'in_progress') {
                            dispatchSingleShutterTake();
                        }
                    }, 1400);
                } else {
                    cancelAutoCaptureSequence(false);
                    if (usedCount >= maxTakesPerSession) {
                        showToast(`🎉 Seluruh ${maxTakesPerSession}/${maxTakesPerSession} jepretan selesai! Silakan tinjau hasil & lanjut ke pembayaran token.`);
                    }
                }
            }
        });

        if (mySlotNumber) {
            setActiveSlot(mySlotNumber);
        }
    }

    function captureRemoteSlotSnapshotDataUrl(slotNum) {
        const remoteVideo = document.getElementById(`slotVideo-${slotNum}`);
        const remoteImg = document.getElementById(`slotLiveImg-${slotNum}`);

        try {
            if (remoteVideo && !remoteVideo.classList.contains('hidden') && remoteVideo.videoWidth > 0 && remoteVideo.videoHeight > 0) {
                const pCanvas = document.createElement('canvas');
                pCanvas.width = remoteVideo.videoWidth;
                pCanvas.height = remoteVideo.videoHeight;
                pCanvas.getContext('2d').drawImage(remoteVideo, 0, 0, pCanvas.width, pCanvas.height);
                return pCanvas.toDataURL('image/jpeg', 0.92);
            }
            if (remoteImg && !remoteImg.classList.contains('hidden') && remoteImg.complete && remoteImg.naturalWidth > 0) {
                const pCanvas = document.createElement('canvas');
                pCanvas.width = remoteImg.naturalWidth;
                pCanvas.height = remoteImg.naturalHeight;
                pCanvas.getContext('2d').drawImage(remoteImg, 0, 0, pCanvas.width, pCanvas.height);
                return pCanvas.toDataURL('image/jpeg', 0.92);
            }
        } catch (e) {}

        return null;
    }

    function captureLocalSlotSnapshotDataUrl(slotNum, effectiveTake) {
        const myVideo = getMySlotVideoElement();
        const hdCanvas = document.createElement('canvas');
        const hasLiveVideo = isCameraRunning && myVideo && myVideo.videoWidth > 0 && myVideo.videoHeight > 0;
        const hdW = hasLiveVideo ? myVideo.videoWidth : 1280;
        const hdH = hasLiveVideo ? myVideo.videoHeight : 960;
        hdCanvas.width = hdW;
        hdCanvas.height = hdH;
        const hdCtx = hdCanvas.getContext('2d');

        if (hasLiveVideo) {
            if (isMirrored) {
                hdCtx.translate(hdW, 0);
                hdCtx.scale(-1, 1);
            }
            hdCtx.drawImage(myVideo, 0, 0, hdW, hdH);
        } else {
            hdCtx.fillStyle = '#e7d4ff';
            hdCtx.fillRect(0, 0, hdW, hdH);
            hdCtx.fillStyle = '#000000';
            hdCtx.font = 'bold 42px monospace';
            hdCtx.textAlign = 'center';
            hdCtx.fillText(`JEPRETAN #${effectiveTake} • KOTAK #${slotNum}`, hdW / 2, hdH / 2 - 20);
        }

        return hdCanvas.toDataURL('image/jpeg', 0.94);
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
    // ENGINE RENDER KANVAS COMPOSITOR (Mode Preview Ringan 30 FPS + Mode Ekspor HD Penuh)
    // =========================================================================
    function renderComposite(hdMode = false) {
        const cWidth = layoutConfig?.canvas?.width || 800;
        const cHeight = layoutConfig?.canvas?.height || 1200;
        const scale = hdMode ? 1 : getPreviewRenderScale(cWidth, cHeight);
        const renderW = Math.max(1, Math.round(cWidth * scale));
        const renderH = Math.max(1, Math.round(cHeight * scale));

        // Hindari realokasi buffer canvas bila ukuran sama agar live preview di frame tidak berkedip
        if (canvas.width !== renderW) {
            canvas.width = renderW;
        }
        if (canvas.height !== renderH) {
            canvas.height = renderH;
        }

        ctx.save();
        ctx.imageSmoothingEnabled = true;
        ctx.imageSmoothingQuality = hdMode ? 'high' : 'low';
        if (scale !== 1) {
            ctx.scale(scale, scale);
        }

        ctx.fillStyle = layoutConfig?.canvas?.background_color || '#ffffff';
        ctx.fillRect(0, 0, cWidth, cHeight);

        if (layerZIndex === 'photo_on_top') {
            drawFrameOverlay(cWidth, cHeight, hdMode);
            drawSlotPhotos();
        } else {
            drawSlotPhotos();
            drawFrameOverlay(cWidth, cHeight, hdMode);
        }

        ctx.restore();
    }

    function drawFrameOverlay(w, h, hdMode = false) {
        if (!hdMode && previewOverlayCanvas) {
            ctx.drawImage(previewOverlayCanvas, 0, 0, w, h);
            return;
        }
        if (frameOverlayImage && frameOverlayImage.complete && frameOverlayImage.naturalWidth > 0) {
            ctx.drawImage(frameOverlayImage, 0, 0, w, h);
        }
    }

    function getLiveSlotMedia(slotNum) {
        const videoEl = document.getElementById(`slotVideo-${slotNum}`);
        if (videoEl && !videoEl.classList.contains('hidden') && videoEl.readyState >= 2 && videoEl.videoWidth > 0 && videoEl.videoHeight > 0) {
            return { el: videoEl, w: videoEl.videoWidth, h: videoEl.videoHeight, isLocal: slotNum === mySlotNumber };
        }
        const liveImgEl = document.getElementById(`slotLiveImg-${slotNum}`);
        if (liveImgEl && !liveImgEl.classList.contains('hidden') && liveImgEl.complete && liveImgEl.naturalWidth > 0 && liveImgEl.naturalHeight > 0) {
            return { el: liveImgEl, w: liveImgEl.naturalWidth, h: liveImgEl.naturalHeight, isLocal: false };
        }
        return null;
    }

    // Deteksi otomatis bar hitam (letterbox/pillarbox) sangat ringan (40x40, cache 4 detik agar tidak ganggu FPS)
    const blackBarScanCanvas = document.createElement('canvas');
    blackBarScanCanvas.width = 40;
    blackBarScanCanvas.height = 40;
    const blackBarScanCtx = blackBarScanCanvas.getContext('2d', { willReadFrequently: true });
    const contentBoundsCache = {};

    function detectContentBounds(media, mediaW, mediaH, cacheKey, ttlMs = 4000) {
        const now = Date.now();
        const cached = contentBoundsCache[cacheKey];
        if (cached && cached.w === mediaW && cached.h === mediaH && (now - cached.at) < ttlMs) {
            return cached.bounds;
        }

        const fallback = { sx: 0, sy: 0, sw: 1, sh: 1 };
        try {
            const size = 40;
            blackBarScanCtx.clearRect(0, 0, size, size);
            blackBarScanCtx.drawImage(media, 0, 0, mediaW, mediaH, 0, 0, size, size);
            const data = blackBarScanCtx.getImageData(0, 0, size, size).data;

            const isPixelBlack = (x, y) => {
                const idx = (y * size + x) * 4;
                return data[idx] <= 18 && data[idx + 1] <= 18 && data[idx + 2] <= 18;
            };

            const isColBlack = (x) => {
                let blackCount = 0;
                for (let y = 1; y < size - 1; y++) {
                    if (isPixelBlack(x, y)) blackCount++;
                }
                return (blackCount / (size - 2)) >= 0.92;
            };

            const isRowBlack = (y) => {
                let blackCount = 0;
                for (let x = 1; x < size - 1; x++) {
                    if (isPixelBlack(x, y)) blackCount++;
                }
                return (blackCount / (size - 2)) >= 0.92;
            };

            let left = 0;
            while (left < size / 2 && isColBlack(left)) left++;

            let right = size - 1;
            while (right > size / 2 && isColBlack(right)) right--;

            let top = 0;
            while (top < size / 2 && isRowBlack(top)) top++;

            let bottom = size - 1;
            while (bottom > size / 2 && isRowBlack(bottom)) bottom--;

            // Tambahkan sedikit margin dalam (1 px scan) agar sisa tipis hitam kompresi WebRTC ikut bersih
            if (left > 0) left = Math.min(left + 1, Math.floor(size * 0.35));
            if (right < size - 1) right = Math.max(right - 1, Math.ceil(size * 0.65));
            if (top > 0) top = Math.min(top + 1, Math.floor(size * 0.35));
            if (bottom < size - 1) bottom = Math.max(bottom - 1, Math.ceil(size * 0.65));

            const sw = (right - left + 1) / size;
            const sh = (bottom - top + 1) / size;

            // Bila kamera terlalu gelap gulita (sisa < 30%), jangan lakukan crop
            const bounds = (sw >= 0.30 && sh >= 0.30)
                ? { sx: left / size, sy: top / size, sw, sh }
                : fallback;

            contentBoundsCache[cacheKey] = { w: mediaW, h: mediaH, at: now, bounds };
            return bounds;
        } catch (e) {
            return fallback;
        }
    }

    function drawSlotPhotos() {
        const slots = layoutConfig?.slots || [];
        slots.forEach((slot, index) => {
            const slotNum = slot.order || (index + 1);
            const photo = slotPhotos[slotNum];
            const liveMedia = (!photo || !photo.complete || photo.naturalWidth === 0) ? getLiveSlotMedia(slotNum) : null;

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
                const photoCrop = detectContentBounds(photo, photo.naturalWidth, photo.naturalHeight, `photo_${slotNum}_${photo.src}`, 60000);
                drawImageCover(ctx, photo, -slot.width / 2, -slot.height / 2, slot.width, slot.height, photoCrop);
                ctx.restore();
            } else if (liveMedia) {
                // Render live preview kamera langsung di dalam lubang kotak frame (auto-crop bar hitam)
                ctx.save();
                ctx.translate(centerX, centerY);
                if (slot.rotation) {
                    ctx.rotate((slot.rotation * Math.PI) / 180);
                }

                ctx.beginPath();
                ctx.rect(-slot.width / 2, -slot.height / 2, slot.width, slot.height);
                ctx.clip();

                if (liveMedia.isLocal) {
                    ctx.scale(-1, 1);
                }

                applyFilterToCtx(ctx, currentFilter);
                const liveCrop = detectContentBounds(liveMedia.el, liveMedia.w, liveMedia.h, `live_${slotNum}`, 4000);
                drawMediaCover(ctx, liveMedia.el, liveMedia.w, liveMedia.h, -slot.width / 2, -slot.height / 2, slot.width, slot.height, liveCrop);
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

    function drawImageCover(context, img, x, y, w, h, crop = null) {
        drawMediaCover(context, img, img.naturalWidth, img.naturalHeight, x, y, w, h, crop);
    }

    function drawMediaCover(context, media, mediaW, mediaH, x, y, w, h, crop = null) {
        const baseX = crop ? (crop.sx * mediaW) : 0;
        const baseY = crop ? (crop.sy * mediaH) : 0;
        const baseW = crop ? (crop.sw * mediaW) : mediaW;
        const baseH = crop ? (crop.sh * mediaH) : mediaH;

        const imgRatio = baseW / baseH;
        const targetRatio = w / h;
        let sX = baseX, sY = baseY, sW = baseW, sH = baseH;

        if (imgRatio > targetRatio) {
            sW = baseH * targetRatio;
            sX = baseX + (baseW - sW) / 2;
        } else {
            sH = baseW / targetRatio;
            sY = baseY + (baseH - sH) / 2;
        }

        context.drawImage(media, sX, sY, sW, sH, x, y, w, h);
    }

    // Loop adaptif berbasis requestAnimationFrame (~30 FPS mulus pada skala preview ringan, ~10 FPS fallback)
    let lastLiveCompositeAt = 0;
    function tickLiveFrameComposite(ts) {
        if (sessionEnded) return;
        if (!document.hidden && currentTakeViewIndex === -1) {
            const slots = layoutConfig?.slots || [];
            let hasLiveVideo = false;
            let hasLiveImg = false;

            for (let i = 0; i < slots.length; i++) {
                const slotNum = slots[i].order || (i + 1);
                const photo = slotPhotos[slotNum];
                if (photo && photo.complete && photo.naturalWidth > 0) continue;
                const live = getLiveSlotMedia(slotNum);
                if (live) {
                    if (live.el.tagName === 'VIDEO') hasLiveVideo = true;
                    else hasLiveImg = true;
                }
            }

            if (hasLiveVideo || hasLiveImg) {
                const minInterval = hasLiveVideo ? 33 : 100; // ~30 FPS video WebRTC mulus, ~10 FPS gambar fallback
                if ((ts - lastLiveCompositeAt) >= minInterval) {
                    lastLiveCompositeAt = ts;
                    renderComposite(false);
                }
            }
        }
        requestAnimationFrame(tickLiveFrameComposite);
    }
    requestAnimationFrame(tickLiveFrameComposite);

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
        cancelAutoCaptureSequence(false);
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
        cancelAutoCaptureSequence(false);
        if (isSessionPaid) {
            showToast('Sesi sudah lunas! Anda dapat langsung mengunduh hasil HD.');
            return;
        }
        if (['waiting', 'ready'].includes(sessionStatus)) {
            showToast('Pembayaran token hanya aktif setelah sesi dimulai.', 'warning');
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
        if (saveBtnText) saveBtnText.textContent = 'Menyimpan Strip HD (≤ 2 MB) ke Server...';

        try {
            let uploadedCount = 0;
            let stripTakes = getCompositeTakes();

            // Jika belum ada jepretan tersimpan, gabungkan kondisi live saat ini menjadi 1 strip HD <= 2 MB
            if (!stripTakes.length) {
                renderComposite(true);
                const fallbackStrip = exportCompressedStripDataUrl(canvas, 2 * 1024 * 1024);
                renderComposite(false);
                const fallbackTake = Math.max(1, currentTakeNumber + 1);
                saveHdToLocalIndexedDb(1, fallbackStrip, fallbackTake, true);
                stripTakes = getCompositeTakes();
            }

            // Hanya upload strip gabungan HD (tidak menyimpan foto per kotak terpisah)
            for (const takeItem of stripTakes) {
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
                        slot_number: 1,
                        take_number: parseInt(takeItem.take_number || 1, 10),
                        is_composite: true,
                        enforce_paid: true
                    })
                });
                if (r.ok) {
                    uploadedTakeKeys.add(takeItem.id);
                    uploadedCount++;
                }
            }

            const totalSaved = uploadedTakeKeys.size || uploadedCount;
            const dbCount = document.getElementById('dbPhotosCountText');
            if (dbCount) dbCount.textContent = `${totalSaved} Strip HD`;
            const dbNote = document.getElementById('dbStorageNote');
            if (dbNote) dbNote.textContent = 'Tersimpan di Host (7 Hari) & siap diunduh semua peserta';
            updateFlowStepUI(7);
            showToast(`✅ ${totalSaved} strip HD gabungan berhasil disimpan ke server!`);
        } catch (e) {
            console.error('Gagal mengumpulkan strip HD:', e);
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
        const takes = getCompositeTakes();
        const activeItem = (currentTakeViewIndex >= 0 && takes[currentTakeViewIndex])
            ? takes[currentTakeViewIndex]
            : (takes.length ? takes[takes.length - 1] : null);

        let dataUrl;
        let label = 'STRIP';
        if (activeItem) {
            dataUrl = activeItem.hd_data_url;
            label = `STRIP-${activeItem.take_number}`;
        } else {
            renderComposite(true);
            dataUrl = exportCompressedStripDataUrl(canvas, 2 * 1024 * 1024);
            renderComposite(false);
        }

        const ext = dataUrl.startsWith('data:image/png') ? 'png' : 'jpg';
        const link = document.createElement('a');
        link.download = `SEFRAME-HD-${label}-${sessionCode}-${Date.now()}.${ext}`;
        link.href = dataUrl;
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
                    showToast('⏱️ Host memulai sesi foto {{ $shootMinutesLabel }} menit!');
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
                const stateUrl = allRemotePeersHaveRtcVideo()
                    ? "{{ route('user.sessions.state', $session->uuid) }}?has_rtc_video=1"
                    : "{{ route('user.sessions.state', $session->uuid) }}";
                const res = await fetch(stateUrl, { headers: { 'Accept': 'application/json' } });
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
        cancelAutoCaptureSequence(false);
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

    async function copyTextToClipboard(text) {
        if (navigator.clipboard && window.isSecureContext) {
            try {
                await navigator.clipboard.writeText(text);
                return true;
            } catch (e) {}
        }

        // Fallback untuk akses HTTP / IP LAN agar salin link tetap berfungsi
        try {
            const textarea = document.createElement('textarea');
            textarea.value = text;
            textarea.setAttribute('readonly', '');
            textarea.style.position = 'fixed';
            textarea.style.left = '-9999px';
            textarea.style.top = '0';
            document.body.appendChild(textarea);
            textarea.focus();
            textarea.select();
            const ok = document.execCommand('copy');
            document.body.removeChild(textarea);
            return ok;
        } catch (e) {
            return false;
        }
    }

    let copyLinkResetTimer = null;

    async function copyRoomCode() {
        const ok = await copyTextToClipboard(sessionCode);
        if (ok) {
            const btn = document.getElementById('roomCodeCopyBtn');
            if (btn) {
                btn.classList.add('text-emerald-600');
                setTimeout(() => btn.classList.remove('text-emerald-600'), 1800);
            }
            showToast(`Kode bilik ${sessionCode} berhasil disalin!`);
        } else {
            window.prompt('Salin kode bilik secara manual:', sessionCode);
        }
    }

    async function copyInviteLink() {
        const inviteUrl = "{{ url('/room/' . $session->session_code) }}";
        const ok = await copyTextToClipboard(inviteUrl);

        if (!ok) {
            window.prompt('Salin link undangan secara manual:', inviteUrl);
            return;
        }

        const headerBtn = document.getElementById('headerCopyLinkBtn');
        const headerText = document.getElementById('headerCopyLinkBtnText');
        const headerIcon = document.getElementById('headerCopyLinkIcon');
        const headerCheck = document.getElementById('headerCopyLinkCheckIcon');
        const menuBtnText = document.getElementById('copyLinkBtnText');
        const dd = document.getElementById('sessionOptionsMenuDropdown');

        if (dd) dd.classList.add('hidden');
        if (headerBtn) {
            headerBtn.classList.remove('bg-black', 'dark:bg-white', 'text-white', 'dark:text-black', 'hover:bg-neutral-800', 'dark:hover:bg-neutral-200', 'border-black', 'dark:border-white');
            headerBtn.classList.add('bg-emerald-500', 'text-white', 'border-emerald-600', 'hover:bg-emerald-600');
        }
        if (headerIcon) headerIcon.classList.add('hidden');
        if (headerCheck) headerCheck.classList.remove('hidden');
        if (headerText) headerText.textContent = 'Link Disalin!';
        if (menuBtnText) menuBtnText.textContent = 'Link Disalin!';

        if (copyLinkResetTimer) clearTimeout(copyLinkResetTimer);
        copyLinkResetTimer = setTimeout(() => {
            if (headerBtn) {
                headerBtn.classList.remove('bg-emerald-500', 'text-white', 'border-emerald-600', 'hover:bg-emerald-600');
                headerBtn.classList.add('bg-black', 'dark:bg-white', 'text-white', 'dark:text-black', 'hover:bg-neutral-800', 'dark:hover:bg-neutral-200', 'border-black', 'dark:border-white');
            }
            if (headerIcon) headerIcon.classList.remove('hidden');
            if (headerCheck) headerCheck.classList.add('hidden');
            if (headerText) headerText.textContent = 'Salin Link';
            if (menuBtnText) menuBtnText.textContent = 'Salin Link Undangan';
        }, 2000);

        updateFlowStepUI(2);
        showToast('🔗 Link undangan berhasil disalin! Bagikan ke teman Anda.');
    }

    let toastHideTimer = null;

    function showToast(msg) {
        const toast = document.getElementById('toastAlert');
        const text = document.getElementById('toastMessage');
        text.textContent = msg;
        toast.classList.remove('hidden');
        toast.classList.add('flex');
        if (toastHideTimer) clearTimeout(toastHideTimer);
        toastHideTimer = setTimeout(() => {
            toast.classList.add('hidden');
            toast.classList.remove('flex');
        }, 3500);
    }
</script>
@include('partials.animation-exporter')
@endsection
