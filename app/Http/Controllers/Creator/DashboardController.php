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

        $totalFrames = (clone $baseQuery)->count();
        $activeFrames = (clone $baseQuery)->where('is_active', true)->count();
        $draftFrames = (clone $baseQuery)->where('is_active', false)->count();
        $totalSlots = (clone $baseQuery)->sum('slot_count');

        $creatorFrameIds = (clone $baseQuery)->pluck('id');

        // Metrik pemakaian real dari tabel photo_sessions & session_photos
        $sessionsQuery = PhotoSession::whereIn('frame_id', $creatorFrameIds);
        $totalUsage = (clone $sessionsQuery)->count();
        $weeklyGain = (clone $sessionsQuery)
            ->where('created_at', '>=', now()->subDays(7))
            ->count();

        // Total royalti token dari sesi berbayar yang menggunakan frame kreator ini
        $totalRoyaltyTokens = (int) (clone $sessionsQuery)
            ->where('is_paid', true)
            ->sum('unlock_cost');

        $paidSessionsCount = (clone $sessionsQuery)
            ->where('is_paid', true)
            ->count();

        // Total foto HD yang dihasilkan pengguna pada frame kreator ini
        $sessionIds = (clone $sessionsQuery)->pluck('id');
        $totalPhotosGenerated = SessionPhoto::whereIn('photo_session_id', $sessionIds)->count();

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
