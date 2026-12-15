@foreach ($frames as $loopIndex => $frame)
    @php
        $canvasWidth = max(1, (int) ($frame->layout_config['canvas']['width'] ?? 800));
        $canvasHeight = max(1, (int) ($frame->layout_config['canvas']['height'] ?? 1200));
        $isLandscapeCanvas = $canvasWidth > $canvasHeight;
        $rawSlots = $frame->layout_config['slots'] ?? [];
        $slotTotal = max(1, (int) ($frame->slot_count ?: count($rawSlots) ?: 2));

        $displaySlots = [];
        if (! empty($rawSlots)) {
            foreach ($rawSlots as $idx => $sItem) {
                $displaySlots[] = [
                    'order' => (int) ($sItem['order'] ?? ($idx + 1)),
                    'label' => $sItem['label'] ?? ('Kotak #'.($idx + 1)),
                    'x' => (float) ($sItem['x'] ?? 50),
                    'y' => (float) ($sItem['y'] ?? 80),
                    'width' => (float) ($sItem['width'] ?? ($canvasWidth - 100)),
                    'height' => (float) ($sItem['height'] ?? (($canvasHeight - 200) / $slotTotal)),
                    'rotation' => (float) ($sItem['rotation'] ?? 0),
                ];
            }
        } else {
            $padX = round($canvasWidth * 0.08);
            $padY = round($canvasHeight * 0.08);
            $gapY = round($canvasHeight * 0.04);
            $usableH = $canvasHeight - ($padY * 2) - ($gapY * max(0, $slotTotal - 1));
            $boxH = max(80, round($usableH / $slotTotal));
            $boxW = max(100, $canvasWidth - ($padX * 2));
            for ($s = 1; $s <= $slotTotal; $s++) {
                $displaySlots[] = [
                    'order' => $s,
                    'label' => 'Kotak #'.$s,
                    'x' => $padX,
                    'y' => $padY + (($s - 1) * ($boxH + $gapY)),
                    'width' => $boxW,
                    'height' => $boxH,
                    'rotation' => 0,
                ];
            }
        }

        $modalFramePayload = [
            'id' => $frame->id,
            'title' => $frame->title,
            'overlay_url' => $frame->overlay_url,
            'slot_text' => $slotTotal.' Kotak Foto ('.$frame->aspect_ratio.')',
            'creator_name' => $frame->creator->name ?? 'Studio Creator',
            'price_text' => $frame->isFree() ? 'Gratis' : ($frame->price_points.' Poin'),
            'unlock_cost' => max(1, (int) $frame->price_points),
            'canvas_width' => $canvasWidth,
            'canvas_height' => $canvasHeight,
            'slots' => $displaySlots,
        ];
    @endphp
    <div
        class="group border border-black bg-white flex flex-col justify-between transition-all duration-200 hover:-translate-y-1 hover:shadow-[5px_5px_0px_0px_rgba(0,0,0,1)] {{ ($isAppended ?? false) ? 'catalog-card-reveal' : '' }}"
        @if ($isAppended ?? false) style="animation-delay: {{ min($loopIndex * 45, 320) }}ms;" @endif
    >
        <div>
            <!-- Frame Preview Box with Floating Badges & Visual Photo Slot Boxes -->
            <div
                class="p-4 bg-neutral-100 border-b border-black flex items-center justify-center h-64 sm:h-72 overflow-hidden relative cursor-pointer"
                style="background-image: radial-gradient(#d4d4d4 1px, transparent 1px); background-size: 14px 14px;"
                onclick='selectFrameForSession(@json($modalFramePayload))'
                title="Klik untuk memilih frame ini"
            >
                <!-- Floating Top-Left: Creator Pill -->
                <div class="absolute top-3 left-3 z-20 flex items-center gap-1.5 px-2 py-1 bg-white/95 backdrop-blur-xs border border-black shadow-[1px_1px_0px_#000] text-[11px] font-medium text-black max-w-[170px]">
                    <div class="w-4 h-4 rounded-full border border-black bg-neutral-100 flex items-center justify-center font-bold text-[9px] shrink-0">
                        {{ strtoupper(substr($frame->creator->name ?? 'K', 0, 1)) }}
                    </div>
                    <span class="truncate">{{ $frame->creator->name ?? 'Studio Creator' }}</span>
                </div>

                <!-- Floating Top-Right: Price & Aspect Ratio -->
                <div class="absolute top-3 right-3 z-20 flex items-center gap-1">
                    <span class="px-1.5 py-0.5 text-[9px] font-mono border border-black bg-white text-black font-semibold shadow-[1px_1px_0px_#000]">
                        {{ $frame->aspect_ratio }}
                    </span>
                    @if ($frame->isFree())
                        <x-badge variant="mint" class="text-[9px]">GRATIS</x-badge>
                    @else
                        <span class="inline-flex items-center gap-0.5 px-2 py-0.5 rounded-full text-[9px] font-mono border border-black bg-amber-200 text-amber-950 font-bold shadow-[1px_1px_0px_#000]">
                            {{ $frame->price_points }} P
                        </span>
                    @endif
                </div>

                <!-- Cute Animated Floating Sparkles on Card Hover -->
                <span class="pointer-events-none absolute bottom-3 left-3 z-20 inline-flex items-center gap-1 opacity-80 group-hover:opacity-100 transition-opacity duration-300">
                    <svg class="w-4 h-4 text-amber-400 drop-shadow-[1px_1px_0px_#000] group-hover:animate-bounce" viewBox="0 0 24 24" fill="currentColor" stroke="#000" stroke-width="1.4">
                        <polygon points="12 2 14.8 9.2 22 12 14.8 14.8 12 22 9.2 14.8 2 12 9.2 9.2 12 2"/>
                    </svg>
                    <svg class="w-3 h-3 text-pink-400 drop-shadow-[1px_1px_0px_#000] group-hover:animate-pulse" viewBox="0 0 24 24" fill="currentColor" stroke="#000" stroke-width="1.4">
                        <path d="M12 21.35l-1.45-1.32C5.4 15.36 2 12.28 2 8.5 2 5.42 4.42 3 7.5 3c1.74 0 3.41.81 4.5 2.09C13.09 3.81 14.76 3 16.5 3 19.58 3 22 5.42 22 8.5c0 3.78-3.4 6.86-8.55 11.54L12 21.35z"/>
                    </svg>
                </span>

                <!-- Proportional Frame Canvas + Kotak Foto User Overlay -->
                <div
                    class="relative border border-black shadow-md bg-white overflow-hidden group-hover:scale-[1.04] group-hover:-rotate-1 transition-all duration-300 {{ $isLandscapeCanvas ? 'w-[84%] h-auto max-h-[82%]' : 'h-[84%] w-auto max-w-[82%]' }}"
                    style="aspect-ratio: {{ $canvasWidth }} / {{ $canvasHeight }};"
                >
                    <!-- Layer 1: Gambar Overlay Frame -->
                    <img
                        src="{{ $frame->overlay_url }}"
                        alt="{{ $frame->title }}"
                        loading="lazy"
                        class="w-full h-full object-fill block pointer-events-none"
                        onerror="this.onerror=null; this.src='{{ asset('images/default-photo.jpg') }}';"
                    />

                    <!-- Layer 2: Visual Kotak Foto / Lokasi Foto User pada Frame -->
                    <div class="absolute inset-0 pointer-events-none z-10">
                        @foreach ($displaySlots as $slotBox)
                            @php
                                $leftPct = round(($slotBox['x'] / $canvasWidth) * 100, 2);
                                $topPct = round(($slotBox['y'] / $canvasHeight) * 100, 2);
                                $widthPct = round(($slotBox['width'] / $canvasWidth) * 100, 2);
                                $heightPct = round(($slotBox['height'] / $canvasHeight) * 100, 2);
                            @endphp
                            <div
                                class="absolute border-2 border-dashed border-emerald-600 bg-emerald-500/20 flex flex-col items-center justify-center p-1 text-center overflow-hidden"
                                style="left: {{ $leftPct }}%; top: {{ $topPct }}%; width: {{ $widthPct }}%; height: {{ $heightPct }}%; transform: rotate({{ $slotBox['rotation'] }}deg); transform-origin: center center;"
                            >
                                <span class="px-1.5 py-0.5 bg-black/90 text-[#3cd9b3] font-mono font-bold text-[9px] leading-none border border-black shadow-[1px_1px_0px_#fff]">
                                    Kotak #{{ $slotBox['order'] }}
                                </span>
                                <span class="text-[8px] font-mono text-black font-semibold bg-white/90 px-1 mt-0.5 truncate max-w-full border border-black/20">
                                    Tempat Foto #{{ $slotBox['order'] }}
                                </span>
                            </div>
                        @endforeach
                    </div>
                </div>

                <!-- Floating Bottom-Right: Slot Count Badge -->
                <div class="absolute bottom-3 right-3 z-20">
                    <span class="bg-black text-white text-[10px] font-mono font-bold px-2 py-1 flex items-center gap-1 shadow-[2px_2px_0px_#ffffff]">
                        <svg class="w-3 h-3 text-[#3cd9b3]" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                            <path d="M23 19a2 2 0 0 1-2 2H3a2 2 0 0 1-2-2V8a2 2 0 0 1 2-2h4l2-3h6l2 3h4a2 2 0 0 1 2 2z"></path>
                            <circle cx="12" cy="13" r="4"></circle>
                        </svg>
                        <span>{{ $slotTotal }} KOTAK FOTO</span>
                    </span>
                </div>
            </div>

            <!-- Info Deskripsi Frame & Daftar Kotak Foto User -->
            <div class="p-4 space-y-2.5">
                <div>
                    <h3 class="font-sans font-medium text-base text-black tracking-tight group-hover:underline truncate" title="{{ $frame->title }}">
                        {{ $frame->title }}
                    </h3>
                    <p class="text-xs text-neutral-500 font-light line-clamp-1 leading-relaxed mt-0.5">
                        {{ $frame->description ?: 'Template desain bingkai photobooth dengan tata letak slot foto presisi.' }}
                    </p>
                </div>

                <!-- Daftar Kotak / Tempat Foto User pada Frame -->
                <div class="pt-2 border-t border-neutral-100 space-y-1.5">
                    <div class="flex items-center justify-between text-[10px] font-mono text-neutral-500">
                        <span class="uppercase font-semibold text-black">Tempat / Lokasi Foto User:</span>
                        <span>{{ $slotTotal }} Posisi</span>
                    </div>
                    <div class="flex items-center gap-1.5 flex-wrap">
                        @foreach ($displaySlots as $slotBox)
                            <span class="inline-flex items-center gap-1 px-2 py-0.5 text-[10px] font-mono font-semibold border border-black bg-[#cdffea]/60 text-black" title="{{ $slotBox['label'] }}">
                                <span class="w-1.5 h-1.5 rounded-full bg-emerald-600"></span>
                                <span>Kotak #{{ $slotBox['order'] }}</span>
                            </span>
                        @endforeach
                    </div>
                </div>
            </div>
        </div>

        <!-- Action Bar -->
        <div class="p-4 pt-0">
            <div class="pt-3 border-t border-neutral-100 flex items-center gap-2">
                <button
                    class="btn-secondary btn-sm h-10 px-3.5 text-xs gap-1.5 font-medium border-black cursor-pointer inline-flex items-center"
                    type="button"
                    data-frame-json="{{ json_encode($frame) }}"
                    onclick="handleDetailButtonClick(this)"
                    title="Lihat detail lengkap spesifikasi dan slot frame"
                >
                    <svg class="w-3.5 h-3.5 text-neutral-600" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                        <path d="M1 12s4-8 11-8 11 8 11 8-4 8-11 8-11-8-11-8z"></path>
                        <circle cx="12" cy="12" r="3"></circle>
                    </svg>
                    <span>Detail</span>
                </button>

                <button
                    type="button"
                    class="btn-primary btn-md flex-1 text-xs justify-center h-10 gap-1.5 font-medium inline-flex items-center cursor-pointer"
                    data-frame-json="{{ json_encode($frame) }}"
                    onclick="handleDetailButtonClick(this)"
                >
                    <span>Gunakan Frame Ini</span>
                    <svg class="w-3.5 h-3.5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                        <polyline points="9 18 15 12 9 6"></polyline>
                    </svg>
                </button>

                @if (auth()->check() && (auth()->user()->id === $frame->creator_id || auth()->user()->hasRole('superadmin')))
                    <x-button variant="secondary" size="sm" class="h-10 px-3 text-xs" href="{{ route('creator.frames.show', $frame) }}" title="Buka Bilik Pengujian Live Canvas">
                        Uji
                    </x-button>
                @endif
            </div>
        </div>
    </div>
@endforeach
