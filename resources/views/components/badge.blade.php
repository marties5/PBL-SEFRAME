@props([
    'variant' => 'mono', // 'mint', 'mono', 'danger', 'warning', 'dark'
])

<span {{ $attributes->merge(['class' => "badge-{$variant}"]) }}>
    {{ $slot }}
</span>
