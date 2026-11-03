@extends('layouts.app')
@section('title', 'Konfigurasi Midtrans')

@section('content')
<div class="space-y-8">
    @include('admin.payments._nav')

    <div class="grid grid-cols-1 lg:grid-cols-12 gap-8 items-start">
        <div class="lg:col-span-7 border border-black bg-white">
            <div class="px-6 py-4 border-b border-black flex items-center justify-between">
                <h2 class="font-medium text-base tracking-tight">Kunci API Midtrans</h2>
                @if ($isConfigured)
                    <x-badge variant="mint">TERKONFIGURASI · {{ $isProduction ? 'PRODUCTION' : 'SANDBOX' }}</x-badge>
                @else
                    <x-badge variant="mono">BELUM DIISI</x-badge>
                @endif
            </div>

            <form method="POST" action="{{ route('admin.payments.settings.update') }}" class="p-6 sm:p-7 space-y-6">
                @csrf
                @method('PUT')

                <div>
                    <label class="block font-mono text-[11px] uppercase tracking-wider font-semibold text-neutral-700 mb-2">Mode Lingkungan Midtrans</label>
                    <label class="flex items-center gap-2.5 text-sm cursor-pointer py-1">
                        <input type="checkbox" name="is_production" value="1" {{ old('is_production', $isProduction) ? 'checked' : '' }} class="w-4 h-4 accent-black">
                        <span>Mode <strong>Production</strong> (hilangkan centang untuk Sandbox / uji coba)</span>
                    </label>
                </div>

                <div>
                    <label for="merchant_id" class="block font-mono text-[11px] uppercase tracking-wider font-semibold text-neutral-700 mb-2">Merchant ID (opsional)</label>
                    <input id="merchant_id" name="merchant_id" type="text" value="{{ old('merchant_id', $merchantId) }}" placeholder="G123456789"
                           class="w-full h-11 px-4 text-sm bg-white border border-black rounded-[16px] outline-none focus:ring-1 focus:ring-black">
                </div>

                <div>
                    <label for="client_key" class="block font-mono text-[11px] uppercase tracking-wider font-semibold text-neutral-700 mb-2">Client Key <span class="text-rose-600">*</span></label>
                    <input id="client_key" name="client_key" type="text" value="{{ old('client_key', $clientKey) }}" placeholder="SB-Mid-client-xxxxxxxx" autocomplete="off"
                           class="w-full h-11 px-4 text-sm font-mono bg-white border border-black rounded-[16px] outline-none focus:ring-1 focus:ring-black" required>
                </div>

                <div>
                    <label for="server_key" class="block font-mono text-[11px] uppercase tracking-wider font-semibold text-neutral-700 mb-2">Server Key <span class="text-rose-600">*</span></label>
                    <input id="server_key" name="server_key" type="password" value="" autocomplete="new-password"
                           placeholder="{{ $serverKeyMasked ? 'Tersimpan: '.$serverKeyMasked.' (kosongkan untuk tetap memakai)' : 'SB-Mid-server-xxxxxxxx' }}"
                           class="w-full h-11 px-4 text-sm font-mono bg-white border border-black rounded-[16px] outline-none focus:ring-1 focus:ring-black">
                    <p class="text-[11px] text-neutral-500 mt-2">Disimpan terenkripsi, tidak pernah ditampilkan ulang dan tidak masuk log audit.</p>
                </div>

                <div class="pt-5 border-t border-black flex flex-wrap gap-3">
                    <x-button type="submit" class="h-11 px-6 text-sm">Simpan Konfigurasi</x-button>
                </div>
            </form>

            <form method="POST" action="{{ route('admin.payments.settings.test') }}" class="px-6 pb-6">
                @csrf
                <x-button variant="secondary" type="submit" class="h-10 px-5 text-xs">Tes Koneksi ke Midtrans</x-button>
            </form>
        </div>

        <div class="lg:col-span-5 space-y-6">
            <div class="border border-black bg-white p-6 sm:p-7 space-y-3.5">
                <h3 class="font-medium text-base">Notification URL (Webhook)</h3>
                <p class="text-xs text-neutral-600 leading-relaxed">
                    Salin ke Midtrans Dashboard → Settings → Configuration → <em>Payment Notification URL</em>.
                </p>
                <div class="bg-neutral-50 border border-black p-3.5 sm:p-4 font-mono text-xs break-all select-all">{{ $webhookUrl }}</div>
                <p class="text-[11px] text-neutral-500 leading-relaxed">
                    URL harus dapat diakses publik (HTTPS). Di lokal gunakan tunnel (mis. ngrok) dan set <code>APP_URL</code>.
                    Tanpa webhook, status tetap tersinkron saat user menyelesaikan pembayaran di halaman top-up.
                </p>
            </div>

            <div class="border border-black bg-white p-6 sm:p-7 space-y-3 text-xs text-neutral-600 leading-relaxed">
                <h3 class="font-medium text-base text-black">Cara Mendapatkan API Key</h3>
                <ol class="list-decimal list-inside space-y-1.5 pt-1">
                    <li>Login ke dashboard Midtrans (Sandbox / Production).</li>
                    <li>Buka Settings → Access Keys.</li>
                    <li>Salin Client Key dan Server Key ke formulir ini.</li>
                    <li>Klik “Tes Koneksi” untuk memastikan key valid.</li>
                </ol>
            </div>
        </div>
    </div>
</div>
@endsection

