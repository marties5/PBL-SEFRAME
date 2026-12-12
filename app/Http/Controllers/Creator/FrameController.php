<?php

namespace App\Http\Controllers\Creator;

use App\Http\Controllers\Controller;
use App\Http\Requests\Creator\StoreFrameRequest;
use App\Http\Requests\Creator\UpdateFrameRequest;
use App\Models\Frame;
use App\Services\Creator\FrameFilterService;
use App\Services\Creator\FrameService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\View\View;

class FrameController extends Controller
{
    public function __construct(private FrameService $frames) {}

    /**
     * Tampilkan daftar frame milik creator.
     */
    public function index(Request $request, FrameFilterService $frameFilters): View|JsonResponse
    {
        $managed = Frame::managedBy($request->user());
        $filters = $frameFilters->filtersFromRequest($request);

        $frames = $frameFilters
            ->apply(clone $managed, $filters)
            ->with(['creator', 'updater'])
            ->withCount('sessions')
            ->latest()
            ->paginate(12)
            ->withQueryString();

        if ($request->ajax() || $request->boolean('scroll')) {
            return response()->json([
                'html' => view('creator.frames.partials.cards', compact('frames'))->render(),
                'has_more' => $frames->hasMorePages(),
                'next_page_url' => $frames->nextPageUrl(),
                'current_page' => $frames->currentPage(),
                'last_page' => $frames->lastPage(),
            ]);
        }

        $totalFrames = (clone $managed)->count();
        $freeFramesCount = (clone $managed)->where('price_points', 0)->count();
        $premiumFramesCount = (clone $managed)->where('price_points', '>', 0)->count();
        $totalSlots = (clone $managed)->sum('slot_count');
        $creators = $frameFilters->creatorOptions(clone $managed);
        $hasActiveFilters = $frameFilters->hasActiveFilters($filters);

        return view('creator.frames.index', compact(
            'frames',
            'totalFrames',
            'freeFramesCount',
            'premiumFramesCount',
            'totalSlots',
            'creators',
            'filters',
            'hasActiveFilters'
        ));
    }

    /**
     * Tampilkan halaman pemilihan rasio bingkai sebelum masuk ke editor.
     */
    public function selectRatio(): View
    {
        return view('creator.frames.select-ratio');
    }

    public function pleasecheck()
    {
        return view('creator.frames.pleasecheck');
    }

    public function create(Request $request): View
    {
        $selectedRatio = $request->query('ratio', '2:3');
        if (! in_array($selectedRatio, ['1:3', '2:3', '1:1', '16:9'], true)) {
            $selectedRatio = '2:3';
        }

        return view('creator.frames.create', compact('selectedRatio'));
    }

    /**
     * Simpan desain frame dan koordinat slot foto ke database.
     */
    public function store(StoreFrameRequest $request): RedirectResponse
    {
        $frame = $this->frames->create($request->user(), $request->validated(), $request->file('overlay_image'));

        return redirect()->route('creator.frames.show', $frame)
            ->with('success', 'Desain frame berhasil diunggah! Anda dapat melihat hasil uji coba live compositing di bawah.');
    }

    /**
     * Tampilkan halaman pengujian langsung (Live Testing Compositor) untuk frame.
     */
    public function show(Request $request, Frame $frame): View
    {
        Gate::authorize('view', $frame);

        $isOwner = $frame->creator_id === $request->user()->id;

        return view('creator.frames.show', compact('frame', 'isOwner'));
    }

    /**
     * Tampilkan formulir edit frame dan Visual Interactive Slot & Rotation Editor.
     */
    public function edit(Frame $frame): View
    {
        Gate::authorize('update', $frame);

        return view('creator.frames.edit', compact('frame'));
    }

    /**
     * Perbarui konfigurasi frame, gambar overlay, dan slot foto / rotasi.
     */
    public function update(UpdateFrameRequest $request, Frame $frame): RedirectResponse
    {
        Gate::authorize('update', $frame);

        $this->frames->update($frame, $request->validated(), $request->file('overlay_image'), $request->user());

        return redirect()->route('creator.frames.show', $frame)
            ->with('success', 'Desain frame dan konfigurasi rotasi slot berhasil diperbarui!');
    }

    /**
     * Hapus frame dari sistem.
     */
    public function destroy(Request $request, Frame $frame): RedirectResponse
    {
        Gate::authorize('delete', $frame);

        $this->frames->delete($frame, $request->user());

        return redirect()->route('creator.frames.index')
            ->with('success', 'Frame berhasil dihapus dari katalog studio.');
    }
}
