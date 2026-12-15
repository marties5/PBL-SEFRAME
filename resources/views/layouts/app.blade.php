<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>@yield('title') - {{ config('app.name', 'SEFRAME') }}</title>
    @include('partials.styles')
</head>
<body class="bg-white dark:bg-[#0c0c0d] text-black dark:text-[#ededed] font-sans antialiased min-h-screen flex flex-col selection:bg-neutral-200 dark:selection:bg-neutral-800">
    @php
        $hideAppHeader = View::hasSection('hide_header');
        $isSuperadminLayout = ! $hideAppHeader && auth()->check() && auth()->user()->hasRole('superadmin');
        $isOverview = (!request()->routeIs('creator.frames.*') && !request()->routeIs('creator.payouts.*') && !request()->routeIs('frames.index') && (request()->routeIs('dashboard') || request()->routeIs('creator.dashboard') || request()->routeIs('admin.dashboard') || request()->routeIs('user.dashboard')));
        $isFramesIndex = request()->routeIs('creator.frames.index');
        $isFramesCreate = request()->routeIs('creator.frames.create', 'creator.frames.select-ratio');
        $isCreatorPayouts = request()->routeIs('creator.payouts.*');
        $isPublicCatalog = request()->routeIs('frames.index');
    @endphp
    @if (! $hideAppHeader)
    <!-- Top Bar Navigation (DESIGN.md: 48px height, hairline bottom border, structural neutral) -->
    <header class="sticky top-0 z-40 bg-white dark:bg-[#121214] border-b border-black dark:border-[#2e2e33] transition-colors duration-150">
        <div class="{{ $isSuperadminLayout ? 'w-full px-5 sm:px-6 lg:px-8' : 'max-w-7xl mx-auto px-5 sm:px-6 lg:px-8' }} h-[72px] md:h-14 flex items-center justify-between gap-3">
            <!-- Brand & Status -->
            <div class="flex items-center gap-4 lg:gap-6 shrink-0">
                <a href="{{ route('home') }}" class="flex items-center gap-3 text-black dark:text-white no-underline hover:opacity-80 transition shrink-0">
                    <!-- SEFRAME Split Aperture Mark -->
                    <svg class="w-7 h-7 md:w-5 md:h-5 shrink-0 text-black dark:text-white" viewBox="0 0 24 24" fill="none" xmlns="http://www.w3.org/2000/svg">
                        <path d="M3 5C3 3.89543 3.89543 3 5 3H11V21H5C3.89543 21 3 20.1046 3 19V5Z" stroke="currentColor" stroke-width="1.75"/>
                        <path d="M13 3H19C20.1046 3 21 3.89543 21 5V19C21 20.1046 20.1046 21 19 21H13V3Z" stroke="currentColor" stroke-width="1.75"/>
                        <circle cx="12" cy="12" r="3" fill="currentColor"/>
                        <circle cx="12" cy="12" r="1.2" fill="#3cd9b3"/>
                    </svg>
                    <span class="font-semibold tracking-tight text-xl md:text-base whitespace-nowrap">{{ config('app.name', 'SEFRAME') }}</span>
                </a>

                <div class="hidden md:flex items-center gap-2 pl-4 border-l border-neutral-300 dark:border-neutral-700">
                    <span class="w-2 h-2 rounded-full bg-[#3cd9b3] animate-pulse"></span>
                    <span class="font-mono text-[10px] tracking-wider uppercase text-neutral-500 dark:text-neutral-400 font-semibold">STUDIO VAULT ONLINE</span>
                </div>
            </div>

            <!-- Right Profile & Quick Actions -->
            <div class="flex items-center gap-2 sm:gap-3 shrink-0">
                <a href="{{ route('home') }}" class="hidden md:inline-flex items-center text-xs font-mono text-neutral-500 dark:text-neutral-400 hover:text-black dark:hover:text-white transition px-2">
                    &larr; Landing Page
                </a>

                <!-- Theme Toggle Button -->
                <x-theme-toggle />

                @auth
                    <!-- Desktop User Profile Pill -->
                    <div class="hidden md:flex items-center gap-2.5 pl-3 border-l border-neutral-200 dark:border-neutral-800">
                        @if (auth()->user()->avatar)
                            <img src="{{ auth()->user()->avatar }}" alt="{{ auth()->user()->name }}" referrerpolicy="no-referrer" class="w-8 h-8 rounded-full border border-black dark:border-neutral-700 object-cover">
                        @else
                            <div class="w-8 h-8 rounded-full border border-black dark:border-neutral-700 bg-white dark:bg-[#18181b] text-black dark:text-white flex items-center justify-center font-medium text-xs">
                                {{ strtoupper(substr(auth()->user()->name, 0, 1)) }}
                            </div>
                        @endif
                        <div class="flex flex-col">
                            <span class="text-xs font-medium text-black dark:text-white leading-tight">{{ auth()->user()->name }}</span>
                            <span class="text-[10px] font-mono text-neutral-500 dark:text-neutral-400 uppercase">{{ auth()->user()->roleSlug()->label() }}</span>
                        </div>
                        <x-badge variant="mint">
                            {{ auth()->user()->roleSlug()->label() }}
                        </x-badge>
                    </div>

                    <!-- Desktop Sign Out -->
                    <form method="POST" action="{{ route('logout') }}" class="hidden md:inline ml-1">
                        @csrf
                        <x-button variant="secondary" size="sm" type="submit">
                            Keluar
                        </x-button>
                    </form>
                @else
                    <div class="hidden md:flex items-center gap-2 pl-3 border-l border-neutral-200 dark:border-neutral-800">
                        <span class="inline-flex items-center gap-1.5 px-2.5 py-1 text-xs font-mono border border-black dark:border-neutral-700 bg-neutral-50 dark:bg-[#18181b] text-black dark:text-white shadow-[1px_1px_0px_#000] dark:shadow-[1px_1px_0px_#333]">
                            <span class="w-2 h-2 rounded-full bg-emerald-400 animate-pulse"></span>
                            TAMU BILIK (GUEST)
                        </span>
                        <x-button size="sm" href="{{ route('login') }}" class="text-xs">
                            Masuk
                        </x-button>
                    </div>
                @endauth

                <!-- Mobile Hamburger Toggle -->
                <button
                    type="button"
                    id="appMobileMenuBtn"
                    aria-controls="appMobileMenu"
                    aria-expanded="false"
                    aria-label="Buka menu navigasi"
                    class="md:hidden inline-flex items-center justify-center w-11 h-11 border border-black dark:border-[#2e2e33] bg-white dark:bg-[#18181b] text-black dark:text-white hover:bg-neutral-100 dark:hover:bg-neutral-800 transition cursor-pointer"
                >
                    <svg id="appHamburgerIcon" class="w-6 h-6" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round">
                        <line x1="3" y1="6" x2="21" y2="6" />
                        <line x1="3" y1="12" x2="21" y2="12" />
                        <line x1="3" y1="18" x2="21" y2="18" />
                    </svg>
                    <svg id="appCloseIcon" class="w-6 h-6 hidden" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round">
                        <line x1="18" y1="6" x2="6" y2="18" />
                        <line x1="6" y1="6" x2="18" y2="18" />
                    </svg>
                </button>
            </div>
        </div>

        @if (! $isSuperadminLayout)
        <!-- Desktop/Tablet Subnav / Nav Pills Bar (Khusus User, Creator, & Guest) -->
        <div class="hidden md:block bg-white dark:bg-[#121214] border-t border-neutral-200 dark:border-[#2e2e33] transition-colors duration-150">
            <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 flex items-center gap-2 overflow-x-auto text-xs py-2">

                @auth
                    <a href="{{ route('dashboard') }}" class="flex items-center gap-2 py-1.5 px-3.5 rounded-full transition {{ $isOverview ? 'bg-[#3c3c3c] text-white dark:bg-white dark:text-black font-medium' : 'text-neutral-600 dark:text-neutral-400 hover:text-black dark:hover:text-white hover:bg-neutral-100 dark:hover:bg-neutral-800' }}">
                        <svg class="w-3.5 h-3.5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                            <rect x="3" y="3" width="7" height="7"></rect>
                            <rect x="14" y="3" width="7" height="7"></rect>
                            <rect x="14" y="14" width="7" height="7"></rect>
                            <rect x="3" y="14" width="7" height="7"></rect>
                        </svg>
                        <span>{{ auth()->user()->hasRole('creator') ? 'Studio Desain' : (auth()->user()->hasRole('superadmin') ? 'Admin Panel' : 'Overview Bilik') }}</span>
                    </a>

                    @if (auth()->user()->hasRole('superadmin'))
                        <a href="{{ route('admin.users.index') }}" class="flex items-center gap-2 py-1.5 px-3.5 rounded-full transition {{ request()->routeIs('admin.users.*') ? 'bg-[#3c3c3c] text-white dark:bg-white dark:text-black font-medium' : 'text-neutral-600 dark:text-neutral-400 hover:text-black dark:hover:text-white hover:bg-neutral-100 dark:hover:bg-neutral-800' }}">
                            <svg class="w-3.5 h-3.5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                                <path d="M17 21v-2a4 4 0 0 0-4-4H5a4 4 0 0 0-4 4v2"></path>
                                <circle cx="9" cy="7" r="4"></circle>
                                <path d="M23 21v-2a4 4 0 0 0-3-3.87"></path>
                                <path d="M16 3.13a4 4 0 0 1 0 7.75"></path>
                            </svg>
                            <span>User Management</span>
                        </a>
                    @endif

                    @if (auth()->user()->hasRole('superadmin'))
                        <a href="{{ route('admin.sessions.index') }}" class="flex items-center gap-2 py-1.5 px-3.5 rounded-full transition {{ request()->routeIs('admin.sessions.*') ? 'bg-[#3c3c3c] text-white dark:bg-white dark:text-black font-medium' : 'text-neutral-600 dark:text-neutral-400 hover:text-black dark:hover:text-white hover:bg-neutral-100 dark:hover:bg-neutral-800' }}">
                            <svg class="w-3.5 h-3.5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                                <rect x="2" y="3" width="20" height="14" rx="2" ry="2"></rect>
                                <line x1="8" y1="21" x2="16" y2="21"></line>
                                <line x1="12" y1="17" x2="12" y2="21"></line>
                            </svg>
                            <span>Session Management</span>
                        </a>

                        <a href="{{ route('admin.logs.index') }}" class="flex items-center gap-2 py-1.5 px-3.5 rounded-full transition {{ request()->routeIs('admin.logs.*') ? 'bg-[#3c3c3c] text-white dark:bg-white dark:text-black font-medium' : 'text-neutral-600 dark:text-neutral-400 hover:text-black dark:hover:text-white hover:bg-neutral-100 dark:hover:bg-neutral-800' }}">
                            <svg class="w-3.5 h-3.5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                                <path d="M14 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V8z"></path>
                                <polyline points="14 2 14 8 20 8"></polyline>
                                <line x1="16" y1="13" x2="8" y2="13"></line>
                                <line x1="16" y1="17" x2="8" y2="17"></line>
                            </svg>
                            <span>Laravel Logs</span>
                        </a>
                    @endif
                @else
                    <a href="{{ route('home') }}" class="flex items-center gap-2 py-1.5 px-3.5 rounded-full text-neutral-600 dark:text-neutral-400 hover:text-black dark:hover:text-white hover:bg-neutral-100 dark:hover:bg-neutral-800 transition">
                        <svg class="w-3.5 h-3.5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                            <path d="M3 9l9-7 9 7v11a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2z"></path>
                            <polyline points="9 22 9 12 15 12 15 22"></polyline>
                        </svg>
                        <span>Beranda</span>
                    </a>
                @endauth

                <a href="{{ route('frames.index') }}" class="flex items-center gap-2 py-1.5 px-3.5 rounded-full transition {{ $isPublicCatalog ? 'bg-[#3c3c3c] text-white dark:bg-white dark:text-black font-medium' : 'text-neutral-600 dark:text-neutral-400 hover:text-black dark:hover:text-white hover:bg-neutral-100 dark:hover:bg-neutral-800' }}">
                    <svg class="w-3.5 h-3.5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                        <polygon points="12 2 15.09 8.26 22 9.27 17 14.14 18.18 21.02 12 17.77 5.82 21.02 7 14.14 2 9.27 8.91 8.26 12 2"></polygon>
                    </svg>
                    <span>Koleksi Frame</span>
                </a>

                @auth
                    <a href="{{ route('topup.index') }}" class="flex items-center gap-2 py-1.5 px-3.5 rounded-full transition {{ request()->routeIs('topup.*') ? 'bg-[#3c3c3c] text-white dark:bg-white dark:text-black font-medium' : 'text-neutral-600 dark:text-neutral-400 hover:text-black dark:hover:text-white hover:bg-neutral-100 dark:hover:bg-neutral-800' }}">
                        <svg class="w-3.5 h-3.5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                            <circle cx="12" cy="12" r="9"></circle>
                            <path d="M12 7v10M9.5 9.5h4a1.5 1.5 0 0 1 0 3h-3a1.5 1.5 0 0 0 0 3h4"></path>
                        </svg>
                        <span>Top Up Token</span>
                        <span class="font-mono text-[10px] opacity-80">{{ number_format(auth()->user()->walletOrCreate()->token_balance, 0, ',', '.') }}</span>
                    </a>
                @endauth

                @if (auth()->check() && auth()->user()->hasRole('superadmin'))
                    <a href="{{ route('admin.payments.settings') }}" class="flex items-center gap-2 py-1.5 px-3.5 rounded-full transition {{ request()->routeIs('admin.payments.*') ? 'bg-[#3c3c3c] text-white dark:bg-white dark:text-black font-medium' : 'text-neutral-600 dark:text-neutral-400 hover:text-black dark:hover:text-white hover:bg-neutral-100 dark:hover:bg-neutral-800' }}">
                        <svg class="w-3.5 h-3.5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                            <rect x="2" y="5" width="20" height="14" rx="2"></rect>
                            <line x1="2" y1="10" x2="22" y2="10"></line>
                        </svg>
                        <span>Pembayaran</span>
                    </a>
                @endif

                @if (auth()->check() && auth()->user()->hasRole('creator', 'superadmin'))
                    <a href="{{ route('creator.frames.index') }}" class="flex items-center gap-2 py-1.5 px-3.5 rounded-full transition {{ $isFramesIndex ? 'bg-[#3c3c3c] text-white dark:bg-white dark:text-black font-medium' : 'text-neutral-600 dark:text-neutral-400 hover:text-black dark:hover:text-white hover:bg-neutral-100 dark:hover:bg-neutral-800' }}">
                        <svg class="w-3.5 h-3.5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                            <polygon points="12 2 15.09 8.26 22 9.27 17 14.14 18.18 21.02 12 17.77 5.82 21.02 7 14.14 2 9.27 8.91 8.26 12 2"></polygon>
                        </svg>
                        <span>Katalog Frame</span>
                    </a>

                    <a href="{{ route('creator.frames.select-ratio') }}" class="flex items-center gap-2 py-1.5 px-3.5 rounded-full transition {{ $isFramesCreate ? 'bg-[#3c3c3c] text-white dark:bg-white dark:text-black font-medium' : 'text-neutral-600 dark:text-neutral-400 hover:text-black dark:hover:text-white hover:bg-neutral-100 dark:hover:bg-neutral-800' }}">
                        <svg class="w-3.5 h-3.5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                            <line x1="12" y1="5" x2="12" y2="19"></line>
                            <line x1="5" y1="12" x2="19" y2="12"></line>
                        </svg>
                        <span>Rancang Frame</span>
                    </a>

                    <a href="{{ route('creator.payouts.index') }}" class="flex items-center gap-2 py-1.5 px-3.5 rounded-full transition {{ $isCreatorPayouts ? 'bg-[#3c3c3c] text-white dark:bg-white dark:text-black font-medium' : 'text-neutral-600 dark:text-neutral-400 hover:text-black dark:hover:text-white hover:bg-neutral-100 dark:hover:bg-neutral-800' }}">
                        <svg class="w-3.5 h-3.5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                            <rect x="2" y="6" width="20" height="12" rx="2"></rect>
                            <circle cx="12" cy="12" r="2"></circle>
                            <path d="M6 12h.01M18 12h.01"></path>
                        </svg>
                        <span>Penukaran Token</span>
                    </a>
                @endif

                @if (auth()->check() && !auth()->user()->hasRole('creator', 'superadmin'))
                    <a href="#galeri-strip" class="flex items-center gap-2 py-1.5 px-3.5 rounded-full text-neutral-600 dark:text-neutral-400 hover:text-black dark:hover:text-white hover:bg-neutral-100 dark:hover:bg-neutral-800 transition">
                        <svg class="w-3.5 h-3.5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                            <rect x="3" y="3" width="18" height="18" rx="2" ry="2"></rect>
                            <circle cx="8.5" cy="8.5" r="1.5"></circle>
                            <polyline points="21 15 16 10 5 21"></polyline>
                        </svg>
                        <span>Galeri Strip</span>
                    </a>

                    <a href="#paket-kuota" class="flex items-center gap-2 py-1.5 px-3.5 rounded-full text-neutral-600 dark:text-neutral-400 hover:text-black dark:hover:text-white hover:bg-neutral-100 dark:hover:bg-neutral-800 transition">
                        <svg class="w-3.5 h-3.5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                            <circle cx="12" cy="12" r="10"></circle>
                            <polyline points="12 6 12 12 16 14"></polyline>
                        </svg>
                        <span>Paket Kuota</span>
                    </a>
                @endif
            </div>
        </div>
        @endif

        <!-- Mobile Hamburger Menu Drawer -->
        <div id="appMobileMenu" class="hidden md:hidden bg-white dark:bg-[#121214] border-t border-black dark:border-[#2e2e33] px-5 py-5 space-y-4 max-h-[82vh] overflow-y-auto shadow-lg">
            @auth
                <div class="flex items-center justify-between gap-3 pb-3.5 border-b border-neutral-200 dark:border-neutral-800">
                    <div class="flex items-center gap-3 min-w-0">
                        @if (auth()->user()->avatar)
                            <img src="{{ auth()->user()->avatar }}" alt="{{ auth()->user()->name }}" referrerpolicy="no-referrer" class="w-11 h-11 rounded-full border border-black dark:border-neutral-700 object-cover shrink-0">
                        @else
                            <div class="w-11 h-11 rounded-full border border-black dark:border-neutral-700 bg-white dark:bg-[#18181b] text-black dark:text-white flex items-center justify-center font-semibold text-sm shrink-0">
                                {{ strtoupper(substr(auth()->user()->name, 0, 1)) }}
                            </div>
                        @endif
                        <div class="min-w-0">
                            <div class="text-sm font-semibold text-black dark:text-white truncate">{{ auth()->user()->name }}</div>
                            <div class="text-xs font-mono text-neutral-500 dark:text-neutral-400 uppercase">{{ auth()->user()->roleSlug()->label() }}</div>
                        </div>
                    </div>
                    <x-badge variant="mint">{{ auth()->user()->roleSlug()->label() }}</x-badge>
                </div>
            @endauth

            <nav class="flex flex-col gap-1.5 text-sm font-medium">
                @auth
                    <a href="{{ route('dashboard') }}" class="app-mobile-link flex items-center gap-3 py-3.5 px-3.5 rounded-xl transition {{ $isOverview ? 'bg-[#3c3c3c] text-white dark:bg-white dark:text-black font-semibold' : 'text-neutral-800 dark:text-neutral-200 hover:bg-neutral-100 dark:hover:bg-neutral-800' }}">
                        <span>{{ auth()->user()->hasRole('creator') ? 'Studio Desain' : (auth()->user()->hasRole('superadmin') ? 'Admin Panel' : 'Overview Bilik') }}</span>
                    </a>

                    @if (auth()->user()->hasRole('superadmin'))
                        <a href="{{ route('admin.users.index') }}" class="app-mobile-link flex items-center gap-3 py-3.5 px-3.5 rounded-xl transition {{ request()->routeIs('admin.users.*') ? 'bg-[#3c3c3c] text-white dark:bg-white dark:text-black font-semibold' : 'text-neutral-800 dark:text-neutral-200 hover:bg-neutral-100 dark:hover:bg-neutral-800' }}">
                            <span>User Management</span>
                        </a>
                        <a href="{{ route('admin.sessions.index') }}" class="app-mobile-link flex items-center gap-3 py-3.5 px-3.5 rounded-xl transition {{ request()->routeIs('admin.sessions.*') ? 'bg-[#3c3c3c] text-white dark:bg-white dark:text-black font-semibold' : 'text-neutral-800 dark:text-neutral-200 hover:bg-neutral-100 dark:hover:bg-neutral-800' }}">
                            <span>Session Management</span>
                        </a>
                        <a href="{{ route('admin.logs.index') }}" class="app-mobile-link flex items-center gap-3 py-3.5 px-3.5 rounded-xl transition {{ request()->routeIs('admin.logs.*') ? 'bg-[#3c3c3c] text-white dark:bg-white dark:text-black font-semibold' : 'text-neutral-800 dark:text-neutral-200 hover:bg-neutral-100 dark:hover:bg-neutral-800' }}">
                            <span>Laravel Logs</span>
                        </a>
                        <a href="{{ route('admin.payments.settings') }}" class="app-mobile-link flex items-center gap-3 py-3.5 px-3.5 rounded-xl transition {{ request()->routeIs('admin.payments.*') ? 'bg-[#3c3c3c] text-white dark:bg-white dark:text-black font-semibold' : 'text-neutral-800 dark:text-neutral-200 hover:bg-neutral-100 dark:hover:bg-neutral-800' }}">
                            <span>Pembayaran</span>
                        </a>
                    @endif

                    <a href="{{ route('frames.index') }}" class="app-mobile-link flex items-center gap-3 py-3.5 px-3.5 rounded-xl transition {{ $isPublicCatalog ? 'bg-[#3c3c3c] text-white dark:bg-white dark:text-black font-semibold' : 'text-neutral-800 dark:text-neutral-200 hover:bg-neutral-100 dark:hover:bg-neutral-800' }}">
                        <span>Koleksi Frame</span>
                    </a>

                    <a href="{{ route('topup.index') }}" class="app-mobile-link flex items-center justify-between py-3.5 px-3.5 rounded-xl transition {{ request()->routeIs('topup.*') ? 'bg-[#3c3c3c] text-white dark:bg-white dark:text-black font-semibold' : 'text-neutral-800 dark:text-neutral-200 hover:bg-neutral-100 dark:hover:bg-neutral-800' }}">
                        <span>Top Up Token</span>
                        <span class="font-mono text-xs opacity-80">{{ number_format(auth()->user()->walletOrCreate()->token_balance, 0, ',', '.') }}</span>
                    </a>

                    @if (auth()->user()->hasRole('creator', 'superadmin'))
                        <a href="{{ route('creator.frames.index') }}" class="app-mobile-link flex items-center gap-3 py-3.5 px-3.5 rounded-xl transition {{ $isFramesIndex ? 'bg-[#3c3c3c] text-white dark:bg-white dark:text-black font-semibold' : 'text-neutral-800 dark:text-neutral-200 hover:bg-neutral-100 dark:hover:bg-neutral-800' }}">
                            <span>Katalog Frame</span>
                        </a>
                        <a href="{{ route('creator.frames.select-ratio') }}" class="app-mobile-link flex items-center gap-3 py-3.5 px-3.5 rounded-xl transition {{ $isFramesCreate ? 'bg-[#3c3c3c] text-white dark:bg-white dark:text-black font-semibold' : 'text-neutral-800 dark:text-neutral-200 hover:bg-neutral-100 dark:hover:bg-neutral-800' }}">
                            <span>Rancang Frame</span>
                        </a>
                        <a href="{{ route('creator.payouts.index') }}" class="app-mobile-link flex items-center gap-3 py-3.5 px-3.5 rounded-xl transition {{ $isCreatorPayouts ? 'bg-[#3c3c3c] text-white dark:bg-white dark:text-black font-semibold' : 'text-neutral-800 dark:text-neutral-200 hover:bg-neutral-100 dark:hover:bg-neutral-800' }}">
                            <span>Penukaran Token</span>
                        </a>
                    @else
                        <a href="#galeri-strip" class="app-mobile-link flex items-center gap-3 py-3.5 px-3.5 rounded-xl text-neutral-800 dark:text-neutral-200 hover:bg-neutral-100 dark:hover:bg-neutral-800 transition">
                            <span>Galeri Strip</span>
                        </a>
                        <a href="#paket-kuota" class="app-mobile-link flex items-center gap-3 py-3.5 px-3.5 rounded-xl text-neutral-800 dark:text-neutral-200 hover:bg-neutral-100 dark:hover:bg-neutral-800 transition">
                            <span>Paket Kuota</span>
                        </a>
                    @endif
                @else
                    <a href="{{ route('home') }}" class="app-mobile-link flex items-center gap-3 py-3.5 px-3.5 rounded-xl text-neutral-800 dark:text-neutral-200 hover:bg-neutral-100 dark:hover:bg-neutral-800 transition">
                        <span>Beranda</span>
                    </a>
                    <a href="{{ route('frames.index') }}" class="app-mobile-link flex items-center gap-3 py-3.5 px-3.5 rounded-xl transition {{ $isPublicCatalog ? 'bg-[#3c3c3c] text-white dark:bg-white dark:text-black font-semibold' : 'text-neutral-800 dark:text-neutral-200 hover:bg-neutral-100 dark:hover:bg-neutral-800' }}">
                        <span>Koleksi Frame</span>
                    </a>
                @endauth
            </nav>

            <div class="pt-3 border-t border-neutral-200 dark:border-neutral-800 flex flex-col gap-2.5">
                <a href="{{ route('home') }}" class="app-mobile-link text-center py-2.5 text-sm font-mono text-neutral-600 dark:text-neutral-400 hover:text-black dark:hover:text-white transition">
                    &larr; Landing Page
                </a>
                @auth
                    <form method="POST" action="{{ route('logout') }}" class="w-full">
                        @csrf
                        <x-button variant="secondary" type="submit" class="w-full justify-center py-3 text-sm">
                            Keluar
                        </x-button>
                    </form>
                @else
                    <x-button href="{{ route('login') }}" class="w-full justify-center py-3 text-sm">
                        Masuk
                    </x-button>
                @endauth
            </div>
        </div>
    </header>
    @endif

    @if ($isSuperadminLayout)
        <div class="flex grow w-full">
            <!-- Superadmin Desktop Sidebar -->
            <aside class="hidden md:flex md:flex-col w-64 shrink-0 bg-white dark:bg-[#121214] border-r border-black dark:border-[#2e2e33] sticky top-14 h-[calc(100vh-3.5rem)] overflow-y-auto px-4 py-6 gap-6">
                @php
                    $sidebarLinkClass = fn (bool $active): string => $active
                        ? 'flex items-center gap-2.5 px-3.5 py-2.5 rounded-lg text-xs font-medium bg-[#3c3c3c] text-white dark:bg-white dark:text-black transition whitespace-nowrap'
                        : 'flex items-center gap-2.5 px-3.5 py-2.5 rounded-lg text-xs font-medium text-neutral-600 dark:text-neutral-400 hover:text-black dark:hover:text-white hover:bg-neutral-100 dark:hover:bg-neutral-800 transition whitespace-nowrap';
                @endphp

                <div class="flex flex-col gap-1">
                    <span class="px-3.5 pb-1.5 font-mono text-[10px] uppercase tracking-wider text-neutral-400 dark:text-neutral-500 font-semibold">Utama &amp; Kontrol</span>

                    <a href="{{ route('dashboard') }}" class="{{ $sidebarLinkClass($isOverview) }}">
                        <svg class="w-4 h-4 shrink-0" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                            <rect x="3" y="3" width="7" height="7"></rect>
                            <rect x="14" y="3" width="7" height="7"></rect>
                            <rect x="14" y="14" width="7" height="7"></rect>
                            <rect x="3" y="14" width="7" height="7"></rect>
                        </svg>
                        <span>Admin Panel</span>
                    </a>

                    <a href="{{ route('admin.users.index') }}" class="{{ $sidebarLinkClass(request()->routeIs('admin.users.*')) }}">
                        <svg class="w-4 h-4 shrink-0" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                            <path d="M17 21v-2a4 4 0 0 0-4-4H5a4 4 0 0 0-4 4v2"></path>
                            <circle cx="9" cy="7" r="4"></circle>
                            <path d="M23 21v-2a4 4 0 0 0-3-3.87"></path>
                            <path d="M16 3.13a4 4 0 0 1 0 7.75"></path>
                        </svg>
                        <span>User Management</span>
                    </a>

                    <a href="{{ route('admin.sessions.index') }}" class="{{ $sidebarLinkClass(request()->routeIs('admin.sessions.*')) }}">
                        <svg class="w-4 h-4 shrink-0" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                            <rect x="2" y="3" width="20" height="14" rx="2" ry="2"></rect>
                            <line x1="8" y1="21" x2="16" y2="21"></line>
                            <line x1="12" y1="17" x2="12" y2="21"></line>
                        </svg>
                        <span>Session Management</span>
                    </a>

                    <a href="{{ route('admin.logs.index') }}" class="{{ $sidebarLinkClass(request()->routeIs('admin.logs.*')) }}">
                        <svg class="w-4 h-4 shrink-0" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                            <path d="M14 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V8z"></path>
                            <polyline points="14 2 14 8 20 8"></polyline>
                            <line x1="16" y1="13" x2="8" y2="13"></line>
                            <line x1="16" y1="17" x2="8" y2="17"></line>
                        </svg>
                        <span>Laravel Logs</span>
                    </a>
                </div>

                <div class="flex flex-col gap-1">
                    <span class="px-3.5 pb-1.5 font-mono text-[10px] uppercase tracking-wider text-neutral-400 dark:text-neutral-500 font-semibold">Keuangan &amp; Token</span>

                    <a href="{{ route('admin.payments.settings') }}" class="{{ $sidebarLinkClass(request()->routeIs('admin.payments.*')) }}">
                        <svg class="w-4 h-4 shrink-0" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                            <rect x="2" y="5" width="20" height="14" rx="2"></rect>
                            <line x1="2" y1="10" x2="22" y2="10"></line>
                        </svg>
                        <span>Pembayaran</span>
                    </a>

                    <a href="{{ route('topup.index') }}" class="{{ $sidebarLinkClass(request()->routeIs('topup.*')) }} justify-between">
                        <span class="flex items-center gap-2.5">
                            <svg class="w-4 h-4 shrink-0" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                                <circle cx="12" cy="12" r="9"></circle>
                                <path d="M12 7v10M9.5 9.5h4a1.5 1.5 0 0 1 0 3h-3a1.5 1.5 0 0 0 0 3h4"></path>
                            </svg>
                            <span>Top Up Token</span>
                        </span>
                        <span class="font-mono text-[10px] px-1.5 py-0.5 rounded bg-neutral-200/70 dark:bg-neutral-800 text-neutral-700 dark:text-neutral-300 {{ request()->routeIs('topup.*') ? 'bg-white/20 text-white dark:bg-black/15 dark:text-black' : '' }}">
                            {{ number_format(auth()->user()->walletOrCreate()->token_balance, 0, ',', '.') }}
                        </span>
                    </a>

                    <a href="{{ route('creator.payouts.index') }}" class="{{ $sidebarLinkClass($isCreatorPayouts) }}">
                        <svg class="w-4 h-4 shrink-0" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                            <rect x="2" y="6" width="20" height="12" rx="2"></rect>
                            <circle cx="12" cy="12" r="2"></circle>
                            <path d="M6 12h.01M18 12h.01"></path>
                        </svg>
                        <span>Penukaran Token</span>
                    </a>
                </div>

                <div class="flex flex-col gap-1">
                    <span class="px-3.5 pb-1.5 font-mono text-[10px] uppercase tracking-wider text-neutral-400 dark:text-neutral-500 font-semibold">Katalog &amp; Frame</span>

                    <a href="{{ route('frames.index') }}" class="{{ $sidebarLinkClass($isPublicCatalog) }}">
                        <svg class="w-4 h-4 shrink-0" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                            <polygon points="12 2 15.09 8.26 22 9.27 17 14.14 18.18 21.02 12 17.77 5.82 21.02 7 14.14 2 9.27 8.91 8.26 12 2"></polygon>
                        </svg>
                        <span>Koleksi Frame</span>
                    </a>

                    <a href="{{ route('creator.frames.index') }}" class="{{ $sidebarLinkClass($isFramesIndex) }}">
                        <svg class="w-4 h-4 shrink-0" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                            <rect x="3" y="3" width="18" height="18" rx="2" ry="2"></rect>
                            <circle cx="8.5" cy="8.5" r="1.5"></circle>
                            <polyline points="21 15 16 10 5 21"></polyline>
                        </svg>
                        <span>Katalog Frame</span>
                    </a>

                    <a href="{{ route('creator.frames.select-ratio') }}" class="{{ $sidebarLinkClass($isFramesCreate) }}">
                        <svg class="w-4 h-4 shrink-0" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                            <line x1="12" y1="5" x2="12" y2="19"></line>
                            <line x1="5" y1="12" x2="19" y2="12"></line>
                        </svg>
                        <span>Rancang Frame</span>
                    </a>
                </div>
            </aside>

            <!-- Main Content Area (Superadmin) -->
            <main class="flex-1 min-w-0 px-4 sm:px-6 lg:px-8 py-8 sm:py-10">
                <div class="max-w-7xl mx-auto w-full">
                    @yield('content')
                </div>
            </main>
        </div>
    @else
        <!-- Main Dashboard Container (DESIGN.md: Spacing & Layout) -->
        <main class="max-w-7xl mx-auto w-full px-4 sm:px-6 lg:px-8 {{ $hideAppHeader ? 'py-4 sm:py-6' : 'py-8 sm:py-10' }} grow">
            @yield('content')
        </main>
    @endif

    <!-- Dashboard Footer (DESIGN.md: padding 52px 20px 48px, white canvas, ink-muted) -->
    <footer class="bg-white dark:bg-[#0c0c0d] border-t border-black dark:border-[#2e2e33] py-8 mt-auto transition-colors duration-150">
        <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 flex flex-col sm:flex-row justify-between items-center gap-4 text-xs font-mono text-neutral-500 dark:text-neutral-400">
            <div class="flex items-center gap-2">
                <span class="w-2 h-2 rounded-full bg-[#3cd9b3]"></span>
                <span>SEFRAME BILIK PHOTOBOOTH </span>
            </div>
            
        </div>
    </footer>

    @include('partials.dialogs')
    @if (! $hideAppHeader)
    <script>
        (function () {
            const btn = document.getElementById('appMobileMenuBtn');
            const menu = document.getElementById('appMobileMenu');
            const openIcon = document.getElementById('appHamburgerIcon');
            const closeIcon = document.getElementById('appCloseIcon');
            if (!btn || !menu) return;

            function setMenu(open) {
                menu.classList.toggle('hidden', !open);
                btn.setAttribute('aria-expanded', open ? 'true' : 'false');
                if (openIcon) openIcon.classList.toggle('hidden', open);
                if (closeIcon) closeIcon.classList.toggle('hidden', !open);
            }

            btn.addEventListener('click', () => {
                setMenu(menu.classList.contains('hidden'));
            });

            menu.querySelectorAll('.app-mobile-link').forEach((link) => {
                link.addEventListener('click', () => setMenu(false));
            });

            document.addEventListener('keydown', (e) => {
                if (e.key === 'Escape') setMenu(false);
            });
        })();
    </script>
    @endif
    @stack('scripts')
</body>
</html>