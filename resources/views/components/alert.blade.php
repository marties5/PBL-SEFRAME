@props([
    'type' => 'success', // 'success', 'error', 'warning', 'info'
    'dismissible' => true,
])

@php
    $typeClasses = match ($type) {
        'error' => 'bg-rose-50 dark:bg-rose-950/40 border-rose-600 dark:border-rose-800 text-rose-900 dark:text-rose-200',
        'warning' => 'bg-amber-50 dark:bg-amber-950/40 border-amber-600 dark:border-amber-800 text-amber-900 dark:text-amber-200',
        'info' => 'bg-sky-50 dark:bg-sky-950/40 border-sky-600 dark:border-sky-800 text-sky-900 dark:text-sky-200',
        default => 'bg-[#f0fdf9] dark:bg-teal-950/40 border-[#3cd9b3] dark:border-teal-700 text-teal-950 dark:text-teal-200',
    };

    $icon = match ($type) {
        'error' => '<svg class="w-4 h-4 text-rose-600 dark:text-rose-400" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><circle cx="12" cy="12" r="10"/><line x1="15" y1="9" x2="9" y2="15"/><line x1="9" y1="9" x2="15" y2="15"/></svg>',
        'warning' => '<svg class="w-4 h-4 text-amber-600 dark:text-amber-400" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M10.29 3.86L1.82 18a2 2 0 0 0 1.71 3h16.94a2 2 0 0 0 1.71-3L13.71 3.86a2 2 0 0 0-3.42 0z"/><line x1="12" y1="9" x2="12" y2="13"/><line x1="12" y1="17" x2="12.01" y2="17"/></svg>',
        'info' => '<svg class="w-4 h-4 text-sky-600 dark:text-sky-400" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><circle cx="12" cy="12" r="10"/><line x1="12" y1="16" x2="12" y2="12"/><line x1="12" y1="8" x2="12.01" y2="8"/></svg>',
        default => '<svg class="w-4 h-4 text-[#0f766e] dark:text-[#3cd9b3]" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><polyline points="20 6 9 17 4 12"/></svg>',
    };
@endphp

<div
    x-data="{ show: true }"
    x-show="show"
    x-transition
    {{ $attributes->merge(['class' => "p-4 sm:p-5 border border-black dark:border-[#2e2e33] mb-6 flex items-start gap-3.5 rounded-none {$typeClasses}"]) }}
>
    <div class="flex-shrink-0 mt-0.5">
        {!! $icon !!}
    </div>

    <div class="flex-grow text-xs leading-relaxed font-sans font-medium">
        {{ $slot }}
    </div>

    @if ($dismissible)
        <button
            type="button"
            @click="show = false"
            class="flex-shrink-0 text-black dark:text-white hover:opacity-70 transition p-0.5"
            aria-label="Tutup"
        >
            <svg class="w-4 h-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                <line x1="18" y1="6" x2="6" y2="18"></line>
                <line x1="6" y1="6" x2="18" y2="18"></line>
            </svg>
        </button>
    @endif
</div>
