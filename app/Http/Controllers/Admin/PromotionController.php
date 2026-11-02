<?php

namespace App\Http\Controllers\Admin;

use App\Enums\PromotionType;
use App\Http\Controllers\Controller;
use App\Models\Promotion;
use App\Services\Payment\PromotionService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class PromotionController extends Controller
{
    public function __construct(private PromotionService $promotions) {}

    public function index(): View
    {
        return view('admin.payments.promotions', [
            'promotions' => Promotion::with(['creator', 'approver', 'tiers'])->latest('id')->limit(50)->get(),
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:120'],
            'type' => ['required', Rule::enum(PromotionType::class)],
            'bonus_bps' => ['required_if:type,PERCENT_BONUS,MULTIPLIER', 'nullable', 'integer', 'min:1', 'max:100000'],
            'bonus_fixed_tokens' => ['required_if:type,FIXED_BONUS', 'nullable', 'integer', 'min:1'],
            'tiers' => ['required_if:type,TIERED_BONUS', 'nullable', 'array', 'min:1'],
            'tiers.*.min_amount_idr' => ['required_with:tiers', 'integer', 'min:0'],
            'tiers.*.max_amount_idr' => ['nullable', 'integer', 'min:1'],
            'tiers.*.bonus_bps' => ['nullable', 'integer', 'min:1', 'max:100000'],
            'tiers.*.bonus_fixed_tokens' => ['nullable', 'integer', 'min:1'],
            'max_bonus_tokens' => ['nullable', 'integer', 'min:1'],
            'min_amount_idr' => ['nullable', 'integer', 'min:0'],
            'starts_at' => ['nullable', 'date'],
            'ends_at' => ['nullable', 'date', 'after:starts_at'],
            'quota_total' => ['nullable', 'integer', 'min:1'],
            'per_user_limit' => ['nullable', 'integer', 'min:1'],
            'budget_tokens' => ['nullable', 'integer', 'min:1'],
            'priority' => ['nullable', 'integer', 'min:1', 'max:1000'],
            'first_topup_only' => ['nullable', 'boolean'],
        ]);

        $tiers = $data['tiers'] ?? [];
        unset($data['tiers']);

        $data['min_amount_idr'] = (int) ($data['min_amount_idr'] ?? 0);
        $data['priority'] = (int) ($data['priority'] ?? 100);
        $data['first_topup_only'] = $request->boolean('first_topup_only');

        if (in_array($data['type'], [PromotionType::PercentBonus->value, PromotionType::Multiplier->value], true)) {
            $data['bonus_fixed_tokens'] = null;
        } elseif ($data['type'] === PromotionType::FixedBonus->value) {
            $data['bonus_bps'] = null;
        } else {
            $data['bonus_bps'] = null;
            $data['bonus_fixed_tokens'] = null;
        }

        $this->promotions->propose($request->user(), $data, $tiers);

        return back()->with('success', 'Promo diajukan. Menunggu persetujuan admin lain (maker-checker).');
    }

    public function approve(Request $request, Promotion $promotion): RedirectResponse
    {
        $this->promotions->approve($promotion, $request->user());

        return back()->with('success', 'Promo disetujui dan aktif sesuai periodenya.');
    }

    public function pause(Request $request, Promotion $promotion): RedirectResponse
    {
        $this->promotions->pause($promotion, $request->user());

        return back()->with('success', 'Promo dijeda. Order yang sudah mereservasi kuota tetap dihormati.');
    }

    public function resume(Request $request, Promotion $promotion): RedirectResponse
    {
        $this->promotions->resume($promotion, $request->user());

        return back()->with('success', 'Promo diaktifkan kembali.');
    }
}
