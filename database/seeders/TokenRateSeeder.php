<?php

namespace Database\Seeders;

use App\Models\TokenRate;
use Illuminate\Database\Seeder;

class TokenRateSeeder extends Seeder
{
    /**
     * Rate awal: 1 token = Rp1.000 (dibuat sistem, langsung APPROVED).
     * Perubahan berikutnya wajib lewat Admin > Pembayaran > Rate Token (maker-checker).
     */
    public function run(): void
    {
        if (TokenRate::where('status', 'APPROVED')->exists()) {
            return;
        }

        TokenRate::create([
            'currency' => 'IDR',
            'token_units' => 1,
            'idr_units' => 1000,
            'min_topup_idr' => 10_000,
            'max_topup_idr' => 5_000_000,
            'step_idr' => 1_000,
            'status' => 'APPROVED',
            'effective_from' => now()->subMinute(),
            'note' => 'Rate awal (seed)',
        ]);
    }
}
