@props([
    'action' => 'view', // 'view', 'read', 'create', 'update', 'delete', or custom
    'allowed' => true,
    'label' => null,
])

@php
    $actionLabels = [
        'view' => 'Can View',
        'read' => 'Can Read',
        'create' => 'Can Create',
        'update' => 'Can Update',
        'delete' => 'Can Delete',
    ];

    $displayLabel = $label ?? ($actionLabels[$action] ?? 'Can ' . ucfirst($action));

    $colorClasses = match (true) {
        !$allowed => 'bg-neutral-100 text-neutral-400 border-neutral-300 line-through opacity-70',
        $action === 'delete' => 'bg-rose-50 text-rose-700 border-rose-300',
        $action === 'update' => 'bg-amber-50 text-amber-800 border-amber-300',
        $action === 'create' => 'bg-emerald-50 text-emerald-800 border-emerald-300',
        default => 'bg-[#f0fdf9] text-teal-800 border-[#3cd9b3]',
    };
@endphp

<span {{ $attributes->merge(['class' => "inline-flex items-center gap-1.5 px-2.5 py-0.5 rounded-full text-[10px] font-mono uppercase tracking-wider border font-medium {$colorClasses}"]) }}>
    @if ($allowed)
        <span class="w-1.5 h-1.5 rounded-full {{ $action === 'delete' ? 'bg-rose-500' : ($action === 'update' ? 'bg-amber-500' : 'bg-[#3cd9b3]') }}"></span>
    @else
        <span class="w-1.5 h-1.5 rounded-full bg-neutral-300"></span>
    @endif
    <span>{{ $displayLabel }}</span>
</span>
