<?php

/**
 * High-Resolution Diagram & Flowchart Generator for SEFRAME
 * Menghasilkan gambar PNG resolusi tinggi dan file SVG di folder flowchart/
 */
class FlowchartRenderer
{
    private $fontRegular;

    private $fontBold;

    private $outDir;

    public function __construct($outDir = 'd:/PBL-SEFRAME/flowchart')
    {
        $this->outDir = rtrim($outDir, '/\\');
        if (! is_dir($this->outDir)) {
            mkdir($this->outDir, 0777, true);
        }
        $this->fontRegular = 'C:/Windows/Fonts/segoeui.ttf';
        $this->fontBold = 'C:/Windows/Fonts/segoeuib.ttf';
    }

    private function hexColor($im, $hex)
    {
        $hex = ltrim($hex, '#');
        $r = hexdec(substr($hex, 0, 2));
        $g = hexdec(substr($hex, 2, 2));
        $b = hexdec(substr($hex, 4, 2));

        return imagecolorallocate($im, $r, $g, $b);
    }

    private function drawRoundedRect($im, $x1, $y1, $x2, $y2, $radius, $fillColor, $borderColor = null, $borderWidth = 1)
    {
        // Simple antialiased rounded rectangle
        imagefilledrectangle($im, $x1 + $radius, $y1, $x2 - $radius, $y2, $fillColor);
        imagefilledrectangle($im, $x1, $y1 + $radius, $x2, $y2 - $radius, $fillColor);
        imagefilledellipse($im, $x1 + $radius, $y1 + $radius, $radius * 2, $radius * 2, $fillColor);
        imagefilledellipse($im, $x2 - $radius, $y1 + $radius, $radius * 2, $radius * 2, $fillColor);
        imagefilledellipse($im, $x1 + $radius, $y2 - $radius, $radius * 2, $radius * 2, $fillColor);
        imagefilledellipse($im, $x2 - $radius, $y2 - $radius, $radius * 2, $radius * 2, $fillColor);

        if ($borderColor) {
            imagesetthickness($im, $borderWidth);
            // top
            imageline($im, $x1 + $radius, $y1, $x2 - $radius, $y1, $borderColor);
            // bottom
            imageline($im, $x1 + $radius, $y2, $x2 - $radius, $y2, $borderColor);
            // left
            imageline($im, $x1, $y1 + $radius, $x1, $y2 - $radius, $borderColor);
            // right
            imageline($im, $x2, $y1 + $radius, $x2, $y2 - $radius, $borderColor);
            // arcs
            imagearc($im, $x1 + $radius, $y1 + $radius, $radius * 2, $radius * 2, 180, 270, $borderColor);
            imagearc($im, $x2 - $radius, $y1 + $radius, $radius * 2, $radius * 2, 270, 360, $borderColor);
            imagearc($im, $x1 + $radius, $y2 - $radius, $radius * 2, $radius * 2, 90, 180, $borderColor);
            imagearc($im, $x2 - $radius, $y2 - $radius, $radius * 2, $radius * 2, 0, 90, $borderColor);
            imagesetthickness($im, 1);
        }
    }

    private function drawDiamond($im, $cx, $cy, $w, $h, $fillColor, $borderColor = null)
    {
        $points = [
            $cx, $cy - $h / 2,
            $cx + $w / 2, $cy,
            $cx, $cy + $h / 2,
            $cx - $w / 2, $cy,
        ];
        imagefilledpolygon($im, $points, $fillColor);
        if ($borderColor) {
            imagesetthickness($im, 2);
            imagepolygon($im, $points, $borderColor);
            imagesetthickness($im, 1);
        }
    }

    private function drawArrowDown($im, $x, $y1, $y2, $color, $label = '', $lineWidth = 2)
    {
        imagesetthickness($im, $lineWidth);
        imageline($im, $x, $y1, $x, $y2, $color);
        // arrowhead
        $arrowH = 8;
        $arrowW = 6;
        $points = [
            $x, $y2,
            $x - $arrowW, $y2 - $arrowH,
            $x + $arrowW, $y2 - $arrowH,
        ];
        imagefilledpolygon($im, $points, $color);
        imagesetthickness($im, 1);

        if ($label !== '') {
            $font = $this->fontBold;
            imagettftext($im, 10, 0, $x + 8, ($y1 + $y2) / 2 + 4, $color, $font, $label);
        }
    }

    private function drawArrowRight($im, $x1, $x2, $y, $color, $label = '', $lineWidth = 2)
    {
        imagesetthickness($im, $lineWidth);
        imageline($im, $x1, $y, $x2, $y, $color);
        $arrowH = 8;
        $arrowW = 6;
        $points = [
            $x2, $y,
            $x2 - $arrowH, $y - $arrowW,
            $x2 - $arrowH, $y + $arrowW,
        ];
        imagefilledpolygon($im, $points, $color);
        imagesetthickness($im, 1);

        if ($label !== '') {
            $font = $this->fontBold;
            imagettftext($im, 10, 0, ($x1 + $x2) / 2 - 20, $y - 6, $color, $font, $label);
        }
    }

    private function drawCard($im, $x, $y, $w, $h, $title, $desc = '', $theme = 'blue')
    {
        // Themes
        $configs = [
            'blue' => ['bg' => '#FFFFFF', 'border' => '#2E5B8A', 'header' => '#1F4E79', 'text' => '#111827', 'sub' => '#4B5563'],
            'teal' => ['bg' => '#FFFFFF', 'border' => '#0F766E', 'header' => '#0F766E', 'text' => '#111827', 'sub' => '#4B5563'],
            'mint' => ['bg' => '#F0FDF4', 'border' => '#16A34A', 'header' => '#15803D', 'text' => '#111827', 'sub' => '#4B5563'],
            'amber' => ['bg' => '#FFFBEB', 'border' => '#D97706', 'header' => '#B45309', 'text' => '#111827', 'sub' => '#4B5563'],
            'dark' => ['bg' => '#18181B', 'border' => '#000000', 'header' => '#FFFFFF', 'text' => '#E4E4E7', 'sub' => '#A1A1AA'],
            'header-box' => ['bg' => '#1E293B', 'border' => '#0F172A', 'header' => '#FFFFFF', 'text' => '#FFFFFF', 'sub' => '#94A3B8'],
        ];
        $c = $configs[$theme] ?? $configs['blue'];

        // Subtle shadow
        $shadow = $this->hexColor($im, '#E2E8F0');
        $this->drawRoundedRect($im, $x + 3, $y + 3, $x + $w + 3, $y + $h + 3, 8, $shadow);

        // Body
        $bg = $this->hexColor($im, $c['bg']);
        $border = $this->hexColor($im, $c['border']);
        $this->drawRoundedRect($im, $x, $y, $x + $w, $y + $h, 8, $bg, $border, 2);

        // Text
        $headerColor = $this->hexColor($im, $c['header']);
        $subColor = $this->hexColor($im, $c['sub']);

        // Wrap Title
        imagettftext($im, 11, 0, $x + 14, $y + 24, $headerColor, $this->fontBold, $title);

        if ($desc !== '') {
            $lines = explode("\n", wordwrap($desc, 32, "\n"));
            $currY = $y + 44;
            foreach ($lines as $line) {
                imagettftext($im, 9.5, 0, $x + 14, $currY, $subColor, $this->fontRegular, $line);
                $currY += 16;
            }
        }
    }

    // =========================================================================
    // 1. FLOWCHART EKOSISTEM SEFRAME
    // =========================================================================
    public function renderEkosistem()
    {
        $w = 1200;
        $h = 820;
        $im = imagecreatetruecolor($w, $h);
        $white = imagecolorallocate($im, 255, 255, 255);
        imagefilledrectangle($im, 0, 0, $w, $h, $white);

        // Header Title
        $dark = $this->hexColor($im, '#0F172A');
        $sub = $this->hexColor($im, '#64748B');
        imagettftext($im, 18, 0, 40, 50, $dark, $this->fontBold, 'Ekosistem Bisnis & Interaksi 3 Peran — SEFRAME');
        imagettftext($im, 11, 0, 40, 78, $sub, $this->fontRegular, 'Visualisasi integrasi alur kerja antara Creator, Superadmin, dan User pada platform photobooth online.');

        // 3 Swimlanes (Containers)
        $laneY = 110;
        $laneH = 670;
        $laneW = 350;

        // Lane 1: Creator
        $this->drawRoundedRect($im, 40, $laneY, 40 + $laneW, $laneY + $laneH, 12, $this->hexColor($im, '#F0FDFA'), $this->hexColor($im, '#99F6E4'), 2);
        imagettftext($im, 13, 0, 60, $laneY + 35, $this->hexColor($im, '#0F766E'), $this->fontBold, '1. CREATOR (Kreator Frame)');

        $this->drawCard($im, 65, $laneY + 70, 300, 75, 'Desain Overlay PNG', "Buat bingkai visual transparan\nberesolusi tinggi (rasio 1:3, 2:3, dll)", 'teal');
        $this->drawArrowDown($im, 215, $laneY + 145, $laneY + 185, $this->hexColor($im, '#0F766E'));

        $this->drawCard($im, 65, $laneY + 185, 300, 75, 'Visual Slot & Ratio Editor', "Tentukan titik koordinat kotak foto\n(x, y, width, height, dan rotasi)", 'teal');
        $this->drawArrowDown($im, 215, $laneY + 260, $laneY + 300, $this->hexColor($im, '#0F766E'));

        $this->drawCard($im, 65, $laneY + 300, 300, 75, 'Live Testing Compositor', "Uji coba komposit foto sampel\nsebelum rilis publik", 'teal');
        $this->drawArrowDown($im, 215, $laneY + 375, $laneY + 415, $this->hexColor($im, '#0F766E'));

        $this->drawCard($im, 65, $laneY + 415, 300, 75, 'Publikasi & Set Harga Token', "Tetapkan unlock cost frame\n(Gratis: 0, Premium: >0 token)", 'teal');
        $this->drawArrowDown($im, 215, $laneY + 490, $laneY + 530, $this->hexColor($im, '#0F766E'));

        $this->drawCard($im, 65, $laneY + 530, 300, 75, 'Akumulasi Royalti Token', "Mendapatkan bagi hasil token dari\nsetiap sesi pengguna yang memakai frame", 'mint');

        // Lane 2: Superadmin
        $adminX = 425;
        $this->drawRoundedRect($im, $adminX, $laneY, $adminX + $laneW, $laneY + $laneH, 12, $this->hexColor($im, '#EFF6FF'), $this->hexColor($im, '#BFDBFE'), 2);
        imagettftext($im, 13, 0, $adminX + 20, $laneY + 35, $this->hexColor($im, '#1E40AF'), $this->fontBold, '2. SUPERADMIN (Tata Kelola)');

        $this->drawCard($im, $adminX + 25, $laneY + 70, 300, 75, 'Payment & Gateway Setting', "Kelola kredensial Midtrans Sandbox,\nserver key, dan client key", 'blue');
        $this->drawArrowDown($im, $adminX + 175, $laneY + 145, $laneY + 185, $this->hexColor($im, '#1E40AF'));

        $this->drawCard($im, $adminX + 25, $laneY + 185, 300, 75, 'Maker-Checker Kurs Token', "Usulkan & setujui kurs nilai tukar\nIDR ke Token secara akuntabel", 'blue');
        $this->drawArrowDown($im, $adminX + 175, $laneY + 260, $laneY + 300, $this->hexColor($im, '#1E40AF'));

        $this->drawCard($im, $adminX + 25, $laneY + 300, 300, 75, 'Promo & Bonus Engine', "Atur batas kuota, bonus BPS, tiering,\ndan anggaran token promosi", 'blue');
        $this->drawArrowDown($im, $adminX + 175, $laneY + 375, $laneY + 415, $this->hexColor($im, '#1E40AF'));

        $this->drawCard($im, $adminX + 25, $laneY + 415, 300, 75, 'Audit Double-Entry Ledger', "Pantau invariant kesehatan buku besar,\nburn rate, dan circulating supply", 'blue');
        $this->drawArrowDown($im, $adminX + 175, $laneY + 490, $laneY + 530, $this->hexColor($im, '#1E40AF'));

        $this->drawCard($im, $adminX + 25, $laneY + 530, 300, 75, 'Review & Fraud Clawback', "Review top-up status REVIEW dan\nmekanisme clawback saldo token", 'amber');

        // Lane 3: User
        $userX = 810;
        $this->drawRoundedRect($im, $userX, $laneY, $userX + $laneW, $laneY + $laneH, 12, $this->hexColor($im, '#F8FAFC'), $this->hexColor($im, '#CBD5E1'), 2);
        imagettftext($im, 13, 0, $userX + 20, $laneY + 35, $this->hexColor($im, '#0F172A'), $this->fontBold, '3. USER (Konsumen Akhir)');

        $this->drawCard($im, $userX + 25, $laneY + 70, 300, 75, 'Registrasi / Google Login', "Akses akun atau masuk sebagai Tamu\nvia kode tautan langsung", 'dark');
        $this->drawArrowDown($im, $userX + 175, $laneY + 145, $laneY + 185, $this->hexColor($im, '#000000'));

        $this->drawCard($im, $userX + 25, $laneY + 185, 300, 75, 'Top-up Saldo Token', "Pembayaran via Midtrans Snap\n(QRIS, GoPay, VA, Kartu)", 'dark');
        $this->drawArrowDown($im, $userX + 175, $laneY + 260, $laneY + 300, $this->hexColor($im, '#000000'));

        $this->drawCard($im, $userX + 25, $laneY + 300, 300, 75, 'Pilih Frame & Buat Room', "Pilih desain frame kreator dan buat\nsesi bilik foto berbatas 10 jepret", 'dark');
        $this->drawArrowDown($im, $userX + 175, $laneY + 375, $laneY + 415, $this->hexColor($im, '#000000'));

        $this->drawCard($im, $userX + 25, $laneY + 415, 300, 75, 'Live Sync & Shutter', "Sinkronisasi WebRTC, klaim slot kotak,\ndan jepret serentak lintas kota", 'dark');
        $this->drawArrowDown($im, $userX + 175, $laneY + 490, $laneY + 530, $this->hexColor($im, '#000000'));

        $this->drawCard($im, $userX + 25, $laneY + 530, 300, 75, 'Bayar Token & Unduh HD', "Potong token dompet via FIFO lot,\nkomposisikan strip, dan unduh", 'mint');

        // Cross-connections between lanes
        // 1. Creator Frame -> User Pilih Frame (Curve arrow)
        imagesetthickness($im, 2);
        $arrowGreen = $this->hexColor($im, '#0D9488');
        // from creator (x=365, y=450) to user (x=835, y=335)
        imageline($im, 365, $laneY + 450, 400, $laneY + 450, $arrowGreen);
        imageline($im, 400, $laneY + 450, 400, $laneY + 335, $arrowGreen);
        imageline($im, 400, $laneY + 335, 835, $laneY + 335, $arrowGreen);
        // arrowhead
        $this->drawArrowRight($im, 825, 835, $laneY + 335, $arrowGreen, '');
        imagettftext($im, 9.5, 0, 405, $laneY + 330, $arrowGreen, $this->fontBold, 'Katalog Frame Tersedia');

        // 2. User Bayar Token -> Creator Royalti (User bottom to Creator bottom)
        $arrowPurple = $this->hexColor($im, '#7C3AED');
        imageline($im, 810, $laneY + 570, 750, $laneY + 570, $arrowPurple);
        imageline($im, 750, $laneY + 570, 750, $laneY + 630, $arrowPurple);
        imageline($im, 750, $laneY + 630, 390, $laneY + 630, $arrowPurple);
        imageline($im, 390, $laneY + 630, 390, $laneY + 570, $arrowPurple);
        imageline($im, 390, $laneY + 570, 365, $laneY + 570, $arrowPurple);
        // arrowhead left
        $points = [365, $laneY + 570, 375, $laneY + 565, 375, $laneY + 575];
        imagefilledpolygon($im, $points, $arrowPurple);
        imagettftext($im, 9.5, 0, 450, $laneY + 622, $arrowPurple, $this->fontBold, 'Royalti Token Sesi Berbayar');

        // Save
        $file = $this->outDir.'/01_flowchart_ekosistem_seframe.png';
        imagepng($im, $file);
        imagedestroy($im);
        echo "✅ Generated: $file\n";
    }

    // =========================================================================
    // 2. FLOWCHART SUPERADMIN
    // =========================================================================
    public function renderSuperadmin()
    {
        $w = 1100;
        $h = 920;
        $im = imagecreatetruecolor($w, $h);
        $white = imagecolorallocate($im, 255, 255, 255);
        imagefilledrectangle($im, 0, 0, $w, $h, $white);

        // Header
        $dark = $this->hexColor($im, '#0F172A');
        $sub = $this->hexColor($im, '#64748B');
        imagettftext($im, 18, 0, 40, 50, $dark, $this->fontBold, 'Flowchart Alur Operasional — Superadmin');
        imagettftext($im, 11, 0, 40, 78, $sub, $this->fontRegular, 'Tata kelola moneter, audit buku besar ganda, review transaksi, dan kontrol hak akses pengguna.');

        // Start Node
        $this->drawCard($im, 400, 100, 300, 60, 'Login Superadmin', 'Autentikasi role:superadmin', 'header-box');
        $this->drawArrowDown($im, 550, 160, 200, $dark);

        // Dashboard Hub
        $this->drawCard($im, 380, 200, 340, 75, 'Dashboard Finansial & Metrik', "Gross Revenue IDR, Token Beredar (MAIN/BONUS),\nBurn Rate, & Discrepancy Health Check", 'blue');

        // 4 Branches Split
        $branchY = 320;
        $adminColor = $this->hexColor($im, '#1E40AF');

        // Split line
        imagesetthickness($im, 2);
        imageline($im, 550, 275, 550, 300, $dark);
        imageline($im, 150, 300, 950, 300, $dark);
        imagesetthickness($im, 1);

        // Branch 1: Kurs Token (x=40)
        $this->drawArrowDown($im, 150, 300, $branchY, $adminColor);
        $this->drawCard($im, 20, $branchY, 260, 65, '1. Manajemen Kurs Token', "Admin A ajukan draft kurs baru\n(IDR ke Token, batas min/max)", 'blue');
        $this->drawArrowDown($im, 150, $branchY + 65, $branchY + 110, $adminColor);

        // Decision Maker Checker
        $this->drawDiamond($im, 150, $branchY + 150, 200, 80, $this->hexColor($im, '#FEF3C7'), $this->hexColor($im, '#D97706'));
        imagettftext($im, 9.5, 0, 95, $branchY + 154, $this->hexColor($im, '#92400E'), $this->fontBold, 'Checker Review?');

        // Approve vs Reject
        $this->drawArrowDown($im, 150, $branchY + 190, $branchY + 240, $this->hexColor($im, '#16A34A'), 'Approve');
        $this->drawCard($im, 20, $branchY + 240, 260, 55, 'Kurs Aktif & Terbit', 'Berlaku di seluruh sistem', 'mint');

        imageline($im, 250, $branchY + 150, 290, $branchY + 150, $this->hexColor($im, '#DC2626'));
        imageline($im, 290, $branchY + 150, 290, $branchY + 330, $this->hexColor($im, '#DC2626'));
        $this->drawCard($im, 170, $branchY + 330, 130, 45, 'Draft Ditolak', 'Dibatalkan', 'amber');

        // Branch 2: Audit Top-up & Review (x=300)
        $this->drawArrowDown($im, 430, 300, $branchY, $adminColor);
        $this->drawCard($im, 300, $branchY, 260, 65, '2. Audit Top-up & Review', "Deteksi transaksi flagged atau\npembayaran berstatus REVIEW", 'amber');
        $this->drawArrowDown($im, 430, $branchY + 65, $branchY + 110, $adminColor);

        $this->drawDiamond($im, 430, $branchY + 150, 200, 80, $this->hexColor($im, '#FEF3C7'), $this->hexColor($im, '#D97706'));
        imagettftext($im, 9.5, 0, 380, $branchY + 154, $this->hexColor($im, '#92400E'), $this->fontBold, 'Status Valid?');

        // Action 1: Valid Approve
        $this->drawArrowDown($im, 430, $branchY + 190, $branchY + 240, $this->hexColor($im, '#16A34A'), 'Valid');
        $this->drawCard($im, 300, $branchY + 240, 260, 55, 'Approve Topup', 'Kreditkan saldo token ke dompet', 'mint');

        // Action 2: Fraud / Clawback
        $this->drawArrowDown($im, 430, $branchY + 295, $branchY + 340, $this->hexColor($im, '#DC2626'), 'Fraud/Refund');
        $this->drawCard($im, 300, $branchY + 340, 260, 60, 'Clawback / Rejection', "Tarik saldo token & freeze wallet\nCatat jurnal CLAWBACK di ledger", 'dark');

        // Branch 3: Manajemen Promo (x=580)
        $this->drawArrowDown($im, 710, 300, $branchY, $adminColor);
        $this->drawCard($im, 580, $branchY, 240, 65, '3. Manajemen Promosi', "Konfigurasi kampanye diskon,\nbudget token & tier bonus", 'blue');
        $this->drawArrowDown($im, 710, $branchY + 65, $branchY + 120, $adminColor);
        $this->drawCard($im, 580, $branchY + 120, 240, 65, 'Maker-Checker Promo', "Pengajuan proposal & approval\noleh admin kedua", 'blue');
        $this->drawArrowDown($im, 710, $branchY + 185, $branchY + 240, $adminColor);
        $this->drawCard($im, 580, $branchY + 240, 240, 65, 'Pause / Resume Promo', "Kontrol penghentian darurat jika\nkuota atau budget menipis", 'amber');

        // Branch 4: Kontrol Akun & Sesi (x=840)
        $this->drawArrowDown($im, 950, 300, $branchY, $adminColor);
        $this->drawCard($im, 835, $branchY, 240, 65, '4. Manajemen Pengguna', "Filter User & Creator, pencarian,\ndan perubahan role", 'blue');
        $this->drawArrowDown($im, 950, $branchY + 65, $branchY + 120, $adminColor);
        $this->drawCard($im, 835, $branchY + 120, 240, 65, 'Toggle Status Akun', "Nonaktifkan / bekukan akun yang\nmelanggar kebijakan (is_active)", 'dark');
        $this->drawArrowDown($im, 950, $branchY + 185, $branchY + 240, $adminColor);
        $this->drawCard($im, 835, $branchY + 240, 240, 65, 'Revoke Sesi Login', "Pantau IP/perangkat & revoke sesi\nsecara tunggal atau massal (purge)", 'dark');

        // Save
        $file = $this->outDir.'/02_flowchart_superadmin.png';
        imagepng($im, $file);
        imagedestroy($im);
        echo "✅ Generated: $file\n";
    }

    // =========================================================================
    // 3. FLOWCHART CREATOR
    // =========================================================================
    public function renderCreator()
    {
        $w = 850;
        $h = 920;
        $im = imagecreatetruecolor($w, $h);
        $white = imagecolorallocate($im, 255, 255, 255);
        imagefilledrectangle($im, 0, 0, $w, $h, $white);

        // Header
        $dark = $this->hexColor($im, '#0F172A');
        $sub = $this->hexColor($im, '#64748B');
        imagettftext($im, 18, 0, 40, 50, $dark, $this->fontBold, 'Flowchart Alur Operasional — Creator');
        imagettftext($im, 11, 0, 40, 78, $sub, $this->fontRegular, 'Proses pembuatan frame, visual slot editor, live testing, hingga monetisasi royalti token.');

        $cx = 425;
        $currY = 110;
        $teal = $this->hexColor($im, '#0F766E');

        // Start
        $this->drawCard($im, $cx - 150, $currY, 300, 50, 'Login Creator', '/creator/login atau registrasi mandiri', 'teal');
        $this->drawArrowDown($im, $cx, $currY + 50, $currY + 85, $teal);
        $currY += 85;

        // Step 1: Dashboard
        $this->drawCard($im, $cx - 180, $currY, 360, 65, 'Dashboard Kreator & Portofolio', "Pantau statistik frame aktif, total sesi pemakai,\nfoto HD digenerate, dan royalti token", 'teal');
        $this->drawArrowDown($im, $cx, $currY + 65, $currY + 100, $teal);
        $currY += 100;

        // Step 2: Select Ratio
        $this->drawCard($im, $cx - 180, $currY, 360, 65, '1. Pilih Rasio Kanvas', "Pilih orientasi kanvas dasar:\n1:3 (Photostrip), 2:3 (Portrait), 1:1, atau 16:9", 'teal');
        $this->drawArrowDown($im, $cx, $currY + 65, $currY + 100, $teal);
        $currY += 100;

        // Step 3: Upload Overlay
        $this->drawCard($im, $cx - 180, $currY, 360, 65, '2. Unggah Overlay PNG', "Unggah gambar berlatar transparan ke Supabase S3\n(frame_bucket batas 5 MB)", 'teal');
        $this->drawArrowDown($im, $cx, $currY + 65, $currY + 100, $teal);
        $currY += 100;

        // Step 4: Visual Slot Editor
        $this->drawCard($im, $cx - 180, $currY, 360, 65, '3. Visual Slot Coordinate Editor', "Atur kotak foto interaktif: posisi x, y, width, height,\ndan sudut rotasi per slot secara presisi", 'teal');
        $this->drawArrowDown($im, $cx, $currY + 65, $currY + 100, $teal);
        $currY += 100;

        // Step 5: Pricing
        $this->drawCard($im, $cx - 180, $currY, 360, 65, '4. Atur Metadata & Harga Token', "Isi judul, deskripsi, dan harga token sewa\n(Gratis: 0, Berbayar: >0 token / sesi)", 'teal');
        $this->drawArrowDown($im, $cx, $currY + 65, $currY + 100, $teal);
        $currY += 100;

        // Step 6: Live Compositor
        $this->drawCard($im, $cx - 180, $currY, 360, 65, '5. Live Testing Compositor', "Uji coba komposit foto wajah sampel di bawah overlay\nuntuk melihat hasil sebelum dipublikasikan", 'teal');
        $this->drawArrowDown($im, $cx, $currY + 65, $currY + 100, $teal);
        $currY += 100;

        // Decision Publish
        $this->drawDiamond($im, $cx, $currY + 40, 240, 75, $this->hexColor($im, '#CCFBF1'), $this->hexColor($im, '#0D9488'));
        imagettftext($im, 10, 0, $cx - 65, $currY + 44, $this->hexColor($im, '#115E59'), $this->fontBold, 'Publikasikan Frame?');

        // Left: Simpan Draf
        imagesetthickness($im, 2);
        imageline($im, $cx - 120, $currY + 40, $cx - 220, $currY + 40, $this->hexColor($im, '#D97706'));
        imageline($im, $cx - 220, $currY + 40, $cx - 220, $currY + 100, $this->hexColor($im, '#D97706'));
        $this->drawCard($im, $cx - 340, $currY + 100, 240, 55, 'Simpan sebagai Draf', 'is_active = false (koleksi pribadi)', 'amber');

        // Right / Down: Publikasikan
        $this->drawArrowDown($im, $cx, $currY + 77, $currY + 130, $this->hexColor($im, '#16A34A'), 'Aktifkan');
        $currY += 130;

        $this->drawCard($im, $cx - 180, $currY, 360, 60, 'Tersedia di Katalog Publik', 'is_active = true; siap dipilih oleh semua pengguna', 'mint');
        $this->drawArrowDown($im, $cx, $currY + 60, $currY + 95, $teal);
        $currY += 95;

        $this->drawCard($im, $cx - 180, $currY, 360, 60, 'Royalti Masuk Otomatis', "Sistem mengkreditkan royalti token setiap kali\nsesi berbayar selesai diunduh oleh user", 'mint');

        // Save
        $file = $this->outDir.'/03_flowchart_creator.png';
        imagepng($im, $file);
        imagedestroy($im);
        echo "✅ Generated: $file\n";
    }

    // =========================================================================
    // 4. FLOWCHART USER
    // =========================================================================
    public function renderUser()
    {
        $w = 880;
        $h = 1040;
        $im = imagecreatetruecolor($w, $h);
        $white = imagecolorallocate($im, 255, 255, 255);
        imagefilledrectangle($im, 0, 0, $w, $h, $white);

        // Header
        $dark = $this->hexColor($im, '#0F172A');
        $sub = $this->hexColor($im, '#64748B');
        imagettftext($im, 18, 0, 40, 50, $dark, $this->fontBold, 'Flowchart Alur Operasional — User (Konsumen / Tamu)');
        imagettftext($im, 11, 0, 40, 78, $sub, $this->fontRegular, 'Dari pemilihan frame, sinkronisasi kamera, bilik photobooth real-time, hingga unduh foto.');

        $cx = 440;
        $currY = 105;

        // Start
        $this->drawCard($im, $cx - 150, $currY, 300, 50, 'User Masuk ke Platform', 'Membuka landing page SEFRAME', 'dark');
        $this->drawArrowDown($im, $cx, $currY + 50, $currY + 80, $dark);
        $currY += 80;

        // Decision Login
        $this->drawDiamond($im, $cx, $currY + 35, 220, 70, $this->hexColor($im, '#F1F5F9'), $this->hexColor($im, '#475569'));
        imagettftext($im, 9.5, 0, $cx - 55, $currY + 39, $dark, $this->fontBold, 'Punya Akun?');

        // Left: Registrasi
        imagesetthickness($im, 2);
        imageline($im, $cx - 110, $currY + 35, $cx - 210, $currY + 35, $dark);
        imageline($im, $cx - 210, $currY + 35, $cx - 210, $currY + 85, $dark);
        $this->drawCard($im, $cx - 330, $currY + 85, 240, 50, 'Daftar / Login Google', 'Registrasi email atau 1-click Google', 'dark');

        // Down: Sudah login
        $this->drawArrowDown($im, $cx, $currY + 70, $currY + 120, $dark, 'Sudah');
        // Connect left back to dashboard
        imageline($im, $cx - 210, $currY + 135, $cx - 210, $currY + 155, $dark);
        imageline($im, $cx - 210, $currY + 155, $cx - 180, $currY + 155, $dark);
        $currY += 120;

        $this->drawCard($im, $cx - 180, $currY, 360, 60, 'User Dashboard & Dompet', 'Pantau saldo token, sesi aktif, dan galeri riwayat foto', 'dark');
        $this->drawArrowDown($im, $cx, $currY + 60, $currY + 95, $dark);
        $currY += 95;

        // Decision Token Cukup
        $this->drawDiamond($im, $cx, $currY + 35, 260, 70, $this->hexColor($im, '#FEF3C7'), $this->hexColor($im, '#D97706'));
        imagettftext($im, 9.5, 0, $cx - 80, $currY + 39, $this->hexColor($im, '#92400E'), $this->fontBold, 'Saldo Token Cukup?');

        // Right: Top-up
        imagesetthickness($im, 2);
        imageline($im, $cx + 130, $currY + 35, $cx + 230, $currY + 35, $this->hexColor($im, '#D97706'));
        imageline($im, $cx + 230, $currY + 35, $cx + 230, $currY + 85, $this->hexColor($im, '#D97706'));
        $this->drawCard($im, $cx + 110, $currY + 85, 240, 55, 'Top-up via Midtrans Snap', 'Quote harga $\\rightarrow$ Snap popup $\\rightarrow$ Saldo masuk', 'amber');
        // reconnect back
        imageline($im, $cx + 230, $currY + 140, $cx + 230, $currY + 170, $this->hexColor($im, '#D97706'));
        imageline($im, $cx + 230, $currY + 170, $cx + 180, $currY + 170, $this->hexColor($im, '#D97706'));

        // Down: Cukup
        $this->drawArrowDown($im, $cx, $currY + 70, $currY + 120, $this->hexColor($im, '#16A34A'), 'Cukup');
        $currY += 120;

        $this->drawCard($im, $cx - 180, $currY, 360, 60, 'Pilih Frame & Buat Bilik Sesi', 'Host memilih frame & sistem generate kode sesi 6-digit', 'dark');
        $this->drawArrowDown($im, $cx, $currY + 60, $currY + 95, $dark);
        $currY += 95;

        $this->drawCard($im, $cx - 180, $currY, 360, 60, 'Undang Partner / Tamu', 'Bagikan kode unik atau tautan /room/{code} (tamu tanpa login)', 'dark');
        $this->drawArrowDown($im, $cx, $currY + 60, $currY + 95, $dark);
        $currY += 95;

        $this->drawCard($im, $cx - 180, $currY, 360, 60, 'Klaim Slot Kotak & Izin Kamera', 'Host di kotak 1, Partner di kotak 2; streaming WebRTC aktif', 'dark');
        $this->drawArrowDown($im, $cx, $currY + 60, $currY + 95, $dark);
        $currY += 95;

        $this->drawCard($im, $cx - 180, $currY, 360, 60, 'Sesi Jepret Bersama (Max 10x)', 'Countdown server serentak; foto diupload ke Supabase S3', 'teal');
        $this->drawArrowDown($im, $cx, $currY + 60, $currY + 95, $dark);
        $currY += 95;

        $this->drawCard($im, $cx - 180, $currY, 360, 60, 'Pilih Foto Terbaik & Bayar Token', 'Host konfirmasi sewa frame; potong saldo token via FIFO lot', 'mint');
        $this->drawArrowDown($im, $cx, $currY + 60, $currY + 95, $dark);
        $currY += 95;

        $this->drawCard($im, $cx - 180, $currY, 360, 60, 'Unduh Strip Foto HD', 'Komposisi strip beresolusi tinggi dengan stempel kota (Malang x Bandung)', 'mint');

        // Save
        $file = $this->outDir.'/04_flowchart_user.png';
        imagepng($im, $file);
        imagedestroy($im);
        echo "✅ Generated: $file\n";
    }

    // =========================================================================
    // 5. SEQUENCE DIAGRAM
    // =========================================================================
    public function renderSequence()
    {
        $w = 1250;
        $h = 920;
        $im = imagecreatetruecolor($w, $h);
        $white = imagecolorallocate($im, 255, 255, 255);
        imagefilledrectangle($im, 0, 0, $w, $h, $white);

        // Header
        $dark = $this->hexColor($im, '#0F172A');
        $sub = $this->hexColor($im, '#64748B');
        imagettftext($im, 18, 0, 40, 50, $dark, $this->fontBold, 'Sequence Diagram — Relasi & Sinergi Bisnis Terpadu');
        imagettftext($im, 11, 0, 40, 78, $sub, $this->fontRegular, 'Interaksi kronologis antara Kreator, User Host, User Tamu, Superadmin, Sistem SEFRAME, dan Midtrans/Ledger.');

        // Actors
        $actors = [
            ['name' => 'Kreator Frame',   'x' => 120, 'theme' => 'teal'],
            ['name' => 'User (Host)',     'x' => 320, 'theme' => 'dark'],
            ['name' => 'User (Tamu)',     'x' => 520, 'theme' => 'dark'],
            ['name' => 'Superadmin',      'x' => 720, 'theme' => 'blue'],
            ['name' => 'Sistem SEFRAME',  'x' => 920, 'theme' => 'mint'],
            ['name' => 'Midtrans / Ledger', 'x' => 1120, 'theme' => 'amber'],
        ];

        $topY = 110;
        $bottomY = 860;

        foreach ($actors as $act) {
            $this->drawCard($im, $act['x'] - 80, $topY, 160, 45, $act['name'], '', $act['theme']);
            // Lifeline dashed
            imagesetthickness($im, 1);
            $lineColor = $this->hexColor($im, '#CBD5E1');
            for ($y = $topY + 45; $y < $bottomY; $y += 8) {
                imagesetpixel($im, $act['x'], $y, $lineColor);
                imagesetpixel($im, $act['x'], $y + 1, $lineColor);
            }
            // Bottom box
            $this->drawCard($im, $act['x'] - 80, $bottomY, 160, 40, $act['name'], '', $act['theme']);
        }

        // Messages
        $msgs = [
            ['from' => 720, 'to' => 920, 'num' => '1', 'text' => 'Tetapkan Kurs Token & Promo (Maker-Checker)', 'y' => 190, 'color' => '#1E40AF'],
            ['from' => 120, 'to' => 920, 'num' => '2', 'text' => 'Unggah Frame PNG, Set Koordinat Slot & Harga Token', 'y' => 240, 'color' => '#0F766E'],
            ['from' => 320, 'to' => 1120, 'num' => '3', 'text' => 'Top-up Saldo Token (IDR -> Token via Snap API)', 'y' => 295, 'color' => '#D97706'],
            ['from' => 1120, 'to' => 320, 'num' => '4', 'text' => 'Webhook Callback -> Saldo Token Dikreditkan ke Dompet', 'y' => 350, 'color' => '#16A34A'],
            ['from' => 320, 'to' => 920, 'num' => '5', 'text' => 'Buat Bilik Sesi Baru & Pilih Frame Kreator', 'y' => 405, 'color' => '#0F172A'],
            ['from' => 320, 'to' => 520, 'num' => '6', 'text' => 'Kirim Tautan / Kode 6-Digit ke Teman', 'y' => 460, 'color' => '#475569'],
            ['from' => 520, 'to' => 920, 'num' => '7', 'text' => 'Masuk ke Bilik Foto (Join by Code /room/{code})', 'y' => 515, 'color' => '#0F172A'],
            ['from' => 320, 'to' => 520, 'num' => '8', 'text' => 'Negosiasi Sinyal WebRTC Kamera & Klaim Slot Kotak', 'y' => 570, 'color' => '#2563EB'],
            ['from' => 320, 'to' => 920, 'num' => '9', 'text' => 'Jepret Serentak (Upload Raw Photos ke Supabase S3)', 'y' => 625, 'color' => '#0D9488'],
            ['from' => 320, 'to' => 920, 'num' => '10', 'text' => 'Selesaikan Sesi & Konfirmasi Pembayaran Unlock Cost', 'y' => 680, 'color' => '#0F172A'],
            ['from' => 920, 'to' => 1120, 'num' => '11', 'text' => 'Catat Ledger SPEND (Debit Dompet Host, Kredit Royalti Kreator)', 'y' => 735, 'color' => '#7C3AED'],
            ['from' => 920, 'to' => 320, 'num' => '12', 'text' => 'Rilis Komposit Strip Foto HD untuk Diunduh (Host & Tamu)', 'y' => 790, 'color' => '#15803D'],
        ];

        foreach ($msgs as $m) {
            $col = $this->hexColor($im, $m['color']);
            imagesetthickness($im, 2);
            imageline($im, $m['from'], $m['y'], $m['to'], $m['y'], $col);

            // Arrow head
            $dir = $m['to'] > $m['from'] ? 1 : -1;
            $arrowSize = 8;
            $points = [
                $m['to'], $m['y'],
                $m['to'] - ($dir * $arrowSize), $m['y'] - 5,
                $m['to'] - ($dir * $arrowSize), $m['y'] + 5,
            ];
            imagefilledpolygon($im, $points, $col);
            imagesetthickness($im, 1);

            // Number badge
            $badgeBg = $this->hexColor($im, '#0F172A');
            $badgeText = $this->hexColor($im, '#FFFFFF');
            $badgeX = min($m['from'], $m['to']) + 20;
            imagefilledellipse($im, $badgeX, $m['y'] - 12, 18, 18, $badgeBg);
            imagettftext($im, 8.5, 0, $badgeX - 4, $m['y'] - 8, $badgeText, $this->fontBold, $m['num']);

            // Label
            imagettftext($im, 10, 0, $badgeX + 15, $m['y'] - 7, $col, $this->fontBold, $m['text']);
        }

        // Save
        $file = $this->outDir.'/05_sequence_diagram_interaksi_terpadu.png';
        imagepng($im, $file);
        imagedestroy($im);
        echo "✅ Generated: $file\n";
    }

    // =========================================================================
    // 6. NODEGRAPH ARSITEKTUR SISTEM
    // =========================================================================
    public function renderNodeGraph()
    {
        $w = 1200;
        $h = 800;
        $im = imagecreatetruecolor($w, $h);
        $white = imagecolorallocate($im, 255, 255, 255);
        imagefilledrectangle($im, 0, 0, $w, $h, $white);

        // Header
        $dark = $this->hexColor($im, '#0F172A');
        $sub = $this->hexColor($im, '#64748B');
        imagettftext($im, 18, 0, 40, 50, $dark, $this->fontBold, 'Peta Global Arsitektur Sistem (5 Domain Fungsional)');
        imagettftext($im, 11, 0, 40, 78, $sub, $this->fontRegular, 'Struktur keterhubungan kode fungsional: Controller, Service Layer, Database, Storage, dan Views.');

        // Central Router Node
        $this->drawCard($im, 450, 110, 300, 60, 'routes/web.php', 'Traffic Router & Middleware (RBAC, Auth)', 'header-box');

        // Domain 1: Auth (Top Left)
        $this->drawCard($im, 50, 220, 320, 110, 'Domain 1: Autentikasi & Onboarding', "• Auth & GoogleAuthController\n• RegisterService & PasswordReset\n• User, Role, & Default Wallet creation", 'blue');
        $this->drawArrowRight($im, 450, 370, 275, $this->hexColor($im, '#2563EB'));

        // Domain 2: Creator Studio (Mid Left)
        $this->drawCard($im, 50, 370, 320, 110, 'Domain 2: Creator Frame Studio', "• Creator/FrameController\n• FrameService & FrameFilterService\n• Supabase S3 (frame_bucket)\n• Visual Slot Editor & Live Compositor", 'teal');
        $this->drawArrowRight($im, 450, 370, 425, $this->hexColor($im, '#0F766E'));

        // Domain 3: Live Photobooth Core (Center Bottom)
        $this->drawCard($im, 420, 240, 360, 130, 'Domain 3: Live Photobooth Core', "• User/PhotoSessionController\n• SessionSignalController (WebRTC sync)\n• RoomRoster (capacity & online roster)\n• show.blade.php & Canvas HD Compositor\n• Supabase S3 (photo_sessoon_bucket)", 'mint');
        $this->drawArrowDown($im, 600, 170, 240, $this->hexColor($im, '#16A34A'));

        // Domain 4: Token Wallet & Payment (Mid Right)
        $this->drawCard($im, 830, 220, 320, 110, 'Domain 4: Token Wallet & Midtrans', "• User/TopupController\n• MidtransNotification (Webhook Signature)\n• TopupCreditService & MidtransClient\n• Wallets, Ledgers & TokenLots FIFO", 'amber');
        $this->drawArrowRight($im, 750, 830, 275, $this->hexColor($im, '#D97706'));

        // Domain 5: Superadmin Governance (Bottom Right)
        $this->drawCard($im, 830, 370, 320, 110, 'Domain 5: Superadmin Governance', "• Admin/DashboardController\n• TokenRateController (Maker-Checker)\n• PromotionController (Tier & Quota)\n• TopupAdminController (Review & Clawback)\n• UserController & SessionController", 'dark');
        $this->drawArrowRight($im, 750, 830, 425, $this->hexColor($im, '#000000'));

        // Inter-domain connections
        // Live Photobooth uses Frame Studio
        imagesetthickness($im, 2);
        $col = $this->hexColor($im, '#64748B');
        imageline($im, 370, 425, 420, 330, $col);
        // Live Photobooth pays via Domain 4
        imageline($im, 780, 330, 830, 275, $col);
        imagesetthickness($im, 1);

        // Save
        $file = $this->outDir.'/06_nodegraph_arsitektur_sistem.png';
        imagepng($im, $file);
        imagedestroy($im);
        echo "✅ Generated: $file\n";
    }

    // HTML Index for quick preview
    public function generateHtmlPreview()
    {
        $html = '<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <title>Koleksi Diagram & Flowchart SEFRAME</title>
    <style>
        body { font-family: -apple-system, BlinkMacSystemFont, "Segoe UI", Roboto, sans-serif; background: #f8fafc; color: #0f172a; margin: 0; padding: 40px; }
        h1 { font-size: 28px; margin-bottom: 8px; color: #1e293b; }
        p.desc { color: #64748b; font-size: 15px; margin-top: 0; margin-bottom: 30px; }
        .grid { display: grid; grid-template-columns: 1fr; gap: 30px; max-width: 1250px; margin: 0 auto; }
        .card { background: white; border: 1px solid #e2e8f0; border-radius: 12px; padding: 24px; box-shadow: 0 4px 6px -1px rgba(0,0,0,0.05); }
        .card h2 { margin-top: 0; font-size: 20px; color: #1e40af; display: flex; justify-content: space-between; align-items: center; }
        .card p { color: #475569; font-size: 14px; margin-bottom: 16px; }
        .img-wrap { text-align: center; background: #f1f5f9; padding: 16px; border-radius: 8px; border: 1px solid #cbd5e1; overflow-x: auto; }
        img { max-width: 100%; height: auto; border-radius: 4px; box-shadow: 0 2px 4px rgba(0,0,0,0.05); }
        .btn { display: inline-block; background: #0f766e; color: white; padding: 8px 16px; text-decoration: none; border-radius: 6px; font-size: 13px; font-weight: 600; }
        .btn:hover { background: #115e59; }
    </style>
</head>
<body>
    <div style="max-width: 1250px; margin: 0 auto;">
        <h1>🎨 Koleksi Gambar Flowchart & Diagram SEFRAME</h1>
        <p class="desc">Seluruh gambar PNG beresolusi tinggi ini siap disisipkan ke laporan Microsoft Word (<strong>Laporan-Milestone-2-SEFRAME-Final.docx</strong>) atau presentasi.</p>
        
        <div class="grid">
            <div class="card">
                <h2>1. Ekosistem Bisnis & 3 Peran SEFRAME <a class="btn" href="01_flowchart_ekosistem_seframe.png" download>Download PNG</a></h2>
                <p>Menjelaskan keterhubungan antara Kreator Frame, Superadmin (Governance), dan User akhir.</p>
                <div class="img-wrap"><img src="01_flowchart_ekosistem_seframe.png" alt="Ekosistem Bisnis SEFRAME"></div>
            </div>

            <div class="card">
                <h2>2. Flowchart Alur Operasional Superadmin <a class="btn" href="02_flowchart_superadmin.png" download>Download PNG</a></h2>
                <p>Menjelaskan 4 pilar tata kelola: Maker-Checker Kurs, Audit Top-up & Fraud Clawback, Promosi, dan Manajemen Pengguna.</p>
                <div class="img-wrap"><img src="02_flowchart_superadmin.png" alt="Flowchart Superadmin"></div>
            </div>

            <div class="card">
                <h2>3. Flowchart Alur Operasional Creator <a class="btn" href="03_flowchart_creator.png" download>Download PNG</a></h2>
                <p>Menjelaskan alur dari pemilihan rasio kanvas, upload overlay PNG, visual slot editor, live testing, hingga royalti token.</p>
                <div class="img-wrap"><img src="03_flowchart_creator.png" alt="Flowchart Creator"></div>
            </div>

            <div class="card">
                <h2>4. Flowchart Alur Operasional User <a class="btn" href="04_flowchart_user.png" download>Download PNG</a></h2>
                <p>Menjelaskan alur pengguna dari registrasi/login, top-up Midtrans, pemilihan frame, bilik foto real-time WebRTC, hingga unduh HD.</p>
                <div class="img-wrap"><img src="04_flowchart_user.png" alt="Flowchart User"></div>
            </div>

            <div class="card">
                <h2>5. Sequence Diagram Relasi & Sinergi Bisnis Terintegrasi <a class="btn" href="05_sequence_diagram_interaksi_terpadu.png" download>Download PNG</a></h2>
                <p>Diagram interaksi sekuensial lengkap antara Kreator, User Host, User Tamu, Superadmin, Sistem SEFRAME, dan Midtrans/Ledger.</p>
                <div class="img-wrap"><img src="05_sequence_diagram_interaksi_terpadu.png" alt="Sequence Diagram SEFRAME"></div>
            </div>

            <div class="card">
                <h2>6. Node Graph Arsitektur Sistem (5 Domain Fungsional) <a class="btn" href="06_nodegraph_arsitektur_sistem.png" download>Download PNG</a></h2>
                <p>Peta arsitektur backend & frontend 5 domain: Auth, Frame Studio, Live Photobooth Core, Token/Midtrans, dan Admin Governance.</p>
                <div class="img-wrap"><img src="06_nodegraph_arsitektur_sistem.png" alt="Node Graph Arsitektur SEFRAME"></div>
            </div>
        </div>
    </div>
</body>
</html>';
        file_put_contents($this->outDir.'/index.html', $html);
        echo '✅ Generated: '.$this->outDir."/index.html\n";
    }

    public function runAll()
    {
        $this->renderEkosistem();
        $this->renderSuperadmin();
        $this->renderCreator();
        $this->renderUser();
        $this->renderSequence();
        $this->renderNodeGraph();
        $this->generateHtmlPreview();
        echo "\n🎉 SEMUA DIAGRAM PNG BERHASIL DIGENERATE!\n";
    }
}

$renderer = new FlowchartRenderer('d:/PBL-SEFRAME/flowchart');
$renderer->runAll();
