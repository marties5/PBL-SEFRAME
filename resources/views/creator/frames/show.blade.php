@extends('layouts.app')
@section('title', 'Live Compositor Preview - ' . $frame->title)

@section('content')
<div class="space-y-10">
    <!-- Breadcrumb & Header (DESIGN.md: Serif-Sans Split & Asymmetric Breathing Room) -->
    <div class="border border-black bg-white p-6 sm:p-8 lg:p-10">
        <div class="flex items-center gap-2 mb-3">
            <a href="{{ route('creator.frames.index') }}" class="text-xs font-mono text-neutral-500 hover:text-black transition inline-flex items-center gap-1.5">
                &larr; Kembali ke Katalog Frame
            </a>
        </div>
        <div class="flex flex-col md:flex-row justify-between items-start md:items-center gap-6">
            <div>
                <div class="flex items-center gap-2 mb-2 flex-wrap">
                    <span class="badge-mint">LIVE COMPOSITOR ENGINE</span>
                    <span class="font-mono text-xs text-neutral-500 uppercase">{{ $frame->slot_count }} FOTO SLOTS</span>
                    <span class="badge-mono bg-white text-[10px]">RASIO {{ $frame->aspect_ratio }}</span>
                </div>
                <h1 class="text-3xl sm:text-4xl text-black tracking-tight">
                    <span class="font-sans font-light">{{ $frame->title }}</span>
                    <span class="font-serif italic font-normal ml-1">Live Canvas.</span>
                </h1>
                <p class="text-xs sm:text-sm text-neutral-500 font-light mt-2 max-w-2xl leading-relaxed">
                    Uji coba penggabungan foto ke dalam slot bingkai transparan menggunakan HTML5 Canvas rendering berbasis WebRTC live preview.
                </p>
            </div>

            <div class="flex items-center gap-3 w-full sm:w-auto flex-shrink-0 flex-wrap">
                <a href="{{ route('creator.frames.edit', $frame) }}" class="btn-secondary btn-sm h-11 px-5">
                    <svg class="w-4 h-4 mr-2" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                        <path d="M12 20h9"></path>
                        <path d="M16.5 3.5a2.121 2.121 0 0 1 3 3L7 19l-4 1 1-4L16.5 3.5z"></path>
                    </svg>
                    <span>Edit Frame &amp; Rotasi</span>
                </a>
                <button type="button" onclick="renderComposite()" class="btn-secondary btn-sm h-11 px-5">
                    <svg class="w-4 h-4 mr-2" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                        <polyline points="23 4 23 10 17 10"></polyline>
                        <polyline points="1 20 1 14 7 14"></polyline>
                        <path d="M3.51 9a9 9 0 0 1 14.85-3.36L23 10M1 14l4.64 4.36A9 9 0 0 0 20.49 15"></path>
                    </svg>
                    Re-Render
                </button>
                <button type="button" onclick="downloadCompositeImage()" class="btn-primary btn-sm h-11 px-5">
                    <svg class="w-4 h-4 mr-2" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                        <path d="M21 15v4a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2v-4"></path>
                        <polyline points="7 10 12 15 17 10"></polyline>
                        <line x1="12" y1="15" x2="12" y2="3"></line>
                    </svg>
                    Unduh Hasil Strip (.PNG)
                </button>
            </div>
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
                            <span class="text-teal-700 font-medium">&bull; LOSSLESS 300 DPI</span>
                        </div>
                    </div>

                    <!-- Tombol Opsi Ganti Contoh Foto & Filter -->
                    <div class="mt-4 pt-4 border-t border-neutral-200 flex flex-wrap items-center justify-between gap-3 text-xs">
                        <div class="flex items-center gap-1.5 flex-wrap">
                            <span class="font-mono text-neutral-500 uppercase font-semibold mr-1">Uji Filter:</span>
                            <button type="button" onclick="changeFilter('normal')" class="btn-secondary btn-sm text-[11px]">
                                Normal
                            </button>
                            <button type="button" onclick="changeFilter('grayscale')" class="btn-secondary btn-sm text-[11px]">
                                B&amp;W
                            </button>
                            <button type="button" onclick="changeFilter('sepia')" class="btn-secondary btn-sm text-[11px]">
                                Vintage
                            </button>
                        </div>

                        <div>
                            <label class="btn-secondary btn-sm cursor-pointer inline-flex items-center gap-1.5">
                                <svg class="w-3.5 h-3.5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                                    <path d="M21 15v4a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2v-4"></path>
                                    <polyline points="17 8 12 3 7 8"></polyline>
                                    <line x1="12" y1="3" x2="12" y2="15"></line>
                                </svg>
                                <span>Ganti Foto Uji</span>
                                <input type="file" accept="image/*" class="hidden" onchange="uploadCustomSamplePhoto(event)">
                            </label>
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
                                <span class="badge-mint">GRATIS</span>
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
                                            <span class="badge-mint text-[9px] px-2 py-0.5">
                                                &circlearrowright; {{ $slot['rotation'] }}&deg;
                                            </span>
                                        @endif
                                        <span class="badge-mono bg-white text-[10px]">
                                            {{ $slot['width'] }} &times; {{ $slot['height'] }} px
                                        </span>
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
                        <a href="{{ route('creator.frames.index') }}" class="btn-secondary btn-sm">
                            &larr; Daftar Frame
                        </a>
                        <a href="{{ route('creator.frames.edit', $frame) }}" class="btn-primary btn-sm">
                            Edit Frame
                        </a>
                    </div>

                    <form method="POST" action="{{ route('creator.frames.destroy', $frame) }}" onsubmit="return confirm('Apakah Anda yakin ingin menghapus frame {{ addslashes($frame->title) }} ini?')">
                        @csrf
                        @method('DELETE')
                        <button type="submit" class="text-rose-600 hover:text-rose-800 text-xs font-medium px-3 py-1.5 rounded-full hover:bg-rose-50 transition">
                            Hapus Frame
                        </button>
                    </form>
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
    let samplePhotos = [];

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

    // Engine Render 2-Layer Compositing
    function renderComposite() {
        const cWidth = layoutConfig?.canvas?.width || 800;
        const cHeight = layoutConfig?.canvas?.height || 1200;

        canvas.width = cWidth;
        canvas.height = cHeight;

        // 1. Layer Dasar: Warna Latar Belakang Kanvas (Putih)
        ctx.fillStyle = layoutConfig?.canvas?.background_color || '#ffffff';
        ctx.fillRect(0, 0, cWidth, cHeight);

        // 2. Layer Tengah: Foto-foto peserta di setiap koordinat slot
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

                // Rotasi slot foto jika ada konfigurasi rotasi
                const centerX = slot.x + (slot.width / 2);
                const centerY = slot.y + (slot.height / 2);
                ctx.translate(centerX, centerY);
                if (slot.rotation) {
                    ctx.rotate((slot.rotation * Math.PI) / 180);
                }

                // Render foto dengan algoritma object-fit: cover (anti-distorsi) terpusat
                drawImageCover(ctx, photo, -slot.width / 2, -slot.height / 2, slot.width, slot.height);
                ctx.restore();
            }
        });

        // 3. Layer Atas: Frame Overlay Transparan (.PNG)
        const overlayImg = new Image();
        overlayImg.crossOrigin = "anonymous";
        overlayImg.src = overlayImageUrl;

        overlayImg.onload = function() {
            ctx.drawImage(overlayImg, 0, 0, cWidth, cHeight);
        };

        overlayImg.onerror = function() {
            console.warn("Gambar frame overlay gagal dimuat, menggunakan placeholder border.");
            ctx.strokeStyle = "#000000";
            ctx.lineWidth = 16;
            ctx.strokeRect(8, 8, cWidth - 16, cHeight - 16);
        };
    }

    function changeFilter(filterName) {
        currentFilter = filterName;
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
                    samplePhotos[0] = customImg;
                    renderComposite();
                };
            };
            reader.readAsDataURL(file);
        }
    }

    function downloadCompositeImage() {
        const link = document.createElement('a');
        link.download = `SEFRAME-preview-{{ Str::slug($frame->title) }}.png`;
        link.href = canvas.toDataURL('image/png', 1.0);
        link.click();
    }

    // Inisialisasi awal saat halaman dibuka
    document.addEventListener('DOMContentLoaded', () => {
        renderComposite();
        @if (session('success'))
            try {
                localStorage.removeItem('seframe_local_frame_create_draft');
                localStorage.removeItem('seframe_local_frame_edit_draft_{{ $frame->id }}');
            } catch (e) {}
        @endif
    });
</script>
@endsection
