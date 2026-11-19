@extends('layouts.guest')
@section('title', 'Masuk ke SEFRAME')

@section('content')
<div class="min-h-[calc(100vh-48px)] py-10 sm:py-14 px-4 sm:px-6 lg:px-8 flex items-center justify-center bg-white dark:bg-[#0c0c0d] relative overflow-hidden border-b border-black dark:border-[#2e2e33]">
    <!-- Ambient Pastel Wash -->
    <div class="absolute inset-0 pointer-events-none opacity-60 dark:opacity-20 blur-3xl bg-[radial-gradient(ellipse_at_20%_20%,#ffedbe_0%,#cdffea_35%,#e7d4ff_70%,transparent_90%)]"></div>

    <div class="max-w-6xl w-full mx-auto relative z-10 grid grid-cols-1 lg:grid-cols-12 gap-8 lg:gap-14 items-center">
        <!-- ==================================================================
             LEFT COLUMN: Attractive Sample Photobooth Showcase & Couple Strip
             ================================================================== -->
        <div class="lg:col-span-6 flex flex-col justify-between space-y-6">
            <div>
           

                <!-- Anytype Headline -->
                <h1 class="font-serif italic font-light text-3xl sm:text-4xl lg:text-[44px] text-black dark:text-white tracking-[-0.03em] leading-[1.08] mb-3">
                    Satu Klik,
                    <span class="block font-serif italic text-2xl sm:text-3xl lg:text-[38px] text-neutral-800 dark:text-neutral-200 mt-1">
                        langsung foto bareng lagi.
                    </span>
                </h1>

                <p class="font-sans font-light text-neutral-600 dark:text-neutral-400 text-sm sm:text-base leading-relaxed max-w-xl">
                    Masuk ke akunmu untuk membuka bilik sesi baru, mengakses koleksi strip foto kenangan, dan menikmati bingkai estetik bersama orang tersayang.
                </p>
            </div>

            <!-- Photobooth Strip Showcase Card -->
            <div class="border border-black dark:border-[#2e2e33] bg-neutral-50 dark:bg-[#141416] p-4 sm:p-5 relative overflow-hidden shadow-[4px_4px_0px_#000000] dark:shadow-[4px_4px_0px_#2e2e33]">
                <!-- Top Status Bar -->
                <div class="flex items-center justify-between pb-3 mb-3.5 border-b border-neutral-200 dark:border-neutral-800">
                    <div class="flex items-center gap-2">
                        <span class="w-2.5 h-2.5 bg-black dark:bg-white inline-block"></span>
                        <span class="font-mono text-[11px] font-semibold text-black dark:text-white tracking-wider uppercase">BILIK PHOTOBOOTH AKTIF</span>
                    </div>
                    <span class="text-[10px] font-mono px-2 py-0.5 bg-emerald-100 dark:bg-emerald-900/60 text-emerald-800 dark:text-emerald-300 rounded-full font-medium flex items-center gap-1">
                        <span class="w-1.5 h-1.5 rounded-full bg-emerald-500 animate-ping"></span>
                        2 KAMERA TERHUBUNG
                    </span>
                </div>

                <!-- Showcase Preview Grid -->
                <div class="grid grid-cols-12 gap-4 items-center bg-white dark:bg-[#18181b] p-3 sm:p-4 border border-neutral-300 dark:border-neutral-700">
                    <!-- Left Strip Image (Actual photostrip sample) -->
                    <div class="col-span-5 relative group overflow-hidden border-2 border-black dark:border-[#3cd9b3] shadow-md bg-[#fffdfa] dark:bg-[#1c1c1f]">
                        <img src="{{ asset('images/samples/couple-strip.jpg') }}" alt="Contoh Strip Foto Pasangan - SEFRAME" class="w-full h-auto object-cover object-top group-hover:scale-105 transition duration-300">
                    </div>

                    <!-- Right Perks Description -->
                    <div class="col-span-7 flex flex-col justify-between space-y-3 text-xs">
                        <div>
                            <span class="text-[10px] font-mono uppercase tracking-wider text-neutral-400">KOLEKSI KENANGAN</span>
                            <h3 class="font-sans font-medium text-sm sm:text-base text-black dark:text-white mt-0.5 mb-1.5">
                                Kualitas Foto Studio &amp; Real-Time
                            </h3>
                            <p class="font-light text-neutral-600 dark:text-neutral-400 text-xs leading-relaxed">
                                Foto berdua tetap jernih dan serasi tanpa screenshot video call yang buram.
                            </p>
                        </div>

                        <!-- 3 Mini Bullet Highlights -->
                        <div class="space-y-2 pt-2 border-t border-neutral-200 dark:border-neutral-800">
                            <div class="flex items-center gap-2">
                                <span class="w-5 h-5 rounded-full bg-neutral-100 dark:bg-neutral-800 border border-neutral-300 dark:border-neutral-700 flex items-center justify-center text-[10px]">⚡</span>
                                <span class="text-[11px] text-neutral-700 dark:text-neutral-300">Shutter serentak sinkron otomatis</span>
                            </div>
                            <div class="flex items-center gap-2">
                                <span class="w-5 h-5 rounded-full bg-neutral-100 dark:bg-neutral-800 border border-neutral-300 dark:border-neutral-700 flex items-center justify-center text-[10px]">🎨</span>
                                <span class="text-[11px] text-neutral-700 dark:text-neutral-300">Pilihan frame komunitas &amp; kreator</span>
                            </div>
                            <div class="flex items-center gap-2">
                                <span class="w-5 h-5 rounded-full bg-neutral-100 dark:bg-neutral-800 border border-neutral-300 dark:border-neutral-700 flex items-center justify-center text-[10px]">📥</span>
                                <span class="text-[11px] text-neutral-700 dark:text-neutral-300">Download strip PNG beresolusi tinggi</span>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Footer Tag -->
                <div class="mt-3 flex items-center justify-between text-[11px] font-mono text-neutral-500 dark:text-neutral-400 pt-2 border-t border-neutral-200 dark:border-neutral-800">
                    <span>Room Code: #SE-8821</span>
                </div>
            </div>

        </div>

        <!-- ==================================================================
             RIGHT COLUMN: Login Form
             ================================================================== -->
        <div class="lg:col-span-6 w-full">
            <div class="bg-white dark:bg-[#141416] border border-black dark:border-[#2e2e33] p-6 sm:p-9 shadow-[6px_6px_0px_#000000] dark:shadow-[6px_6px_0px_#2e2e33]">
                <div class="mb-6 pb-4 border-b border-neutral-200 dark:border-neutral-800">
                    <h2 class="font-sans font-medium text-2xl text-black dark:text-white tracking-tight mt-1">
                        Masuk ke Akun
                    </h2>
                    <p class="text-xs text-neutral-600 dark:text-neutral-400 font-light mt-1">
                        Akses bilik photobooth online, koleksi strip foto, dan riwayat sesi.
                    </p>
                </div>

                @if (session('status'))
                    <div class="mb-5 p-3 border border-emerald-500/50 bg-emerald-50 dark:bg-emerald-950/40 text-emerald-800 dark:text-emerald-300 text-xs flex items-center gap-2">
                        <span class="w-2 h-2 rounded-full bg-emerald-500 flex-shrink-0"></span>
                        <span>{{ session('status') }}</span>
                    </div>
                @endif

                <!-- Google Login Button -->
                <a href="{{ route('auth.google') }}" class="w-full h-11 border border-black dark:border-neutral-700 bg-white dark:bg-[#18181b] hover:bg-neutral-50 dark:hover:bg-neutral-800 text-black dark:text-white text-xs font-medium flex items-center justify-center gap-2.5 transition no-underline shadow-[2px_2px_0px_#000000] dark:shadow-[2px_2px_0px_#2e2e33] active:translate-x-[1px] active:translate-y-[1px]">
                    <svg class="w-4 h-4 shrink-0 inline-block align-middle" style="width: 16px; height: 16px; min-width: 16px; min-height: 16px; max-width: 16px; max-height: 16px;" viewBox="0 0 24 24" aria-hidden="true">
                        <path fill="#4285F4" d="M23.745 12.27c0-.7-.06-1.4-.19-2.07H12v4.51h6.6c-.29 1.52-1.14 2.82-2.4 3.68v3.05h3.88c2.27-2.09 3.665-5.17 3.665-9.17z"/>
                        <path fill="#34A853" d="M12 24c3.24 0 5.95-1.08 7.93-2.91l-3.88-3.05c-1.08.72-2.45 1.16-4.05 1.16-3.12 0-5.77-2.1-6.72-4.93H1.25v3.15C3.26 21.36 7.33 24 12 24z"/>
                        <path fill="#FBBC05" d="M5.28 14.27c-.25-.72-.38-1.49-.38-2.27s.13-1.55.38-2.27V6.58H1.25C.45 8.18 0 9.99 0 12s.45 3.82 1.25 5.42l4.03-3.15z"/>
                        <path fill="#EA4335" d="M12 4.75c1.77 0 3.35.61 4.6 1.8l3.42-3.42C17.95 1.19 15.24 0 12 0 7.33 0 3.26 2.64 1.25 6.58l4.03 3.15c.95-2.83 3.6-4.98 6.72-4.98z"/>
                    </svg>
                    <span>Masuk dengan Google</span>
                </a>

                <!-- Divider -->
                <div class="relative my-6">
                    <div class="absolute inset-0 flex items-center">
                        <div class="w-full border-t border-neutral-200 dark:border-neutral-800"></div>
                    </div>
                    <div class="relative flex justify-center text-[10px] uppercase tracking-wider font-mono">
                        <span class="bg-white dark:bg-[#141416] px-3 text-neutral-400">Atau masuk dengan email</span>
                    </div>
                </div>

                <!-- Login Form -->
                <form method="POST" action="{{ route('login') }}" class="space-y-4">
                    @csrf

                    <!-- Email -->
                    <div class="form-group">
                        <label for="email" class="form-label">Alamat Email</label>
                        <input id="email" type="email" name="email" value="{{ old('email') }}" placeholder="nama@email.com" class="form-input" required autofocus>
                        @error('email') <div class="form-error">{{ $message }}</div> @enderror
                    </div>

                    <!-- Password -->
                    <div class="form-group">
                        <div class="flex items-center justify-between mb-1.5">
                            <label for="password" class="form-label mb-0">Password</label>
                            <a href="{{ route('password.request') }}" class="text-xs font-mono text-neutral-500 hover:text-black dark:hover:text-white transition">Lupa password?</a>
                        </div>
                        <input id="password" type="password" name="password" placeholder="••••••••" class="form-input" required>
                        @error('password') <div class="form-error">{{ $message }}</div> @enderror
                    </div>

                    <!-- Remember Me -->
                    <div class="flex items-center pt-1">
                        <label class="flex items-center gap-2 cursor-pointer text-xs text-neutral-700 dark:text-neutral-300 select-none">
                            <input type="checkbox" name="remember" class="w-4 h-4 accent-black dark:accent-white rounded-none cursor-pointer">
                            <span>Ingat saya di perangkat ini</span>
                        </label>
                    </div>

                    <x-button class="w-full h-12 text-sm mt-2 shadow-[2px_2px_0px_#000000] dark:shadow-[2px_2px_0px_#3cd9b3]" type="submit">
                        Masuk ke Bilik Foto &rarr;
                    </x-button>
                </form>

                <!-- Footer link -->
                <div class="mt-6 pt-5 border-t border-neutral-200 dark:border-neutral-800 flex flex-col sm:flex-row items-center justify-between gap-3 text-xs">
                    <span class="text-neutral-500 dark:text-neutral-400">Belum memiliki akun?</span>
                    <div class="flex items-center gap-3">
                        <a href="{{ route('register') }}" class="font-semibold text-black dark:text-white underline hover:text-neutral-700 dark:hover:text-neutral-300 transition">Daftar sekarang &rarr;</a>
                        <span class="text-neutral-300 dark:text-neutral-700">|</span>
                        <a href="{{ route('creator.register') }}" class="font-medium text-teal-800 dark:text-[#3cd9b3] hover:underline">Daftar Creator &rarr;</a>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>
@endsection
