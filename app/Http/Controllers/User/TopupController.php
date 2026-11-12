<?php

namespace App\Http\Controllers\User;

use App\Enums\TopupStatus;
use App\Http\Controllers\Controller;
use App\Models\Topup;
use App\Models\TopupQuote;
use App\Services\Payment\MidtransConfig;
use App\Services\Payment\RateService;
use App\Services\Payment\TopupCreditService;
use App\Services\Payment\TopupService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Illuminate\View\View;

class TopupController extends Controller
{
    public function __construct(
        private TopupService $topups,
        private RateService $rates,
        private MidtransConfig $config,
        private TopupCreditService $crediting,
    ) {}

    public function index(Request $request): View
    {
        $user = $request->user();
        $wallet = $user->walletOrCreate();
        $rate = $this->rates->activeRate();

        $history = Topup::where('user_id', $user->id)->latest()->limit(15)->get();
        $rejectedTopups = $history->filter(fn (Topup $item) => $item->isRejectedByAdmin())->values();

        return view('user.topup', [
            'wallet' => $wallet,
            'rate' => $rate,
            'history' => $history,
            'rejectedTopups' => $rejectedTopups,
            'paymentReady' => $this->config->isConfigured(),
            'clientKey' => $this->config->clientKey(),
            'snapJsUrl' => $this->config->snapJsUrl(),
            'presets' => [10000, 25000, 50000, 100000, 250000],
        ]);
    }

    /**
     * Klien hanya mengirim amount; semua angka dihitung server.
     */
    public function quote(Request $request): JsonResponse
    {
        $data = $request->validate(['amount' => ['required', 'integer', 'min:1']]);

        $quote = $this->topups->quote($request->user(), (int) $data['amount']);
        $quote->load('promotion:id,name');

        return response()->json([
            'quote_id' => $quote->uuid,
            'amount' => $quote->amount_idr,
            'base_tokens' => $quote->base_tokens,
            'bonus_tokens' => $quote->bonus_tokens,
            'total_tokens' => $quote->totalTokens(),
            'rounding_remainder_idr' => $quote->rounding_remainder_idr,
            'promotion' => $quote->promotion?->name,
            'expires_at' => $quote->expires_at->toIso8601String(),
        ]);
    }

    /**
     * Klien hanya mengirim quote_id + Idempotency-Key.
     */
    public function store(Request $request): JsonResponse
    {
        $data = $request->validate(['quote_id' => ['required', 'uuid']]);

        $key = $request->header('Idempotency-Key') ?: $request->input('idempotency_key');

        if (blank($key) || Str::length($key) > 100) {
            abort(422, 'Header Idempotency-Key wajib diisi (maks 100 karakter).');
        }

        $quote = TopupQuote::where('uuid', $data['quote_id'])->firstOrFail();

        $result = $this->topups->createOrder($request->user(), $quote, $key, $request->ip(), $request->userAgent());
        $topup = $result['topup'];

        return response()->json([
            'order_id' => $topup->order_id,
            'snap_token' => $topup->snap_token,
            'status' => $topup->status->value,
            'total_tokens' => $topup->total_tokens,
            'bonus_unavailable' => $result['bonus_unavailable'],
            'message' => $result['bonus_unavailable'] ? 'Kuota promo habis, top-up dilanjutkan tanpa bonus.' : null,
        ], 201);
    }

    /**
     * Sinkronisasi status ke Midtrans Status API (berguna di lokal tanpa webhook publik).
     */
    public function sync(Request $request, Topup $topup): JsonResponse
    {
        abort_unless($topup->user_id === $request->user()->id, 404);

        if (in_array($topup->status, [TopupStatus::Created, TopupStatus::Pending], true)) {
            $this->crediting->syncFromMidtrans($topup);
        }

        $topup->refresh();

        return response()->json([
            'order_id' => $topup->order_id,
            'status' => $topup->status->value,
            'status_label' => $topup->displayStatusLabel(),
            'is_rejected_by_admin' => $topup->isRejectedByAdmin(),
            'rejection_reason' => $topup->rejection_reason,
            'refund_instruction' => $topup->isRejectedByAdmin() ? $topup->refundInstruction() : null,
            'total_tokens' => $topup->total_tokens,
            'balance' => $request->user()->walletOrCreate()->fresh()->token_balance,
        ]);
    }
}
