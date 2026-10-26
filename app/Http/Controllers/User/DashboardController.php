<?php

namespace App\Http\Controllers\User;

use App\Http\Controllers\Controller;
use App\Models\PhotoSession;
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

        return view('user.dashboard', compact('activeSession'));
    }
}
