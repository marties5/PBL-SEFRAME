@extends('layouts.app')
@section('title', 'Laravel System & Activity Logs - Superadmin')

@section('content')
@php
    $errorTotal = ($levelCounts['EMERGENCY'] ?? 0) + ($levelCounts['ALERT'] ?? 0) + ($levelCounts['CRITICAL'] ?? 0) + ($levelCounts['ERROR'] ?? 0);
    $warningTotal = $levelCounts['WARNING'] ?? 0;
    $infoTotal = ($levelCounts['INFO'] ?? 0) + ($levelCounts['NOTICE'] ?? 0);
    $debugTotal = $levelCounts['DEBUG'] ?? 0;
    $selectedMeta = collect($availableFiles)->firstWhere('name', $selectedFile);
@endphp

<div class="space-y-8">
    @if (session('success'))
        <x-alert type="success">{{ session('success') }}</x-alert>
    @endif

    @if (session('error'))
        <x-alert type="error">{{ session('error') }}</x-alert>
    @endif

    <!-- Header Banner -->
    <div class="border border-black dark:border-[#2e2e33] bg-white dark:bg-[#141416] p-6 sm:p-8">
        <div class="flex flex-col lg:flex-row lg:items-center justify-between gap-6">
            <div class="max-w-2xl">
                <div class="flex items-center gap-2 mb-3 flex-wrap">
                    <x-badge variant="mint">SUPERADMIN ONLY</x-badge>
                    <x-badge variant="mono">STORAGE/LOGS + AUDIT_LOGS</x-badge>
                </div>
                <h1 class="text-2xl sm:text-3xl text-black dark:text-white tracking-tight mb-2">
                    <span class="font-sans font-light">Laravel</span>
                    <span class="font-serif italic font-normal ml-1">System &amp; Activity Logs.</span>
                </h1>
                <p class="font-sans font-light text-neutral-600 dark:text-neutral-400 text-xs sm:text-sm leading-relaxed">
                    Pantau error runtime aplikasi pada berkas <code class="font-mono bg-neutral-100 dark:bg-neutral-800 px-1.5 py-0.5">storage/logs/*.log</code> sekaligus jejak audit seluruh aktivitas pengguna, kreator, dan superadmin secara terpusat.
                </p>
            </div>

            <div class="flex flex-wrap items-center gap-2.5 shrink-0">
                <x-button variant="secondary" size="sm" href="{{ route('admin.payments.ledger') }}">
                    Buku Besar Token
                </x-button>
                <x-button variant="secondary" size="sm" href="{{ route('admin.dashboard') }}">
                    &larr; Control Plane
                </x-button>
            </div>
        </div>
    </div>

    <!-- 4 Key Log Metrics -->
    <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-4 sm:gap-6">
        <x-stat-card
            title="BERKAS LOG AKTIF"
            value="{{ $selectedFile ?? 'Belum Ada' }}"
            subtext="{{ count($availableFiles) }} berkas .log tersedia di storage/logs"
            badge="{{ $selectedMeta['size_human'] ?? '0 B' }}"
            badgeType="mono"
            footer="{{ $truncated ? 'DIBACA 2 MB TERAKHIR' : 'PEMBACAAN PENUH' }}"
        />

        <x-stat-card
            title="ERROR & CRITICAL"
            value="{{ number_format($errorTotal, 0, ',', '.') }}"
            subtext="Emergency, Alert, Critical & Error"
            badge="{{ $errorTotal > 0 ? 'PERLU DICEK' : 'SEHAT' }}"
            badgeType="{{ $errorTotal > 0 ? 'danger' : 'mint' }}"
            footer="WARNING: {{ number_format($warningTotal, 0, ',', '.') }} ENTRI"
        />

        <x-stat-card
            title="INFO & RUNTIME LOG"
            value="{{ number_format($infoTotal, 0, ',', '.') }}"
            subtext="Info & Notice pada berkas terpilih"
            badge="MONOLOG"
            badgeType="mint"
            footer="DEBUG: {{ number_format($debugTotal, 0, ',', '.') }} ENTRI"
        />

        <x-stat-card
            title="JEJAK AKTIVITAS (DB)"
            value="{{ number_format($auditLogs->total(), 0, ',', '.') }}"
            subtext="Tercatat permanen di tabel audit_logs"
            badge="APPEND-ONLY"
            badgeType="mint"
            footer="SENSITIVE KEYS DI-SANITASI"
        />
    </div>

    <!-- Tab Navigation -->
    <div class="flex flex-wrap items-center justify-between gap-4 border-b border-black dark:border-[#2e2e33] pb-3">
        <div class="flex flex-wrap items-center gap-2">
            <a
                href="{{ route('admin.logs.index', array_filter(['tab' => 'system', 'file' => $selectedFile, 'level' => $selectedLevel !== 'ALL' ? $selectedLevel : null, 'log_search' => $logSearch ?: null])) }}"
                class="px-4 py-2 text-xs font-mono uppercase tracking-wider border transition {{ $activeTab === 'system' ? 'bg-black text-white border-black dark:bg-white dark:text-black dark:border-white font-semibold' : 'bg-white dark:bg-[#141416] text-neutral-600 dark:text-neutral-400 border-neutral-300 dark:border-neutral-700 hover:border-black dark:hover:border-white' }}"
            >
                1. Laravel File Log ({{ $selectedFile ?? 'laravel.log' }})
            </a>
            <a
                href="{{ route('admin.logs.index', array_filter(['tab' => 'activity', 'module' => $auditFilters['module'] ?? null, 'role' => $auditFilters['role'] ?? null, 'audit_search' => $auditFilters['search'] ?? null])) }}"
                class="px-4 py-2 text-xs font-mono uppercase tracking-wider border transition {{ $activeTab === 'activity' ? 'bg-black text-white border-black dark:bg-white dark:text-black dark:border-white font-semibold' : 'bg-white dark:bg-[#141416] text-neutral-600 dark:text-neutral-400 border-neutral-300 dark:border-neutral-700 hover:border-black dark:hover:border-white' }}"
            >
                2. Activity &amp; Audit Trail ({{ number_format($auditLogs->total(), 0, ',', '.') }})
            </a>
        </div>

        @if ($activeTab === 'system' && $selectedFile)
            <div class="flex items-center gap-2">
                <x-button
                    variant="secondary"
                    size="sm"
                    href="{{ route('admin.logs.index', ['tab' => 'system', 'file' => $selectedFile, 'level' => $selectedLevel, 'log_search' => $logSearch]) }}"
                >
                    Muat Ulang
                </x-button>

                <x-button
                    variant="secondary"
                    size="sm"
                    href="{{ route('admin.logs.download', ['file' => $selectedFile]) }}"
                >
                    Unduh .log
                </x-button>

                <form
                    method="POST"
                    action="{{ route('admin.logs.clear') }}"
                    onsubmit="return confirm('Kosongkan isi berkas {{ $selectedFile }}? Tindakan ini akan dicatat ke Audit Log.');"
                >
                    @csrf
                    @method('DELETE')
                    <input type="hidden" name="file" value="{{ $selectedFile }}">
                    <x-button variant="danger" size="sm" type="submit">
                        Kosongkan Log
                    </x-button>
                </form>
            </div>
        @endif
    </div>

    @if ($activeTab === 'system')
        <!-- TAB 1: LARAVEL SYSTEM LOGS -->
        <div class="border border-black dark:border-[#2e2e33] bg-white dark:bg-[#141416]">
            <!-- Filter Bar -->
            <form method="GET" action="{{ route('admin.logs.index') }}" class="p-5 border-b border-black dark:border-[#2e2e33] bg-neutral-50 dark:bg-[#18181b] space-y-4">
                <input type="hidden" name="tab" value="system">

                <div class="grid grid-cols-1 md:grid-cols-12 gap-3 items-end">
                    <div class="md:col-span-4">
                        <label for="file" class="block font-mono text-[10px] uppercase tracking-wider text-neutral-500 dark:text-neutral-400 mb-1">Berkas Log</label>
                        <select
                            id="file"
                            name="file"
                            class="w-full border border-black dark:border-neutral-700 bg-white dark:bg-[#121214] text-black dark:text-white px-3 py-2 text-xs font-mono focus:outline-none"
                        >
                            @forelse ($availableFiles as $fileItem)
                                <option value="{{ $fileItem['name'] }}" @selected($fileItem['name'] === $selectedFile)>
                                    {{ $fileItem['name'] }} ({{ $fileItem['size_human'] }})
                                </option>
                            @empty
                                <option value="">Belum ada berkas .log</option>
                            @endforelse
                        </select>
                    </div>

                    <div class="md:col-span-3">
                        <label for="level" class="block font-mono text-[10px] uppercase tracking-wider text-neutral-500 dark:text-neutral-400 mb-1">Level</label>
                        <select
                            id="level"
                            name="level"
                            class="w-full border border-black dark:border-neutral-700 bg-white dark:bg-[#121214] text-black dark:text-white px-3 py-2 text-xs font-mono focus:outline-none"
                        >
                            <option value="ALL" @selected($selectedLevel === 'ALL')>SEMUA LEVEL</option>
                            @foreach ($levels as $lvl)
                                <option value="{{ $lvl }}" @selected($selectedLevel === $lvl)>
                                    {{ $lvl }} ({{ $levelCounts[$lvl] ?? 0 }})
                                </option>
                            @endforeach
                        </select>
                    </div>

                    <div class="md:col-span-3">
                        <label for="log_search" class="block font-mono text-[10px] uppercase tracking-wider text-neutral-500 dark:text-neutral-400 mb-1">Cari Pesan / Exception / IP</label>
                        <input
                            id="log_search"
                            type="text"
                            name="log_search"
                            value="{{ $logSearch }}"
                            placeholder="Contoh: [AUDIT], Exception, SQLSTATE..."
                            class="w-full border border-black dark:border-neutral-700 bg-white dark:bg-[#121214] text-black dark:text-white px-3 py-2 text-xs font-mono focus:outline-none"
                        >
                    </div>

                    <div class="md:col-span-2 flex items-center gap-2">
                        <x-button type="submit" size="sm" class="w-full justify-center">Terapkan</x-button>
                        @if ($selectedLevel !== 'ALL' || $logSearch !== '')
                            <x-button variant="secondary" size="sm" href="{{ route('admin.logs.index', ['tab' => 'system', 'file' => $selectedFile]) }}">Reset</x-button>
                        @endif
                    </div>
                </div>

                <!-- Quick Level Pills -->
                <div class="flex flex-wrap items-center gap-1.5 pt-1">
                    @foreach (['ALL', 'ERROR', 'CRITICAL', 'WARNING', 'INFO', 'DEBUG'] as $quickLevel)
                        @php
                            $pillCount = $quickLevel === 'ALL' ? array_sum($levelCounts) : ($levelCounts[$quickLevel] ?? 0);
                            $isActiveLevel = $selectedLevel === $quickLevel;
                        @endphp
                        <a
                            href="{{ route('admin.logs.index', array_filter(['tab' => 'system', 'file' => $selectedFile, 'level' => $quickLevel !== 'ALL' ? $quickLevel : null, 'log_search' => $logSearch ?: null])) }}"
                            class="px-2.5 py-1 text-[10px] font-mono uppercase border transition {{ $isActiveLevel ? 'bg-black text-white border-black dark:bg-white dark:text-black dark:border-white font-semibold' : 'bg-white dark:bg-[#141416] text-neutral-600 dark:text-neutral-400 border-neutral-300 dark:border-neutral-700 hover:border-black' }}"
                        >
                            {{ $quickLevel }} ({{ $pillCount }})
                        </a>
                    @endforeach
                </div>
            </form>

            @if ($truncated)
                <div class="px-5 py-2.5 bg-amber-50 dark:bg-amber-950/30 border-b border-amber-300 dark:border-amber-800 text-[11px] font-mono text-amber-900 dark:text-amber-200">
                    Berkas log melebihi 2 MB. Menampilkan 150 entri terbaru dari 2 MB terakhir untuk menjaga performa server. Unduh berkas untuk arsip lengkap.
                </div>
            @endif

            <!-- Entries Table -->
            <div class="overflow-x-auto">
                <table class="w-full text-left border-collapse">
                    <thead>
                        <tr class="border-b border-black dark:border-[#2e2e33] bg-neutral-50 dark:bg-[#18181b] font-mono text-[10px] uppercase tracking-wider text-neutral-500 dark:text-neutral-400">
                            <th class="py-3 px-4 w-44">Waktu</th>
                            <th class="py-3 px-4 w-28">Level</th>
                            <th class="py-3 px-4 w-24">Env</th>
                            <th class="py-3 px-4">Pesan &amp; Konteks Stack Trace</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-neutral-200 dark:divide-[#2e2e33] text-xs">
                        @forelse ($entries as $entry)
                            @php
                                $badgeVariant = match ($entry['level']) {
                                    'EMERGENCY', 'ALERT', 'CRITICAL', 'ERROR' => 'danger',
                                    'WARNING' => 'warning',
                                    'INFO', 'NOTICE' => 'mint',
                                    default => 'mono',
                                };
                            @endphp
                            <tr class="hover:bg-neutral-50 dark:hover:bg-[#18181b]/70 align-top">
                                <td class="py-3.5 px-4 font-mono text-[11px] text-neutral-600 dark:text-neutral-400 whitespace-nowrap">
                                    {{ $entry['timestamp'] }}
                                </td>
                                <td class="py-3.5 px-4 whitespace-nowrap">
                                    <x-badge :variant="$badgeVariant">{{ $entry['level'] }}</x-badge>
                                </td>
                                <td class="py-3.5 px-4 font-mono text-[11px] text-neutral-500 dark:text-neutral-400 whitespace-nowrap">
                                    {{ $entry['env'] }}
                                </td>
                                <td class="py-3.5 px-4 font-mono text-[11px] text-black dark:text-neutral-200 break-all">
                                    <div class="leading-relaxed">{{ $entry['message'] }}</div>
                                    @if ($entry['details'] !== '')
                                        <details class="mt-2 border border-neutral-200 dark:border-neutral-800 bg-neutral-50 dark:bg-[#0f0f11] p-2.5">
                                            <summary class="cursor-pointer text-[10px] uppercase tracking-wider text-neutral-500 hover:text-black dark:hover:text-white select-none">
                                                Lihat Stack Trace / Detail Lengkap
                                            </summary>
                                            <pre class="mt-2 text-[11px] leading-relaxed whitespace-pre-wrap overflow-x-auto text-neutral-700 dark:text-neutral-300">{{ $entry['details'] }}</pre>
                                        </details>
                                    @endif
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="4" class="py-12 px-6 text-center font-mono text-xs text-neutral-500 dark:text-neutral-400">
                                    Tidak ada entri log yang cocok pada berkas {{ $selectedFile ?? 'storage/logs' }}.
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>
    @else
        <!-- TAB 2: ACTIVITY & AUDIT LOGS (DATABASE) -->
        <div class="border border-black dark:border-[#2e2e33] bg-white dark:bg-[#141416]">
            <!-- Filter Bar -->
            <form method="GET" action="{{ route('admin.logs.index') }}" class="p-5 border-b border-black dark:border-[#2e2e33] bg-neutral-50 dark:bg-[#18181b]">
                <input type="hidden" name="tab" value="activity">

                <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-12 gap-3 items-end">
                    <div class="lg:col-span-3">
                        <label for="module" class="block font-mono text-[10px] uppercase tracking-wider text-neutral-500 dark:text-neutral-400 mb-1">Modul Fitur</label>
                        <select
                            id="module"
                            name="module"
                            class="w-full border border-black dark:border-neutral-700 bg-white dark:bg-[#121214] text-black dark:text-white px-3 py-2 text-xs font-mono focus:outline-none"
                        >
                            @foreach ($modules as $prefix => $label)
                                <option value="{{ $prefix }}" @selected(($auditFilters['module'] ?? '') === $prefix)>{{ $label }}</option>
                            @endforeach
                        </select>
                    </div>

                    <div class="lg:col-span-2">
                        <label for="role" class="block font-mono text-[10px] uppercase tracking-wider text-neutral-500 dark:text-neutral-400 mb-1">Role Pelaku</label>
                        <select
                            id="role"
                            name="role"
                            class="w-full border border-black dark:border-neutral-700 bg-white dark:bg-[#121214] text-black dark:text-white px-3 py-2 text-xs font-mono focus:outline-none"
                        >
                            <option value="">Semua Role</option>
                            <option value="superadmin" @selected(($auditFilters['role'] ?? '') === 'superadmin')>Superadmin</option>
                            <option value="creator" @selected(($auditFilters['role'] ?? '') === 'creator')>Creator</option>
                            <option value="user" @selected(($auditFilters['role'] ?? '') === 'user')>User</option>
                        </select>
                    </div>

                    <div class="lg:col-span-3">
                        <label for="audit_search" class="block font-mono text-[10px] uppercase tracking-wider text-neutral-500 dark:text-neutral-400 mb-1">Cari Aksi / Nama / Email / IP</label>
                        <input
                            id="audit_search"
                            type="text"
                            name="audit_search"
                            value="{{ $auditFilters['search'] ?? '' }}"
                            placeholder="Contoh: login_failed, frame.created..."
                            class="w-full border border-black dark:border-neutral-700 bg-white dark:bg-[#121214] text-black dark:text-white px-3 py-2 text-xs font-mono focus:outline-none"
                        >
                    </div>

                    <div class="lg:col-span-2">
                        <label for="date_from" class="block font-mono text-[10px] uppercase tracking-wider text-neutral-500 dark:text-neutral-400 mb-1">Dari Tanggal</label>
                        <input
                            id="date_from"
                            type="date"
                            name="date_from"
                            value="{{ $auditFilters['date_from'] ?? '' }}"
                            class="w-full border border-black dark:border-neutral-700 bg-white dark:bg-[#121214] text-black dark:text-white px-3 py-2 text-xs font-mono focus:outline-none"
                        >
                    </div>

                    <div class="lg:col-span-2 flex items-center gap-2">
                        <x-button type="submit" size="sm" class="w-full justify-center">Filter</x-button>
                        <x-button variant="secondary" size="sm" href="{{ route('admin.logs.index', ['tab' => 'activity']) }}">Reset</x-button>
                    </div>
                </div>
            </form>

            <!-- Audit Table -->
            <div class="overflow-x-auto">
                <table class="w-full text-left border-collapse">
                    <thead>
                        <tr class="border-b border-black dark:border-[#2e2e33] bg-neutral-50 dark:bg-[#18181b] font-mono text-[10px] uppercase tracking-wider text-neutral-500 dark:text-neutral-400">
                            <th class="py-3 px-4 w-40">Waktu</th>
                            <th class="py-3 px-4 w-48">Pelaku &amp; Role</th>
                            <th class="py-3 px-4 w-52">Aksi</th>
                            <th class="py-3 px-4 w-36">Objek &amp; IP</th>
                            <th class="py-3 px-4">Perubahan Data (Before &rarr; After)</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-neutral-200 dark:divide-[#2e2e33] text-xs">
                        @forelse ($auditLogs as $log)
                            @php
                                $isWarn = str_contains($log->action, 'failed')
                                    || str_contains($log->action, 'fraud')
                                    || str_contains($log->action, 'blocked')
                                    || str_contains($log->action, 'rejected')
                                    || str_contains($log->action, 'clawed_back')
                                    || str_contains($log->action, 'revoked')
                                    || str_contains($log->action, 'kicked');
                            @endphp
                            <tr class="hover:bg-neutral-50 dark:hover:bg-[#18181b]/70 align-top">
                                <td class="py-3.5 px-4 font-mono text-[11px] text-neutral-600 dark:text-neutral-400 whitespace-nowrap">
                                    <div>{{ $log->created_at?->format('Y-m-d H:i:s') }}</div>
                                    <div class="text-[10px] text-neutral-400">#{{ $log->id }}</div>
                                </td>
                                <td class="py-3.5 px-4">
                                    @if ($log->user)
                                        <div class="font-medium text-black dark:text-white">{{ $log->user->name }}</div>
                                        <div class="font-mono text-[10px] text-neutral-500">{{ $log->user->email }}</div>
                                        @if ($log->user->role)
                                            <x-badge variant="mono" class="mt-1">{{ strtoupper($log->user->role->slug) }}</x-badge>
                                        @endif
                                    @else
                                        <span class="font-mono text-[11px] text-neutral-500">SYSTEM / GUEST</span>
                                    @endif
                                </td>
                                <td class="py-3.5 px-4 font-mono text-[11px]">
                                    <x-badge :variant="$isWarn ? 'danger' : 'mint'">{{ $log->action }}</x-badge>
                                </td>
                                <td class="py-3.5 px-4 font-mono text-[11px] text-neutral-600 dark:text-neutral-400">
                                    @if ($log->auditable_type)
                                        <div>{{ class_basename($log->auditable_type) }} #{{ $log->auditable_id }}</div>
                                    @else
                                        <div class="text-neutral-400">&mdash;</div>
                                    @endif
                                    <div class="text-[10px] text-neutral-500 mt-0.5">IP: {{ $log->ip_address ?? '-' }}</div>
                                </td>
                                <td class="py-3.5 px-4 font-mono text-[11px] text-neutral-700 dark:text-neutral-300">
                                    @if ($log->before || $log->after)
                                        <div class="grid grid-cols-1 md:grid-cols-2 gap-2">
                                            @if ($log->before)
                                                <div class="border border-neutral-200 dark:border-neutral-800 bg-neutral-50 dark:bg-[#0f0f11] p-2">
                                                    <div class="text-[9px] uppercase tracking-wider text-neutral-400 mb-1">BEFORE</div>
                                                    <pre class="whitespace-pre-wrap break-all text-[10px]">{{ json_encode($log->before, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES) }}</pre>
                                                </div>
                                            @endif
                                            @if ($log->after)
                                                <div class="border border-neutral-200 dark:border-neutral-800 bg-neutral-50 dark:bg-[#0f0f11] p-2">
                                                    <div class="text-[9px] uppercase tracking-wider text-teal-700 dark:text-[#3cd9b3] mb-1">AFTER</div>
                                                    <pre class="whitespace-pre-wrap break-all text-[10px]">{{ json_encode($log->after, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES) }}</pre>
                                                </div>
                                            @endif
                                        </div>
                                    @else
                                        <span class="text-neutral-400">&mdash;</span>
                                    @endif
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="5" class="py-12 px-6 text-center font-mono text-xs text-neutral-500 dark:text-neutral-400">
                                    Belum ada jejak aktivitas yang sesuai dengan filter.
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>

            @if ($auditLogs->hasPages())
                <div class="p-4 border-t border-black dark:border-[#2e2e33] bg-neutral-50 dark:bg-[#18181b]">
                    {{ $auditLogs->links() }}
                </div>
            @endif
        </div>
    @endif
</div>
@endsection
