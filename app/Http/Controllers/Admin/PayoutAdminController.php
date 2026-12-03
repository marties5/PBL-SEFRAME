<?php

namespace App\Http\Controllers\Admin;

use App\Enums\PayoutStatus;
use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\ApproveCreatorPayoutRequest;
use App\Http\Requests\Admin\MarkTransferredCreatorPayoutRequest;
use App\Http\Requests\Admin\RejectCreatorPayoutRequest;
use App\Models\CreatorPayout;
use App\Services\Payment\CreatorPayoutService;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class PayoutAdminController extends Controller
{
    public function index(Request $request): View
    {
        $statusFilter = strtoupper(trim((string) $request->query('status', '')));
        $riskOnly = $request->boolean('flagged');
        $search = trim((string) $request->query('search', ''));

        $payouts = CreatorPayout::query()
            ->with(['user', 'wallet', 'approver', 'transferrer', 'rejector'])
            ->when(in_array($statusFilter, array_column(PayoutStatus::cases(), 'value'), true), function (Builder $q) use ($statusFilter) {
                $q->where('status', $statusFilter);
            })
            ->when($riskOnly, fn (Builder $q) => $q->where('risk_score', '>', 0))
            ->when($search !== '', function (Builder $q) use ($search) {
                $q->where(function (Builder $sub) use ($search) {
                    $sub->where('payout_code', 'like', "%{$search}%")
                        ->orWhere('account_number', 'like', "%{$search}%")
                        ->orWhere('account_holder_name', 'like', "%{$search}%")
                        ->orWhereHas('user', fn (Builder $u) => $u->where('name', 'like', "%{$search}%")->orWhere('email', 'like', "%{$search}%"));
                });
            })
            ->orderByRaw("CASE status WHEN 'PENDING' THEN 0 WHEN 'APPROVED' THEN 1 WHEN 'TRANSFERRED' THEN 2 ELSE 3 END")
            ->orderByDesc('created_at')
            ->orderByDesc('id')
            ->paginate(20)
            ->withQueryString();

        $pendingQuery = CreatorPayout::where('status', PayoutStatus::Pending->value);
        $approvedQuery = CreatorPayout::where('status', PayoutStatus::Approved->value);
        $transferredQuery = CreatorPayout::where('status', PayoutStatus::Transferred->value);

        return view('admin.payments.payouts', [
            'payouts' => $payouts,
            'statusFilter' => $statusFilter,
            'riskOnly' => $riskOnly,
            'search' => $search,
            'pendingCount' => (int) (clone $pendingQuery)->count(),
            'pendingTokens' => (int) (clone $pendingQuery)->sum('tokens_requested'),
            'approvedCount' => (int) (clone $approvedQuery)->count(),
            'approvedAmountIdr' => (int) (clone $approvedQuery)->sum('amount_idr'),
            'transferredCount' => (int) (clone $transferredQuery)->count(),
            'transferredAmountIdr' => (int) (clone $transferredQuery)->sum('amount_idr'),
            'flaggedActiveCount' => (int) CreatorPayout::whereIn('status', [PayoutStatus::Pending->value, PayoutStatus::Approved->value])
                ->where('risk_score', '>', 0)
                ->count(),
        ]);
    }

    public function approve(
        ApproveCreatorPayoutRequest $request,
        CreatorPayout $payout,
        CreatorPayoutService $service,
    ): RedirectResponse {
        $updated = $service->approve($payout, $request->user(), $request->validated('admin_note'));

        return back()->with(
            'success',
            "Pengajuan {$updated->payout_code} disetujui. Sebanyak {$updated->tokens_requested} token telah otomatis dipotong dari dompet Creator. Silakan lakukan transfer manual sebesar Rp".number_format($updated->amount_idr, 0, ',', '.').' lalu unggah bukti transfer.'
        );
    }

    public function markTransferred(
        MarkTransferredCreatorPayoutRequest $request,
        CreatorPayout $payout,
        CreatorPayoutService $service,
    ): RedirectResponse {
        $updated = $service->markTransferred(
            $payout,
            $request->user(),
            $request->file('transfer_proof'),
            $request->validated('transfer_reference'),
            $request->validated('admin_note'),
        );

        return back()->with(
            'success',
            "Status pengajuan {$updated->payout_code} berhasil diubah menjadi Sudah Ditransfer dan bukti transfer kini dapat dilihat oleh Creator."
        );
    }

    public function reject(
        RejectCreatorPayoutRequest $request,
        CreatorPayout $payout,
        CreatorPayoutService $service,
    ): RedirectResponse {
        $wasApproved = $payout->status === PayoutStatus::Approved;

        $updated = $service->reject(
            $payout,
            $request->user(),
            $request->validated('reason'),
            $request->boolean('freeze_wallet'),
        );

        $refundNote = $wasApproved ? " Saldo {$updated->tokens_requested} token telah dikembalikan utuh ke dompet Creator." : '';

        return back()->with('success', "Pengajuan {$updated->payout_code} telah ditolak.{$refundNote}");
    }
}
