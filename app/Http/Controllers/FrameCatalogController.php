<?php

namespace App\Http\Controllers;

use App\Models\Frame;
use Illuminate\Http\Request;
use Illuminate\View\View;

class FrameCatalogController extends Controller
{
    /**
     * Tampilkan daftar semua frame yang sudah dipublikasikan oleh kreator.
     */
    public function index(Request $request): View
    {
        $query = Frame::query()
            ->active()
            ->with('creator');

        if ($request->filled('ratio')) {
            $query->where('aspect_ratio', $request->query('ratio'));
        }

        if ($request->filled('type')) {
            if ($request->query('type') === 'free') {
                $query->free();
            } elseif ($request->query('type') === 'premium') {
                $query->where('price_points', '>', 0);
            }
        }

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
