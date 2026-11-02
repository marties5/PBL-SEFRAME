<?php

namespace App\Http\Controllers\User;

use App\Http\Controllers\Controller;
use App\Models\Frame;
use App\Models\PhotoSession;
use App\Models\SessionPhoto;
use App\Services\Payment\TopupCreditService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\View\View;

class PhotoSessionController extends Controller
{
    /**
     * Buat sesi bilik foto nyata di database dan arahkan langsung ke bilik foto live.
     */
    public function store(Request $request, TopupCreditService $crediting): RedirectResponse
    {
        $validated = $request->validate([
            'frame_id' => ['required', 'exists:frames,id'],
            'title' => ['nullable', 'string', 'max:100'],
        ]);

        $frame = Frame::findOrFail($validated['frame_id']);

        $session = DB::transaction(function () use ($request, $validated, $frame, $crediting) {
            $session = PhotoSession::create([
                'host_id' => $request->user()->id,
                'frame_id' => $frame->id,
                'title' => ($validated['title'] ?? null) ?: ($frame->title.' - Sesi #'.rand(100, 999)),
                'status' => 'ready',
                'host_city' => 'Malang',
                'partner_name' => 'Partner (Undangan)',
                'partner_city' => 'Bandung',
                'take_limit' => max(6, $frame->slot_count * 2),
                'current_take' => 0,
                'expires_at' => now()->addHours(3),
            ]);

            if ($frame->price_points > 0) {
                $crediting->spend($request->user(), (int) $frame->price_points, 'PHOTO_SESSION', $session->id);
            }

            return $session;
        });

        return redirect()->route('user.sessions.show', $session->uuid)
            ->with('success', "Bilik foto \"{$session->title}\" berhasil dimulai. Kamera dan frame Anda telah siap!");
    }

    /**
     * Tampilkan halaman bilik photobooth live yang sesungguhnya.
     */
    public function show(Request $request, string $uuid): View
    {
        $session = PhotoSession::where('uuid', $uuid)
            ->with(['frame.creator', 'photos', 'host'])
            ->firstOrFail();

        $frame = $session->frame ?? Frame::active()->firstOrFail();

        return view('user.sessions.show', compact('session', 'frame'));
    }

    /**
     * Simpan foto snapshot atau hasil strip foto bilik ke database & storage.
     */
    public function uploadPhoto(Request $request, string $uuid): JsonResponse
    {
        $session = PhotoSession::where('uuid', $uuid)->firstOrFail();

        $request->validate([
            'image_data' => ['nullable', 'string'],
            'photo' => ['nullable', 'image', 'max:10240'],
            'slot_number' => ['nullable', 'integer', 'min:1'],
            'take_number' => ['nullable', 'integer', 'min:1'],
        ]);

        $slotNumber = (int) $request->input('slot_number', 1);
        $takeNumber = (int) $request->input('take_number', max(1, $session->current_take + 1));
        $filePath = null;

        if ($request->hasFile('photo')) {
            $filePath = $request->file('photo')->store("sessions/{$session->uuid}", 'public');
        } elseif ($request->filled('image_data')) {
            $dataUrl = $request->input('image_data');
            if (preg_match('/^data:image\/(\w+);base64,/', $dataUrl, $type)) {
                $data = substr($dataUrl, strpos($dataUrl, ',') + 1);
                $type = strtolower($type[1]);
                $data = base64_decode($data);

                if ($data !== false) {
                    $fileName = "sessions/{$session->uuid}/snap_slot{$slotNumber}_take{$takeNumber}_".Str::random(8).".{$type}";
                    Storage::disk('public')->put($fileName, $data);
                    $filePath = $fileName;
                }
            }
        }

        if (! $filePath) {
            return response()->json([
                'success' => false,
                'message' => 'Gambar tidak valid atau gagal diproses.',
            ], 422);
        }

        $sessionPhoto = SessionPhoto::create([
            'photo_session_id' => $session->id,
            'user_id' => $request->user()?->id,
            'file_path' => $filePath,
            'slot_number' => $slotNumber,
            'take_number' => $takeNumber,
        ]);

        $session->increment('current_take');

        return response()->json([
            'success' => true,
            'message' => 'Foto berhasil disimpan ke database bilik.',
            'photo' => $sessionPhoto,
            'url' => asset('storage/'.$filePath),
        ]);
    }

    /**
     * Masuk ke bilik foto melalui kode ruangan SF-XXXXX (Form Gabung).
     */
    public function join(Request $request): RedirectResponse
    {
        $request->validate([
            'code' => ['required', 'string', 'max:20'],
        ]);

        $code = strtoupper(trim($request->input('code')));
        $session = PhotoSession::where('session_code', $code)
            ->active()
            ->first();

        if (! $session) {
            return redirect()->back()->withErrors([
                'code' => "Kode ruangan \"{$code}\" tidak ditemukan atau sesi sudah kadaluarsa.",
            ]);
        }

        return redirect()->route('user.sessions.show', $session->uuid);
    }

    /**
     * Masuk ke bilik foto melalui URL tautan langsung /room/{code}.
     */
    public function joinByCode(string $code): RedirectResponse
    {
        $cleanCode = strtoupper(trim($code));
        $session = PhotoSession::where('session_code', $cleanCode)
            ->active()
            ->firstOrFail();

        return redirect()->route('user.sessions.show', $session->uuid);
    }

    /**
     * Hapus sesi bilik foto aktif beserta seluruh foto yang ada di dalamnya secara permanen.
     */
    public function destroy(Request $request, PhotoSession $session): RedirectResponse
    {
        // Pastikan hanya pemilik sesi (Host) atau superadmin yang dapat menghapus sesi
        if ($session->host_id !== $request->user()->id && ! $request->user()->hasRole('superadmin')) {
            abort(403, 'Anda tidak memiliki hak akses untuk menghapus sesi bilik foto ini.');
        }

        $sessionTitle = $session->title;

        // Hapus semua foto relasi (akan memicu event deleting untuk menghapus file fisik di storage jika ada)
        foreach ($session->photos as $photo) {
            $photo->delete();
        }

        // Hapus record sesi dari database
        $session->delete();

        return redirect()->route('user.dashboard')
            ->with('success', "Bilik foto \"{$sessionTitle}\" dan seluruh data fotonya berhasil dihapus secara permanen dari sistem.");
    }
}
