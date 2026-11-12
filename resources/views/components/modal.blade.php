@props([
    'name',
    'title' => null,
    'maxWidth' => '2xl', // 'sm', 'md', 'lg', 'xl', '2xl'
])

@php
    $maxWidthClass = match ($maxWidth) {
        'sm' => 'max-w-sm',
        'md' => 'max-w-md',
        'lg' => 'max-w-lg',
        'xl' => 'max-w-xl',
        default => 'max-w-2xl',
    };
@endphp

<div
    x-data="{ open: false }"
    x-on:open-modal.window="if ($event.detail === '{{ $name }}') open = true"
    x-on:close-modal.window="if ($event.detail === '{{ $name }}') open = false"
    x-on:keydown.escape.window="open = false"
    x-show="open"
    class="fixed inset-0 z-50 overflow-y-auto px-4 py-6 sm:px-0 flex items-center justify-center"
    style="display: none;"
>
    <!-- Backdrop -->
    <div
        x-show="open"
        x-transition:enter="ease-out duration-150"
        x-transition:enter-start="opacity-0"
        x-transition:enter-end="opacity-100"
        x-transition:leave="ease-in duration-100"
        x-transition:leave-start="opacity-100"
        x-transition:leave-end="opacity-0"
        class="fixed inset-0 bg-black/60 backdrop-blur-xs transition-opacity"
        @click="open = false"
    ></div>

    <!-- Modal Box (DESIGN.md: Crisp hairline border, flat zero-shadow) -->
    <div
        x-show="open"
        x-transition:enter="ease-out duration-150"
        x-transition:enter-start="opacity-0 scale-98"
        x-transition:enter-end="opacity-100 scale-100"
        x-transition:leave="ease-in duration-100"
        x-transition:leave-start="opacity-100 scale-100"
        x-transition:leave-end="opacity-0 scale-98"
        class="relative w-full {{ $maxWidthClass }} bg-white dark:bg-[#141416] border border-black dark:border-[#2e2e33] rounded-none z-10 my-8 overflow-hidden shadow-none"
    >
        @if ($title)
            <div class="px-6 py-4 border-b border-black dark:border-[#2e2e33] flex items-center justify-between">
                <h3 class="font-medium text-black dark:text-white text-base tracking-tight font-sans">
                    {{ $title }}
                </h3>
                <button
                    type="button"
                    @click="open = false"
                    class="text-neutral-500 hover:text-black dark:hover:text-white transition"
                    aria-label="Tutup Modal"
                >
                    <svg class="w-5 h-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                        <line x1="18" y1="6" x2="6" y2="18"></line>
                        <line x1="6" y1="6" x2="18" y2="18"></line>
                    </svg>
                </button>
            </div>
        @endif

        <div class="p-6">
            {{ $slot }}
        </div>
    </div>
</div>
