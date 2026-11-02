<?php

namespace App\Services\Payment;

use App\Enums\PromotionType;
use App\Enums\TopupStatus;
use App\Models\Promotion;
use App\Models\PromotionRedemption;
use App\Models\PromotionVersion;
use App\Models\Topup;
use App\Models\User;
use Carbon\CarbonInterface;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class PromotionService
{
    public function __construct(private TokenConverter $converter, private AuditLogger $audit) {}

    /**
     * Hitung bonus satu promo terhadap base_tokens & amountIdr (floor, lalu cap).
     */
    public function computeBonus(Promotion $promotion, int $baseTokens, int $amountIdr = 0): int
    {
        $bonus = match ($promotion->type) {
            PromotionType::PercentBonus->value,
            PromotionType::Multiplier->value => $this->converter->percentBonus($baseTokens, (int) $promotion->bonus_bps),
            PromotionType::FixedBonus->value => (int) $promotion->bonus_fixed_tokens,
            PromotionType::TieredBonus->value => $this->computeTieredBonus($promotion, $baseTokens, $amountIdr),
            default => 0,
        };

        return $this->converter->capBonus($bonus, $promotion->max_bonus_tokens);
    }

    private function computeTieredBonus(Promotion $promotion, int $baseTokens, int $amountIdr): int
    {
        $tiers = $promotion->relationLoaded('tiers') ? $promotion->tiers : $promotion->tiers()->get();

        $matched = $tiers->first(function ($tier) use ($amountIdr) {
            $aboveMin = $amountIdr >= $tier->min_amount_idr;
            $belowMax = $tier->max_amount_idr === null || $amountIdr < $tier->max_amount_idr;

            return $aboveMin && $belowMax;
        });

        if (! $matched) {
            return 0;
        }

        if ($matched->bonus_bps !== null && $matched->bonus_bps > 0) {
            return $this->converter->percentBonus($baseTokens, (int) $matched->bonus_bps);
        }

        return (int) ($matched->bonus_fixed_tokens ?? 0);
    }

    /**
     * Pilih promo terbaik (tanpa stacking): bonus terbesar; tie-break priority kecil lalu created_at tertua.
     *
     * @return array{promotion: Promotion, bonus: int}|null
     */
    public function selectBest(User $user, int $amountIdr, int $baseTokens, CarbonInterface $now): ?array
    {
        if ($user->wallet?->promo_suspended) {
            return null;
        }

        $isFirstTopup = ! Topup::where('user_id', $user->id)->where('status', TopupStatus::Credited->value)->exists();

        $candidates = Promotion::runningAt($now)
            ->with('tiers')
            ->where('min_amount_idr', '<=', $amountIdr)
            ->get()
            ->map(function (Promotion $promotion) use ($user, $amountIdr, $baseTokens, $isFirstTopup, $now) {
                if (! $this->matchesSchedule($promotion, $now)) {
                    return null;
                }

                if (! $this->matchesEligibility($promotion, $user, $isFirstTopup)) {
                    return null;
                }

                if ($promotion->quota_total !== null && $promotion->quota_used >= $promotion->quota_total) {
                    return null;
                }

                if ($promotion->first_topup_only && ! $isFirstTopup) {
                    return null;
                }

                if ($promotion->per_user_limit !== null) {
                    $used = PromotionRedemption::where('promotion_id', $promotion->id)
                        ->where('user_id', $user->id)
                        ->whereIn('status', ['RESERVED', 'REDEEMED'])
                        ->count();

                    if ($used >= $promotion->per_user_limit) {
                        return null;
                    }
                }

                $bonus = $this->computeBonus($promotion, $baseTokens, $amountIdr);

                if ($bonus <= 0) {
                    return null;
                }

                if ($promotion->budget_tokens !== null && $promotion->budget_used + $bonus > $promotion->budget_tokens) {
                    return null;
                }

                return ['promotion' => $promotion, 'bonus' => $bonus];
            })
            ->filter()
            ->sort(function (array $a, array $b) {
                return [$b['bonus'], $a['promotion']->priority, $a['promotion']->created_at]
                    <=> [$a['bonus'], $b['promotion']->priority, $b['promotion']->created_at];
            });

        return $candidates->first();
    }

    private function matchesSchedule(Promotion $promotion, CarbonInterface $now): bool
    {
        $schedule = $promotion->schedule;

        if (empty($schedule)) {
            return true;
        }

        $wib = $now->copy()->setTimezone('Asia/Jakarta');

        if (! empty($schedule['days']) && is_array($schedule['days'])) {
            $days = array_map('intval', $schedule['days']);
            if (! in_array($wib->dayOfWeekIso, $days, true)) {
                return false;
            }
        }

        if (isset($schedule['start_hour'], $schedule['end_hour'])) {
            $hour = (int) $wib->hour;
            if ($hour < (int) $schedule['start_hour'] || $hour >= (int) $schedule['end_hour']) {
                return false;
            }
        }

        return true;
    }

    private function matchesEligibility(Promotion $promotion, User $user, bool $isFirstTopup): bool
    {
        $eligibility = $promotion->eligibility;

        if (empty($eligibility)) {
            return true;
        }

        if (! empty($eligibility['first_topup_only']) && ! $isFirstTopup) {
            return false;
        }

        if (! empty($eligibility['min_account_age_days']) && $user->created_at) {
            if ($user->created_at->diffInDays(now()) < (int) $eligibility['min_account_age_days']) {
                return false;
            }
        }

        return true;
    }

    /**
     * Reservasi kuota & budget dengan satu UPDATE atomik. false = habis (lanjut tanpa bonus).
     */
    public function reserve(Promotion $promotion, int $bonus, CarbonInterface $now): bool
    {
        $affected = Promotion::query()
            ->whereKey($promotion->id)
            ->where('status', 'ACTIVE')
            ->where(fn ($q) => $q->whereNull('starts_at')->orWhere('starts_at', '<=', $now))
            ->where(fn ($q) => $q->whereNull('ends_at')->orWhere('ends_at', '>=', $now))
            ->where(fn ($q) => $q->whereNull('quota_total')->orWhereRaw('quota_used + 1 <= quota_total'))
            ->where(fn ($q) => $q->whereNull('budget_tokens')->orWhereRaw('budget_used + ? <= budget_tokens', [$bonus]))
            ->update([
                'quota_used' => DB::raw('quota_used + 1'),
                'budget_used' => DB::raw('budget_used + '.(int) $bonus),
            ]);

        return $affected === 1;
    }

    /**
     * Lepas reservasi sekali saja (dijaga status redemption RESERVED).
     */
    public function release(Topup $topup): void
    {
        $redemption = PromotionRedemption::where('topup_id', $topup->id)->where('status', 'RESERVED')->first();

        if (! $redemption) {
            return;
        }

        $flipped = PromotionRedemption::whereKey($redemption->id)->where('status', 'RESERVED')->update(['status' => 'RELEASED']);

        if ($flipped === 1) {
            Promotion::whereKey($redemption->promotion_id)->update([
                'quota_used' => DB::raw('quota_used - 1'),
                'budget_used' => DB::raw('budget_used - '.(int) $redemption->bonus_tokens),
            ]);
        }
    }

    /**
     * Maker: ajukan promo (PENDING). Validasi tipe & parameter, simpan versi ke-1.
     *
     * @param  array<string, mixed>  $data
     * @param  array<int, array<string, int|null>>  $tiers
     */
    public function propose(User $maker, array $data, array $tiers = []): Promotion
    {
        return DB::transaction(function () use ($maker, $data, $tiers) {
            $promotion = Promotion::create($data + ['status' => 'PENDING', 'created_by' => $maker->id]);

            foreach ($tiers as $tier) {
                $promotion->tiers()->create($tier);
            }

            PromotionVersion::create([
                'promotion_id' => $promotion->id,
                'version' => 1,
                'snapshot' => $promotion->load('tiers')->toArray(),
                'created_by' => $maker->id,
            ]);

            $this->audit->log($maker, 'promotion.proposed', $promotion, null, $promotion->toArray());

            return $promotion;
        });
    }

    public function approve(Promotion $promotion, User $checker): Promotion
    {
        if ($promotion->status !== 'PENDING') {
            throw ValidationException::withMessages(['promotion' => 'Hanya promo berstatus PENDING yang bisa disetujui.']);
        }

        if ($promotion->created_by !== null && $promotion->created_by === $checker->id) {
            throw ValidationException::withMessages(['promotion' => 'Maker-checker: pembuat promo tidak boleh menyetujui promo yang sama.']);
        }

        $before = $promotion->toArray();
        $promotion->update(['status' => 'ACTIVE', 'approved_by' => $checker->id, 'approved_at' => now()]);

        PromotionVersion::where('promotion_id', $promotion->id)
            ->orderByDesc('version')
            ->limit(1)
            ->update(['approved_by' => $checker->id, 'approved_at' => now()]);

        $this->audit->log($checker, 'promotion.approved', $promotion, $before, $promotion->fresh()->toArray());

        return $promotion;
    }

    /**
     * Kill switch: promo PAUSED tidak dipilih lagi; order yang sudah mereservasi tetap dihormati.
     */
    public function pause(Promotion $promotion, User $actor): Promotion
    {
        $before = $promotion->toArray();
        $promotion->update(['status' => 'PAUSED']);
        $this->audit->log($actor, 'promotion.paused', $promotion, $before, $promotion->fresh()->toArray());

        return $promotion;
    }

    public function resume(Promotion $promotion, User $actor): Promotion
    {
        if ($promotion->status !== 'PAUSED') {
            return $promotion;
        }

        $before = $promotion->toArray();
        $promotion->update(['status' => 'ACTIVE']);
        $this->audit->log($actor, 'promotion.resumed', $promotion, $before, $promotion->fresh()->toArray());

        return $promotion;
    }
}
