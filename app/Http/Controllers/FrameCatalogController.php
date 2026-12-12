<?php

namespace App\Http\Controllers;

use App\Models\Frame;
use App\Services\Creator\FrameFilterService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class FrameCatalogController extends Controller
{
    /**
     * Tampilkan daftar semua frame yang sudah dipublikasikan oleh kreator.
     */
    public function index(Request $request, FrameFilterService $frameFilters): View|JsonResponse
    {
        $filters = $frameFilters->filtersFromRequest($request);

        $hasFilters = $frameFilters->hasActiveFilters($filters);

        $frames = $frameFilters
            ->apply(Frame::query()->active(), $filters)
            ->with(['creator', 'updater'])
            ->latest()
            ->paginate(9, ['*'], 'page', null, $hasFilters ? null : Frame::cachedActiveCount())
            ->withQueryString();

        if ($request->ajax() || $request->boolean('scroll')) {
            return response()->json([
                'html' => view('frames.partials.catalog-cards', [
                    'frames' => $frames,
                    'isAppended' => true,
                ])->render(),
                'has_more' => $frames->hasMorePages(),
                'next_page_url' => $frames->nextPageUrl(),
                'current_page' => $frames->currentPage(),
                'last_page' => $frames->lastPage(),
            ]);
        }

        $creators = $frameFilters->creatorOptions(Frame::query()->active());
        $hasActiveFilters = $frameFilters->hasActiveFilters($filters);
        $walletBalance = (int) ($request->user()?->walletOrCreate()->token_balance ?? 0);

        return view('frames.index', compact('frames', 'creators', 'filters', 'hasActiveFilters', 'walletBalance'));
    }
}
