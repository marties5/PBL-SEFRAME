<?php

namespace App\Http\Controllers;

use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\File;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\BinaryFileResponse;

class LogViewerController extends Controller
{
    /**
     * Tampilkan halaman log viewer yang dilindungi password.
     */
    public function index(Request $request): View|Response
    {
        if (! $this->isAuthorized($request)) {
            $hasAttempt = $request->filled('pass');

            return response()
                ->view('log-viewer.index', [
                    'locked' => true,
                    'invalidPass' => $hasAttempt,
                    'files' => [],
                    'selectedFile' => null,
                    'entries' => [],
                    'levelCounts' => [],
                    'activeLevel' => 'ALL',
                    'search' => '',
                ], 403);
        }

        $files = $this->getLogFiles();
        $requestedFile = basename((string) $request->query('file', ''));
        $selectedFile = collect($files)->firstWhere('name', $requestedFile) ?? ($files[0] ?? null);

        $activeLevel = strtoupper((string) $request->query('level', 'ALL'));
        $search = trim((string) $request->query('search', ''));

        $allEntries = $selectedFile ? $this->parseLogFile($selectedFile['path']) : [];
        $levelCounts = collect($allEntries)->countBy('level')->all();

        $entries = collect($allEntries)
            ->when($activeLevel !== 'ALL', fn ($col) => $col->where('level', $activeLevel))
            ->when($search !== '', fn ($col) => $col->filter(
                fn (array $item): bool => stripos($item['message'].' '.$item['trace'], $search) !== false
            ))
            ->take(200)
            ->values()
            ->all();

        return view('log-viewer.index', [
            'locked' => false,
            'invalidPass' => false,
            'files' => $files,
            'selectedFile' => $selectedFile,
            'entries' => $entries,
            'levelCounts' => $levelCounts,
            'activeLevel' => $activeLevel,
            'search' => $search,
        ]);
    }

    /**
     * Unduh file log yang dipilih.
     */
    public function download(Request $request): BinaryFileResponse|RedirectResponse
    {
        if (! $this->isAuthorized($request)) {
            abort(403, 'Unauthorized');
        }

        $fileName = basename((string) $request->query('file', 'laravel.log'));
        $path = storage_path('logs/'.$fileName);

        if (! File::exists($path)) {
            return redirect()->route('log-viewer.index')->with('error', 'File log tidak ditemukan.');
        }

        return response()->download($path, $fileName);
    }

    /**
     * Kosongkan isi file log yang dipilih.
     */
    public function clear(Request $request): RedirectResponse
    {
        if (! $this->isAuthorized($request)) {
            abort(403, 'Unauthorized');
        }

        $fileName = basename((string) $request->input('file', 'laravel.log'));
        $path = storage_path('logs/'.$fileName);

        if (File::exists($path)) {
            File::put($path, '');
        }

        return redirect()->route('log-viewer.index', ['file' => $fileName])
            ->with('success', "File log {$fileName} berhasil dikosongkan.");
    }

    /**
     * Validasi akses melalui query ?pass= atau session yang sudah terbuka.
     */
    private function isAuthorized(Request $request): bool
    {
        $expected = (string) config('logging.viewer_password', 'Rahasia12345');
        if ($expected === '') {
            return false;
        }

        $provided = (string) $request->query('pass', $request->input('pass', ''));
        if ($provided !== '' && hash_equals($expected, $provided)) {
            $request->session()->put('log_viewer_unlocked', true);

            return true;
        }

        return (bool) $request->session()->get('log_viewer_unlocked', false);
    }

    /**
     * Ambil daftar file .log di storage/logs diurutkan dari terbaru.
     *
     * @return list<array{name: string, path: string, size: int, modified: int}>
     */
    private function getLogFiles(): array
    {
        $logDir = storage_path('logs');
        if (! File::isDirectory($logDir)) {
            return [];
        }

        return collect(File::files($logDir))
            ->filter(fn (\SplFileInfo $file): bool => $file->getExtension() === 'log')
            ->map(fn (\SplFileInfo $file): array => [
                'name' => $file->getFilename(),
                'path' => $file->getPathname(),
                'size' => $file->getSize(),
                'modified' => $file->getMTime(),
            ])
            ->sortByDesc('modified')
            ->values()
            ->all();
    }

    /**
     * Parse maksimal 1.5MB bagian akhir file log agar tetap hemat RAM.
     *
     * @return list<array{date: string, env: string, level: string, message: string, trace: string}>
     */
    private function parseLogFile(string $path): array
    {
        if (! File::exists($path)) {
            return [];
        }

        $maxBytes = 1572864; // 1.5 MB tail
        $size = filesize($path);
        if ($size === false || $size === 0) {
            return [];
        }

        $fp = fopen($path, 'rb');
        if ($fp === false) {
            return [];
        }

        if ($size > $maxBytes) {
            fseek($fp, -$maxBytes, SEEK_END);
            fgets($fp); // buang baris pertama yang terpotong
        }

        $content = stream_get_contents($fp) ?: '';
        fclose($fp);

        $pattern = '/^\[(\d{4}-\d{2}-\d{2}[T\s]\d{2}:\d{2}:\d{2}[^\]]*)\]\s+([a-zA-Z0-9_-]+)\.([A-Z]+):\s(.*)$/m';
        $matches = [];
        preg_match_all($pattern, $content, $matches, PREG_OFFSET_CAPTURE);

        if (empty($matches[0])) {
            return [];
        }

        $entries = [];
        $count = count($matches[0]);
        for ($i = 0; $i < $count; $i++) {
            $matchStart = $matches[0][$i][1];
            $matchLen = strlen($matches[0][$i][0]);
            $nextStart = ($i + 1 < $count) ? $matches[0][$i + 1][1] : strlen($content);

            $trace = trim(substr($content, $matchStart + $matchLen, $nextStart - ($matchStart + $matchLen)));

            $entries[] = [
                'date' => $matches[1][$i][0],
                'env' => $matches[2][$i][0],
                'level' => strtoupper($matches[3][$i][0]),
                'message' => trim($matches[4][$i][0]),
                'trace' => $trace,
            ];
        }

        return array_reverse($entries);
    }
}
