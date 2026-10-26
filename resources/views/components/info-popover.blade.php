@props([
    'title' => null,
    'placement' => 'top', // 'top', 'bottom'
    'align' => 'center',  // 'center', 'left', 'right'
])

@php
    $alignClasses = match ($align) {
        'left' => 'left-0 translate-x-0',
        'right' => 'right-0 translate-x-0',
        default => 'left-1/2 -translate-x-1/2',
    };

    $arrowAlign = match ($align) {
        'left' => 'left-3',
        'right' => 'right-3',
        default => 'left-1/2 -translate-x-1/2',
    };
@endphp

<span class="relative inline-flex items-center group cursor-pointer" tabindex="0">
    <span class="inline-flex items-center justify-center w-4 h-4 rounded-full border border-neutral-400 text-neutral-600 group-hover:border-black group-hover:text-black group-hover:bg-neutral-100 text-[10px] font-serif italic font-bold transition select-none flex-shrink-0" aria-label="Informasi">
        i
    </span>

    <span class="pointer-events-none group-hover:pointer-events-auto group-focus:pointer-events-auto opacity-0 group-hover:opacity-100 group-focus:opacity-100 transition-all duration-150 transform scale-95 group-hover:scale-100 group-focus:scale-100 absolute z-50 bottom-full {{ $alignClasses }} mb-2 w-64 sm:w-72 p-3 bg-white border border-black shadow-[3px_3px_0px_#000000] text-xs font-sans text-neutral-800 leading-relaxed block rounded-none text-left">
        @if ($title)
            <span class="font-mono text-[10px] uppercase font-bold text-black block mb-1 tracking-wider border-b border-neutral-200 pb-1">
                {{ $title }}
            </span>
        @endif
        <span class="font-light block text-neutral-700 leading-relaxed">
            {{ $slot }}
        </span>
        <span class="absolute top-full {{ $arrowAlign }} -mt-[1px] border-4 border-transparent border-t-black block w-0 h-0"></span>
    </span>
</span>
