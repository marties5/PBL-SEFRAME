<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Session;
use App\Services\Session\SessionQueryService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\View\View;

class SessionController extends Controller
{
    /**
     * Tampilkan halaman Session Management & statistik sesi aktif.
     */
    public function index(Request $request, SessionQueryService $sessionService): View|JsonResponse
    {
        Gate::authorize('viewAny', Session::class);

        $filters = [
            'search' => $request->input('search'),
            'role' => $request->input('role'),
            'device' => $request->input('device'),
            'status' => $request->input('status', 'active'),
            'start_date' => $request->input('start_date'),
            'end_date' => $request->input('end_date'),
        ];

        $metrics = $sessionService->getMetrics();
        $sessions = $sessionService->getPaginatedSessions($filters, 10);

        if ($request->wantsJson()) {
            return response()->json([
                'metrics' => $metrics,
                'sessions' => $sessions,
            ]);
        }

        return view('admin.sessions.index', compact('metrics', 'sessions', 'filters'));
    }

    /**
     * Cabut (revoke/delete) satu sesi tertentu.
     */
    public function destroy(Request $request, string $sessionId, SessionQueryService $sessionService): RedirectResponse|JsonResponse
    {
        $session = Session::findOrFail($sessionId);

        Gate::authorize('delete', $session);

        $sessionService->deleteSession($sessionId);

        // Jika superadmin mencabut sesi yang sedang dipakainya sendiri
        if ($sessionId === $request->session()->getId()) {
            $request->session()->invalidate();
            $request->session()->regenerateToken();

            return redirect()->route('login')->with('info', 'Sesi Anda saat ini telah dicabut.');
        }

        if ($request->wantsJson()) {
            return response()->json([
                'success' => true,
                'message' => 'Sesi berhasil dicabut dan dihentikan.',
            ]);
        }

        return back()->with('success', 'Sesi berhasil dicabut dan dihentikan.');
    }

    /**
     * Cabut (revoke/delete) beberapa sesi yang dipilih sekaligus.
     */
    public function destroyBatch(Request $request, SessionQueryService $sessionService): RedirectResponse|JsonResponse
    {
        Gate::authorize('deleteBatch', Session::class);

        $validated = $request->validate([
            'session_ids' => ['required', 'array', 'min:1'],
            'session_ids.*' => ['required', 'string'],
        ]);

        $deletedCount = $sessionService->deleteMultipleSessions($validated['session_ids']);

        // Jika salah satu sesi yang dihapus adalah sesi aktif saat ini
        if (in_array($request->session()->getId(), $validated['session_ids'], true)) {
            $request->session()->invalidate();
            $request->session()->regenerateToken();

            return redirect()->route('login')->with('info', 'Sesi Anda saat ini telah dicabut.');
        }

        if ($request->wantsJson()) {
            return response()->json([
                'success' => true,
                'count' => $deletedCount,
                'message' => "{$deletedCount} sesi berhasil dicabut.",
            ]);
        }

        return back()->with('success', "{$deletedCount} sesi berhasil dicabut.");
    }
}
