<?php

namespace App\Services\Payment;

use App\Models\TokenRate;
use App\Models\User;
use Carbon\CarbonInterface;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class RateService
{
    public function __construct(private AuditLogger $audit) {}

    public function activeRate(?CarbonInterface $at = null): ?TokenRate
    {
        if ($at !== null) {
            return $this->queryActiveRate($at);
        }

        // Cache atribut mentah (array) agar aman dengan config cache.serializable_classes = false
        $attributes = Cache::remember(
            TokenRate::ACTIVE_CACHE_KEY,
            now()->addMinute(),
            fn () => $this->queryActiveRate(now())?->getAttributes() ?? []
        );

        if (! is_array($attributes) || $attributes === []) {
            return null;
        }

        return (new TokenRate)->newFromBuilder($attributes);
    }

    private function queryActiveRate(CarbonInterface $at): ?TokenRate
    {
        return TokenRate::activeAt($at)
            ->where('currency', 'IDR')
            ->orderByDesc('effective_from')
            ->first();
    }

    /**
     * Maker: ajukan versi rate baru (status PENDING, menunggu checker).
     *
     * @param  array{token_units: int, idr_units: int, min_topup_idr: int, max_topup_idr: int, step_idr: int, effective_from: mixed, note?: ?string}  $data
     */
    public function propose(User $maker, array $data): TokenRate
    {
        $rate = TokenRate::create([
            'currency' => 'IDR',
            'token_units' => (int) $data['token_units'],
            'idr_units' => (int) $data['idr_units'],
            'min_topup_idr' => (int) $data['min_topup_idr'],
            'max_topup_idr' => (int) $data['max_topup_idr'],
            'step_idr' => (int) $data['step_idr'],
            'status' => 'PENDING',
            'effective_from' => $data['effective_from'],
            'created_by' => $maker->id,
            'note' => $data['note'] ?? null,
        ]);

        $this->audit->log($maker, 'token_rate.proposed', $rate, null, $rate->toArray());

        return $rate;
    }

    /**
     * Checker: setujui rate. Wajib berbeda dari maker, lolos guardrail, dan menutup versi sebelumnya.
     */
    public function approve(TokenRate $rate, User $checker): TokenRate
    {
        if ($rate->status !== 'PENDING') {
            throw ValidationException::withMessages(['rate' => 'Hanya rate berstatus PENDING yang bisa disetujui.']);
        }

        if ($rate->created_by !== null && $rate->created_by === $checker->id) {
            throw ValidationException::withMessages(['rate' => 'Maker-checker: pembuat rate tidak boleh menyetujui rate yang sama.']);
        }

        return DB::transaction(function () use ($rate, $checker) {
            $effectiveFrom = $rate->effective_from ?? now();
            $current = $this->activeRate($effectiveFrom);

            if ($current) {
                $this->assertWithinGuardrail($current, $rate);
            }

            $laterApproved = TokenRate::where('status', 'APPROVED')
                ->where('id', '!=', $rate->id)
                ->where('effective_from', '>=', $effectiveFrom)
                ->exists();

            if ($laterApproved) {
                throw ValidationException::withMessages(['rate' => 'Sudah ada rate APPROVED dengan tanggal berlaku yang sama atau lebih baru.']);
            }

            $before = $rate->toArray();

            if ($current) {
                $current->update(['effective_to' => $effectiveFrom]);
            }

            $rate->update([
                'status' => 'APPROVED',
                'effective_from' => $effectiveFrom,
                'approved_by' => $checker->id,
                'approved_at' => now(),
            ]);

            $this->audit->log($checker, 'token_rate.approved', $rate, $before, $rate->fresh()->toArray());

            return $rate;
        });
    }

    public function reject(TokenRate $rate, User $checker): TokenRate
    {
        if ($rate->status !== 'PENDING') {
            throw ValidationException::withMessages(['rate' => 'Hanya rate berstatus PENDING yang bisa ditolak.']);
        }

        $before = $rate->toArray();
        $rate->update(['status' => 'REJECTED', 'approved_by' => $checker->id, 'approved_at' => now()]);
        $this->audit->log($checker, 'token_rate.rejected', $rate, $before, $rate->fresh()->toArray());

        return $rate;
    }

    /**
     * Batas perubahan token-per-rupiah antar versi (integer math, tanpa float).
     */
    private function assertWithinGuardrail(TokenRate $old, TokenRate $new): void
    {
        $maxPercent = (int) config('payments.max_rate_change_percent', 50);

        // |new.t/new.i - old.t/old.i| / (old.t/old.i) * 100 <= maxPercent
        $diff = abs($new->token_units * $old->idr_units - $old->token_units * $new->idr_units);
        $baseline = $old->token_units * $new->idr_units;

        if ($diff * 100 > $maxPercent * $baseline) {
            throw ValidationException::withMessages([
                'rate' => "Guardrail: perubahan rate melebihi {$maxPercent}% dari rate aktif ({$old->describe()}).",
            ]);
        }
    }
}
