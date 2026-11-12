@extends('layouts.app')

@section('content')
<div class="min-h-screen bg-gray-900 text-white p-4 flex flex-col justify-between">
    
    <!-- 1. HEADER SESI -->
    <header class="flex flex-wrap justify-between items-center bg-gray-800 p-4 rounded-xl shadow-lg mb-4">
        <div class="flex items-center gap-4">
            <h1 class="text-xl font-bold tracking-wide">Bilik Foto</h1>
            <span class="bg-indigo-600 text-xs px-3 py-1 rounded-full font-mono">Kode Sesi: <strong id="session-code">PBL-2026</strong></span>
        </div>
        
        <div class="flex items-center gap-3 mt-2 sm:mt-0">
            <!-- Timer -->
            <div class="bg-gray-700 px-3 py-1.5 rounded-lg text-sm font-mono text-yellow-400 flex items-center gap-1.5">
                <svg class="w-4 h-4 text-yellow-400" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                    <circle cx="12" cy="12" r="10"></circle>
                    <polyline points="12 6 12 12 16 14"></polyline>
                </svg>
                <span id="timer">10:00</span>
            </div>
            
            <!-- Tombol Salin Undangan -->
            <button onclick="navigator.clipboard.writeText(window.location.href)" class="bg-gray-700 hover:bg-gray-600 text-sm px-3 py-1.5 rounded-lg transition inline-flex items-center gap-1.5">
                <svg class="w-4 h-4 text-gray-200" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                    <rect x="9" y="9" width="13" height="13" rx="2" ry="2"></rect>
                    <path d="M5 15H4a2 2 0 0 1-2-2V4a2 2 0 0 1 2-2h9a2 2 0 0 1 2 2v1"></path>
                </svg>
                <span>Salin Undangan</span>
            </button>
            
            <!-- Tombol Keluar -->
            <a href="{{ route('user.dashboard') }}" class="bg-red-600 hover:bg-red-700 text-sm px-3 py-1.5 rounded-lg transition font-medium">
                Keluar Bilik
            </a>
        </div>
    </header>

    <!-- 2. AREA VIDEO GRID (Dinamis untuk Peserta) -->
    <main id="video-grid" class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 gap-4 flex-1 my-auto">
        
        <!-- Slot Host (Default) -->
        <div class="relative bg-black rounded-2xl overflow-hidden shadow-2xl border border-gray-700 aspect-video flex items-center justify-center">
            <video autoplay playsinline class="w-full h-full object-cover"></video>
            <div class="absolute top-3 left-3 bg-black/60 backdrop-blur-md px-3 py-1 rounded-md text-xs font-semibold flex items-center gap-1.5">
                <svg class="w-3.5 h-3.5 text-white" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                    <polygon points="23 7 16 12 23 17 23 7"></polygon>
                    <rect x="1" y="5" width="15" height="14" rx="2" ry="2"></rect>
                </svg>
                <span>Host (Anda)</span>
            </div>
            <div class="absolute top-3 right-3 flex items-center gap-1 bg-black/60 px-2 py-1 rounded-md text-xs">
                <span class="w-2 h-2 rounded-full bg-green-500 animate-pulse"></span>
                <span class="text-gray-300">Terhubung</span>
            </div>
        </div>

        <!-- Catatan: Slot peserta lain akan bertambah otomatis di sini via JavaScript saat tautan dibuka -->

    </main>

    <!-- 3. PANEL KONTROL & KUOTA JEPRET -->
    <footer class="bg-gray-800 p-4 rounded-xl shadow-lg mt-4 flex flex-col sm:flex-row justify-between items-center gap-4">
        
        <!-- Kontrol Media -->
        <div class="flex items-center gap-3">
            <button class="bg-gray-700 hover:bg-gray-600 p-3 rounded-full text-white transition flex items-center justify-center" title="Matikan/Nyalakan Mikrofon">
                <svg class="w-5 h-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                    <path d="M12 1a3 3 0 0 0-3 3v8a3 3 0 0 0 6 0V4a3 3 0 0 0-3-3z"/>
                    <path d="M19 10v2a7 7 0 0 1-14 0v-2"/>
                    <line x1="12" y1="19" x2="12" y2="23"/>
                    <line x1="8" y1="23" x2="16" y2="23"/>
                </svg>
            </button>
            <button class="bg-gray-700 hover:bg-gray-600 p-3 rounded-full text-white transition flex items-center justify-center" title="Matikan/Nyalakan Kamera">
                <svg class="w-5 h-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                    <path d="M23 19a2 2 0 0 1-2 2H3a2 2 0 0 1-2-2V8a2 2 0 0 1 2-2h4l2-3h6l2 3h4a2 2 0 0 1 2 2z"/>
                    <circle cx="12" cy="13" r="4"/>
                </svg>
            </button>
        </div>

        <!-- Tombol Shutter Utama -->
        <div class="flex flex-col items-center">
            <button id="shutter-btn" class="bg-indigo-600 hover:bg-indigo-500 text-white font-bold px-8 py-3 rounded-full shadow-lg transition transform active:scale-95 inline-flex items-center gap-2">
                <svg class="w-5 h-5 text-white" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                    <circle cx="12" cy="12" r="10"/>
                    <circle cx="12" cy="12" r="3"/>
                </svg>
                <span>Ambil Foto (Shutter)</span>
            </button>
            <span class="text-xs text-gray-400 mt-1">Siap mengambil foto bersama</span>
        </div>

        <!-- Info Sisa Kuota Take (Mulai dari 0/10) -->
        <div class="bg-gray-700 px-4 py-2 rounded-lg text-sm text-center">
            <span class="text-gray-400 block text-xs">Sisa Kuota Jepret</span>
            <strong id="quota-counter" class="text-indigo-400 text-base">0 / 10 Take</strong>
        </div>

    </footer>

</div>
@endsection