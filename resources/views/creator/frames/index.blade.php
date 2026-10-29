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
            <x-button size="sm" type="button">
                Semua Frame ({{ $totalFrames }})
            </x-button>
            <x-button variant="secondary" size="sm" class="text-neutral-600 hover:text-black" type="button">
                Gratis
            </x-button>
            <x-button variant="secondary" size="sm" class="text-neutral-600 hover:text-black" type="button">
                Premium
            </x-button>
        </div>

        <div class="flex items-center gap-4 w-full sm:w-auto justify-between sm:justify-end">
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
            <h3 class="font-medium text-lg text-black mb-1">Belum Ada Desain Frame</h3>
            <p class="text-xs sm:text-sm text-neutral-500 font-light max-w-md mb-6 leading-relaxed">
                Mulai rancang frame photobooth pertama Anda dengan mengunggah gambar transparan (.PNG) dan mengatur letak slot foto secara presisi.
            </p>
            <x-button href="{{ route('creator.frames.select-ratio') }}">
                + Buat Desain Frame Pertama
            </x-button>
        </div>
    @else
        <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-6">
            @foreach ($frames as $frame)
                <div class="border border-black bg-white rounded-none flex flex-col justify-between overflow-hidden transition-colors hover:bg-neutral-50/50">
                    <div>
                        <!-- Preview Canvas Thumbnail with Transparency Pattern -->
                        <div class="relative bg-neutral-100 p-6 border-b border-black flex items-center justify-center min-h-[260px] overflow-hidden" style="background-image: radial-gradient(#d4d4d4 1px, transparent 1px); background-size: 14px 14px;">
                            <img 
                                src="{{ $frame->overlay_url }}" 
                                alt="{{ $frame->title }}" 
                                class="max-h-[210px] w-auto object-contain border border-black bg-white"
                                onerror="this.src='{{ asset('storage/frames/seframe-duo-strip.png') }}'"
                            />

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
                                <span class="text-teal-700 font-medium">SIAP PAKAI</span>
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
