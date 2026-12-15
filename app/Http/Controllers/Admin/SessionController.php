<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\PaymentSetting;
use App\Models\PhotoSession;
use App\Models\Session;
use App\Services\Payment\AuditLogger;
use App\Services\Session\SessionQueryService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\View\View;

class SessionController extends Controller
{
    public function __construct(private AuditLogger $audit) {}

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
            'date_range' => $request->input('date_range'),
            'start_date' => $request->input('start_date'),
            'end_date' => $request->input('end_date'),
        ];

        $metrics = $sessionService->getMetrics();
        $sessions = $sessionService->getPaginatedSessions($filters, 10);
        $currentSessionId = $request->session()->getId();
        $timerSettings = PhotoSession::timerSettings();

        if ($request->wantsJson()) {
            return response()->json([
                'metrics' => $metrics,
                'sessions' => $sessions,
                'current_session_id' => $currentSessionId,
                'timer_settings' => $timerSettings,
            ]);
        }

        return view('admin.sessions.index', compact('metrics', 'sessions', 'filters', 'currentSessionId', 'timerSettings'));
    }

    /**
     * Perbarui pengaturan durasi waktu sesi photobooth (ruang tunggu, sesi foto, batas bayar, waktu unduh).
     */
    public function updateTimerSettings(Request $request): RedirectResponse|JsonResponse
    {
        Gate::authorize('viewAny', Session::class);

        $validated = $request->validate([
            'waiting_minutes' => ['required', 'integer', 'min:1', 'max:120'],
            'shoot_minutes' => ['required', 'integer', 'min:1', 'max:120'],
            'payment_minutes' => ['required', 'integer', 'min:1', 'max:120'],
            'download_minutes' => ['nullable', 'integer', 'min:1', 'max:120'],
        ]);

        $before = PhotoSession::timerSettings();

        PaymentSetting::write(PhotoSession::SETTING_WAITING_MINUTES, (string) $validated['waiting_minutes']);
        PaymentSetting::write(PhotoSession::SETTING_SHOOT_MINUTES, (string) $validated['shoot_minutes']);
        PaymentSetting::write(PhotoSession::SETTING_PAYMENT_MINUTES, (string) $validated['payment_minutes']);

        if (isset($validated['download_minutes'])) {
            PaymentSetting::write(PhotoSession::SETTING_DOWNLOAD_MINUTES, (string) $validated['download_minutes']);
        }

        $after = PhotoSession::timerSettings();

        $this->audit->log($request->user(), 'admin_session.timer_settings_updated', null, $before, $after);

        if ($request->wantsJson()) {
            return response()->json([
                'success' => true,
                'message' => 'Pengaturan waktu sesi berhasil diperbarui.',
                'timer_settings' => $after,
            ]);
        }

        return back()->with('success', 'Pengaturan waktu sesi photobooth berhasil diperbarui (Tunggu: '.$after['waiting_minutes'].' mnt, Foto: '.$after['shoot_minutes'].' mnt, Bayar: '.$after['payment_minutes'].' mnt).');
    }

    /**
     * Tampilkan detail satu sesi untuk panel detail admin.
     */
    public function show(Session $session, SessionQueryService $sessionService): JsonResponse
    {
        Gate::authorize('view', $session);

        return response()->json($sessionService->getSessionDetail($session));
    }

    /**
     * Cabut (revoke/delete) satu sesi tertentu dengan proteksi validasi sesi sendiri.
     */
    public function destroy(Request $request, string $sessionId, SessionQueryService $sessionService): RedirectResponse|JsonResponse
    {
        $session = Session::findOrFail($sessionId);

        Gate::authorize('delete', $session);

        $isCurrentSession = ($sessionId === $request->session()->getId());

        // Penanganan Khusus: Jika Super Admin mencoba menghapus sesi yang sedang aktif ia gunakan
        if ($isCurrentSession && ! $request->boolean('confirm_self')) {
            if ($request->wantsJson()) {
                return response()->json([
                    'success' => false,
                    'is_current_session' => true,
                    'requires_confirmation' => true,
                    'message' => 'Anda sedang menggunakan sesi ini. Mencabutnya akan otomatis mengeluarkan Anda dari sistem.',
                ], 422);
            }

            return back()->with('warning', 'Sesi ini adalah sesi Anda yang sedang aktif. Harap konfirmasi jika benar-benar ingin keluar.');
        }

        $actor = $request->user();
        $before = [
            'session_id' => $sessionId,
            'target_user_id' => $session->user_id,
            'ip_address' => $session->ip_address,
        ];

        // Hapus sesi dari database
        $sessionService->deleteSession($sessionId);

        $this->audit->log($actor, 'admin_session.revoked', null, $before, [
            'self_revoked' => $isCurrentSession,
        ]);

        // Jika sesi yang dicabut adalah sesi sendiri yang sudah terkonfirmasi
        if ($isCurrentSession) {
            $request->session()->invalidate();
            $request->session()->regenerateToken();

            if ($request->wantsJson()) {
                return response()->json([
                    'success' => true,
                    'is_current_session' => true,
                    'redirect' => route('login'),
                    'message' => 'Sesi Anda telah dicabut. Anda telah dikeluarkan dari sistem.',
                ]);
            }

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
     * Cabut (revoke/delete) beberapa sesi yang dipilih sekaligus (Bulk Revoke)
     * dengan pengecualian otomatis pada sesi aktif saat ini demi keamanan.
     */
    public function destroyBatch(Request $request, SessionQueryService $sessionService): RedirectResponse|JsonResponse
    {
        Gate::authorize('deleteBatch', Session::class);

        $validated = $request->validate([
            'session_ids' => ['required', 'array', 'min:1'],
            'session_ids.*' => ['required', 'string'],
        ]);

        $currentSessionId = $request->session()->getId();
        $hasCurrentSession = in_array($currentSessionId, $validated['session_ids'], true);

        // Kecualikan sesi sendiri kecuali jika konfirmasi khusus diberikan
        $idsToDelete = $validated['session_ids'];
        $skippedCurrent = false;

        if ($hasCurrentSession && ! $request->boolean('confirm_self')) {
            $idsToDelete = array_values(array_diff($validated['session_ids'], [$currentSessionId]));
            $skippedCurrent = true;
        }

        if (empty($idsToDelete)) {
            if ($request->wantsJson()) {
                return response()->json([
                    'success' => false,
                    'message' => 'Sesi yang dipilih adalah sesi aktif Anda sendiri dan dilewati demi keamanan.',
                ], 422);
            }

            return back()->with('warning', 'Sesi yang dipilih adalah sesi aktif Anda sendiri dan dilewati demi keamanan.');
        }

        $actor = $request->user();
        $deletedCount = $sessionService->deleteMultipleSessions($idsToDelete);

        $this->audit->log($actor, 'admin_session.batch_revoked', null, [
            'requested_count' => count($idsToDelete),
        ], [
            'deleted_count' => $deletedCount,
            'skipped_current' => $skippedCurrent,
        ]);

        // Jika sesi sendiri ikut dicabut karena confirm_self
        if ($hasCurrentSession && ! $skippedCurrent) {
            $request->session()->invalidate();
            $request->session()->regenerateToken();

            if ($request->wantsJson()) {
                return response()->json([
                    'success' => true,
                    'count' => $deletedCount,
                    'redirect' => route('login'),
                    'message' => "{$deletedCount} sesi dicabut. Sesi Anda ikut dicabut dan Anda telah keluar.",
                ]);
            }

            return redirect()->route('login')->with('info', 'Sesi aktif Anda ikut dicabut. Anda telah dikeluarkan.');
        }

        $message = "{$deletedCount} sesi berhasil dicabut.".($skippedCurrent ? ' Sesi aktif Anda saat ini dilewati demi keamanan.' : '');

        if ($request->wantsJson()) {
            return response()->json([
                'success' => true,
                'count' => $deletedCount,
                'skipped_current' => $skippedCurrent,
                'message' => $message,
            ]);
        }

        return back()->with('success', $message);
    }
}
