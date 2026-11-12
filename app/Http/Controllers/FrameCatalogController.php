<?php

namespace App\Http\Controllers;

use App\Models\Frame;
use App\Services\Creator\FrameFilterService;
use Illuminate\Http\Request;
use Illuminate\View\View;

class FrameCatalogController extends Controller
{
    /**
     * Tampilkan daftar semua frame yang sudah dipublikasikan oleh kreator.
     */
    public function index(Request $request, FrameFilterService $frameFilters): View
    {
        $filters = $frameFilters->filtersFromRequest($request);

        $frames = $frameFilters
            ->apply(Frame::query()->active(), $filters)
            ->with(['creator', 'updater'])
            ->latest()
            ->paginate(9)
            ->withQueryString();

        $creators = $frameFilters->creatorOptions(Frame::query()->active());
        $hasActiveFilters = $frameFilters->hasActiveFilters($filters);

        if ($request->filled('search')) {
            $search = $request->query('search');
            $query->where(function ($q) use ($search) {
                $q->where('title', 'like', "%{$search}%")
                    ->orWhere('description', 'like', "%{$search}%");
            });
        }

        $frames = $query->latest()->paginate(9)->withQueryString();
        $walletBalance = (int) ($request->user()?->walletOrCreate()->token_balance ?? 0);

        return view('frames.index', compact('frames', 'walletBalance'));
    }
}
