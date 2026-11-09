@props([
    'title' => null,
    'subtitle' => null,
    'badge' => null,
    'hoverable' => false,
])

<div {{ $attributes->merge(['class' => 'bg-white dark:bg-[#141416] border border-black dark:border-[#2e2e33] rounded-none flex flex-col transition-colors duration-150']) }}>
    @if ($title || isset($header) || isset($actions) || $badge)
        <div class="px-6 py-4 border-b border-black dark:border-[#2e2e33] flex items-center justify-between gap-4">
            <div>
                @if (isset($header))
                    {{ $header }}
                @else
                    <div class="flex items-center gap-2.5">
                        <h3 class="font-medium text-black dark:text-white text-base tracking-tight font-sans">{{ $title }}</h3>
                        @if ($badge)
                            <x-badge>{{ $badge }}</x-badge>
                        @endif
                    </div>
                    @if ($subtitle)
                        <p class="text-xs text-neutral-500 dark:text-neutral-400 font-sans mt-0.5 font-light">{{ $subtitle }}</p>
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
        <div class="px-6 py-3.5 bg-neutral-50 dark:bg-[#18181b] border-t border-black dark:border-[#2e2e33] font-mono text-xs text-neutral-600 dark:text-neutral-400">
            {{ $footer }}
        </div>
    @endif
</div>
