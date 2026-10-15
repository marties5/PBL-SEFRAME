@props([
    'variant' => 'mono', // 'mint', 'mono', 'danger', 'warning', 'dark'
])

@php
    $classes = match ($variant) {
        'mint' => 'badge-mint',
        'danger' => 'inline-flex items-center gap-1.5 px-2.5 py-0.5 rounded-full text-[11px] font-medium bg-rose-50 text-rose-700 border border-rose-300',
        'warning' => 'inline-flex items-center gap-1.5 px-2.5 py-0.5 rounded-full text-[11px] font-medium bg-amber-50 text-amber-700 border border-amber-300',
        'dark' => 'inline-flex items-center gap-1.5 px-2.5 py-0.5 rounded-full text-[11px] font-medium bg-black text-white border border-black',
        default => 'badge-mono',
    };
@endphp

<span {{ $attributes->merge(['class' => $classes]) }}>
    {{ $slot }}
</span>
