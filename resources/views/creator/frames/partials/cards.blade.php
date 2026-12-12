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
                        loading="lazy"
                        class="w-full h-full object-fill block pointer-events-none"
                        onerror="this.onerror=null;this.src='{{ asset('images/default-photo.jpg') }}'"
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
                        {{ $frame->description ?: 'Frame photobooth dengan '.$frame->slot_count.' slot penempatan foto WebRTC.' }}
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

            <x-button variant="secondary" size="sm" class="px-3" href="{{ route('creator.frames.edit', $frame) }}" title="Edit Frame & Rotasi Slot">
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
