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
            <div class="bg-gray-700 px-3 py-1 rounded-lg text-sm font-mono text-yellow-400">
                ⏱️ <span id="timer">10:00</span>
            </div>
            
            <!-- Tombol Salin Undangan -->
            <button onclick="navigator.clipboard.writeText(window.location.href)" class="bg-gray-700 hover:bg-gray-600 text-sm px-3 py-1 rounded-lg transition">
                📋 Salin Undangan
            </button>
            
            <!-- Tombol Keluar -->
            <a href="{{ route('user.dashboard') }}" class="bg-red-600 hover:bg-red-700 text-sm px-3 py-1 rounded-lg transition font-medium">
                Keluar Bilik
            </a>
        </div>
    </header>

    <!-- 2. AREA VIDEO GRID (Dinamis untuk Peserta) -->
    <main id="video-grid" class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 gap-4 flex-1 my-auto">
        
        <!-- Slot Host (Default) -->
        <div class="relative bg-black rounded-2xl overflow-hidden shadow-2xl border border-gray-700 aspect-video flex items-center justify-center">
            <video autoplay playsinline class="w-full h-full object-cover"></video>
            <div class="absolute top-3 left-3 bg-black/60 backdrop-blur-md px-3 py-1 rounded-md text-xs font-semibold">
                🎥 Host (Anda)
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
            <button class="bg-gray-700 hover:bg-gray-600 p-3 rounded-full text-lg transition" title="Matikan/Nyalakan Mikrofon">🎙️</button>
            <button class="bg-gray-700 hover:bg-gray-600 p-3 rounded-full text-lg transition" title="Matikan/Nyalakan Kamera">📷</button>
        </div>

        <!-- Tombol Shutter Utama -->
        <div class="flex flex-col items-center">
            <button id="shutter-btn" class="bg-indigo-600 hover:bg-indigo-500 text-white font-bold px-8 py-3 rounded-full shadow-lg transition transform active:scale-95">
                📸 Ambil Foto (Shutter)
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