@foreach ($publicFrames as $dbFrame)
    @php
        $frameActionUrl = auth()->check() ? route('frames.index') : route('login');
    @endphp
    <div class="shrink-0 w-[78vw] sm:w-[300px] snap-start md:w-auto md:shrink group bg-white border border-black p-4 sm:p-5 flex flex-col justify-between transition-all duration-200 hover:-translate-y-1 hover:shadow-[5px_5px_0px_#000]">
        <div>
            <a
                href="{{ $frameActionUrl }}"
                class="bg-neutral-100 border border-black h-56 mb-4 flex items-center justify-center p-3 overflow-hidden relative block"
                style="background-image: radial-gradient(#d4d4d4 1px, transparent 1px); background-size: 14px 14px;"
                title="Mulai sesi foto dengan frame {{ $dbFrame->title }}"
            >
                <img
                    src="{{ $dbFrame->overlay_url }}"
                    alt="{{ $dbFrame->title }}"
                    loading="lazy"
                    class="max-h-48 w-auto object-contain border border-black bg-white shadow-xs group-hover:scale-[1.04] transition-transform duration-200"
                    onerror="this.onerror=null; this.src='{{ asset('images/default-photo.jpg') }}';"
                />
                <span class="absolute top-2 left-2 bg-white/95 border border-black px-2 py-0.5 font-mono text-[10px] font-bold text-black shadow-[1px_1px_0px_#000]">
                    {{ $dbFrame->slot_count }} KOTAK &bull; {{ $dbFrame->aspect_ratio }}
                </span>
                <span class="absolute bottom-2 right-2 bg-black/90 text-[#3cd9b3] px-2 py-0.5 font-mono text-[9px] font-bold">
                    SIAP PAKAI
                </span>
            </a>
            <div class="mb-1.5">
                <h3 class="font-sans font-medium text-base sm:text-lg text-black line-clamp-1" title="{{ $dbFrame->title }}">{{ $dbFrame->title }}</h3>
            </div>
            <p class="text-xs font-light text-neutral-600 leading-relaxed line-clamp-2">
                {{ $dbFrame->description ?: 'Bingkai photobooth karya '.($dbFrame->creator?->name ?? 'Kreator SEFRAME').' dengan '.$dbFrame->slot_count.' slot foto sinkron.' }}
            </p>
        </div>

        <div class="mt-4 pt-3 border-t border-neutral-200 flex flex-col gap-2.5">
            <div class="flex items-center justify-between text-[10px] font-mono text-neutral-500">
                <span class="uppercase truncate">KARYA: {{ strtoupper($dbFrame->creator?->name ?? 'CREATOR') }}</span>
                <span class="text-emerald-700 font-semibold shrink-0">{{ $dbFrame->slot_count }} Kamera</span>
            </div>
            <a
                href="{{ $frameActionUrl }}"
                class="w-full py-2.5 px-4 border border-black bg-black group-hover:bg-emerald-600 text-white text-xs font-semibold flex items-center justify-center gap-1.5 transition-colors"
            >
                <span>Mulai Sesi dengan Frame Ini</span>
                <span>&rarr;</span>
            </a>
        </div>
    </div>
@endforeach
