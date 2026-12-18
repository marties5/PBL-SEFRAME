<?php

namespace App\Http\Controllers\User;

use App\Enums\TopupStatus;
use App\Http\Controllers\Controller;
use App\Models\Frame;
use App\Models\PhotoSession;
use App\Models\SessionPhoto;
use App\Models\Topup;
use Illuminate\Http\Request;
use Illuminate\View\View;

class DashboardController extends Controller
{
    public function __invoke(Request $request): View
    {
        $user = $request->user();

        PhotoSession::purgeExpiredThrottled();

        $activeSession = PhotoSession::where('host_id', $user->id)
            ->active()
            ->with(['photos', 'frame'])
            ->latest()
            ->get()
            ->first(fn (PhotoSession $session) => ! $session->isLiveRoomClosed());

        $wallet = $user->walletOrCreate();

        $latestRejectedTopup = Topup::where('user_id', $user->id)
            ->where('status', TopupStatus::Cancelled->value)
            ->whereNotNull('rejection_reason')
            ->latest('reviewed_at')
            ->first();

        // Hasil sesi foto disimpan pada Host pemilik selama 7 hari sebelum terhapus otomatis
        $userSessionsQuery = PhotoSession::where('host_id', $user->id);

        $sessionTotals = (clone $userSessionsQuery)->toBase()->selectRaw(
            "COUNT(*) AS total, COUNT(CASE WHEN status IN ('completed', 'payment_pending') THEN 1 END) AS completed_total"
        )->first();

        $totalSessionsCount = (int) $sessionTotals->total;
        $completedSessionsCount = (int) $sessionTotals->completed_total;

        // Seluruh sesi Host yang ditampilkan pada galeri strip (tersimpan selama 7 hari)
        $recentSessions = (clone $userSessionsQuery)
            ->with(['photos' => fn ($q) => $q->latest(), 'frame'])
            ->withCount('photos')
            ->latest()
            ->take(8)
            ->get();

        $latestSession = $recentSessions->first();

        // Total foto HD tersimpan di database dari sesi milik Host (subquery, tanpa pluck ID ke memori)
        $savedPhotosCount = SessionPhoto::query()
            ->where(function ($q) use ($user) {
                $q->whereIn('photo_session_id', PhotoSession::query()->select('id')->where('host_id', $user->id))
                    ->orWhere('user_id', $user->id);
            })
            ->count();

        // Templat bingkai aktif dari database untuk dipilih langsung di dashboard
        $slotFilter = $request->input('slot_filter');
        $frameQuery = Frame::active()
            ->with('creator')
            ->when($slotFilter && $slotFilter !== 'all', fn ($q) => $q->where('slot_count', $slotFilter))
            ->latest();

        $availableFrames = $frameQuery->take(12)->get();
        $slotFrameCounts = Frame::cachedActiveCountsBySlot();
        $modalFrames = Frame::active()
            ->latest()
            ->get(['id', 'title', 'slot_count', 'price_points', 'aspect_ratio']);

        return view('user.dashboard', compact(
            'activeSession',
            'wallet',
            'latestRejectedTopup',
            'totalSessionsCount',
            'completedSessionsCount',
            'latestSession',
            'recentSessions',
            'savedPhotosCount',
            'availableFrames',
            'slotFrameCounts',
            'modalFrames'
        ));
    }
}
