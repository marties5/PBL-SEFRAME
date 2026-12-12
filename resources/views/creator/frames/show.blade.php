@extends('layouts.app')
@section('title', 'Live Compositor Preview - ' . $frame->title)

@section('content')
<div class="space-y-10">
    <!-- Action & Toolbar Bar -->
    <div class="border border-black bg-white p-4 sm:p-5 flex flex-col sm:flex-row justify-between items-start sm:items-center gap-4">
        <div class="flex items-center gap-3 flex-wrap text-xs">
            <a href="{{ route('creator.frames.index') }}" class="font-mono text-neutral-500 hover:text-black transition inline-flex items-center gap-1.5 mr-1">
                &larr; Katalog Frame
            </a>
            <x-badge variant="mint">LIVE COMPOSITOR</x-badge>
            <span class="font-sans font-medium text-black text-sm">{{ $frame->title }}</span>
            <span class="font-mono text-neutral-500">({{ $frame->slot_count }} Slot &bull; {{ $frame->aspect_ratio }})</span>
            @if (! $frame->is_active)
                <x-badge variant="warning">DRAF</x-badge>
            @endif
        </div>

        <div class="flex items-center gap-2.5 w-full sm:w-auto justify-end flex-wrap">
            @if ($isOwner || auth()->user()->hasRole('superadmin'))
                <x-button variant="secondary" size="sm" href="{{ route('creator.frames.edit', $frame) }}">
                    <svg class="w-3.5 h-3.5 mr-1.5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                        <path d="M12 20h9"></path>
                        <path d="M16.5 3.5a2.121 2.121 0 0 1 3 3L7 19l-4 1 1-4L16.5 3.5z"></path>
                    </svg>
                    <span>Edit Frame &amp; Rotasi</span>
                </x-button>
            @endif
            <x-button variant="secondary" size="sm" type="button" onclick="renderComposite()">
                <svg class="w-3.5 h-3.5 mr-1.5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                    <polyline points="23 4 23 10 17 10"></polyline>
                    <polyline points="1 20 1 14 7 14"></polyline>
                    <path d="M3.51 9a9 9 0 0 1 14.85-3.36L23 10M1 14l4.64 4.36A9 9 0 0 0 20.49 15"></path>
                </svg>
                <span>Re-Render</span>
            </x-button>
            <x-button size="sm" type="button" onclick="downloadCompositeImage()">
                <svg class="w-3.5 h-3.5 mr-1.5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                    <path d="M21 15v4a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2v-4"></path>
                    <polyline points="7 10 12 15 17 10"></polyline>
                    <line x1="12" y1="15" x2="12" y2="3"></line>
                </svg>
                <span>Unduh Hasil Strip (.PNG)</span>
            </x-button>
        </div>
    </div>

    @if (session('success'))
        <x-alert type="success" class="mb-0">
            {{ session('success') }}
        </x-alert>
    @endif

    <div class="grid grid-cols-1 lg:grid-cols-12 gap-8 items-start">
        <!-- Kolom Kiri: Canvas Compositor Live View (7 Kolom) -->
        <div class="lg:col-span-7 flex flex-col gap-8">
            <div class="border border-black bg-white rounded-none">
                <div class="px-6 py-4 border-b border-black flex items-center justify-between">
                    <h2 class="font-medium text-black text-base font-sans tracking-tight">Hasil Render Photobooth Akhir</h2>
                    <span class="font-mono text-xs text-neutral-500 uppercase">2-LAYER COMPOSITOR</span>
                </div>

                <div class="p-6">
                    <!-- Canvas Display Container with Subtle Pattern Background -->
                    <div class="bg-neutral-100 p-6 border border-black flex flex-col items-center justify-center overflow-x-auto min-h-[480px]" style="background-image: radial-gradient(#d4d4d4 1px, transparent 1px); background-size: 14px 14px;">
                        <!-- HTML5 Canvas yang merender foto di lapisan bawah dan overlay transparan di atasnya -->
                        <canvas 
                            id="compositorCanvas" 
                            width="{{ $frame->layout_config['canvas']['width'] ?? 800 }}" 
                            height="{{ $frame->layout_config['canvas']['height'] ?? 1200 }}"
                            class="max-w-full h-auto max-h-[600px] border border-black bg-white select-none transition-all"
                        ></canvas>

                        <!-- Indicators -->
                        <div class="mt-4 flex flex-wrap items-center justify-between w-full max-w-md text-xs font-mono text-neutral-500 gap-2">
                            <span class="inline-flex items-center gap-1.5">
                                <span class="w-2 h-2 rounded-full bg-teal-500"></span>
                                <span>2-LAYER COMPOSITE READY</span>
                            </span>
                            <span class="text-teal-700 font-medium" id="layerModeBadge">&bull; Z-INDEX: FOTO DI ATAS FRAME</span>
                        </div>
                    </div>

                    <!-- Panel Pengujian Foto Sesi Creator (Solo & Multi-Slot Testing) -->
                    <div class="mt-5 p-4 border border-black bg-neutral-50 rounded-none space-y-3">
                        <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-2 pb-3 border-b border-neutral-200">
                            <div>
                                <div class="flex items-center gap-2">
                                    <span class="w-2 h-2 rounded-full bg-emerald-500 animate-pulse"></span>
                                    <span class="font-mono text-xs uppercase font-bold text-black">PENGUJIAN SESI FOTO MANDIRI (SOLO CREATOR)</span>
                                </div>
                                <p class="text-[11px] text-neutral-500 font-light mt-0.5">
                                    Uji kesesuaian posisi &amp; proporsi bingkai hanya dengan foto Anda sendiri tanpa perlu menunggu partisipan lain.
                                </p>
                            </div>

                            <!-- Mode Terapkan Foto -->
                            <div class="flex items-center gap-2 text-xs font-mono">
                                <label class="inline-flex items-center gap-1.5 cursor-pointer bg-white px-2.5 py-1 border border-black">
                                    <input type="checkbox" id="applyToAllSlots" checked class="accent-black w-3.5 h-3.5" onchange="toggleApplyAll(this)">
                                    <span class="text-[11px]">Terapkan ke Semua Slot</span>
                                </label>
                            </div>
                        </div>

                        <!-- Bar Susunan Z-Index & Filter -->
                        <div class="flex flex-wrap items-center justify-between gap-3 text-xs pt-1 pb-2 border-b border-neutral-200">
                            <!-- Susunan Z-Index Layer -->
                            <div class="flex items-center gap-1.5 flex-wrap">
                                <span class="font-mono text-neutral-500 uppercase font-semibold mr-1">Z-Index Layer:</span>
                                <x-button size="sm" class="text-[11px] h-8 px-3" type="button" onclick="setLayerMode('photo_on_top')" id="layer-btn-photo-top" title="Tampilkan foto di atas gambar frame (berguna jika file gambar frame tidak memiliki lubang transparan)">
                                    Foto di Atas Frame
                                </x-button>
                                <x-button variant="secondary" size="sm" class="text-[11px] h-8 px-3" type="button" onclick="setLayerMode('frame_on_top')" id="layer-btn-frame-top" title="Tampilkan frame di atas foto (memerlukan gambar PNG dengan lubang transparan)">
                                    Frame di Atas Foto (Overlay)
                                </x-button>
                            </div>

                            <!-- Filter Cepat -->
                            <div class="flex items-center gap-1.5 flex-wrap">
                                <span class="font-mono text-neutral-500 uppercase font-semibold mr-1">Filter:</span>
                                <x-button size="sm" class="text-[11px] h-8 px-3" type="button" onclick="changeFilter('normal')" id="filter-btn-normal">
                                    Normal
                                </x-button>
                                <x-button variant="secondary" size="sm" class="text-[11px] h-8 px-3" type="button" onclick="changeFilter('grayscale')" id="filter-btn-grayscale">
                                    B&amp;W
                                </x-button>
                                <x-button variant="secondary" size="sm" class="text-[11px] h-8 px-3" type="button" onclick="changeFilter('sepia')" id="filter-btn-sepia">
                                    Vintage
                                </x-button>
                            </div>
                        </div>

                        <!-- Bar Aksi Unggah & Kamera -->
                        <div class="flex flex-wrap items-center justify-between gap-3 text-xs pt-1">

                            <!-- Tombol Unggah Foto & Kamera Webcam -->
                            <div class="flex items-center gap-2 flex-wrap">
                                <!-- Pilih Slot Sasaran (Jika tidak centang semua) -->
                                <div id="targetSlotWrapper" class="hidden flex items-center gap-1.5">
                                    <span class="font-mono text-[11px] text-neutral-500 uppercase">Target:</span>
                                    <select id="targetSlotSelect" class="h-8 px-2 text-[11px] font-mono bg-white border border-black outline-none">
                                        @foreach ($frame->layout_config['slots'] ?? [] as $slot)
                                            <option value="{{ $loop->index }}">Slot {{ $slot['order'] ?? $loop->iteration }} ({{ $slot['label'] ?? 'Foto' }})</option>
                                        @endforeach
                                    </select>
                                </div>

                                <!-- Tombol Buka Kamera Webcam -->
                                <x-button variant="secondary" size="sm" class="h-8 px-3 gap-1.5" type="button" onclick="openWebcamModal()" title="Ambil foto selfie langsung via kamera laptop">
                                    <svg class="w-3.5 h-3.5 text-rose-600" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                                        <path d="M23 19a2 2 0 0 1-2 2H3a2 2 0 0 1-2-2V8a2 2 0 0 1 2-2h4l2-3h6l2 3h4a2 2 0 0 1 2 2z"></path>
                                        <circle cx="12" cy="13" r="4"></circle>
                                    </svg>
                                    <span>Gunakan Kamera Laptop</span>
                                </x-button>

                                <!-- Tombol Upload Foto File -->
                                <label class="btn-primary btn-sm h-8 px-3 cursor-pointer inline-flex items-center gap-1.5" title="Unggah foto uji dari laptop">
                                    <svg class="w-3.5 h-3.5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                                        <path d="M21 15v4a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2v-4"></path>
                                        <polyline points="17 8 12 3 7 8"></polyline>
                                        <line x1="12" y1="3" x2="12" y2="15"></line>
                                    </svg>
                                    <span>Ganti Foto Uji</span>
                                    <input type="file" accept="image/*" class="hidden" onchange="uploadCustomSamplePhoto(event)">
                                </label>

                                <!-- Reset ke Dummy -->
                                <x-button variant="secondary" size="sm" class="h-8 px-2.5 text-neutral-600 hover:text-black" type="button" onclick="resetToDummyPhotos()" title="Kembalikan ke contoh foto default">
                                    Reset
                                </x-button>
                            </div>
                        </div>

                        <!-- Status Foto Aktif -->
                        <div id="activePhotoStatus" class="hidden pt-2 text-[11px] font-mono text-emerald-800 flex items-center gap-1.5 border-t border-neutral-200">
                            <span class="w-2 h-2 rounded-full bg-emerald-600"></span>
                            <span id="activePhotoStatusText">Foto uji pribadi aktif pada seluruh slot frame.</span>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <!-- Kolom Kanan: Rincian Metadata & Konfigurasi Slot (5 Kolom) -->
        <div class="lg:col-span-5 flex flex-col gap-8">
            <div class="border border-black bg-white rounded-none">
                <div class="px-6 py-4 border-b border-black">
                    <h2 class="font-medium text-black text-base font-sans tracking-tight">Spesifikasi &amp; Slot Layout</h2>
                </div>

                <div class="p-6 space-y-4 text-xs font-sans">
                    <div class="flex justify-between items-center py-2.5 border-b border-neutral-200">
                        <span class="font-mono text-neutral-500 uppercase font-semibold">Kreator:</span>
                        <span class="font-medium text-black">{{ $frame->creator->name ?? 'Studio Creator' }}</span>
                    </div>

                    <div class="flex justify-between items-center py-2.5 border-b border-neutral-200">
                        <span class="font-mono text-neutral-500 uppercase font-semibold">Rasio Aspek:</span>
                        <span class="font-mono font-medium text-black">{{ $frame->aspect_ratio }}</span>
                    </div>

                    <div class="flex justify-between items-center py-2.5 border-b border-neutral-200">
                        <span class="font-mono text-neutral-500 uppercase font-semibold">Harga Poin:</span>
                        <span class="font-mono text-black">
                            @if ($frame->isFree())
                                <x-badge variant="mint">GRATIS</x-badge>
                            @else
                                <span class="inline-flex items-center gap-1 px-2.5 py-0.5 rounded-full text-[10px] font-mono uppercase tracking-wider border border-amber-400 bg-amber-50 text-amber-800 font-semibold">
                                    {{ $frame->price_points }} POIN
                                </span>
                            @endif
                        </span>
                    </div>

                    <div class="flex justify-between items-center py-2.5 border-b border-neutral-200">
                        <span class="font-mono text-neutral-500 uppercase font-semibold">Dimensi Kanvas:</span>
                        <span class="font-mono text-black">
                            {{ $frame->layout_config['canvas']['width'] ?? 800 }} &times; {{ $frame->layout_config['canvas']['height'] ?? 1200 }} px
                        </span>
                    </div>

                    <div class="py-2">
                        <span class="font-mono text-neutral-500 uppercase font-semibold block mb-2.5">
                            Slot Koordinat Aktif ({{ count($frame->layout_config['slots'] ?? []) }} Slot):
                        </span>
                        <div class="space-y-2">
                            @foreach ($frame->layout_config['slots'] ?? [] as $slot)
                                <div class="p-3 bg-neutral-50 border border-neutral-200 font-mono text-[11px] flex justify-between items-center hover:bg-neutral-100 transition">
                                    <div>
                                        <span class="font-medium text-black">#{{ $slot['order'] ?? $loop->iteration }}: {{ $slot['label'] ?? 'Slot' }}</span>
                                        <div class="text-neutral-500 text-[10px] mt-0.5">
                                            x: {{ $slot['x'] }}px &bull; y: {{ $slot['y'] }}px &bull; Rotasi: {{ $slot['rotation'] ?? 0 }}&deg;
                                        </div>
                                    </div>
                                    <div class="flex items-center gap-1.5">
                                        @if(!empty($slot['rotation']))
                                            <x-badge variant="mint" class="text-[9px] px-2 py-0.5 inline-flex items-center gap-1">
                                                <svg class="w-2.5 h-2.5 text-teal-800" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                                                    <path d="M21.5 2v6h-6M21.34 15.57a10 10 0 1 1-.57-8.38l5.67-5.67"/>
                                                </svg>
                                                <span>{{ $slot['rotation'] }}&deg;</span>
                                            </x-badge>
                                        @endif
                                        <x-badge class="bg-white text-[10px]">
                                            {{ $slot['width'] }} &times; {{ $slot['height'] }} px
                                        </x-badge>
                                    </div>
                                </div>
                            @endforeach
                        </div>
                    </div>

                    @if ($frame->description)
                        <div class="pt-3 border-t border-neutral-200">
                            <span class="font-mono text-neutral-500 uppercase font-semibold block mb-1">Deskripsi:</span>
                            <p class="text-neutral-600 leading-relaxed font-light">{{ $frame->description }}</p>
                        </div>
                    @endif
                </div>

                <div class="px-6 py-4 bg-neutral-50 border-t border-black flex items-center justify-between gap-3">
                    <div class="flex items-center gap-2">
                        <x-button variant="secondary" size="sm" href="{{ route('creator.frames.index') }}">
                            &larr; Daftar Frame
                        </x-button>
                        @if ($isOwner || auth()->user()->hasRole('superadmin'))
                            <x-button size="sm" href="{{ route('creator.frames.edit', $frame) }}">
                                Edit Frame
                            </x-button>
                        @endif
                    </div>

                    @if ($isOwner || auth()->user()->hasRole('superadmin'))
                        <form method="POST" action="{{ route('creator.frames.destroy', $frame) }}" data-confirm="Apakah Anda yakin ingin menghapus frame '{{ addslashes($frame->title) }}'? Tindakan ini tidak dapat dibatalkan." data-confirm-title="Hapus Frame" data-confirm-danger="true" data-confirm-button="Ya, Hapus Frame">
                            @csrf
                            @method('DELETE')
                            <button type="submit" class="text-rose-600 hover:text-rose-800 text-xs font-medium px-3 py-1.5 rounded-full hover:bg-rose-50 transition">
                                Hapus Frame
                            </button>
                        </form>
                    @endif
                </div>
            </div>
        </div>
    <!-- Modal Webcam Live Capture untuk Creator Solo Testing -->
    <div id="webcamModal" class="hidden fixed inset-0 z-50 bg-black/70 flex items-center justify-center p-4">
        <div class="bg-white border border-black max-w-lg w-full p-6 space-y-4 shadow-2xl">
            <div class="flex items-center justify-between pb-3 border-b border-black">
                <div class="flex items-center gap-2">
                    <span class="w-2.5 h-2.5 rounded-full bg-rose-500 animate-ping"></span>
                    <h3 class="font-sans font-medium text-base text-black">Ambil Foto Selfie Uji Coba</h3>
                </div>
                <button type="button" onclick="closeWebcamModal()" class="text-neutral-500 hover:text-black font-mono text-xl leading-none">&times;</button>
            </div>

            <div class="relative bg-black aspect-video flex items-center justify-center overflow-hidden border border-black">
                <video id="webcamVideo" autoplay playsinline class="w-full h-full object-cover transform -scale-x-100"></video>
                <div id="webcamCountdown" class="hidden absolute inset-0 bg-black/50 flex items-center justify-center text-white text-7xl font-mono font-bold">
                    3
                </div>
            </div>

            <div class="flex items-center justify-between gap-3 pt-2">
                <span class="text-xs text-neutral-500 font-mono">
                    Foto dimasukkan ke: <strong id="webcamTargetText" class="text-black">Semua Slot Frame</strong>
                </span>

                <div class="flex items-center gap-2">
                    <x-button variant="secondary" size="sm" type="button" onclick="closeWebcamModal()">
                        Batal
                    </x-button>
                    <x-button size="sm" class="gap-1.5" type="button" onclick="takeWebcamSnapshot()" id="snapBtn">
                        <svg class="w-3.5 h-3.5 text-rose-300" viewBox="0 0 24 24" fill="currentColor">
                            <circle cx="12" cy="12" r="8"></circle>
                        </svg>
                        <span>Jepret Foto (3 Detik)</span>
                    </x-button>
                </div>
            </div>
        </div>
    </div>
</div>

<!-- Compositor Canvas JavaScript -->
<script>
    const layoutConfig = @json($frame->layout_config);
    const overlayImageUrl = "{{ $frame->overlay_url }}";

    const canvas = document.getElementById('compositorCanvas');
    const ctx = canvas.getContext('2d');

    let currentFilter = 'normal';
    // Default mode: 'frame_on_top' agar bingkai PNG berlubang transparan membungkus foto secara presisi
    let layerMode = layoutConfig?.layer_mode || 'frame_on_top';
    let samplePhotos = [];

    // Preload & Cache Objek Gambar Frame
    const overlayImg = new Image();
    overlayImg.crossOrigin = "anonymous";
    let overlayLoaded = false;
    overlayImg.onload = function() {
        overlayLoaded = true;
        renderComposite();
    };
    overlayImg.onerror = function() {
        console.warn("Gambar frame overlay gagal dimuat, menggunakan placeholder border.");
        overlayLoaded = false;
        renderComposite();
    };
    overlayImg.src = overlayImageUrl;

    // Buat foto contoh berwarna untuk simulasi wajah peserta
    function createDummyPhoto(name, bgColor, textColor) {
        const tempCanvas = document.createElement('canvas');
        tempCanvas.width = 700;
        tempCanvas.height = 460;
        const tCtx = tempCanvas.getContext('2d');

        // Background
        tCtx.fillStyle = bgColor;
        tCtx.fillRect(0, 0, tempCanvas.width, tempCanvas.height);

        // Pattern / Siluet
        tCtx.fillStyle = "rgba(0, 0, 0, 0.05)";
        tCtx.beginPath();
        tCtx.arc(350, 200, 120, 0, Math.PI * 2);
        tCtx.fill();
        tCtx.beginPath();
        tCtx.arc(350, 420, 180, 0, Math.PI * 2);
        tCtx.fill();

        // Label
        tCtx.fillStyle = textColor;
        tCtx.font = "bold 32px monospace";
        tCtx.textAlign = "center";
        tCtx.fillText(name, 350, 220);

        tCtx.font = "16px monospace";
        tCtx.fillStyle = "rgba(0, 0, 0, 0.5)";
        tCtx.fillText("SAMPLE LIVE WEBRTC CAPTURE", 350, 260);

        return tempCanvas;
    }

    samplePhotos = [
        createDummyPhoto("PARTISIPAN 1 (HOST)", "#e0f2fe", "#0369a1"),
        createDummyPhoto("PARTISIPAN 2 (GUEST)", "#fef3c7", "#b45309"),
        createDummyPhoto("PARTISIPAN 3", "#f3e8ff", "#7e22ce"),
        createDummyPhoto("PARTISIPAN 4", "#dcfce7", "#15803d"),
    ];

    /**
     * Algoritma object-fit: cover untuk HTML5 Canvas
     * Mempertahankan aspect ratio asli foto peserta agar TIDAK GEPENG/terdistorsi,
     * secara otomatis melakukan center-crop sesuai ukuran slot.
     */
    function drawImageCover(targetCtx, img, dx, dy, dWidth, dHeight) {
        const imgWidth = img.naturalWidth || img.videoWidth || img.width;
        const imgHeight = img.naturalHeight || img.videoHeight || img.height;

        const imgRatio = imgWidth / imgHeight;
        const targetRatio = dWidth / dHeight;

        let sX = 0, sY = 0, sWidth = imgWidth, sHeight = imgHeight;

        if (imgRatio > targetRatio) {
            sWidth = imgHeight * targetRatio;
            sX = (imgWidth - sWidth) / 2;
        } else {
            sHeight = imgWidth / targetRatio;
            sY = (imgHeight - sHeight) / 2;
        }

        targetCtx.drawImage(img, sX, sY, sWidth, sHeight, dx, dy, dWidth, dHeight);
    }

    // Fungsi Render Gambar Frame Desain
    function drawFrame(cWidth, cHeight) {
        if (overlayLoaded && overlayImg.naturalWidth > 0) {
            ctx.drawImage(overlayImg, 0, 0, cWidth, cHeight);
        } else if (!overlayLoaded) {
            ctx.strokeStyle = "#000000";
            ctx.lineWidth = 16;
            ctx.strokeRect(8, 8, cWidth - 16, cHeight - 16);
        }
    }

    // Fungsi Render Foto-foto Uji Coba pada Setiap Koordinat Slot
    function drawSlotPhotos() {
        const slots = layoutConfig?.slots || [];
        slots.forEach((slot, index) => {
            const photo = samplePhotos[index % samplePhotos.length];
            if (photo) {
                ctx.save();
                // Terapkan filter foto
                if (currentFilter === 'grayscale') {
                    ctx.filter = 'grayscale(100%) contrast(1.1)';
                } else if (currentFilter === 'sepia') {
                    ctx.filter = 'sepia(80%) contrast(1.05)';
                } else {
                    ctx.filter = 'none';
                }

                // Rotasi slot foto jika ada konfigurasi rotasi, lalu clip mengikuti kotak terotasi
                const centerX = slot.x + (slot.width / 2);
                const centerY = slot.y + (slot.height / 2);
                ctx.translate(centerX, centerY);
                if (slot.rotation) {
                    ctx.rotate((slot.rotation * Math.PI) / 180);
                }

                ctx.beginPath();
                ctx.rect(-slot.width / 2, -slot.height / 2, slot.width, slot.height);
                ctx.clip();

                // Render foto dengan algoritma object-fit: cover (anti-distorsi) terpusat
                drawImageCover(ctx, photo, -slot.width / 2, -slot.height / 2, slot.width, slot.height);
                ctx.restore();
            }
        });
    }

    // Engine Render 2-Layer Compositing Berbasis Kontrol Z-Index
    function renderComposite() {
        const cWidth = layoutConfig?.canvas?.width || 800;
        const cHeight = layoutConfig?.canvas?.height || 1200;

        canvas.width = cWidth;
        canvas.height = cHeight;

        // 1. Layer Dasar: Warna Latar Belakang Kanvas (Putih)
        ctx.fillStyle = layoutConfig?.canvas?.background_color || '#ffffff';
        ctx.fillRect(0, 0, cWidth, cHeight);

        if (layerMode === 'photo_on_top') {
            // LOGIKA Z-INDEX 1: FOTO DI ATAS FRAME (Underlay / Template Latar)
            // Gambar frame PNG digambar lebih dulu di bawah foto
            drawFrame(cWidth, cHeight);
            // Lalu foto-foto ujicoba digambar DI ATAS gambar frame
            drawSlotPhotos();
        } else {
            // LOGIKA Z-INDEX 2: FRAME DI ATAS FOTO (Overlay Transparan)
            // Foto-foto digambar lebih dulu di bawah
            drawSlotPhotos();
            // Lalu gambar frame transparan digambar DI ATAS foto
            drawFrame(cWidth, cHeight);
        }
    }

    function setLayerMode(mode) {
        layerMode = mode;
        const btnPhotoTop = document.getElementById('layer-btn-photo-top');
        const btnFrameTop = document.getElementById('layer-btn-frame-top');
        const badge = document.getElementById('layerModeBadge');

        if (btnPhotoTop && btnFrameTop) {
            if (mode === 'photo_on_top') {
                btnPhotoTop.className = 'btn-primary btn-sm text-[11px] h-8 px-3';
                btnFrameTop.className = 'btn-secondary btn-sm text-[11px] h-8 px-3';
                if (badge) badge.textContent = '• Z-INDEX: FOTO DI ATAS FRAME';
            } else {
                btnPhotoTop.className = 'btn-secondary btn-sm text-[11px] h-8 px-3';
                btnFrameTop.className = 'btn-primary btn-sm text-[11px] h-8 px-3';
                if (badge) badge.textContent = '• Z-INDEX: FRAME DI ATAS FOTO (OVERLAY)';
            }
        }

        renderComposite();
    }

    let applyToAllSlots = true;
    let webcamStream = null;

    function toggleApplyAll(checkbox) {
        applyToAllSlots = checkbox.checked;
        const targetWrapper = document.getElementById('targetSlotWrapper');
        const webcamTargetText = document.getElementById('webcamTargetText');
        if (targetWrapper) {
            targetWrapper.classList.toggle('hidden', applyToAllSlots);
        }
        if (webcamTargetText) {
            webcamTargetText.textContent = applyToAllSlots ? 'Semua Slot Frame' : 'Slot Terpilih';
        }
    }

    function changeFilter(filterName) {
        currentFilter = filterName;
        ['normal', 'grayscale', 'sepia'].forEach(f => {
            const btn = document.getElementById(`filter-btn-${f}`);
            if (btn) {
                if (f === filterName) {
                    btn.className = 'btn-primary btn-sm text-[11px] h-8 px-3';
                } else {
                    btn.className = 'btn-secondary btn-sm text-[11px] h-8 px-3';
                }
            }
        });
        renderComposite();
    }

    function applyImageToSlots(imgObj, sourceName = 'Foto Uji') {
        const slotCount = layoutConfig?.slots?.length || 2;
        const statusBox = document.getElementById('activePhotoStatus');
        const statusText = document.getElementById('activePhotoStatusText');

        if (applyToAllSlots) {
            for (let i = 0; i < slotCount; i++) {
                samplePhotos[i] = imgObj;
            }
            if (statusBox && statusText) {
                statusBox.classList.remove('hidden');
                statusText.textContent = `${sourceName} berhasil diterapkan ke semua ${slotCount} slot bingkai.`;
            }
        } else {
            const targetSelect = document.getElementById('targetSlotSelect');
            const targetIndex = targetSelect ? parseInt(targetSelect.value, 10) : 0;
            samplePhotos[targetIndex] = imgObj;
            if (statusBox && statusText) {
                statusBox.classList.remove('hidden');
                statusText.textContent = `${sourceName} berhasil diterapkan pada Slot ${targetIndex + 1}.`;
            }
        }

        renderComposite();
    }

    function uploadCustomSamplePhoto(event) {
        const file = event.target.files[0];
        if (file) {
            const reader = new FileReader();
            reader.onload = function(e) {
                const customImg = new Image();
                customImg.src = e.target.result;
                customImg.onload = function() {
                    applyImageToSlots(customImg, `File "${file.name}"`);
                };
            };
            reader.readAsDataURL(file);
        }
    }

    function resetToDummyPhotos() {
        samplePhotos = [
            createDummyPhoto("PARTISIPAN 1 (HOST)", "#e0f2fe", "#0369a1"),
            createDummyPhoto("PARTISIPAN 2 (GUEST)", "#fef3c7", "#b45309"),
            createDummyPhoto("PARTISIPAN 3", "#f3e8ff", "#7e22ce"),
            createDummyPhoto("PARTISIPAN 4", "#dcfce7", "#15803d"),
        ];
        const statusBox = document.getElementById('activePhotoStatus');
        if (statusBox) statusBox.classList.add('hidden');
        renderComposite();
    }

    // Modal Webcam Controls
    function openWebcamModal() {
        const modal = document.getElementById('webcamModal');
        const video = document.getElementById('webcamVideo');
        const countdownEl = document.getElementById('webcamCountdown');
        const snapBtn = document.getElementById('snapBtn');

        if (countdownEl) countdownEl.classList.add('hidden');
        if (snapBtn) {
            snapBtn.disabled = false;
            snapBtn.innerHTML = `
                <svg class="w-3.5 h-3.5 text-rose-300" viewBox="0 0 24 24" fill="currentColor">
                    <circle cx="12" cy="12" r="8"></circle>
                </svg>
                <span>Jepret Foto (3 Detik)</span>
            `;
        }

        if (navigator.mediaDevices && navigator.mediaDevices.getUserMedia) {
            navigator.mediaDevices.getUserMedia({ video: { width: { ideal: 1280 }, height: { ideal: 720 }, facingMode: "user" } })
                .then(stream => {
                    webcamStream = stream;
                    video.srcObject = stream;
                    modal.classList.remove('hidden');
                })
                .catch(err => {
                    console.error("Gagal membuka kamera:", err);
                    modalAlert({
                        title: 'Akses Kamera Ditolak',
                        message: 'Tidak dapat mengakses kamera laptop Anda. Pastikan izin kamera telah diberikan di peramban (browser).',
                        type: 'error',
                        confirmText: 'Mengerti'
                    });
                });
        } else {
            modalAlert({
                title: 'Peramban Tidak Mendukung',
                message: 'Peramban Anda saat ini tidak mendukung akses kamera WebRTC.',
                type: 'warning',
                confirmText: 'Tutup'
            });
        }
    }

    function closeWebcamModal() {
        const modal = document.getElementById('webcamModal');
        const video = document.getElementById('webcamVideo');
        if (webcamStream) {
            webcamStream.getTracks().forEach(track => track.stop());
            webcamStream = null;
        }
        if (video) video.srcObject = null;
        if (modal) modal.classList.add('hidden');
    }

    function takeWebcamSnapshot() {
        const video = document.getElementById('webcamVideo');
        const countdownEl = document.getElementById('webcamCountdown');
        const snapBtn = document.getElementById('snapBtn');

        if (!video || !webcamStream) return;

        snapBtn.disabled = true;
        let count = 3;
        countdownEl.textContent = count;
        countdownEl.classList.remove('hidden');

        const timer = setInterval(() => {
            count--;
            if (count > 0) {
                countdownEl.textContent = count;
            } else {
                clearInterval(timer);
                countdownEl.classList.add('hidden');

                // Capture snapshot ke canvas (mirroring horizontal)
                const snapCanvas = document.createElement('canvas');
                snapCanvas.width = video.videoWidth || 1280;
                snapCanvas.height = video.videoHeight || 720;
                const snapCtx = snapCanvas.getContext('2d');

                snapCtx.save();
                snapCtx.translate(snapCanvas.width, 0);
                snapCtx.scale(-1, 1);
                snapCtx.drawImage(video, 0, 0, snapCanvas.width, snapCanvas.height);
                snapCtx.restore();

                const snapImg = new Image();
                snapImg.src = snapCanvas.toDataURL('image/png');
                snapImg.onload = function() {
                    applyImageToSlots(snapImg, 'Foto Kamera Laptop');
                    closeWebcamModal();
                };
            }
        }, 1000);
    }

    function downloadCompositeImage() {
        const link = document.createElement('a');
        link.download = `SEFRAME-preview-{{ Str::slug($frame->title) }}.png`;
        link.href = canvas.toDataURL('image/png', 1.0);
        link.click();
    }

    // Inisialisasi awal saat halaman dibuka
    document.addEventListener('DOMContentLoaded', () => {
        setLayerMode(layerMode);
        @if (session('success'))
            try {
                localStorage.removeItem('seframe_local_frame_create_draft');
                localStorage.removeItem('seframe_local_frame_edit_draft_{{ $frame->id }}');
            } catch (e) {}
        @endif
    });
</script>
@endsection
