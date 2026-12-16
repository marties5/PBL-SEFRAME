@extends('layouts.app')
@section('title', 'Katalog Frame Photobooth')

@section('content')
<div class="space-y-6">
    @if (session('error') || session('success') || $errors->any())
        <div class="border border-black p-3.5 text-xs font-mono flex flex-col sm:flex-row sm:items-center justify-between gap-2 {{ session('success') ? 'bg-[#cdffea]' : 'bg-rose-50 text-rose-900' }}">
            <span>{{ session('error') ?? session('success') ?? $errors->first() }}</span>
            @if (session('error'))
                <a href="{{ route('topup.index') }}" class="px-2.5 py-1 border border-black bg-white text-black font-bold hover:bg-black hover:text-white transition shrink-0">Top-Up Token &rarr;</a>
            @endif
        </div>
    @endif

    <!-- Header Bar: Minimal, Direct & Informative -->
    <div class="border border-black bg-white p-6 sm:p-7 shadow-[3px_3px_0px_0px_rgba(0,0,0,1)]">
        <div class="flex flex-col md:flex-row justify-between items-start md:items-center gap-4">
            <div>
                <div class="flex items-center gap-2 mb-2">
                    <a href="{{ route('dashboard') }}" class="font-mono text-xs text-neutral-600 hover:text-black transition flex items-center gap-1">
                        &larr; Dashboard
                    </a>
                    <span class="text-neutral-300">&bull;</span>
                    <x-badge variant="mint">KATALOG RESMI</x-badge>
                    <span class="font-mono text-xs text-neutral-500 uppercase tracking-wider hidden sm:inline">CREATOR MARKETPLACE</span>
                </div>

                <div class="flex items-center gap-2.5 flex-wrap">
                    <h1 class="text-2xl sm:text-3xl text-black tracking-tight font-medium font-sans">
                        Pilih Desain Frame untuk Sesi Photobooth
                    </h1>
                    <x-info-popover title="Tentang Frame Photobooth">
                        Pilih salah satu template bingkai karya kreator studio di bawah ini untuk memulai sesi foto Anda. Setiap frame memiliki tata letak, rasio kanvas, dan koordinat slot foto yang unik untuk sesi live photobooth.
                    </x-info-popover>
                </div>
                <p class="font-sans font-light text-neutral-500 text-xs sm:text-sm mt-1">
                    Temukan bingkai favorit Anda untuk mengabadikan momen berdua dalam satu kanvas sinkron.
                </p>
            </div>

            <!-- Total Desain Pill -->
                    <div class="flex items-center gap-2 self-start md:self-center">
                <a href="{{ route('user.sessions.index') }}" class="font-mono text-xs font-bold px-3 py-2 border border-black bg-white text-black hover:bg-black hover:text-white transition">
                    Sesi Terbuka &rarr;
                </a>
                <span class="font-mono text-xs font-bold px-3 py-2 border border-black bg-[#cdffea] text-black shadow-[2px_2px_0px_#000]" title="Saldo token Anda (pengguna baru mendapat {{ config('photobooth.trial_tokens') }} token percobaan gratis)">
                    Saldo: {{ $walletBalance ?? 0 }} Token
                </span>
                <span class="font-mono text-xs font-bold px-3 py-2 border border-black bg-neutral-50 text-black shadow-[2px_2px_0px_#000]">
                    {{ $frames->total() }} Desain Tersedia
                </span>
            </div>
        </div>
    </div>

    <!-- Quick Filter & Pencarian Bar (Interactive Chips & Instant Navigation) -->
    <div class="border border-black bg-white p-5 space-y-4 shadow-[2px_2px_0px_0px_rgba(0,0,0,1)]">
        <!-- Form Pencarian & Filter Lengkap -->
        <form method="GET" action="{{ route('frames.index') }}" class="space-y-3">
            @if(request('ratio'))
                <input type="hidden" name="ratio" value="{{ request('ratio') }}">
            @endif
            @if(request('type'))
                <input type="hidden" name="type" value="{{ request('type') }}">
            @endif

            <div class="flex flex-col lg:flex-row items-stretch gap-3">
                <div class="relative flex-1">
                    <input 
                        type="text" 
                        name="search" 
                        value="{{ $filters['search'] }}" 
                        placeholder="Cari nama frame, deskripsi, atau nama creator..." 
                        class="w-full h-11 pl-10 pr-10 text-xs sm:text-sm font-sans bg-white border border-black rounded-[14px] outline-none focus:ring-1 focus:ring-black transition"
                    />
                    <svg class="w-4 h-4 text-neutral-400 absolute left-3.5 top-1/2 -translate-y-1/2" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                        <circle cx="11" cy="11" r="8"></circle>
                        <line x1="21" y1="21" x2="16.65" y2="16.65"></line>
                    </svg>

                    @if($filters['search'] !== '')
                        <a href="{{ route('frames.index', request()->except('search', 'page')) }}" class="absolute right-3 top-1/2 -translate-y-1/2 w-5 h-5 rounded-full bg-neutral-200 hover:bg-black hover:text-white flex items-center justify-center text-xs font-bold transition" title="Hapus pencarian">
                            &times;
                        </a>
                    @endif
                </div>

                <div class="grid grid-cols-1 sm:grid-cols-2 gap-3 lg:w-[410px]">
                    <select 
                        name="creator" 
                        class="h-11 w-full px-3 text-xs sm:text-sm font-sans bg-white border border-black rounded-[14px] outline-none focus:ring-1 focus:ring-black transition"
                        aria-label="Filter creator"
                    >
                        <option value="">Semua Creator</option>
                        @foreach($creators as $creator)
                            <option value="{{ $creator->id }}" @selected($filters['creator'] === (string) $creator->id)>
                                {{ $creator->name }}{{ $creator->is_active ? '' : ' (Nonaktif)' }}
                            </option>
                        @endforeach
                    </select>

                    <select 
                        name="creator_field" 
                        class="h-11 w-full px-3 text-xs sm:text-sm font-sans bg-white border border-black rounded-[14px] outline-none focus:ring-1 focus:ring-black transition"
                        aria-label="Jenis creator"
                    >
                        <option value="any" @selected($filters['creator_field'] === 'any')>Pembuat / Pengubah</option>
                        <option value="created" @selected($filters['creator_field'] === 'created')>Pembuat Awal</option>
                        <option value="updated" @selected($filters['creator_field'] === 'updated')>Pengubah Terakhir</option>
                    </select>
                </div>

                <div class="flex items-stretch gap-2">
                    <x-button size="sm" type="submit" class="h-11 px-5 text-xs font-medium justify-center">
                        Cari Frame
                    </x-button>

                    @if($hasActiveFilters)
                        <x-button variant="secondary" size="sm" href="{{ route('frames.index') }}" class="h-11 px-4 text-xs justify-center text-neutral-600 hover:text-black">
                            Reset Filter
                        </x-button>
                    @endif
                </div>
            </div>

            <p class="font-mono text-[10px] text-neutral-500">
                Filter creator dapat dibatasi ke pembuat awal atau pengguna yang terakhir mengubah frame.
            </p>
        </form>

        <!-- Quick Filter Chips: Rasio & Biaya -->
        <div class="pt-3 border-t border-neutral-100 flex flex-col md:flex-row items-start md:items-center justify-between gap-3 text-xs">
            <!-- Filter Rasio -->
            <div class="flex items-center gap-1.5 flex-wrap">
                <span class="font-mono text-[11px] text-neutral-500 uppercase font-semibold mr-1">Rasio:</span>
                
                @php
                    $currentRatio = request('ratio');
                    $ratios = [
                        '' => 'Semua Rasio',
                        '2:3' => '2:3 (Standar 4R)',
                        '1:3' => '1:3 (Strip Vertikal)',
                        '1:1' => '1:1 (Square)',
                        '16:9' => '16:9 (Landscape)'
                    ];
                @endphp

                @foreach($ratios as $ratioVal => $ratioLabel)
                    @php
                        $isActive = ($currentRatio === $ratioVal) || (empty($currentRatio) && empty($ratioVal));
                        $query = request()->except('ratio', 'page');
                        if (!empty($ratioVal)) {
                            $query['ratio'] = $ratioVal;
                        }
                    @endphp
                    <a 
                        href="{{ route('frames.index', $query) }}" 
                        class="px-2.5 py-1 text-[11px] font-mono border rounded-full transition {{ $isActive ? 'border-black bg-black text-white font-bold shadow-[1px_1px_0px_#000]' : 'border-neutral-300 bg-white text-neutral-700 hover:border-black hover:text-black' }}"
                    >
                        {{ $ratioLabel }}
                    </a>
                @endforeach
            </div>

            <!-- Filter Biaya -->
            <div class="flex items-center gap-1.5 flex-wrap">
                <span class="font-mono text-[11px] text-neutral-500 uppercase font-semibold mr-1">Harga:</span>

                @php
                    $currentType = request('type');
                    $types = [
                        '' => 'Semua',
                        'free' => 'Gratis',
                        'premium' => 'Premium'
                    ];
                @endphp

                @foreach($types as $typeVal => $typeLabel)
                    @php
                        $isActive = ($currentType === $typeVal) || (empty($currentType) && empty($typeVal));
                        $query = request()->except('type', 'page');
                        if (!empty($typeVal)) {
                            $query['type'] = $typeVal;
                        }
                    @endphp
                    <a 
                        href="{{ route('frames.index', $query) }}" 
                        class="px-2.5 py-1 text-[11px] font-mono border rounded-full transition {{ $isActive ? 'border-black bg-black text-white font-bold shadow-[1px_1px_0px_#000]' : 'border-neutral-300 bg-white text-neutral-700 hover:border-black hover:text-black' }}"
                    >
                        {{ $typeLabel }}
                    </a>
                @endforeach
            </div>
        </div>
    </div>

    <!-- Grid Daftar Frame Publik -->
    @if ($frames->count() > 0)
        <div id="framesCatalogGrid" class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-6">
            @include('frames.partials.catalog-cards', ['frames' => $frames, 'isAppended' => false])
        </div>

        <!-- Infinite Scroll Loading Animation (Skeleton + Camera Shutter Loader) -->
        <div id="infiniteScrollLoader" class="hidden pt-6 space-y-6" aria-live="polite" aria-busy="true">
            <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-6">
                @for ($sk = 0; $sk < 3; $sk++)
                    <div class="border border-black bg-white shadow-[3px_3px_0px_0px_rgba(0,0,0,1)] overflow-hidden">
                        <div class="h-64 sm:h-72 border-b border-black bg-neutral-100 p-4 flex items-center justify-center relative overflow-hidden">
                            <div class="catalog-shimmer absolute inset-0"></div>
                            <div class="w-36 h-48 border-2 border-dashed border-neutral-300 bg-white/80 flex flex-col items-center justify-center gap-2 relative z-10">
                                <div class="w-8 h-8 rounded-full border-2 border-black/20 border-t-[#3cd9b3] animate-spin"></div>
                                <div class="w-16 h-2 bg-neutral-200 rounded-full"></div>
                            </div>
                        </div>
                        <div class="p-4 space-y-3">
                            <div class="h-4 w-3/4 bg-neutral-200 rounded-xs animate-pulse"></div>
                            <div class="h-3 w-1/2 bg-neutral-100 rounded-xs animate-pulse"></div>
                            <div class="pt-3 border-t border-neutral-100 flex gap-2">
                                <div class="h-9 w-20 bg-neutral-100 border border-neutral-200"></div>
                                <div class="h-9 flex-1 bg-neutral-200 border border-neutral-300"></div>
                            </div>
                        </div>
                    </div>
                @endfor
            </div>

            <div class="flex justify-center">
                <div class="inline-flex items-center gap-3 px-5 py-2.5 border border-black bg-black text-white shadow-[3px_3px_0px_#3cd9b3] font-mono text-xs tracking-wide">
                    <span class="relative flex h-4 w-4 items-center justify-center">
                        <span class="absolute inline-flex h-full w-full rounded-full bg-[#3cd9b3] opacity-75 animate-ping"></span>
                        <svg class="relative w-3.5 h-3.5 text-[#3cd9b3] catalog-shutter-spin" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2">
                            <circle cx="12" cy="12" r="9"></circle>
                            <path d="M14.31 8l5.74 9.94M9.69 8h11.48M7.38 12l5.74-9.94M9.69 16L3.95 6.06M14.31 16H2.83M16.62 12l-5.74 9.94"></path>
                        </svg>
                    </span>
                    <span class="font-bold uppercase">Memuat Frame Berikutnya</span>
                    <span class="inline-flex items-end gap-0.5 h-3.5" aria-hidden="true">
                        <span class="w-1 bg-[#3cd9b3] catalog-bar-wave" style="animation-delay: 0ms;"></span>
                        <span class="w-1 bg-[#3cd9b3] catalog-bar-wave" style="animation-delay: 140ms;"></span>
                        <span class="w-1 bg-[#3cd9b3] catalog-bar-wave" style="animation-delay: 280ms;"></span>
                    </span>
                </div>
            </div>
        </div>

        <!-- Error / Retry State -->
        <div id="infiniteScrollError" class="hidden pt-6 text-center">
            <div class="inline-flex items-center gap-3 px-4 py-2.5 border border-black bg-rose-50 text-rose-900 font-mono text-xs shadow-[2px_2px_0px_#000]">
                <span>Gagal memuat frame tambahan.</span>
                <button type="button" onclick="loadMoreFrames()" class="px-2.5 py-1 border border-black bg-white text-black font-bold hover:bg-black hover:text-white transition cursor-pointer">
                    Coba Lagi
                </button>
            </div>
        </div>

        <!-- Sentinel untuk IntersectionObserver -->
        <div
            id="infiniteScrollSentinel"
            class="h-4"
            data-next-url="{{ $frames->nextPageUrl() }}"
            data-has-more="{{ $frames->hasMorePages() ? '1' : '0' }}"
        ></div>

        <!-- End of Catalog Indicator -->
        <div id="infiniteScrollEnd" class="{{ $frames->hasMorePages() ? 'hidden' : '' }} pt-4 flex flex-col sm:flex-row items-center justify-center gap-3">
            <span class="inline-flex items-center gap-2 px-4 py-2 border border-black bg-[#cdffea] text-black font-mono text-xs font-bold shadow-[2px_2px_0px_#000]">
                <svg class="w-3.5 h-3.5 text-emerald-700" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5">
                    <polyline points="20 6 9 17 4 12"></polyline>
                </svg>
                <span>Semua {{ $frames->total() }} desain frame telah ditampilkan</span>
            </span>
            <button
                type="button"
                onclick="window.scrollTo({ top: 0, behavior: 'smooth' })"
                class="px-3.5 py-2 border border-black bg-white text-black font-mono text-xs font-semibold hover:bg-black hover:text-white transition cursor-pointer"
            >
                Kembali ke Atas &uarr;
            </button>
        </div>

        <noscript>
            <div class="pt-4">
                {{ $frames->links() }}
            </div>
        </noscript>
    @else
        <!-- Empty State -->
        <div class="border border-black bg-white p-12 text-center space-y-4 shadow-[3px_3px_0px_#000]">
            <div class="w-14 h-14 rounded-full border border-black bg-neutral-50 flex items-center justify-center mx-auto text-black">
                <svg class="w-6 h-6" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.75" stroke-linecap="round" stroke-linejoin="round">
                    <rect x="3" y="3" width="18" height="18" rx="2" ry="2"/>
                    <circle cx="8.5" cy="8.5" r="1.5"/>
                    <polyline points="21 15 16 10 5 21"/>
                </svg>
            </div>
            <div>
                <h3 class="font-sans font-medium text-lg text-black">Tidak Ada Frame yang Sesuai</h3>
                <p class="font-sans font-light text-neutral-500 text-xs mt-1 max-w-md mx-auto leading-relaxed">
                    Tidak ditemukan template frame publik dengan kriteria pencarian yang Anda tentukan. Coba ganti kata kunci, filter creator, rasio aspek, atau reset pencarian.
                </p>
            </div>
            <x-button variant="secondary" href="{{ route('frames.index') }}" class="text-xs">
                Reset Semua Filter
            </x-button>
        </div>
    @endif
</div>

<!-- Modal Konfirmasi Mulai Sesi dengan Frame Terpilih -->
<div id="modal-start-session" class="fixed inset-0 z-50 hidden items-center justify-center p-4 bg-black/60 backdrop-blur-xs" onclick="handleModalBackdropClick(event)">
    <div class="bg-white border border-black max-w-lg w-full p-6 sm:p-7 flex flex-col shadow-[6px_6px_0px_0px_rgba(0,0,0,1)] animate-modal-in">
        <div class="flex items-center justify-between pb-3 border-b border-black mb-4">
            <div class="flex items-center gap-2">
                <span class="w-2.5 h-2.5 rounded-full bg-emerald-500 animate-pulse"></span>
                <h3 class="font-sans font-medium text-lg text-black">Buat Sesi</h3>
            </div>
            <button type="button" onclick="closeStartSessionModal()" class="w-7 h-7 rounded-full border border-black flex items-center justify-center text-sm hover:bg-black hover:text-white transition" title="Tutup">&times;</button>
        </div>

        <!-- Preview Frame Terpilih & Kotak Foto User -->
        <div class="p-3.5 bg-neutral-50 border border-black mb-4 space-y-3">
            <div class="flex items-center gap-3.5">
                <div 
                    id="selectedFrameStage" 
                    class="relative w-16 h-24 border border-black bg-white shrink-0 shadow-sm overflow-hidden"
                    style="aspect-ratio: 2 / 3;"
                >
                    <img id="selectedFrameImg" src="" alt="Frame" class="w-full h-full object-fill block pointer-events-none" />
                    <div id="selectedFrameSlotsOverlay" class="absolute inset-0 pointer-events-none z-10"></div>
                </div>
                <div class="overflow-hidden space-y-1 flex-1">
                    <div class="flex items-center gap-1.5 flex-wrap">
                        <span class="font-mono text-[10px] bg-black text-white px-1.5 py-0.5 font-bold uppercase" id="selectedFrameSlots">-</span>
                        <span class="font-mono text-[10px] bg-white border border-black px-1.5 py-0.5 font-bold text-neutral-700" id="selectedFramePrice">-</span>
                        <span class="font-mono text-[10px] bg-[#cdffea] border border-black px-1.5 py-0.5 font-bold text-black">DURASI: 4 MENIT</span>
                    </div>
                    <h4 class="font-medium text-sm text-black truncate" id="selectedFrameTitle">-</h4>
                    <p class="text-[10px] font-mono text-neutral-500 truncate" id="selectedFrameCreator">-</p>
                    <p class="text-[11px] text-neutral-600 leading-relaxed mt-1 line-clamp-3" id="selectedFrameDescription">-</p>
                </div>
            </div>

            <!-- Daftar Kotak Foto / Lokasi Foto User pada Frame Terpilih -->
            <div class="pt-2.5 border-t border-neutral-200 space-y-1.5">
                <span class="block font-mono text-[10px] uppercase tracking-wider font-bold text-black">
                    Kotak Foto / Tempat Foto User pada Frame:
                </span>
                <div id="selectedFrameSlotList" class="flex items-center gap-1.5 flex-wrap"></div>
            </div>
        </div>

        <form method="POST" action="{{ route('user.sessions.store') }}" class="space-y-4">
            @csrf
            <input type="hidden" name="frame_id" id="sessionFrameId" value="">

            <div class="form-group">
                <label class="block font-mono text-[11px] uppercase tracking-wider font-semibold text-neutral-700 mb-1.5">
                    Nama Sesi Foto (Opsional)
                </label>
                <input 
                    type="text" 
                    name="title" 
                    id="sessionNameInput" 
                    placeholder="Contoh: Sesi Bareng Sahabat #{{ rand(100, 999) }}" 
                    class="w-full h-10 px-3.5 text-xs sm:text-sm bg-white border border-black font-sans text-black outline-none focus:ring-1 focus:ring-black transition"
                    value="Sesi Kenangan #{{ rand(100, 999) }}"
                />
            </div>

            <!-- Syarat Token Sebelum Memulai Sesi -->
            <div id="tokenRequirementBox" class="p-3 border border-black bg-neutral-50 text-[11px] font-mono flex items-center justify-between gap-2">
                <span>Saldo token: <strong>{{ $walletBalance ?? 0 }}</strong> &bull; Dibutuhkan: <strong id="requiredTokenText">1</strong></span>
                <a id="tokenTopupLink" href="{{ route('topup.index') }}" class="hidden px-2 py-0.5 border border-black bg-white font-bold hover:bg-black hover:text-white transition">Top-Up &rarr;</a>
            </div>

            <!-- Info Flow Singkat -->
            <div class="p-3 bg-emerald-50/70 border border-emerald-500/40 text-[11px] text-neutral-700 space-y-1 font-sans">
                <strong class="font-mono text-[10px] uppercase text-teal-900 block">Alur Sesi Live (4 Menit):</strong>
                <p>1. Buat sesi &amp; salin link undangan (ruang tunggu {{ config('photobooth.waiting_minutes', 5) }} menit) &rarr; 2. Sesi baru bisa dimulai saat semua kotak foto terisi &rarr; 3. Foto bareng + ngobrol suara hemat kuota (tersimpan di lokal device dulu) &rarr; 4. Bayar token maksimal 2 menit setelah sesi selesai untuk kumpulkan &amp; unduh versi HD.</p>
            </div>

            <div class="flex gap-2.5 pt-1">
                <x-button variant="secondary" class="flex-1 text-xs justify-center" type="button" onclick="closeStartSessionModal()">
                    Batal
                </x-button>
                <x-button class="flex-1 text-center justify-center text-xs gap-1.5" type="submit" id="createSessionBtn">
                    <span>Buat Sesi &amp; Dapatkan Link</span>
                    <span>&rarr;</span>
                </x-button>
            </div>
        </form>
    </div>
</div>

<!-- Modal Detail Frame & Interaktif Slot Layout Preview -->
<div id="modal-frame-detail" class="fixed inset-0 z-50 hidden items-center justify-center p-3 sm:p-5 bg-black/60 backdrop-blur-xs overflow-y-auto" onclick="handleDetailBackdropClick(event)">
    <div class="bg-white border border-black max-w-2xl w-full my-auto flex flex-col shadow-[8px_8px_0px_0px_rgba(0,0,0,1)] animate-modal-in overflow-hidden">
        <!-- Modal Header -->
        <div class="px-5 py-4 border-b border-black flex items-center justify-between bg-white sticky top-0 z-10">
            <div class="flex items-center gap-2">
                <span class="badge-mint text-[10px] font-semibold">DETAIL FRAME</span>
                <h3 class="font-sans font-medium text-base sm:text-lg text-black truncate max-w-xs sm:max-w-md" id="detailFrameTitleHeader">
                    Detail Desain Frame
                </h3>
            </div>
            <button type="button" onclick="closeFrameDetailModal()" class="w-7 h-7 rounded-full border border-black flex items-center justify-center text-sm hover:bg-black hover:text-white transition" title="Tutup">
                &times;
            </button>
        </div>

        <!-- Modal Body: Scrollable -->
        <div class="p-5 sm:p-6 space-y-6 max-h-[75vh] overflow-y-auto">
            <!-- Visual Interactive Preview Box with Canvas & Slots Overlay -->
            <div class="space-y-2">
                <div class="flex items-center justify-between">
                    <span class="font-mono text-[11px] uppercase tracking-wider font-semibold text-neutral-700">Preview &amp; Koordinat Slot</span>
                    <span class="font-mono text-[10px] text-neutral-500" id="detailCanvasDimPill">-</span>
                </div>

                <div 
                    class="p-4 sm:p-6 bg-neutral-100 border border-black flex items-center justify-center min-h-[260px] sm:min-h-[320px] relative overflow-hidden" 
                    style="background-image: radial-gradient(#d4d4d4 1px, transparent 1px); background-size: 14px 14px;"
                >
                    <!-- Floating Creator Pill -->
                    <div class="absolute top-3 left-3 flex items-center gap-1.5 px-2.5 py-1 bg-white/95 backdrop-blur-xs border border-black shadow-[1px_1px_0px_#000] text-[11px] font-medium text-black z-20">
                        <div class="w-4 h-4 rounded-full border border-black bg-neutral-100 flex items-center justify-center font-bold text-[9px] flex-shrink-0" id="detailCreatorInitial">
                            Z
                        </div>
                        <span id="detailCreatorName" class="truncate max-w-[140px]">-</span>
                    </div>

                    <!-- Floating Aspect Ratio & Price -->
                    <div class="absolute top-3 right-3 flex items-center gap-1.5 z-20">
                        <span class="px-2 py-0.5 text-[10px] font-mono border border-black bg-white text-black font-semibold shadow-[1px_1px_0px_#000]" id="detailAspectRatio">
                            16:9
                        </span>
                        <span class="px-2 py-0.5 text-[10px] font-mono border border-black bg-amber-200 text-amber-950 font-bold shadow-[1px_1px_0px_#000]" id="detailPriceBadge">
                            0 P
                        </span>
                    </div>

                    <!-- Canvas Interactive Mock Container -->
                    <div id="detailCanvasContainer" class="relative max-h-[300px] max-w-full flex items-center justify-center">
                        <img 
                            id="detailFrameOverlayImg" 
                            src="" 
                            alt="Frame Overlay" 
                            class="max-h-[280px] max-w-full object-contain border border-black bg-white shadow-md relative z-10"
                        />
                        <!-- Slot Highlight Overlays rendered dynamically -->
                        <div id="detailSlotOverlayLayer" class="absolute inset-0 z-15 pointer-events-none"></div>
                    </div>

                    <!-- Floating Slot Count Pill Bottom Right -->
                    <div class="absolute bottom-3 right-3 z-20">
                        <span class="bg-black text-white text-[10px] font-mono font-bold px-2.5 py-1 flex items-center gap-1.5 shadow-[2px_2px_0px_#ffffff]" id="detailSlotCountBadge">
                            <svg class="w-3 h-3 text-emerald-400" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                                <path d="M23 19a2 2 0 0 1-2 2H3a2 2 0 0 1-2-2V8a2 2 0 0 1 2-2h4l2-3h6l2 3h4a2 2 0 0 1 2 2z"></path>
                                <circle cx="12" cy="13" r="4"></circle>
                            </svg>
                            <span id="detailSlotCountText">2 KOTAK FOTO</span>
                        </span>
                    </div>
                </div>
            </div>

            <!-- Properti & Berkas Frame -->
            <div>
                <h4 class="font-sans font-medium text-lg sm:text-xl text-black tracking-tight mb-1" id="detailFrameTitle">
                    Properti &amp; Berkas Frame
                </h4>
                <p class="text-xs sm:text-sm text-neutral-600 font-light leading-relaxed" id="detailFrameDesc">
                    Template desain bingkai photobooth dengan tata letak slot foto...
                </p>
            </div>

            <!-- Tempat / Lokasi Foto User (Badges) -->
            <div class="pt-3 border-t border-neutral-200 space-y-2.5">
                <div class="flex items-center justify-between text-xs">
                    <span class="font-mono text-[11px] uppercase tracking-wider font-semibold text-neutral-800">
                        TEMPAT / LOKASI FOTO USER:
                    </span>
                    <span class="font-mono text-neutral-500 text-[11px]" id="detailSlotTotalPosisi">
                        2 Posisi
                    </span>
                </div>

                <div class="flex items-center gap-2 flex-wrap" id="detailSlotPillList">
                    <!-- Dynamic badges: Kotak #1, Kotak #2, etc -->
                </div>
            </div>

            <!-- Rincian Spesifikasi Teknis (Table Style) -->
            <div class="border border-black bg-neutral-50/50 p-4 space-y-2.5 text-xs">
                <div class="font-mono text-[10px] text-neutral-500 uppercase font-bold tracking-wider mb-2">
                    SPESIFIKASI TEKNIS FRAME
                </div>
                <div class="grid grid-cols-2 sm:grid-cols-4 gap-3 text-neutral-700">
                    <div class="border-b sm:border-b-0 sm:border-r border-neutral-200 pb-2 sm:pb-0 sm:pr-2">
                        <span class="text-[10px] text-neutral-500 font-mono uppercase block">Rasio Aspek</span>
                        <span class="font-mono font-medium text-black text-sm" id="detailSpecRatio">-</span>
                    </div>
                    <div class="border-b sm:border-b-0 sm:border-r border-neutral-200 pb-2 sm:pb-0 sm:pr-2">
                        <span class="text-[10px] text-neutral-500 font-mono uppercase block">Dimensi Kanvas</span>
                        <span class="font-mono font-medium text-black text-xs" id="detailSpecCanvas">-</span>
                    </div>
                    <div class="border-b sm:border-b-0 sm:border-r border-neutral-200 pb-2 sm:pb-0 sm:pr-2">
                        <span class="text-[10px] text-neutral-500 font-mono uppercase block">Total Slot</span>
                        <span class="font-mono font-medium text-black text-sm" id="detailSpecSlots">-</span>
                    </div>
                    <div>
                        <span class="text-[10px] text-neutral-500 font-mono uppercase block">Biaya Akses</span>
                        <span class="font-mono font-medium text-black text-sm" id="detailSpecPrice">-</span>
                    </div>
                </div>
            </div>

            <!-- Rincian Koordinat Masing-Masing Slot Foto -->
            <div class="space-y-2">
                <span class="font-mono text-[11px] uppercase tracking-wider font-semibold text-neutral-800 block">
                    RINCIAN KOORDINAT DAN ROTASI SLOT:
                </span>
                <div class="space-y-1.5" id="detailSlotCoordinatesList">
                    <!-- Injected via JavaScript -->
                </div>
            </div>
        </div>

        <!-- Modal Footer: Big Call-to-Action Gunakan Frame Ini -->
        <div class="p-4 sm:p-5 border-t border-black bg-white flex items-center gap-3">
            <x-button variant="secondary" class="text-xs px-4 h-11 justify-center" type="button" onclick="closeFrameDetailModal()">
                Tutup
            </x-button>
            <button 
                type="button" 
                id="detailActionUseFrameBtn"
                class="flex-1 h-11 px-6 rounded-full bg-black text-white hover:bg-neutral-800 active:scale-[0.99] font-sans font-medium text-xs sm:text-sm flex items-center justify-center gap-2 transition shadow-[2px_2px_0px_#000000]"
            >
                <span>Gunakan Frame Ini</span>
                <svg class="w-4 h-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                    <polyline points="9 18 15 12 9 6"></polyline>
                </svg>
            </button>
        </div>
    </div>
</div>

<script>
    let activeFrameId = null;
    let currentDetailFrameData = null;

    function handleDetailButtonClick(buttonElement) {
        if (!buttonElement) return;
        try {
            const rawJson = buttonElement.getAttribute('data-frame-json');
            if (rawJson) {
                const frameData = JSON.parse(rawJson);
                openFrameDetailModal(frameData);
            }
        } catch (e) {
            console.error('Gagal mem-parsing data detail frame:', e);
        }
    }

    function openFrameDetailModal(frame) {
        if (!frame) return;
        currentDetailFrameData = frame;

        const creatorName = frame.creator ? frame.creator.name : 'Studio Creator';
        const initial = creatorName.charAt(0).toUpperCase() || 'C';
        const ratio = frame.aspect_ratio || '2:3';
        const isFree = (frame.price_points === 0);
        const priceText = isFree ? 'GRATIS' : `${frame.price_points} Poin`;
        const slots = (frame.layout_config && frame.layout_config.slots) ? frame.layout_config.slots : [];
        const canvas = (frame.layout_config && frame.layout_config.canvas) ? frame.layout_config.canvas : { width: 800, height: 1200 };
        const overlayUrl = frame.overlay_url || (frame.overlay_path ? `/storage/${frame.overlay_path}` : '');

        // Populate Header & Creator
        document.getElementById('detailFrameTitleHeader').textContent = frame.title || 'Detail Frame';
        document.getElementById('detailCreatorInitial').textContent = initial;
        document.getElementById('detailCreatorName').textContent = creatorName;
        document.getElementById('detailAspectRatio').textContent = ratio;
        document.getElementById('detailPriceBadge').textContent = isFree ? 'GRATIS' : `${frame.price_points} P`;
        document.getElementById('detailCanvasDimPill').textContent = `${canvas.width || 800} × ${canvas.height || 1200} px`;

        // Image & Badges
        const overlayImg = document.getElementById('detailFrameOverlayImg');
        overlayImg.src = overlayUrl;
        document.getElementById('detailSlotCountText').textContent = `${slots.length || frame.slot_count || 0} KOTAK FOTO`;

        // Title & Description
        document.getElementById('detailFrameTitle').textContent = frame.title || 'Desain Frame Photobooth';
        document.getElementById('detailFrameDesc').textContent = frame.description || 'Template desain bingkai photobooth dengan tata letak slot foto presisi untuk sesi online bilateral.';

        // Tempat / Lokasi Foto User (Badges Mint)
        document.getElementById('detailSlotTotalPosisi').textContent = `${slots.length} Posisi`;
        const pillList = document.getElementById('detailSlotPillList');
        pillList.innerHTML = '';
        if (slots.length > 0) {
            slots.forEach((s, idx) => {
                const label = s.label || `Kotak #${s.order || idx + 1}`;
                const pill = document.createElement('span');
                pill.className = 'inline-flex items-center gap-1.5 px-3 py-1 bg-[#e6fbf5] border border-black text-black font-medium text-xs shadow-[1px_1px_0px_#000]';
                pill.innerHTML = `<span class="w-2 h-2 rounded-full bg-emerald-600"></span> <span>${label}</span>`;
                pillList.appendChild(pill);
            });
        } else {
            pillList.innerHTML = '<span class="text-xs text-neutral-400 font-mono">Tidak ada konfigurasi slot</span>';
        }

        // Spesifikasi Teknis
        document.getElementById('detailSpecRatio').textContent = ratio;
        document.getElementById('detailSpecCanvas').textContent = `${canvas.width || 800} × ${canvas.height || 1200} px`;
        document.getElementById('detailSpecSlots').textContent = `${slots.length || frame.slot_count} Slot`;
        document.getElementById('detailSpecPrice').textContent = priceText;

        // Rincian Koordinat List
        const coordsList = document.getElementById('detailSlotCoordinatesList');
        coordsList.innerHTML = '';
        if (slots.length > 0) {
            slots.forEach((s, idx) => {
                const item = document.createElement('div');
                item.className = 'p-2.5 bg-neutral-50 border border-neutral-200 flex justify-between items-center text-xs font-mono';
                item.innerHTML = `
                    <div>
                        <span class="font-semibold text-black">Kotak #${s.order || idx + 1}: ${s.label || 'Slot Foto'}</span>
                        <div class="text-[10px] text-neutral-500 mt-0.5">X: ${s.x}px • Y: ${s.y}px • Lebar: ${s.width}px • Tinggi: ${s.height}px</div>
                    </div>
                    <div class="flex items-center gap-1">
                        ${s.rotation ? `<span class="px-1.5 py-0.5 border border-teal-400 bg-teal-50 text-teal-800 text-[10px]">↻ ${s.rotation}°</span>` : ''}
                        <span class="px-2 py-0.5 bg-white border border-neutral-300 text-[10px]">${s.width} × ${s.height} px</span>
                    </div>
                `;
                coordsList.appendChild(item);
            });
        }

        // Tombol Gunakan Frame Ini di Footer Modal Detail
        const useBtn = document.getElementById('detailActionUseFrameBtn');
        useBtn.onclick = function() {
            closeFrameDetailModal();
            selectFrameForSession(
                frame.id,
                frame.title,
                overlayUrl,
                `${frame.slot_count || slots.length} Slot (${ratio})`,
                creatorName,
                priceText
            );
        };

        const modal = document.getElementById('modal-frame-detail');
        if (modal) {
            modal.classList.remove('hidden');
            modal.classList.add('flex');
            document.body.style.overflow = 'hidden';
        }
    }

    function closeFrameDetailModal() {
        const modal = document.getElementById('modal-frame-detail');
        if (modal) {
            modal.classList.add('hidden');
            modal.classList.remove('flex');
            document.body.style.overflow = '';
        }
    }

    function handleDetailBackdropClick(event) {
        if (event.target.id === 'modal-frame-detail') {
            closeFrameDetailModal();
        }
    }

    function selectFrameForSession(frameData, title, imgUrl, slotText, creatorName, priceText) {
        const payload = (typeof frameData === 'object' && frameData !== null)
            ? frameData
            : {
                id: frameData,
                title: title,
                overlay_url: imgUrl,
                slot_text: slotText,
                creator_name: creatorName,
                price_text: priceText,
                canvas_width: 800,
                canvas_height: 1200,
                slots: []
            };

        activeFrameId = payload.id;
        document.getElementById('sessionFrameId').value = payload.id;
        document.getElementById('selectedFrameTitle').textContent = payload.title || '-';
        document.getElementById('selectedFrameSlots').textContent = payload.slot_text || '-';
        document.getElementById('selectedFrameImg').src = payload.overlay_url || '';
        document.getElementById('selectedFrameCreator').textContent = 'Oleh: ' + (payload.creator_name || 'Studio Creator');
        const descEl = document.getElementById('selectedFrameDescription');
        if (descEl) {
            descEl.textContent = payload.description || 'Template desain bingkai photobooth dengan tata letak slot foto presisi.';
        }
        document.getElementById('selectedFramePrice').textContent = payload.price_text || 'Gratis';

        const requiredTokens = Math.max(1, parseInt(payload.unlock_cost, 10) || 1);
        const balance = {{ (int) ($walletBalance ?? 0) }};
        const enough = balance >= requiredTokens;
        document.getElementById('requiredTokenText').textContent = requiredTokens;
        document.getElementById('tokenTopupLink').classList.toggle('hidden', enough);
        document.getElementById('tokenRequirementBox').className = 'p-3 border text-[11px] font-mono flex items-center justify-between gap-2 '
            + (enough ? 'border-black bg-neutral-50' : 'border-rose-500 bg-rose-50 text-rose-900');
        const createBtn = document.getElementById('createSessionBtn');
        if (createBtn) {
            createBtn.disabled = !enough;
            createBtn.classList.toggle('opacity-50', !enough);
            createBtn.classList.toggle('cursor-not-allowed', !enough);
        }

        const cW = Math.max(1, parseInt(payload.canvas_width, 10) || 800);
        const cH = Math.max(1, parseInt(payload.canvas_height, 10) || 1200);
        const stage = document.getElementById('selectedFrameStage');
        if (stage) {
            stage.style.aspectRatio = `${cW} / ${cH}`;
            if (cW > cH) {
                stage.className = 'relative w-24 h-auto border border-black bg-white shrink-0 shadow-sm overflow-hidden';
            } else {
                stage.className = 'relative w-16 h-auto border border-black bg-white shrink-0 shadow-sm overflow-hidden';
            }
        }

        const overlayContainer = document.getElementById('selectedFrameSlotsOverlay');
        const listContainer = document.getElementById('selectedFrameSlotList');
        if (overlayContainer) overlayContainer.innerHTML = '';
        if (listContainer) listContainer.innerHTML = '';

        const slots = Array.isArray(payload.slots) ? payload.slots : [];
        slots.forEach((slot, idx) => {
            const order = slot.order || (idx + 1);
            const leftPct = Math.round(((slot.x || 0) / cW) * 10000) / 100;
            const topPct = Math.round(((slot.y || 0) / cH) * 10000) / 100;
            const widthPct = Math.round(((slot.width || (cW * 0.8)) / cW) * 10000) / 100;
            const heightPct = Math.round(((slot.height || (cH * 0.35)) / cH) * 10000) / 100;
            const rot = slot.rotation || 0;

            if (overlayContainer) {
                const box = document.createElement('div');
                box.className = 'absolute border border-dashed border-emerald-600 bg-emerald-500/25 flex items-center justify-center overflow-hidden';
                box.style.left = `${leftPct}%`;
                box.style.top = `${topPct}%`;
                box.style.width = `${widthPct}%`;
                box.style.height = `${heightPct}%`;
                box.style.transform = `rotate(${rot}deg)`;
                box.style.transformOrigin = 'center center';
                box.innerHTML = `<span class="px-1 bg-black/85 text-[#3cd9b3] font-mono font-bold text-[7px] leading-tight">#${order}</span>`;
                overlayContainer.appendChild(box);
            }

            if (listContainer) {
                const chip = document.createElement('span');
                chip.className = 'inline-flex items-center gap-1 px-2 py-0.5 text-[10px] font-mono font-bold border border-black bg-[#cdffea] text-black';
                chip.innerHTML = `<span>📷 Kotak #${order}</span><span class="text-neutral-600 font-normal">(${slot.label || ('Tempat Foto #' + order)})</span>`;
                listContainer.appendChild(chip);
            }
        });

        const modal = document.getElementById('modal-start-session');
        if (modal) {
            modal.classList.remove('hidden');
            modal.classList.add('flex');
            document.body.style.overflow = 'hidden';
        }
    }

    function closeStartSessionModal() {
        const modal = document.getElementById('modal-start-session');
        if (modal) {
            modal.classList.add('hidden');
            modal.classList.remove('flex');
            document.body.style.overflow = '';
        }
    }

    function handleModalBackdropClick(event) {
        if (event.target.id === 'modal-start-session') {
            closeStartSessionModal();
        }
    }

    document.addEventListener('keydown', function(e) {
        if (e.key === 'Escape') {
            closeFrameDetailModal();
            closeStartSessionModal();
        }
    });

    // Infinite Scroll Pagination untuk Katalog Frame
    let isLoadingMore = false;
    const infiniteSentinel = document.getElementById('infiniteScrollSentinel');
    const infiniteGrid = document.getElementById('framesCatalogGrid');
    const infiniteLoader = document.getElementById('infiniteScrollLoader');
    const infiniteEnd = document.getElementById('infiniteScrollEnd');
    const infiniteError = document.getElementById('infiniteScrollError');

    async function loadMoreFrames() {
        if (!infiniteSentinel || !infiniteGrid || isLoadingMore) return;

        const hasMore = infiniteSentinel.getAttribute('data-has-more') === '1';
        const nextUrl = infiniteSentinel.getAttribute('data-next-url');
        if (!hasMore || !nextUrl) return;

        isLoadingMore = true;
        if (infiniteError) infiniteError.classList.add('hidden');
        if (infiniteLoader) infiniteLoader.classList.remove('hidden');

        try {
            const url = new URL(nextUrl, window.location.origin);
            url.searchParams.set('scroll', '1');

            const response = await fetch(url.toString(), {
                headers: {
                    'X-Requested-With': 'XMLHttpRequest',
                    'Accept': 'application/json'
                }
            });

            if (!response.ok) {
                throw new Error('HTTP ' + response.status);
            }

            const data = await response.json();
            if (data.html) {
                infiniteGrid.insertAdjacentHTML('beforeend', data.html);
            }

            infiniteSentinel.setAttribute('data-has-more', data.has_more ? '1' : '0');
            infiniteSentinel.setAttribute('data-next-url', data.next_page_url || '');

            if (!data.has_more && infiniteEnd) {
                infiniteEnd.classList.remove('hidden');
            }
        } catch (err) {
            if (infiniteError) infiniteError.classList.remove('hidden');
        } finally {
            if (infiniteLoader) infiniteLoader.classList.add('hidden');
            isLoadingMore = false;
            requestAnimationFrame(checkCatalogScrollNearSentinel);
        }
    }

    function checkCatalogScrollNearSentinel() {
        if (!infiniteSentinel || isLoadingMore) return;
        if (infiniteSentinel.getAttribute('data-has-more') !== '1') return;
        const rect = infiniteSentinel.getBoundingClientRect();
        if (rect.top <= window.innerHeight + 360) {
            loadMoreFrames();
        }
    }

    if (infiniteSentinel) {
        if ('IntersectionObserver' in window) {
            const catalogObserver = new IntersectionObserver((entries) => {
                entries.forEach((entry) => {
                    if (entry.isIntersecting) {
                        loadMoreFrames();
                    }
                });
            }, {
                rootMargin: '360px 0px'
            });

            catalogObserver.observe(infiniteSentinel);
        }

        let catalogScrollTicking = false;
        window.addEventListener('scroll', () => {
            if (!catalogScrollTicking) {
                catalogScrollTicking = true;
                requestAnimationFrame(() => {
                    catalogScrollTicking = false;
                    checkCatalogScrollNearSentinel();
                });
            }
        }, { passive: true });
    }
</script>

<style>
    @keyframes catalogCardIn {
        from {
            opacity: 0;
            transform: translateY(16px) scale(0.985);
        }
        to {
            opacity: 1;
            transform: translateY(0) scale(1);
        }
    }

    .catalog-card-reveal {
        animation: catalogCardIn 0.38s cubic-bezier(0.22, 1, 0.36, 1) both;
    }

    @keyframes catalogShutterSpin {
        to {
            transform: rotate(360deg);
        }
    }

    .catalog-shutter-spin {
        animation: catalogShutterSpin 1.4s linear infinite;
    }

    @keyframes catalogBarWave {
        0%, 100% {
            height: 4px;
            opacity: 0.45;
        }
        50% {
            height: 14px;
            opacity: 1;
        }
    }

    .catalog-bar-wave {
        animation: catalogBarWave 0.75s ease-in-out infinite;
    }

    @keyframes catalogShimmerSweep {
        0% {
            transform: translateX(-100%);
        }
        100% {
            transform: translateX(100%);
        }
    }

    .catalog-shimmer {
        background: linear-gradient(110deg, transparent 25%, rgba(60, 217, 179, 0.16) 50%, transparent 75%);
        animation: catalogShimmerSweep 1.35s ease-in-out infinite;
    }
</style>
@endsection
