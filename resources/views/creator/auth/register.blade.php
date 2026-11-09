@extends('layouts.guest')
@section('title', 'Daftar Sebagai Creator - SEFRAME')

@section('content')
<div class="min-h-[calc(100vh-48px)] py-10 sm:py-14 px-4 sm:px-6 lg:px-8 flex items-center justify-center bg-white dark:bg-[#0c0c0d] relative overflow-hidden border-b border-black dark:border-[#2e2e33]">
    <!-- Ambient Pastel Wash -->
    <div class="absolute inset-0 pointer-events-none opacity-60 dark:opacity-20 blur-3xl bg-[radial-gradient(ellipse_at_20%_20%,#ffedbe_0%,#cdffea_35%,#e7d4ff_70%,transparent_90%)]"></div>

    <div class="max-w-6xl w-full mx-auto relative z-10 grid grid-cols-1 lg:grid-cols-12 gap-8 lg:gap-14 items-center">
        <!-- ==================================================================
             LEFT COLUMN: Value Proposition & Studio Showcase
             ================================================================== -->
        <div class="lg:col-span-6 flex flex-col justify-between space-y-6">
            <div>
              

                <!-- Anytype Headline -->
                <h1 class="font-sans font-light text-3xl sm:text-4xl lg:text-[44px] text-black dark:text-white tracking-[-0.03em] leading-[1.08] mb-3">
                    Daftar Sebagai Creator
                    <span class="block font-serif italic text-2xl sm:text-3xl lg:text-[38px] text-neutral-800 dark:text-neutral-200 mt-1">
                        Rancang bingkai &amp; raih royalti.
                    </span>
                </h1>

                <p class="font-sans font-light text-neutral-600 dark:text-neutral-400 text-sm sm:text-base leading-relaxed max-w-xl">
                    Rancang templat bingkai fotomu, publikasikan ke katalog publik, dan tentukan harga poin token untuk setiap sesi pengguna.
                </p>
            </div>

            <!-- Visual Showcase Card -->
            <div class="border border-black dark:border-[#2e2e33] bg-neutral-50 dark:bg-[#141416] p-4 sm:p-5 relative overflow-hidden shadow-[4px_4px_0px_#000000] dark:shadow-[4px_4px_0px_#2e2e33]">
                <!-- Header inside mockup -->
                <div class="flex items-center justify-between pb-3 mb-3 border-b border-neutral-200 dark:border-neutral-800">
                    <div class="flex items-center gap-2">
                        <span class="w-2.5 h-2.5 bg-black dark:bg-white inline-block"></span>
                        <span class="font-mono text-[11px] font-semibold text-black dark:text-white tracking-wider uppercase">KATALOG FRAME PREVIEW</span>
                    </div>
                    <span class="text-[10px] font-mono px-2 py-0.5 bg-emerald-100 dark:bg-emerald-900/60 text-emerald-800 dark:text-emerald-300 rounded-full font-medium">
                        +1 TOKEN / SESI
                    </span>
                </div>

                <!-- Mini Frame Mockup Content -->
                <div class="grid grid-cols-3 gap-2.5 bg-white dark:bg-[#18181b] p-3 border border-neutral-300 dark:border-neutral-700">
                    <div class="aspect-[3/4] bg-neutral-100 dark:bg-neutral-800 border border-dashed border-neutral-300 dark:border-neutral-700 flex flex-col items-center justify-center p-1 text-center">
                        <svg class="w-5 h-5 text-neutral-400 mb-1" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.5">
                            <rect x="3" y="3" width="18" height="18" rx="2"/>
                            <circle cx="8.5" cy="8.5" r="1.5"/>
                            <polyline points="21 15 16 10 5 21"/>
                        </svg>
                        <span class="text-[9px] font-mono text-neutral-500">Pose 1</span>
                    </div>
                    <div class="aspect-[3/4] bg-neutral-100 dark:bg-neutral-800 border border-dashed border-neutral-300 dark:border-neutral-700 flex flex-col items-center justify-center p-1 text-center">
                        <svg class="w-5 h-5 text-neutral-400 mb-1" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.5">
                            <rect x="3" y="3" width="18" height="18" rx="2"/>
                            <circle cx="8.5" cy="8.5" r="1.5"/>
                            <polyline points="21 15 16 10 5 21"/>
                        </svg>
                        <span class="text-[9px] font-mono text-neutral-500">Pose 2</span>
                    </div>
                    <div class="aspect-[3/4] bg-neutral-100 dark:bg-neutral-800 border border-dashed border-neutral-300 dark:border-neutral-700 flex flex-col items-center justify-center p-1 text-center">
                        <svg class="w-5 h-5 text-neutral-400 mb-1" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.5">
                            <rect x="3" y="3" width="18" height="18" rx="2"/>
                            <circle cx="8.5" cy="8.5" r="1.5"/>
                            <polyline points="21 15 16 10 5 21"/>
                        </svg>
                        <span class="text-[9px] font-mono text-neutral-500">Pose 3</span>
                    </div>
                </div>

                <div class="mt-2.5 flex items-center justify-between text-[11px] font-mono text-neutral-500 dark:text-neutral-400">
                    <span>Format: PNG Transparan (9:16 / 4:3 / Strip)</span>
                    <span class="text-black dark:text-white font-medium">Royalti 100% Milikmu</span>
                </div>
            </div>

            <!-- Creator Feature Highlights Grid -->
            <div class="grid grid-cols-1 sm:grid-cols-3 gap-3 text-xs">
                <div class="p-3.5 border border-black dark:border-[#2e2e33] bg-neutral-50 dark:bg-[#18181b] flex flex-col justify-between">
                    <div>
                        <div class="w-7 h-7 rounded border border-black dark:border-neutral-700 bg-white dark:bg-[#141416] flex items-center justify-center text-black dark:text-white mb-2">
                            <svg class="w-3.5 h-3.5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.75" stroke-linecap="round" stroke-linejoin="round">
                                <rect x="3" y="3" width="18" height="18" rx="2" ry="2"/>
                                <circle cx="8.5" cy="8.5" r="1.5"/>
                                <polyline points="21 15 16 10 5 21"/>
                            </svg>
                        </div>
                        <strong class="block text-black dark:text-white font-medium mb-1">Frame Kustom</strong>
                    </div>
                    <span class="text-neutral-500 dark:text-neutral-400 font-light leading-snug">Rasio 9:16, 4:3, 1:1, atau 3 cut vertical strip</span>
                </div>

                <div class="p-3.5 border border-black dark:border-[#2e2e33] bg-neutral-50 dark:bg-[#18181b] flex flex-col justify-between">
                    <div>
                        <div class="w-7 h-7 rounded border border-black dark:border-neutral-700 bg-white dark:bg-[#141416] flex items-center justify-center text-black dark:text-white mb-2">
                            <svg class="w-3.5 h-3.5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.75" stroke-linecap="round" stroke-linejoin="round">
                                <path d="M6 3h12l4 6-10 12L2 9l4-6z"/>
                                <path d="M2 9h20"/>
                                <path d="M10 21l-4-12 4-6"/>
                                <path d="M14 21l4-12-4-6"/>
                            </svg>
                        </div>
                        <strong class="block text-black dark:text-white font-medium mb-1">Poin &amp; Royalti</strong>
                    </div>
                    <span class="text-neutral-500 dark:text-neutral-400 font-light leading-snug">Gratis atau set tarif token poin per pemakaian sesi</span>
                </div>

                <div class="p-3.5 border border-black dark:border-[#2e2e33] bg-neutral-50 dark:bg-[#18181b] flex flex-col justify-between">
                    <div>
                        <div class="w-7 h-7 rounded border border-black dark:border-neutral-700 bg-white dark:bg-[#141416] flex items-center justify-center text-black dark:text-white mb-2">
                            <svg class="w-3.5 h-3.5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.75" stroke-linecap="round" stroke-linejoin="round">
                                <line x1="18" y1="20" x2="18" y2="10"/>
                                <line x1="12" y1="20" x2="12" y2="4"/>
                                <line x1="6" y1="20" x2="6" y2="14"/>
                            </svg>
                        </div>
                        <strong class="block text-black dark:text-white font-medium mb-1">Studio Analitik</strong>
                    </div>
                    <span class="text-neutral-500 dark:text-neutral-400 font-light leading-snug">Pantau statistik foto dan jumlah pengguna frame</span>
                </div>
            </div>
        </div>

        <!-- ==================================================================
             RIGHT COLUMN: Creator Registration Card
             ================================================================== -->
        <div class="lg:col-span-6 w-full">
            <div class="bg-white dark:bg-[#141416] border border-black dark:border-[#2e2e33] p-6 sm:p-9 shadow-[6px_6px_0px_#000000] dark:shadow-[6px_6px_0px_#2e2e33]">
                <!-- Header inside Card -->
                <div class="mb-6 pb-4 border-b border-neutral-200 dark:border-neutral-800">
                    <h2 class="font-sans font-medium text-2xl text-black dark:text-white tracking-tight mt-1">
                        Buka Studio Kreator
                    </h2>
                    <p class="text-xs text-neutral-600 dark:text-neutral-400 font-light mt-1">
                        Daftarkan studio Anda untuk mulai mengunggah template bingkai foto ke katalog.
                    </p>
                </div>

                <!-- Google Register Creator Button -->
                <a href="{{ route('auth.google', ['role' => 'creator']) }}" class="w-full h-11 border border-black dark:border-neutral-700 bg-white dark:bg-[#18181b] hover:bg-neutral-50 dark:hover:bg-neutral-800 text-black dark:text-white text-xs font-medium flex items-center justify-center gap-2.5 transition no-underline shadow-[2px_2px_0px_#000000] dark:shadow-[2px_2px_0px_#2e2e33] active:translate-x-[1px] active:translate-y-[1px]">
                    <svg class="w-4 h-4 shrink-0" viewBox="0 0 24 24" aria-hidden="true">
                        <path fill="#4285F4" d="M23.745 12.27c0-.7-.06-1.4-.19-2.07H12v4.51h6.6c-.29 1.52-1.14 2.82-2.4 3.68v3.05h3.88c2.27-2.09 3.665-5.17 3.665-9.17z"/>
                        <path fill="#34A853" d="M12 24c3.24 0 5.95-1.08 7.93-2.91l-3.88-3.05c-1.08.72-2.45 1.16-4.05 1.16-3.12 0-5.77-2.1-6.72-4.93H1.25v3.15C3.26 21.36 7.33 24 12 24z"/>
                        <path fill="#FBBC05" d="M5.28 14.27c-.25-.72-.38-1.49-.38-2.27s.13-1.55.38-2.27V6.58H1.25C.45 8.18 0 9.99 0 12s.45 3.82 1.25 5.42l4.03-3.15z"/>
                        <path fill="#EA4335" d="M12 4.75c1.77 0 3.35.61 4.6 1.8l3.42-3.42C17.95 1.19 15.24 0 12 0 7.33 0 3.26 2.64 1.25 6.58l4.03 3.15c.95-2.83 3.6-4.98 6.72-4.98z"/>
                    </svg>
                    <span>Daftar Creator dengan Google</span>
                </a>

                <!-- Divider -->
                <div class="relative my-6">
                    <div class="absolute inset-0 flex items-center">
                        <div class="w-full border-t border-neutral-200 dark:border-neutral-800"></div>
                    </div>
                    <div class="relative flex justify-center text-[10px] uppercase tracking-wider font-mono">
                        <span class="bg-white dark:bg-[#141416] px-3 text-neutral-400">Atau daftar dengan email</span>
                    </div>
                </div>

                <!-- Registration Form -->
                <form method="POST" action="{{ route('creator.register.store') }}" class="space-y-4">
                    @csrf

                    <!-- Default Role: Creator -->
                    <input type="hidden" name="role" value="creator">

                    <!-- Creator Name / Studio -->
                    <div class="form-group">
                        <label for="name" class="form-label">Nama Kreator / Nama Studio</label>
                        <input id="name" type="text" name="name" value="{{ old('name') }}" placeholder="Misal: Studio Imaji / Maya Design" class="form-input" required autofocus>
                        @error('name') <div class="form-error">{{ $message }}</div> @enderror
                    </div>

                    <!-- Email -->
                    <div class="form-group">
                        <label for="email" class="form-label">Alamat Email</label>
                        <input id="email" type="email" name="email" value="{{ old('email') }}" placeholder="kreator@studio.local" class="form-input" required>
                        @error('email') <div class="form-error">{{ $message }}</div> @enderror
                    </div>

                    <!-- Passwords Grid -->
                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                        <div class="form-group">
                            <label for="password" class="form-label">Password</label>
                            <input id="password" type="password" name="password" placeholder="••••••••" class="form-input" required>
                            @error('password') <div class="form-error">{{ $message }}</div> @enderror
                        </div>

                        <div class="form-group">
                            <label for="password_confirmation" class="form-label">Konfirmasi Password</label>
                            <input id="password_confirmation" type="password" name="password_confirmation" placeholder="••••••••" class="form-input" required>
                        </div>
                    </div>

                    <x-button class="w-full h-12 text-sm mt-2 shadow-[2px_2px_0px_#000000] dark:shadow-[2px_2px_0px_#3cd9b3]" type="submit">
                        Daftar Sebagai Creator &amp; Buka Studio &rarr;
                    </x-button>
                </form>

                <!-- Footer link -->
                <div class="mt-6 pt-5 border-t border-neutral-200 dark:border-neutral-800 flex flex-col sm:flex-row items-center justify-between gap-3 text-xs">
                    <span class="text-neutral-500 dark:text-neutral-400">Sudah memiliki akun Creator?</span>
                    <div class="flex items-center gap-3">
                        <a href="{{ route('login') }}" class="font-semibold text-black dark:text-white underline hover:text-neutral-700 dark:hover:text-neutral-300 transition">Masuk di sini &rarr;</a>
                        <span class="text-neutral-300 dark:text-neutral-700">|</span>
                        <a href="{{ route('register') }}" class="font-medium text-neutral-600 dark:text-neutral-400 hover:text-black dark:hover:text-white hover:underline">Daftar Pengguna Biasa &rarr;</a>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>
@endsection
