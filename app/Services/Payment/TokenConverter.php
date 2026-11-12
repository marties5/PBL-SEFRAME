<?php

namespace App\Services\Payment;

use Illuminate\Validation\ValidationException;

/**
 * Fungsi konversi murni (integer only, tanpa float).
 */
class TokenConverter
{
    /**
     * base_tokens = floor(amount_idr * token_units / idr_units)
     */
    public function baseTokens(int $amountIdr, int $tokenUnits, int $idrUnits): int
    {
        return intdiv($amountIdr * $tokenUnits, $idrUnits);
    }

    /**
     * Sisa rupiah yang tidak terkonversi: amount - ceil_div(base * idr_units, token_units).
     */
    public function remainderIdr(int $amountIdr, int $baseTokens, int $tokenUnits, int $idrUnits): int
    {
        $consumed = intdiv($baseTokens * $idrUnits + $tokenUnits - 1, $tokenUnits);

        return $amountIdr - $consumed;
    }

    /**
     * PERCENT_BONUS: floor(base * bps / 10000).
     */
    public function percentBonus(int $baseTokens, int $bonusBps): int
    {
        return intdiv($baseTokens * $bonusBps, 10000);
    }

    /**
     * Terapkan cap bonus jika ada.
     */
    public function capBonus(int $bonus, ?int $maxBonusTokens): int
    {
        return $maxBonusTokens === null ? $bonus : min($bonus, $maxBonusTokens);
    }

    /**
     * Validasi nominal terhadap min/max/step. Gagal → 422.
     */
    public function assertValidAmount(int $amountIdr, int $min, int $max, int $step): void
    {
        if ($amountIdr < $min || $amountIdr > $max) {
            throw ValidationException::withMessages([
                'amount' => 'Nominal top-up harus antara Rp'.number_format($min, 0, ',', '.').' dan Rp'.number_format($max, 0, ',', '.').'.',
            ]);
        }

        if ($step > 0 && $amountIdr % $step !== 0) {
            throw ValidationException::withMessages([
                'amount' => 'Nominal top-up harus kelipatan Rp'.number_format($step, 0, ',', '.').'.',
            ]);
        }
    }
}
