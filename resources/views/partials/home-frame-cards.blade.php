@foreach ($publicFrames as $dbFrame)
    <div class="bg-white border border-black p-6 flex flex-col justify-between hover:bg-neutral-50/50 transition duration-150">
        <div>
            <div class="bg-neutral-100 border border-neutral-300 h-44 mb-5 flex items-center justify-center p-3 overflow-hidden relative">
                <img
                    src="{{ $dbFrame->overlay_url }}"
                    alt="{{ $dbFrame->title }}"
                    loading="lazy"
                    class="max-h-36 w-auto object-contain border border-black bg-white"
                    onerror="this.onerror=null; this.src='{{ asset('images/default-photo.jpg') }}';"
                />
                <span class="absolute top-2 left-2 bg-white border border-black px-2 py-0.5 font-mono text-[10px]">
                    {{ $dbFrame->slot_count }} SLOT &bull; {{ $dbFrame->aspect_ratio }}
                </span>
            </div>
            <div class="flex items-center justify-between gap-2 mb-2">
                <h3 class="font-sans font-medium text-lg text-black line-clamp-1">{{ $dbFrame->title }}</h3>
                @if ($dbFrame->isFree())
                    <span class="text-xs px-2.5 py-0.5 rounded-full bg-emerald-50 border border-mint-teal/50 text-teal-800 font-medium">Gratis</span>
                @else
                    <span class="text-xs px-2.5 py-0.5 rounded-full bg-amber-50 border border-amber-400 text-amber-800 font-mono font-medium">{{ $dbFrame->price_points }} Token</span>
                @endif
            </div>
            <p class="text-xs font-light text-neutral-600 leading-relaxed line-clamp-2">
                {{ $dbFrame->description ?: 'Bingkai photobooth karya '.($dbFrame->creator?->name ?? 'Kreator SEFRAME').' dengan '.$dbFrame->slot_count.' slot foto sinkron.' }}
            </p>
        </div>
        <div class="mt-6 pt-3 border-t border-neutral-200 flex items-center justify-between text-xs">
            <span class="font-mono text-[10px] uppercase text-neutral-500">KARYA: {{ strtoupper($dbFrame->creator?->name ?? 'CREATOR') }}</span>
            @auth
                <a href="{{ route('frames.index') }}" class="font-medium text-black hover:underline">Pakai Bingkai &rarr;</a>
            @else
                <a href="{{ route('login') }}" class="font-medium text-black hover:underline">Login &amp; Pakai &rarr;</a>
            @endauth
        </div>
    </div>
@endforeach
