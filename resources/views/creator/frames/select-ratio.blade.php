@extends('layouts.app')
@section('title', 'Pilih Rasio Bingkai - Creator Studio')

@section('content')
<div class="space-y-10">

    <!-- Navigation & Header Bar -->
    <div class="border border-black bg-white p-4 sm:p-5 flex flex-col sm:flex-row justify-between items-start sm:items-center gap-4">
        <div class="flex items-center gap-3 flex-wrap text-xs">
            <a href="{{ route('creator.frames.index') }}" class="font-mono text-neutral-500 hover:text-black transition inline-flex items-center gap-1.5 mr-1">
                &larr; Katalog Frame
            </a>
            <x-badge variant="mint">LANGKAH 1</x-badge>
            <span class="font-sans font-medium text-black text-sm">Pilih Format &amp; Rasio Aspek Bingkai</span>
            <x-info-popover title="Pemilihan Rasio Frame">
                Pilih format rasio kanvas bingkai yang Anda inginkan sebelum memulai. Rasio ini akan menentukan proporsi kanvas editor visual dan penataan slot foto. Anda juga tetap bisa mengganti rasio sewaktu-waktu di dalam editor.
            </x-info-popover>
        </div>

        <div class="flex items-center gap-3 text-xs">
            <a href="{{ route('creator.frames.create', ['ratio' => '2:3']) }}" class="text-neutral-500 hover:text-black font-mono transition text-[11px]">
                Lewati &amp; Gunakan Standar (2:3) &rarr;
            </a>
        </div>
    </div>

    <!-- Hero Title & Explanatory Banner -->
    <div class="border border-black bg-white p-6 sm:p-8">
        <div class="max-w-3xl">
            <x-badge class="mb-3">ORIENTASI &amp; UKURAN KANVAS</x-badge>
            <h1 class="text-2xl sm:text-3xl font-sans font-semibold tracking-tight text-black mb-2">
                Pilih Format Rasio Bingkai Photobooth
            </h1>
            <p class="text-neutral-600 text-sm font-light leading-relaxed">
                Tentukan format kanvas sesuai konsep desain Anda. Masing-masing rasio memiliki dimensi standar dan konfigurasi slot bawaan yang siap Anda kustomisasi secara visual.
            </p>
        </div>
    </div>

    <!-- Grid Pilihan 4 Rasio Aspek Bingkai -->
    <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-4 gap-6">

        <!-- 1. Rasio 2:3 - Standar 4R / Duo -->
        <div class="border-2 border-black bg-white flex flex-col justify-between group hover:-translate-y-1.5 hover:shadow-[4px_4px_0px_0px_#000] transition-all duration-200">
            <div class="p-6 border-b border-black flex-1 flex flex-col">
                <div class="flex items-center justify-between gap-2 mb-4">
                    <x-badge variant="mint" class="text-[10px]">POPULER</x-badge>
                    <span class="font-mono text-xs font-bold text-black uppercase">POTRET 4R</span>
                </div>

                <!-- Visual Preview Kanvas 2:3 -->
                <div class="my-3 py-6 px-4 bg-neutral-100 border border-neutral-300 flex items-center justify-center min-h-[220px]">
                    <div class="w-28 h-40 border-2 border-black bg-white flex flex-col p-2 justify-between shadow-sm relative group-hover:border-emerald-600 transition">
                        <!-- Slot 1 -->
                        <div class="w-full h-[45%] border border-dashed border-emerald-600 bg-emerald-50/70 flex items-center justify-center">
                            <span class="text-[9px] font-mono text-emerald-800 font-bold">Slot 1</span>
                        </div>
                        <!-- Slot 2 -->
                        <div class="w-full h-[45%] border border-dashed border-emerald-600 bg-emerald-50/70 flex items-center justify-center">
                            <span class="text-[9px] font-mono text-emerald-800 font-bold">Slot 2</span>
                        </div>
                    </div>
                </div>

                <div class="mt-4 space-y-2">
                    <div class="flex items-baseline justify-between">
                        <h3 class="font-sans font-bold text-lg text-black">2:3 Standar</h3>
                        <span class="font-mono text-xs font-semibold text-neutral-500">800 &times; 1200 px</span>
                    </div>
                    <p class="text-xs text-neutral-600 font-light leading-relaxed">
                        Format foto 4R klasik dan photocard duo split. Paling fleksibel untuk 2, 3, hingga 4 foto potret tegak.
                    </p>
                </div>

                <!-- Spesifikasi Teknis Singkat -->
                <div class="mt-4 pt-3 border-t border-neutral-200 space-y-1.5 text-[11px] font-mono text-neutral-600">
                    <div class="flex justify-between">
                        <span>Proporsi:</span>
                        <strong class="text-black">2 : 3 (Potret)</strong>
                    </div>
                    <div class="flex justify-between">
                        <span>Slot Ideal:</span>
                        <strong class="text-black">2 &ndash; 4 Slot</strong>
                    </div>
                    <div class="flex justify-between">
                        <span>Standar Cetak:</span>
                        <strong class="text-black">Kertas 4R</strong>
                    </div>
                </div>
            </div>

            <div class="p-4 bg-neutral-50 border-t border-black">
                <x-button 
                    href="{{ route('creator.frames.create', ['ratio' => '2:3']) }}" 
                    class="w-full justify-center text-xs h-10 group-hover:bg-[#cdffea] group-hover:text-black transition"
                >
                    Pilih Rasio 2:3 &rarr;
                </x-button>
            </div>
        </div>

        <!-- 2. Rasio 1:3 - Photostrip Vertikal -->
        <div class="border-2 border-black bg-white flex flex-col justify-between group hover:-translate-y-1.5 hover:shadow-[4px_4px_0px_0px_#000] transition-all duration-200">
            <div class="p-6 border-b border-black flex-1 flex flex-col">
                <div class="flex items-center justify-between gap-2 mb-4">
                    <x-badge class="text-[10px] bg-neutral-100">PHOTOSTRIP</x-badge>
                    <span class="font-mono text-xs font-bold text-black uppercase">STRIP VERTIKAL</span>
                </div>

                <!-- Visual Preview Kanvas 1:3 -->
                <div class="my-3 py-6 px-4 bg-neutral-100 border border-neutral-300 flex items-center justify-center min-h-[220px]">
                    <div class="w-16 h-44 border-2 border-black bg-white flex flex-col p-1.5 justify-between shadow-sm relative group-hover:border-emerald-600 transition">
                        <!-- 3 Mini Slots -->
                        <div class="w-full h-[28%] border border-dashed border-emerald-600 bg-emerald-50/70 flex items-center justify-center">
                            <span class="text-[8px] font-mono text-emerald-800 font-bold">#1</span>
                        </div>
                        <div class="w-full h-[28%] border border-dashed border-emerald-600 bg-emerald-50/70 flex items-center justify-center">
                            <span class="text-[8px] font-mono text-emerald-800 font-bold">#2</span>
                        </div>
                        <div class="w-full h-[28%] border border-dashed border-emerald-600 bg-emerald-50/70 flex items-center justify-center">
                            <span class="text-[8px] font-mono text-emerald-800 font-bold">#3</span>
                        </div>
                    </div>
                </div>

                <div class="mt-4 space-y-2">
                    <div class="flex items-baseline justify-between">
                        <h3 class="font-sans font-bold text-lg text-black">1:3 Strip</h3>
                        <span class="font-mono text-xs font-semibold text-neutral-500">600 &times; 1800 px</span>
                    </div>
                    <p class="text-xs text-neutral-600 font-light leading-relaxed">
                        Format photobox arcade memanjang ikonik. Sangat cocok untuk deretan 3 atau 4 foto sekuens vertikal.
                    </p>
                </div>

                <!-- Spesifikasi Teknis Singkat -->
                <div class="mt-4 pt-3 border-t border-neutral-200 space-y-1.5 text-[11px] font-mono text-neutral-600">
                    <div class="flex justify-between">
                        <span>Proporsi:</span>
                        <strong class="text-black">1 : 3 (Vertikal)</strong>
                    </div>
                    <div class="flex justify-between">
                        <span>Slot Ideal:</span>
                        <strong class="text-black">3 &ndash; 4 Slot</strong>
                    </div>
                    <div class="flex justify-between">
                        <span>Standar Cetak:</span>
                        <strong class="text-black">Photostrip 2x6"</strong>
                    </div>
                </div>
            </div>

            <div class="p-4 bg-neutral-50 border-t border-black">
                <x-button 
                    href="{{ route('creator.frames.create', ['ratio' => '1:3']) }}" 
                    class="w-full justify-center text-xs h-10 group-hover:bg-[#cdffea] group-hover:text-black transition"
                >
                    Pilih Rasio 1:3 &rarr;
                </x-button>
            </div>
        </div>

        <!-- 3. Rasio 1:1 - Persegi / Polaroid -->
        <div class="border-2 border-black bg-white flex flex-col justify-between group hover:-translate-y-1.5 hover:shadow-[4px_4px_0px_0px_#000] transition-all duration-200">
            <div class="p-6 border-b border-black flex-1 flex flex-col">
                <div class="flex items-center justify-between gap-2 mb-4">
                    <x-badge class="text-[10px] bg-neutral-100">POLAROID</x-badge>
                    <span class="font-mono text-xs font-bold text-black uppercase">PERSEGI</span>
                </div>

                <!-- Visual Preview Kanvas 1:1 -->
                <div class="my-3 py-6 px-4 bg-neutral-100 border border-neutral-300 flex items-center justify-center min-h-[220px]">
                    <div class="w-32 h-32 border-2 border-black bg-white flex flex-col p-2 justify-center shadow-sm relative group-hover:border-emerald-600 transition">
                        <!-- Square Slot -->
                        <div class="w-full h-full border border-dashed border-emerald-600 bg-emerald-50/70 flex items-center justify-center">
                            <span class="text-[9px] font-mono text-emerald-800 font-bold">Slot Polaroid</span>
                        </div>
                    </div>
                </div>

                <div class="mt-4 space-y-2">
                    <div class="flex items-baseline justify-between">
                        <h3 class="font-sans font-bold text-lg text-black">1:1 Square</h3>
                        <span class="font-mono text-xs font-semibold text-neutral-500">800 &times; 800 px</span>
                    </div>
                    <p class="text-xs text-neutral-600 font-light leading-relaxed">
                        Format kotak presisi ala polaroid estetis atau bingkai postingan media sosial.
                    </p>
                </div>

                <!-- Spesifikasi Teknis Singkat -->
                <div class="mt-4 pt-3 border-t border-neutral-200 space-y-1.5 text-[11px] font-mono text-neutral-600">
                    <div class="flex justify-between">
                        <span>Proporsi:</span>
                        <strong class="text-black">1 : 1 (Bujur Sangkar)</strong>
                    </div>
                    <div class="flex justify-between">
                        <span>Slot Ideal:</span>
                        <strong class="text-black">1 &ndash; 2 Slot</strong>
                    </div>
                    <div class="flex justify-between">
                        <span>Standar Cetak:</span>
                        <strong class="text-black">Square Print</strong>
                    </div>
                </div>
            </div>

            <div class="p-4 bg-neutral-50 border-t border-black">
                <x-button 
                    href="{{ route('creator.frames.create', ['ratio' => '1:1']) }}" 
                    class="w-full justify-center text-xs h-10 group-hover:bg-[#cdffea] group-hover:text-black transition"
                >
                    Pilih Rasio 1:1 &rarr;
                </x-button>
            </div>
        </div>

        <!-- 4. Rasio 16:9 - Landscape Layar Lebar -->
        <div class="border-2 border-black bg-white flex flex-col justify-between group hover:-translate-y-1.5 hover:shadow-[4px_4px_0px_0px_#000] transition-all duration-200">
            <div class="p-6 border-b border-black flex-1 flex flex-col">
                <div class="flex items-center justify-between gap-2 mb-4">
                    <x-badge class="text-[10px] bg-neutral-100">WIDESCREEN</x-badge>
                    <span class="font-mono text-xs font-bold text-black uppercase">LANDSCAPE</span>
                </div>

                <!-- Visual Preview Kanvas 16:9 -->
                <div class="my-3 py-6 px-4 bg-neutral-100 border border-neutral-300 flex items-center justify-center min-h-[220px]">
                    <div class="w-40 h-24 border-2 border-black bg-white flex items-center p-2 justify-between gap-1.5 shadow-sm relative group-hover:border-emerald-600 transition">
                        <!-- Landscape Slots -->
                        <div class="w-1/2 h-full border border-dashed border-emerald-600 bg-emerald-50/70 flex items-center justify-center">
                            <span class="text-[8px] font-mono text-emerald-800 font-bold">Kiri</span>
                        </div>
                        <div class="w-1/2 h-full border border-dashed border-emerald-600 bg-emerald-50/70 flex items-center justify-center">
                            <span class="text-[8px] font-mono text-emerald-800 font-bold">Kanan</span>
                        </div>
                    </div>
                </div>

                <div class="mt-4 space-y-2">
                    <div class="flex items-baseline justify-between">
                        <h3 class="font-sans font-bold text-lg text-black">16:9 Lebar</h3>
                        <span class="font-mono text-xs font-semibold text-neutral-500">1280 &times; 720 px</span>
                    </div>
                    <p class="text-xs text-neutral-600 font-light leading-relaxed">
                        Format lanskap horizontal lebar. Sangat tepat untuk foto grup beramai-ramai atau photobooth event layar lebar.
                    </p>
                </div>

                <!-- Spesifikasi Teknis Singkat -->
                <div class="mt-4 pt-3 border-t border-neutral-200 space-y-1.5 text-[11px] font-mono text-neutral-600">
                    <div class="flex justify-between">
                        <span>Proporsi:</span>
                        <strong class="text-black">16 : 9 (Lanskap)</strong>
                    </div>
                    <div class="flex justify-between">
                        <span>Slot Ideal:</span>
                        <strong class="text-black">1 &ndash; 3 Slot</strong>
                    </div>
                    <div class="flex justify-between">
                        <span>Standar Cetak:</span>
                        <strong class="text-black">Layar Sinematik</strong>
                    </div>
                </div>
            </div>

            <div class="p-4 bg-neutral-50 border-t border-black">
                <x-button 
                    href="{{ route('creator.frames.create', ['ratio' => '16:9']) }}" 
                    class="w-full justify-center text-xs h-10 group-hover:bg-[#cdffea] group-hover:text-black transition"
                >
                    Pilih Rasio 16:9 &rarr;
                </x-button>
            </div>
        </div>

    </div>

    <!-- Info Footer / Tip Card -->
    <div class="border border-black bg-neutral-50 p-5 flex flex-col sm:flex-row items-start sm:items-center justify-between gap-4 text-xs">
        <div class="flex items-center gap-3">
            <div class="w-8 h-8 rounded-full bg-white border border-black flex items-center justify-center flex-shrink-0 font-bold">
                i
            </div>
            <div>
                <span class="font-bold text-black block">Fleksibel &amp; Dapat Diubah Kapan Saja</span>
                <span class="text-neutral-600 font-light">Pilihan rasio di atas menentukan dimensi kanvas awal. Anda tetap dapat mengganti rasio secara live di formulir Visual Slot Editor nantinya.</span>
            </div>
        </div>

        <x-button variant="secondary" size="sm" href="{{ route('creator.frames.create') }}" class="text-xs flex-shrink-0">
            Buka Editor Langsung &rarr;
        </x-button>
    </div>

</div>
@endsection
