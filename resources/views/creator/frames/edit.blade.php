@extends('layouts.app')
@section('title', 'Edit Frame & Rotasi Slot - ' . $frame->title)

@php
    $currentRatio = old('aspect_ratio', $frame->aspect_ratio ?? '2:3');
    $initialContainerWidth = match($currentRatio) {
        '1:3' => 200,
        '1:1' => 460,
        '16:9' => 560,
        default => 400,
    };
    $initialContainerHeight = match($currentRatio) {
        '1:3' => 600,
        '1:1' => 460,
        '16:9' => 315,
        default => 600,
    };
@endphp

@section('content')
<div class="space-y-10">

    @if ($errors->any())
        <x-alert type="error" class="mb-0">
            <span class="font-bold block mb-1">Terjadi kesalahan validasi:</span>
            <ul class="list-disc list-inside space-y-0.5">
                @foreach ($errors->all() as $error)
                    <li>{{ $error }}</li>
                @endforeach
            </ul>
        </x-alert>
    @endif

    <!-- Navigation & Action Toolbar Bar -->
    <div class="border border-black bg-white p-4 sm:p-5 flex flex-col sm:flex-row justify-between items-start sm:items-center gap-4">
        <div class="flex items-center gap-3 flex-wrap text-xs">
            <a href="{{ route('creator.frames.index') }}" class="font-mono text-neutral-500 hover:text-black transition inline-flex items-center gap-1.5 mr-1">
                &larr; Katalog Frame
            </a>
            <a href="{{ route('creator.frames.show', $frame) }}" class="font-mono text-neutral-500 hover:text-black transition inline-flex items-center gap-1.5 mr-1">
                &larr; Pratinjau Frame
            </a>
            <x-badge variant="mint">MODE EDIT</x-badge>
            <span class="font-sans font-medium text-black text-sm">Edit Desain Frame &amp; Konfigurasi Rotasi</span>
            <x-badge class="bg-white text-[10px]">ID: #{{ $frame->id }}</x-badge>
            <x-info-popover title="Visual Slot Editor">
                Ubah tata letak bingkai foto, tambahkan slot baru, atur sudut kemiringan (rotasi derajat), atau ganti file gambar overlay frame secara visual di atas kanvas.
            </x-info-popover>
        </div>

        <div class="flex items-center gap-3 w-full sm:w-auto justify-end flex-wrap text-xs">
            <div class="flex items-center gap-2">
                <span id="localStatusDot" class="w-2 h-2 rounded-full bg-emerald-500"></span>
                <span class="font-mono text-[11px] text-neutral-600">
                    Penyimpanan: <strong class="text-black font-semibold">Lokal Laptop User</strong>
                </span>
                <x-info-popover title="Penyimpanan Lokal">
                    Perubahan koordinat slot otomatis disimpan di memori browser lokal laptop Anda (tanpa query realtime ke database). Data akan disimpan permanen ke database saat Anda menekan tombol "Simpan &amp; Publikasikan Frame".
                </x-info-popover>
            </div>
            <span class="text-neutral-300">&bull;</span>
            <x-badge class="bg-white text-[10px]" id="localSaveTime">Siap</x-badge>
            <x-button variant="secondary" size="sm" type="button" onclick="clearLocalStorageDraft(true)" class="text-[11px] h-8 px-2.5" title="Reset draft lokal dan kembali ke setelan server">
                Reset Draft
            </x-button>
        </div>
    </div>

    <!-- Alert Pemulihan Draft Lokal (Muncul otomatis jika ada data tersimpan di browser) -->
    <div id="localDraftAlert" class="hidden p-3.5 border border-black bg-[#cdffea]/60 flex items-center justify-between gap-3 text-xs">
        <div class="flex items-center gap-2">
            <span class="w-2 h-2 rounded-full bg-emerald-600 animate-pulse"></span>
            <span>Draft posisi terakhir dipulihkan dari memori browser laptop Anda (<span id="draftTimestamp" class="font-mono font-bold"></span>).</span>
        </div>
        <x-button variant="secondary" size="sm" class="text-[10px] h-7 px-2.5" type="button" onclick="clearLocalStorageDraft(true)">
            Reset ke Server
        </x-button>
    </div>

    <form method="POST" action="{{ route('creator.frames.update', $frame) }}" enctype="multipart/form-data" id="frameEditorForm">
        @csrf
        @method('PUT')

        <div class="grid grid-cols-1 lg:grid-cols-12 gap-8 items-start">
            <!-- Kolom Kiri: Visual Canvas Slot Editor & Rotasi (7 Kolom) -->
            <div class="lg:col-span-7 flex flex-col gap-6">

                <!-- Pilihan Rasio Aspek (Tab Segmented Bar di atas Kanvas) -->
                <div class="border border-black bg-white p-4">
                    <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-2 mb-3">
                        <div class="flex items-center gap-2">
                            <span class="w-2 h-2 rounded-full bg-emerald-500"></span>
                            <label class="font-mono text-xs uppercase tracking-wider font-bold text-black flex items-center gap-1.5">
                                <span>Rasio Aspek Bingkai</span>
                                <span class="text-rose-600">*</span>
                            </label>
                            <x-info-popover title="Rasio Aspek Bingkai">
                                Klik salah satu tab rasio untuk mengubah proporsi bingkai secara live. Ukuran kanvas penentu lokasi foto akan otomatis beradaptasi.
                            </x-info-popover>
                        </div>
                        <a href="{{ route('creator.frames.select-ratio') }}" class="font-mono text-[11px] text-neutral-500 hover:text-black transition">
                            &larr; Panduan Format Rasio
                        </a>
                    </div>

                    <!-- Hidden Input for Form Submission -->
                    <input type="hidden" name="aspect_ratio" id="aspect_ratio" value="{{ $currentRatio }}" required />

                    <!-- Tabs Pilihan Rasio Aspek -->
                    <div class="grid grid-cols-2 sm:grid-cols-4 gap-3" id="aspectRatioTabs" role="tablist">
                        <!-- Tab 2:3 -->
                        <button 
                            type="button" 
                            role="tab"
                            data-ratio="2:3"
                            onclick="selectAspectRatioTab('2:3')"
                            class="ratio-tab-btn flex flex-col items-center justify-center py-3 px-3 border border-black text-xs transition cursor-pointer select-none {{ $currentRatio === '2:3' ? 'bg-black text-white font-semibold shadow-none' : 'bg-white text-neutral-700 hover:bg-neutral-100 font-normal' }}"
                        >
                            <span class="font-bold text-sm tracking-tight">2:3</span>
                            <span class="text-[10px] font-mono opacity-80 mt-0.5">Standar 4R</span>
                        </button>

                        <!-- Tab 1:3 -->
                        <button 
                            type="button" 
                            role="tab"
                            data-ratio="1:3"
                            onclick="selectAspectRatioTab('1:3')"
                            class="ratio-tab-btn flex flex-col items-center justify-center py-3 px-3 border border-black text-xs transition cursor-pointer select-none {{ $currentRatio === '1:3' ? 'bg-black text-white font-semibold shadow-none' : 'bg-white text-neutral-700 hover:bg-neutral-100 font-normal' }}"
                        >
                            <span class="font-bold text-sm tracking-tight">1:3</span>
                            <span class="text-[10px] font-mono opacity-80 mt-0.5">Strip Vertikal</span>
                        </button>

                        <!-- Tab 1:1 -->
                        <button 
                            type="button" 
                            role="tab"
                            data-ratio="1:1"
                            onclick="selectAspectRatioTab('1:1')"
                            class="ratio-tab-btn flex flex-col items-center justify-center py-3 px-3 border border-black text-xs transition cursor-pointer select-none {{ $currentRatio === '1:1' ? 'bg-black text-white font-semibold shadow-none' : 'bg-white text-neutral-700 hover:bg-neutral-100 font-normal' }}"
                        >
                            <span class="font-bold text-sm tracking-tight">1:1</span>
                            <span class="text-[10px] font-mono opacity-80 mt-0.5">Square / Polaroid</span>
                        </button>

                        <!-- Tab 16:9 -->
                        <button 
                            type="button" 
                            role="tab"
                            data-ratio="16:9"
                            onclick="selectAspectRatioTab('16:9')"
                            class="ratio-tab-btn flex flex-col items-center justify-center py-3 px-3 border border-black text-xs transition cursor-pointer select-none {{ $currentRatio === '16:9' ? 'bg-black text-white font-semibold shadow-none' : 'bg-white text-neutral-700 hover:bg-neutral-100 font-normal' }}"
                        >
                            <span class="font-bold text-sm tracking-tight">16:9</span>
                            <span class="text-[10px] font-mono opacity-80 mt-0.5">Landscape</span>
                        </button>
                    </div>
                </div>

                <div class="border border-black bg-white rounded-none">
                    <div class="px-6 py-4 border-b border-black flex items-center justify-between flex-wrap gap-3">
                        <div class="flex items-center gap-3">
                            <h2 class="font-medium text-black text-base font-sans tracking-tight">Kanvas Penentu Lokasi Foto &amp; Rotasi</h2>
                            <span id="canvasDimensionBadge" class="font-mono text-xs text-neutral-500 uppercase">
                                {{ $frame->layout_config['canvas']['width'] ?? 800 }} &times; {{ $frame->layout_config['canvas']['height'] ?? 1200 }} PX
                            </span>
                            <x-info-popover title="Kanvas Koordinat">
                                Ukuran kanvas virtual dalam piksel. Geser dan atur ukuran kotak slot agar pas dengan jendela foto pada desain frame Anda.
                            </x-info-popover>
                        </div>

                        <!-- Tombol Rotasi Orientasi Kanvas -->
                        <x-button variant="secondary" size="sm" class="text-[11px] gap-1.5" type="button" onclick="rotateCanvasOrientation()" title="Putar orientasi kanvas 90 derajat antara Portrait dan Landscape">
                            <svg class="w-3.5 h-3.5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                                <path d="M21.5 2v6h-6M21.34 15.57a10 10 0 1 1-.57-8.38l5.67-5.67"></path>
                            </svg>
                            <span>Putar Kanvas 90&deg;</span>
                        </x-button>
                    </div>

                    <div class="p-6">
                        <!-- Toolbar Cepat: Preset Slot & Tambah Bingkai -->
                        <div class="flex flex-wrap items-center justify-between gap-3 mb-5 pb-4 border-b border-neutral-200">
                            <div class="flex items-center gap-2 flex-wrap">
                                <span class="text-[11px] font-mono text-neutral-500 uppercase font-semibold mr-1">Preset:</span>
                                <x-button variant="secondary" size="sm" class="text-[11px]" type="button" onclick="applyPreset('duo')">
                                    2 Slot Duo
                                </x-button>
                                <x-button variant="secondary" size="sm" class="text-[11px]" type="button" onclick="applyPreset('strip3')">
                                    3 Slot Strip
                                </x-button>
                                <x-button variant="secondary" size="sm" class="text-[11px] bg-emerald-50 text-teal-800 inline-flex items-center gap-1" type="button" onclick="applyPreset('tiltedArtsy')">
                                    <svg class="w-3 h-3 text-teal-800" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                                        <path d="M21.5 2v6h-6M21.34 15.57a10 10 0 1 1-.57-8.38l5.67-5.67"/>
                                    </svg>
                                    <span>Duo Miring Artsy (-6&deg;/+6&deg;)</span>
                                </x-button>
                                <x-button variant="secondary" size="sm" class="text-[11px]" type="button" onclick="applyPreset('polaroidTilt')">
                                    Polaroid Miring (-5&deg;)
                                </x-button>
                                <x-button variant="secondary" size="sm" class="text-[11px]" type="button" onclick="applyPreset('grid4')">
                                    4 Slot (2x2)
                                </x-button>
                            </div>

                            <div class="flex items-center gap-2">
                                <x-button size="sm" class="gap-1.5" type="button" onclick="addNewSlot()">
                                    <svg class="w-3.5 h-3.5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                                        <line x1="12" y1="5" x2="12" y2="19"></line>
                                        <line x1="5" y1="12" x2="19" y2="12"></line>
                                    </svg>
                                    <span>+ Tambah Slot</span>
                                </x-button>
                            </div>
                        </div>

                        <!-- Area Interactive Viewport Kanvas (Flat Hairline Wrapper) -->
                        <div class="relative bg-neutral-100 border border-black p-6 flex items-center justify-center overflow-x-auto min-h-[520px]" style="background-image: radial-gradient(#d4d4d4 1px, transparent 1px); background-size: 14px 14px;">
                            <!-- Frame Canvas Container (Dimensi Dinamis berdasarkan Rasio Aspek) -->
                            <div 
                                id="canvasContainer" 
                                class="relative bg-white border border-black overflow-hidden select-none flex-shrink-0 transition-all shadow-none"
                                style="width: {{ $initialContainerWidth }}px; height: {{ $initialContainerHeight }}px;"
                            >
                                <!-- Layer 0: Background Transparan Grid Pattern -->
                                <div class="absolute inset-0 opacity-20 pointer-events-none" style="background-image: radial-gradient(#000 1px, transparent 1px); background-size: 16px 16px;"></div>

                                <!-- Layer 1: Frame Image Preview (Z-Index dasar di bawah slot) -->
                                <img 
                                    id="previewFrameImg" 
                                    src="{{ $frame->overlay_url }}" 
                                    alt="Frame Preview" 
                                    class="absolute inset-0 w-full h-full object-contain pointer-events-none z-0"
                                    onerror="this.onerror=null;this.src='{{ asset('images/default-photo.jpg') }}'"
                                />

                                <!-- Layer 2: Slot Rectangles (Interactive Drag, Resize, & Rotate di atas gambar frame) -->
                                <div id="slotsLayer" class="absolute inset-0 z-10"></div>

                                <!-- Watermark Helper Indicator -->
                                <div class="absolute bottom-3 right-3 z-30 pointer-events-none">
                                    <x-badge class="bg-white text-[9px] px-2 py-0.5" id="canvasScaleBadge">
                                        KANVAS: {{ $frame->layout_config['canvas']['width'] ?? 800 }} &times; {{ $frame->layout_config['canvas']['height'] ?? 1200 }} px
                                    </x-badge>
                                </div>
                            </div>
                        </div>

                        <div class="mt-4 flex items-center justify-between text-xs text-neutral-500 font-mono">
                            <span class="inline-flex items-center gap-1.5">
                                <span class="w-2 h-2 rounded-full bg-emerald-500"></span>
                                <span>Klik slot untuk memilih &bull; Geser untuk memindahkan &bull; Tarik sudut untuk ukuran &bull; Atur rotasi (&deg;) pada tabel atau toolbar.</span>
                            </span>
                        </div>
                    </div>
                </div>

                <!-- Tabel Inspeksi Koordinat Slot -->
                <div class="border border-black bg-white rounded-none">
                    <div class="px-6 py-4 border-b border-black flex items-center justify-between">
                        <h2 class="font-medium text-black text-base font-sans tracking-tight">Daftar Koordinat &amp; Rotasi Slot Foto</h2>
                        <span class="font-mono text-xs text-neutral-500 uppercase">INSPEKSI PRESTASI</span>
                    </div>

                    <div class="p-6">
                        <div class="overflow-x-auto">
                            <table class="w-full text-left text-xs border-collapse">
                                <thead>
                                    <tr class="border-b border-black font-mono text-neutral-500 uppercase bg-neutral-50">
                                        <th class="py-3 px-3">Slot</th>
                                        <th class="py-3 px-3">Label Slot</th>
                                        <th class="py-3 px-3">X (px)</th>
                                        <th class="py-3 px-3">Y (px)</th>
                                        <th class="py-3 px-3">Lebar (px)</th>
                                        <th class="py-3 px-3">Tinggi (px)</th>
                                        <th class="py-3 px-3">Rotasi (&deg;)</th>
                                        <th class="py-3 px-3 text-right">Aksi</th>
                                    </tr>
                                </thead>
                                <tbody id="slotsTableBody" class="divide-y divide-neutral-200 font-mono">
                                    <!-- Diisi otomatis oleh JavaScript -->
                                </tbody>
                            </table>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Kolom Kanan: Upload File & Properti Frame (5 Kolom) -->
            <div class="lg:col-span-5 flex flex-col gap-8">
                <div class="border border-black bg-white rounded-none">
                    <div class="px-6 py-4 border-b border-black flex items-center justify-between">
                        <h2 class="font-medium text-black text-base font-sans tracking-tight">Properti &amp; Berkas Frame</h2>
                        <x-info-popover title="Panduan Berkas Frame">
                            <ul class="list-disc list-inside space-y-1 text-[11px] leading-relaxed">
                                <li>Pastikan slot foto sedikit lebih besar dari lubang frame agar tidak meninggalkan celah putih.</li>
                                <li>Slot foto akan dirender di lapisan bawah, tertutup oleh bingkai di lapisan atas.</li>
                                <li>Format file: PNG transparan atau SVG (Maks 10MB). Unggah file baru hanya jika ingin mengganti frame lama.</li>
                            </ul>
                        </x-info-popover>
                    </div>

                    <div class="p-6 space-y-5">
                        <!-- Upload Image Input (Opsional saat Edit) -->
                        <div class="form-group mb-0">
                            <div class="flex items-center justify-between mb-2">
                                <label class="font-mono text-[11px] uppercase tracking-wider font-semibold text-neutral-700">
                                    Ganti File Frame (Opsional)
                                </label>
                                <x-badge variant="mint" class="text-[9px]">FILE SAAT INI TERPASANG</x-badge>
                            </div>

                            <div class="border border-black border-dashed rounded-[16px] p-5 text-center bg-neutral-50 hover:bg-neutral-100 transition cursor-pointer relative group">
                                <input 
                                    type="file" 
                                    name="overlay_image" 
                                    id="overlayInput" 
                                    accept="image/png,image/svg+xml"
                                    class="absolute inset-0 w-full h-full opacity-0 cursor-pointer"
                                    onchange="handleImageUpload(event)"
                                />
                                <div class="flex flex-col items-center pointer-events-none">
                                    <div class="w-9 h-9 rounded-full bg-white border border-black flex items-center justify-center mb-1.5">
                                        <svg class="w-4 h-4 text-neutral-600" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.75">
                                            <path d="M21 15v4a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2v-4"></path>
                                            <polyline points="17 8 12 3 7 8"></polyline>
                                            <line x1="12" y1="3" x2="12" y2="15"></line>
                                        </svg>
                                    </div>
                                    <span class="text-xs font-semibold text-black" id="uploadLabel">
                                        Klik untuk mengganti gambar PNG transparan baru
                                    </span>
                                    <span class="text-[10px] text-neutral-500 mt-1">
                                        Biarkan kosong jika tetap memakai file gambar frame saat ini.
                                    </span>
                                </div>
                            </div>
                            <!-- Info Box Preview Ukuran & Dimensi File Baru Terpilih -->
                            <div id="fileInfoBox" class="hidden mt-3 p-3 border border-black bg-neutral-50 rounded-[14px] flex items-center justify-between gap-3 text-xs">
                                <div class="flex items-center gap-2.5 overflow-hidden">
                                    <div class="w-8 h-8 rounded-lg border border-black bg-white flex items-center justify-center flex-shrink-0 font-mono text-[10px] font-bold text-teal-800 uppercase" id="fileExtBadge">
                                        PNG
                                    </div>
                                    <div class="truncate">
                                        <div class="font-semibold text-black truncate text-xs" id="fileInfoName">-</div>
                                        <div class="text-[10px] font-mono text-neutral-500 flex items-center gap-1.5 mt-0.5">
                                            <span id="fileInfoSize" class="text-emerald-700 font-bold">-</span>
                                            <span>&bull;</span>
                                            <span id="fileInfoDimensions">-</span>
                                        </div>
                                    </div>
                                </div>
                                <x-badge variant="mint" class="text-[9px] flex-shrink-0 font-mono uppercase tracking-wide">
                                    &check; Siap Diunggah
                                </x-badge>
                            </div>
                        </div>

                        <!-- Input Judul (DESIGN.md: rounded.md 16px) -->
                        <div>
                            <label for="title" class="block font-mono text-[11px] uppercase tracking-wider font-semibold text-neutral-700 mb-1.5">
                                Nama Desain Frame <span class="text-rose-600">*</span>
                            </label>
                            <input 
                                type="text" 
                                name="title" 
                                id="title"
                                value="{{ old('title', $frame->title) }}"
                                placeholder="Contoh: Editorial Duo Split Edition" 
                                class="w-full h-11 px-4 text-sm bg-white border border-black font-sans text-black rounded-[16px] outline-none focus:ring-1 focus:ring-black transition"
                                required 
                            />
                        </div>

                        <!-- Input Harga Poin -->
                        <div>
                            <div class="flex items-center justify-between mb-1.5">
                                <label for="price_points" class="font-mono text-[11px] uppercase tracking-wider font-semibold text-neutral-700">
                                    Harga Poin <span class="text-rose-600">*</span>
                                </label>
                                <x-info-popover title="Harga Poin">
                                    Tentukan harga poin untuk memakai frame ini. Isi 0 untuk menjadikan frame gratis bagi semua user.
                                </x-info-popover>
                            </div>
                            <input 
                                type="number" 
                                name="price_points" 
                                id="price_points" 
                                value="{{ old('price_points', $frame->price_points) }}" 
                                min="0"
                                class="w-full h-11 px-4 text-sm bg-white border border-black font-sans text-black rounded-[16px] outline-none focus:ring-1 focus:ring-black transition"
                                required 
                            />
                        </div>

                        <!-- Deskripsi -->
                        <div>
                            <label for="description" class="block font-mono text-[11px] uppercase tracking-wider font-semibold text-neutral-700 mb-1.5">
                                Deskripsi / Catatan Desain
                            </label>
                            <textarea 
                                name="description" 
                                id="description" 
                                rows="2" 
                                placeholder="Keterangan tema frame, panduan gaya foto, atau rekomendasi pose..."
                                class="w-full p-3 text-sm bg-white border border-black font-sans text-black rounded-[16px] outline-none focus:ring-1 focus:ring-black transition"
                            >{{ old('description', $frame->description) }}</textarea>
                        </div>

                        <!-- Checkbox Status Aktif -->
                        <div class="pt-1">
                            <label class="flex items-center gap-2.5 cursor-pointer text-xs select-none">
                                <input type="checkbox" name="is_active" value="1" {{ old('is_active', $frame->is_active) ? 'checked' : '' }} class="w-4 h-4 accent-black rounded-none cursor-pointer">
                                <span class="font-medium text-black">Publikasikan frame ini di katalog bilik foto studio</span>
                            </label>
                        </div>

                        <!-- Hidden Input untuk JSON Layout Config -->
                        <input type="hidden" name="layout_config" id="layoutConfigInput" value="{{ old('layout_config', '') }}" />

                        <!-- Submit Button (Pill Button per DESIGN.md) -->
                        <div class="pt-5 border-t border-black space-y-3">
                            <x-button class="w-full h-12 text-sm justify-center gap-2" type="submit" id="submitPublishBtn">
                                <svg class="w-4 h-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                                    <path d="M19 21H5a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2h11l5 5v11a2 2 0 0 1-2 2z"></path>
                                    <polyline points="17 21 17 13 7 13 7 21"></polyline>
                                    <polyline points="7 3 7 8 15 8"></polyline>
                                </svg>
                                <span>Simpan &amp; Publikasikan Frame</span>
                            </x-button>

                            <x-button variant="secondary" class="w-full h-10 text-xs justify-center text-center" href="{{ route('creator.frames.show', $frame) }}">
                                Batalkan &amp; Lihat Preview
                            </x-button>

                            <div class="text-center">
                                <span class="text-[11px] text-neutral-500 font-light inline-flex items-center gap-1">
                                    <span>Tersimpan di database &amp; dapat langsung diuji coba</span>
                                    <x-info-popover title="Penyimpanan & Publikasi">
                                        Perubahan koordinat slot dan berkas frame akan langsung diperbarui ke Database Server saat Anda menekan tombol di atas.
                                    </x-info-popover>
                                </span>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </form>
</div>

<!-- Visual Slot Editor & Rotation Script (Vanilla JS with Local Laptop Storage & Trigger Save on Publish) -->
<script>
    // Kunci unik penyimpanan lokal laptop user untuk frame ini
    const STORAGE_KEY = 'seframe_local_frame_edit_draft_{{ $frame->id }}';
    const INITIAL_SERVER_RATIO = "{{ old('aspect_ratio', $frame->aspect_ratio ?? '2:3') }}";

    // Konfigurasi Dimensi & Skala Live untuk Setiap Rasio Aspek Bingkai
    const ASPECT_CONFIGS = {
        '2:3': {
            width: 800,
            height: 1200,
            containerWidth: 400,
            containerHeight: 600,
            scale: 0.5,
            badge: '800 × 1200 PX',
            defaultSlots: [
                { id: 1, order: 1, label: "Slot 1 (Atas)", x: 50, y: 95, width: 700, height: 460, rotation: 0 },
                { id: 2, order: 2, label: "Slot 2 (Bawah)", x: 50, y: 610, width: 700, height: 460, rotation: 0 }
            ]
        },
        '1:3': {
            width: 600,
            height: 1800,
            containerWidth: 200,
            containerHeight: 600,
            scale: 200 / 600,
            badge: '600 × 1800 PX',
            defaultSlots: [
                { id: 1, order: 1, label: "Slot 1 (Atas)", x: 50, y: 80, width: 500, height: 500, rotation: 0 },
                { id: 2, order: 2, label: "Slot 2 (Tengah)", x: 50, y: 640, width: 500, height: 500, rotation: 0 },
                { id: 3, order: 3, label: "Slot 3 (Bawah)", x: 50, y: 1200, width: 500, height: 500, rotation: 0 }
            ]
        },
        '1:1': {
            width: 800,
            height: 800,
            containerWidth: 460,
            containerHeight: 460,
            scale: 460 / 800,
            badge: '800 × 800 PX',
            defaultSlots: [
                { id: 1, order: 1, label: "Slot 1 (Utama)", x: 70, y: 70, width: 660, height: 660, rotation: 0 }
            ]
        },
        '16:9': {
            width: 1280,
            height: 720,
            containerWidth: 560,
            containerHeight: 315,
            scale: 560 / 1280,
            badge: '1280 × 720 PX',
            defaultSlots: [
                { id: 1, order: 1, label: "Slot 1 (Kiri)", x: 60, y: 60, width: 550, height: 600, rotation: 0 },
                { id: 2, order: 2, label: "Slot 2 (Kanan)", x: 670, y: 60, width: 550, height: 600, rotation: 0 }
            ]
        }
    };

    let currentRatio = INITIAL_SERVER_RATIO in ASPECT_CONFIGS ? INITIAL_SERVER_RATIO : '2:3';
    let currentConfig = ASPECT_CONFIGS[currentRatio];

    // Dimensi Kanvas Virtual (300 DPI Standar)
    let VIRTUAL_WIDTH = {{ $frame->layout_config['canvas']['width'] ?? 800 }};
    let VIRTUAL_HEIGHT = {{ $frame->layout_config['canvas']['height'] ?? 1200 }};
    let SCALE = currentConfig.containerWidth / VIRTUAL_WIDTH;

    // Load data slots yang ada di database saat ini
    const initialConfig = @json($frame->layout_config ?? []);
    let slots = (initialConfig.slots || []).map(s => ({
        id: s.id || Math.floor(Math.random() * 10000),
        order: s.order || 1,
        label: s.label || 'Slot',
        x: parseInt(s.x) || 0,
        y: parseInt(s.y) || 0,
        width: parseInt(s.width) || 400,
        height: parseInt(s.height) || 300,
        rotation: parseInt(s.rotation) || 0
    }));

    // Jika slots kosong, beri default slot sesuai konfigurasi rasio
    if (slots.length === 0) {
        slots = JSON.parse(JSON.stringify(currentConfig.defaultSlots));
    }

    // Simpan salinan konfigurasi server asli untuk opsi reset
    const DEFAULT_SERVER_SLOTS = JSON.parse(JSON.stringify(slots));
    const DEFAULT_VIRTUAL_WIDTH = VIRTUAL_WIDTH;
    const DEFAULT_VIRTUAL_HEIGHT = VIRTUAL_HEIGHT;

    let activeSlotId = slots.length > 0 ? slots[0].id : null;

    // Presets Template Bingkai & Rotasi
    const PRESETS = {
        duo: [
            { id: 1, order: 1, label: "Slot 1 (Atas)", x: 50, y: 95, width: 700, height: 460, rotation: 0 },
            { id: 2, order: 2, label: "Slot 2 (Bawah)", x: 50, y: 610, width: 700, height: 460, rotation: 0 }
        ],
        strip3: [
            { id: 1, order: 1, label: "Slot 1 (Atas)", x: 60, y: 80, width: 680, height: 320, rotation: 0 },
            { id: 2, order: 2, label: "Slot 2 (Tengah)", x: 60, y: 440, width: 680, height: 320, rotation: 0 },
            { id: 3, order: 3, label: "Slot 3 (Bawah)", x: 60, y: 800, width: 680, height: 320, rotation: 0 }
        ],
        tiltedArtsy: [
            { id: 1, order: 1, label: "Slot 1 (Miring Kiri -6°)", x: 70, y: 110, width: 660, height: 440, rotation: -6 },
            { id: 2, order: 2, label: "Slot 2 (Miring Kanan +6°)", x: 70, y: 620, width: 660, height: 440, rotation: 6 }
        ],
        polaroidTilt: [
            { id: 1, order: 1, label: "Slot Polaroid (-5°)", x: 70, y: 120, width: 660, height: 660, rotation: -5 }
        ],
        grid4: [
            { id: 1, order: 1, label: "Slot 1 (Kiri Atas)", x: 50, y: 100, width: 335, height: 460, rotation: 0 },
            { id: 2, order: 2, label: "Slot 2 (Kanan Atas)", x: 415, y: 100, width: 335, height: 460, rotation: 0 },
            { id: 3, order: 3, label: "Slot 3 (Kiri Bawah)", x: 50, y: 600, width: 335, height: 460, rotation: 0 },
            { id: 4, order: 4, label: "Slot 4 (Kanan Bawah)", x: 415, y: 600, width: 335, height: 460, rotation: 0 }
        ]
    };

    /**
     * Pilih rasio aspek melalui tab bar
     */
    function selectAspectRatioTab(ratio) {
        handleAspectRatioChange(ratio, false);
    }

    /**
     * Live perubahan dimensi kanvas & container saat memilih rasio aspek bingkai
     */
    function handleAspectRatioChange(ratio, resetSlots = false) {
        if (!ASPECT_CONFIGS[ratio]) return;
        currentRatio = ratio;
        currentConfig = ASPECT_CONFIGS[ratio];

        VIRTUAL_WIDTH = currentConfig.width;
        VIRTUAL_HEIGHT = currentConfig.height;
        SCALE = currentConfig.scale;

        const container = document.getElementById('canvasContainer');
        if (container) {
            container.style.width = currentConfig.containerWidth + 'px';
            container.style.height = currentConfig.containerHeight + 'px';
        }

        const badgeDim = document.getElementById('canvasDimensionBadge');
        if (badgeDim) badgeDim.textContent = currentConfig.badge;
        const badgeScale = document.getElementById('canvasScaleBadge');
        if (badgeScale) badgeScale.textContent = `KANVAS: ${currentConfig.badge} (${ratio})`;

        const inputEl = document.getElementById('aspect_ratio');
        if (inputEl && inputEl.value !== ratio) {
            inputEl.value = ratio;
        }

        // Sinkronisasi status visual tab
        const tabBtns = document.querySelectorAll('.ratio-tab-btn');
        tabBtns.forEach(btn => {
            const btnRatio = btn.getAttribute('data-ratio');
            if (btnRatio === ratio) {
                btn.className = 'ratio-tab-btn flex flex-col items-center justify-center py-2.5 px-3 border border-black text-xs transition cursor-pointer select-none bg-black text-white font-semibold shadow-none';
            } else {
                btn.className = 'ratio-tab-btn flex flex-col items-center justify-center py-2.5 px-3 border border-black text-xs transition cursor-pointer select-none bg-white text-neutral-700 hover:bg-neutral-100 font-normal';
            }
        });

        if (resetSlots) {
            slots = JSON.parse(JSON.stringify(currentConfig.defaultSlots));
            activeSlotId = slots[0]?.id || null;
        } else {
            // Pastikan koordinat slot tidak berada di luar kanvas baru
            slots.forEach(slot => {
                if (slot.width > VIRTUAL_WIDTH) slot.width = Math.max(80, VIRTUAL_WIDTH - 60);
                if (slot.height > VIRTUAL_HEIGHT) slot.height = Math.max(80, VIRTUAL_HEIGHT - 60);
                if (slot.x + slot.width > VIRTUAL_WIDTH) slot.x = Math.max(0, VIRTUAL_WIDTH - slot.width);
                if (slot.y + slot.height > VIRTUAL_HEIGHT) slot.y = Math.max(0, VIRTUAL_HEIGHT - slot.height);
            });
        }

        renderSlots(true);
        saveToLocalStorage(true);
    }

    /**
     * Simpan proses perpindahan lokasi frame ke memori lokal laptop user (localStorage)
     * Tanpa melakukan koneksi realtime / query ke Database.
     */
    function saveToLocalStorage(isSilent = false) {
        try {
            const timeNow = new Date();
            const timeFormatted = timeNow.toLocaleTimeString('id-ID', { hour: '2-digit', minute: '2-digit', second: '2-digit' });
            const payload = {
                aspect_ratio: currentRatio,
                canvas: {
                    width: VIRTUAL_WIDTH,
                    height: VIRTUAL_HEIGHT,
                    background_color: "#ffffff"
                },
                slots: slots,
                timestamp: timeNow.getTime(),
                timeStr: timeFormatted
            };

            localStorage.setItem(STORAGE_KEY, JSON.stringify(payload));
            updateHiddenPayload();

            // Pembaruan indikator status lokal di UI
            const timeEl = document.getElementById('localSaveTime');
            if (timeEl) {
                timeEl.textContent = `Tersimpan Lokal: ${timeFormatted} WIB`;
            }

            const dot = document.getElementById('localStatusDot');
            if (!isSilent && dot) {
                dot.classList.remove('bg-emerald-500');
                dot.classList.add('bg-teal-400', 'scale-125');

                setTimeout(() => {
                    dot.classList.remove('bg-teal-400', 'scale-125');
                    dot.classList.add('bg-emerald-500');
                }, 500);
            }
        } catch (e) {
            console.warn('Gagal menyimpan ke penyimpanan lokal laptop:', e);
        }
    }

    /**
     * Memulihkan draft perpindahan lokasi yang tersimpan di laptop user
     */
    function loadFromLocalStorage() {
        try {
            // Cek apakah ada old('layout_config') dari validasi Laravel terlebih dahulu
            const oldInput = document.getElementById('layoutConfigInput')?.value;
            if (oldInput) {
                try {
                    const parsedOld = JSON.parse(oldInput);
                    if (parsedOld && parsedOld.slots && parsedOld.slots.length > 0) {
                        slots = parsedOld.slots;
                        if (parsedOld.canvas) {
                            VIRTUAL_WIDTH = parsedOld.canvas.width || currentConfig.width;
                            VIRTUAL_HEIGHT = parsedOld.canvas.height || currentConfig.height;
                        }
                        return true;
                    }
                } catch (err) {}
            }

            const raw = localStorage.getItem(STORAGE_KEY);
            if (!raw) return false;

            const data = JSON.parse(raw);
            if (data && Array.isArray(data.slots) && data.slots.length > 0) {
                slots = data.slots;
                activeSlotId = slots[0]?.id || null;

                const savedRatio = data.aspect_ratio || currentRatio;
                if (savedRatio && ASPECT_CONFIGS[savedRatio]) {
                    handleAspectRatioChange(savedRatio, false);
                } else if (data.canvas && data.canvas.width && data.canvas.height) {
                    VIRTUAL_WIDTH = data.canvas.width;
                    VIRTUAL_HEIGHT = data.canvas.height;
                }

                // Tampilkan alert bahwa data draft dipulihkan dari laptop
                const alertEl = document.getElementById('localDraftAlert');
                const timeEl = document.getElementById('draftTimestamp');
                if (alertEl && timeEl) {
                    timeEl.textContent = data.timeStr ? `Pukul ${data.timeStr} WIB` : new Date(data.timestamp || Date.now()).toLocaleTimeString('id-ID');
                    alertEl.classList.remove('hidden');
                }

                const timeStatus = document.getElementById('localSaveTime');
                if (timeStatus && data.timeStr) {
                    timeStatus.textContent = `Tersimpan Lokal: ${data.timeStr} WIB`;
                }

                return true;
            }
        } catch (e) {
            console.warn('Gagal memuat draft dari localStorage:', e);
        }
        return false;
    }

    /**
     * Menghapus draft lokal dan mengembalikan konfigurasi ke setelan database server
     */
    async function clearLocalStorageDraft(confirmReset = true) {
        if (confirmReset) {
            const confirmed = await modalConfirm({
                title: 'Buang Editan Posisi Lokal',
                message: 'Apakah Anda ingin membuang editan posisi lokal di laptop ini dan kembali ke konfigurasi yang tersimpan di server?',
                confirmText: 'Ya, Kembalikan',
                cancelText: 'Batal',
                type: 'warning',
                isDanger: true,
                badge: 'RESET DRAFT'
            });
            if (!confirmed) {
                return;
            }
        }

        try {
            localStorage.removeItem(STORAGE_KEY);
        } catch (e) {}

        const alertEl = document.getElementById('localDraftAlert');
        if (alertEl) alertEl.classList.add('hidden');

        currentRatio = INITIAL_SERVER_RATIO in ASPECT_CONFIGS ? INITIAL_SERVER_RATIO : '2:3';
        currentConfig = ASPECT_CONFIGS[currentRatio];
        VIRTUAL_WIDTH = DEFAULT_VIRTUAL_WIDTH;
        VIRTUAL_HEIGHT = DEFAULT_VIRTUAL_HEIGHT;
        SCALE = currentConfig.containerWidth / VIRTUAL_WIDTH;

        const container = document.getElementById('canvasContainer');
        if (container) {
            container.style.width = currentConfig.containerWidth + 'px';
            container.style.height = currentConfig.containerHeight + 'px';
        }

        const badgeDim = document.getElementById('canvasDimensionBadge');
        if (badgeDim) badgeDim.textContent = `${VIRTUAL_WIDTH} × ${VIRTUAL_HEIGHT} PX`;
        const badgeScale = document.getElementById('canvasScaleBadge');
        if (badgeScale) badgeScale.textContent = `KANVAS: ${VIRTUAL_WIDTH} × ${VIRTUAL_HEIGHT} px (${currentRatio})`;

        const inputEl = document.getElementById('aspect_ratio');
        if (inputEl) inputEl.value = currentRatio;

        const tabBtns = document.querySelectorAll('.ratio-tab-btn');
        tabBtns.forEach(btn => {
            const btnRatio = btn.getAttribute('data-ratio');
            if (btnRatio === currentRatio) {
                btn.className = 'ratio-tab-btn flex flex-col items-center justify-center py-2.5 px-3 border border-black text-xs transition cursor-pointer select-none bg-black text-white font-semibold shadow-none';
            } else {
                btn.className = 'ratio-tab-btn flex flex-col items-center justify-center py-2.5 px-3 border border-black text-xs transition cursor-pointer select-none bg-white text-neutral-700 hover:bg-neutral-100 font-normal';
            }
        });

        slots = JSON.parse(JSON.stringify(DEFAULT_SERVER_SLOTS));
        activeSlotId = slots[0]?.id || null;

        renderSlots();

        const timeStatus = document.getElementById('localSaveTime');
        if (timeStatus) {
            timeStatus.textContent = 'Kembali ke Server';
        }
    }

    function applyPreset(presetKey) {
        if (PRESETS[presetKey]) {
            slots = JSON.parse(JSON.stringify(PRESETS[presetKey]));
            activeSlotId = slots[0]?.id || null;
            renderSlots();
            saveToLocalStorage();
        }
    }

    // Rotasi Orientasi Kanvas (Swap Portrait <-> Landscape)
    function rotateCanvasOrientation() {
        const temp = VIRTUAL_WIDTH;
        VIRTUAL_WIDTH = VIRTUAL_HEIGHT;
        VIRTUAL_HEIGHT = temp;

        const container = document.getElementById('canvasContainer');
        if (VIRTUAL_WIDTH > VIRTUAL_HEIGHT) {
            // Landscape
            SCALE = 500 / VIRTUAL_WIDTH;
            container.style.width = '500px';
            container.style.height = (VIRTUAL_HEIGHT * SCALE) + 'px';
        } else {
            // Portrait
            SCALE = 400 / VIRTUAL_WIDTH;
            container.style.width = '400px';
            container.style.height = (VIRTUAL_HEIGHT * SCALE) + 'px';
        }

        document.getElementById('canvasDimensionBadge').textContent = `${VIRTUAL_WIDTH} × ${VIRTUAL_HEIGHT} PX`;
        document.getElementById('canvasScaleBadge').textContent = `KANVAS: ${VIRTUAL_WIDTH} × ${VIRTUAL_HEIGHT} px`;

        // Pastikan slot tidak berada di luar kanvas
        slots.forEach(slot => {
            if (slot.x + slot.width > VIRTUAL_WIDTH) slot.x = Math.max(0, VIRTUAL_WIDTH - slot.width);
            if (slot.y + slot.height > VIRTUAL_HEIGHT) slot.y = Math.max(0, VIRTUAL_HEIGHT - slot.height);
        });

        renderSlots();
        saveToLocalStorage();
    }

    function addNewSlot() {
        const newId = slots.length > 0 ? Math.max(...slots.map(s => s.id)) + 1 : 1;
        const newSlot = {
            id: newId,
            order: slots.length + 1,
            label: `Slot ${slots.length + 1}`,
            x: 80,
            y: 80 + ((slots.length % 4) * 60),
            width: Math.min(500, VIRTUAL_WIDTH - 160),
            height: Math.min(350, VIRTUAL_HEIGHT - 200),
            rotation: 0
        };
        slots.push(newSlot);
        activeSlotId = newId;
        renderSlots();
        saveToLocalStorage();
    }

    function deleteSlot(id) {
        slots = slots.filter(s => s.id !== id);
        if (activeSlotId === id) {
            activeSlotId = slots[0]?.id || null;
        }
        renderSlots();
        saveToLocalStorage();
    }

    function selectSlot(id) {
        activeSlotId = id;
        renderSlots(false);
    }

    function stepActiveSlotRotation(degreeStep) {
        if (!activeSlotId) return;
        const slot = slots.find(s => s.id === activeSlotId);
        if (slot) {
            let current = parseInt(slot.rotation) || 0;
            let newAngle = current + degreeStep;
            // Normalisasi antara -180 dan 180
            if (newAngle > 180) newAngle -= 360;
            if (newAngle < -180) newAngle += 360;
            slot.rotation = newAngle;
            renderSlots(true);
            saveToLocalStorage();
        }
    }

    function setActiveSlotRotation(degree) {
        if (!activeSlotId) return;
        const slot = slots.find(s => s.id === activeSlotId);
        if (slot) {
            slot.rotation = parseInt(degree) || 0;
            renderSlots(true);
            saveToLocalStorage();
        }
    }

    function updateSlotProperty(id, property, value) {
        const slot = slots.find(s => s.id === id);
        if (slot) {
            slot[property] = property === 'label' ? value : parseInt(value) || 0;
            renderSlots(false); // Update box kanvas tanpa me-rebuild input form tabel
            saveToLocalStorage();
        }
    }

    function updateActiveSlotInspector() {
        // Panel inspektur slot telah dihapus dari formulir edit agar serasi dengan create
    }

    // Render kotak slot di kanvas dan perbarui tabel koordinat
    function renderSlots(rebuildTable = true) {
        const layer = document.getElementById('slotsLayer');
        layer.innerHTML = '';

        slots.forEach((slot, idx) => {
            const isActive = slot.id === activeSlotId;
            const box = document.createElement('div');
            
            box.className = `absolute flex flex-col justify-between p-1.5 cursor-move group select-none ${
                isActive 
                    ? 'border-2 border-black bg-emerald-500/35 ring-2 ring-emerald-500 z-30' 
                    : 'border-2 border-emerald-600/80 bg-emerald-500/20 hover:bg-emerald-500/30 z-10'
            }`;

            box.style.left = (slot.x * SCALE) + 'px';
            box.style.top = (slot.y * SCALE) + 'px';
            box.style.width = (slot.width * SCALE) + 'px';
            box.style.height = (slot.height * SCALE) + 'px';
            box.style.transform = `rotate(${slot.rotation || 0}deg)`;
            box.style.transformOrigin = 'center center';

            box.innerHTML = `
                <div class="flex items-center justify-between pointer-events-none gap-1">
                    <span class="bg-black text-white text-[9px] font-mono px-1 py-0.5 font-bold truncate max-w-[140px]">
                        #${slot.order}: ${slot.label}
                    </span>
                    <div class="flex items-center gap-1">
                        ${slot.rotation ? `<span class="bg-emerald-950 text-white text-[8px] font-mono px-1 py-0.2 rounded-full font-bold">⟳ ${slot.rotation}°</span>` : ''}
                        <span class="slot-size text-[8px] font-mono text-emerald-950 font-bold bg-white/90 px-1">
                            ${slot.width}x${slot.height}
                        </span>
                    </div>
                </div>
                <!-- Tombol Rotate: tarik untuk memiringkan slot -->
                <div class="rotate-handle pointer-events-auto absolute -top-7 left-1/2 -translate-x-1/2 w-5 h-5 rounded-full bg-white border border-black cursor-grab flex items-center justify-center shadow-sm hover:bg-[#cdffea] z-40" title="Tarik untuk memiringkan slot (tahan Shift untuk kelipatan 15°)">
                    <svg class="w-3 h-3 pointer-events-none" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5"><path d="M21 12a9 9 0 1 1-3-6.7L21 8"></path><polyline points="21 3 21 8 16 8"></polyline></svg>
                </div>
                <span class="pointer-events-none absolute -top-2 left-1/2 w-px h-2 bg-black"></span>
                <!-- Handle Rotasi & Resize -->
                <div class="flex items-center justify-between pointer-events-none mt-auto">
                    <span class="slot-coord text-[8px] font-mono text-black font-semibold bg-white/70 px-1">
                        (${slot.x}, ${slot.y})
                    </span>
                    <div class="resize-handle pointer-events-auto w-3.5 h-3.5 bg-black border border-white cursor-se-resize" title="Tarik untuk mengubah ukuran slot"></div>
                </div>
            `;

            box.dataset.slotId = slot.id;
            box.addEventListener('mousedown', (e) => startSlotPointerDrag(e, slot));

            layer.appendChild(box);
        });

        if (rebuildTable) {
            renderTable();
        }

        updateHiddenPayload();
    }

    /**
     * Drag / resize slot secara smooth:
     * - Elemen yang tampil langsung digerakkan (tanpa re-render layer saat menggeser).
     * - Perpindahan memakai transform translate() (GPU) & dibatasi per frame via requestAnimationFrame.
     * - Re-render & simpan ke laptop lokal hanya sekali saat mouse dilepas.
     */
    function startSlotPointerDrag(e, slot) {
        if (e.button !== 0) return;
        e.preventDefault();

        const isRotating = !!e.target.closest('.rotate-handle');
        const isResizing = !isRotating && e.target.classList.contains('resize-handle');

        // Aktifkan slot sekali sebelum drag dimulai (bukan setiap gerakan)
        if (activeSlotId !== slot.id) {
            activeSlotId = slot.id;
            renderSlots(false);
        }

        const el = document.querySelector(`#slotsLayer [data-slot-id="${slot.id}"]`);
        if (!el) return;

        const coordEl = el.querySelector('.slot-coord');
        const sizeEl = el.querySelector('.slot-size');
        const rotation = slot.rotation || 0;
        const startX = e.clientX;
        const startY = e.clientY;
        const initialX = slot.x;
        const initialY = slot.y;
        const initialW = slot.width;
        const initialH = slot.height;

        let lastEvent = null;
        let frameId = null;
        let hasMoved = false;

        el.style.transition = 'none';
        el.style.willChange = isResizing ? 'width, height' : 'transform';
        document.body.style.cursor = isRotating ? 'grabbing' : (isResizing ? 'se-resize' : 'move');

        // Titik pusat slot (di layar) sebagai poros rotasi
        const rect = el.getBoundingClientRect();
        const centerX = rect.left + rect.width / 2;
        const centerY = rect.top + rect.height / 2;
        const startAngle = Math.atan2(e.clientY - centerY, e.clientX - centerX) * 180 / Math.PI;

        function applyFrame() {
            frameId = null;
            if (!lastEvent) return;

            const deltaX = (lastEvent.clientX - startX) / SCALE;
            const deltaY = (lastEvent.clientY - startY) / SCALE;

            if (isRotating) {
                const currentAngle = Math.atan2(lastEvent.clientY - centerY, lastEvent.clientX - centerX) * 180 / Math.PI;
                let nextRotation = rotation + (currentAngle - startAngle);
                if (lastEvent.shiftKey) {
                    nextRotation = Math.round(nextRotation / 15) * 15;
                }
                // Normalisasi ke rentang -180 .. 180
                nextRotation = Math.round((((nextRotation + 180) % 360) + 360) % 360 - 180);
                slot.rotation = nextRotation;
                el.style.transform = `rotate(${nextRotation}deg)`;
            } else if (isResizing) {
                slot.width = Math.max(100, Math.min(VIRTUAL_WIDTH - slot.x, Math.round(initialW + deltaX)));
                slot.height = Math.max(100, Math.min(VIRTUAL_HEIGHT - slot.y, Math.round(initialH + deltaY)));
                el.style.width = (slot.width * SCALE) + 'px';
                el.style.height = (slot.height * SCALE) + 'px';
                if (sizeEl) sizeEl.textContent = `${slot.width}x${slot.height}`;
            } else {
                slot.x = Math.max(0, Math.min(VIRTUAL_WIDTH - slot.width, Math.round(initialX + deltaX)));
                slot.y = Math.max(0, Math.min(VIRTUAL_HEIGHT - slot.height, Math.round(initialY + deltaY)));
                const offsetX = (slot.x - initialX) * SCALE;
                const offsetY = (slot.y - initialY) * SCALE;
                el.style.transform = `translate(${offsetX}px, ${offsetY}px) rotate(${rotation}deg)`;
                if (coordEl) coordEl.textContent = `(${slot.x}, ${slot.y})`;
            }

            updateTableInputs(slot.id);
        }

        function onMouseMove(moveEvent) {
            hasMoved = true;
            lastEvent = moveEvent;
            if (frameId === null) {
                frameId = requestAnimationFrame(applyFrame);
            }
        }

        function onMouseUp() {
            window.removeEventListener('mousemove', onMouseMove);
            window.removeEventListener('mouseup', onMouseUp);
            document.body.style.cursor = '';

            if (frameId !== null) {
                cancelAnimationFrame(frameId);
                applyFrame();
            }

            el.style.transition = '';
            el.style.willChange = '';

            if (!hasMoved) return;

            // Commit posisi final sekali, lalu simpan ke laptop lokal (tanpa query realtime ke DB)
            renderSlots(false);
            saveToLocalStorage();
        }

        window.addEventListener('mousemove', onMouseMove);
        window.addEventListener('mouseup', onMouseUp);
    }

    function renderTable() {
        const tbody = document.getElementById('slotsTableBody');
        tbody.innerHTML = '';

        if (slots.length === 0) {
            tbody.innerHTML = '<tr><td colspan="8" class="py-4 text-center text-neutral-400">Belum ada slot. Klik "+ Tambah Slot".</td></tr>';
            return;
        }

        slots.forEach(slot => {
            const isSlotActive = slot.id === activeSlotId;
            const tr = document.createElement('tr');
            tr.className = `transition ${isSlotActive ? 'bg-emerald-50/60 font-medium' : 'hover:bg-neutral-50'}`;
            tr.onclick = (e) => {
                if (e.target.tagName !== 'INPUT' && e.target.tagName !== 'BUTTON') {
                    selectSlot(slot.id);
                }
            };

            tr.innerHTML = `
                <td class="py-2.5 px-3 font-medium">#${slot.order}</td>
                <td class="py-2.5 px-3">
                    <input type="text" value="${slot.label}" onchange="updateSlotProperty(${slot.id}, 'label', this.value)" class="w-32 px-2.5 py-1.5 border border-black text-xs font-sans rounded-[16px] outline-none focus:ring-1 focus:ring-black">
                </td>
                <td class="py-2.5 px-3">
                    <input type="number" id="x_${slot.id}" value="${slot.x}" onchange="updateSlotProperty(${slot.id}, 'x', this.value)" class="w-16 px-2.5 py-1.5 border border-black text-xs rounded-[16px] outline-none focus:ring-1 focus:ring-black">
                </td>
                <td class="py-2.5 px-3">
                    <input type="number" id="y_${slot.id}" value="${slot.y}" onchange="updateSlotProperty(${slot.id}, 'y', this.value)" class="w-16 px-2.5 py-1.5 border border-black text-xs rounded-[16px] outline-none focus:ring-1 focus:ring-black">
                </td>
                <td class="py-2.5 px-3">
                    <input type="number" id="w_${slot.id}" value="${slot.width}" onchange="updateSlotProperty(${slot.id}, 'width', this.value)" class="w-16 px-2.5 py-1.5 border border-black text-xs rounded-[16px] outline-none focus:ring-1 focus:ring-black">
                </td>
                <td class="py-2.5 px-3">
                    <input type="number" id="h_${slot.id}" value="${slot.height}" onchange="updateSlotProperty(${slot.id}, 'height', this.value)" class="w-16 px-2.5 py-1.5 border border-black text-xs rounded-[16px] outline-none focus:ring-1 focus:ring-black">
                </td>
                <td class="py-2.5 px-3">
                    <div class="flex items-center gap-1">
                        <input type="number" id="rot_${slot.id}" value="${slot.rotation || 0}" min="-180" max="180" onchange="updateSlotProperty(${slot.id}, 'rotation', this.value)" class="w-16 px-2 py-1.5 border border-black text-xs rounded-[16px] outline-none focus:ring-1 focus:ring-black font-semibold text-teal-800">
                        <span class="text-neutral-500 text-xs">&deg;</span>
                    </div>
                </td>
                <td class="py-2.5 px-3 text-right">
                    <button type="button" onclick="deleteSlot(${slot.id})" class="text-rose-600 hover:text-rose-800 text-xs font-medium px-2.5 py-1 rounded-full border border-rose-300 hover:bg-rose-50 transition">
                        Hapus
                    </button>
                </td>
            `;
            tbody.appendChild(tr);
        });
    }

    function updateTableInputs(id) {
        const slot = slots.find(s => s.id === id);
        if (slot) {
            const elX = document.getElementById(`x_${id}`);
            const elY = document.getElementById(`y_${id}`);
            const elW = document.getElementById(`w_${id}`);
            const elH = document.getElementById(`h_${id}`);
            const elRot = document.getElementById(`rot_${id}`);
            if (elX) elX.value = slot.x;
            if (elY) elY.value = slot.y;
            if (elW) elW.value = slot.width;
            if (elH) elH.value = slot.height;
            if (elRot) elRot.value = slot.rotation || 0;
        }
    }

    function updateHiddenPayload() {
        const payload = {
            canvas: {
                width: VIRTUAL_WIDTH,
                height: VIRTUAL_HEIGHT,
                background_color: "#ffffff"
            },
            layer_mode: @json($frame->layout_config['layer_mode'] ?? 'photo_on_top'),
            slots: slots
        };
        const input = document.getElementById('layoutConfigInput');
        if (input) {
            input.value = JSON.stringify(payload);
        }
    }

    // Format ukuran byte ke format ramah (Bytes / KB / MB)
    function formatBytes(bytes) {
        if (!bytes || bytes === 0) return '0 Bytes';
        const k = 1024;
        if (bytes < k * 1024) {
            return (bytes / k).toFixed(1) + ' KB';
        }
        return (bytes / (k * 1024)).toFixed(2) + ' MB';
    }

    // Handler ketika file PNG baru diunggah oleh Creator
    function handleImageUpload(event) {
        const file = event.target.files[0];
        const infoBox = document.getElementById('fileInfoBox');
        if (file) {
            const maxBytes = 10 * 1024 * 1024; // 10MB
            const formattedSize = formatBytes(file.size);

            if (file.size > maxBytes) {
                modalAlert({
                    title: 'Ukuran File Terlalu Besar',
                    message: 'Ukuran file frame yang dipilih (' + formattedSize + ') melebihi batas.\nMaksimal ukuran file PNG frame adalah 10 Megabyte.',
                    type: 'error',
                    badge: 'UKURAN MAKSIMAL',
                    confirmText: 'Mengerti'
                });
                event.target.value = '';
                if (infoBox) infoBox.classList.add('hidden');
                return;
            }

            const reader = new FileReader();
            reader.onload = function(e) {
                const img = new Image();
                img.onload = function() {
                    document.getElementById('previewFrameImg').src = e.target.result;
                    document.getElementById('uploadLabel').textContent = `File Baru: ${file.name} (${formattedSize})`;

                    if (infoBox) {
                        infoBox.classList.remove('hidden');
                        document.getElementById('fileInfoName').textContent = file.name;
                        document.getElementById('fileInfoSize').textContent = formattedSize;
                        document.getElementById('fileInfoDimensions').textContent = `${img.naturalWidth || img.width} × ${img.naturalHeight || img.height} px`;
                        const ext = file.name.split('.').pop().toUpperCase();
                        document.getElementById('fileExtBadge').textContent = ext || 'PNG';
                    }
                };
                img.src = e.target.result;
            };
            reader.readAsDataURL(file);
        } else {
            if (infoBox) infoBox.classList.add('hidden');
        }
    }

    // Trigger simpan permanen ke Database HANYA saat tombol "Simpan & Publikasikan Frame" ditekan
    document.getElementById('frameEditorForm').addEventListener('submit', function(e) {
        // 1. Pastikan payload koordinat terbaru dari memori lokal telah masuk ke formulir
        updateHiddenPayload();

        // 2. Beri visual feedback pada tombol Simpan & Publikasikan
        const submitBtn = document.getElementById('submitPublishBtn');
        if (submitBtn) {
            submitBtn.classList.add('opacity-80', 'pointer-events-none');
            submitBtn.innerHTML = `
                <svg class="animate-spin w-4 h-4 mr-2 inline-block text-white" viewBox="0 0 24 24" fill="none">
                    <circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"></circle>
                    <path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8V0C5.373 0 0 5.373 0 12h4zm2 5.291A7.962 7.962 0 014 12H0c0 3.042 1.135 5.824 3 7.938l3-2.647z"></path>
                </svg>
                <span>Menyimpan ke Database &amp; Mempublikasikan...</span>
            `;
        }

        // 3. Bersihkan draft lokal karena proses publish ke DB telah dipicu
        try {
            localStorage.removeItem(STORAGE_KEY);
        } catch (err) {}
    });

    // Inisialisasi awal saat load di laptop pengguna
    document.addEventListener('DOMContentLoaded', () => {
        const recovered = loadFromLocalStorage();
        if (!recovered) {
            handleAspectRatioChange(currentRatio, false);
            saveToLocalStorage(true);
        } else {
            renderSlots();
        }
    });
</script>
@endsection
