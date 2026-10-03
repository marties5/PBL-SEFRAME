<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>@yield('title') - {{ config('app.name', 'SEFRAME') }}</title>
    @include('partials.styles')
</head>
<body class="bg-[#fafafa] text-black font-sans antialiased min-h-screen flex flex-col selection:bg-neutral-200">
    <!-- Top Bar Navigation -->
    <header class="sticky top-0 z-40 bg-white border-b border-black">
        <div class="max-w-7xl mx-auto px-6 h-14 flex items-center justify-between">
            <!-- Brand & Status -->
            <div class="flex items-center gap-6">
                <a href="{{ route('home') }}" class="flex items-center gap-2.5 text-black no-underline hover:opacity-85 transition">
                    <!-- SEFRAME Split Aperture Mark -->
                    <svg class="w-5 h-5 flex-shrink-0" viewBox="0 0 24 24" fill="none" xmlns="http://www.w3.org/2000/svg">
                        <path d="M3 5C3 3.89543 3.89543 3 5 3H11V21H5C3.89543 21 3 20.1046 3 19V5Z" stroke="#000000" stroke-width="1.75"/>
                        <path d="M13 3H19C20.1046 3 21 3.89543 21 5V19C21 20.1046 20.1046 21 19 21H13V3Z" stroke="#000000" stroke-width="1.75"/>
                        <circle cx="12" cy="12" r="3" fill="#000000"/>
                        <circle cx="12" cy="12" r="1.2" fill="#3cd9b3"/>
                    </svg>
                    <span class="font-semibold tracking-tight text-base">{{ config('app.name', 'SEFRAME') }}</span>
                </a>

                <div class="hidden sm:flex items-center gap-2 pl-4 border-l border-neutral-300">
                    <span class="w-2 h-2 rounded-full bg-[#3cd9b3] animate-pulse"></span>
                    <span class="font-mono text-[10px] tracking-wider uppercase text-neutral-500 font-semibold">STUDIO VAULT ONLINE</span>
                </div>
            </div>

            <!-- Right Profile & Quick Actions -->
            <div class="flex items-center gap-3">
                <a href="{{ route('home') }}" class="hidden md:inline-flex items-center text-xs font-mono text-neutral-600 hover:text-black transition px-2">
                    &larr; Lihat Landing Page
                </a>

                <!-- User Profile Pill -->
                <div class="flex items-center gap-2.5 pl-3 border-l border-neutral-300">
                    <div class="w-8 h-8 rounded-full border border-black bg-white flex items-center justify-center font-bold text-xs">
                        {{ strtoupper(substr(auth()->user()->name, 0, 1)) }}
                    </div>
                    <div class="hidden sm:flex flex-col">
                        <span class="text-xs font-medium text-black leading-tight">{{ auth()->user()->name }}</span>
                        <span class="text-[10px] font-mono text-neutral-500 uppercase">{{ auth()->user()->roleSlug()->label() }}</span>
                    </div>
                    <span class="badge-mint text-[11px] py-0.5 px-2">
                        {{ auth()->user()->roleSlug()->label() }}
                    </span>
                </div>

                <!-- Sign Out -->
                <form method="POST" action="{{ route('logout') }}" class="inline ml-1">
                    @csrf
                    <button type="submit" class="btn-secondary h-8 px-3.5 text-xs bg-white hover:bg-black hover:text-white transition">
                        Keluar
                    </button>
                </form>
            </div>
        </div>

        <!-- Subnav / Tab bar -->
        <div class="bg-white border-t border-neutral-200">
            <div class="max-w-7xl mx-auto px-6 flex items-center gap-6 overflow-x-auto text-xs font-medium py-2.5">
                <a href="{{ route('dashboard') }}" class="flex items-center gap-2 py-1 text-black font-semibold border-b-2 border-black">
                    <svg class="w-3.5 h-3.5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                        <rect x="3" y="3" width="7" height="7"></rect>
                        <rect x="14" y="3" width="7" height="7"></rect>
                        <rect x="14" y="14" width="7" height="7"></rect>
                        <rect x="3" y="14" width="7" height="7"></rect>
                    </svg>
                    <span>Overview &amp; Bilik Foto</span>
                </a>
                <a href="#galeri-strip" class="flex items-center gap-2 py-1 text-neutral-500 hover:text-black transition">
                    <svg class="w-3.5 h-3.5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                        <rect x="3" y="3" width="18" height="18" rx="2" ry="2"></rect>
                        <circle cx="8.5" cy="8.5" r="1.5"></circle>
                        <polyline points="21 15 16 10 5 21"></polyline>
                    </svg>
                    <span>Galeri Strip</span>
                </a>
                <a href="#templat-tersedia" class="flex items-center gap-2 py-1 text-neutral-500 hover:text-black transition">
                    <svg class="w-3.5 h-3.5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                        <polygon points="12 2 15.09 8.26 22 9.27 17 14.14 18.18 21.02 12 17.77 5.82 21.02 7 14.14 2 9.27 8.91 8.26 12 2"></polygon>
                    </svg>
                    <span>Koleksi Templat</span>
                </a>
                <a href="#paket-kuota" class="flex items-center gap-2 py-1 text-neutral-500 hover:text-black transition">
                    <svg class="w-3.5 h-3.5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                        <circle cx="12" cy="12" r="10"></circle>
                        <polyline points="12 6 12 12 16 14"></polyline>
                    </svg>
                    <span>Kuota &amp; Paket</span>
                </a>
            </div>
        </div>
    </header>

    <!-- Main Dashboard Container -->
    <main class="max-w-7xl mx-auto w-full px-6 py-8 md:py-10 flex-grow">
        @yield('content')
    </main>

    <!-- Dashboard Footer -->
    <footer class="bg-white border-t border-black py-6 mt-auto">
        <div class="max-w-7xl mx-auto px-6 flex flex-col sm:flex-row justify-between items-center gap-4 text-xs font-mono text-neutral-500">
            <div class="flex items-center gap-2">
                <span class="w-2 h-2 rounded-full bg-[#3cd9b3]"></span>
                <span>SEFRAME BILIK PHOTOBOOTH &bull; PEER-TO-PEER ENCRYPTED</span>
            </div>
            <div class="flex items-center gap-4">
                <span>CLIENT-SIDE RENDER ONLY</span>
                <span>&bull;</span>
                <span>ZERO CLOUD STORAGE EXPOSURE</span>
            </div>
        </div>
    </footer>
</body>
</html>