@props([
    'title',
    'value',
    'subtext' => null,
    'badge' => null,
    'badgeType' => 'mint', // 'mint', 'mono', 'danger'
    'footer' => null,
])

<div {{ $attributes->merge(['class' => 'bg-white border border-black rounded-none p-6 sm:p-7 flex flex-col justify-between transition-colors duration-150 hover:bg-[#fafafa]']) }}>
    <div class="flex items-start justify-between gap-3">
        <span class="font-mono text-[11px] text-neutral-500 uppercase tracking-widest font-semibold">
            {{ $title }}
        </span>
        @if ($badge)
            <x-badge :variant="$badgeType">{{ $badge }}</x-badge>
        @endif
    </div>

    <div class="my-5">
        <div class="text-3xl font-medium tracking-tight text-black font-sans leading-tight">
            {{ $value }}
        </div>
        @if ($subtext)
            <div class="text-xs text-neutral-500 font-sans font-light mt-2.5">
                {{ $subtext }}
            </div>
        @endif
    </div>

    @if ($footer || $slot->isNotEmpty())
        <div class="pt-3.5 border-t border-neutral-100 font-mono text-[11px] text-neutral-500 flex items-center justify-between">
            @if ($footer)
                <span>{{ $footer }}</span>
            @else
                {{ $slot }}
            @endif
        </div>
    @endif
</div>
