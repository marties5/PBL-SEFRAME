<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Log Viewer - {{ config('app.name', 'SEFRAME') }}</title>
    @include('partials.styles')
</head>
<body class="bg-neutral-50 dark:bg-[#0c0c0d] text-black dark:text-[#ededed] font-sans antialiased min-h-screen">
    @if ($locked)
        <div class="min-h-screen flex items-center justify-center p-4">
            <div class="w-full max-w-md border border-black dark:border-[#2e2e33] bg-white dark:bg-[#141416] p-6 sm:p-8 shadow-[4px_4px_0px_#000] dark:shadow-[4px_4px_0px_#3cd9b3] space-y-5">
                <div class="flex items-center justify-between border-b border-black dark:border-[#2e2e33] pb-3">
                    <div>
                        <span class="font-mono text-[10px] uppercase tracking-widest text-neutral-500">RESTRICTED ACCESS</span>
                        <h1 class="text-xl font-semibold tracking-tight mt-0.5">SEFRAME Log Viewer</h1>
                    </div>
                    <span class="px-2.5 py-1 text-[10px] font-mono font-bold border border-black bg-[#cdffea] text-black">LOCKED</span>
                </div>

                @if ($invalidPass)
                    <div class="border border-rose-500 bg-rose-50 text-rose-900 px-3.5 py-2.5 text-xs font-mono">
                        Password salah. Periksa parameter <code>?pass=</code> atau masukkan kembali di bawah.
                    </div>
                @endif

                <form method="GET" action="{{ url()->current() }}" class="space-y-4">
                    <div>
                        <label for="pass" class="block text-xs font-mono uppercase tracking-wider text-neutral-600 dark:text-neutral-400 mb-1.5">
                            Password Akses Log
                        </label>
                        <input
                            id="pass"
                            type="password"
                            name="pass"
                            placeholder="Masukkan password..."
                            required
                            autofocus
                            class="w-full h-11 px-3.5 text-sm border border-black dark:border-neutral-700 bg-white dark:bg-[#18181b] text-black dark:text-white focus:outline-none focus:ring-1 focus:ring-black"
                        />
                    </div>
                    <button type="submit" class="w-full h-11 border border-black bg-black text-white dark:bg-[#3cd9b3] dark:text-black font-mono text-xs font-bold uppercase tracking-wider hover:opacity-90 transition cursor-pointer">
                        Buka Log Viewer &rarr;
                    </button>
                </form>
            </div>
        </div>
    @else
        <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-6 space-y-6">
            <div class="border border-black dark:border-[#2e2e33] bg-white dark:bg-[#141416] p-5 sm:p-6 shadow-[3px_3px_0px_#000] dark:shadow-[3px_3px_0px_#2e2e33] flex flex-col lg:flex-row lg:items-center justify-between gap-4">
                <div>
                    <div class="flex items-center gap-2 mb-1">
                        <span class="px-2 py-0.5 text-[10px] font-mono font-bold border border-black bg-[#cdffea] text-black">UNLOCKED</span>
                        <span class="font-mono text-[10px] uppercase tracking-wider text-neutral-500">STORAGE / LOGS</span>
                    </div>
                    <h1 class="text-2xl font-semibold tracking-tight">Laravel System Log Viewer</h1>
                    <p class="text-xs text-neutral-500 mt-0.5">Menampilkan maksimal 200 entri terbaru (tail 1.5MB terakhir) dari file log aplikasi.</p>
                </div>

                @if ($selectedFile)
                    <div class="flex flex-wrap items-center gap-2">
                        <a href="{{ route('log-viewer.download', ['file' => $selectedFile['name']]) }}" class="px-3.5 py-2 border border-black dark:border-neutral-700 bg-white dark:bg-[#18181b] text-xs font-mono font-semibold hover:bg-black hover:text-white transition">
                            Unduh .LOG
                        </a>
                        <form method="POST" action="{{ route('log-viewer.clear') }}" onsubmit="return confirm('Kosongkan isi file {{ $selectedFile['name'] }}?')">
                            @csrf
                            <input type="hidden" name="file" value="{{ $selectedFile['name'] }}">
                            <button type="submit" class="px-3.5 py-2 border border-rose-600 bg-rose-50 text-rose-800 text-xs font-mono font-semibold hover:bg-rose-600 hover:text-white transition cursor-pointer">
                                Kosongkan Log
                            </button>
                        </form>
                    </div>
                @endif
            </div>

            @if (session('success') || session('error'))
                <div class="border border-black px-4 py-3 text-xs font-mono {{ session('success') ? 'bg-[#cdffea] text-black' : 'bg-rose-50 text-rose-900' }}">
                    {{ session('success') ?? session('error') }}
                </div>
            @endif

            <div class="grid grid-cols-1 lg:grid-cols-4 gap-6">
                <!-- Sidebar File Log -->
                <aside class="border border-black dark:border-[#2e2e33] bg-white dark:bg-[#141416] p-4 space-y-3 h-fit">
                    <div class="font-mono text-xs font-bold uppercase tracking-wider border-b border-neutral-200 dark:border-neutral-800 pb-2">
                        Daftar File Log ({{ count($files) }})
                    </div>

                    @forelse ($files as $file)
                        @php $isSelected = $selectedFile && $selectedFile['name'] === $file['name']; @endphp
                        <a
                            href="{{ route('log-viewer.index', ['file' => $file['name'], 'level' => $activeLevel, 'search' => $search]) }}"
                            class="block border p-2.5 text-xs transition {{ $isSelected ? 'border-black bg-[#cdffea] text-black font-semibold' : 'border-neutral-200 dark:border-neutral-800 hover:border-black' }}"
                        >
                            <div class="font-mono truncate">{{ $file['name'] }}</div>
                            <div class="text-[10px] font-mono text-neutral-600 mt-0.5 flex justify-between">
                                <span>{{ number_format($file['size'] / 1024, 1) }} KB</span>
                                <span>{{ date('d M H:i', $file['modified']) }}</span>
                            </div>
                        </a>
                    @empty
                        <p class="text-xs text-neutral-500">Belum ada file .log di <code>storage/logs</code>.</p>
                    @endforelse
                </aside>

                <!-- Konten Entri Log -->
                <main class="lg:col-span-3 space-y-4">
                    <form method="GET" action="{{ url()->current() }}" class="border border-black dark:border-[#2e2e33] bg-white dark:bg-[#141416] p-4 flex flex-col sm:flex-row gap-3">
                        @if ($selectedFile)
                            <input type="hidden" name="file" value="{{ $selectedFile['name'] }}">
                        @endif
                        <input
                            type="text"
                            name="search"
                            value="{{ $search }}"
                            placeholder="Cari pesan error atau stack trace..."
                            class="flex-1 h-10 px-3 text-xs border border-black dark:border-neutral-700 bg-white dark:bg-[#18181b] focus:outline-none"
                        />
                        <select name="level" onchange="this.form.submit()" class="h-10 px-3 text-xs font-mono border border-black dark:border-neutral-700 bg-white dark:bg-[#18181b]">
                            @foreach (['ALL', 'EMERGENCY', 'CRITICAL', 'ERROR', 'WARNING', 'INFO', 'DEBUG'] as $lvl)
                                <option value="{{ $lvl }}" @selected($activeLevel === $lvl)>
                                    {{ $lvl }} @if ($lvl !== 'ALL' && isset($levelCounts[$lvl])) ({{ $levelCounts[$lvl] }}) @endif
                                </option>
                            @endforeach
                        </select>
                        <button type="submit" class="h-10 px-5 border border-black bg-black text-white font-mono text-xs font-bold uppercase cursor-pointer">
                            Filter
                        </button>
                    </form>

                    @forelse ($entries as $idx => $entry)
                        @php
                            $badgeClass = match ($entry['level']) {
                                'ERROR', 'CRITICAL', 'EMERGENCY', 'ALERT' => 'bg-rose-100 text-rose-900 border-rose-500',
                                'WARNING' => 'bg-amber-100 text-amber-900 border-amber-500',
                                'INFO', 'NOTICE' => 'bg-[#cdffea] text-black border-black',
                                default => 'bg-neutral-100 text-neutral-800 border-neutral-400',
                            };
                        @endphp
                        <details class="border border-black dark:border-[#2e2e33] bg-white dark:bg-[#141416] p-4 group">
                            <summary class="cursor-pointer list-none flex flex-col sm:flex-row sm:items-center justify-between gap-2">
                                <div class="flex items-center gap-2 min-w-0">
                                    <span class="px-2 py-0.5 text-[10px] font-mono font-bold border shrink-0 {{ $badgeClass }}">
                                        {{ $entry['level'] }}
                                    </span>
                                    <span class="text-xs font-mono truncate font-medium">{{ $entry['message'] }}</span>
                                </div>
                                <span class="flex items-center gap-2 shrink-0 text-[10px] font-mono text-neutral-500">
                                    <span class="px-1.5 py-0.5 border border-neutral-400 bg-neutral-100 text-neutral-800 font-bold" title="IP pembuat log">IP {{ $entry['ip'] }}</span>
                                    <span>{{ $entry['date'] }}</span>
                                </span>
                            </summary>
                            @if ($entry['trace'] !== '')
                                <pre class="mt-3 pt-3 border-t border-neutral-200 dark:border-neutral-800 text-[11px] font-mono text-neutral-700 dark:text-neutral-300 overflow-x-auto whitespace-pre-wrap break-words max-h-96">{{ $entry['trace'] }}</pre>
                            @else
                                <p class="mt-2 pt-2 border-t border-neutral-200 dark:border-neutral-800 text-[11px] font-mono text-neutral-500">Tidak ada stack trace tambahan.</p>
                            @endif
                        </details>
                    @empty
                        <div class="border border-black dark:border-[#2e2e33] bg-white dark:bg-[#141416] p-10 text-center text-xs font-mono text-neutral-500">
                            Tidak ada entri log yang cocok.
                        </div>
                    @endforelse
                </main>
            </div>
        </div>
    @endif
</body>
</html>
