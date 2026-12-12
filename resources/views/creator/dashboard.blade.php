@extends('layouts.app')
@section('title', 'Dashboard Creator - Studio Desain Frame')

@section('content')
<div class="space-y-10">

    <!-- 2 Key Creator Metrics (Flat Hairline Cards per DESIGN.md) -->
    <div class="grid grid-cols-1 sm:grid-cols-2 gap-4 sm:gap-6">
        <x-stat-card 
            title="TEMPLAT DITERBITKAN"
            :value="$totalFrames . ' Bingkai'"
            :subtext="$activeFrames . ' Publik aktif, ' . $draftFrames . ' Draf pengujian'"
            :badge="$totalFrames > 0 ? 'ONLINE' : 'OFFLINE'"
            badgeType="mint"
            :footer="$draftFrames === 0 ? 'STATUS: SEMUA AKTIF' : 'STATUS: ' . $activeFrames . ' AKTIF, ' . $draftFrames . ' DRAF'"
        />

        <x-stat-card 
            title="TOTAL DIGUNAKAN"
            :value="number_format($totalUsage, 0, ',', '.') . ' Sesi'"
            :subtext="$weeklyGain > 0 ? '+' . $weeklyGain . ' sesi dalam 7 hari terakhir' : 'Total sesi photobooth pada frame Anda'"
            :badge="$totalUsage > 0 ? 'AKTIF' : 'BELUM ADA'"
            :badgeType="$totalUsage > 0 ? 'mint' : 'mono'"
            :footer="'TOTAL SLOT: ' . $totalSlots . ' TITIK KOORDINAT'"
        />

        <x-stat-card 
            title="ROYALTI TOKEN"
            :value="number_format($totalRoyaltyTokens, 0, ',', '.') . ' Token'"
            :subtext="'Siap ditukar: ' . number_format($balance['available_tokens'] ?? 0, 0, ',', '.') . ' token (' . $paidSessionsCount . ' sesi berbayar)'"
            :badge="($balance['available_tokens'] ?? 0) > 0 ? 'SIAP CAIR' : 'EARNED'"
            :badgeType="($balance['available_tokens'] ?? 0) > 0 ? 'mint' : 'mono'"
            footer="PENUKARAN TOKEN KE REKENING"
        />

        <x-stat-card 
            title="FOTO DIHASILKAN"
            :value="number_format($totalPhotosGenerated, 0, ',', '.') . ' Foto HD'"
            subtext="Total foto HD terkompilasi di frame Anda"
            :badge="$totalPhotosGenerated > 0 ? 'PRODUKTIF' : 'SIAP PAKAI'"
            :badgeType="$totalPhotosGenerated > 0 ? 'mint' : 'mono'"
            footer="RENDERING: 300 DPI LOSSLESS"
        />
    </div>

    <!-- Banner Cepat Penukaran Token Royalti -->
    <div class="border border-black bg-white p-6 sm:p-8 flex flex-col md:flex-row md:items-center justify-between gap-5">
        <div>
            <div class="flex items-center gap-2 mb-2">
                <x-badge variant="mint">CREATOR PAYOUT</x-badge>
                <span class="font-mono text-[11px] text-neutral-500 uppercase">SALDO DOMPET AKTIF: {{ number_format($balance['wallet_balance'] ?? 0, 0, ',', '.') }} TOKEN</span>
            </div>
            <h2 class="font-sans font-medium text-lg sm:text-xl text-black">Tukarkan Token Royalti Menjadi Pencairan Dana</h2>
            <p class="text-xs sm:text-sm text-neutral-600 font-light mt-1">
                Tersedia <strong>{{ number_format($balance['available_tokens'] ?? 0, 0, ',', '.') }} token</strong> bebas yang siap diajukan ke Admin SEFRAME lengkap dengan transparansi status transfer &amp; bukti resi.
            </p>
        </div>
        <div class="shrink-0">
            <x-button href="{{ route('creator.payouts.index') }}">
                Tukarkan Token &amp; Riwayat &rarr;
            </x-button>
        </div>
    </div>

    <!-- Creator Frame Library -->
    <div class="border border-black bg-white p-6 sm:p-8 lg:p-10">
        <div class="flex flex-col sm:flex-row justify-between items-start sm:items-center gap-4 mb-8 pb-5 border-b border-black">
            <div>
                <h2 class="font-sans font-medium text-xl sm:text-2xl text-black tracking-tight">Katalog Templat Karyamu</h2>
                <p class="text-xs sm:text-sm text-neutral-500 font-light mt-1">Daftar desain frame yang telah Anda unggah, dilengkapi ringkasan rasio, slot, dan aksi pengujian</p>
            </div>
            <div class="flex items-center gap-3">
                <x-button size="sm" class="flex-shrink-0" href="{{ route('creator.frames.select-ratio') }}">
                    + Buat Frame Baru
                </x-button>
                <x-button variant="secondary" size="sm" class="flex-shrink-0" href="{{ route('creator.frames.index') }}">
                    Lihat Semua Frame ({{ $totalFrames }}) &rarr;
                </x-button>
            </div>
        </div>

        <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-6">
            @forelse ($frames as $frame)
                <div class="border border-black bg-white rounded-none flex flex-col justify-between overflow-hidden transition-colors hover:bg-neutral-50/50">
                    <div>
                        <!-- Visual Mockup Canvas with Compositor (Bingkai Foto di atas Foto Frame) -->
                        <div class="relative bg-neutral-100 p-6 border-b border-black flex items-center justify-center min-h-[240px] max-h-[280px] overflow-hidden" style="background-image: radial-gradient(#d4d4d4 1px, transparent 1px); background-size: 14px 14px;">
                            <!-- Kanvas Live Mockup: Foto di bawah, Bingkai di atas -->
                            <canvas 
                                id="frameCanvas-{{ $frame->id }}" 
                                class="dash-frame-canvas max-h-[200px] w-auto border border-black bg-white shadow-sm select-none"
                                data-id="{{ $frame->id }}"
                                data-overlay="{{ $frame->overlay_url }}"
                                data-width="{{ $frame->layout_config['canvas']['width'] ?? 800 }}"
                                data-height="{{ $frame->layout_config['canvas']['height'] ?? 1200 }}"
                                data-slots="{{ json_encode($frame->layout_config['slots'] ?? []) }}"
                            ></canvas>

                            <img 
                                id="fallbackImg-{{ $frame->id }}"
                                src="{{ $frame->overlay_url }}" 
                                alt="{{ $frame->title }}" 
                                class="max-h-[200px] w-auto object-contain border border-black bg-white shadow-none hidden"
                                onerror="this.onerror=null; this.src='{{ asset('images/default-photo.jpg') }}';"
                            />

                            <!-- Top Badges -->
                            <div class="absolute top-3 left-3 flex flex-col gap-1">
                                <x-badge class="bg-white text-[10px]">{{ $frame->slot_count }} SLOT FOTO</x-badge>
                                <x-badge class="bg-white text-[10px]">RASIO {{ $frame->aspect_ratio }}</x-badge>
                            </div>
                            <div class="absolute top-3 right-3">
                                @if ($frame->is_active)
                                    <x-badge variant="mint">PUBLIK</x-badge>
                                @else
                                    <x-badge class="bg-neutral-200 text-neutral-700">DRAF</x-badge>
                                @endif
                            </div>

                            <div class="absolute bottom-2 right-2">
                                <span class="bg-black text-white text-[9px] font-mono font-bold px-2 py-0.5 shadow-[1px_1px_0px_#ffffff]">
                                    BINGKAI DI ATAS FOTO
                                </span>
                            </div>
                        </div>

                        <!-- Card Body -->
                        <div class="p-6">
                            <div class="flex items-start justify-between gap-2 mb-2">
                                <h3 class="font-medium text-base text-black font-sans line-clamp-1" title="{{ $frame->title }}">
                                    {{ $frame->title }}
                                </h3>
                                @if ($frame->isFree())
                                    <x-badge variant="mint" class="text-[9px] flex-shrink-0">GRATIS</x-badge>
                                @else
                                    <span class="inline-flex items-center px-2 py-0.5 rounded-full text-[9px] font-mono uppercase border border-amber-400 bg-amber-50 text-amber-800 font-semibold flex-shrink-0">
                                        {{ $frame->price_points }} POIN
                                    </span>
                                @endif
                            </div>
                            <p class="text-xs text-neutral-500 font-sans font-light line-clamp-2 mb-4 leading-relaxed">
                                {{ $frame->description ?: 'Frame photobooth dengan ' . $frame->slot_count . ' slot penempatan foto WebRTC.' }}
                            </p>
                            <div class="flex items-center justify-between text-xs font-mono text-neutral-500 pt-3 border-t border-neutral-100">
                                <span class="text-black font-semibold">
                                    {{ $frame->layout_config['canvas']['width'] ?? 800 }} &times; {{ $frame->layout_config['canvas']['height'] ?? 1200 }} px
                                </span>
                                <span class="text-teal-700 font-semibold inline-flex items-center gap-1">
                                    <svg class="w-3.5 h-3.5 text-teal-700" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                                        <path d="M23 19a2 2 0 0 1-2 2H3a2 2 0 0 1-2-2V8a2 2 0 0 1 2-2h4l2-3h6l2 3h4a2 2 0 0 1 2 2z"/>
                                        <circle cx="12" cy="13" r="4"/>
                                    </svg>
                                    <span>{{ $frame->sessions_count ?? 0 }} Sesi Dipakai</span>
                                </span>
                            </div>
                        </div>
                    </div>

                    <!-- Card Footer Actions -->
                    <div class="px-6 py-4 border-t border-neutral-200 bg-neutral-50/50 flex items-center justify-between gap-2">
                        <x-button size="sm" class="flex-1 text-center justify-center gap-1.5" href="{{ route('creator.frames.show', $frame) }}" title="Uji Coba Live Compositing">
                            <svg class="w-3.5 h-3.5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                                <polygon points="5 3 19 12 5 21 5 3"></polygon>
                            </svg>
                            <span>Uji Coba</span>
                        </x-button>
                        <x-button variant="secondary" size="sm" class="flex-1 text-center justify-center gap-1.5" href="{{ route('creator.frames.edit', $frame) }}" title="Ubah Nama, Slot, dan Desain">
                            <svg class="w-3.5 h-3.5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                                <path d="M11 4H4a2 2 0 0 0-2 2v14a2 2 0 0 0 2 2h14a2 2 0 0 0 2-2v-7"></path>
                                <path d="M18.5 2.5a2.121 2.121 0 0 1 3 3L12 15l-4 1 1-4 9.5-9.5z"></path>
                            </svg>
                            <span>Edit Frame</span>
                        </x-button>
                    </div>
                </div>
            @empty
                <div class="col-span-full border border-black bg-white p-12 text-center flex flex-col items-center justify-center">
                    <div class="w-14 h-14 rounded-full border border-black bg-neutral-50 flex items-center justify-center mb-4">
                        <svg class="w-7 h-7 text-neutral-600" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.5">
                            <rect x="3" y="3" width="18" height="18" rx="2" ry="2"></rect>
                            <circle cx="8.5" cy="8.5" r="1.5"></circle>
                            <polyline points="21 15 16 10 5 21"></polyline>
                        </svg>
                    </div>
                    <h3 class="font-medium text-lg text-black mb-1">Belum Ada Desain Frame Terdaftar</h3>
                    <p class="text-xs sm:text-sm text-neutral-500 font-light max-w-md mb-6 leading-relaxed">
                        Anda belum memiliki desain frame. Mulai rancang templat frame pertama Anda dan atur koordinat slot foto secara visual.
                    </p>
                    <x-button href="{{ route('creator.frames.select-ratio') }}">
                        + Rancang Frame Pertama
                    </x-button>
                </div>
            @endforelse
        </div>
    </div>

    <!-- Section: Panduan Spesifikasi Desain Frame (DESIGN.md: 40px top / 32px sides / 62px bottom) -->
    <div class="border border-black bg-white p-6 sm:p-8 lg:p-10">
        <div class="mb-8 pb-5 border-b border-black">
            <x-badge class="mb-2">SPESIFIKASI &amp; STANDAR TEKNIS</x-badge>
            <h2 class="font-sans font-medium text-xl sm:text-2xl text-black tracking-tight mt-1">
                Panduan Pembuatan Templat Frame Kanvas SEFRAME
            </h2>
            <p class="text-xs sm:text-sm text-neutral-500 font-light mt-1 max-w-3xl leading-relaxed">
                Untuk memastikan hasil akhir photobooth tajam, presisi, dan tidak terdistorsi saat dirender di bilik foto peserta, ikuti standar teknis berikut sebelum mengunggah.
            </p>
        </div>

        <div class="grid grid-cols-1 md:grid-cols-3 gap-6">
            <!-- Pilar 1: Resolusi & Format -->
            <div class="p-6 sm:p-8 border border-black bg-white flex flex-col justify-between">
                <div>
                    <div class="w-10 h-10 border border-black bg-neutral-50 rounded-full flex items-center justify-center font-mono font-medium text-sm mb-5">
                        01
                    </div>
                    <h3 class="font-medium text-base text-black mb-2 font-sans">Dimensi &amp; Alpha Transparan</h3>
                    <p class="text-xs text-neutral-600 leading-relaxed font-light mb-5">
                        Gunakan file gambar berformat <strong class="text-black font-medium">.PNG 24-bit atau .SVG</strong> dengan area slot foto transparan (alpha channel 100%). Resolusi yang disarankan adalah <strong class="text-black font-medium">800 &times; 1200 px</strong> (rasio 2:3) atau <strong class="text-black font-medium">1200 &times; 1800 px</strong> untuk kualitas cetak lossless 300 DPI.
                    </p>
                </div>
                <div class="pt-4 border-t border-neutral-200 font-mono text-[11px] text-neutral-500">
                    FORMAT: PNG TRANSPARAN &bull; MAKS 10MB
                </div>
            </div>

            <!-- Pilar 2: Slot Koordinat & Object-Fit -->
            <div class="p-6 sm:p-8 border border-black bg-white flex flex-col justify-between">
                <div>
                    <div class="w-10 h-10 border border-black bg-neutral-50 rounded-full flex items-center justify-center font-mono font-medium text-sm mb-5">
                        02
                    </div>
                    <h3 class="font-medium text-base text-black mb-2 font-sans">Interactive Slot Coordinates</h3>
                    <p class="text-xs text-neutral-600 leading-relaxed font-light mb-5">
                        Tentukan posisi slot foto dengan menggeser kotak di <strong class="text-black font-medium">Visual Slot Editor</strong>. Engine Compositor kami secara otomatis menerapkan algoritma <strong class="text-black font-medium">object-fit: cover center-crop</strong>, sehingga foto peserta tidak akan terdistorsi meskipun kamera berbeda rasio.
                    </p>
                </div>
                <div class="pt-4 border-t border-neutral-200 font-mono text-[11px] text-teal-700 font-medium">
                    AUTO CENTER-CROP &bull; ANTI-DISTORSI
                </div>
            </div>

            <!-- Pilar 3: Monetisasi & Lisensi -->
            <div class="p-6 sm:p-8 border border-black bg-white flex flex-col justify-between">
                <div>
                    <div class="w-10 h-10 border border-black bg-neutral-50 rounded-full flex items-center justify-center font-mono font-medium text-sm mb-5">
                        03
                    </div>
                    <h3 class="font-medium text-base text-black mb-2 font-sans">Distribusi &amp; Harga Poin</h3>
                    <p class="text-xs text-neutral-600 leading-relaxed font-light mb-5">
                        Pilih status <strong class="text-black font-medium">Gratis (0 Poin)</strong> agar templatmu dapat diakses semua pengguna, atau tetapkan tarif poin untuk templat bertema khusus. Setiap kali templat premium digunakan, kreator menerima royalti koin yang dapat ditarik.
                    </p>
                </div>
                <div class="pt-4 border-t border-neutral-200 font-mono text-[11px] text-neutral-500">
                    PAYOUT ROYALTI KREATOR &bull; SETIAP SENIN
                </div>
            </div>
        </div>
    </div>
</div>

<script>
    document.addEventListener('DOMContentLoaded', () => {
        function createSamplePhoto(label, bgColor, textColor) {
            const c = document.createElement('canvas');
            c.width = 600;
            c.height = 400;
            const ctx = c.getContext('2d');

            ctx.fillStyle = bgColor;
            ctx.fillRect(0, 0, 600, 400);

            ctx.strokeStyle = '#cbd5e1';
            ctx.lineWidth = 4;
            ctx.strokeRect(4, 4, 592, 392);

            ctx.fillStyle = textColor;
            ctx.beginPath();
            ctx.arc(300, 160, 55, 0, Math.PI * 2);
            ctx.fill();

            ctx.beginPath();
            ctx.ellipse(300, 310, 110, 80, 0, 0, Math.PI * 2);
            ctx.fill();

            ctx.fillStyle = '#000000';
            ctx.fillRect(150, 335, 300, 36);
            ctx.fillStyle = '#ffffff';
            ctx.font = 'bold 16px monospace';
            ctx.textAlign = 'center';
            ctx.textBaseline = 'middle';
            ctx.fillText(label, 300, 353);

            return c;
        }

        const samplePhotos = [
            createSamplePhoto("FOTO SLOT 1", "#e0f2fe", "#0284c7"),
            createSamplePhoto("FOTO SLOT 2", "#fef3c7", "#d97706"),
            createSamplePhoto("FOTO SLOT 3", "#f3e8ff", "#9333ea"),
            createSamplePhoto("FOTO SLOT 4", "#dcfce7", "#16a34a"),
        ];

        function drawImageCover(ctx, img, dx, dy, dWidth, dHeight) {
            const imgWidth = img.naturalWidth || img.width;
            const imgHeight = img.naturalHeight || img.height;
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

            ctx.drawImage(img, sX, sY, sWidth, sHeight, dx, dy, dWidth, dHeight);
        }

        const canvasList = document.querySelectorAll('.dash-frame-canvas');
        canvasList.forEach(canvas => {
            const frameId = canvas.getAttribute('data-id');
            const fallbackImg = document.getElementById('fallbackImg-' + frameId);
            const overlayUrl = canvas.getAttribute('data-overlay');
            const cWidth = parseInt(canvas.getAttribute('data-width'), 10) || 800;
            const cHeight = parseInt(canvas.getAttribute('data-height'), 10) || 1200;
            let slots = [];
            try {
                slots = JSON.parse(canvas.getAttribute('data-slots') || '[]');
            } catch(e) {
                slots = [];
            }

            const ctx = canvas.getContext('2d');
            canvas.width = cWidth;
            canvas.height = cHeight;

            // 1. Dasar Canvas Putih
            ctx.fillStyle = '#ffffff';
            ctx.fillRect(0, 0, cWidth, cHeight);

            // 2. Lapisan Bawah: Foto-Foto Slot Terpasang
            const activeSlots = slots.length > 0 ? slots : [
                { x: 50, y: 100, width: cWidth - 100, height: (cHeight / 2) - 150 },
                { x: 50, y: (cHeight / 2) + 50, width: cWidth - 100, height: (cHeight / 2) - 150 },
            ];

            activeSlots.forEach((slot, idx) => {
                const sample = samplePhotos[idx % samplePhotos.length];
                ctx.save();

                const centerX = slot.x + (slot.width / 2);
                const centerY = slot.y + (slot.height / 2);
                ctx.translate(centerX, centerY);
                if (slot.rotation) {
                    ctx.rotate((slot.rotation * Math.PI) / 180);
                }

                ctx.beginPath();
                ctx.rect(-slot.width / 2, -slot.height / 2, slot.width, slot.height);
                ctx.clip();

                drawImageCover(ctx, sample, -slot.width / 2, -slot.height / 2, slot.width, slot.height);
                ctx.restore();
            });

            // 3. Lapisan Atas: BINGKAI FOTO DIGAMBAR DI ATAS FOTO FRAME
            const overlayImg = new Image();
            overlayImg.crossOrigin = 'anonymous';
            overlayImg.onload = () => {
                ctx.drawImage(overlayImg, 0, 0, cWidth, cHeight);
            };
            overlayImg.onerror = () => {
                if (fallbackImg) {
                    canvas.classList.add('hidden');
                    fallbackImg.classList.remove('hidden');
                }
            };
            overlayImg.src = overlayUrl;
        });
    });
</script>
@endsection