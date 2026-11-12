@props([
    'title',
    'value',
    'subtext' => null,
    'badge' => null,
    'badgeType' => 'mint', // 'mint', 'mono', 'danger'
    'footer' => null,
])

<div {{ $attributes->merge(['class' => 'bg-white dark:bg-[#141416] border border-black dark:border-[#2e2e33] rounded-none p-6 sm:p-7 flex flex-col justify-between transition-colors duration-150 hover:bg-[#fafafa] dark:hover:bg-[#18181b]']) }}>
    <div class="flex items-start justify-between gap-3">
        <span class="font-mono text-[11px] text-neutral-500 dark:text-neutral-400 uppercase tracking-widest font-semibold">
            {{ $title }}
        </span>
        @if ($badge)
            <x-badge :variant="$badgeType">{{ $badge }}</x-badge>
        @endif
    </div>

    <div class="my-5">
        <div class="text-3xl font-medium tracking-tight text-black dark:text-white font-sans leading-tight">
            {{ $value }}
        </div>
        @if ($subtext)
            <div class="text-xs text-neutral-500 dark:text-neutral-400 font-sans font-light mt-2.5">
                {{ $subtext }}
            </div>
        @endif
    </div>

    @if ($footer || $slot->isNotEmpty())
        <div class="pt-3.5 border-t border-neutral-100 dark:border-[#27272a] font-mono text-[11px] text-neutral-500 dark:text-neutral-400 flex items-center justify-between">
            @if ($footer)
                <span>{{ $footer }}</span>
            @else
                {{ $slot }}
            @endif
        </div>
    @endif
</div>
