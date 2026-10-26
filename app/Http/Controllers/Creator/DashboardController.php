<?php

namespace App\Http\Controllers\Creator;

use App\Http\Controllers\Controller;
use App\Models\Frame;
use Illuminate\Http\Request;
use Illuminate\View\View;

class DashboardController extends Controller
{
    /**
     * Tampilkan halaman dashboard kreator dengan ringkasan statistik & katalog frame aktif.
     */
    public function __invoke(Request $request): View
    {
        $baseQuery = Frame::managedBy($request->user());

        $totalFrames = (clone $baseQuery)->count();
        $activeFrames = (clone $baseQuery)->where('is_active', true)->count();
        $draftFrames = (clone $baseQuery)->where('is_active', false)->count();
        $totalSlots = (clone $baseQuery)->sum('slot_count');

        // Metrik pemakaian & royalti — akan diisi saat fitur PhotoSession tersedia.
        // Ditampilkan sebagai 0 agar tidak menyesatkan Creator sebelum release publik.
        $totalUsage = 0;
        $weeklyGain = 0;
        $totalRoyalty = 0;
        $withdrawableRoyalty = 0;

        // Rating & ulasan — placeholder: belum ada sistem review
        $averageRating = $totalFrames > 0 ? '—' : '—';
        $totalReviews = 0;

        $frames = (clone $baseQuery)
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
            'totalRoyalty',
            'withdrawableRoyalty',
            'averageRating',
            'totalReviews',
            'frames'
        ));
    }
}
