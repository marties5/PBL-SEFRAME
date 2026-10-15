@extends('layouts.app')
@section('title', 'Edit Frame & Rotasi Slot - ' . $frame->title)

@section('content')
<div class="space-y-10">
    <!-- Breadcrumb & Header (DESIGN.md: Serif-Sans Split & Asymmetric Breathing Room) -->
    <div class="border border-black bg-white p-6 sm:p-8 lg:p-10">
        <div class="flex items-center gap-2 mb-3">
            <a href="{{ route('creator.frames.show', $frame) }}" class="text-xs font-mono text-neutral-500 hover:text-black transition inline-flex items-center gap-1.5">
                &larr; Kembali ke Pratinjau Frame
            </a>
            <span class="text-neutral-300">&bull;</span>
            <a href="{{ route('creator.frames.index') }}" class="text-xs font-mono text-neutral-500 hover:text-black transition inline-flex items-center gap-1.5">
                Katalog Frame
            </a>
        </div>
        <div class="flex flex-col md:flex-row justify-between items-start md:items-center gap-6">
            <div>
                <div class="flex items-center gap-2 mb-2 flex-wrap">
                    <span class="badge-mint">MODE EDIT KREATOR</span>
                    <span class="font-mono text-xs text-neutral-500 uppercase tracking-wider">ROTASI &amp; SLOT ENGINE</span>
                    <span class="badge-mono bg-white text-[10px]">ID: #{{ $frame->id }}</span>
                </div>
                <h1 class="text-3xl sm:text-4xl text-black tracking-tight">
                    <span class="font-sans font-light">Edit Desain Frame &amp;</span>
                    <span class="font-serif italic font-normal ml-1">Konfigurasi Rotasi.</span>
                </h1>
                <p class="text-xs sm:text-sm text-neutral-500 font-light mt-2 max-w-2xl leading-relaxed">
                    Ubah tata letak bingkai foto, tambahkan slot baru, atur sudut kemiringan (rotasi derajat), atau ganti file gambar overlay frame.
                </p>
            </div>

            <div class="flex items-center gap-3 w-full sm:w-auto flex-shrink-0">
                <a href="{{ route('creator.frames.show', $frame) }}" class="btn-secondary btn-sm h-11 px-5">
                    Batalkan &amp; Lihat Preview
                </a>
            </div>
        </div>
    </div>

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

    <form method="POST" action="{{ route('creator.frames.update', $frame) }}" enctype="multipart/form-data" id="frameEditorForm">
        @csrf
        @method('PUT')

        <div class="grid grid-cols-1 lg:grid-cols-12 gap-8 items-start">
            <!-- Kolom Kiri: Visual Canvas Slot Editor & Rotasi (7 Kolom) -->
            <div class="lg:col-span-7 flex flex-col gap-8">
                <div class="border border-black bg-white rounded-none">
                    <div class="px-6 py-4 border-b border-black flex items-center justify-between flex-wrap gap-3">
                        <div class="flex items-center gap-3">
                            <h2 class="font-medium text-black text-base font-sans tracking-tight">Kanvas Penata Slot &amp; Rotasi</h2>
                            <span id="canvasDimensionBadge" class="font-mono text-xs text-neutral-500 uppercase">
                                {{ $frame->layout_config['canvas']['width'] ?? 800 }} &times; {{ $frame->layout_config['canvas']['height'] ?? 1200 }} PX
                            </span>
                        </div>

                        <!-- Tombol Rotasi Orientasi Kanvas -->
                        <button type="button" onclick="rotateCanvasOrientation()" class="btn-secondary btn-sm text-[11px] gap-1.5" title="Putar orientasi kanvas 90 derajat antara Portrait dan Landscape">
                            <svg class="w-3.5 h-3.5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                                <path d="M21.5 2v6h-6M21.34 15.57a10 10 0 1 1-.57-8.38l5.67-5.67"></path>
                            </svg>
                            <span>Putar Orientasi Kanvas 90&deg;</span>
                        </button>
                    </div>

                    <div class="p-6">
                        <!-- Banner Pemulihan Draft Lokal (Muncul otomatis jika ada data perpindahan lokasi tersimpan di laptop) -->
                        <div id="localDraftAlert" class="hidden mb-6 p-4 border border-black bg-[#cdffea]/50 flex flex-col sm:flex-row items-start sm:items-center justify-between gap-3">
                            <div class="flex items-start gap-2.5">
                                <span class="w-2.5 h-2.5 rounded-full bg-emerald-600 mt-1 flex-shrink-0 animate-pulse"></span>
                                <div>
                                    <p class="font-mono text-xs font-bold uppercase tracking-wider text-black">
                                        Draft Posisi Frame Terdeteksi di Laptop Anda
                                    </p>
                                    <p class="text-xs text-neutral-700 font-light mt-0.5">
                                        Perpindahan lokasi terakhir dipulihkan dari memori laptop Anda (<span id="draftTimestamp" class="font-mono font-medium"></span>). Data ini <strong>belum tersimpan di database</strong> sampai Anda menekan <em>"Simpan &amp; Publikasikan Frame"</em>.
                                    </p>
                                </div>
                            </div>
                            <div class="flex items-center gap-2 flex-shrink-0">
                                <button type="button" onclick="clearLocalStorageDraft(true)" class="btn-secondary btn-sm text-[11px] h-8 px-3">
                                    Reset ke Konfigurasi Server
                                </button>
                            </div>
                        </div>

                        <!-- Bar Status Penyimpanan Lokal Laptop (Real-Time Local Only Tanpa Realtime ke DB) -->
                        <div class="mb-6 p-3.5 bg-neutral-50 border border-black flex flex-col sm:flex-row items-start sm:items-center justify-between gap-3 text-xs">
                            <div class="flex items-center gap-2.5">
                                <span id="localStatusDot" class="w-2.5 h-2.5 rounded-full bg-emerald-500 flex-shrink-0"></span>
                                <div>
                                    <span class="font-mono font-semibold uppercase text-black text-[11px]">
                                        Mode Penyimpanan: <span class="text-emerald-700">Lokal Laptop User</span>
                                    </span>
                                    <span class="text-neutral-400 mx-1.5">&bull;</span>
                                    <span id="localStatusText" class="text-neutral-600 font-light text-[11px]">
                                        Perpindahan lokasi otomatis disimpan di memori laptop lokal (tanpa query realtime ke DB).
                                    </span>
                                </div>
                            </div>
                            <div class="flex items-center gap-3 font-mono text-[11px] text-neutral-500 flex-shrink-0">
                                <span id="localSaveTime" class="badge-mono bg-white text-[10px]">Siap</span>
                                <button type="button" onclick="clearLocalStorageDraft(true)" class="text-[10px] text-rose-600 hover:text-rose-800 underline uppercase" title="Hapus draft lokal dan kembali ke setelan server">
                                    Reset Draft
                                </button>
                            </div>
                        </div>

                        <!-- Toolbar Cepat: Preset Slot & Tambah Bingkai -->
                        <div class="flex flex-wrap items-center justify-between gap-3 mb-6 pb-4 border-b border-neutral-200">
                            <div class="flex items-center gap-2 flex-wrap">
                                <span class="text-[11px] font-mono text-neutral-500 uppercase font-semibold mr-1">Preset Bingkai:</span>
                                <button type="button" onclick="applyPreset('duo')" class="btn-secondary btn-sm text-[11px]">
                                    2 Slot Duo
                                </button>
                                <button type="button" onclick="applyPreset('strip3')" class="btn-secondary btn-sm text-[11px]">
                                    3 Slot Strip
                                </button>
                                <button type="button" onclick="applyPreset('tiltedArtsy')" class="btn-secondary btn-sm text-[11px] bg-emerald-50 text-teal-800">
                                    &circlearrowright; Duo Miring Artsy (-6&deg;/+6&deg;)
                                </button>
                                <button type="button" onclick="applyPreset('polaroidTilt')" class="btn-secondary btn-sm text-[11px]">
                                    Polaroid Miring (-5&deg;)
                                </button>
                                <button type="button" onclick="applyPreset('grid4')" class="btn-secondary btn-sm text-[11px]">
                                    4 Slot (2x2)
                                </button>
                            </div>

                            <div class="flex items-center gap-2">
                                <button type="button" onclick="addNewSlot()" class="btn-primary btn-sm gap-1.5">
                                    <svg class="w-3.5 h-3.5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                                        <line x1="12" y1="5" x2="12" y2="19"></line>
                                        <line x1="5" y1="12" x2="19" y2="12"></line>
                                    </svg>
                                    <span>+ Tambah Slot Bingkai</span>
                                </button>
                            </div>
                        </div>

                        <!-- Panel Inspektur Rotasi Slot Aktif -->
                        <div id="activeSlotInspector" class="mb-5 p-4 bg-neutral-50 border border-black flex flex-col md:flex-row items-start md:items-center justify-between gap-4">
                            <div>
                                <div class="flex items-center gap-2">
                                    <span class="w-2 h-2 rounded-full bg-teal-500"></span>
                                    <span id="inspectorSlotTitle" class="font-mono text-xs uppercase font-bold text-black">PILIH SLOT DI KANVAS</span>
                                </div>
                                <span class="text-[11px] text-neutral-500 font-light mt-0.5 block">
                                    Klik salah satu kotak slot di kanvas untuk mengatur sudut rotasi dan dimensi secara langsung.
                                </span>
                            </div>

                            <!-- Kontrol Sudut Rotasi Cepat -->
                            <div class="flex items-center gap-2 flex-wrap">
                                <button type="button" onclick="stepActiveSlotRotation(-15)" class="btn-secondary btn-sm text-[11px] px-2.5" title="Putar ke kiri 15 derajat">
                                    &larr; -15&deg;
                                </button>
                                <button type="button" onclick="stepActiveSlotRotation(15)" class="btn-secondary btn-sm text-[11px] px-2.5" title="Putar ke kanan 15 derajat">
                                    +15&deg; &rarr;
                                </button>
                                <button type="button" onclick="stepActiveSlotRotation(-90)" class="btn-secondary btn-sm text-[11px] px-2.5" title="Putar -90 derajat">
                                    -90&deg;
                                </button>
                                <button type="button" onclick="stepActiveSlotRotation(90)" class="btn-secondary btn-sm text-[11px] px-2.5" title="Putar +90 derajat">
                                    +90&deg;
                                </button>
                                <button type="button" onclick="setActiveSlotRotation(0)" class="btn-secondary btn-sm text-[11px] px-2.5" title="Tegakkan slot (0 derajat)">
                                    0&deg; Tegak
                                </button>
                            </div>
                        </div>

                        <!-- Area Interactive Viewport Kanvas (Flat Hairline Wrapper) -->
                        <div class="relative bg-neutral-100 border border-black p-6 flex items-center justify-center overflow-x-auto min-h-[540px]" style="background-image: radial-gradient(#d4d4d4 1px, transparent 1px); background-size: 14px 14px;">
                            <!-- Frame Canvas Container (Dimensi Skala Otomatis 400x600 px) -->
                            <div 
                                id="canvasContainer" 
                                class="relative bg-white border border-black overflow-hidden select-none flex-shrink-0 transition-all shadow-none"
                                style="width: 400px; height: 600px;"
                            >
                                <!-- Layer 0: Background Transparan Grid Pattern -->
                                <div class="absolute inset-0 opacity-20 pointer-events-none" style="background-image: radial-gradient(#000 1px, transparent 1px); background-size: 16px 16px;"></div>

                                <!-- Layer 1: Slot Rectangles (Interactive Drag, Resize, & Rotate) -->
                                <div id="slotsLayer" class="absolute inset-0"></div>

                                <!-- Layer 2: Overlay Image Preview -->
                                <img 
                                    id="previewFrameImg" 
                                    src="{{ $frame->overlay_url }}" 
                                    alt="Frame Preview" 
                                    class="absolute inset-0 w-full h-full object-contain pointer-events-none z-20"
                                    onerror="this.src='{{ asset('storage/frames/seframe-duo-strip.png') }}'"
                                />

                                <!-- Watermark Helper Indicator -->
                                <div class="absolute bottom-3 right-3 z-30 pointer-events-none">
                                    <span id="canvasScaleBadge" class="badge-mono bg-white text-[9px] px-2 py-0.5">
                                        KANVAS: {{ $frame->layout_config['canvas']['width'] ?? 800 }} &times; {{ $frame->layout_config['canvas']['height'] ?? 1200 }} px
                                    </span>
                                </div>
                            </div>
                        </div>

                        <div class="mt-4 flex flex-wrap items-center justify-between text-xs text-neutral-500 font-mono gap-2">
                            <span class="inline-flex items-center gap-1.5">
                                <span class="w-2 h-2 rounded-full bg-emerald-500"></span>
                                <span>Klik slot untuk memilih &bull; Geser untuk memindahkan &bull; Tarik sudut untuk ukuran &bull; Atur rotasi (&deg;) pada tabel atau slider.</span>
                            </span>
                        </div>
                    </div>
                </div>

                <!-- Tabel Inspeksi & Modifikasi Koordinat & Rotasi Slot -->
                <div class="border border-black bg-white rounded-none">
                    <div class="px-6 py-4 border-b border-black flex items-center justify-between">
                        <div>
                            <h2 class="font-medium text-black text-base font-sans tracking-tight">Daftar Slot, Posisi, &amp; Sudut Rotasi</h2>
                            <p class="text-xs text-neutral-500 font-light mt-0.5">Semua perubahan koordinat dan rotasi akan langsung diuji pada live render.</p>
                        </div>
                        <span class="font-mono text-xs text-neutral-500 uppercase">PRECISION ENGINE</span>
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
                                    <!-- Rendered dynamically via JavaScript -->
                                </tbody>
                            </table>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Kolom Kanan: Upload File & Properti Frame (5 Kolom) -->
            <div class="lg:col-span-5 flex flex-col gap-8">
                <div class="border border-black bg-white rounded-none">
                    <div class="px-6 py-4 border-b border-black">
                        <h2 class="font-medium text-black text-base font-sans tracking-tight">Properti Desain &amp; File Frame</h2>
                    </div>

                    <div class="p-6 space-y-6">
                        <!-- Upload Image Input (Opsional saat Edit) -->
                        <div class="form-group mb-0">
                            <div class="flex items-center justify-between mb-2">
                                <label class="block font-mono text-[11px] uppercase tracking-wider font-semibold text-neutral-700">
                                    Ganti File Frame PNG (Opsional)
                                </label>
                                <span class="badge-mint text-[9px]">FILE SAAT INI TERPASANG</span>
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
                                    <div class="w-10 h-10 rounded-full bg-white border border-black flex items-center justify-center mb-2">
                                        <svg class="w-5 h-5 text-neutral-600" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.75">
                                            <path d="M21 15v4a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2v-4"></path>
                                            <polyline points="17 8 12 3 7 8"></polyline>
                                            <line x1="12" y1="3" x2="12" y2="15"></line>
                                        </svg>
                                    </div>
                                    <span class="text-xs font-semibold text-black" id="uploadLabel">
                                        Klik untuk mengganti gambar PNG transparan baru
                                    </span>
                                    <span class="text-[10px] text-neutral-500 mt-1">
                                        Biarkan kosong jika tetap menggunakan gambar frame saat ini.
                                    </span>
                                </div>
                            </div>
                        </div>

                        <!-- Input Judul (DESIGN.md: rounded.md 16px) -->
                        <div>
                            <label for="title" class="block font-mono text-[11px] uppercase tracking-wider font-semibold text-neutral-700 mb-2">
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

                        <!-- Input Rasio & Harga -->
                        <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                            <div>
                                <label for="aspect_ratio" class="block font-mono text-[11px] uppercase tracking-wider font-semibold text-neutral-700 mb-2">
                                    Rasio Aspek <span class="text-rose-600">*</span>
                                </label>
                                <select 
                                    name="aspect_ratio" 
                                    id="aspect_ratio" 
                                    class="w-full h-11 px-4 text-sm bg-white border border-black font-sans text-black rounded-[16px] outline-none focus:ring-1 focus:ring-black transition cursor-pointer"
                                    required
                                >
                                    <option value="2:3" {{ old('aspect_ratio', $frame->aspect_ratio) === '2:3' ? 'selected' : '' }}>2:3 (Standar 4R / Duo)</option>
                                    <option value="1:3" {{ old('aspect_ratio', $frame->aspect_ratio) === '1:3' ? 'selected' : '' }}>1:3 (Strip Vertikal)</option>
                                    <option value="1:1" {{ old('aspect_ratio', $frame->aspect_ratio) === '1:1' ? 'selected' : '' }}>1:1 (Persegi / Polaroid)</option>
                                    <option value="16:9" {{ old('aspect_ratio', $frame->aspect_ratio) === '16:9' ? 'selected' : '' }}>16:9 (Landscape)</option>
                                </select>
                            </div>

                            <div>
                                <label for="price_points" class="block font-mono text-[11px] uppercase tracking-wider font-semibold text-neutral-700 mb-2">
                                    Harga Poin <span class="text-rose-600">*</span>
                                </label>
                                <input 
                                    type="number" 
                                    name="price_points" 
                                    id="price_points" 
                                    value="{{ old('price_points', $frame->price_points) }}" 
                                    min="0"
                                    class="w-full h-11 px-4 text-sm bg-white border border-black font-sans text-black rounded-[16px] outline-none focus:ring-1 focus:ring-black transition"
                                    required 
                                />
                                <span class="text-[10px] text-neutral-500 mt-1 block">0 = Gratis untuk semua user</span>
                            </div>
                        </div>

                        <!-- Deskripsi -->
                        <div>
                            <label for="description" class="block font-mono text-[11px] uppercase tracking-wider font-semibold text-neutral-700 mb-2">
                                Deskripsi / Cerita Desain
                            </label>
                            <textarea 
                                name="description" 
                                id="description" 
                                rows="3" 
                                placeholder="Keterangan tema frame, panduan gaya foto, atau rekomendasi pose..."
                                class="w-full p-4 text-sm bg-white border border-black font-sans text-black rounded-[16px] outline-none focus:ring-1 focus:ring-black transition"
                            >{{ old('description', $frame->description) }}</textarea>
                        </div>

                        <!-- Checkbox Status Aktif -->
                        <div class="pt-2">
                            <label class="flex items-center gap-2.5 cursor-pointer text-xs select-none">
                                <input type="checkbox" name="is_active" value="1" {{ old('is_active', $frame->is_active) ? 'checked' : '' }} class="w-4 h-4 accent-black rounded-none cursor-pointer">
                                <span class="font-medium text-black">Publikasikan frame ini di katalog bilik foto studio</span>
                            </label>
                        </div>

                        <!-- Hidden Input untuk JSON Layout Config -->
                        <input type="hidden" name="layout_config" id="layoutConfigInput" value="{{ old('layout_config', '') }}" />

                        <!-- Submit Button (Pill Button per DESIGN.md) -->
                        <div class="pt-4 border-t border-black space-y-3">
                            <div class="p-3 bg-neutral-50 border border-neutral-200 text-xs text-neutral-600 font-light flex items-start gap-2">
                                <svg class="w-4 h-4 text-emerald-600 flex-shrink-0 mt-0.5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                                    <path d="M22 11.08V12a10 10 0 1 1-5.93-9.14"></path>
                                    <polyline points="22 4 12 14.01 9 11.01"></polyline>
                                </svg>
                                <span class="leading-relaxed">
                                    Perpindahan posisi frame diamankan di laptop Anda terlebih dahulu. Data baru akan dipublikasikan dan disimpan permanen ke Database saat Anda menekan tombol di bawah.
                                </span>
                            </div>

                            <button type="submit" id="submitPublishBtn" class="btn-primary w-full h-12 text-sm justify-center gap-2">
                                <svg class="w-4 h-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                                    <path d="M19 21H5a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2h11l5 5v11a2 2 0 0 1-2 2z"></path>
                                    <polyline points="17 21 17 13 7 13 7 21"></polyline>
                                    <polyline points="7 3 7 8 15 8"></polyline>
                                </svg>
                                <span>Simpan &amp; Publikasikan Frame</span>
                            </button>

                            <a href="{{ route('creator.frames.show', $frame) }}" class="btn-secondary w-full h-11 text-xs justify-center text-center">
                                Batal &amp; Kembali ke Halaman Pratinjau
                            </a>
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

    // Dimensi Kanvas Virtual (300 DPI Standar)
    let VIRTUAL_WIDTH = {{ $frame->layout_config['canvas']['width'] ?? 800 }};
    let VIRTUAL_HEIGHT = {{ $frame->layout_config['canvas']['height'] ?? 1200 }};
    let SCALE = 400 / VIRTUAL_WIDTH;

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

    // Jika slots kosong, beri 2 default slot
    if (slots.length === 0) {
        slots = [
            { id: 1, order: 1, label: "Slot 1 (Atas)", x: 50, y: 95, width: 700, height: 460, rotation: 0 },
            { id: 2, order: 2, label: "Slot 2 (Bawah)", x: 50, y: 610, width: 700, height: 460, rotation: 0 }
        ];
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
     * Simpan proses perpindahan lokasi frame ke memori lokal laptop user (localStorage)
     * Tanpa melakukan koneksi realtime / query ke Database.
     */
    function saveToLocalStorage(isSilent = false) {
        try {
            const timeNow = new Date();
            const timeFormatted = timeNow.toLocaleTimeString('id-ID', { hour: '2-digit', minute: '2-digit', second: '2-digit' });
            const payload = {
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
            const text = document.getElementById('localStatusText');
            if (!isSilent && dot && text) {
                dot.classList.remove('bg-emerald-500');
                dot.classList.add('bg-teal-400', 'scale-125');
                text.textContent = 'Perpindahan posisi frame diamankan di laptop lokal (tanpa akses DB).';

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
                            VIRTUAL_WIDTH = parsedOld.canvas.width || 800;
                            VIRTUAL_HEIGHT = parsedOld.canvas.height || 1200;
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

                if (data.canvas && data.canvas.width && data.canvas.height) {
                    VIRTUAL_WIDTH = data.canvas.width;
                    VIRTUAL_HEIGHT = data.canvas.height;

                    const container = document.getElementById('canvasContainer');
                    if (container) {
                        if (VIRTUAL_WIDTH > VIRTUAL_HEIGHT) {
                            SCALE = 500 / VIRTUAL_WIDTH;
                            container.style.width = '500px';
                            container.style.height = (VIRTUAL_HEIGHT * SCALE) + 'px';
                        } else {
                            SCALE = 400 / VIRTUAL_WIDTH;
                            container.style.width = '400px';
                            container.style.height = (VIRTUAL_HEIGHT * SCALE) + 'px';
                        }
                    }

                    const badgeDim = document.getElementById('canvasDimensionBadge');
                    if (badgeDim) badgeDim.textContent = `${VIRTUAL_WIDTH} × ${VIRTUAL_HEIGHT} PX`;
                    const badgeScale = document.getElementById('canvasScaleBadge');
                    if (badgeScale) badgeScale.textContent = `KANVAS: ${VIRTUAL_WIDTH} × ${VIRTUAL_HEIGHT} px`;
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
    function clearLocalStorageDraft(confirmReset = true) {
        if (confirmReset) {
            if (!confirm('Apakah Anda ingin membuang editan posisi lokal di laptop ini dan kembali ke konfigurasi yang tersimpan di server?')) {
                return;
            }
        }

        try {
            localStorage.removeItem(STORAGE_KEY);
        } catch (e) {}

        const alertEl = document.getElementById('localDraftAlert');
        if (alertEl) alertEl.classList.add('hidden');

        VIRTUAL_WIDTH = DEFAULT_VIRTUAL_WIDTH;
        VIRTUAL_HEIGHT = DEFAULT_VIRTUAL_HEIGHT;
        SCALE = 400 / VIRTUAL_WIDTH;

        const container = document.getElementById('canvasContainer');
        if (container) {
            if (VIRTUAL_WIDTH > VIRTUAL_HEIGHT) {
                SCALE = 500 / VIRTUAL_WIDTH;
                container.style.width = '500px';
                container.style.height = (VIRTUAL_HEIGHT * SCALE) + 'px';
            } else {
                SCALE = 400 / VIRTUAL_WIDTH;
                container.style.width = '400px';
                container.style.height = (VIRTUAL_HEIGHT * SCALE) + 'px';
            }
        }

        const badgeDim = document.getElementById('canvasDimensionBadge');
        if (badgeDim) badgeDim.textContent = `${VIRTUAL_WIDTH} × ${VIRTUAL_HEIGHT} PX`;
        const badgeScale = document.getElementById('canvasScaleBadge');
        if (badgeScale) badgeScale.textContent = `KANVAS: ${VIRTUAL_WIDTH} × ${VIRTUAL_HEIGHT} px`;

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
        updateActiveSlotInspector();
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
            updateActiveSlotInspector();
            saveToLocalStorage();
        }
    }

    function updateActiveSlotInspector() {
        const slot = slots.find(s => s.id === activeSlotId);
        const titleEl = document.getElementById('inspectorSlotTitle');
        if (slot) {
            titleEl.textContent = `SLOT AKTIF #${slot.order}: ${slot.label.toUpperCase()} (${slot.rotation || 0}°)`;
        } else {
            titleEl.textContent = 'PILIH SLOT DI KANVAS';
        }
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
        updateActiveSlotInspector();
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
                updateActiveSlotInspector();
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
            tbody.innerHTML = '<tr><td colspan="8" class="py-4 text-center text-neutral-400">Belum ada slot bingkai. Klik "+ Tambah Slot Bingkai".</td></tr>';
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
            slots: slots
        };
        const input = document.getElementById('layoutConfigInput');
        if (input) {
            input.value = JSON.stringify(payload);
        }
    }

    // Handler ketika file PNG baru diunggah oleh Creator
    function handleImageUpload(event) {
        const file = event.target.files[0];
        if (file) {
            const reader = new FileReader();
            reader.onload = function(e) {
                document.getElementById('previewFrameImg').src = e.target.result;
                document.getElementById('uploadLabel').textContent = `File Baru: ${file.name}`;
            };
            reader.readAsDataURL(file);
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
        renderSlots();
        if (!recovered) {
            saveToLocalStorage(true);
        }
    });
</script>
@endsection
