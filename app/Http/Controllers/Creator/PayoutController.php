<?php

namespace App\Http\Controllers\Creator;

use App\Enums\PayoutStatus;
use App\Http\Controllers\Controller;
use App\Http\Requests\Creator\StoreCreatorPayoutRequest;
use App\Models\CreatorPayout;
use App\Models\LedgerEntry;
use App\Services\Payment\CreatorPayoutService;
use App\Services\Payment\TokenAuditService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\StreamedResponse;

class PayoutController extends Controller
{
    public function index(
        Request $request,
        CreatorPayoutService $payouts,
        TokenAuditService $auditService,
    ): View {
        $user = $request->user();

        $payouts->syncUncreditedSessionRoyalties($user);

        $wallet = $user->walletOrCreate()->fresh();
        $balance = $payouts->balanceBreakdown($user);
        $rateSnapshot = $payouts->currentRateSnapshot();

        $history = CreatorPayout::where('user_id', $user->id)
            ->with(['approver', 'transferrer', 'rejector'])
            ->orderByDesc('created_at')
            ->orderByDesc('id')
            ->paginate(10, ['*'], 'payouts_page')
            ->withQueryString();

        $statusTotals = CreatorPayout::query()->toBase()
            ->selectRaw('status, COUNT(*) AS total, COALESCE(SUM(tokens_requested), 0) AS tokens, COALESCE(SUM(amount_idr), 0) AS amount_idr')
            ->where('user_id', $user->id)
            ->whereIn('status', [PayoutStatus::Approved->value, PayoutStatus::Transferred->value])
            ->groupBy('status')
            ->get()
            ->keyBy('status');

        $approvedTotals = $statusTotals[PayoutStatus::Approved->value] ?? null;
        $transferredTotals = $statusTotals[PayoutStatus::Transferred->value] ?? null;

        $totalTransferredIdr = (int) ($transferredTotals->amount_idr ?? 0);
        $totalRedeemedTokens = (int) (($approvedTotals->tokens ?? 0) + ($transferredTotals->tokens ?? 0));
        $approvedAwaitingTransferCount = (int) ($approvedTotals->total ?? 0);

        $lastPayout = CreatorPayout::where('user_id', $user->id)
            ->orderByDesc('id')
            ->first();

        $recentLedger = LedgerEntry::where('wallet_id', $wallet->id)
            ->where('unit', 'TOKEN')
            ->where('account', 'USER_WALLET')
            ->with('topup')
            ->orderByDesc('created_at')
            ->orderByDesc('id')
            ->limit(15)
            ->get();

        $references = $auditService->resolveReferenceMap($recentLedger);

        return view('creator.payouts.index', [
            'wallet' => $wallet,
            'balance' => $balance,
            'rateSnapshot' => $rateSnapshot,
            'history' => $history,
            'totalTransferredIdr' => $totalTransferredIdr,
            'totalRedeemedTokens' => $totalRedeemedTokens,
            'approvedAwaitingTransferCount' => $approvedAwaitingTransferCount,
            'lastPayout' => $lastPayout,
            'recentLedger' => $recentLedger,
            'references' => $references,
            'minTokens' => (int) config('payments.payout.min_tokens', 5),
            'maxTokens' => (int) config('payments.payout.max_tokens', 100_000),
        ]);
    }

    public function store(StoreCreatorPayoutRequest $request, CreatorPayoutService $payouts): RedirectResponse
    {
        $payout = $payouts->requestPayout(
            $request->user(),
            $request->validated(),
            $request->ip(),
            $request->userAgent(),
        );

        return redirect()
            ->route('creator.payouts.index')
            ->with('success', "Pengajuan penukaran {$payout->payout_code} sebesar {$payout->tokens_requested} token (Rp".number_format($payout->amount_idr, 0, ',', '.').') berhasil dikirim dan menunggu persetujuan Admin SEFRAME.');
    }

    public function proof(Request $request, CreatorPayout $payout): StreamedResponse
    {
        $user = $request->user();

        if (! $user || ($payout->user_id !== $user->id && ! $user->hasRole('superadmin'))) {
            abort(404);
        }

        if (! $payout->hasProof()) {
            abort(404, 'Bukti transfer belum tersedia.');
        }

        $disk = (string) config('filesystems.payouts_disk', 'local');
        $path = $payout->transfer_proof_path;

        if (! Storage::disk($disk)->exists($path)) {
            abort(404, 'Berkas bukti transfer tidak ditemukan.');
        }

        $filename = 'Bukti-Transfer-'.$payout->payout_code.'.'.pathinfo($path, PATHINFO_EXTENSION);

        if ($request->boolean('download')) {
            return Storage::disk($disk)->download($path, $filename);
        }

        return Storage::disk($disk)->response($path, $filename);
    }
}
