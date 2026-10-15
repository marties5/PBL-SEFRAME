@props([
    'title' => null,
    'subtitle' => null,
    'badge' => null,
    'hoverable' => false,
])

<div {{ $attributes->merge(['class' => 'bg-white border border-black rounded-none flex flex-col']) }}>
    @if ($title || isset($header) || isset($actions) || $badge)
        <div class="px-6 py-4 border-b border-black flex items-center justify-between gap-4">
            <div>
                @if (isset($header))
                    {{ $header }}
                @else
                    <div class="flex items-center gap-2.5">
                        <h3 class="font-medium text-black text-base tracking-tight font-sans">{{ $title }}</h3>
                        @if ($badge)
                            <span class="inline-flex items-center px-2 py-0.5 text-[10px] font-mono uppercase tracking-wider rounded-full border border-black bg-neutral-100">
                                {{ $badge }}
                            </span>
                        @endif
                    </div>
                    @if ($subtitle)
                        <p class="text-xs text-neutral-500 font-sans mt-0.5 font-light">{{ $subtitle }}</p>
                    @endif
                @endif
            </div>

            @if (isset($actions))
                <div class="flex items-center gap-2 flex-shrink-0">
                    {{ $actions }}
                </div>
            @endif
        </div>
    @endif

    <div class="p-6 flex-grow">
        {{ $slot }}
    </div>

    @if (isset($footer))
        <div class="px-6 py-3.5 bg-neutral-50 border-t border-black font-mono text-xs text-neutral-600">
            {{ $footer }}
        </div>
    @endif
</div>
