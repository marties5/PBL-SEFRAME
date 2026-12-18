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
    <header class="sticky top-0 z-50 h-[72px] md:h-12 bg-white dark:bg-[#121214] border-b border-black dark:border-[#2e2e33] flex items-center justify-between gap-3 px-5 sm:px-6 lg:px-8 transition-colors duration-150">
        <a href="{{ route('home') }}" class="flex items-center gap-3 shrink-0 text-black dark:text-white no-underline hover:opacity-85 transition">
            <!-- Professional SEFRAME Split-Frame Aperture Mark -->
            <svg class="w-7 h-7 md:w-5 md:h-5 shrink-0 text-black dark:text-white" viewBox="0 0 24 24" fill="none" xmlns="http://www.w3.org/2000/svg">
                <!-- Left frame -->
                <path d="M3 5C3 3.89543 3.89543 3 5 3H11V21H5C3.89543 21 3 20.1046 3 19V5Z" stroke="currentColor" stroke-width="1.75"/>
                <!-- Right frame -->
                <path d="M13 3H19C20.1046 3 21 3.89543 21 5V19C21 20.1046 20.1046 21 19 21H13V3Z" stroke="currentColor" stroke-width="1.75"/>
                <!-- Connected aperture flash dot -->
                <circle cx="12" cy="12" r="3" fill="currentColor"/>
                <circle cx="12" cy="12" r="1.2" fill="#3cd9b3"/>
            </svg>
            <span class="font-semibold tracking-tight text-xl md:text-base whitespace-nowrap">{{ config('app.name', 'SEFRAME') }}</span>
        </a>

        @if(request()->routeIs('home'))
            <nav class="hidden md:flex items-center gap-5 lg:gap-7">
                <a href="#cara-kerja" class="text-xs uppercase tracking-wider text-neutral-600 dark:text-neutral-400 hover:text-black dark:hover:text-white transition">Cara Kerja</a>
                <a href="#frame" class="text-xs uppercase tracking-wider text-neutral-600 dark:text-neutral-400 hover:text-black dark:hover:text-white transition">Frame</a>
                <a href="#fitur" class="text-xs uppercase tracking-wider text-neutral-600 dark:text-neutral-400 hover:text-black dark:hover:text-white transition">Fitur</a>
                <a href="#faq" class="text-xs uppercase tracking-wider text-neutral-600 dark:text-neutral-400 hover:text-black dark:hover:text-white transition">FAQ</a>
            </nav>
        @endif

        <div class="flex items-center gap-2 sm:gap-3 shrink-0">
            <x-theme-toggle />

            @auth
                <x-button size="sm" href="{{ route('dashboard') }}" class="hidden sm:inline-flex gap-1.5">
                    <span class="w-1.5 h-1.5 rounded-full bg-[#3cd9b3]"></span>
                    <span>Mulai Sesi Foto</span>
                </x-button>
                <form method="POST" action="{{ route('logout') }}" class="hidden sm:inline">
                    @csrf
                    <x-button variant="secondary" size="sm" type="submit">Keluar</x-button>
                </form>
            @else
                <a href="{{ route('login') }}" class="{{ request()->routeIs('home') ? 'hidden lg:inline-flex' : 'hidden md:inline-flex' }} items-center text-xs uppercase tracking-wider text-neutral-700 dark:text-neutral-300 hover:text-black dark:hover:text-white transition px-2">Masuk</a>
                <x-button size="sm" href="{{ route('register') }}" class="whitespace-nowrap gap-1.5">
                    <span class="w-1.5 h-1.5 rounded-full bg-[#3cd9b3]"></span>
                    <span>Mulai Sesi Foto</span>
                </x-button>
            @endauth

            <!-- Mobile Hamburger Toggle -->
            <button
                type="button"
                id="guestMobileMenuBtn"
                aria-controls="guestMobileMenu"
                aria-expanded="false"
                aria-label="Buka menu navigasi"
                class="md:hidden inline-flex items-center justify-center w-11 h-11 border border-black dark:border-[#2e2e33] bg-white dark:bg-[#18181b] text-black dark:text-white hover:bg-neutral-100 dark:hover:bg-neutral-800 transition cursor-pointer"
            >
                <svg id="guestHamburgerIcon" class="w-6 h-6" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round">
                    <line x1="3" y1="6" x2="21" y2="6" />
                    <line x1="3" y1="12" x2="21" y2="12" />
                    <line x1="3" y1="18" x2="21" y2="18" />
                </svg>
                <svg id="guestCloseIcon" class="w-6 h-6 hidden" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round">
                    <line x1="18" y1="6" x2="6" y2="18" />
                    <line x1="6" y1="6" x2="18" y2="18" />
                </svg>
            </button>
        </div>
    </header>

    <!-- Mobile Dropdown Menu Drawer -->
    <div id="guestMobileMenu" class="hidden md:hidden fixed inset-x-0 top-[72px] z-40 bg-white dark:bg-[#121214] border-b border-black dark:border-[#2e2e33] shadow-lg px-5 py-5 space-y-4">
        @if(request()->routeIs('home'))
            <nav class="flex flex-col divide-y divide-neutral-200 dark:divide-neutral-800">
                <a href="#cara-kerja" class="guest-mobile-link py-3.5 text-sm uppercase tracking-wider font-semibold text-neutral-800 dark:text-neutral-200 hover:text-black dark:hover:text-white transition">Cara Kerja</a>
                <a href="#frame" class="guest-mobile-link py-3.5 text-sm uppercase tracking-wider font-semibold text-neutral-800 dark:text-neutral-200 hover:text-black dark:hover:text-white transition">Frame</a>
                <a href="#fitur" class="guest-mobile-link py-3.5 text-sm uppercase tracking-wider font-semibold text-neutral-800 dark:text-neutral-200 hover:text-black dark:hover:text-white transition">Fitur</a>
                <a href="#faq" class="guest-mobile-link py-3.5 text-sm uppercase tracking-wider font-semibold text-neutral-800 dark:text-neutral-200 hover:text-black dark:hover:text-white transition">FAQ</a>
            </nav>
        @endif

        <div class="pt-3 border-t border-neutral-200 dark:border-neutral-800 flex flex-col gap-2.5">
            @auth
                <x-button href="{{ route('dashboard') }}" class="w-full justify-center py-3 text-sm">Mulai Sesi Foto &rarr;</x-button>
                <form method="POST" action="{{ route('logout') }}" class="w-full">
                    @csrf
                    <x-button variant="secondary" type="submit" class="w-full justify-center py-3 text-sm">Keluar</x-button>
                </form>
            @else
                <x-button href="{{ route('register') }}" class="w-full justify-center py-3 text-sm">Mulai Sesi Foto Sekarang &rarr;</x-button>
                <x-button variant="secondary" href="{{ route('login') }}" class="w-full justify-center py-3 text-sm">Masuk Akun</x-button>
            @endauth
        </div>
    </div>

    <main>
        @yield('content')
    </main>

    @include('partials.dialogs')

    <script>
        (function () {
            const btn = document.getElementById('guestMobileMenuBtn');
            const menu = document.getElementById('guestMobileMenu');
            const openIcon = document.getElementById('guestHamburgerIcon');
            const closeIcon = document.getElementById('guestCloseIcon');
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

            menu.querySelectorAll('.guest-mobile-link').forEach((link) => {
                link.addEventListener('click', () => setMenu(false));
            });

            document.addEventListener('keydown', (e) => {
                if (e.key === 'Escape') setMenu(false);
            });
        })();
    </script>
</body>
</html>