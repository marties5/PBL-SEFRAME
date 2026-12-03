<?php

namespace App\Services\Payment;

use App\Enums\TopupStatus;
use App\Models\PromotionRedemption;
use App\Models\Topup;
use App\Models\TopupQuote;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Symfony\Component\HttpKernel\Exception\HttpException;
use Throwable;

class TopupService
{
    public function __construct(
        private TokenConverter $converter,
        private RateService $rates,
        private PromotionService $promotions,
        private MidtransClient $midtrans,
        private MidtransConfig $config,
        private TopupCreditService $crediting,
        private AuditLogger $audit,
    ) {}

    /**
     * Hitung dan simpan quote sekali pakai (TTL 10 menit).
     */
    public function quote(User $user, int $amountIdr): TopupQuote
    {
        $this->assertRiskAllowed($user);

        $rate = $this->rates->activeRate();

        if (! $rate) {
            throw new HttpException(503, 'Rate token belum tersedia. Hubungi admin.');
        }

        $this->converter->assertValidAmount($amountIdr, $rate->min_topup_idr, $rate->max_topup_idr, $rate->step_idr);

        $base = $this->converter->baseTokens($amountIdr, $rate->token_units, $rate->idr_units);
        $remainder = $this->converter->remainderIdr($amountIdr, $base, $rate->token_units, $rate->idr_units);
        $best = $this->promotions->selectBest($user, $amountIdr, $base, now());

        return TopupQuote::create([
            'uuid' => (string) Str::uuid(),
            'user_id' => $user->id,
            'rate_id' => $rate->id,
            'amount_idr' => $amountIdr,
            'base_tokens' => $base,
            'bonus_tokens' => $best['bonus'] ?? 0,
            'rounding_remainder_idr' => $remainder,
            'promotion_id' => $best['promotion']->id ?? null,
            'expires_at' => now()->addMinutes((int) config('payments.quote_ttl_minutes', 10)),
        ]);
    }

    /**
     * Buat order dari quote. Idempotent terhadap Idempotency-Key.
     *
     * @return array{topup: Topup, bonus_unavailable: bool}
     */
    public function createOrder(User $user, TopupQuote $quote, string $idempotencyKey, ?string $ip, ?string $userAgent): array
    {
        $existing = Topup::where('user_id', $user->id)->where('idempotency_key', $idempotencyKey)->first();

        if ($existing) {
            if ($existing->quote_id !== $quote->id) {
                throw new HttpException(409, 'Idempotency-Key sudah dipakai untuk quote lain.');
            }

            return ['topup' => $existing, 'bonus_unavailable' => false];
        }

        if ($quote->user_id !== $user->id) {
            throw new HttpException(404, 'Quote tidak ditemukan.');
        }

        if ($quote->used_at !== null) {
            throw new HttpException(409, 'Quote sudah dipakai.');
        }

        if ($quote->expires_at->isPast()) {
            throw new HttpException(409, 'Quote sudah kedaluwarsa. Hitung ulang.');
        }

        $this->assertRiskAllowed($user, forOrder: true);

        $rate = $this->rates->activeRate();

        if (! $rate || $rate->id !== $quote->rate_id) {
            throw new HttpException(409, 'Rate token berubah. Hitung ulang quote.');
        }

        // Hitung ulang di server dan bandingkan dengan quote.
        $base = $this->converter->baseTokens($quote->amount_idr, $rate->token_units, $rate->idr_units);
        $best = $this->promotions->selectBest($user, $quote->amount_idr, $base, now());
        $recomputedBonus = $best['bonus'] ?? 0;
        $recomputedPromoId = $best['promotion']->id ?? null;

        if ($base !== $quote->base_tokens || $recomputedBonus !== $quote->bonus_tokens || $recomputedPromoId !== $quote->promotion_id) {
            throw new HttpException(409, 'Harga berubah sejak quote dibuat. Hitung ulang.');
        }

        $bonusUnavailable = false;

        $topup = DB::transaction(function () use ($user, $quote, $rate, $base, $best, $idempotencyKey, $ip, $userAgent, &$bonusUnavailable) {
            $bonus = $quote->bonus_tokens;
            $promotion = $best['promotion'] ?? null;
            $reserved = false;

            if ($promotion) {
                $reserved = $this->promotions->reserve($promotion, $bonus, now());

                if (! $reserved) {
                    $bonus = 0;
                    $promotion = null;
                    $bonusUnavailable = true;
                }
            }

            $topup = Topup::create([
                'order_id' => 'SEF-'.now()->format('ymd').'-'.Str::upper(Str::random(10)),
                'user_id' => $user->id,
                'quote_id' => $quote->id,
                'idempotency_key' => $idempotencyKey,
                'amount' => $quote->amount_idr,
                'rate_id' => $rate->id,
                'rate_token_units' => $rate->token_units,
                'rate_idr_units' => $rate->idr_units,
                'base_tokens' => $base,
                'bonus_tokens' => $bonus,
                'total_tokens' => $base + $bonus,
                'rounding_remainder_idr' => $quote->rounding_remainder_idr,
                'promotion_id' => $promotion?->id,
                'pricing_snapshot' => [
                    'rate' => ['id' => $rate->id, 'token_units' => $rate->token_units, 'idr_units' => $rate->idr_units],
                    'promotion' => $promotion ? $promotion->only(['id', 'name', 'type', 'bonus_bps', 'bonus_fixed_tokens', 'max_bonus_tokens']) : null,
                    'quote_uuid' => $quote->uuid,
                ],
                'status' => TopupStatus::Created->value,
                'ip_address' => $ip,
                'user_agent' => $userAgent ? mb_substr($userAgent, 0, 255) : null,
            ]);

            if ($promotion && $reserved) {
                PromotionRedemption::create([
                    'promotion_id' => $promotion->id,
                    'topup_id' => $topup->id,
                    'user_id' => $user->id,
                    'bonus_tokens' => $bonus,
                    'status' => 'RESERVED',
                ]);
            }

            $marked = TopupQuote::whereKey($quote->id)->whereNull('used_at')->update(['used_at' => now()]);

            if ($marked !== 1) {
                throw new HttpException(409, 'Quote sudah dipakai.');
            }

            return $topup;
        });

        try {
            $snap = $this->midtrans->createSnapTransaction($topup, $user);
            $topup->update(['snap_token' => $snap['token'], 'status' => TopupStatus::Pending->value]);

            $this->audit->log($user, 'topup.order_created', $topup, null, [
                'order_id' => $topup->order_id,
                'amount_idr' => $topup->amount,
                'total_tokens' => $topup->total_tokens,
            ]);
        } catch (Throwable $e) {
            report($e);
            $this->crediting->release($topup, TopupStatus::Failed);
            $this->audit->log($user, 'topup.snap_failed', $topup, null, [
                'order_id' => $topup->order_id,
                'amount_idr' => $topup->amount,
            ]);

            throw new HttpException(502, 'Gagal membuat transaksi pembayaran. Coba lagi beberapa saat.');
        }

        return ['topup' => $topup->fresh(), 'bonus_unavailable' => $bonusUnavailable];
    }

    /**
     * Anti-fraud sederhana: wallet beku, order pending bersamaan, velocity per jam.
     */
    private function assertRiskAllowed(User $user, bool $forOrder = false): void
    {
        if ($user->wallet?->is_frozen) {
            throw new HttpException(403, 'Akun dibekukan. Hubungi admin.');
        }

        if (! $this->config->isConfigured()) {
            throw new HttpException(503, 'Pembayaran belum dikonfigurasi oleh admin.');
        }

        $pending = Topup::where('user_id', $user->id)->whereIn('status', TopupStatus::openValues())->count();

        if ($forOrder && $pending >= (int) config('payments.max_pending_topups', 3)) {
            throw new HttpException(429, 'Terlalu banyak top-up yang belum dibayar. Selesaikan atau tunggu kedaluwarsa.');
        }

        $lastHour = Topup::where('user_id', $user->id)->where('created_at', '>=', now()->subHour())->count();

        if ($forOrder && $lastHour >= (int) config('payments.max_topups_per_hour', 10)) {
            throw new HttpException(429, 'Batas top-up per jam tercapai.');
        }
    }
}
