<?php

return [

    /*
    |--------------------------------------------------------------------------
    | Midtrans (fallback dari .env; nilai di halaman Admin > Pembayaran menang)
    |--------------------------------------------------------------------------
    */
    'midtrans' => [
        'merchant_id' => env('MIDTRANS_MERCHANT_ID'),
        'client_key' => env('MIDTRANS_CLIENT_KEY'),
        'server_key' => env('MIDTRANS_SERVER_KEY'),
        'is_production' => (bool) env('MIDTRANS_IS_PRODUCTION', false),
    ],

    // Masa berlaku quote (menit)
    'quote_ttl_minutes' => 10,

    // Masa berlaku halaman pembayaran Snap (menit)
    'snap_expiry_minutes' => 60,

    // Anti-fraud: batas order pending bersamaan dan velocity per jam per user
    'max_pending_topups' => 3,
    'max_topups_per_hour' => 10,

    // Top-up dengan nominal >= nilai ini masuk REVIEW (kredit ditahan sampai disetujui admin). 0 = nonaktif
    'review_threshold_idr' => 2_500_000,

    // Guardrail perubahan rate: maksimal perubahan token per rupiah (persen) antar versi
    'max_rate_change_percent' => 50,
];
