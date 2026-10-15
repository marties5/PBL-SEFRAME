<?php

namespace App\Http\Controllers\Creator;

use App\Http\Controllers\Controller;
use App\Http\Requests\Creator\StoreFrameRequest;
use App\Http\Requests\Creator\UpdateFrameRequest;
use App\Models\Frame;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\View\View;

class FrameController extends Controller
{
    /**
     * Tampilkan daftar frame milik creator.
     */
    public function index(Request $request): View
    {
        $user = $request->user();

        $frames = Frame::with('creator')
            ->when(! $user->hasRole('superadmin'), function ($query) use ($user) {
                $query->where('creator_id', $user->id);
            })
            ->latest()
            ->paginate(12);

        $totalFrames = Frame::when(! $user->hasRole('superadmin'), fn ($q) => $q->where('creator_id', $user->id))->count();
        $totalSlots = Frame::when(! $user->hasRole('superadmin'), fn ($q) => $q->where('creator_id', $user->id))->sum('slot_count');

        return view('creator.frames.index', compact('frames', 'totalFrames', 'totalSlots'));
    }

    /**
     * Tampilkan formulir unggah frame dan Visual Interactive Slot Editor.
     */
    public function create(): View
    {
        return view('creator.frames.create');
    }

    /**
     * Simpan desain frame dan koordinat slot foto ke database.
     */
    public function store(StoreFrameRequest $request): RedirectResponse
    {
        $user = $request->user();

        // 1. Simpan file gambar frame (PNG transparan / SVG)
        $file = $request->file('overlay_image');
        $fileName = 'frames/'.Str::uuid().'.'.$file->getClientOriginalExtension();
        $file->storeAs('public', $fileName);

        // 2. Parse konfigurasi koordinat slot
        $layoutConfig = json_decode($request->input('layout_config'), true) ?? [];
        $slotCount = count($layoutConfig['slots'] ?? []);

        // 3. Buat slug unik
        $baseSlug = Str::slug($request->input('title'));
        $slug = $baseSlug.'-'.Str::lower(Str::random(6));

        // 4. Simpan ke database
        $frame = Frame::create([
            'creator_id' => $user->id,
            'title' => $request->input('title'),
            'slug' => $slug,
            'description' => $request->input('description'),
            'aspect_ratio' => $request->input('aspect_ratio'),
            'overlay_path' => $fileName,
            'preview_path' => $fileName,
            'layout_config' => $layoutConfig,
            'slot_count' => max(1, $slotCount),
            'price_points' => (int) $request->input('price_points', 0),
            'is_active' => true,
        ]);

        return redirect()->route('creator.frames.show', $frame)
            ->with('success', 'Desain frame berhasil diunggah! Anda dapat melihat hasil uji coba live compositing di bawah.');
    }

    /**
     * Tampilkan halaman pengujian langsung (Live Testing Compositor) untuk frame.
     */
    public function show(Frame $frame): View
    {
        return view('creator.frames.show', compact('frame'));
    }

    /**
     * Tampilkan formulir edit frame dan Visual Interactive Slot & Rotation Editor.
     */
    public function edit(Request $request, Frame $frame): View
    {
        $user = $request->user();

        if (! $user->hasRole('superadmin') && $frame->creator_id !== $user->id) {
            abort(403, 'Anda tidak berhak mengedit frame ini.');
        }

        return view('creator.frames.edit', compact('frame'));
    }

    /**
     * Perbarui konfigurasi frame, gambar overlay, dan slot foto / rotasi.
     */
    public function update(UpdateFrameRequest $request, Frame $frame): RedirectResponse
    {
        $user = $request->user();

        if (! $user->hasRole('superadmin') && $frame->creator_id !== $user->id) {
            abort(403, 'Anda tidak berhak mengedit frame ini.');
        }

        // 1. Simpan gambar frame baru jika diunggah
        if ($request->hasFile('overlay_image')) {
            if ($frame->overlay_path && Storage::disk('public')->exists($frame->overlay_path)) {
                Storage::disk('public')->delete($frame->overlay_path);
            }

            $file = $request->file('overlay_image');
            $fileName = 'frames/'.Str::uuid().'.'.$file->getClientOriginalExtension();
            $file->storeAs('public', $fileName);

            $frame->overlay_path = $fileName;
            $frame->preview_path = $fileName;
        }

        // 2. Parse konfigurasi koordinat dan rotasi slot
        $layoutConfig = json_decode($request->input('layout_config'), true) ?? [];
        $slotCount = count($layoutConfig['slots'] ?? []);

        // 3. Update atribut
        $frame->title = $request->input('title');
        $frame->description = $request->input('description');
        $frame->aspect_ratio = $request->input('aspect_ratio');
        $frame->layout_config = $layoutConfig;
        $frame->slot_count = max(1, $slotCount);
        $frame->price_points = (int) $request->input('price_points', 0);
        if ($request->has('is_active')) {
            $frame->is_active = (bool) $request->input('is_active');
        }

        $frame->save();

        return redirect()->route('creator.frames.show', $frame)
            ->with('success', 'Desain frame dan konfigurasi rotasi slot berhasil diperbarui!');
    }

    /**
     * Hapus frame dari sistem.
     */
    public function destroy(Request $request, Frame $frame): RedirectResponse
    {
        $user = $request->user();

        // Pastikan hanya pemilik atau superadmin yang dapat menghapus
        if (! $user->hasRole('superadmin') && $frame->creator_id !== $user->id) {
            abort(403, 'Anda tidak berhak menghapus frame ini.');
        }

        // Hapus file fisik jika ada di storage
        if ($frame->overlay_path && Storage::disk('public')->exists($frame->overlay_path)) {
            Storage::disk('public')->delete($frame->overlay_path);
        }

        $frame->delete();

        return redirect()->route('creator.frames.index')
            ->with('success', 'Frame berhasil dihapus dari katalog studio.');
    }
}
