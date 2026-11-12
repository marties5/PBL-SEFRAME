<?php

namespace App\Http\Controllers\Admin;

use App\Enums\TopupStatus;
use App\Http\Controllers\Controller;
use App\Models\Topup;
use App\Services\Payment\TopupCreditService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class TopupAdminController extends Controller
{
    public function index(): View
    {
        return view('admin.payments.topups', [
            'topups' => Topup::with(['user', 'reviewer'])->latest('id')->limit(50)->get(),
            'reviewCount' => Topup::where('status', TopupStatus::Review->value)->count(),
        ]);
    }

    public function approveReview(Request $request, Topup $topup, TopupCreditService $crediting): RedirectResponse
    {
        $result = $crediting->approveReview($topup, $request->user());

        return back()->with($result === 'credited' ? 'success' : 'error', $result === 'credited'
            ? "Top-up {$topup->order_id} disetujui dan {$topup->total_tokens} token telah dikreditkan ke dompet user."
            : 'Top-up tidak dalam status REVIEW.');
    }

    public function rejectReview(Request $request, Topup $topup, TopupCreditService $crediting): RedirectResponse
    {
        $data = $request->validate([
            'reason' => ['required', 'string', 'min:5', 'max:255'],
            'freeze_wallet' => ['nullable', 'boolean'],
        ], [
            'reason.required' => 'Alasan penolakan wajib diisi agar user mengetahui penyebab penolakan.',
            'reason.min' => 'Alasan penolakan minimal 5 karakter.',
        ]);

        $result = $crediting->rejectReview(
            $topup,
            $request->user(),
            $data['reason'],
            $request->boolean('freeze_wallet'),
        );

        return back()->with($result === 'rejected' ? 'success' : 'error', $result === 'rejected'
            ? "Top-up {$topup->order_id} ditolak (CANCELLED), kuota promo dilepas, dan informasi pengembalian dana telah ditampilkan ke user. Lanjutkan refund dana via Dashboard Midtrans (MAP) / rekonsiliasi bank."
            : 'Top-up tidak dalam status REVIEW.');
    }

    public function clawback(Request $request, Topup $topup, TopupCreditService $crediting): RedirectResponse
    {
        $result = $crediting->clawback($topup, $request->user(), 'manual_admin_clawback');

        return back()->with($result === 'clawed_back' ? 'success' : 'error', $result === 'clawed_back'
            ? 'Clawback berhasil: token utama & bonus dipotong, dompet dibekukan, dan promo user ditangguhkan.'
            : 'Hanya top-up berstatus CREDITED yang dapat di-clawback.');
    }
}
