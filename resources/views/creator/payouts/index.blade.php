@extends('layouts.app')
@section('title', 'Penukaran Token & Riwayat Pencairan - Studio Creator')

@section('content')
<div class="space-y-10">
    @if (session('success'))
        <x-alert type="success">{{ session('success') }}</x-alert>
    @endif
    @if (session('error'))
        <x-alert type="error">{{ session('error') }}</x-alert>
    @endif
    @if ($errors->any())
        <x-alert type="error">
            <ul class="list-disc list-inside space-y-0.5">
                @foreach ($errors->all() as $error)
                    <li>{{ $error }}</li>
                @endforeach
            </ul>
        </x-alert>
    @endif

    @if ($wallet->is_frozen)
        <x-alert type="error" :dismissible="false">
            Dompet token Anda saat ini sedang dibekukan sementara untuk peninjauan keamanan. Pengajuan penukaran baru dinonaktifkan hingga audit selesai oleh Superadmin.
        </x-alert>
    @endif

    <!-- Header & Alur 4 Langkah -->
    <div class="border border-black dark:border-[#2e2e33] bg-white dark:bg-[#141416] p-6 sm:p-8 lg:p-10">
        <div class="flex flex-col lg:flex-row justify-between items-start lg:items-center gap-6 pb-6 border-b border-black dark:border-[#2e2e33]">
            <div class="max-w-2xl">
                <div class="flex items-center gap-2 mb-3 flex-wrap">
                    <x-badge variant="mint">CREATOR ROYALTIES</x-badge>
                    <span class="font-mono text-xs text-neutral-500 uppercase tracking-wider">TOKEN EXCHANGE &amp; DISBURSEMENT</span>
                </div>
                <h1 class="text-3xl sm:text-4xl text-black dark:text-white tracking-tight mb-2">
                    <span class="font-sans font-light">Penukaran</span>
                    <span class="font-serif italic font-normal ml-1">Token Kreator.</span>
                </h1>
                <p class="font-sans font-light text-neutral-600 dark:text-neutral-400 text-sm sm:text-base leading-relaxed">
                    Tukarkan saldo token royalti dari penggunaan bingkai berbayar karya Anda menjadi pencairan dana ke rekening bank atau e-wallet terdaftar.
                </p>
            </div>
            <div class="shrink-0">
                <x-button variant="secondary" size="sm" href="{{ route('creator.dashboard') }}">
                    &larr; Kembali ke Studio
                </x-button>
            </div>
        </div>

        <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-4 pt-6 text-xs">
            <div class="border border-neutral-300 dark:border-neutral-800 p-4 bg-neutral-50 dark:bg-[#18181b]">
                <div class="font-mono text-[10px] text-neutral-500 uppercase mb-1">LANGKAH 01</div>
                <div class="font-medium text-black dark:text-white mb-1">Kreator Request Poin</div>
                <p class="text-neutral-600 dark:text-neutral-400 font-light">Ajukan jumlah token &amp; detail rekening tujuan transfer.</p>
            </div>
            <div class="border border-neutral-300 dark:border-neutral-800 p-4 bg-neutral-50 dark:bg-[#18181b]">
                <div class="font-mono text-[10px] text-neutral-500 uppercase mb-1">LANGKAH 02</div>
                <div class="font-medium text-black dark:text-white mb-1">Approval &amp; Auto-Potong</div>
                <p class="text-neutral-600 dark:text-neutral-400 font-light">Admin memverifikasi &amp; menyetujui; saldo token otomatis dipotong.</p>
            </div>
            <div class="border border-neutral-300 dark:border-neutral-800 p-4 bg-neutral-50 dark:bg-[#18181b]">
                <div class="font-mono text-[10px] text-neutral-500 uppercase mb-1">LANGKAH 03</div>
                <div class="font-medium text-black dark:text-white mb-1">Transfer Manual Admin</div>
                <p class="text-neutral-600 dark:text-neutral-400 font-light">Tim SEFRAME mentransfer dana Rupiah ke rekening tujuan Anda.</p>
            </div>
            <div class="border border-neutral-300 dark:border-neutral-800 p-4 bg-neutral-50 dark:bg-[#18181b]">
                <div class="font-mono text-[10px] text-neutral-500 uppercase mb-1">LANGKAH 04</div>
                <div class="font-medium text-black dark:text-white mb-1">Bukti Transfer Tersedia</div>
                <p class="text-neutral-600 dark:text-neutral-400 font-light">Status berubah menjadi Ditransfer beserta bukti resi yang dapat diunduh.</p>
            </div>
        </div>
    </div>

    <!-- 4 Kartu Metrik Saldo -->
    <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-4 sm:gap-6">
        <x-stat-card
            title="SALDO SIAP DITUKARKAN"
            :value="number_format($balance['available_tokens'], 0, ',', '.') . ' Token'"
            :subtext="'Saldo Dompet: ' . number_format($balance['wallet_balance'], 0, ',', '.') . ' • Antrean: ' . number_format($balance['reserved_pending'], 0, ',', '.')"
            :badge="$balance['available_tokens'] >= $minTokens ? 'SIAP CAIR' : 'MIN ' . $minTokens . ' TOKEN'"
            :badgeType="$balance['available_tokens'] >= $minTokens ? 'mint' : 'mono'"
            :footer="'ESTIMASI: RP' . number_format(intdiv($balance['available_tokens'] * $rateSnapshot['idr_units'], max(1, $rateSnapshot['token_units'])), 0, ',', '.')"
        />

        <x-stat-card
            title="KURS KONVERSI AKTIF"
            :value="$rateSnapshot['label']"
            subtext="Ditetapkan melalui tata kelola kurs SEFRAME"
            badge="LOCKED SNAPSHOT"
            badgeType="mono"
            :footer="'MINIMAL PENUKARAN: ' . $minTokens . ' TOKEN'"
        />

        <x-stat-card
            title="TOKEN TELAH DITUKARKAN"
            :value="number_format($totalRedeemedTokens, 0, ',', '.') . ' Token'"
            :subtext="$approvedAwaitingTransferCount > 0 ? $approvedAwaitingTransferCount . ' disetujui & sedang proses transfer' : 'Seluruh pengajuan disetujui'"
            :badge="$approvedAwaitingTransferCount > 0 ? 'PROSES TRANSFER' : 'TERCATAT'"
            :badgeType="$approvedAwaitingTransferCount > 0 ? 'mint' : 'mono'"
            footer="AUTO-DEDUCT SAAT APPROVAL"
        />

        <x-stat-card
            title="TOTAL DANA DITERIMA"
            :value="'Rp' . number_format($totalTransferredIdr, 0, ',', '.')"
            subtext="Akumulasi transfer manual yang telah selesai"
            badge="SETTLED"
            badgeType="mint"
            footer="DILENGKAPI BUKTI TRANSFER"
        />
    </div>

    <!-- Form Pengajuan & Ringkasan Rekening -->
    <div class="grid grid-cols-1 lg:grid-cols-12 gap-8 items-start">
        <div class="lg:col-span-5 border border-black dark:border-[#2e2e33] bg-white dark:bg-[#141416] p-6 sm:p-8">
            <div class="pb-4 mb-6 border-b border-black dark:border-[#2e2e33]">
                <x-badge variant="mint" class="mb-2">FORM PENGAJUAN</x-badge>
                <h2 class="font-sans font-medium text-lg text-black dark:text-white">Ajukan Penukaran Token</h2>
                <p class="text-xs text-neutral-500 mt-1">Saldo token baru akan dipotong otomatis setelah pengajuan disetujui Admin.</p>
            </div>

            <form id="payout-request-form" method="POST" action="{{ route('creator.payouts.store') }}" class="space-y-5">
                @csrf

                <div>
                    <div class="flex items-center justify-between mb-2">
                        <label for="tokens_requested" class="font-mono text-[11px] uppercase tracking-wider font-semibold text-neutral-700 dark:text-neutral-300">
                            Jumlah Token Ditukarkan
                        </label>
                        <button
                            type="button"
                            onclick="setMaxAvailableTokens({{ $balance['available_tokens'] }})"
                            class="font-mono text-[10px] underline text-teal-700 dark:text-[#3cd9b3] cursor-pointer"
                        >
                            Gunakan Maksimal ({{ number_format($balance['available_tokens'], 0, ',', '.') }})
                        </button>
                    </div>
                    <input
                        type="number"
                        id="tokens_requested"
                        name="tokens_requested"
                        min="{{ $minTokens }}"
                        max="{{ max($minTokens, $balance['available_tokens']) }}"
                        step="1"
                        value="{{ old('tokens_requested', min(max($minTokens, $balance['available_tokens']), max($minTokens, 10))) }}"
                        required
                        class="w-full px-4 py-3 text-sm font-mono bg-white dark:bg-[#18181b] border border-black dark:border-neutral-700 outline-none focus:ring-1 focus:ring-black"
                    />
                    <div class="mt-2.5 p-3.5 border border-neutral-300 dark:border-neutral-800 bg-neutral-50 dark:bg-[#18181b] flex items-center justify-between text-xs">
                        <span class="text-neutral-600 dark:text-neutral-400">Estimasi Dana Diterima:</span>
                        <strong id="estimated-idr-output" class="font-mono text-sm text-teal-800 dark:text-[#3cd9b3]">Rp0</strong>
                    </div>
                    <p id="tokens-balance-error" class="hidden mt-2 text-xs font-mono font-semibold text-rose-700 dark:text-rose-400 bg-rose-50 dark:bg-rose-950/40 border border-rose-500 px-3 py-2" role="alert"></p>
                </div>

                <div>
                    <label for="bank_name" class="block font-mono text-[11px] uppercase tracking-wider font-semibold text-neutral-700 dark:text-neutral-300 mb-2">
                        Bank / E-Wallet Tujuan
                    </label>
                    @php
                        $selectedBank = old('bank_name', $lastPayout?->bank_name ?? 'BCA');
                        $bankOptions = ['BCA', 'Mandiri', 'BRI', 'BNI', 'BSI', 'CIMB Niaga', 'Bank Jago', 'SeaBank', 'Permata', 'GoPay', 'OVO', 'DANA', 'ShopeePay'];
                    @endphp
                    <select
                        id="bank_name"
                        name="bank_name"
                        required
                        class="w-full px-4 py-3 text-xs font-mono bg-white dark:bg-[#18181b] border border-black dark:border-neutral-700 outline-none focus:ring-1 focus:ring-black"
                    >
                        @foreach ($bankOptions as $option)
                            <option value="{{ $option }}" @selected($selectedBank === $option)>{{ $option }}</option>
                        @endforeach
                    </select>
                </div>

                <div>
                    <label for="account_number" class="block font-mono text-[11px] uppercase tracking-wider font-semibold text-neutral-700 dark:text-neutral-300 mb-2">
                        Nomor Rekening / Nomor Akun
                    </label>
                    <input
                        type="text"
                        id="account_number"
                        name="account_number"
                        value="{{ old('account_number', $lastPayout?->account_number) }}"
                        placeholder="Contoh: 1234567890"
                        required
                        class="w-full px-4 py-3 text-xs font-mono bg-white dark:bg-[#18181b] border border-black dark:border-neutral-700 outline-none focus:ring-1 focus:ring-black"
                    />
                </div>

                <div>
                    <label for="account_holder_name" class="block font-mono text-[11px] uppercase tracking-wider font-semibold text-neutral-700 dark:text-neutral-300 mb-2">
                        Nama Pemilik Rekening (Sesuai Buku Tabungan)
                    </label>
                    <input
                        type="text"
                        id="account_holder_name"
                        name="account_holder_name"
                        value="{{ old('account_holder_name', $lastPayout?->account_holder_name ?? auth()->user()->name) }}"
                        placeholder="Nama lengkap pemilik rekening"
                        required
                        class="w-full px-4 py-3 text-xs bg-white dark:bg-[#18181b] border border-black dark:border-neutral-700 outline-none focus:ring-1 focus:ring-black"
                    />
                </div>

                <div>
                    <label for="creator_note" class="block font-mono text-[11px] uppercase tracking-wider font-semibold text-neutral-700 dark:text-neutral-300 mb-2">
                        Catatan Tambahan (Opsional)
                    </label>
                    <textarea
                        id="creator_note"
                        name="creator_note"
                        rows="2"
                        maxlength="255"
                        placeholder="Contoh: Cabang KCU Malang / konfirmasi pencairan mingguan"
                        class="w-full p-3.5 text-xs bg-white dark:bg-[#18181b] border border-black dark:border-neutral-700 outline-none focus:ring-1 focus:ring-black"
                    >{{ old('creator_note') }}</textarea>
                </div>

                <x-button
                    id="payout-submit-btn"
                    type="submit"
                    class="w-full justify-center"
                    :disabled="$wallet->is_frozen || $balance['available_tokens'] < $minTokens"
                >
                    Kirim Permintaan Penukaran Token
                </x-button>

                @if ($balance['available_tokens'] < $minTokens)
                    <p class="text-[11px] text-neutral-500 font-mono text-center">
                        Saldo bebas minimal {{ $minTokens }} token diperlukan untuk mengajukan penukaran.
                    </p>
                @endif
            </form>
        </div>

        <!-- Tabel History Penukaran Token -->
        <div class="lg:col-span-7 border border-black dark:border-[#2e2e33] bg-white dark:bg-[#141416]">
            <div class="px-6 py-5 border-b border-black dark:border-[#2e2e33] flex flex-col sm:flex-row sm:items-center justify-between gap-2">
                <div>
                    <h2 class="font-medium text-lg text-black dark:text-white">Riwayat Penukaran Token</h2>
                    <p class="text-xs text-neutral-500">Pantau status approval, pemotongan token, dan unduh bukti transfer Admin</p>
                </div>
                <x-badge variant="mono">{{ $history->total() }} PENGAJUAN</x-badge>
            </div>

            <div class="overflow-x-auto p-6">
                <table class="w-full text-left text-xs">
                    <thead>
                        <tr class="border-b border-black dark:border-neutral-700 font-mono text-neutral-500 uppercase bg-neutral-50 dark:bg-[#18181b]">
                            <th class="py-3.5 px-4">Kode &amp; Tanggal</th>
                            <th class="py-3.5 px-4">Token &amp; Nilai</th>
                            <th class="py-3.5 px-4">Tujuan Transfer</th>
                            <th class="py-3.5 px-4">Status</th>
                            <th class="py-3.5 px-4 text-right">Bukti Transfer</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-neutral-200 dark:divide-neutral-800">
                        @forelse ($history as $item)
                            <tr>
                                <td class="py-4 px-4 font-mono align-top">
                                    <div class="font-semibold text-black dark:text-white">{{ $item->payout_code }}</div>
                                    <div class="text-[10px] text-neutral-500 mt-0.5">{{ $item->created_at->format('d M Y H:i') }}</div>
                                </td>
                                <td class="py-4 px-4 font-mono align-top">
                                    <div class="font-semibold text-black dark:text-white">{{ number_format($item->tokens_requested, 0, ',', '.') }} Token</div>
                                    <div class="text-[11px] text-teal-700 dark:text-[#3cd9b3]">Rp{{ number_format($item->amount_idr, 0, ',', '.') }}</div>
                                </td>
                                <td class="py-4 px-4 align-top">
                                    <div class="font-mono font-semibold text-black dark:text-white">{{ $item->bank_name }} &bull; {{ $item->account_number }}</div>
                                    <div class="text-[11px] text-neutral-500">a.n. {{ $item->account_holder_name }}</div>
                                </td>
                                <td class="py-4 px-4 align-top">
                                    <x-badge :variant="$item->status->badgeVariant()">
                                        {{ $item->status->label() }}
                                    </x-badge>
                                    @if ($item->status->value === 'APPROVED')
                                        <div class="text-[10px] font-mono text-neutral-600 dark:text-neutral-400 mt-1">
                                            Token dipotong otomatis pada {{ $item->approved_at?->format('d M H:i') }}
                                        </div>
                                    @elseif ($item->status->value === 'TRANSFERRED')
                                        <div class="text-[10px] font-mono text-teal-700 dark:text-[#3cd9b3] mt-1">
                                            Ditransfer {{ $item->transferred_at?->format('d M Y H:i') }}
                                        </div>
                                    @elseif ($item->status->value === 'REJECTED' && $item->rejection_reason)
                                        <div class="text-[10px] text-rose-700 dark:text-rose-400 mt-1 max-w-xs">
                                            Alasan: {{ $item->rejection_reason }}
                                        </div>
                                    @endif
                                    @if ($item->admin_note)
                                        <div class="text-[10px] text-neutral-500 mt-1 max-w-xs">
                                            Catatan Admin: {{ $item->admin_note }}
                                        </div>
                                    @endif
                                </td>
                                <td class="py-4 px-4 text-right align-top whitespace-nowrap">
                                    @if ($item->status->value === 'TRANSFERRED' && $item->hasProof())
                                        <x-button
                                            size="sm"
                                            variant="secondary"
                                            type="button"
                                            onclick="openProofPreviewModal(
                                                '{{ $item->payout_code }}',
                                                'Rp{{ number_format($item->amount_idr, 0, ',', '.') }} ({{ number_format($item->tokens_requested, 0, ',', '.') }} Token)',
                                                '{{ addslashes($item->bank_name . ' • ' . $item->account_number . ' a.n. ' . $item->account_holder_name) }}',
                                                '{{ addslashes($item->transfer_reference ?? '-') }}',
                                                '{{ $item->transferred_at?->format('d M Y H:i') ?? '-' }}',
                                                '{{ route('creator.payouts.proof', $item) }}',
                                                '{{ route('creator.payouts.proof', ['payout' => $item, 'download' => 1]) }}'
                                            )"
                                        >
                                            Lihat Bukti Transfer
                                        </x-button>
                                    @elseif ($item->status->value === 'APPROVED')
                                        <span class="font-mono text-[10px] text-neutral-500">Menunggu Bukti Admin</span>
                                    @else
                                        <span class="font-mono text-[10px] text-neutral-400">-</span>
                                    @endif
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="5" class="py-8 text-center text-neutral-400">
                                    Belum ada riwayat penukaran token. Ajukan penukaran melalui formulir di samping.
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>

                @if ($history->hasPages())
                    <div class="mt-6 pt-4 border-t border-neutral-200 dark:border-neutral-800">
                        {{ $history->links() }}
                    </div>
                @endif
            </div>
        </div>
    </div>

    <!-- Riwayat Mutasi Token Dompet Kreator (Masuk & Keluar) -->
    <div class="border border-black dark:border-[#2e2e33] bg-white dark:bg-[#141416]">
        <div class="px-6 py-4 border-b border-black dark:border-[#2e2e33] flex items-center justify-between">
            <div>
                <h2 class="font-medium text-base text-black dark:text-white">Mutasi Token Dompet Anda (15 Aktivitas Terakhir)</h2>
                <p class="text-xs text-neutral-500">Catatan buku besar (append-only ledger) untuk setiap token masuk dan keluar pada akun Anda</p>
            </div>
            <x-badge variant="mint">AUDITABLE LEDGER</x-badge>
        </div>

        <div class="overflow-x-auto p-6">
            <table class="w-full text-left text-xs">
                <thead>
                    <tr class="border-b border-black dark:border-neutral-700 font-mono text-neutral-500 uppercase bg-neutral-50 dark:bg-[#18181b]">
                        <th class="py-3 px-4">Waktu</th>
                        <th class="py-3 px-4">Kategori Mutasi</th>
                        <th class="py-3 px-4">Keterangan Referensi</th>
                        <th class="py-3 px-4">Arah</th>
                        <th class="py-3 px-4 text-right">Jumlah</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-neutral-200 dark:divide-neutral-800">
                    @forelse ($recentLedger as $entry)
                        @php
                            $isIn = $entry->isTokenIn();
                            $refText = $entry->ref_type . ($entry->ref_id ? ' #' . $entry->ref_id : '');
                            if ($entry->ref_type === 'PHOTO_SESSION' && isset($references['sessions'][$entry->ref_id])) {
                                $s = $references['sessions'][$entry->ref_id];
                                $refText = 'Sesi ' . $s->session_code . ($s->frame ? ' (' . $s->frame->title . ')' : '');
                            } elseif ($entry->ref_type === 'CREATOR_PAYOUT' && isset($references['payouts'][$entry->ref_id])) {
                                $p = $references['payouts'][$entry->ref_id];
                                $refText = 'Penukaran ' . $p->payout_code . ' (' . $p->bank_name . ')';
                            } elseif ($entry->topup) {
                                $refText = 'Order ' . $entry->topup->order_id;
                            }
                        @endphp
                        <tr>
                            <td class="py-3 px-4 font-mono text-neutral-500">{{ $entry->created_at?->format('d M Y H:i') }}</td>
                            <td class="py-3 px-4 font-medium text-black dark:text-white">{{ $entry->categoryLabel() }}</td>
                            <td class="py-3 px-4 font-mono text-neutral-600 dark:text-neutral-400">{{ $refText }}</td>
                            <td class="py-3 px-4">
                                <x-badge :variant="$isIn ? 'mint' : 'mono'">
                                    {{ $isIn ? 'TOKEN MASUK' : 'TOKEN KELUAR' }}
                                </x-badge>
                            </td>
                            <td class="py-3 px-4 text-right font-mono font-semibold {{ $isIn ? 'text-teal-700 dark:text-[#3cd9b3]' : 'text-rose-700 dark:text-rose-400' }}">
                                {{ $isIn ? '+' : '-' }}{{ number_format($entry->amount, 0, ',', '.') }} Token
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="5" class="py-6 text-center text-neutral-400">Belum ada mutasi token tercatat pada dompet Anda.</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>

    <!-- Modal Pratinjau Bukti Transfer Admin -->
    <div id="modal-proof-preview" class="fixed inset-0 z-50 hidden items-center justify-center p-4 bg-black/70 backdrop-blur-xs">
        <div class="bg-white dark:bg-[#141416] border border-black dark:border-neutral-700 max-w-lg w-full p-6 sm:p-8 flex flex-col max-h-[90vh] overflow-y-auto">
            <div class="flex items-center justify-between pb-3.5 border-b border-black dark:border-neutral-700 mb-5">
                <div class="flex items-center gap-2">
                    <x-badge variant="mint">BUKTI TRANSFER RESMI</x-badge>
                    <h3 id="proof-modal-code" class="font-mono font-semibold text-sm text-black dark:text-white"></h3>
                </div>
                <button type="button" onclick="closeProofPreviewModal()" class="w-7 h-7 rounded-full border border-black dark:border-neutral-600 flex items-center justify-center text-sm hover:bg-black hover:text-white transition cursor-pointer">&times;</button>
            </div>

            <div class="border border-neutral-300 dark:border-neutral-800 bg-neutral-50 dark:bg-[#18181b] p-4 text-xs space-y-1.5 mb-5">
                <div class="flex justify-between gap-2"><span class="text-neutral-500">Nominal &amp; Token</span><strong id="proof-modal-amount" class="font-mono text-black dark:text-white"></strong></div>
                <div class="flex justify-between gap-2"><span class="text-neutral-500">Rekening Tujuan</span><span id="proof-modal-bank" class="font-mono text-right text-black dark:text-white"></span></div>
                <div class="flex justify-between gap-2"><span class="text-neutral-500">Referensi Transfer</span><span id="proof-modal-ref" class="font-mono text-black dark:text-white"></span></div>
                <div class="flex justify-between gap-2"><span class="text-neutral-500">Waktu Konfirmasi</span><span id="proof-modal-time" class="font-mono text-black dark:text-white"></span></div>
            </div>

            <div class="border border-black dark:border-neutral-700 bg-neutral-100 dark:bg-black p-3 flex items-center justify-center mb-5 min-h-[220px]">
                <img id="proof-modal-img" src="" alt="Bukti Transfer Pencairan Token" class="max-h-[380px] w-auto object-contain" />
            </div>

            <div class="flex gap-3">
                <x-button variant="secondary" class="flex-1 justify-center" type="button" onclick="closeProofPreviewModal()">Tutup</x-button>
                <a id="proof-modal-download" href="#" class="btn-primary btn-md flex-1 justify-center text-center">Unduh Bukti Transfer</a>
            </div>
        </div>
    </div>
</div>

<script>
    const rateTokenUnits = {{ (int) $rateSnapshot['token_units'] }};
    const rateIdrUnits = {{ (int) $rateSnapshot['idr_units'] }};
    const minPayoutTokens = {{ (int) $minTokens }};
    const availablePayoutTokens = {{ (int) $balance['available_tokens'] }};
    const isWalletFrozen = @json((bool) $wallet->is_frozen);
    const payoutForm = document.getElementById('payout-request-form');
    const tokensInput = document.getElementById('tokens_requested');
    const idrOutput = document.getElementById('estimated-idr-output');
    const balanceErrorEl = document.getElementById('tokens-balance-error');
    const submitBtn = document.getElementById('payout-submit-btn');

    function updateEstimatedIdr() {
        if (!tokensInput || !idrOutput) return true;

        const rawVal = String(tokensInput.value || '').trim();
        const val = Math.max(0, parseInt(rawVal || '0', 10) || 0);
        const idr = rateTokenUnits > 0 ? Math.floor((val * rateIdrUnits) / rateTokenUnits) : 0;

        const exceedsBalance = val > availablePayoutTokens;
        const belowMin = rawVal !== '' && val < minPayoutTokens;
        const isInvalid = isWalletFrozen || availablePayoutTokens < minPayoutTokens || exceedsBalance || belowMin;

        if (exceedsBalance) {
            tokensInput.classList.remove('border-black', 'dark:border-neutral-700', 'focus:ring-black');
            tokensInput.classList.add('border-rose-600', 'focus:ring-rose-500');
            idrOutput.textContent = 'Melebihi Saldo';
            idrOutput.classList.remove('text-teal-800', 'dark:text-[#3cd9b3]');
            idrOutput.classList.add('text-rose-600', 'dark:text-rose-400');
            if (balanceErrorEl) {
                balanceErrorEl.textContent = `Ditolak otomatis: jumlah penukaran (${val.toLocaleString('id-ID')} token) melebihi saldo yang Anda miliki (${availablePayoutTokens.toLocaleString('id-ID')} token).`;
                balanceErrorEl.classList.remove('hidden');
            }
        } else if (belowMin) {
            tokensInput.classList.remove('border-black', 'dark:border-neutral-700', 'focus:ring-black');
            tokensInput.classList.add('border-rose-600', 'focus:ring-rose-500');
            idrOutput.textContent = 'Rp' + idr.toLocaleString('id-ID');
            idrOutput.classList.remove('text-teal-800', 'dark:text-[#3cd9b3]');
            idrOutput.classList.add('text-rose-600', 'dark:text-rose-400');
            if (balanceErrorEl) {
                balanceErrorEl.textContent = `Ditolak otomatis: minimal penukaran adalah ${minPayoutTokens.toLocaleString('id-ID')} token.`;
                balanceErrorEl.classList.remove('hidden');
            }
        } else {
            tokensInput.classList.add('border-black', 'dark:border-neutral-700', 'focus:ring-black');
            tokensInput.classList.remove('border-rose-600', 'focus:ring-rose-500');
            idrOutput.textContent = 'Rp' + idr.toLocaleString('id-ID');
            idrOutput.classList.add('text-teal-800', 'dark:text-[#3cd9b3]');
            idrOutput.classList.remove('text-rose-600', 'dark:text-rose-400');
            if (balanceErrorEl) {
                balanceErrorEl.textContent = '';
                balanceErrorEl.classList.add('hidden');
            }
        }

        if (submitBtn) {
            submitBtn.disabled = isInvalid;
            submitBtn.classList.toggle('opacity-50', isInvalid);
            submitBtn.classList.toggle('cursor-not-allowed', isInvalid);
        }

        return !isInvalid;
    }

    function setMaxAvailableTokens(maxVal) {
        if (!tokensInput) return;
        tokensInput.value = Math.max(0, maxVal);
        updateEstimatedIdr();
    }

    if (tokensInput) {
        tokensInput.addEventListener('input', updateEstimatedIdr);
        tokensInput.addEventListener('change', updateEstimatedIdr);
        updateEstimatedIdr();
    }

    if (payoutForm) {
        payoutForm.addEventListener('submit', (e) => {
            if (!updateEstimatedIdr()) {
                e.preventDefault();
                tokensInput?.focus();
            }
        });
    }

    function openProofPreviewModal(code, amount, bank, ref, time, imgUrl, downloadUrl) {
        const modal = document.getElementById('modal-proof-preview');
        document.getElementById('proof-modal-code').textContent = code;
        document.getElementById('proof-modal-amount').textContent = amount;
        document.getElementById('proof-modal-bank').textContent = bank;
        document.getElementById('proof-modal-ref').textContent = ref;
        document.getElementById('proof-modal-time').textContent = time;
        document.getElementById('proof-modal-img').src = imgUrl;
        document.getElementById('proof-modal-download').href = downloadUrl;
        modal.classList.remove('hidden');
        modal.classList.add('flex');
    }

    function closeProofPreviewModal() {
        const modal = document.getElementById('modal-proof-preview');
        modal.classList.add('hidden');
        modal.classList.remove('flex');
    }
</script>
@endsection
