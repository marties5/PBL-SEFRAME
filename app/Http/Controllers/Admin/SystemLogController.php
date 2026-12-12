<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Services\Payment\AuditLogger;
use App\Services\System\SystemLogService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\BinaryFileResponse;

class SystemLogController extends Controller
{
    /**
     * Tampilkan halaman Laravel System Log & Activity Audit Log (Khusus Superadmin).
     */
    public function index(Request $request, SystemLogService $logs): View
    {
        abort_unless($request->user()?->hasRole('superadmin'), 403);

        $activeTab = in_array($request->query('tab'), ['system', 'activity'], true)
            ? (string) $request->query('tab')
            : 'system';

        $availableFiles = $logs->availableLogFiles();
        $requestedFile = $request->query('file');

        if (is_string($requestedFile) && trim($requestedFile) !== '') {
            $selectedPath = $logs->resolveSafeLogPath($requestedFile);
            if ($selectedPath === null) {
                abort(404, 'Berkas log tidak ditemukan.');
            }
        } else {
            $selectedPath = $logs->resolveSafeLogPath(null);
        }

        $selectedFile = $selectedPath ? basename($selectedPath) : null;
        $selectedLevel = strtoupper(trim((string) $request->query('level', 'ALL')));
        if ($selectedLevel !== 'ALL' && ! in_array($selectedLevel, SystemLogService::LEVELS, true)) {
            $selectedLevel = 'ALL';
        }

        $logSearch = trim((string) $request->query('log_search', ''));
        $fileData = $logs->readEntries($selectedPath, $selectedLevel, $logSearch, 150);

        $auditFilters = [
            'module' => $request->query('module'),
            'role' => $request->query('role'),
            'search' => $request->query('audit_search'),
            'date_from' => $request->query('date_from'),
            'date_to' => $request->query('date_to'),
        ];

        $auditLogs = $logs->paginatedAuditLogs($auditFilters, 25);

        $modules = [
            '' => 'Semua Modul',
            'auth.' => 'Autentikasi & OAuth (auth.*)',
            'user.' => 'Manajemen Pengguna (user.*)',
            'admin_session.' => 'Sesi Perangkat Admin (admin_session.*)',
            'frame.' => 'Studio Frame Creator (frame.*)',
            'photo_session.' => 'Bilik Photobooth Live (photo_session.*)',
            'topup.' => 'Top-Up & Pembayaran (topup.*)',
            'payout.' => 'Penukaran Token Creator (payout.*)',
            'token_rate.' => 'Kurs Token (token_rate.*)',
            'promotion.' => 'Promosi Bonus (promotion.*)',
            'payment_settings.' => 'Konfigurasi Midtrans (payment_settings.*)',
            'system_log.' => 'Operasi System Log (system_log.*)',
        ];

        return view('admin.logs.index', [
            'activeTab' => $activeTab,
            'availableFiles' => $availableFiles,
            'selectedFile' => $selectedFile,
            'selectedLevel' => $selectedLevel,
            'logSearch' => $logSearch,
            'entries' => $fileData['entries'],
            'levelCounts' => $fileData['level_counts'],
            'truncated' => $fileData['truncated'],
            'levels' => SystemLogService::LEVELS,
            'auditLogs' => $auditLogs,
            'auditFilters' => $auditFilters,
            'modules' => $modules,
        ]);
    }

    /**
     * Unduh berkas .log dari storage/logs secara aman (Khusus Superadmin).
     */
    public function download(Request $request, SystemLogService $logs, AuditLogger $audit): BinaryFileResponse
    {
        abort_unless($request->user()?->hasRole('superadmin'), 403);

        $requestedFile = $request->query('file');
        $path = $logs->resolveSafeLogPath(is_string($requestedFile) ? $requestedFile : null);

        if ($path === null || ! is_file($path)) {
            abort(404, 'Berkas log tidak ditemukan.');
        }

        $audit->log($request->user(), 'system_log.downloaded', null, null, [
            'file' => basename($path),
            'size_bytes' => (int) filesize($path),
        ]);

        return response()->download($path, basename($path), [
            'Content-Type' => 'text/plain; charset=UTF-8',
        ]);
    }

    /**
     * Kosongkan isi berkas .log dan catat tindakan pembersihan ke jejak audit (Khusus Superadmin).
     */
    public function clear(Request $request, SystemLogService $logs, AuditLogger $audit): RedirectResponse
    {
        abort_unless($request->user()?->hasRole('superadmin'), 403);

        $requestedFile = $request->input('file');
        $path = $logs->resolveSafeLogPath(is_string($requestedFile) ? $requestedFile : null);

        if ($path === null || ! is_file($path)) {
            abort(404, 'Berkas log tidak ditemukan.');
        }

        $fileName = basename($path);
        $previousSize = (int) filesize($path);

        $logs->clearLogFile($path);

        $audit->log(
            $request->user(),
            'system_log.cleared',
            null,
            ['file' => $fileName, 'size_bytes' => $previousSize],
            ['file' => $fileName, 'size_bytes' => 0]
        );

        return redirect()
            ->route('admin.logs.index', ['file' => $fileName])
            ->with('success', "Berkas log {$fileName} berhasil dikosongkan dan dicatat ke jejak audit.");
    }
}
