@props([
    'name',
    'label' => null,
    'type' => 'text',
    'value' => null,
    'placeholder' => null,
    'required' => false,
    'disabled' => false,
    'hint' => null,
])

@php
    $hasError = $errors->has($name);
    $inputValue = old($name, $value);
@endphp

<div class="form-group w-full mb-5">
    @if ($label)
        <label for="{{ $name }}" class="block font-mono text-[11px] uppercase tracking-wider font-semibold text-neutral-700 dark:text-neutral-300 mb-2">
            {{ $label }}
            @if ($required)
                <span class="text-rose-600 font-bold">*</span>
            @endif
        </label>
    @endif

    <div class="relative">
        <input
            type="{{ $type }}"
            id="{{ $name }}"
            name="{{ $name }}"
            value="{{ $inputValue }}"
            placeholder="{{ $placeholder }}"
            {{ $required ? 'required' : '' }}
            {{ $disabled ? 'disabled' : '' }}
            {{ $attributes->merge([
                'class' => 'w-full h-11 px-4 text-sm bg-white dark:bg-[#141416] border font-sans text-black dark:text-white placeholder:text-neutral-400 dark:placeholder:text-neutral-500 outline-none rounded-[16px] transition duration-150 ' .
                    ($hasError 
                        ? 'border-rose-500 focus:border-rose-600 focus:ring-1 focus:ring-rose-600' 
                        : 'border-black dark:border-[#3a3a40] focus:border-black dark:focus:border-white focus:ring-1 focus:ring-black dark:focus:ring-white') .
                    ($disabled ? ' bg-neutral-100 dark:bg-neutral-800 cursor-not-allowed opacity-75' : '')
            ]) }}
        />
    </div>

    @if ($hint && !$hasError)
        <p class="text-xs text-neutral-500 dark:text-neutral-400 mt-1.5 font-sans font-light">{{ $hint }}</p>
    @endif

    @error($name)
        <p class="text-xs font-medium text-rose-600 mt-1.5 flex items-center gap-1 font-sans">
            <svg class="w-3.5 h-3.5 flex-shrink-0" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                <circle cx="12" cy="12" r="10"></circle>
                <line x1="12" y1="8" x2="12" y2="12"></line>
                <line x1="12" y1="16" x2="12.01" y2="16"></line>
            </svg>
            <span>{{ $message }}</span>
        </p>
    @enderror
</div>
