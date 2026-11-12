<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>@yield('title', 'SEFRAME - Photobooth Online Bareng, Beda Kota Tetap Satu Frame')</title>
    <meta name="description" content="@yield('meta_description', 'Foto bareng pasangan, keluarga, dan sahabat secara real-time walau beda lokasi. Pilih frame, jepret serentak, unduh hasilnya. Gratis dicoba.')">
    @include('partials.styles')
</head>
<body class="bg-white dark:bg-[#0c0c0d] text-black dark:text-[#ededed] font-sans antialiased selection:bg-neutral-200 dark:selection:bg-neutral-800 transition-colors duration-150">
    <header class="sticky top-0 z-50 h-12 bg-white dark:bg-[#121214] border-b border-black dark:border-[#2e2e33] flex items-center justify-between px-6 transition-colors duration-150">
        <a href="{{ route('home') }}" class="flex items-center gap-2.5 text-black dark:text-white no-underline hover:opacity-85 transition">
            <!-- Professional SEFRAME Split-Frame Aperture Mark -->
            <svg class="w-5 h-5 flex-shrink-0 text-black dark:text-white" viewBox="0 0 24 24" fill="none" xmlns="http://www.w3.org/2000/svg">
                <!-- Left frame -->
                <path d="M3 5C3 3.89543 3.89543 3 5 3H11V21H5C3.89543 21 3 20.1046 3 19V5Z" stroke="currentColor" stroke-width="1.75"/>
                <!-- Right frame -->
                <path d="M13 3H19C20.1046 3 21 3.89543 21 5V19C21 20.1046 20.1046 21 19 21H13V3Z" stroke="currentColor" stroke-width="1.75"/>
                <!-- Connected aperture flash dot -->
                <circle cx="12" cy="12" r="3" fill="currentColor"/>
                <circle cx="12" cy="12" r="1.2" fill="#3cd9b3"/>
            </svg>
            <span class="font-semibold tracking-tight text-base">{{ config('app.name', 'SEFRAME') }}</span>
        </a>

        @if(request()->routeIs('home'))
            <nav class="hidden md:flex items-center gap-7">
                <a href="#cara-kerja" class="text-xs uppercase tracking-wider text-neutral-600 dark:text-neutral-400 hover:text-black dark:hover:text-white transition">Cara Kerja</a>
                <a href="#frame" class="text-xs uppercase tracking-wider text-neutral-600 dark:text-neutral-400 hover:text-black dark:hover:text-white transition">Frame</a>
                <a href="#fitur" class="text-xs uppercase tracking-wider text-neutral-600 dark:text-neutral-400 hover:text-black dark:hover:text-white transition">Fitur</a>
                <a href="#harga" class="text-xs uppercase tracking-wider text-neutral-600 dark:text-neutral-400 hover:text-black dark:hover:text-white transition">Harga</a>
                <a href="#faq" class="text-xs uppercase tracking-wider text-neutral-600 dark:text-neutral-400 hover:text-black dark:hover:text-white transition">FAQ</a>
            </nav>
        @endif

        <div class="flex items-center gap-3">
            <x-theme-toggle />

            @auth
                <x-button size="sm" href="{{ route('dashboard') }}">Dashboard</x-button>
                <form method="POST" action="{{ route('logout') }}" class="inline">
                    @csrf
                    <x-button variant="secondary" size="sm" type="submit">Keluar</x-button>
                </form>
            @else
                <a href="{{ route('creator.register') }}" class="hidden sm:inline-flex items-center gap-1.5 text-xs uppercase tracking-wider text-black dark:text-white font-mono font-medium hover:text-teal-700 dark:hover:text-[#3cd9b3] transition px-2">
                    <span class="w-1.5 h-1.5 rounded-full bg-[#3cd9b3]"></span>
                    Jadi Creator
                </a>
                <a href="{{ route('login') }}" class="text-xs uppercase tracking-wider text-neutral-700 dark:text-neutral-300 hover:text-black dark:hover:text-white transition px-2">Masuk</a>
                <x-button size="sm" href="{{ route('register') }}">Daftar Gratis</x-button>
            @endauth
        </div>
    </header>

    <main>
        @yield('content')
    </main>

    @include('partials.dialogs')
</body>
</html>