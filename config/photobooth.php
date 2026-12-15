<?php

return [
    /*
    | Token percobaan gratis yang diterima setiap pengguna baru.
    */
    'trial_tokens' => (int) env('PHOTOBOOTH_TRIAL_TOKENS', 3),

    /*
    | Lama ruang tunggu sebelum sesi dimulai (menit). Lewat batas ini sesi dihapus otomatis.
    */
    'waiting_minutes' => (int) env('PHOTOBOOTH_WAITING_MINUTES', 10),

    /*
    | Lama sesi foto berlangsung (menit).
    */
    'shoot_minutes' => (int) env('PHOTOBOOTH_SHOOT_MINUTES', 5),

    /*
    | Jumlah maksimal foto/jepretan per sesi walaupun waktu sesi masih tersisa.
    */
    'max_takes_per_session' => (int) env('PHOTOBOOTH_MAX_TAKES', 10),

    /*
    | Peringatan hapus sesi muncul saat sisa waktu tunggu <= nilai ini (detik).
    */
    'waiting_warning_seconds' => 60,

    /*
    | Batas waktu pembayaran setelah sesi foto selesai (detik). Lewat batas ini sesi belum dibayar dihapus.
    */
    'payment_grace_seconds' => (int) env('PHOTOBOOTH_PAYMENT_GRACE_SECONDS', 300),

    /*
    | Durasi sesi unduh bersama setelah pembayaran selesai sebelum ruang live ditutup otomatis (detik).
    */
    'download_grace_seconds' => (int) env('PHOTOBOOTH_DOWNLOAD_GRACE_SECONDS', 120),

    /*
    | Lama penyimpanan hasil foto pada akun Host pemilik sesi sebelum terhapus otomatis (hari).
    */
    'host_retention_days' => (int) env('PHOTOBOOTH_HOST_RETENTION_DAYS', 7),

    /*
    | Jeda sebelum sesi yang dihentikan host dihapus agar semua peserta sempat diberi tahu (detik).
    */
    'cancelled_grace_seconds' => 60,

    /*
    | Peserta dianggap terputus bila tidak mengirim sinyal lebih dari ini (detik).
    */
    'peer_ttl_seconds' => 12,
];
