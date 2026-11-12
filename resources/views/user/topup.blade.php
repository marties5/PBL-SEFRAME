@extends('layouts.app')
@section('title', 'Top Up Token')

@section('content')
<div class="space-y-8">
    <div class="border border-black bg-white p-6 sm:p-8 flex flex-col md:flex-row md:items-center justify-between gap-6">
        <div>
            <div class="flex items-center gap-2 mb-2">
                <x-badge variant="mint">DOMPET TOKEN</x-badge>
                <span class="font-mono text-xs text-neutral-500 uppercase tracking-wider">Closed-loop · tidak dapat diuangkan</span>
            </div>
            <div class="text-4xl font-light tracking-tight"><span id="walletBalance">{{ number_format($wallet->token_balance, 0, ',', '.') }}</span> <span class="text-lg text-neutral-500">token</span></div>
            <p class="text-xs text-neutral-500 mt-2">
                @if ($rate) Rate saat ini: <strong class="text-black">{{ $rate->describe() }}</strong> (pembulatan ke bawah). @else Rate belum tersedia. @endif
            </p>
        </div>
    </div>

    @if (! $paymentReady)
        <x-alert type="warning" :dismissible="false">Pembayaran belum dikonfigurasi oleh admin. Top-up sementara tidak tersedia.</x-alert>
    @endif

    @if ($rejectedTopups->isNotEmpty())
        <div class="border border-rose-600 bg-rose-50/80 p-5 sm:p-6 space-y-3" id="rejectedTopupNotice">
            <div class="flex flex-wrap items-center justify-between gap-2">
                <div class="flex items-center gap-2">
                    <span class="px-2 py-0.5 text-[10px] font-mono uppercase tracking-wider font-semibold bg-rose-600 text-white">PENOLAKAN TOP-UP</span>
                    <h2 class="text-sm font-medium text-rose-950">Terdapat Transaksi Top-Up yang Ditolak Saat Peninjauan Admin</h2>
                </div>
            </div>

            <div class="divide-y divide-rose-200 text-xs text-rose-950">
                @foreach ($rejectedTopups as $rejected)
                    <div class="py-4 first:pt-1 last:pb-1 flex flex-col sm:flex-row sm:items-center justify-between gap-4">
                        <div class="space-y-1.5">
                            <div class="font-mono font-semibold">
                                {{ $rejected->order_id }} &bull; Rp{{ number_format($rejected->amount, 0, ',', '.') }}
                                <span class="font-normal text-rose-800">({{ $rejected->reviewed_at?->format('d M Y H:i') ?? $rejected->updated_at->format('d M Y H:i') }})</span>
                            </div>
                            <div><strong>Alasan Penolakan:</strong> {{ $rejected->rejection_reason }}</div>
                            <div class="text-rose-900 leading-relaxed">
                                <strong>Cara Pengembalian Dana:</strong> {{ $rejected->refundInstruction() }}
                            </div>
                        </div>
                        <div class="flex-shrink-0">
                            <x-button
                                size="sm"
                                variant="secondary"
                                type="button"
                                class="border-rose-600 text-rose-800 hover:bg-rose-100"
                                onclick="showRefundGuideModal(
                                    @js($rejected->order_id),
                                    @js('Rp'.number_format($rejected->amount, 0, ',', '.')),
                                    @js($rejected->rejection_reason),
                                    @js($rejected->refundInstruction())
                                )"
                            >
                                Lihat Cara Pengembalian Dana
                            </x-button>
                        </div>
                    </div>
                @endforeach
            </div>
        </div>
    @endif

    <div id="topupMessage" class="hidden"></div>

    <div class="grid grid-cols-1 lg:grid-cols-12 gap-8 items-start">
        <div class="lg:col-span-7 border border-black bg-white">
            <div class="px-6 py-4 border-b border-black"><h2 class="font-medium text-base">Pilih Nominal Top-Up</h2></div>
            <div class="p-6 sm:p-7 space-y-6">
                <div>
                    <label class="block font-mono text-[11px] uppercase tracking-wider font-semibold text-neutral-700 mb-2.5">Pilihan Cepat Nominal</label>
                    <div class="grid grid-cols-2 sm:grid-cols-5 gap-3">
                        @foreach ($presets as $preset)
                            <button type="button" data-amount="{{ $preset }}" class="preset-btn py-3 px-2 border border-black rounded-[12px] text-xs font-mono hover:bg-neutral-100 transition text-center">
                                Rp{{ number_format($preset, 0, ',', '.') }}
                            </button>
                        @endforeach
                    </div>
                </div>

                <div>
                    <label for="amountInput" class="block font-mono text-[11px] uppercase tracking-wider font-semibold text-neutral-700 mb-2">Atau masukkan nominal kustom (Rp)</label>
                    <input id="amountInput" type="number" inputmode="numeric" min="1" step="1"
                           @if($rate) placeholder="{{ $rate->min_topup_idr }} – {{ $rate->max_topup_idr }}, kelipatan {{ $rate->step_idr }}" @endif
                           class="w-full h-11 px-4 text-sm bg-white border border-black rounded-[16px] outline-none focus:ring-1 focus:ring-black">
                </div>

                <div id="quoteBox" class="hidden border border-black bg-neutral-50 p-5 sm:p-6 space-y-3.5 text-sm">
                    <div class="flex justify-between items-center"><span class="text-neutral-600">Token dasar</span><strong id="qBase" class="font-mono text-black">-</strong></div>
                    <div class="flex justify-between items-center"><span class="text-neutral-600">Bonus <span id="qPromo" class="text-teal-700 text-xs"></span></span><strong id="qBonus" class="font-mono text-teal-700">-</strong></div>
                    <div class="flex justify-between items-center border-t border-black pt-3.5"><span>Total diterima</span><strong id="qTotal" class="font-mono text-xl text-black">-</strong></div>
                    <div id="qRemainder" class="text-[11px] text-neutral-500 hidden pt-1"></div>
                    <div class="text-[11px] text-neutral-500 pt-1">Quote berlaku 10 menit. Angka final dihitung ulang oleh server.</div>
                </div>

                <div class="space-y-3 pt-2">
                    <x-button id="payBtn" type="button" class="w-full h-12 text-sm justify-center" disabled>Bayar dengan Midtrans</x-button>
                    <p class="text-xs text-neutral-500 leading-relaxed">Token hanya dapat dipakai di dalam SEFRAME, tidak dapat ditarik menjadi uang, dan tidak ada refund ke uang kecuali transaksi ditolak saat review keamanan.</p>
                </div>
            </div>
        </div>

        <div class="lg:col-span-5 border border-black bg-white">
            <div class="px-6 py-4 border-b border-black"><h2 class="font-medium text-base">Riwayat Top-Up</h2></div>
            <div class="p-6">
                <ul class="divide-y divide-neutral-200 text-xs" id="historyList">
                    @forelse ($history as $item)
                        <li class="py-4 space-y-3">
                            <div class="flex items-center justify-between gap-3">
                                <div class="space-y-0.5">
                                    <div class="font-mono font-medium">{{ $item->order_id }}</div>
                                    <div class="text-neutral-500">{{ $item->created_at->format('d M Y H:i') }} · Rp{{ number_format($item->amount, 0, ',', '.') }}</div>
                                </div>
                                <div class="text-right space-y-1">
                                    <div class="font-mono font-medium">{{ $item->isRejectedByAdmin() ? '0' : '+'.number_format($item->total_tokens, 0, ',', '.') }}</div>
                                    <x-badge variant="{{ $item->status->value === 'CREDITED' ? 'mint' : 'mono' }}">{{ $item->displayStatusLabel() }}</x-badge>
                                </div>
                            </div>

                            @if ($item->isRejectedByAdmin())
                                <div class="border border-rose-300 bg-rose-50 p-3.5 text-xs text-rose-900 space-y-2">
                                    <div><strong>Alasan Ditolak:</strong> {{ $item->rejection_reason }}</div>
                                    <button
                                        type="button"
                                        class="font-mono underline text-rose-800 hover:text-black cursor-pointer font-medium"
                                        onclick="showRefundGuideModal(
                                            @js($item->order_id),
                                            @js('Rp'.number_format($item->amount, 0, ',', '.')),
                                            @js($item->rejection_reason),
                                            @js($item->refundInstruction())
                                        )"
                                    >
                                        Lihat Cara Pengembalian Dana &rarr;
                                    </button>
                                </div>
                            @endif
                        </li>
                    @empty
                        <li class="py-8 text-center text-neutral-400">Belum ada riwayat top-up.</li>
                    @endforelse
                </ul>
            </div>
        </div>
    </div>
</div>

@if ($paymentReady)
    <script src="{{ $snapJsUrl }}" data-client-key="{{ $clientKey }}"></script>
@endif
<script>
    function showRefundGuideModal(orderId, amount, reason, instruction) {
        if (typeof window.modalAlert === 'function') {
            window.modalAlert({
                title: 'Informasi Penolakan & Pengembalian Dana',
                badge: 'INFO REFUND',
                type: 'warning',
                confirmText: 'Mengerti',
                message: `Order ID: ${orderId}\nNominal: ${amount}\n\nAlasan Penolakan Admin:\n${reason}\n\nCara Pengembalian Dana:\n${instruction}`,
            });
        }
    }

    (function () {
        const CSRF = @json(csrf_token());
        const URLS = {
            quote: @json(route('topup.quote')),
            store: @json(route('topup.store')),
            sync: (orderId) => @json(url('/topup')) + '/' + encodeURIComponent(orderId) + '/sync',
        };
        const amountInput = document.getElementById('amountInput');
        const quoteBox = document.getElementById('quoteBox');
        const payBtn = document.getElementById('payBtn');
        const messageBox = document.getElementById('topupMessage');
        const rupiah = (n) => new Intl.NumberFormat('id-ID').format(n);

        let currentQuote = null;
        let idempotencyKey = null;
        let debounceTimer = null;

        function showMessage(text, type = 'info') {
            const palette = { error: 'bg-rose-50 border-rose-600 text-rose-900', success: 'bg-[#f0fdf9] border-[#3cd9b3] text-teal-950', info: 'bg-sky-50 border-sky-600 text-sky-900' };
            messageBox.className = 'p-4 border text-xs font-medium ' + (palette[type] || palette.info);
            messageBox.textContent = text;
        }

        async function api(url, options = {}) {
            const response = await fetch(url, {
                method: 'POST',
                headers: { 'Content-Type': 'application/json', 'Accept': 'application/json', 'X-CSRF-TOKEN': CSRF, ...(options.headers || {}) },
                body: JSON.stringify(options.body || {}),
            });
            const data = await response.json().catch(() => ({}));
            if (!response.ok) {
                const firstError = data.errors ? Object.values(data.errors)[0][0] : null;
                throw new Error(firstError || data.message || 'Terjadi kesalahan (' + response.status + ').');
            }
            return data;
        }

        async function requestQuote() {
            const amount = parseInt(amountInput.value, 10);
            currentQuote = null;
            idempotencyKey = null;
            payBtn.disabled = true;

            if (!amount) { quoteBox.classList.add('hidden'); return; }

            try {
                const quote = await api(URLS.quote, { body: { amount } });
                currentQuote = quote;
                idempotencyKey = (crypto.randomUUID && crypto.randomUUID()) || String(Date.now()) + Math.random().toString(16).slice(2);
                document.getElementById('qBase').textContent = rupiah(quote.base_tokens);
                document.getElementById('qBonus').textContent = '+' + rupiah(quote.bonus_tokens);
                document.getElementById('qPromo').textContent = quote.promotion ? '(' + quote.promotion + ')' : '';
                document.getElementById('qTotal').textContent = rupiah(quote.total_tokens) + ' token';
                const remainder = document.getElementById('qRemainder');
                remainder.classList.toggle('hidden', !quote.rounding_remainder_idr);
                remainder.textContent = quote.rounding_remainder_idr ? 'Sisa Rp' + rupiah(quote.rounding_remainder_idr) + ' tidak terkonversi (pembulatan ke bawah).' : '';
                quoteBox.classList.remove('hidden');
                payBtn.disabled = false;
                messageBox.className = 'hidden';
            } catch (error) {
                quoteBox.classList.add('hidden');
                showMessage(error.message, 'error');
            }
        }

        function scheduleQuote() {
            clearTimeout(debounceTimer);
            debounceTimer = setTimeout(requestQuote, 350);
        }

        async function syncOrder(orderId) {
            try {
                const result = await api(URLS.sync(orderId));
                document.getElementById('walletBalance').textContent = rupiah(result.balance);
                if (result.status === 'CREDITED') {
                    showMessage('Pembayaran berhasil! ' + rupiah(result.total_tokens) + ' token telah masuk ke dompet Anda.', 'success');
                    setTimeout(() => window.location.reload(), 1800);
                } else if (result.status === 'REVIEW') {
                    showMessage('Pembayaran diterima dan sedang ditinjau oleh admin. Token akan masuk setelah disetujui.', 'info');
                } else if (result.is_rejected_by_admin) {
                    showMessage('Top-up ' + result.order_id + ' ditolak saat review (' + result.rejection_reason + '). ' + (result.refund_instruction || ''), 'error');
                    showRefundGuideModal(result.order_id, '', result.rejection_reason || '-', result.refund_instruction || '');
                } else {
                    showMessage('Status pembayaran: ' + result.status_label + '. Token masuk otomatis setelah pembayaran terkonfirmasi.', 'info');
                }
            } catch (error) {
                showMessage(error.message, 'error');
            }
        }

        async function pay() {
            if (!currentQuote) return;
            payBtn.disabled = true;
            try {
                const order = await api(URLS.store, { body: { quote_id: currentQuote.quote_id }, headers: { 'Idempotency-Key': idempotencyKey } });
                if (order.message) showMessage(order.message, 'info');
                if (!window.snap) throw new Error('Snap.js Midtrans belum termuat.');
                window.snap.pay(order.snap_token, {
                    onSuccess: () => syncOrder(order.order_id),
                    onPending: () => syncOrder(order.order_id),
                    onError: () => { showMessage('Pembayaran gagal. Silakan coba lagi.', 'error'); syncOrder(order.order_id); },
                    onClose: () => { syncOrder(order.order_id); },
                });
            } catch (error) {
                showMessage(error.message, 'error');
                payBtn.disabled = false;
            }
        }

        document.querySelectorAll('.preset-btn').forEach((btn) => btn.addEventListener('click', () => {
            amountInput.value = btn.dataset.amount;
            requestQuote();
        }));
        amountInput.addEventListener('input', scheduleQuote);
        payBtn.addEventListener('click', pay);
    })();
</script>
@endsection
