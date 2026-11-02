<?php

namespace App\Http\Controllers\User;

use App\Enums\TopupStatus;
use App\Http\Controllers\Controller;
use App\Models\PhotoSession;
use App\Models\Topup;
use Illuminate\Http\Request;
use Illuminate\View\View;

class DashboardController extends Controller
{
    public function __invoke(Request $request): View
    {
        $activeSession = PhotoSession::where('host_id', $request->user()->id)
            ->active()
            ->with(['photos', 'frame'])
            ->latest()
            ->first();

        $wallet = $request->user()->walletOrCreate();

        $latestRejectedTopup = Topup::where('user_id', $request->user()->id)
            ->where('status', TopupStatus::Cancelled->value)
            ->whereNotNull('rejection_reason')
            ->latest('reviewed_at')
            ->first();

        return view('user.dashboard', compact('activeSession', 'wallet', 'latestRejectedTopup'));
    }
}
