<?php

namespace App\Http\Controllers\Creator;

use App\Http\Controllers\Controller;
use App\Models\Frame;
use App\Models\PhotoSession;
use App\Models\SessionPhoto;
use App\Services\Payment\CreatorPayoutService;
use Illuminate\Http\Request;
use Illuminate\View\View;

class DashboardController extends Controller
{
    /**
     * Tampilkan halaman dashboard kreator dengan ringkasan statistik & katalog frame aktif dari database.
     */
    public function __invoke(Request $request, CreatorPayoutService $payouts): View
    {
        $user = $request->user();
        $payouts->syncUncreditedSessionRoyalties($user);
        $balance = $payouts->balanceBreakdown($user);

        $baseQuery = Frame::managedBy($user);

        // Statistik frame dalam satu query agregat
        $frameStats = (clone $baseQuery)->toBase()->selectRaw(
            'COUNT(*) AS total, COUNT(CASE WHEN is_active THEN 1 END) AS active_total, COALESCE(SUM(slot_count), 0) AS slots_total'
        )->first();

        $totalFrames = (int) $frameStats->total;
        $activeFrames = (int) $frameStats->active_total;
        $draftFrames = $totalFrames - $activeFrames;
        $totalSlots = (int) $frameStats->slots_total;

        // Metrik pemakaian sesi dihitung via subquery (tanpa memuat ribuan ID ke memori PHP)
        $creatorFrameIds = (clone $baseQuery)->select('id');

        $sessionStats = PhotoSession::query()->toBase()
            ->whereIn('frame_id', $creatorFrameIds)
            ->selectRaw(
                'COUNT(*) AS total, COUNT(CASE WHEN created_at >= ? THEN 1 END) AS weekly, COALESCE(SUM(CASE WHEN is_paid THEN unlock_cost END), 0) AS royalty, COUNT(CASE WHEN is_paid THEN 1 END) AS paid_total',
                [now()->subDays(7)]
            )
            ->first();

        $totalUsage = (int) $sessionStats->total;
        $weeklyGain = (int) $sessionStats->weekly;
        $totalRoyaltyTokens = (int) $sessionStats->royalty;
        $paidSessionsCount = (int) $sessionStats->paid_total;

        // Total foto HD yang dihasilkan pengguna pada frame kreator ini
        $totalPhotosGenerated = SessionPhoto::whereIn(
            'photo_session_id',
            PhotoSession::query()->select('id')->whereIn('frame_id', $creatorFrameIds)
        )->count();

        $frames = (clone $baseQuery)
            ->withCount('sessions')
            ->latest()
            ->take(6)
            ->get();

        return view('creator.dashboard', compact(
            'totalFrames',
            'activeFrames',
            'draftFrames',
            'totalSlots',
            'totalUsage',
            'weeklyGain',
            'totalRoyaltyTokens',
            'paidSessionsCount',
            'totalPhotosGenerated',
            'frames',
            'balance',
        ));
    }
}
