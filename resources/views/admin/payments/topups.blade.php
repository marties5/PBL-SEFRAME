@extends('layouts.app')
@section('title', 'Transaksi Top-Up')

@section('content')
<div class="space-y-8">
    @include('admin.payments._nav')

    @if ($reviewCount > 0)
        <x-alert type="warning">
            {{ $reviewCount }} top-up bernilai besar menunggu review manual sebelum token dikreditkan. Jika ditolak, kuota promo dilepas otomatis dan pengembalian dana ke klien dilakukan melalui Dashboard Midtrans (MAP) / rekonsiliasi bank.
        </x-alert>
    @endif

    @if ($errors->any())
        <x-alert type="error">
            {{ $errors->first() }}
        </x-alert>
    @endif

    <div class="border border-black bg-white">
        <div class="px-6 py-4 border-b border-black"><h2 class="font-medium text-base">50 Transaksi Terakhir</h2></div>
        <div class="overflow-x-auto p-6">
            <table class="w-full text-left text-xs">
                <thead>
                    <tr class="border-b border-black font-mono text-neutral-500 uppercase bg-neutral-50">
                        <th class="py-3.5 px-4">Order</th><th class="py-3.5 px-4">User</th><th class="py-3.5 px-4">Nominal</th>
                        <th class="py-3.5 px-4">Token (dasar + bonus)</th><th class="py-3.5 px-4">Metode</th><th class="py-3.5 px-4">Status</th><th class="py-3.5 px-4 text-right">Aksi</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-neutral-200">
                    @forelse ($topups as $topup)
                        <tr>
                            <td class="py-3.5 px-4 font-mono">
                                {{ $topup->order_id }}
                                <div class="text-[10px] text-neutral-500">{{ $topup->created_at->format('d M Y H:i') }}</div>
                            </td>
                            <td class="py-3.5 px-4">
                                {{ $topup->user?->name }}
                                <div class="text-[10px] text-neutral-500 font-mono">{{ $topup->user?->email }}</div>
                            </td>
                            <td class="py-3.5 px-4 font-mono">Rp{{ number_format($topup->amount, 0, ',', '.') }}</td>
                            <td class="py-3.5 px-4 font-mono">{{ $topup->total_tokens }} ({{ $topup->base_tokens }} + {{ $topup->bonus_tokens }})</td>
                            <td class="py-3.5 px-4 font-mono">{{ $topup->payment_type ?? '-' }}</td>
                            <td class="py-3.5 px-4">
                                <x-badge variant="{{ $topup->status->value === 'CREDITED' ? 'mint' : 'mono' }}">
                                    {{ $topup->displayStatusLabel() }}
                                </x-badge>
                                @if ($topup->rejection_reason)
                                    <div class="text-[10px] text-rose-700 mt-1 max-w-xs">
                                        Alasan: {{ $topup->rejection_reason }}
                                    </div>
                                @endif
                            </td>
                            <td class="py-3.5 px-4 text-right whitespace-nowrap">
                                <div class="inline-flex items-center justify-end gap-2">
                                    @if ($topup->status->value === 'REVIEW')
                                        <x-button
                                            size="sm"
                                            type="button"
                                            onclick="openApproveReviewModal(
                                                '{{ route('admin.payments.topups.approve-review', $topup) }}',
                                                '{{ $topup->order_id }}',
                                                '{{ addslashes($topup->user?->name ?? 'User') }}',
                                                'Rp{{ number_format($topup->amount, 0, ',', '.') }}',
                                                '{{ number_format($topup->total_tokens, 0, ',', '.') }} token ({{ $topup->base_tokens }} dasar + {{ $topup->bonus_tokens }} bonus)',
                                                '{{ $topup->payment_type ?? 'midtrans' }}'
                                            )"
                                        >
                                            Setujui Kredit
                                        </x-button>
                                        <x-button
                                            size="sm"
                                            variant="secondary"
                                            type="button"
                                            class="text-rose-600 border-rose-300 hover:border-rose-600 hover:bg-rose-50"
                                            onclick="openRejectReviewModal(
                                                '{{ route('admin.payments.topups.reject-review', $topup) }}',
                                                '{{ $topup->order_id }}',
                                                '{{ addslashes($topup->user?->name ?? 'User') }}',
                                                'Rp{{ number_format($topup->amount, 0, ',', '.') }}',
                                                '{{ $topup->payment_type ?? 'midtrans' }}'
                                            )"
                                        >
                                            Tolak Review
                                        </x-button>
                                    @elseif ($topup->status->value === 'CREDITED')
                                        <form
                                            method="POST"
                                            action="{{ route('admin.payments.topups.clawback', $topup) }}"
                                            class="inline"
                                            data-confirm-title="Konfirmasi Clawback / Chargeback"
                                            data-confirm="Apakah Anda yakin ingin melakukan Clawback pada Order {{ $topup->order_id }} (Rp{{ number_format($topup->amount, 0, ',', '.') }})?&#10;&#10;• {{ $topup->total_tokens }} token akan dipotong dari dompet user (saldo dapat menjadi negatif).&#10;• Dompet user akan dibekukan (frozen) dan promo ditangguhkan."
                                            data-confirm-danger="true"
                                            data-confirm-button="Ya, Eksekusi Clawback"
                                        >
                                            @csrf
                                            <x-button size="sm" variant="secondary" type="submit">Clawback</x-button>
                                        </form>
                                    @endif
                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr><td colspan="7" class="py-6 text-center text-neutral-400">Belum ada transaksi.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>

    <!-- Modal Validasi Persetujuan (Approval) Top-Up -->
    <div id="modal-approve-review" class="fixed inset-0 z-50 hidden items-center justify-center p-4 bg-black/60 backdrop-blur-xs">
        <div class="bg-white border border-black max-w-md w-full p-6 sm:p-8 flex flex-col">
            <div class="flex items-center justify-between pb-3.5 border-b border-black mb-5">
                <div class="flex items-center gap-2">
                    <x-badge variant="mint">VALIDASI APPROVAL</x-badge>
                    <h3 class="font-sans font-medium text-base text-black">Setujui Kredit Top-Up</h3>
                </div>
                <button type="button" onclick="closeApproveReviewModal()" class="w-7 h-7 rounded-full border border-black flex items-center justify-center text-sm hover:bg-black hover:text-white transition cursor-pointer">&times;</button>
            </div>

            <div class="border border-neutral-300 bg-neutral-50 p-4 sm:p-5 text-xs space-y-2 mb-5">
                <div class="flex justify-between"><span class="text-neutral-500">Order ID</span><strong id="approve-order-id" class="font-mono text-black"></strong></div>
                <div class="flex justify-between"><span class="text-neutral-500">Pengguna</span><strong id="approve-order-user" class="text-black"></strong></div>
                <div class="flex justify-between"><span class="text-neutral-500">Nominal Settlement</span><strong id="approve-order-amount" class="font-mono text-black"></strong></div>
                <div class="flex justify-between"><span class="text-neutral-500">Metode Bayar</span><strong id="approve-order-method" class="font-mono text-black"></strong></div>
                <div class="flex justify-between border-t border-neutral-200 pt-2"><span class="text-neutral-500">Token Dikreditkan</span><strong id="approve-order-tokens" class="font-mono text-teal-800"></strong></div>
            </div>

            <form id="form-approve-review" method="POST" action="">
                @csrf
                <label class="flex items-start gap-2.5 text-xs text-neutral-700 mb-3 cursor-pointer">
                    <input type="checkbox" id="approve-verify-check" class="w-4 h-4 accent-black mt-0.5">
                    <span>Saya telah memverifikasi bahwa dana transaksi ini berstatus <strong>Settlement</strong> di Midtrans dan wajar untuk dikreditkan ke dompet pengguna.</span>
                </label>
                <p id="approve-error-msg" class="hidden text-[11px] text-rose-600 font-medium mb-4">
                    Centang pernyataan verifikasi di atas terlebih dahulu sebelum menyetujui kredit.
                </p>

                <div class="flex gap-3 mt-6">
                    <x-button variant="secondary" class="flex-1" type="button" onclick="closeApproveReviewModal()">Batal</x-button>
                    <x-button class="flex-1 justify-center" type="submit">Konfirmasi &amp; Kreditkan Token</x-button>
                </div>
            </form>
        </div>
    </div>

    <!-- Modal Validasi Penolakan (Rejection) Top-Up & Panduan Pengembalian Dana -->
    <div id="modal-reject-review" class="fixed inset-0 z-50 hidden items-center justify-center p-4 bg-black/60 backdrop-blur-xs">
        <div class="bg-white border border-black max-w-md w-full p-6 sm:p-8 flex flex-col">
            <div class="flex items-center justify-between pb-3.5 border-b border-black mb-5">
                <div class="flex items-center gap-2">
                    <x-badge variant="mono">VALIDASI REJECTION</x-badge>
                    <h3 class="font-sans font-medium text-base text-black">Tolak Top-Up Bernilai Besar</h3>
                </div>
                <button type="button" onclick="closeRejectReviewModal()" class="w-7 h-7 rounded-full border border-black flex items-center justify-center text-sm hover:bg-black hover:text-white transition cursor-pointer">&times;</button>
            </div>

            <div class="text-xs text-neutral-600 space-y-3 mb-5 leading-relaxed">
                <div class="border border-neutral-300 bg-neutral-50 p-4 space-y-1.5">
                    <div class="flex justify-between"><span class="text-neutral-500">Order ID</span><strong id="reject-order-id" class="font-mono text-black"></strong></div>
                    <div class="flex justify-between"><span class="text-neutral-500">Pengguna</span><strong id="reject-order-user" class="text-black"></strong></div>
                    <div class="flex justify-between"><span class="text-neutral-500">Nominal &amp; Metode</span><span><strong id="reject-order-amount" class="font-mono text-black"></strong> (<span id="reject-order-method" class="font-mono"></span>)</span></div>
                </div>

                <div class="border border-amber-300 bg-amber-50/70 p-3.5 text-[11px] text-amber-950">
                    <p class="font-mono font-semibold uppercase mb-1.5">Prosedur Pengembalian Dana (Refund) ke Klien:</p>
                    <ul class="list-disc pl-4 space-y-1.5">
                        <li><strong>Kartu Kredit / GoPay / ShopeePay / QRIS:</strong> Buka Dashboard Midtrans (MAP) &rarr; cari Order ID &rarr; klik <strong>Refund</strong> (dana kembali otomatis ke metode bayar klien).</li>
                        <li><strong>Virtual Account Bank / Minimarket:</strong> Proses transfer pengembalian manual melalui tim Finance ke rekening bank klien setelah dana settlement cair.</li>
                    </ul>
                </div>
            </div>

            <form id="form-reject-review" method="POST" action="">
                @csrf
                <div class="mb-4">
                    <label for="reject-reason-input" class="block font-mono text-[11px] uppercase tracking-wider font-semibold text-neutral-700 mb-2">Alasan Penolakan (Ditampilkan ke User &amp; Audit Log)</label>
                    <textarea id="reject-reason-input" name="reason" rows="2" placeholder="Contoh: Transaksi tidak lolos verifikasi keamanan / permintaan pembatalan" minlength="5" maxlength="255" required
                              class="w-full p-3.5 text-xs bg-white border border-black rounded-[12px] outline-none focus:ring-1 focus:ring-black"></textarea>
                    <p id="reject-error-msg" class="hidden text-[11px] text-rose-600 font-medium mt-1.5">
                        Alasan penolakan wajib diisi (minimal 5 karakter) agar user mendapatkan kejelasan.
                    </p>
                </div>

                <label class="flex items-center gap-2.5 text-xs text-neutral-700 mb-6 cursor-pointer">
                    <input type="checkbox" name="freeze_wallet" value="1" class="w-4 h-4 accent-black">
                    <span>Bekukan dompet user &amp; tangguhkan promo (pilih jika terindikasi fraud)</span>
                </label>

                <div class="flex gap-3">
                    <x-button variant="secondary" class="flex-1" type="button" onclick="closeRejectReviewModal()">Batal</x-button>
                    <x-button class="flex-1 justify-center bg-rose-600 hover:bg-rose-700 border-rose-700 text-white" type="submit">Tolak &amp; Batalkan</x-button>
                </div>
            </form>
        </div>
    </div>

    <script>
        function openApproveReviewModal(actionUrl, orderId, userName, amount, tokensText, method) {
            const modal = document.getElementById('modal-approve-review');
            document.getElementById('form-approve-review').action = actionUrl;
            document.getElementById('approve-order-id').textContent = orderId;
            document.getElementById('approve-order-user').textContent = userName;
            document.getElementById('approve-order-amount').textContent = amount;
            document.getElementById('approve-order-tokens').textContent = tokensText;
            document.getElementById('approve-order-method').textContent = method;
            document.getElementById('approve-verify-check').checked = false;
            document.getElementById('approve-error-msg').classList.add('hidden');
            modal.classList.remove('hidden');
            modal.classList.add('flex');
        }

        function closeApproveReviewModal() {
            const modal = document.getElementById('modal-approve-review');
            modal.classList.add('hidden');
            modal.classList.remove('flex');
        }

        document.getElementById('form-approve-review').addEventListener('submit', function (e) {
            const checked = document.getElementById('approve-verify-check').checked;
            const errorEl = document.getElementById('approve-error-msg');
            if (!checked) {
                e.preventDefault();
                errorEl.classList.remove('hidden');
            }
        });

        function openRejectReviewModal(actionUrl, orderId, userName, amount, method) {
            const modal = document.getElementById('modal-reject-review');
            document.getElementById('form-reject-review').action = actionUrl;
            document.getElementById('reject-order-id').textContent = orderId;
            document.getElementById('reject-order-user').textContent = userName;
            document.getElementById('reject-order-amount').textContent = amount;
            document.getElementById('reject-order-method').textContent = method;
            document.getElementById('reject-reason-input').value = '';
            document.getElementById('reject-error-msg').classList.add('hidden');
            modal.classList.remove('hidden');
            modal.classList.add('flex');
        }

        function closeRejectReviewModal() {
            const modal = document.getElementById('modal-reject-review');
            modal.classList.add('hidden');
            modal.classList.remove('flex');
        }

        document.getElementById('form-reject-review').addEventListener('submit', function (e) {
            const reason = document.getElementById('reject-reason-input').value.trim();
            const errorEl = document.getElementById('reject-error-msg');
            if (reason.length < 5) {
                e.preventDefault();
                errorEl.classList.remove('hidden');
            }
        });
    </script>
</div>
@endsection
