@extends('layouts.app')
@section('title', 'Katalog Frame Saya - Creator Studio')

@section('content')
<div class="space-y-10">
    @if (session('success'))
        <x-alert type="success" class="mb-0">
            {{ session('success') }}
        </x-alert>
    @endif

    <!-- Metrik Singkat (Flat Hairline Cards) -->
    <div class="grid grid-cols-1 sm:grid-cols-3 gap-4 sm:gap-6">
        <x-stat-card 
            title="TOTAL FRAME ANDA" 
            :value="$totalFrames . ' Desain'" 
            subtext="Desain aktif di katalog studio" 
            badge="KATALOG"
            badgeType="mint"
            footer="SIAP DIGUNAKAN DI STUDIO"
        />
        <x-stat-card 
            title="TOTAL SLOT FOTO" 
            :value="$totalSlots . ' Slot'" 
            subtext="Titik koordinat foto aktif terdaftar" 
            badge="MULTI-SLOT"
            badgeType="mono"
            footer="AUTO-CROP LOSSLESS CANVAS"
        />
        <x-stat-card 
            title="STATUS ENGINE" 
            value="ONLINE" 
            subtext="HTML5 Canvas Compositor siap pakai" 
            badge="AKTIF" 
            badgeType="mint"
            footer="300 DPI LOSSLESS RENDERING"
        />
    </div>

    <!-- Filter & Toolbar Bar -->
    <div class="border border-black bg-white p-4 sm:p-5 space-y-4">
        <form method="GET" action="{{ route('creator.frames.index') }}" class="space-y-3">
            @if(request('type'))
                <input type="hidden" name="type" value="{{ request('type') }}">
            @endif

            <div class="flex flex-col xl:flex-row items-stretch gap-3">
                <div class="relative flex-1">
                    <input 
                        type="text" 
                        name="search" 
                        value="{{ $filters['search'] }}" 
                        placeholder="Cari nama frame, deskripsi, atau creator..." 
                        class="w-full h-11 pl-10 pr-10 text-xs sm:text-sm font-sans bg-white border border-black rounded-[14px] outline-none focus:ring-1 focus:ring-black transition"
                    />
                    <svg class="w-4 h-4 text-neutral-400 absolute left-3.5 top-1/2 -translate-y-1/2" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                        <circle cx="11" cy="11" r="8"></circle>
                        <line x1="21" y1="21" x2="16.65" y2="16.65"></line>
                    </svg>

                    @if($filters['search'] !== '')
                        <a href="{{ route('creator.frames.index', request()->except('search', 'page')) }}" class="absolute right-3 top-1/2 -translate-y-1/2 w-5 h-5 rounded-full bg-neutral-200 hover:bg-black hover:text-white flex items-center justify-center text-xs font-bold transition" title="Hapus pencarian">
                            &times;
                        </a>
                    @endif
                </div>

                <div class="grid grid-cols-1 sm:grid-cols-2 xl:grid-cols-3 gap-3 xl:w-[610px]">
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

                    <select 
                        name="ratio" 
                        class="h-11 w-full px-3 text-xs sm:text-sm font-sans bg-white border border-black rounded-[14px] outline-none focus:ring-1 focus:ring-black transition"
                        aria-label="Filter rasio"
                    >
                        <option value="">Semua Rasio</option>
                        <option value="2:3" @selected($filters['ratio'] === '2:3')>2:3 (Standar 4R)</option>
                        <option value="1:3" @selected($filters['ratio'] === '1:3')>1:3 (Strip Vertikal)</option>
                        <option value="1:1" @selected($filters['ratio'] === '1:1')>1:1 (Square)</option>
                        <option value="16:9" @selected($filters['ratio'] === '16:9')>16:9 (Landscape)</option>
                    </select>
                </div>

                <div class="flex items-stretch gap-2">
                    <x-button size="sm" type="submit" class="h-11 px-5 text-xs font-medium justify-center">
                        Cari Frame
                    </x-button>

                    @if($hasActiveFilters)
                        <x-button variant="secondary" size="sm" href="{{ route('creator.frames.index') }}" class="h-11 px-4 text-xs justify-center text-neutral-600 hover:text-black">
                            Reset Filter
                        </x-button>
                    @endif
                </div>
            </div>

            <p class="font-mono text-[10px] text-neutral-500">
                Filter creator dapat dibatasi ke pembuat awal atau pengguna yang terakhir mengubah frame.
            </p>
        </form>

        <!-- Toolbar: Filter Harga & Aksi Utama -->
        <div class="pt-3 border-t border-neutral-200 flex flex-col md:flex-row justify-between items-start md:items-center gap-4">
            <div class="flex items-center gap-2 flex-wrap text-xs">
                <span class="font-mono text-neutral-500 uppercase font-semibold mr-1">Harga:</span>

                @php
                    $typeOptions = [
                        '' => 'Semua Frame ('.$totalFrames.')',
                        'free' => 'Gratis ('.($freeFramesCount ?? 0).')',
                        'premium' => 'Premium ('.($premiumFramesCount ?? 0).')',
                    ];
                @endphp

                @foreach($typeOptions as $typeValue => $typeLabel)
                    @php
                        $isActive = $filters['type'] === $typeValue;
                        $query = request()->except('type', 'page');
                        if ($typeValue !== '') {
                            $query['type'] = $typeValue;
                        }
                    @endphp
                    <a 
                        href="{{ route('creator.frames.index', $query) }}"
                        class="px-2.5 py-1 text-[11px] font-mono border rounded-full transition {{ $isActive ? 'border-black bg-black text-white font-bold shadow-[1px_1px_0px_#000]' : 'border-neutral-300 bg-white text-neutral-700 hover:border-black hover:text-black' }}"
                    >
                        {{ $typeLabel }}
                    </a>
                @endforeach
            </div>

            <div class="flex items-center gap-4 w-full md:w-auto justify-between md:justify-end">
                <div class="text-xs font-mono text-neutral-500 hidden md:flex items-center gap-2">
                    <span>URUTAN:</span>
                    <span class="text-black font-medium">Terbaru Diunggah</span>
                </div>
                <x-button size="sm" href="{{ route('creator.frames.select-ratio') }}">
                    <svg class="w-3.5 h-3.5 mr-1.5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                        <line x1="12" y1="5" x2="12" y2="19"></line>
                        <line x1="5" y1="12" x2="19" y2="12"></line>
                    </svg>
                    <span>+ Desain Frame Baru</span>
                </x-button>
            </div>
        </div>
    </div>

    <!-- List Frame Cards -->
    @if ($frames->isEmpty())
        <div class="border border-black bg-white p-12 sm:p-16 text-center flex flex-col items-center justify-center">
            <div class="w-14 h-14 rounded-full border border-black bg-neutral-50 flex items-center justify-center mb-4">
                <svg class="w-7 h-7 text-neutral-600" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.5">
                    <rect x="3" y="3" width="18" height="18" rx="2" ry="2"></rect>
                    <circle cx="8.5" cy="8.5" r="1.5"></circle>
                    <polyline points="21 15 16 10 5 21"></polyline>
                </svg>
            </div>

            @if ($hasActiveFilters)
                <h3 class="font-medium text-lg text-black mb-1">Tidak Ada Frame yang Sesuai</h3>
                <p class="text-xs sm:text-sm text-neutral-500 font-light max-w-md mb-6 leading-relaxed">
                    Tidak ada frame yang cocok dengan kata kunci, creator, rasio, atau harga yang Anda pilih. Coba ubah kombinasi filter atau reset untuk melihat seluruh frame yang dapat Anda kelola.
                </p>
                <x-button variant="secondary" href="{{ route('creator.frames.index') }}">
                    Reset Semua Filter
                </x-button>
            @else
                <h3 class="font-medium text-lg text-black mb-1">Belum Ada Desain Frame</h3>
                <p class="text-xs sm:text-sm text-neutral-500 font-light max-w-md mb-6 leading-relaxed">
                    Mulai rancang frame photobooth pertama Anda dengan mengunggah gambar transparan (.PNG) dan mengatur letak slot foto secara presisi.
                </p>
                <x-button href="{{ route('creator.frames.select-ratio') }}">
                    + Buat Desain Frame Pertama
                </x-button>
            @endif
        </div>
    @else
        <div id="creatorFramesGrid" class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-6">
            @include('creator.frames.partials.cards', ['frames' => $frames])
        </div>

        <div id="creatorScrollLoader" class="hidden pt-6 flex justify-center" aria-live="polite" aria-busy="true">
            <div class="inline-flex items-center gap-3 px-5 py-2.5 border border-black bg-black text-white shadow-[3px_3px_0px_#3cd9b3] font-mono text-xs tracking-wide">
                <span class="w-4 h-4 rounded-full border-2 border-[#3cd9b3] border-t-transparent animate-spin"></span>
                <span class="font-bold uppercase">Memuat Frame Studio...</span>
            </div>
        </div>

        <div id="creatorScrollError" class="hidden pt-6 text-center">
            <button type="button" onclick="loadMoreCreatorFrames()" class="px-4 py-2 border border-black bg-rose-50 text-rose-900 font-mono text-xs font-bold hover:bg-black hover:text-white transition cursor-pointer">
                Gagal memuat. Coba Lagi
            </button>
        </div>

        <div
            id="creatorScrollSentinel"
            class="h-4"
            data-next-url="{{ $frames->nextPageUrl() }}"
            data-has-more="{{ $frames->hasMorePages() ? '1' : '0' }}"
        ></div>

        <div id="creatorScrollEnd" class="{{ $frames->hasMorePages() ? 'hidden' : '' }} mt-6 pt-4 border-t border-neutral-200 flex items-center justify-center gap-3">
            <span class="inline-flex items-center gap-2 px-4 py-1.5 border border-black bg-[#cdffea] text-black font-mono text-xs font-bold">
                Semua {{ $frames->total() }} frame studio telah ditampilkan
            </span>
        </div>

        <noscript>
            <div class="mt-8 pt-4 border-t border-neutral-200">
                {{ $frames->links() }}
            </div>
        </noscript>
    @endif
</div>

<script>
    let isCreatorLoadingMore = false;
    const creatorSentinel = document.getElementById('creatorScrollSentinel');
    const creatorGrid = document.getElementById('creatorFramesGrid');
    const creatorLoader = document.getElementById('creatorScrollLoader');
    const creatorEnd = document.getElementById('creatorScrollEnd');
    const creatorError = document.getElementById('creatorScrollError');

    async function loadMoreCreatorFrames() {
        if (!creatorSentinel || !creatorGrid || isCreatorLoadingMore) return;
        const hasMore = creatorSentinel.getAttribute('data-has-more') === '1';
        const nextUrl = creatorSentinel.getAttribute('data-next-url');
        if (!hasMore || !nextUrl) return;

        isCreatorLoadingMore = true;
        if (creatorError) creatorError.classList.add('hidden');
        if (creatorLoader) creatorLoader.classList.remove('hidden');

        try {
            const url = new URL(nextUrl, window.location.origin);
            url.searchParams.set('scroll', '1');
            const res = await fetch(url.toString(), {
                headers: { 'X-Requested-With': 'XMLHttpRequest', 'Accept': 'application/json' }
            });
            if (!res.ok) throw new Error('HTTP ' + res.status);
            const data = await res.json();
            if (data.html) creatorGrid.insertAdjacentHTML('beforeend', data.html);
            creatorSentinel.setAttribute('data-has-more', data.has_more ? '1' : '0');
            creatorSentinel.setAttribute('data-next-url', data.next_page_url || '');
            if (!data.has_more && creatorEnd) creatorEnd.classList.remove('hidden');
        } catch (e) {
            if (creatorError) creatorError.classList.remove('hidden');
        } finally {
            if (creatorLoader) creatorLoader.classList.add('hidden');
            isCreatorLoadingMore = false;
            requestAnimationFrame(checkCreatorScrollNearSentinel);
        }
    }

    function checkCreatorScrollNearSentinel() {
        if (!creatorSentinel || isCreatorLoadingMore) return;
        if (creatorSentinel.getAttribute('data-has-more') !== '1') return;
        const rect = creatorSentinel.getBoundingClientRect();
        if (rect.top <= window.innerHeight + 360) {
            loadMoreCreatorFrames();
        }
    }

    if (creatorSentinel) {
        if ('IntersectionObserver' in window) {
            new IntersectionObserver((entries) => {
                entries.forEach((entry) => {
                    if (entry.isIntersecting) loadMoreCreatorFrames();
                });
            }, { rootMargin: '360px 0px' }).observe(creatorSentinel);
        }

        let creatorScrollTicking = false;
        window.addEventListener('scroll', () => {
            if (!creatorScrollTicking) {
                creatorScrollTicking = true;
                requestAnimationFrame(() => {
                    creatorScrollTicking = false;
                    checkCreatorScrollNearSentinel();
                });
            }
        }, { passive: true });
    }
</script>
@endsection
