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
    <div class="border border-black bg-white p-4 sm:p-5 flex flex-col sm:flex-row justify-between items-start sm:items-center gap-4">
        <div class="flex items-center gap-2 flex-wrap text-xs">
            <span class="font-mono text-neutral-500 uppercase font-semibold mr-1">Filter:</span>
            <x-button :variant="($filterType ?? 'all') === 'all' ? 'primary' : 'secondary'" size="sm" href="{{ route('creator.frames.index') }}">
                Semua Frame ({{ $totalFrames }})
            </x-button>
            <x-button :variant="($filterType ?? 'all') === 'free' ? 'primary' : 'secondary'" size="sm" class="text-neutral-600 hover:text-black" href="{{ route('creator.frames.index', ['type' => 'free']) }}">
                Gratis ({{ $freeFramesCount ?? 0 }})
            </x-button>
            <x-button :variant="($filterType ?? 'all') === 'premium' ? 'primary' : 'secondary'" size="sm" class="text-neutral-600 hover:text-black" href="{{ route('creator.frames.index', ['type' => 'premium']) }}">
                Premium ({{ $premiumFramesCount ?? 0 }})
            </x-button>
        </div>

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
                        '' => 'Semua Frame',
                        'free' => 'Gratis',
                        'premium' => 'Premium',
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
        <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-6">
            @foreach ($frames as $frame)
                @php
                    $cWidth = max(1, (int) ($frame->layout_config['canvas']['width'] ?? 800));
                    $cHeight = max(1, (int) ($frame->layout_config['canvas']['height'] ?? 1200));
                    $isLandscape = $cWidth > $cHeight;
                    $rawCreatorSlots = $frame->layout_config['slots'] ?? [];
                @endphp
                <div class="border border-black bg-white rounded-none flex flex-col justify-between overflow-hidden transition-colors hover:bg-neutral-50/50">
                    <div>
                        <!-- Preview Canvas Thumbnail with Transparency Pattern & Slot Boxes -->
                        <div class="relative bg-neutral-100 p-6 border-b border-black flex items-center justify-center min-h-[260px] overflow-hidden" style="background-image: radial-gradient(#d4d4d4 1px, transparent 1px); background-size: 14px 14px;">
                            <div 
                                class="relative border border-black bg-white overflow-hidden shadow-xs {{ $isLandscape ? 'w-[220px] h-auto' : 'h-[210px] w-auto' }}"
                                style="aspect-ratio: {{ $cWidth }} / {{ $cHeight }};"
                            >
                                <img 
                                    src="{{ $frame->overlay_url }}" 
                                    alt="{{ $frame->title }}" 
                                    class="w-full h-full object-fill block pointer-events-none"
                                    onerror="this.src='{{ asset('storage/frames/seframe-duo-strip.png') }}'"
                                />
                                <div class="absolute inset-0 pointer-events-none z-10">
                                    @foreach ($rawCreatorSlots as $idx => $slotBox)
                                        @php
                                            $sOrder = (int) ($slotBox['order'] ?? ($idx + 1));
                                            $lPct = round(((float) ($slotBox['x'] ?? 0) / $cWidth) * 100, 2);
                                            $tPct = round(((float) ($slotBox['y'] ?? 0) / $cHeight) * 100, 2);
                                            $wPct = round(((float) ($slotBox['width'] ?? ($cWidth * 0.8)) / $cWidth) * 100, 2);
                                            $hPct = round(((float) ($slotBox['height'] ?? ($cHeight * 0.35)) / $cHeight) * 100, 2);
                                            $rot = (float) ($slotBox['rotation'] ?? 0);
                                        @endphp
                                        <div 
                                            class="absolute border-2 border-dashed border-emerald-600 bg-emerald-500/20 flex flex-col items-center justify-center p-0.5 text-center overflow-hidden"
                                            style="left: {{ $lPct }}%; top: {{ $tPct }}%; width: {{ $wPct }}%; height: {{ $hPct }}%; transform: rotate({{ $rot }}deg); transform-origin: center center;"
                                        >
                                            <span class="px-1 py-0.5 bg-black/90 text-[#3cd9b3] font-mono font-bold text-[8px] leading-none border border-black">
                                                Kotak #{{ $sOrder }}
                                            </span>
                                        </div>
                                    @endforeach
                                </div>
                            </div>

                            <!-- Badges -->
                            <div class="absolute top-3 left-3 flex flex-col gap-1.5">
                                <x-badge class="bg-white">
                                    {{ $frame->slot_count }} FOTO SLOT
                                </x-badge>
                                <x-badge class="bg-white">
                                    RASIO {{ $frame->aspect_ratio }}
                                </x-badge>
                            </div>

                            <div class="absolute top-3 right-3">
                                @if ($frame->isFree())
                                    <x-badge variant="mint">GRATIS</x-badge>
                                @else
                                    <span class="inline-flex items-center gap-1 px-2.5 py-0.5 rounded-full text-[10px] font-mono uppercase tracking-wider border border-amber-400 bg-amber-50 text-amber-800 font-semibold">
                                        {{ $frame->price_points }} POIN
                                    </span>
                                @endif
                            </div>
                        </div>

                        <!-- Card Body -->
                        <div class="p-6 flex flex-col justify-between">
                            <div class="min-h-[4rem]">
                                <h3 class="font-medium text-base text-black font-sans leading-snug mb-1 line-clamp-1">
                                    {{ $frame->title }}
                                </h3>
                                <p class="text-xs text-neutral-500 font-sans font-light line-clamp-2 leading-relaxed">
                                    {{ $frame->description ?: 'Frame photobooth dengan ' . $frame->slot_count . ' slot penempatan foto WebRTC.' }}
                                </p>
                            </div>

                            <div class="pt-3 border-t border-neutral-100 text-[11px] font-mono text-neutral-400 flex items-center justify-between">
                                <span>DIMENSI: {{ $frame->layout_config['canvas']['width'] ?? 800 }}x{{ $frame->layout_config['canvas']['height'] ?? 1200 }}px</span>
                                <span class="text-teal-700 font-medium">{{ $frame->sessions_count ?? 0 }} SESI DIPAKAI</span>
                            </div>

                            <div class="pt-2 mt-2 border-t border-neutral-100 text-[10px] font-mono text-neutral-400 flex flex-col gap-1">
                                <span class="truncate">CREATOR: {{ $frame->creator?->name ?? 'Studio Creator' }}</span>
                                <div class="flex items-center justify-between gap-2">
                                    <span class="truncate">DIPERBARUI: {{ $frame->updater?->name ?? $frame->creator?->name ?? 'Studio Creator' }}</span>
                                    <span class="whitespace-nowrap">{{ $frame->updated_at?->format('d M Y') }}</span>
                                </div>
                            </div>
                        </div>
                    </div>

                    <!-- Action Bar -->
                    <div class="px-6 py-4 border-t border-neutral-200 bg-neutral-50/50 flex items-center justify-between gap-2">
                        <x-button size="sm" class="flex-1 text-center justify-center gap-1.5" href="{{ route('creator.frames.show', $frame) }}">
                            <svg class="w-3.5 h-3.5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                                <polygon points="5 3 19 12 5 21 5 3"></polygon>
                            </svg>
                            <span>Uji Compositor</span>
                        </x-button>

                        <x-button variant="secondary" size="sm" class="px-3" href="{{ route('creator.frames.edit', $frame) }}" title="Edit Frame &amp; Rotasi Slot">
                            <svg class="w-3.5 h-3.5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                                <path d="M12 20h9"></path>
                                <path d="M16.5 3.5a2.121 2.121 0 0 1 3 3L7 19l-4 1 1-4L16.5 3.5z"></path>
                            </svg>
                            <span class="hidden sm:inline">Edit</span>
                        </x-button>

                        <form method="POST" action="{{ route('creator.frames.destroy', $frame) }}" data-confirm="Apakah Anda yakin ingin menghapus frame '{{ addslashes($frame->title) }}'? Tindakan ini tidak dapat dibatalkan." data-confirm-title="Hapus Frame" data-confirm-danger="true" data-confirm-button="Ya, Hapus Frame">
                            @csrf
                            @method('DELETE')
                            <button type="submit" class="w-8 h-8 rounded-full border border-neutral-300 flex items-center justify-center text-neutral-400 hover:text-rose-600 hover:border-rose-400 transition" title="Hapus Frame">
                                <svg class="w-4 h-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                                    <polyline points="3 6 5 6 21 6"></polyline>
                                    <path d="M19 6v14a2 2 0 0 1-2 2H7a2 2 0 0 1-2-2V6m3 0V4a2 2 0 0 1 2-2h4a2 2 0 0 1 2 2v2"></path>
                                </svg>
                            </button>
                        </form>
                    </div>
                </div>
            @endforeach
        </div>

        <div class="mt-8 pt-4 border-t border-neutral-200">
            {{ $frames->links() }}
        </div>
    @endif
</div>
@endsection
