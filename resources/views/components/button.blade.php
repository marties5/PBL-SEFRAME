@props([
    'variant' => 'primary', // 'primary', 'secondary', 'danger', 'ghost'
    'size' => 'md',        // 'sm', 'md', 'lg'
    'type' => 'button',
    'href' => null,
])

@php
    $baseClasses = 'inline-flex items-center justify-center font-medium font-sans border rounded-full transition-all duration-150 cursor-pointer no-underline select-none disabled:opacity-50 disabled:cursor-not-allowed whitespace-nowrap';

    $sizeClasses = match ($size) {
        'sm' => 'h-8 px-3 text-xs gap-1.5',
        'lg' => 'h-12 px-6 text-base gap-2.5',
        default => 'h-10 px-4 text-sm gap-2',
    };

    $variantClasses = match ($variant) {
        'secondary' => 'bg-white text-black border-black hover:bg-black hover:text-white active:bg-neutral-900',
        'danger' => 'bg-rose-600 text-white border-rose-600 hover:bg-rose-700 active:bg-rose-800',
        'ghost' => 'bg-transparent text-black border-transparent hover:bg-neutral-100 active:bg-neutral-200',
        default => 'bg-black text-white border-black hover:bg-neutral-800 active:bg-neutral-900',
    };

    $classes = "{$baseClasses} {$sizeClasses} {$variantClasses}";
@endphp

@if ($href)
    <a href="{{ $href }}" {{ $attributes->merge(['class' => $classes]) }}>
        {{ $slot }}
    </a>
@else
    <button type="{{ $type }}" {{ $attributes->merge(['class' => $classes]) }}>
        {{ $slot }}
    </button>
@endif
