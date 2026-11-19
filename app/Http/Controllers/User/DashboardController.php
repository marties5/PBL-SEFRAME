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

        $totalSessionsCount = (clone $userSessionsQuery)->count();
        $completedSessionsCount = (clone $userSessionsQuery)
            ->whereIn('status', ['completed', 'payment_pending'])
            ->count();

        $latestSession = (clone $userSessionsQuery)->latest()->first();

        // Seluruh sesi Host yang ditampilkan pada galeri strip (tersimpan selama 7 hari)
        $recentSessions = (clone $userSessionsQuery)
            ->with(['photos' => fn ($q) => $q->latest(), 'frame'])
            ->withCount('photos')
            ->latest()
            ->take(8)
            ->get();

        // Total foto HD tersimpan di database dari sesi milik Host
        $userSessionIds = (clone $userSessionsQuery)->pluck('id');
        $savedPhotosCount = SessionPhoto::whereIn('photo_session_id', $userSessionIds)
            ->orWhere('user_id', $user->id)
            ->count();

        // Templat bingkai aktif dari database untuk dipilih langsung di dashboard
        $slotFilter = $request->input('slot_filter');
        $frameQuery = Frame::active()
            ->with('creator')
            ->when($slotFilter && $slotFilter !== 'all', fn ($q) => $q->where('slot_count', $slotFilter))
            ->latest();

        $availableFrames = $frameQuery->take(12)->get();

        return view('user.dashboard', compact(
            'activeSession',
            'wallet',
            'latestRejectedTopup',
            'totalSessionsCount',
            'completedSessionsCount',
            'latestSession',
            'recentSessions',
            'savedPhotosCount',
            'availableFrames'
        ));
    }
}
