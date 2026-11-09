@extends('layouts.guest')
@section('title', 'Daftar Akun Pengguna - SEFRAME')

@section('content')
<div class="min-h-[calc(100vh-48px)] py-10 sm:py-14 px-4 sm:px-6 lg:px-8 flex items-center justify-center bg-white dark:bg-[#0c0c0d] relative overflow-hidden border-b border-black dark:border-[#2e2e33]">
    <!-- Ambient Pastel Wash -->
    <div class="absolute inset-0 pointer-events-none opacity-60 dark:opacity-20 blur-3xl bg-[radial-gradient(ellipse_at_top_left,#ffedbe_0%,#cdffea_35%,#e7d4ff_70%,transparent_90%)]"></div>

    <div class="max-w-6xl w-full mx-auto relative z-10 grid grid-cols-1 lg:grid-cols-12 gap-8 lg:gap-14 items-center">
        <!-- ==================================================================
             LEFT COLUMN: Attractive Sample Photobooth Frames & Couple Photos
             ================================================================== -->
        <div class="lg:col-span-6 flex flex-col justify-between space-y-6">
            <div>
             

                <!-- Anytype Headline -->
                <h1 class="font-sans font-light text-3xl sm:text-4xl lg:text-[44px] text-black dark:text-white tracking-[-0.03em] leading-[1.08] mb-3">
                    Beda Kota,
                    <span class="block font-serif italic text-2xl sm:text-3xl lg:text-[38px] text-neutral-800 dark:text-neutral-200 mt-1">
                        tetap satu frame bareng.
                    </span>
                </h1>

                <p class="font-sans font-light text-neutral-600 dark:text-neutral-400 text-sm sm:text-base leading-relaxed max-w-xl">
                    Masuk ke bilik foto online bareng pasangan atau sahabat walau terpisah jarak. Jepret serentak secara real-time, pilih frame estetik favorit, dan cetak kenangan bersama.
                </p>
            </div>

            <!-- Photobooth Strip Showcase Card with Dummy Couple Photos -->
            <div class="border border-black dark:border-[#2e2e33] bg-neutral-50 dark:bg-[#141416] p-4 sm:p-5 relative overflow-hidden shadow-[4px_4px_0px_#000000] dark:shadow-[4px_4px_0px_#2e2e33]">
                <!-- Top Status Bar -->
                <div class="flex items-center justify-between pb-3 mb-3.5 border-b border-neutral-200 dark:border-neutral-800">
                    <div class="flex items-center gap-2">
                        <span class="w-2.5 h-2.5 bg-black dark:bg-white inline-block"></span>
                        <span class="font-mono text-[11px] font-semibold text-black dark:text-white tracking-wider uppercase">CONTOH STRIP PHOTOBOOTH</span>
                    </div>
                    <div class="flex items-center gap-1.5">
                        <span class="w-2 h-2 rounded-full bg-[#3cd9b3] inline-block animate-pulse"></span>
                        <span class="text-[10px] font-mono font-medium text-emerald-700 dark:text-emerald-400">MALANG &times; BANDUNG</span>
                    </div>
                </div>

                <!-- Photobooth Strip Paper Mockup -->
                <div class="bg-[#fffdfa] dark:bg-[#1c1c1f] border-2 border-black dark:border-[#3cd9b3] p-3 sm:p-4 shadow-[2px_2px_0px_rgba(0,0,0,0.15)]">
                    <!-- Strip Title -->
                    <div class="flex items-center justify-between pb-2 mb-2.5 border-b border-neutral-200 dark:border-neutral-800 text-[10px] font-mono tracking-widest text-neutral-500 uppercase">
                        <span>SEFRAME ONLINE BOOTH</span>
                        <span class="text-[#3cd9b3] font-bold">TAKE 01 &bull; 02</span>
                    </div>

                    <!-- 2 Side-by-Side Dummy Couple Takes -->
                    <div class="grid grid-cols-2 gap-2.5">
                        <!-- Take 1 (Couple Heart Pose) -->
                        <div class="relative group overflow-hidden border border-neutral-300 dark:border-neutral-700 bg-neutral-100">
                            <img src="{{ asset('images/samples/couple-1.jpg') }}" alt="Foto Pasangan Photobooth - Pose Senyum Manis" class="w-full h-36 sm:h-44 object-cover object-center group-hover:scale-105 transition duration-300">
                            <!-- Overlay Pill Tags -->
                            <div class="absolute top-1.5 left-1.5 bg-black/85 text-white text-[8px] font-mono px-1.5 py-0.5 rounded-none font-bold">
                                MALANG 📍
                            </div>
                            <div class="absolute bottom-1.5 right-1.5 bg-[#3cd9b3] text-black text-[9px] font-mono px-1.5 py-0.5 font-bold shadow-sm">
                                🫶 Heart Cheek
                            </div>
                        </div>

                        <!-- Take 2 (Couple Peace & Wink Pose) -->
                        <div class="relative group overflow-hidden border border-neutral-300 dark:border-neutral-700 bg-neutral-100">
                            <img src="{{ asset('images/samples/couple-2.jpg') }}" alt="Foto Pasangan Photobooth - Pose Peace & Kedip" class="w-full h-36 sm:h-44 object-cover object-center group-hover:scale-105 transition duration-300">
                            <!-- Overlay Pill Tags -->
                            <div class="absolute top-1.5 left-1.5 bg-black/85 text-white text-[8px] font-mono px-1.5 py-0.5 rounded-none font-bold">
                                BANDUNG 📍
                            </div>
                            <div class="absolute bottom-1.5 right-1.5 bg-white/95 text-black text-[9px] font-mono px-1.5 py-0.5 font-bold border border-black/20 shadow-sm">
                                ✌️ Peace Wink
                            </div>
                        </div>
                    </div>

                    <!-- Strip Footer Details -->
                    <div class="mt-3 pt-2 text-center border-t border-neutral-200 dark:border-neutral-800">
                        <p class="font-serif italic text-xs sm:text-sm text-black dark:text-white">Malang &times; Bandung &bull; 04 Nov 2026</p>
                        <p class="font-mono text-[9px] text-neutral-500 dark:text-neutral-400 tracking-wider mt-0.5">SEFRAME PHOTOBOOTH &bull; SWEET ROMANCE FRAME</p>
                    </div>
                </div>

                <!-- Template Selector Chips -->
                <div class="mt-3 flex items-center justify-between flex-wrap gap-2 pt-2 border-t border-neutral-200 dark:border-neutral-800">
                    <span class="text-[11px] font-mono text-neutral-500">Pilihan Gaya Frame:</span>
                    <div class="flex items-center gap-1.5">
                        <span class="text-[10px] font-mono px-2 py-0.5 bg-neutral-200 dark:bg-neutral-800 text-neutral-700 dark:text-neutral-300">🌸 Pastel</span>
                        <span class="text-[10px] font-mono px-2 py-0.5 bg-neutral-200 dark:bg-neutral-800 text-neutral-700 dark:text-neutral-300">🎞️ 35mm Film</span>
                        <span class="text-[10px] font-mono px-2 py-0.5 bg-neutral-200 dark:bg-neutral-800 text-neutral-700 dark:text-neutral-300">🖤 Monochrome</span>
                    </div>
                </div>
            </div>
        </div>

        <!-- ==================================================================
             RIGHT COLUMN: User Registration Form
             ================================================================== -->
        <div class="lg:col-span-6 w-full">
            <div class="bg-white dark:bg-[#141416] border border-black dark:border-[#2e2e33] p-6 sm:p-9 shadow-[6px_6px_0px_#000000] dark:shadow-[6px_6px_0px_#2e2e33]">
                <!-- Header inside Card -->
                <div class="mb-6 pb-4 border-b border-neutral-200 dark:border-neutral-800">
                    <span class="text-[11px] font-mono uppercase tracking-wider text-neutral-500 dark:text-neutral-400">AKUN PENGGUNA</span>
                    <h2 class="font-sans font-medium text-2xl text-black dark:text-white tracking-tight mt-1">
                        Buat Akun Pengguna
                    </h2>
                    <p class="text-xs text-neutral-600 dark:text-neutral-400 font-light mt-1">
                        Daftar gratis untuk mulai membuat bilik foto online pertama kalian.
                    </p>
                </div>

                <!-- Google Register Button -->
                <a href="{{ route('auth.google', ['role' => 'user']) }}" class="w-full h-11 border border-black dark:border-neutral-700 bg-white dark:bg-[#18181b] hover:bg-neutral-50 dark:hover:bg-neutral-800 text-black dark:text-white text-xs font-medium flex items-center justify-center gap-2.5 transition no-underline shadow-[2px_2px_0px_#000000] dark:shadow-[2px_2px_0px_#2e2e33] active:translate-x-[1px] active:translate-y-[1px]">
                    <svg class="w-4 h-4 shrink-0" viewBox="0 0 24 24" aria-hidden="true">
                        <path fill="#4285F4" d="M23.745 12.27c0-.7-.06-1.4-.19-2.07H12v4.51h6.6c-.29 1.52-1.14 2.82-2.4 3.68v3.05h3.88c2.27-2.09 3.665-5.17 3.665-9.17z"/>
                        <path fill="#34A853" d="M12 24c3.24 0 5.95-1.08 7.93-2.91l-3.88-3.05c-1.08.72-2.45 1.16-4.05 1.16-3.12 0-5.77-2.1-6.72-4.93H1.25v3.15C3.26 21.36 7.33 24 12 24z"/>
                        <path fill="#FBBC05" d="M5.28 14.27c-.25-.72-.38-1.49-.38-2.27s.13-1.55.38-2.27V6.58H1.25C.45 8.18 0 9.99 0 12s.45 3.82 1.25 5.42l4.03-3.15z"/>
                        <path fill="#EA4335" d="M12 4.75c1.77 0 3.35.61 4.6 1.8l3.42-3.42C17.95 1.19 15.24 0 12 0 7.33 0 3.26 2.64 1.25 6.58l4.03 3.15c.95-2.83 3.6-4.98 6.72-4.98z"/>
                    </svg>
                    <span>Daftar Cepat dengan Google</span>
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
                <form method="POST" action="{{ route('register') }}" class="space-y-4">
                    @csrf

                    <!-- Default Role: User -->
                    <input type="hidden" name="role" value="user">

                    <!-- Name -->
                    <div class="form-group">
                        <label for="name" class="form-label">Nama Lengkap</label>
                        <input id="name" type="text" name="name" value="{{ old('name') }}" placeholder="Alex Mercer" class="form-input" required autofocus>
                        @error('name') <div class="form-error">{{ $message }}</div> @enderror
                    </div>

                    <!-- Email -->
                    <div class="form-group">
                        <label for="email" class="form-label">Alamat Email</label>
                        <input id="email" type="email" name="email" value="{{ old('email') }}" placeholder="alex@domain.local" class="form-input" required>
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
                        Daftar Akun Pengguna &amp; Buka Bilik &rarr;
                    </x-button>
                </form>

                <!-- Footer link -->
                <div class="mt-6 pt-5 border-t border-neutral-200 dark:border-neutral-800 flex flex-col sm:flex-row items-center justify-between gap-3 text-xs">
                    <span class="text-neutral-500 dark:text-neutral-400">Sudah memiliki akun?</span>
                    <div class="flex items-center gap-3">
                        <a href="{{ route('login') }}" class="font-semibold text-black dark:text-white underline hover:text-neutral-700 dark:hover:text-neutral-300 transition">Masuk di sini &rarr;</a>
                        <span class="text-neutral-300 dark:text-neutral-700">|</span>
                        <a href="{{ route('creator.register') }}" class="font-medium text-teal-800 dark:text-[#3cd9b3] hover:underline">Daftar Creator &rarr;</a>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>
@endsection
