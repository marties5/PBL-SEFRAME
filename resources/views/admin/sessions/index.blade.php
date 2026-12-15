@extends('layouts.app')
@section('title', 'Session Management - Super Admin')

@section('content')
<div class="space-y-8 sm:space-y-10" x-data="sessionManagement()">
    <!-- Header Banner Editorial Style (DESIGN.md: Serif-Sans Split & Asymmetric Breathing Room) -->
    <div class="border border-black bg-white p-6 sm:p-8 lg:p-10 shadow-none">
        <div class="flex flex-col md:flex-row justify-between items-start md:items-center gap-6">
            <div class="max-w-2xl">
                <div class="flex items-center gap-2.5 mb-3 flex-wrap">
                    <span class="badge-mint text-[11px] font-medium py-1 px-3">SESSION</span>
                    <span class="font-mono text-xs text-neutral-500 uppercase tracking-wider">SYSTEM ADMINISTRATION</span>
                </div>
                <h1 class="text-3xl sm:text-4xl text-black tracking-tight mb-2">
                    <span class="font-sans font-light">Session</span>
                    <span class="font-serif italic font-normal ml-1">Management.</span>
                </h1>
                <p class="font-sans font-light text-neutral-600 text-sm sm:text-base leading-relaxed">
                    Pantau sesi aktif pengguna, kelola akses perangkat, dan jaga keamanan sistem.
                </p>
            </div>

            <div class="flex items-center gap-3 flex-shrink-0">
                <span class="badge-mint text-xs font-medium py-1.5 px-3.5">
                    <span class="inline-block w-1.5 h-1.5 rounded-full bg-teal-500 animate-pulse mr-1"></span>
                    SISTEM BERJALAN NORMAL
                </span>
            </div>
        </div>
    </div>

    <!-- Pengaturan Durasi Waktu Sesi Photobooth (CRUD Superadmin) -->
    <div class="border border-black bg-white p-6 sm:p-8 shadow-none">
        <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-3 pb-4 mb-5 border-b border-neutral-200">
            <div>
                <div class="flex items-center gap-2 mb-1">
                    <span class="badge-mint text-[10px] font-semibold uppercase tracking-wider py-0.5 px-2.5">KONFIGURASI</span>
                    <span class="font-mono text-[11px] text-neutral-500 uppercase tracking-wider">DURASI BILIK PHOTOBOOTH</span>
                </div>
                <h2 class="text-lg font-medium text-black tracking-tight">Pengaturan Waktu Sesi</h2>
                <p class="text-xs text-neutral-500 mt-0.5">Default: Ruang Tunggu 10 menit, Sesi Foto 5 menit, dan Batas Pembayaran 5 menit. Perubahan berlaku untuk sesi baru.</p>
            </div>
        </div>

        @if (session('success'))
            <div class="mb-4 p-3 border border-black bg-[#e6fbf5] text-xs font-mono text-black">
                {{ session('success') }}
            </div>
        @endif

        @if ($errors->any())
            <div class="mb-4 p-3 border border-rose-500 bg-rose-50 text-xs font-mono text-rose-800">
                {{ $errors->first() }}
            </div>
        @endif

        <form method="POST" action="{{ route('admin.sessions.timer-settings.update') }}" class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-5 gap-4 items-end">
            @csrf
            @method('PUT')

            <div>
                <label for="waiting_minutes" class="block font-mono text-[11px] uppercase tracking-wider text-neutral-600 mb-1.5">
                    Waktu Tunggu (Menit)
                </label>
                <input
                    id="waiting_minutes"
                    name="waiting_minutes"
                    type="number"
                    min="1"
                    max="120"
                    required
                    value="{{ old('waiting_minutes', $timerSettings['waiting_minutes'] ?? 10) }}"
                    class="w-full h-10 px-3 border border-black bg-white text-sm font-mono text-black focus:outline-none focus:ring-1 focus:ring-black"
                >
            </div>

            <div>
                <label for="shoot_minutes" class="block font-mono text-[11px] uppercase tracking-wider text-neutral-600 mb-1.5">
                    Sesi Foto (Menit)
                </label>
                <input
                    id="shoot_minutes"
                    name="shoot_minutes"
                    type="number"
                    min="1"
                    max="120"
                    required
                    value="{{ old('shoot_minutes', $timerSettings['shoot_minutes'] ?? 5) }}"
                    class="w-full h-10 px-3 border border-black bg-white text-sm font-mono text-black focus:outline-none focus:ring-1 focus:ring-black"
                >
            </div>

            <div>
                <label for="payment_minutes" class="block font-mono text-[11px] uppercase tracking-wider text-neutral-600 mb-1.5">
                    Batas Bayar (Menit)
                </label>
                <input
                    id="payment_minutes"
                    name="payment_minutes"
                    type="number"
                    min="1"
                    max="120"
                    required
                    value="{{ old('payment_minutes', $timerSettings['payment_minutes'] ?? 5) }}"
                    class="w-full h-10 px-3 border border-black bg-white text-sm font-mono text-black focus:outline-none focus:ring-1 focus:ring-black"
                >
            </div>

            <div>
                <label for="download_minutes" class="block font-mono text-[11px] uppercase tracking-wider text-neutral-600 mb-1.5">
                    Waktu Unduh (Menit)
                </label>
                <input
                    id="download_minutes"
                    name="download_minutes"
                    type="number"
                    min="1"
                    max="120"
                    value="{{ old('download_minutes', $timerSettings['download_minutes'] ?? 2) }}"
                    class="w-full h-10 px-3 border border-black bg-white text-sm font-mono text-black focus:outline-none focus:ring-1 focus:ring-black"
                >
            </div>

            <div>
                <button type="submit" class="w-full h-10 px-5 rounded-full bg-black text-white hover:bg-neutral-800 text-xs font-medium tracking-wide transition cursor-pointer">
                    Simpan Waktu Sesi
                </button>
            </div>
        </form>
    </div>

    <!-- 4 Key Session Metrics Cards (Flat Hairline Cards per DESIGN.md & Screenshot Mockup) -->
    <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-4 sm:gap-6">
        <!-- 1. Total Sesi Aktif -->
        <div class="bg-white border border-black rounded-none p-6 flex flex-col justify-between hover:bg-[#fafafa] transition-colors duration-150">
            <div class="flex items-start justify-between gap-3">
                <span class="font-mono text-xs text-neutral-500 uppercase tracking-wider font-medium">
                    TOTAL SESI AKTIF
                </span>
                <span class="badge-mint text-[10px] font-semibold uppercase tracking-wider py-0.5 px-2.5">
                    LIVE
                </span>
            </div>
            <div class="my-4">
                <div class="text-3xl sm:text-4xl font-normal tracking-tight text-black font-sans leading-none">
                    {{ $metrics['total_sessions'] ?? 0 }}
                </div>
                <div class="text-xs text-neutral-500 font-sans font-light mt-2.5">
                    Sesi saat ini terhubung ke sistem
                </div>
            </div>
        </div>

        <!-- 2. Pengguna Unik -->
        <div class="bg-white border border-black rounded-none p-6 flex flex-col justify-between hover:bg-[#fafafa] transition-colors duration-150">
            <div class="flex items-start justify-between gap-3">
                <span class="font-mono text-xs text-neutral-500 uppercase tracking-wider font-medium">
                    PENGGUNA UNIK
                </span>
                <span class="badge-mint text-[10px] font-semibold uppercase tracking-wider py-0.5 px-2.5 flex items-center gap-1">
                    +12%
                </span>
            </div>
            <div class="my-4">
                <div class="text-3xl sm:text-4xl font-normal tracking-tight text-black font-sans leading-none">
                    {{ $metrics['unique_users'] ?? 0 }}
                </div>
                <div class="text-xs text-neutral-500 font-sans font-light mt-2.5">
                    Dari total sesi aktif
                </div>
            </div>
        </div>

        <!-- 3. Perangkat Unik -->
        <div class="bg-white border border-black rounded-none p-6 flex flex-col justify-between hover:bg-[#fafafa] transition-colors duration-150">
            <div class="flex items-start justify-between gap-3">
                <span class="font-mono text-xs text-neutral-500 uppercase tracking-wider font-medium">
                    PERANGKAT UNIK
                </span>
                <div class="w-7 h-7 rounded border border-neutral-300 flex items-center justify-center text-neutral-600 bg-white">
                    <svg class="w-3.5 h-3.5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                        <rect x="2" y="3" width="20" height="14" rx="2" ry="2"></rect>
                        <line x1="8" y1="21" x2="16" y2="21"></line>
                        <line x1="12" y1="17" x2="12" y2="21"></line>
                    </svg>
                </div>
            </div>
            <div class="my-4">
                <div class="text-3xl sm:text-4xl font-normal tracking-tight text-black font-sans leading-none">
                    {{ $metrics['unique_devices'] ?? 0 }}
                </div>
                <div class="text-xs text-neutral-500 font-sans font-light mt-2.5">
                    Browser &amp; perangkat berbeda
                </div>
            </div>
        </div>

        <!-- 4. Rata-Rata Durasi -->
        <div class="bg-white border border-black rounded-none p-6 flex flex-col justify-between hover:bg-[#fafafa] transition-colors duration-150">
            <div class="flex items-start justify-between gap-3">
                <span class="font-mono text-xs text-neutral-500 uppercase tracking-wider font-medium">
                    RATA-RATA DURASI
                </span>
                <div class="w-7 h-7 rounded-full border border-neutral-300 flex items-center justify-center text-neutral-600 bg-white">
                    <svg class="w-3.5 h-3.5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                        <circle cx="12" cy="12" r="10"></circle>
                        <polyline points="12 6 12 12 16 14"></polyline>
                    </svg>
                </div>
            </div>
            <div class="my-4">
                <div class="text-3xl sm:text-4xl font-normal tracking-tight text-black font-sans leading-none">
                    {{ $metrics['average_duration_formatted'] ?? '0m' }}
                </div>
                <div class="text-xs text-neutral-500 font-sans font-light mt-2.5">
                    Durasi sesi aktif saat ini
                </div>
            </div>
        </div>
    </div>

    <!-- Filters & Search Toolbar (DESIGN.md: Minimalist Filter Row) -->
    <form method="GET" action="{{ route('admin.sessions.index') }}" class="bg-white border border-black p-3.5 sm:p-4">
        <div class="flex flex-col lg:flex-row items-stretch lg:items-center gap-3">
            <!-- Search Input -->
            <div class="relative flex-1">
                <div class="absolute inset-y-0 left-0 pl-3.5 flex items-center pointer-events-none text-neutral-400">
                    <svg class="w-4 h-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                        <circle cx="11" cy="11" r="8"></circle>
                        <line x1="21" y1="21" x2="16.65" y2="16.65"></line>
                    </svg>
                </div>
                <input 
                    type="text" 
                    name="search" 
                    value="{{ $filters['search'] ?? '' }}"
                    placeholder="Cari nama pengguna, email, IP, atau device..." 
                    class="w-full pl-10 pr-4 py-2 border border-neutral-300 focus:border-black focus:outline-none rounded-none text-xs sm:text-sm font-sans placeholder-neutral-400"
                />
            </div>

            <div class="grid grid-cols-2 sm:grid-cols-4 lg:flex items-center gap-2.5">
                <!-- Role Dropdown -->
                <select name="role" class="border border-neutral-300 py-2 px-3 text-xs rounded-none bg-white focus:border-black focus:outline-none font-sans text-neutral-700 h-[38px]">
                    <option value="">Semua Role</option>
                    <option value="superadmin" {{ ($filters['role'] ?? '') === 'superadmin' ? 'selected' : '' }}>Super Admin</option>
                    <option value="creator" {{ ($filters['role'] ?? '') === 'creator' ? 'selected' : '' }}>Creator</option>
                    <option value="user" {{ ($filters['role'] ?? '') === 'user' ? 'selected' : '' }}>User</option>
                    <option value="guest" {{ ($filters['role'] ?? '') === 'guest' ? 'selected' : '' }}>Tamu / Guest</option>
                </select>

                <!-- Device Dropdown -->
                <select name="device" class="border border-neutral-300 py-2 px-3 text-xs rounded-none bg-white focus:border-black focus:outline-none font-sans text-neutral-700 h-[38px]">
                    <option value="">Semua Perangkat</option>
                    <option value="desktop" {{ ($filters['device'] ?? '') === 'desktop' ? 'selected' : '' }}>Desktop</option>
                    <option value="mobile" {{ ($filters['device'] ?? '') === 'mobile' ? 'selected' : '' }}>Mobile</option>
                    <option value="tablet" {{ ($filters['device'] ?? '') === 'tablet' ? 'selected' : '' }}>Tablet</option>
                </select>

                <!-- Status Dropdown -->
                <select name="status" class="border border-neutral-300 py-2 px-3 text-xs rounded-none bg-white focus:border-black focus:outline-none font-sans text-neutral-700 h-[38px]">
                    <option value="active" {{ ($filters['status'] ?? 'active') === 'active' ? 'selected' : '' }}>Semua Status Aktif</option>
                    <option value="expired" {{ ($filters['status'] ?? '') === 'expired' ? 'selected' : '' }}>Sesi Kadaluarsa</option>
                    <option value="all" {{ ($filters['status'] ?? '') === 'all' ? 'selected' : '' }}>Semua Riwayat Sesi</option>
                </select>

                <!-- Date Range Dropdown / Picker -->
                <div class="relative" id="date-range-container">
                    <button 
                        type="button" 
                        id="date-range-toggle-btn"
                        onclick="toggleDateRangePicker()"
                        class="border border-neutral-300 py-2 px-3 text-xs rounded-none bg-white hover:border-black flex items-center justify-between gap-2 font-sans text-neutral-700 whitespace-nowrap h-[38px] transition cursor-pointer"
                    >
                        <span class="flex items-center gap-1.5">
                            <svg class="w-3.5 h-3.5 text-neutral-400" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                                <rect x="3" y="4" width="18" height="18" rx="2" ry="2"></rect>
                                <line x1="16" y1="2" x2="16" y2="6"></line>
                                <line x1="8" y1="2" x2="8" y2="6"></line>
                                <line x1="3" y1="10" x2="21" y2="10"></line>
                            </svg>
                            <span id="date-range-label">
                                @if (!empty($filters['start_date']) || !empty($filters['end_date']))
                                    {{ $filters['start_date'] ?? '...' }} s/d {{ $filters['end_date'] ?? '...' }}
                                @else
                                    Pilih Rentang Tanggal
                                @endif
                            </span>
                        </span>
                        <svg class="w-3 h-3 text-neutral-400" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                            <polyline points="6 9 12 15 18 9"></polyline>
                        </svg>
                    </button>

                    <!-- Date Range Dropdown Panel -->
                    <div 
                        id="date-range-dropdown" 
                        class="absolute right-0 top-full mt-1.5 w-72 bg-white border border-black shadow-lg p-4 z-50 text-xs" 
                        style="display: none;"
                    >
                        <div class="space-y-3">
                            <div>
                                <label class="block text-[11px] font-medium text-neutral-600 mb-1">Dari Tanggal:</label>
                                <input 
                                    type="date" 
                                    name="start_date" 
                                    id="filter-start-date" 
                                    value="{{ $filters['start_date'] ?? '' }}"
                                    class="w-full border border-neutral-300 p-1.5 text-xs rounded-none focus:border-black focus:outline-none"
                                />
                            </div>
                            <div>
                                <label class="block text-[11px] font-medium text-neutral-600 mb-1">Sampai Tanggal:</label>
                                <input 
                                    type="date" 
                                    name="end_date" 
                                    id="filter-end-date" 
                                    value="{{ $filters['end_date'] ?? '' }}"
                                    class="w-full border border-neutral-300 p-1.5 text-xs rounded-none focus:border-black focus:outline-none"
                                />
                            </div>
                            <div class="pt-2 border-t border-neutral-200 flex items-center justify-between gap-2">
                                <button 
                                    type="button" 
                                    onclick="setDatePreset('today')"
                                    class="text-[10px] text-neutral-500 hover:text-black hover:underline cursor-pointer"
                                >
                                    Hari Ini
                                </button>
                                <button 
                                    type="button" 
                                    onclick="setDatePreset('7days')"
                                    class="text-[10px] text-neutral-500 hover:text-black hover:underline cursor-pointer"
                                >
                                    7 Hari
                                </button>
                                <button 
                                    type="button" 
                                    onclick="setDatePreset('30days')"
                                    class="text-[10px] text-neutral-500 hover:text-black hover:underline cursor-pointer"
                                >
                                    30 Hari
                                </button>
                                <button 
                                    type="button" 
                                    onclick="clearDatePreset()"
                                    class="text-[10px] text-rose-600 hover:underline cursor-pointer"
                                >
                                    Reset
                                </button>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Filter Button -->
                <button type="submit" class="btn-primary btn-sm flex items-center justify-center gap-1.5 px-4 h-[38px] text-xs">
                    <svg class="w-3.5 h-3.5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                        <polygon points="22 3 2 3 10 12.46 10 19 14 21 14 12.46 22 3"></polygon>
                    </svg>
                    <span>Filter</span>
                </button>

                <!-- Reset Filter Button if active -->
                @php
                    $hasActiveFilters = !empty($filters['search']) 
                        || !empty($filters['role']) 
                        || !empty($filters['device']) 
                        || ($filters['status'] ?? 'active') !== 'active' 
                        || !empty($filters['date_range'])
                        || !empty($filters['start_date']) 
                        || !empty($filters['end_date']);
                @endphp
                @if ($hasActiveFilters)
                    <a href="{{ route('admin.sessions.index') }}" class="btn-secondary btn-sm flex items-center justify-center gap-1 px-3 h-[38px] text-xs" title="Reset Semua Filter">
                        <svg class="w-3.5 h-3.5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                            <line x1="18" y1="6" x2="6" y2="18"></line>
                            <line x1="6" y1="6" x2="18" y2="18"></line>
                        </svg>
                        <span>Reset</span>
                    </a>
                @endif
            </div>
        </div>
    </form>

    <!-- Main Content Area: Left Table + Right Detail Dock Panel (per Screenshot Mockup) -->
    <div class="flex flex-col xl:flex-row gap-6 items-start">
        <!-- Table Column -->
        <div class="w-full flex-1 min-w-0 border border-black bg-white rounded-none">
            <!-- Table Header Bar with Item Count & Bulk Action -->
            <div class="px-5 py-4 border-b border-black flex flex-wrap items-center justify-between gap-3 bg-white">
                <div class="text-xs font-sans text-neutral-600">
                    Menampilkan 
                    <span class="font-medium text-black">{{ $sessions->firstItem() ?? 0 }}-{{ $sessions->lastItem() ?? 0 }}</span> 
                    dari 
                    <span class="font-medium text-black">{{ $sessions->total() }}</span> sesi
                </div>

                <!-- Bulk Revoke Button -->
                <button 
                    type="button" 
                    id="bulk-revoke-btn"
                    onclick="triggerBulkRevoke()"
                    disabled
                    class="inline-flex items-center gap-1.5 px-3.5 py-1.5 rounded-full text-xs font-medium text-rose-600 border border-rose-300 hover:bg-rose-50 disabled:opacity-30 disabled:hover:bg-transparent disabled:cursor-not-allowed transition cursor-pointer"
                >
                    <svg class="w-3.5 h-3.5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                        <polyline points="3 6 5 6 21 6"></polyline>
                        <path d="M19 6v14a2 2 0 0 1-2 2H7a2 2 0 0 1-2-2V6m3 0V4a2 2 0 0 1 2-2h4a2 2 0 0 1 2 2v2"></path>
                    </svg>
                    <span id="bulk-btn-text">Hapus Terpilih (0)</span>
                </button>
            </div>

            <!-- Table -->
            <div class="overflow-x-auto">
                <table class="w-full text-left border-collapse">
                    <thead>
                        <tr class="border-b border-black bg-neutral-50/70 text-[10px] font-mono text-neutral-500 uppercase tracking-wider">
                            <th class="py-3 px-4 w-10 text-center">
                                <input 
                                    type="checkbox" 
                                    id="select-all-checkbox"
                                    onchange="toggleSelectAll(this)"
                                    class="w-3.5 h-3.5 border-black rounded-none text-black focus:ring-0 cursor-pointer"
                                    aria-label="Pilih Semua Sesi"
                                />
                            </th>
                            <th class="py-3 px-4 font-medium">PENGGUNA</th>
                            <th class="py-3 px-4 font-medium">ROLE</th>
                            <th class="py-3 px-4 font-medium">PERANGKAT</th>
                            <th class="py-3 px-4 font-medium">IP ADDRESS</th>
                            <th class="py-3 px-4 font-medium">LOKASI</th>
                            <th class="py-3 px-4 font-medium">TERAKHIR AKTIF</th>
                            <th class="py-3 px-4 font-medium">DURASI</th>
                            <th class="py-3 px-4 font-medium">STATUS</th>
                            <th class="py-3 px-4 font-medium text-right pr-5">AKSI</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-neutral-200 text-xs">
                        @forelse ($sessions as $session)
                            @php
                                $roleSlug = $session->user?->role?->slug ?? 'guest';
                                $roleName = $session->user?->role?->name ?? 'Guest';
                                $badgeStyle = match($roleSlug) {
                                    'superadmin' => 'bg-teal-50 text-teal-800 border-teal-300',
                                    'creator' => 'bg-emerald-50 text-emerald-800 border-emerald-300',
                                    default => 'bg-neutral-100 text-neutral-700 border-neutral-300',
                                };
                            @endphp
                            <tr 
                                id="row-{{ $session->id }}" 
                                class="hover:bg-neutral-50/70 transition-colors {{ $session->is_current ? 'bg-amber-50/20' : '' }}"
                            >
                                <!-- Checkbox -->
                                <td class="py-3.5 px-4 text-center">
                                    <input 
                                        type="checkbox" 
                                        class="session-checkbox w-3.5 h-3.5 border-neutral-300 rounded-none text-black focus:ring-0 cursor-pointer"
                                        value="{{ $session->id }}"
                                        data-is-current="{{ $session->is_current ? '1' : '0' }}"
                                        onchange="updateBulkButtonState()"
                                        aria-label="Pilih sesi {{ $session->id }}"
                                    />
                                </td>

                                <!-- Pengguna (Avatar + Nama + Email) -->
                                <td class="py-3.5 px-4">
                                    <div class="flex items-center gap-3">
                                        <div class="w-8 h-8 rounded-full border border-black bg-neutral-100 flex items-center justify-center font-semibold text-xs text-black flex-shrink-0">
                                            {{ strtoupper(substr($session->user?->name ?? 'G', 0, 1)) }}
                                        </div>
                                        <div class="min-w-0">
                                            <div class="flex items-center gap-1.5">
                                                <span class="font-medium text-black truncate">{{ $session->user?->name ?? 'Tamu / Guest' }}</span>
                                                @if ($session->is_current)
                                                    <span class="px-1.5 py-0.2 font-mono text-[9px] bg-neutral-100 border border-neutral-300 rounded text-neutral-600">Sesi Ini</span>
                                                @endif
                                            </div>
                                            <div class="text-[11px] text-neutral-500 font-light truncate">{{ $session->user?->email ?? '-' }}</div>
                                        </div>
                                    </div>
                                </td>

                                <!-- Role -->
                                <td class="py-3.5 px-4 whitespace-nowrap">
                                    <span class="inline-flex items-center px-2.5 py-0.5 rounded-full text-[10px] font-medium border {{ $badgeStyle }}">
                                        {{ $roleName }}
                                    </span>
                                </td>

                                <!-- Perangkat (Ikon + Browser + OS) -->
                                <td class="py-3.5 px-4">
                                    <div class="flex items-center gap-2.5">
                                        <div class="w-7 h-7 rounded border border-neutral-200 flex items-center justify-center text-neutral-600 bg-neutral-50 flex-shrink-0">
                                            @if ($session->parsed_agent['device_type'] === 'mobile')
                                                <svg class="w-3.5 h-3.5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                                                    <rect x="5" y="2" width="14" height="20" rx="2" ry="2"></rect>
                                                    <line x1="12" y1="18" x2="12.01" y2="18"></line>
                                                </svg>
                                            @elseif ($session->parsed_agent['device_type'] === 'tablet')
                                                <svg class="w-3.5 h-3.5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                                                    <rect x="4" y="2" width="16" height="20" rx="2" ry="2"></rect>
                                                    <line x1="12" y1="18" x2="12.01" y2="18"></line>
                                                </svg>
                                            @else
                                                <svg class="w-3.5 h-3.5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                                                    <rect x="2" y="3" width="20" height="14" rx="2" ry="2"></rect>
                                                    <line x1="8" y1="21" x2="16" y2="21"></line>
                                                    <line x1="12" y1="17" x2="12" y2="21"></line>
                                                </svg>
                                            @endif
                                        </div>
                                        <div class="min-w-0">
                                            <div class="font-medium text-black truncate">{{ $session->parsed_agent['browser_full'] }}</div>
                                            <div class="text-[11px] text-neutral-500 font-light truncate">{{ $session->parsed_agent['platform_full'] }}</div>
                                        </div>
                                    </div>
                                </td>

                                <!-- IP Address -->
                                <td class="py-3.5 px-4 whitespace-nowrap">
                                    <span class="font-mono text-neutral-700 text-xs">{{ $session->ip_address ?? '-' }}</span>
                                </td>

                                <!-- Lokasi -->
                                <td class="py-3.5 px-4 whitespace-nowrap text-neutral-700 text-xs">
                                    {{ $session->location_short ?? '-' }}
                                </td>

                                <!-- Terakhir Aktif -->
                                <td class="py-3.5 px-4 whitespace-nowrap text-neutral-700 text-xs">
                                    {{ $session->last_active_human ?? '-' }}
                                </td>

                                <!-- Durasi -->
                                <td class="py-3.5 px-4 whitespace-nowrap font-mono text-neutral-700 text-xs">
                                    {{ $session->duration_formatted ?? '0m' }}
                                </td>

                                <!-- Status -->
                                <td class="py-3.5 px-4 whitespace-nowrap">
                                    @if ($session->is_active_session)
                                        <span class="badge-mint text-[10px] py-0.5 px-2.5">Aktif</span>
                                    @else
                                        <span class="inline-flex items-center gap-1.5 px-2 py-0.5 rounded-full text-[10px] font-medium bg-neutral-100 text-neutral-500 border border-neutral-300">
                                            <span class="w-1.5 h-1.5 rounded-full bg-neutral-400"></span>
                                            Kadaluarsa
                                        </span>
                                    @endif
                                </td>

                                <!-- Aksi (Lihat Detail & Cabut Sesi) -->
                                <td class="py-3.5 px-4 whitespace-nowrap text-right pr-5">
                                    <div class="inline-flex items-center gap-1.5">
                                        <!-- Tombol Lihat Detail Sesi -->
                                        <button 
                                            type="button"
                                            onclick="openSessionDetail('{{ $session->id }}')"
                                            class="w-7 h-7 rounded border border-neutral-300 flex items-center justify-center text-neutral-500 hover:text-black hover:border-black transition cursor-pointer"
                                            title="Lihat Detail Sesi"
                                            aria-label="Lihat detail sesi {{ $session->id }}"
                                        >
                                            <svg class="w-3.5 h-3.5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                                                <path d="M1 12s4-8 11-8 11 8 11 8-4 8-11 8-11-8-11-8z"></path>
                                                <circle cx="12" cy="12" r="3"></circle>
                                            </svg>
                                        </button>

                                        <!-- Tombol Cabut Sesi -->
                                        <button 
                                            type="button" 
                                            onclick="window.SessionRevoker.revokeSingle('{{ $session->id }}', '{{ addslashes($session->user?->name ?? 'Pengguna') }}', '{{ addslashes($session->parsed_agent['summary'] ?? 'Perangkat') }}', {{ $session->is_current ? 'true' : 'false' }})"
                                            class="w-7 h-7 rounded border border-rose-200 text-rose-500 hover:text-rose-700 hover:border-rose-400 hover:bg-rose-50 flex items-center justify-center transition cursor-pointer"
                                            title="Cabut Sesi"
                                            aria-label="Cabut sesi {{ $session->id }}"
                                        >
                                            <svg class="w-3.5 h-3.5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                                                <polyline points="3 6 5 6 21 6"></polyline>
                                                <path d="M19 6v14a2 2 0 0 1-2 2H7a2 2 0 0 1-2-2V6m3 0V4a2 2 0 0 1 2-2h4a2 2 0 0 1 2 2v2"></path>
                                            </svg>
                                        </button>
                                    </div>
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="10" class="py-12 px-4 text-center">
                                    <div class="w-12 h-12 rounded-full border border-black bg-neutral-50 flex items-center justify-center mx-auto mb-3">
                                        <svg class="w-6 h-6 text-neutral-400" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.5">
                                            <rect x="2" y="3" width="20" height="14" rx="2" ry="2"></rect>
                                            <line x1="8" y1="21" x2="16" y2="21"></line>
                                            <line x1="12" y1="17" x2="12" y2="21"></line>
                                        </svg>
                                    </div>
                                    <div class="text-sm font-medium text-black">Tidak Ada Sesi yang Cocok</div>
                                    <div class="text-xs text-neutral-500 font-light mt-1">Coba sesuaikan kata kunci pencarian atau reset filter.</div>
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>

            <!-- Pagination Bar -->
            @if ($sessions->hasPages())
                <div class="px-5 py-3 border-t border-black bg-white">
                    {{ $sessions->links() }}
                </div>
            @endif
        </div>

        <!-- Detail Session Docked Card (Slide-over / Sidebar on the Right per Screenshot Mockup) -->
        <div 
            id="detail-session-card" 
            class="w-full xl:w-96 border border-black bg-white rounded-none p-5 sm:p-6 transition-all duration-200"
            style="display: none;"
        >
            <!-- Card Header -->
            <div class="flex items-center justify-between pb-4 border-b border-neutral-200">
                <div class="flex items-center gap-2">
                    <h3 class="font-medium text-sm text-black tracking-tight">Detail Session</h3>
                    <span id="detail-loading" class="text-[10px] font-mono text-neutral-400 uppercase tracking-wider" style="display: none;">
                        Memuat...
                    </span>
                </div>
                <button 
                    type="button" 
                    onclick="closeSessionDetail()"
                    class="w-6 h-6 rounded-full border border-neutral-300 flex items-center justify-center text-neutral-400 hover:text-black hover:border-black transition cursor-pointer"
                    aria-label="Tutup Detail"
                >
                    <svg class="w-3.5 h-3.5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                        <line x1="18" y1="6" x2="6" y2="18"></line>
                        <line x1="6" y1="6" x2="18" y2="18"></line>
                    </svg>
                </button>
            </div>

            <!-- Profile Snippet -->
            <div class="flex items-center justify-between gap-3 my-5">
                <div class="flex items-center gap-3 min-w-0">
                    <div id="detail-avatar" class="w-10 h-10 rounded-full border border-black bg-neutral-100 flex items-center justify-center font-semibold text-sm text-black flex-shrink-0">
                        -
                    </div>
                    <div class="min-w-0">
                        <div id="detail-name" class="font-medium text-xs sm:text-sm text-black truncate">-</div>
                        <div id="detail-email" class="text-[11px] text-neutral-500 font-light truncate">-</div>
                    </div>
                </div>
                <div id="detail-status-badge">
                    <span class="inline-flex items-center gap-1.5 px-2 py-0.5 rounded-full text-[10px] font-medium bg-neutral-100 text-neutral-500 border border-neutral-300">
                        <span class="w-1.5 h-1.5 rounded-full bg-neutral-400"></span>
                        -
                    </span>
                </div>
            </div>

            <!-- Tabs: Informasi | Perangkat | Aktivitas -->
            <div class="border-b border-neutral-200 flex gap-4 text-xs font-medium text-neutral-500 mb-4">
                <button 
                    type="button" 
                    id="tab-btn-info" 
                    onclick="switchDetailTab('info')"
                    class="pb-2 border-b-2 border-black text-black font-semibold cursor-pointer"
                >
                    Informasi
                </button>
                <button 
                    type="button" 
                    id="tab-btn-device" 
                    onclick="switchDetailTab('device')"
                    class="pb-2 border-b-2 border-transparent hover:text-black transition cursor-pointer"
                >
                    Perangkat
                </button>
                <button 
                    type="button" 
                    id="tab-btn-activity" 
                    onclick="switchDetailTab('activity')"
                    class="pb-2 border-b-2 border-transparent hover:text-black transition cursor-pointer"
                >
                    Aktivitas
                </button>
            </div>

            <!-- Tab Content: Informasi -->
            <div id="tab-content-info" class="space-y-3.5 text-xs">
                <div class="flex items-center justify-between py-1">
                    <span class="text-neutral-500 flex items-center gap-2">
                        <svg class="w-3.5 h-3.5 text-neutral-400" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                            <path d="M20 21v-2a4 4 0 0 0-4-4H8a4 4 0 0 0-4 4v2"></path>
                            <circle cx="12" cy="7" r="4"></circle>
                        </svg>
                        Role
                    </span>
                    <span id="detail-role" class="inline-flex items-center px-2 py-0.5 rounded-full text-[10px] font-medium bg-neutral-100 text-neutral-700 border border-neutral-300">
                        -
                    </span>
                </div>

                <div class="flex items-center justify-between py-1">
                    <span class="text-neutral-500 flex items-center gap-2">
                        <svg class="w-3.5 h-3.5 text-neutral-400" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                            <path d="M22 11.08V12a10 10 0 1 1-5.93-9.14"></path>
                            <polyline points="22 4 12 14.01 9 11.01"></polyline>
                        </svg>
                        Status Akun
                    </span>
                    <span id="detail-account-status" class="text-black font-medium">-</span>
                </div>

                <div class="flex items-center justify-between py-1">
                    <span class="text-neutral-500 flex items-center gap-2">
                        <svg class="w-3.5 h-3.5 text-neutral-400" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                            <circle cx="12" cy="12" r="10"></circle>
                            <line x1="2" y1="12" x2="22" y2="12"></line>
                            <path d="M12 2a15.3 15.3 0 0 1 4 10 15.3 15.3 0 0 1-4 10 15.3 15.3 0 0 1-4-10 15.3 15.3 0 0 1 4-10z"></path>
                        </svg>
                        IP Address
                    </span>
                    <span id="detail-ip" class="font-mono text-black font-medium">-</span>
                </div>

                <div class="flex items-center justify-between py-1">
                    <span class="text-neutral-500 flex items-center gap-2">
                        <svg class="w-3.5 h-3.5 text-neutral-400" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                            <path d="M21 10c0 7-9 13-9 13s-9-6-9-13a9 9 0 0 1 18 0z"></path>
                            <circle cx="12" cy="10" r="3"></circle>
                        </svg>
                        Lokasi
                    </span>
                    <span id="detail-location" class="text-black font-medium">-</span>
                </div>

                <div class="flex items-center justify-between py-1">
                    <span class="text-neutral-500 flex items-center gap-2">
                        <svg class="w-3.5 h-3.5 text-neutral-400" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                            <rect x="3" y="4" width="18" height="18" rx="2" ry="2"></rect>
                            <line x1="16" y1="2" x2="16" y2="6"></line>
                            <line x1="8" y1="2" x2="8" y2="6"></line>
                            <line x1="3" y1="10" x2="21" y2="10"></line>
                        </svg>
                        Login Pada
                    </span>
                    <span id="detail-login-at" class="text-black font-medium">-</span>
                </div>

                <div class="flex items-center justify-between py-1">
                    <span class="text-neutral-500 flex items-center gap-2">
                        <svg class="w-3.5 h-3.5 text-neutral-400" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                            <circle cx="12" cy="12" r="10"></circle>
                            <polyline points="12 6 12 12 16 14"></polyline>
                        </svg>
                        Terakhir Aktif
                    </span>
                    <span id="detail-last-active" class="text-black font-medium">-</span>
                </div>

                <div class="flex items-center justify-between py-1">
                    <span class="text-neutral-500 flex items-center gap-2">
                        <svg class="w-3.5 h-3.5 text-neutral-400" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                            <polygon points="12 2 15.09 8.26 22 9.27 17 14.14 18.18 21.02 12 17.77 5.82 21.02 7 14.14 2 9.27 8.91 8.26 12 2"></polygon>
                        </svg>
                        Durasi Sesi
                    </span>
                    <span id="detail-duration" class="font-mono text-black font-medium">-</span>
                </div>
            </div>

            <!-- Tab Content: Perangkat -->
            <div id="tab-content-device" class="space-y-3.5 text-xs" style="display: none;">
                <div class="flex items-center justify-between py-1">
                    <span class="text-neutral-500">Browser</span>
                    <span id="detail-browser" class="font-medium text-black">-</span>
                </div>
                <div class="flex items-center justify-between py-1">
                    <span class="text-neutral-500">Sistem Operasi</span>
                    <span id="detail-platform" class="font-medium text-black">-</span>
                </div>
                <div class="flex items-center justify-between py-1">
                    <span class="text-neutral-500">Tipe Perangkat</span>
                    <span id="detail-device-type" class="font-medium text-black uppercase text-[11px]">-</span>
                </div>
                <div class="flex items-center justify-between py-1">
                    <span class="text-neutral-500">Ringkasan</span>
                    <span id="detail-device-summary" class="font-medium text-black text-right">-</span>
                </div>
                <div class="pt-2">
                    <span class="text-neutral-500 block mb-1.5 font-medium">User Agent String</span>
                    <div id="detail-user-agent" class="p-2.5 bg-neutral-50 border border-neutral-200 font-mono text-[10px] text-neutral-700 break-all max-h-24 overflow-y-auto leading-relaxed">
                        -
                    </div>
                </div>
            </div>

            <!-- Tab Content: Aktivitas -->
            <div id="tab-content-activity" class="space-y-4 text-xs" style="display: none;">
                <div>
                    <span class="text-neutral-500 block mb-1">Session ID</span>
                    <div id="detail-session-id" class="p-2 bg-neutral-50 border border-neutral-200 font-mono text-[10px] text-neutral-700 break-all">
                        -
                    </div>
                </div>

                <div>
                    <div class="flex items-center justify-between gap-2 mb-3">
                        <span class="text-neutral-500 font-medium">Riwayat Aktivitas</span>
                        <span id="detail-last-page" class="font-mono text-[9px] text-neutral-400 truncate max-w-[150px]" title="-">-</span>
                    </div>

                    <ol id="detail-activity-list" class="relative border-l border-neutral-200 ml-1.5 space-y-4"></ol>

                    <p id="detail-activity-empty" class="text-[11px] text-neutral-500 font-light" style="display: none;">
                        Belum ada riwayat aktivitas yang tersedia untuk sesi ini.
                    </p>
                </div>

                <div class="flex items-center justify-between py-1 border-t border-neutral-200 pt-3">
                    <span class="text-neutral-500">Status Sesi</span>
                    <span id="detail-activity-status" class="inline-flex items-center gap-1.5 font-medium text-neutral-500">
                        <span class="w-2 h-2 rounded-full bg-neutral-400"></span>
                        -
                    </span>
                </div>
            </div>

            <!-- Action Button: Hapus Sesi Ini -->
            <div class="mt-6 pt-5 border-t border-neutral-200">
                <button 
                    type="button" 
                    id="detail-revoke-action-btn"
                    class="w-full py-2.5 px-4 text-xs font-medium text-rose-600 border border-rose-300 hover:bg-rose-50 rounded-full flex items-center justify-center gap-2 transition cursor-pointer"
                >
                    <svg class="w-3.5 h-3.5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                        <polyline points="3 6 5 6 21 6"></polyline>
                        <path d="M19 6v14a2 2 0 0 1-2 2H7a2 2 0 0 1-2-2V6m3 0V4a2 2 0 0 1 2-2h4a2 2 0 0 1 2 2v2"></path>
                    </svg>
                    <span>Hapus Sesi Ini</span>
                </button>
            </div>
        </div>
    </div>
</div>

@push('scripts')
<script>
window.SessionRevoker = {
    csrfToken: '{{ csrf_token() }}',
    currentSessionId: '{{ $currentSessionId ?? session()->getId() }}',

    /**
     * Cabut 1 sesi dengan modal konfirmasi dan proteksi sesi aktif sendiri.
     */
    async revokeSingle(sessionId, userName = 'Pengguna', deviceInfo = 'Perangkat', isCurrent = false) {
        let confirmOptions = {
            title: 'Cabut Akses Sesi?',
            message: `Apakah Anda yakin ingin mencabut sesi untuk ${userName} (${deviceInfo})?\n\nPerangkat tersebut akan segera diputus dari sistem.`,
            isDanger: true,
            confirmText: 'Cabut Sesi',
            cancelText: 'Batal'
        };

        let confirmSelf = false;

        if (isCurrent || sessionId === this.currentSessionId) {
            confirmOptions = {
                title: 'Peringatan: Sesi Aktif Anda Sendiri',
                message: 'Sesi ini adalah sesi yang sedang Anda gunakan saat ini di perangkat ini.\n\nJika dicabut, Anda akan otomatis keluar (logout) dari sistem. Lanjutkan?',
                isDanger: true,
                confirmText: 'Keluar & Cabut Sesi',
                cancelText: 'Batal'
            };
            confirmSelf = true;
        }

        const confirmed = typeof window.modalConfirm === 'function'
            ? await window.modalConfirm(confirmOptions)
            : confirm(confirmOptions.message);

        if (!confirmed) {
            return;
        }

        try {
            const response = await fetch(`/admin/sessions/${sessionId}`, {
                method: 'DELETE',
                headers: {
                    'Content-Type': 'application/json',
                    'Accept': 'application/json',
                    'X-CSRF-TOKEN': this.csrfToken
                },
                body: JSON.stringify({ confirm_self: confirmSelf })
            });

            const data = await response.json();

            if (response.ok && data.success) {
                if (data.redirect) {
                    window.location.href = data.redirect;
                    return;
                }
                if (typeof window.showToast === 'function') {
                    window.showToast(data.message || 'Sesi berhasil dicabut.', 'success');
                }
                setTimeout(() => window.location.reload(), 600);
            } else {
                const errorMsg = data.message || 'Gagal mencabut sesi.';
                if (typeof window.modalAlert === 'function') {
                    await window.modalAlert({ title: 'Pemberitahuan', message: errorMsg, type: 'warning' });
                } else {
                    alert(errorMsg);
                }
            }
        } catch (err) {
            console.error(err);
            if (typeof window.showToast === 'function') {
                window.showToast('Terjadi kesalahan jaringan.', 'error');
            }
        }
    },

    /**
     * Cabut kumpulan sesi (Bulk Revoke) dengan pop-up konfirmasi dan proteksi sesi sendiri.
     */
    async revokeBatch(sessionIds = []) {
        if (!sessionIds.length) {
            if (typeof window.showToast === 'function') {
                window.showToast('Pilih minimal satu sesi untuk dicabut.', 'warning');
            }
            return;
        }

        const includesCurrent = sessionIds.includes(this.currentSessionId);
        let note = '';
        if (includesCurrent) {
            note = '\n\nCatatan: Sesi aktif Anda saat ini akan otomatis dilewati demi keamanan.';
        }

        const confirmed = typeof window.modalConfirm === 'function'
            ? await window.modalConfirm({
                title: 'Konfirmasi Cabut Banyak Sesi',
                message: `Apakah Anda yakin ingin mencabut ${sessionIds.length} sesi terpilih?${note}`,
                isDanger: true,
                confirmText: `Cabut ${sessionIds.length} Sesi`,
                cancelText: 'Batal'
            })
            : confirm(`Cabut ${sessionIds.length} sesi?`);

        if (!confirmed) {
            return;
        }

        try {
            const response = await fetch('/admin/sessions', {
                method: 'DELETE',
                headers: {
                    'Content-Type': 'application/json',
                    'Accept': 'application/json',
                    'X-CSRF-TOKEN': this.csrfToken
                },
                body: JSON.stringify({ session_ids: sessionIds })
            });

            const data = await response.json();

            if (response.ok && data.success) {
                if (data.redirect) {
                    window.location.href = data.redirect;
                    return;
                }
                if (typeof window.showToast === 'function') {
                    window.showToast(data.message || 'Sesi terpilih berhasil dicabut.', 'success');
                }
                setTimeout(() => window.location.reload(), 600);
            } else {
                const errorMsg = data.message || 'Gagal mencabut sesi terpilih.';
                if (typeof window.modalAlert === 'function') {
                    await window.modalAlert({ title: 'Pemberitahuan', message: errorMsg, type: 'warning' });
                } else {
                    alert(errorMsg);
                }
            }
        } catch (err) {
            console.error(err);
            if (typeof window.showToast === 'function') {
                window.showToast('Terjadi kesalahan jaringan.', 'error');
            }
        }
    }
};

/**
 * Logika Interaktif UI: Filter Rentang Tanggal
 */
function formatDateForInput(date) {
    const year = date.getFullYear();
    const month = String(date.getMonth() + 1).padStart(2, '0');
    const day = String(date.getDate()).padStart(2, '0');

    return `${year}-${month}-${day}`;
}

function toggleDateRangePicker() {
    const dropdown = document.getElementById('date-range-dropdown');
    if (!dropdown) {
        return;
    }

    const isHidden = dropdown.style.display === 'none' || dropdown.style.display === '';

    dropdown.style.display = isHidden ? 'block' : 'none';
}

function updateDateRangeLabel() {
    const startInput = document.getElementById('filter-start-date');
    const endInput = document.getElementById('filter-end-date');
    const label = document.getElementById('date-range-label');

    if (!startInput || !endInput || !label) {
        return;
    }

    const startDate = startInput.value;
    const endDate = endInput.value;

    if (startDate || endDate) {
        label.textContent = `${startDate || '...'} s/d ${endDate || '...'}`;
    } else {
        label.textContent = 'Pilih Rentang Tanggal';
    }
}

function setDatePreset(preset) {
    const startInput = document.getElementById('filter-start-date');
    const endInput = document.getElementById('filter-end-date');

    if (!startInput || !endInput) {
        return;
    }

    const today = new Date();
    const startDate = new Date(today);

    if (preset === '7days') {
        startDate.setDate(startDate.getDate() - 6);
    } else if (preset === '30days') {
        startDate.setDate(startDate.getDate() - 29);
    }

    startInput.value = formatDateForInput(startDate);
    endInput.value = formatDateForInput(today);

    updateDateRangeLabel();
}

function clearDatePreset() {
    const startInput = document.getElementById('filter-start-date');
    const endInput = document.getElementById('filter-end-date');

    if (!startInput || !endInput) {
        return;
    }

    startInput.value = '';
    endInput.value = '';

    updateDateRangeLabel();
}

document.addEventListener('DOMContentLoaded', () => {
    const startInput = document.getElementById('filter-start-date');
    const endInput = document.getElementById('filter-end-date');

    startInput?.addEventListener('change', updateDateRangeLabel);
    endInput?.addEventListener('change', updateDateRangeLabel);

    // Tutup panel tanggal saat klik di luar area atau tekan Escape.
    document.addEventListener('click', (event) => {
        const container = document.getElementById('date-range-container');
        const dropdown = document.getElementById('date-range-dropdown');

        if (container && dropdown && !container.contains(event.target)) {
            dropdown.style.display = 'none';
        }
    });

    document.addEventListener('keydown', (event) => {
        if (event.key === 'Escape') {
            const dropdown = document.getElementById('date-range-dropdown');
            if (dropdown) {
                dropdown.style.display = 'none';
            }
        }
    });
});

/**
 * Logika Interaktif UI: Select All, Checkbox, Drawer Detail Sesi
 */
function toggleSelectAll(masterCheckbox) {
    const checkboxes = document.querySelectorAll('.session-checkbox');
    checkboxes.forEach(cb => cb.checked = masterCheckbox.checked);
    updateBulkButtonState();
}

function updateBulkButtonState() {
    const checkboxes = document.querySelectorAll('.session-checkbox:checked');
    const bulkBtn = document.getElementById('bulk-revoke-btn');
    const bulkText = document.getElementById('bulk-btn-text');
    const selectAllCheckbox = document.getElementById('select-all-checkbox');
    const allCheckboxes = document.querySelectorAll('.session-checkbox');

    const count = checkboxes.length;
    bulkText.textContent = `Hapus Terpilih (${count})`;
    bulkBtn.disabled = (count === 0);

    if (selectAllCheckbox) {
        selectAllCheckbox.checked = (count === allCheckboxes.length && allCheckboxes.length > 0);
    }
}

function triggerBulkRevoke() {
    const checkboxes = document.querySelectorAll('.session-checkbox:checked');
    const ids = Array.from(checkboxes).map(cb => cb.value);
    if (ids.length) {
        window.SessionRevoker.revokeBatch(ids);
    }
}

let currentSelectedSession = null;
let detailRequestId = 0;

const sessionDetailUrlTemplate = '{{ route('admin.sessions.show', ['session' => '__SESSION__']) }}';

function setDetailLoading(isLoading) {
    const loadingEl = document.getElementById('detail-loading');
    const card = document.getElementById('detail-session-card');

    if (loadingEl) {
        loadingEl.style.display = isLoading ? 'inline' : 'none';
    }

    if (card) {
        card.setAttribute('aria-busy', isLoading ? 'true' : 'false');
    }
}

function openSessionDetail(sessionId) {
    const card = document.getElementById('detail-session-card');

    if (!card || !sessionId) {
        return;
    }

    const requestId = ++detailRequestId;

    card.style.display = 'block';
    setDetailLoading(true);
    switchDetailTab('info');

    fetch(sessionDetailUrlTemplate.replace('__SESSION__', encodeURIComponent(sessionId)), {
        headers: {
            'Accept': 'application/json'
        }
    })
        .then((response) => {
            if (!response.ok) {
                throw new Error('Gagal memuat detail sesi.');
            }

            return response.json();
        })
        .then((session) => {
            if (requestId !== detailRequestId) {
                return;
            }

            currentSelectedSession = session;
            populateSessionDetail(session);
        })
        .catch((error) => {
            if (requestId !== detailRequestId) {
                return;
            }

            closeSessionDetail();

            const message = error.message || 'Gagal memuat detail sesi.';

            if (typeof window.showToast === 'function') {
                window.showToast(message, 'error');
            } else {
                alert(message);
            }
        })
        .finally(() => {
            if (requestId === detailRequestId) {
                setDetailLoading(false);
            }
        });

    if (window.innerWidth < 1280) {
        card.scrollIntoView({ behavior: 'smooth' });
    }
}

function populateSessionDetail(session) {
    document.getElementById('detail-avatar').textContent = (session.name || 'G').charAt(0).toUpperCase();
    document.getElementById('detail-name').textContent = session.name || 'Tamu / Guest';
    document.getElementById('detail-email').textContent = session.email || '-';

    const statusContainer = document.getElementById('detail-status-badge');
    statusContainer.innerHTML = session.is_active
        ? '<span class="badge-mint text-[10px] py-0.5 px-2.5">Aktif</span>'
        : '<span class="inline-flex items-center gap-1.5 px-2 py-0.5 rounded-full text-[10px] font-medium bg-neutral-100 text-neutral-500 border border-neutral-300"><span class="w-1.5 h-1.5 rounded-full bg-neutral-400"></span>Kadaluarsa</span>';

    const roleEl = document.getElementById('detail-role');
    roleEl.textContent = session.role || 'Guest';
    roleEl.className = roleBadgeClass(session.role_slug);

    const accountStatusEl = document.getElementById('detail-account-status');
    accountStatusEl.textContent = session.role_slug === 'guest'
        ? 'Tamu (tanpa akun)'
        : (session.account_active ? 'Aktif' : 'Nonaktif');
    accountStatusEl.className = session.role_slug === 'guest' || !session.account_active
        ? 'text-neutral-500 font-medium'
        : 'text-emerald-700 font-medium';

    document.getElementById('detail-ip').textContent = session.ip || '-';
    document.getElementById('detail-location').textContent = session.location || '-';
    document.getElementById('detail-login-at').textContent = session.login_at || '-';
    document.getElementById('detail-last-active').textContent = session.last_active || '-';
    document.getElementById('detail-duration').textContent = session.duration || '0m';

    document.getElementById('detail-browser').textContent = session.browser || '-';
    document.getElementById('detail-platform').textContent = session.platform || '-';
    document.getElementById('detail-device-type').textContent = session.device_type || '-';
    document.getElementById('detail-device-summary').textContent = session.device_summary || '-';
    document.getElementById('detail-user-agent').textContent = session.user_agent || '-';

    document.getElementById('detail-session-id').textContent = session.id || '-';

    const lastPageEl = document.getElementById('detail-last-page');
    lastPageEl.textContent = session.last_page?.path || '-';
    lastPageEl.title = session.last_page?.path || '-';

    const activityStatusEl = document.getElementById('detail-activity-status');
    activityStatusEl.className = session.is_active
        ? 'inline-flex items-center gap-1.5 font-medium text-emerald-700'
        : 'inline-flex items-center gap-1.5 font-medium text-neutral-500';

    const statusDot = document.createElement('span');
    statusDot.className = session.is_active
        ? 'w-2 h-2 rounded-full bg-emerald-500'
        : 'w-2 h-2 rounded-full bg-neutral-400';

    activityStatusEl.replaceChildren(statusDot, document.createTextNode(session.is_active ? 'Aktif' : 'Kadaluarsa'));

    renderActivityHistory(session.activity);

    const revokeBtn = document.getElementById('detail-revoke-action-btn');
    revokeBtn.onclick = function() {
        window.SessionRevoker.revokeSingle(
            session.id,
            session.name,
            session.device_summary || `${session.browser} (${session.platform})`,
            session.is_current
        );
    };
}

function roleBadgeClass(roleSlug) {
    const baseClass = 'inline-flex items-center px-2 py-0.5 rounded-full text-[10px] font-medium border';

    if (roleSlug === 'superadmin') {
        return `${baseClass} bg-teal-50 text-teal-800 border-teal-300`;
    }

    if (roleSlug === 'creator') {
        return `${baseClass} bg-emerald-50 text-emerald-800 border-emerald-300`;
    }

    return `${baseClass} bg-neutral-100 text-neutral-700 border-neutral-300`;
}

function activityDotClass(type) {
    if (type === 'login' || type === 'active') {
        return 'bg-emerald-400';
    }

    if (type === 'activity') {
        return 'bg-teal-400';
    }

    return 'bg-neutral-400';
}

function renderActivityHistory(events) {
    const list = document.getElementById('detail-activity-list');
    const emptyState = document.getElementById('detail-activity-empty');

    if (!list || !emptyState) {
        return;
    }

    list.innerHTML = '';

    if (!Array.isArray(events) || events.length === 0) {
        emptyState.style.display = 'block';

        return;
    }

    emptyState.style.display = 'none';

    events.forEach((event) => {
        const item = document.createElement('li');
        item.className = 'ml-4 relative';

        const dot = document.createElement('span');
        dot.className = `absolute -left-[21px] top-1 w-2.5 h-2.5 rounded-full border border-black ${activityDotClass(event.type)}`;
        item.appendChild(dot);

        const row = document.createElement('div');
        row.className = 'flex items-start justify-between gap-2';

        const textWrapper = document.createElement('div');
        textWrapper.className = 'min-w-0';

        const title = document.createElement('div');
        title.className = 'font-medium text-black';
        title.textContent = event.title || 'Aktivitas';
        textWrapper.appendChild(title);

        if (event.description) {
            const description = document.createElement('div');
            description.className = 'text-[11px] text-neutral-500 font-light break-words';
            description.textContent = event.description;
            textWrapper.appendChild(description);
        }

        row.appendChild(textWrapper);

        if (event.at) {
            const time = document.createElement('span');
            time.className = 'font-mono text-[9px] text-neutral-500 whitespace-nowrap text-right leading-relaxed';
            time.textContent = event.at;
            time.title = event.at_human || event.at;
            row.appendChild(time);
        }

        item.appendChild(row);
        list.appendChild(item);
    });
}

function closeSessionDetail() {
    detailRequestId++;
    const card = document.getElementById('detail-session-card');
    card.style.display = 'none';
    currentSelectedSession = null;
    setDetailLoading(false);
}

function switchDetailTab(tabName) {
    const tabs = ['info', 'device', 'activity'];
    tabs.forEach(t => {
        const btn = document.getElementById(`tab-btn-${t}`);
        const content = document.getElementById(`tab-content-${t}`);
        if (t === tabName) {
            btn.className = 'pb-2 border-b-2 border-black text-black font-semibold cursor-pointer';
            content.style.display = 'block';
        } else {
            btn.className = 'pb-2 border-b-2 border-transparent text-neutral-500 hover:text-black transition cursor-pointer';
            content.style.display = 'none';
        }
    });
}

// Auto-open detail sesi pertama pada layar lebar.
document.addEventListener('DOMContentLoaded', () => {
    if (window.innerWidth < 1280) {
        return;
    }

    const firstSession = document.querySelector('.session-checkbox');

    if (firstSession) {
        openSessionDetail(firstSession.value);
    }
});
</script>
@endpush
@endsection
