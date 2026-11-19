@extends('layouts.app')
@section('title', 'Dashboard Photobooth')

@section('content')
<div class="space-y-10">
    @if (session('success'))
        <x-alert type="success">
            {{ session('success') }}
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

    <!-- Hero Welcome Section with Quick Actions (DESIGN.md: Serif-Sans Split & Asymmetric Breathing Room) -->
    <div class="border border-black bg-white p-6 sm:p-8 lg:p-10">
        <div class="flex flex-col lg:flex-row justify-between items-start lg:items-center gap-6">
            <div>
                <div class="flex items-center gap-2 mb-3">
                    <x-badge variant="mint">STUDIO PRIBADI</x-badge>
                    <span class="font-mono text-xs text-neutral-500 uppercase tracking-wider">LDR PHOTOROOM</span>
                </div>
                <h1 class="text-3xl sm:text-4xl text-black tracking-tight mb-2">
                    <span class="font-sans font-light">Halo, {{ auth()->user()->name }}</span>
                    <span class="font-serif italic font-normal ml-1">Studio.</span>
                </h1>
                <p class="font-sans font-light text-neutral-600 text-sm sm:text-base max-w-2xl leading-relaxed">
                    Bilik photobooth online-mu siap. Hubungkan dua kamera dari lokasi berbeda, sinkronkan hitung mundur, dan abadikan momen berdua dalam satu bingkai.
                </p>
            </div>

            <!-- Quick CTAs -->
            <div class="flex flex-wrap sm:flex-nowrap items-center gap-3 w-full lg:w-auto">
                <x-button class="w-full sm:w-auto h-11 px-6 text-sm gap-2" href="{{ route('frames.index') }}">
                    <svg class="w-4 h-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                        <line x1="12" y1="5" x2="12" y2="19"></line>
                        <line x1="5" y1="12" x2="19" y2="12"></line>
                    </svg>
                    <span>+ Buat Sesi Baru</span>
                </x-button>

                <x-button variant="secondary" class="w-full sm:w-auto h-11 px-5 text-sm gap-2" type="button" onclick="openJoinSessionModal()">
                    <svg class="w-4 h-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                        <path d="M15 3h4a2 2 0 0 1 2 2v14a2 2 0 0 1-2 2h-4"></path>
                        <polyline points="10 17 15 12 10 7"></polyline>
                        <line x1="15" y1="12" x2="3" y2="12"></line>
                    </svg>
                    <span>Gabung Sesi Teman</span>
                </x-button>
            </div>
        </div>
    </div>

    <!-- 4 Key Stat Metrics (Real Data dari Database) -->
    <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-4 sm:gap-6">
        <x-stat-card
            title="STATUS BILIK"
            :value="$activeSession ? 'Bilik Aktif' : 'Kamera Siap'"
            :subtext="$activeSession ? 'Kode: ' . $activeSession->session_code . ' (' . strtoupper($activeSession->status) . ')' : 'WebRTC &amp; Canvas Sinkron'"
            :badge="$activeSession ? 'LIVE' : 'SIAP'"
            badgeType="mint"
            :footer="$activeSession ? ('SESI: ' . $activeSession->title) : 'PERAMBAN: CHROME / SAFARI'"
        />

        <x-stat-card
            title="SALDO TOKEN"
            value="{{ number_format($wallet->token_balance ?? 0, 0, ',', '.') }} Token"
            subtext="Dompet closed-loop untuk frame &amp; sesi"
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
            subtext="Tersimpan di database &amp; siap diunduh"
            badge="UNDUH"
            badgeType="mono"
            footer="FORMAT: PNG LOSSLESS 300DPI"
        />
    </div>

    <!-- Active Room Spotlight (Terhubung ke Database) -->
    @if ($activeSession)
        <div class="border border-black bg-white p-6 sm:p-8 lg:p-10 relative">
            <div class="flex flex-col md:flex-row justify-between items-start md:items-center gap-4 pb-6 border-b border-black">
                <div class="flex items-center gap-3">
                    <div class="w-10 h-10 rounded-full border border-black flex items-center justify-center bg-[#cdffea]">
                        <svg class="w-5 h-5 text-black" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                            <polygon points="23 7 16 12 23 17 23 7"></polygon>
                            <rect x="1" y="5" width="15" height="14" rx="2" ry="2"></rect>
                        </svg>
                    </div>
                    <div>
                        <div class="flex items-center gap-2">
                            <h2 class="text-lg font-medium text-black">Bilik Foto Aktif: {{ $activeSession->title }}</h2>
                            <x-badge variant="mint">LIVE ROOM</x-badge>
                        </div>
                        <p class="text-xs text-neutral-500 font-light mt-0.5">
                            Kode Ruangan: <span class="font-mono font-medium text-black">{{ $activeSession->session_code }}</span> 
                            &bull; Dibuat oleh Anda ({{ $activeSession->photos->count() }} Foto Terambil)
                        </p>
                    </div>
                </div>

                <div class="flex flex-wrap items-center gap-2.5 w-full md:w-auto">
                    <!-- Tombol Salin Tautan -->
                    <x-button variant="secondary" size="sm" class="gap-2 flex-1 md:flex-initial" type="button" onclick="copySessionLink('{{ url('/room/' . $activeSession->session_code) }}')">
                        <svg class="w-3.5 h-3.5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><rect x="9" y="9" width="13" height="13" rx="2" ry="2"></rect><path d="M5 15H4a2 2 0 0 1-2-2V4a2 2 0 0 1 2-2h9a2 2 0 0 1 2 2v1"></path></svg>
                        <span>Salin Tautan</span>
                    </x-button>

                    <!-- Tombol Masuk Bilik Foto -->
                    <x-button size="sm" class="gap-2 flex-1 md:flex-initial" href="{{ route('user.sessions.show', $activeSession->uuid) }}">
                        <span>Masuk Bilik Foto &rarr;</span>
                    </x-button>

                    <!-- Tombol Hapus Sesi & Foto (Terhubung ke Database) -->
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

            <!-- Active Room Participants & Cam Feeds -->
            <div class="grid grid-cols-1 md:grid-cols-2 gap-5 mt-6">
                <!-- Participant 1 -->
                <div class="bg-neutral-50 border border-neutral-300 p-5 flex items-center justify-between">
                    <div class="flex items-center gap-3.5">
                        <div class="w-10 h-10 rounded-full border border-black bg-white flex items-center justify-center font-medium text-sm">
                            {{ strtoupper(substr(auth()->user()->name, 0, 1)) }}
                        </div>
                        <div>
                            <div class="text-sm font-medium text-black">{{ auth()->user()->name }} (Kamu)</div>
                            <div class="text-xs font-mono text-neutral-500">Kamera Depan 1080p</div>
                        </div>
                    </div>
                    <x-badge variant="mint">TERHUBUNG</x-badge>
                </div>

                <!-- Participant 2 -->
                <div class="bg-neutral-50 border border-neutral-300 p-5 flex items-center justify-between">
                    <div class="flex items-center gap-3.5">
                        <div class="w-10 h-10 rounded-full border border-black bg-white flex items-center justify-center font-medium text-sm">
                            {{ strtoupper(substr($activeSession->partner_name ?? 'E', 0, 1)) }}
                        </div>
                        <div>
                            <div class="text-sm font-medium text-black">{{ $activeSession->partner_name }}</div>
                            <div class="text-xs font-mono text-neutral-500">Kamera Laptop</div>
                        </div>
                    </div>
                    <x-badge variant="mint">TERHUBUNG</x-badge>
                </div>
            </div>
        </div>
    @else
        <!-- Empty State ketika sesi sudah dihapus dari Database -->
        <div class="border border-black bg-white p-6 sm:p-8 flex flex-col sm:flex-row items-center justify-between gap-6">
            <div class="flex items-center gap-4">
                <div class="w-12 h-12 rounded-full border border-black bg-neutral-100 flex items-center justify-center flex-shrink-0 text-black">
                    <svg class="w-5 h-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.75" stroke-linecap="round" stroke-linejoin="round">
                        <path d="M23 19a2 2 0 0 1-2 2H3a2 2 0 0 1-2-2V8a2 2 0 0 1 2-2h4l2-3h6l2 3h4a2 2 0 0 1 2 2z"/>
                        <circle cx="12" cy="13" r="4"/>
                    </svg>
                </div>
                <div>
                    <div class="flex items-center gap-2">
                        <h2 class="text-base font-medium text-black font-sans">Belum Ada Bilik Foto Aktif</h2>
                        <x-badge variant="mono">TIDAK ADA SESI</x-badge>
                    </div>
                    <p class="text-xs text-neutral-500 font-light mt-1">
                        Sesi bilik foto Anda saat ini kosong atau telah dihapus. Pilih bingkai dari koleksi kreator untuk membuka bilik baru.
                    </p>
                </div>
            </div>

            <x-button class="h-10 px-5 text-xs whitespace-nowrap gap-1.5 flex-shrink-0" href="{{ route('frames.index') }}">
                <svg class="w-3.5 h-3.5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                    <line x1="12" y1="5" x2="12" y2="19"></line>
                    <line x1="5" y1="12" x2="19" y2="12"></line>
                </svg>
                <span>Buka Sesi Baru</span>
            </x-button>
        </div>
    @endif

    <!-- Section: Galeri Strip Kenangan (Terhubung ke Database PhotoSession & SessionPhoto) -->
    <div id="galeri-strip" class="space-y-6">
        <div class="flex flex-wrap justify-between items-end gap-4 pb-4 border-b border-black">
            <div>
                <span class="text-xs uppercase tracking-widest text-neutral-500 font-mono">KOLEKSI KENANGAN (TERSIMPAN 7 HARI PADA HOST)</span>
                <h2 class="font-sans font-medium text-2xl text-black tracking-tight mt-1">Galeri Strip &amp; Sesi Foto Terakhir</h2>
                <p class="font-sans font-light text-neutral-600 text-xs sm:text-sm">Seluruh hasil jepretan sesi disimpan pada akun Host pemilik selama 7 hari sebelum terhapus otomatis.</p>
            </div>

            <x-button variant="secondary" size="sm" href="{{ route('frames.index') }}">
                Total Foto Tersimpan ({{ $savedPhotosCount }}) &bull; Buka Katalog &rarr;
            </x-button>
        </div>

        @if ($recentSessions->isEmpty())
            <div class="border border-black bg-white p-8 sm:p-10 text-center flex flex-col items-center justify-center">
                <div class="w-12 h-12 rounded-full border border-black bg-neutral-100 flex items-center justify-center mb-3 text-black">
                    <svg class="w-5 h-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.75">
                        <rect x="3" y="3" width="18" height="18" rx="2" ry="2"></rect>
                        <circle cx="8.5" cy="8.5" r="1.5"></circle>
                        <polyline points="21 15 16 10 5 21"></polyline>
                    </svg>
                </div>
                <h3 class="text-base font-medium text-black mb-1">Belum Ada Riwayat Strip Foto</h3>
                <p class="text-xs text-neutral-500 font-light max-w-md mb-5 leading-relaxed">
                    Kamu belum memiliki sesi atau strip foto yang tersimpan di database. Pilih bingkai favoritmu dan mulai sesi foto live bersama pasangan atau sahabat!
                </p>
                <x-button size="sm" href="{{ route('frames.index') }}">
                    + Buat Sesi Pertama &rarr;
                </x-button>
            </div>
        @else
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
                            <!-- Preview Strip / Foto Real dari Database -->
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
                                <x-badge class="flex-shrink-0">{{ $sessionItem->photos_count }} FOTO</x-badge>
                            </div>
                            <p class="text-xs text-neutral-500 font-light">
                                {{ $sessionItem->created_at->format('d M Y') }}
                            </p>
                            <p class="text-[11px] font-mono text-neutral-400 mt-0.5 line-clamp-1">
                                Frame: {{ $frameTitle }} &bull; #{{ $sessionItem->session_code }}
                            </p>

                            @if ($retentionAt)
                                <p class="text-[10px] font-mono text-amber-800 bg-amber-50 border border-amber-300 px-2 py-0.5 mt-2">
                                    ⏳ Disimpan {{ $retentionDaysLeft }} hari lagi (s/d {{ $retentionAt->format('d M Y') }})
                                </p>
                            @endif

                            @if ($sessionItem->photos->count() > 1)
                                <div class="mt-2 pt-2 border-t border-neutral-200">
                                    <span class="text-[10px] font-mono text-neutral-500 block mb-1">Semua Jepretan Sesi ({{ $sessionItem->photos->count() }}):</span>
                                    <div class="flex items-center gap-1.5 flex-wrap">
                                        @foreach ($sessionItem->photos->take(6) as $idx => $takePhoto)
                                            <a
                                                href="{{ $takePhoto->url }}"
                                                download="SEFRAME-{{ $sessionItem->session_code }}-TAKE-{{ $takePhoto->take_number }}-SLOT-{{ $takePhoto->slot_number }}.png"
                                                class="px-1.5 py-0.5 text-[9px] font-mono border border-black bg-neutral-50 hover:bg-[#cdffea] text-black transition"
                                                title="Unduh Jepretan #{{ $takePhoto->take_number }} (Kotak #{{ $takePhoto->slot_number }})"
                                            >
                                                {{ str_contains($takePhoto->file_path, 'hd_strip') ? 'Strip' : 'Take #' . $takePhoto->take_number . '•K' . $takePhoto->slot_number }} &darr;
                                            </a>
                                        @endforeach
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
        @endif
    </div>

    <!-- Section: Templat Bingkai Tersedia (Real Catalog dari Tabel Frames) -->
    <div id="templat-tersedia" class="border border-black bg-white p-6 sm:p-8 lg:p-10">
        <div class="flex flex-col sm:flex-row sm:items-end justify-between gap-4 mb-6 pb-4 border-b border-black">
            <div>
                <span class="text-xs uppercase tracking-widest text-neutral-500 font-mono">DESAIN SIAP PAKAI DARI DATABASE</span>
                <h2 class="font-sans font-medium text-2xl text-black tracking-tight mt-1">Pilih Frame untuk Sesi Berikutnya</h2>
            </div>
            <div class="flex flex-wrap items-center gap-3">
                <form method="GET" action="{{ url()->current() }}#templat-tersedia" class="flex items-center gap-2">
                    <label class="text-xs font-mono uppercase tracking-wider text-neutral-600" for="slot_filter">Filter Slot:</label>
                    <select name="slot_filter" id="slot_filter" onchange="this.form.submit()" class="px-3 py-1.5 text-xs font-mono border border-black bg-white text-black focus:outline-none">
                        <option value="all" {{ request('slot_filter') == 'all' ? 'selected' : '' }}>Semua</option>
                        <option value="1" {{ request('slot_filter') == '1' ? 'selected' : '' }}>1 Orang</option>
                        <option value="2" {{ request('slot_filter') == '2' ? 'selected' : '' }}>2 Orang</option>
                        <option value="3" {{ request('slot_filter') == '3' ? 'selected' : '' }}>3 Orang</option>
                        <option value="4" {{ request('slot_filter') == '4' ? 'selected' : '' }}>4 Orang</option>
                    </select>
                </form>
                <a href="{{ route('frames.index') }}" class="text-xs font-mono font-medium text-black underline whitespace-nowrap">Lihat Semua Frame &rarr;</a>
            </div>
        </div>

        @if ($availableFrames->isEmpty())
            <div class="border border-dashed border-neutral-300 p-8 text-center text-xs text-neutral-500">
                Belum ada bingkai publik yang sesuai filter. <a href="{{ route('frames.index') }}" class="underline font-medium text-black">Buka Katalog Frame</a>.
            </div>
        @else
            <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-6">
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

                    <div class="border border-black bg-white flex flex-col justify-between group hover:bg-neutral-50/40 transition-colors">
                        <!-- Visual Canvas Preview Area -->
                        <div
                            onclick="openCreateSessionModal('{{ $frameItem->id }}', '{{ addslashes($frameItem->title) }}')"
                            class="relative bg-neutral-100 border-b border-black h-64 flex items-center justify-center p-4 overflow-hidden cursor-pointer"
                        >
                            <!-- Top-Left: Aspect Ratio -->
                            <div class="absolute top-3 left-3 z-20">
                                <span class="bg-white border border-black text-black font-mono text-[10px] font-bold px-2 py-0.5 uppercase">
                                    {{ $frameItem->aspect_ratio }}
                                </span>
                            </div>

                            <!-- Top-Right: Price -->
                            <div class="absolute top-3 right-3 z-20">
                                @if ($frameItem->isFree())
                                    <span class="bg-[#cdffea] border border-black text-teal-900 font-mono text-[10px] font-bold px-2 py-0.5">
                                        GRATIS
                                    </span>
                                @else
                                    <span class="bg-amber-100 border border-black text-amber-900 font-mono text-[10px] font-bold px-2 py-0.5">
                                        {{ $frameItem->price_points }} TOKEN
                                    </span>
                                @endif
                            </div>

                            <!-- Proportional Frame Canvas + Slot Overlay -->
                            <div
                                class="relative border border-black shadow-sm bg-white overflow-hidden group-hover:scale-[1.03] transition-transform duration-300 {{ $isLandscapeCanvas ? 'w-[82%] h-auto max-h-[82%]' : 'h-[84%] w-auto max-w-[80%]' }}"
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
                                            class="absolute border-2 border-dashed border-emerald-600 bg-emerald-500/20 flex items-center justify-center p-0.5 text-center overflow-hidden"
                                            style="left: {{ $leftPct }}%; top: {{ $topPct }}%; width: {{ $widthPct }}%; height: {{ $heightPct }}%; transform: rotate({{ $slotBox['rotation'] }}deg); transform-origin: center center;"
                                        >
                                            <span class="px-1 py-0.5 bg-black/90 text-[#3cd9b3] font-mono font-bold text-[8px] leading-none border border-black">
                                                #{{ $slotBox['order'] }}
                                            </span>
                                        </div>
                                    @endforeach
                                </div>
                            </div>

                            <!-- Bottom-Right: Slot Count -->
                            <div class="absolute bottom-3 right-3 z-20">
                                <span class="bg-black text-white text-[10px] font-mono font-bold px-2 py-1 flex items-center gap-1 shadow-[2px_2px_0px_#ffffff]">
                                    <span>{{ $slotTotal }} KOTAK FOTO</span>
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

                                <x-button
                                    type="button"
                                    size="sm"
                                    class="w-full justify-center"
                                    onclick="openCreateSessionModal('{{ $frameItem->id }}', '{{ addslashes($frameItem->title) }}')"
                                >
                                    Pilih &amp; Mulai Sesi &rarr;
                                </x-button>
                            </div>
                        </div>
                    </div>
                @endforeach
            </div>
        @endif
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

            @if ($availableFrames->isEmpty())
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
                    <div class="form-group">
                        <label class="form-label">Pilih Templat Frame (Database)</label>
                        <select name="frame_id" id="dashboard-modal-frame-id" class="form-input" required>
                            @foreach ($availableFrames as $frameOption)
                                <option value="{{ $frameOption->id }}">
                                    {{ $frameOption->title }} ({{ $frameOption->aspect_ratio }} &bull; {{ $frameOption->isFree() ? 'GRATIS' : $frameOption->price_points . ' Token' }})
                                </option>
                            @endforeach
                        </select>
                    </div>

                    <div class="form-group">
                        <label class="form-label">Nama Sesi (Opsional)</label>
                        <input type="text" name="title" id="dashboard-modal-session-title" placeholder="Contoh: Kencan Virtual Malang - Bandung" class="form-input" value="Kencan Virtual #{{ rand(100, 999) }}">
                    </div>



                    <div class="flex gap-2.5">
                        <x-button variant="secondary" class="flex-1" type="button" onclick="closeCreateSessionModal()">Batal</x-button>
                        <x-button class="flex-1 text-center justify-center" type="submit">Buat &amp; Masuk Room &rarr;</x-button>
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

    <script>
        function openCreateSessionModal(frameId = null, frameTitle = null) {
            const modal = document.getElementById('modal-create-session');
            const selectEl = document.getElementById('dashboard-modal-frame-id');
            const titleEl = document.getElementById('dashboard-modal-session-title');
            if (selectEl && frameId) {
                selectEl.value = String(frameId);
            }
            if (titleEl && frameTitle) {
                titleEl.value = 'Sesi ' + frameTitle + ' #' + Math.floor(100 + Math.random() * 900);
            }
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
    </script>
</div>
@endsection