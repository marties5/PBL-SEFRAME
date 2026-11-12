@props([
    'name',
    'id' => null,
    'value' => '1',
    'checked' => false,
    'label' => null,
    'description' => null,
    'disabled' => false,
])

@php
    $inputId = $id ?? ($name . '_' . md5((string)$value));
@endphp

<label for="{{ $inputId }}" class="inline-flex items-start gap-2.5 cursor-pointer select-none group {{ $disabled ? 'opacity-50 cursor-not-allowed' : '' }}">
    <div class="relative flex items-center mt-0.5">
        <input
            type="checkbox"
            id="{{ $inputId }}"
            name="{{ $name }}"
            value="{{ $value }}"
            {{ $checked ? 'checked' : '' }}
            {{ $disabled ? 'disabled' : '' }}
            {{ $attributes->merge([
                'class' => 'peer sr-only'
            ]) }}
        />
        <div class="w-4 h-4 border border-black dark:border-neutral-500 bg-white dark:bg-[#18181b] peer-checked:bg-black dark:peer-checked:bg-white peer-checked:border-black dark:peer-checked:border-white peer-focus:ring-1 peer-focus:ring-black dark:peer-focus:ring-white transition flex items-center justify-center">
            <svg class="w-3 h-3 text-white dark:text-black hidden peer-checked:block" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="3">
                <polyline points="20 6 9 17 4 12"></polyline>
            </svg>
        </div>
    </div>

    @if ($label || $slot->isNotEmpty())
        <div class="flex flex-col">
            <span class="text-xs font-medium text-black dark:text-white group-hover:opacity-90 font-sans leading-tight">
                {{ $label ?? $slot }}
            </span>
            @if ($description)
                <span class="text-[11px] text-neutral-500 dark:text-neutral-400 font-sans mt-0.5 leading-snug">
                    {{ $description }}
                </span>
            @endif
        </div>
    @endif
</label>
