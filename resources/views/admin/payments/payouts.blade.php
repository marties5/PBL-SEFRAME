@extends('layouts.app')
@section('title', 'Penukaran Token Creator - Admin SEFRAME')

@section('content')
<div class="space-y-8">
    @include('admin.payments._nav')

    <!-- 4 Kartu Ringkasan Operasional Pencairan -->
    <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-4 sm:gap-6">
        <x-stat-card
            title="MENUNGGU APPROVAL"
            :value="$pendingCount . ' Pengajuan'"
            :subtext="number_format($pendingTokens, 0, ',', '.') . ' token siap dipotong otomatis'"
            :badge="$pendingCount > 0 ? 'ACTION NEEDED' : 'BERSIH'"
            :badgeType="$pendingCount > 0 ? 'mint' : 'mono'"
            footer="TAHAP 1: VERIFIKASI &amp; AUTO-DEDUCT"
        />

        <x-stat-card
            title="SIAP TRANSFER MANUAL"
            :value="$approvedCount . ' Pencairan'"
            :subtext="'Total: Rp' . number_format($approvedAmountIdr, 0, ',', '.')"
            :badge="$approvedCount > 0 ? 'MENUNGGU BUKTI' : 'SELESAI'"
            :badgeType="$approvedCount > 0 ? 'mint' : 'mono'"
            footer="TAHAP 2: TRANSFER &amp; UPLOAD BUKTI"
        />

        <x-stat-card
            title="SELESAI DITRANSFER"
            :value="'Rp' . number_format($transferredAmountIdr, 0, ',', '.')"
            :subtext="$transferredCount . ' transaksi lengkap dengan bukti'"
            badge="SETTLED"
            badgeType="mint"
            footer="ARSIP BUKTI TERSIMPAN AMAN"
        />

        <x-stat-card
            title="INDIKATOR RISIKO FRAUD"
            :value="$flaggedActiveCount . ' Flag Aktif'"
            subtext="Deteksi rekening bersama &amp; lonjakan frekuensi"
            :badge="$flaggedActiveCount > 0 ? 'PERIKSA AUDIT' : 'AMAN'"
            :badgeType="$flaggedActiveCount > 0 ? 'mono' : 'mint'"
            footer="TERHUBUNG KE LOG AUDIT TOKEN"
        />
    </div>

    <!-- Bar Pencarian & Filter Status -->
    <div class="border border-black bg-white p-5">
        <form method="GET" action="{{ route('admin.payments.payouts') }}" class="flex flex-col lg:flex-row items-stretch lg:items-center justify-between gap-4">
            <div class="flex flex-wrap items-center gap-2 text-xs">
                @php
                    $statusTabs = [
                        '' => 'Semua',
                        'PENDING' => 'Menunggu Approval (' . $pendingCount . ')',
                        'APPROVED' => 'Siap Transfer (' . $approvedCount . ')',
                        'TRANSFERRED' => 'Sudah Ditransfer',
                        'REJECTED' => 'Ditolak',
                    ];
                @endphp
                @foreach ($statusTabs as $val => $label)
                    <a
                        href="{{ route('admin.payments.payouts', array_filter(['status' => $val, 'search' => $search, 'flagged' => $riskOnly ? 1 : null])) }}"
                        class="px-3.5 py-1.5 rounded-full border transition {{ $statusFilter === $val ? 'bg-black text-white border-black font-medium' : 'border-neutral-300 text-neutral-700 hover:border-black' }}"
                    >
                        {{ $label }}
                    </a>
                @endforeach
            </div>

            <div class="flex flex-wrap items-center gap-2.5">
                <label class="inline-flex items-center gap-2 text-xs font-mono px-3 py-2 border border-neutral-300 bg-neutral-50 cursor-pointer">
                    <input type="checkbox" name="flagged" value="1" @checked($riskOnly) onchange="this.form.submit()" class="accent-black">
                    <span>Hanya Flag Fraud</span>
                </label>
                <input type="hidden" name="status" value="{{ $statusFilter }}">
                <input
                    type="text"
                    name="search"
                    value="{{ $search }}"
                    placeholder="Cari kode PO, nama kreator, rekening..."
                    class="px-3.5 py-2 text-xs border border-black bg-white outline-none min-w-[230px]"
                />
                <x-button size="sm" type="submit">Filter</x-button>
            </div>
        </form>
    </div>

    <!-- Tabel Daftar Permintaan Penukaran Token Creator -->
    <div class="border border-black bg-white">
        <div class="px-6 py-4 border-b border-black flex items-center justify-between">
            <div>
                <h2 class="font-medium text-base">Daftar Penukaran Token Creator</h2>
                <p class="text-xs text-neutral-500">Setujui untuk memotong token Creator secara otomatis, lakukan transfer manual, lalu unggah bukti transfer</p>
            </div>
            <a href="{{ route('admin.payments.ledger', ['journal' => 'PAYOUT']) }}" class="text-xs font-mono underline text-black">Audit Ledger Pencairan &rarr;</a>
        </div>

        <div class="overflow-x-auto p-6">
            <table class="w-full text-left text-xs">
                <thead>
                    <tr class="border-b border-black font-mono text-neutral-500 uppercase bg-neutral-50">
                        <th class="py-3.5 px-4">Kode &amp; Waktu</th>
                        <th class="py-3.5 px-4">Creator &amp; Saldo</th>
                        <th class="py-3.5 px-4">Token &amp; Nominal IDR</th>
                        <th class="py-3.5 px-4">Rekening Tujuan</th>
                        <th class="py-3.5 px-4">Sinyal Risiko</th>
                        <th class="py-3.5 px-4">Status</th>
                        <th class="py-3.5 px-4 text-right">Tindakan Admin</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-neutral-200">
                    @forelse ($payouts as $payout)
                        <tr>
                            <td class="py-4 px-4 font-mono align-top">
                                <div class="font-semibold text-black">{{ $payout->payout_code }}</div>
                                <div class="text-[10px] text-neutral-500">{{ $payout->created_at->format('d M Y H:i') }}</div>
                                @if ($payout->ip_address)
                                    <div class="text-[10px] text-neutral-400">IP: {{ $payout->ip_address }}</div>
                                @endif
                            </td>
                            <td class="py-4 px-4 align-top">
                                <div class="font-medium text-black">{{ $payout->user?->name ?? '-' }}</div>
                                <div class="text-[10px] font-mono text-neutral-500">{{ $payout->user?->email }}</div>
                                <div class="text-[10px] font-mono mt-1">
                                    Saldo saat ini: <strong>{{ number_format($payout->wallet?->token_balance ?? 0, 0, ',', '.') }} token</strong>
                                    @if ($payout->wallet?->is_frozen)
                                        <span class="text-rose-600 font-bold">(FROZEN)</span>
                                    @endif
                                </div>
                            </td>
                            <td class="py-4 px-4 font-mono align-top">
                                <div class="font-semibold text-black">{{ number_format($payout->tokens_requested, 0, ',', '.') }} Token</div>
                                <div class="text-teal-800 font-semibold">Rp{{ number_format($payout->amount_idr, 0, ',', '.') }}</div>
                                <div class="text-[10px] text-neutral-500">Rate {{ $payout->rate_token_units }}:{{ number_format($payout->rate_idr_units, 0, ',', '.') }}</div>
                            </td>
                            <td class="py-4 px-4 align-top">
                                <div class="font-mono font-semibold text-black">{{ $payout->bank_name }} &bull; {{ $payout->account_number }}</div>
                                <div class="text-[11px] text-neutral-600">a.n. {{ $payout->account_holder_name }}</div>
                                @if ($payout->creator_note)
                                    <div class="text-[10px] text-neutral-500 italic mt-0.5">"{{ $payout->creator_note }}"</div>
                                @endif
                            </td>
                            <td class="py-4 px-4 align-top">
                                @if ($payout->hasRiskFlags())
                                    <div class="space-y-1">
                                        <span class="inline-block px-2 py-0.5 text-[10px] font-mono font-bold bg-amber-100 text-amber-900 border border-amber-500">
                                            SKOR RISIKO: {{ $payout->risk_score }}
                                        </span>
                                        @foreach ($payout->risk_flags as $flag)
                                            <div class="text-[10px] text-rose-700 font-medium">&bull; {{ $flag['label'] ?? $flag['code'] }}</div>
                                        @endforeach
                                    </div>
                                @else
                                    <x-badge variant="mint">NORMAL (0)</x-badge>
                                @endif
                            </td>
                            <td class="py-4 px-4 align-top">
                                <x-badge :variant="$payout->status->badgeVariant()">
                                    {{ $payout->status->label() }}
                                </x-badge>
                                @if ($payout->approved_at)
                                    <div class="text-[10px] font-mono text-neutral-500 mt-1">
                                        Approved: {{ $payout->approved_at->format('d M H:i') }} ({{ $payout->approver?->name ?? 'Admin' }})
                                    </div>
                                @endif
                                @if ($payout->transferred_at)
                                    <div class="text-[10px] font-mono text-teal-800 mt-0.5">
                                        Transferred: {{ $payout->transferred_at->format('d M H:i') }}
                                        @if ($payout->transfer_reference)
                                            &bull; Ref: {{ $payout->transfer_reference }}
                                        @endif
                                    </div>
                                @endif
                                @if ($payout->rejection_reason)
                                    <div class="text-[10px] text-rose-700 mt-1 max-w-xs">
                                        Alasan: {{ $payout->rejection_reason }}
                                    </div>
                                @endif
                            </td>
                            <td class="py-4 px-4 text-right align-top whitespace-nowrap">
                                <div class="inline-flex flex-wrap items-center justify-end gap-2">
                                    @if ($payout->status->value === 'PENDING')
                                        <x-button
                                            size="sm"
                                            type="button"
                                            onclick="openApprovePayoutModal(
                                                '{{ route('admin.payments.payouts.approve', $payout) }}',
                                                '{{ $payout->payout_code }}',
                                                '{{ addslashes($payout->user?->name ?? 'Creator') }}',
                                                '{{ number_format($payout->wallet?->token_balance ?? 0, 0, ',', '.') }} Token',
                                                '{{ number_format($payout->tokens_requested, 0, ',', '.') }} Token',
                                                'Rp{{ number_format($payout->amount_idr, 0, ',', '.') }}',
                                                '{{ addslashes($payout->bank_name . ' • ' . $payout->account_number . ' a.n. ' . $payout->account_holder_name) }}'
                                            )"
                                        >
                                            Approve &amp; Potong Token
                                        </x-button>
                                        <x-button
                                            size="sm"
                                            variant="secondary"
                                            type="button"
                                            class="text-rose-600 border-rose-300 hover:border-rose-600 hover:bg-rose-50"
                                            onclick="openRejectPayoutModal(
                                                '{{ route('admin.payments.payouts.reject', $payout) }}',
                                                '{{ $payout->payout_code }}',
                                                '{{ addslashes($payout->user?->name ?? 'Creator') }}',
                                                'Rp{{ number_format($payout->amount_idr, 0, ',', '.') }} ({{ $payout->tokens_requested }} token)',
                                                false
                                            )"
                                        >
                                            Tolak
                                        </x-button>
                                    @elseif ($payout->status->value === 'APPROVED')
                                        <x-button
                                            size="sm"
                                            type="button"
                                            onclick="openTransferProofModal(
                                                '{{ route('admin.payments.payouts.mark-transferred', $payout) }}',
                                                '{{ $payout->payout_code }}',
                                                '{{ addslashes($payout->user?->name ?? 'Creator') }}',
                                                'Rp{{ number_format($payout->amount_idr, 0, ',', '.') }}',
                                                '{{ addslashes($payout->bank_name) }}',
                                                '{{ addslashes($payout->account_number) }}',
                                                '{{ addslashes($payout->account_holder_name) }}'
                                            )"
                                        >
                                            Upload Bukti Transfer
                                        </x-button>
                                        <x-button
                                            size="sm"
                                            variant="secondary"
                                            type="button"
                                            class="text-rose-600 border-rose-300 hover:border-rose-600 hover:bg-rose-50"
                                            onclick="openRejectPayoutModal(
                                                '{{ route('admin.payments.payouts.reject', $payout) }}',
                                                '{{ $payout->payout_code }}',
                                                '{{ addslashes($payout->user?->name ?? 'Creator') }}',
                                                'Rp{{ number_format($payout->amount_idr, 0, ',', '.') }} ({{ $payout->tokens_requested }} token)',
                                                true
                                            )"
                                        >
                                            Batalkan
                                        </x-button>
                                    @elseif ($payout->status->value === 'TRANSFERRED' && $payout->hasProof())
                                        <a href="{{ route('creator.payouts.proof', $payout) }}" target="_blank" class="btn-secondary btn-sm">
                                            Lihat Bukti
                                        </a>
                                    @else
                                        <span class="font-mono text-[10px] text-neutral-400">Selesai</span>
                                    @endif
                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="7" class="py-8 text-center text-neutral-400">Tidak ada data pengajuan penukaran token yang sesuai filter.</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>

            @if ($payouts->hasPages())
                <div class="mt-6 pt-4 border-t border-neutral-200">
                    {{ $payouts->links() }}
                </div>
            @endif
        </div>
    </div>

    <!-- Modal Step 2: Approve & Auto-Deduct Token Creator -->
    <div id="modal-approve-payout" class="fixed inset-0 z-50 hidden items-center justify-center p-4 bg-black/60 backdrop-blur-xs">
        <div class="bg-white border border-black max-w-md w-full p-6 sm:p-8 flex flex-col">
            <div class="flex items-center justify-between pb-3.5 border-b border-black mb-5">
                <div class="flex items-center gap-2">
                    <x-badge variant="mint">APPROVAL &amp; AUTO-DEDUCT</x-badge>
                    <h3 class="font-sans font-medium text-base text-black">Setujui Penukaran</h3>
                </div>
                <button type="button" onclick="closeApprovePayoutModal()" class="w-7 h-7 rounded-full border border-black flex items-center justify-center text-sm hover:bg-black hover:text-white transition cursor-pointer">&times;</button>
            </div>

            <div class="border border-neutral-300 bg-neutral-50 p-4 text-xs space-y-2 mb-5">
                <div class="flex justify-between"><span class="text-neutral-500">Kode Pengajuan</span><strong id="ap-code" class="font-mono text-black"></strong></div>
                <div class="flex justify-between"><span class="text-neutral-500">Kreator</span><strong id="ap-creator" class="text-black"></strong></div>
                <div class="flex justify-between"><span class="text-neutral-500">Saldo Dompet Saat Ini</span><strong id="ap-balance" class="font-mono text-black"></strong></div>
                <div class="flex justify-between"><span class="text-neutral-500">Token Dipotong Otomatis</span><strong id="ap-tokens" class="font-mono text-rose-700"></strong></div>
                <div class="flex justify-between border-t border-neutral-200 pt-2"><span class="text-neutral-500">Nominal Transfer Manual</span><strong id="ap-idr" class="font-mono text-teal-800"></strong></div>
                <div class="pt-1 text-[11px] font-mono text-neutral-600" id="ap-bank"></div>
            </div>

            <form id="form-approve-payout" method="POST" action="">
                @csrf
                <div class="mb-4">
                    <label class="block font-mono text-[11px] uppercase tracking-wider font-semibold text-neutral-700 mb-1.5">Catatan Admin (Opsional)</label>
                    <input type="text" name="admin_note" maxlength="255" placeholder="Contoh: Diverifikasi, lanjut proses transfer finance" class="w-full px-3.5 py-2.5 text-xs border border-black bg-white outline-none" />
                </div>

                <p class="text-[11px] text-neutral-600 mb-5 leading-relaxed">
                    Saat disetujui, saldo token Creator akan <strong>langsung berkurang otomatis</strong> di dompet dan tercatat pada buku besar <code>PAYOUT</code>.
                </p>

                <div class="flex gap-3">
                    <x-button variant="secondary" class="flex-1 justify-center" type="button" onclick="closeApprovePayoutModal()">Batal</x-button>
                    <x-button class="flex-1 justify-center" type="submit">Approve &amp; Potong Token</x-button>
                </div>
            </form>
        </div>
    </div>

    <!-- Modal Step 3 & 4: Konfirmasi Transfer Manual & Upload Bukti Transfer -->
    <div id="modal-transfer-proof" class="fixed inset-0 z-50 hidden items-center justify-center p-4 bg-black/60 backdrop-blur-xs">
        <div class="bg-white border border-black max-w-lg w-full p-6 sm:p-8 flex flex-col max-h-[92vh] overflow-y-auto">
            <div class="flex items-center justify-between pb-3.5 border-b border-black mb-5">
                <div class="flex items-center gap-2">
                    <x-badge variant="mint">KONFIRMASI TRANSFER</x-badge>
                    <h3 class="font-sans font-medium text-base text-black">Unggah Bukti Transfer Manual</h3>
                </div>
                <button type="button" onclick="closeTransferProofModal()" class="w-7 h-7 rounded-full border border-black flex items-center justify-center text-sm hover:bg-black hover:text-white transition cursor-pointer">&times;</button>
            </div>

            <div class="border border-black bg-neutral-50 p-4 text-xs space-y-2 mb-5">
                <div class="flex justify-between"><span class="text-neutral-500">Kode Pencairan</span><strong id="tr-code" class="font-mono text-black"></strong></div>
                <div class="flex justify-between"><span class="text-neutral-500">Penerima</span><strong id="tr-creator" class="text-black"></strong></div>
                <div class="flex justify-between"><span class="text-neutral-500">Bank / E-Wallet</span><strong id="tr-bank" class="font-mono text-black"></strong></div>
                <div class="flex justify-between items-center">
                    <span class="text-neutral-500">Nomor Rekening</span>
                    <span class="inline-flex items-center gap-2">
                        <strong id="tr-acc-num" class="font-mono text-sm text-black"></strong>
                        <button type="button" onclick="navigator.clipboard.writeText(document.getElementById('tr-acc-num').textContent)" class="px-2 py-0.5 border border-black text-[10px] font-mono hover:bg-black hover:text-white cursor-pointer">SALIN</button>
                    </span>
                </div>
                <div class="flex justify-between"><span class="text-neutral-500">Atas Nama</span><strong id="tr-holder" class="text-black"></strong></div>
                <div class="flex justify-between border-t border-neutral-300 pt-2"><span class="text-neutral-500">Nominal Ditransfer</span><strong id="tr-idr" class="font-mono text-base text-teal-800"></strong></div>
            </div>

            <form id="form-transfer-proof" method="POST" action="" enctype="multipart/form-data" class="space-y-4">
                @csrf
                <div>
                    <label class="block font-mono text-[11px] uppercase tracking-wider font-semibold text-neutral-700 mb-1.5">
                        File Bukti Transfer (Wajib • JPG, PNG, WEBP Maks 5MB)
                    </label>
                    <input
                        type="file"
                        name="transfer_proof"
                        accept="image/jpeg,image/png,image/webp"
                        required
                        class="w-full p-2.5 text-xs border border-black bg-white file:mr-3 file:py-1.5 file:px-3 file:border-0 file:bg-black file:text-white file:text-xs file:font-mono cursor-pointer"
                    />
                </div>

                <div>
                    <label class="block font-mono text-[11px] uppercase tracking-wider font-semibold text-neutral-700 mb-1.5">
                        Nomor Referensi Bank / Mutasi (Opsional)
                    </label>
                    <input type="text" name="transfer_reference" maxlength="120" placeholder="Contoh: TRF-BCA-99281726" class="w-full px-3.5 py-2.5 text-xs font-mono border border-black bg-white outline-none" />
                </div>

                <div>
                    <label class="block font-mono text-[11px] uppercase tracking-wider font-semibold text-neutral-700 mb-1.5">
                        Catatan untuk Creator (Opsional)
                    </label>
                    <input type="text" name="admin_note" maxlength="255" placeholder="Contoh: Dana telah ditransfer ke rekening terdaftar" class="w-full px-3.5 py-2.5 text-xs border border-black bg-white outline-none" />
                </div>

                <div class="flex gap-3 pt-2">
                    <x-button variant="secondary" class="flex-1 justify-center" type="button" onclick="closeTransferProofModal()">Batal</x-button>
                    <x-button class="flex-1 justify-center" type="submit">Simpan Bukti &amp; Selesaikan</x-button>
                </div>
            </form>
        </div>
    </div>

    <!-- Modal Penolakan / Pembatalan -->
    <div id="modal-reject-payout" class="fixed inset-0 z-50 hidden items-center justify-center p-4 bg-black/60 backdrop-blur-xs">
        <div class="bg-white border border-black max-w-md w-full p-6 sm:p-8 flex flex-col">
            <div class="flex items-center justify-between pb-3.5 border-b border-black mb-5">
                <div class="flex items-center gap-2">
                    <x-badge variant="danger">TOLAK PENGAJUAN</x-badge>
                    <h3 class="font-sans font-medium text-base text-black">Tolak Penukaran Token</h3>
                </div>
                <button type="button" onclick="closeRejectPayoutModal()" class="w-7 h-7 rounded-full border border-black flex items-center justify-center text-sm hover:bg-black hover:text-white transition cursor-pointer">&times;</button>
            </div>

            <div class="border border-neutral-300 bg-neutral-50 p-4 text-xs space-y-1.5 mb-4">
                <div class="flex justify-between"><span class="text-neutral-500">Kode</span><strong id="rj-code" class="font-mono text-black"></strong></div>
                <div class="flex justify-between"><span class="text-neutral-500">Kreator</span><strong id="rj-creator" class="text-black"></strong></div>
                <div class="flex justify-between"><span class="text-neutral-500">Nilai</span><strong id="rj-amount" class="font-mono text-black"></strong></div>
            </div>

            <p id="rj-refund-notice" class="hidden border border-amber-400 bg-amber-50 p-3 text-[11px] text-amber-950 mb-4">
                Pengajuan ini sudah berstatus <strong>APPROVED</strong>. Membatalkannya akan mengembalikan token secara utuh ke dompet Creator melalui jurnal pembalik <code>PAYOUT_REV</code>.
            </p>

            <form id="form-reject-payout" method="POST" action="">
                @csrf
                <div class="mb-4">
                    <label class="block font-mono text-[11px] uppercase tracking-wider font-semibold text-neutral-700 mb-1.5">
                        Alasan Penolakan (Wajib, tampil di riwayat Creator)
                    </label>
                    <textarea name="reason" rows="2" minlength="5" maxlength="255" required placeholder="Contoh: Nomor rekening tidak ditemukan / nama pemilik tidak sesuai" class="w-full p-3 text-xs border border-black bg-white outline-none"></textarea>
                </div>

                <label class="flex items-center gap-2.5 text-xs text-neutral-700 mb-6 cursor-pointer">
                    <input type="checkbox" name="freeze_wallet" value="1" class="w-4 h-4 accent-black">
                    <span>Bekukan dompet Creator (centang bila terindikasi kecurangan/fraud)</span>
                </label>

                <div class="flex gap-3">
                    <x-button variant="secondary" class="flex-1 justify-center" type="button" onclick="closeRejectPayoutModal()">Batal</x-button>
                    <x-button variant="danger" class="flex-1 justify-center" type="submit">Konfirmasi Penolakan</x-button>
                </div>
            </form>
        </div>
    </div>

    <script>
        function openApprovePayoutModal(actionUrl, code, creator, balance, tokens, idr, bank) {
            const modal = document.getElementById('modal-approve-payout');
            document.getElementById('form-approve-payout').action = actionUrl;
            document.getElementById('ap-code').textContent = code;
            document.getElementById('ap-creator').textContent = creator;
            document.getElementById('ap-balance').textContent = balance;
            document.getElementById('ap-tokens').textContent = '-' + tokens;
            document.getElementById('ap-idr').textContent = idr;
            document.getElementById('ap-bank').textContent = 'Tujuan: ' + bank;
            modal.classList.remove('hidden');
            modal.classList.add('flex');
        }

        function closeApprovePayoutModal() {
            const modal = document.getElementById('modal-approve-payout');
            modal.classList.add('hidden');
            modal.classList.remove('flex');
        }

        function openTransferProofModal(actionUrl, code, creator, idr, bank, accNum, holder) {
            const modal = document.getElementById('modal-transfer-proof');
            document.getElementById('form-transfer-proof').action = actionUrl;
            document.getElementById('tr-code').textContent = code;
            document.getElementById('tr-creator').textContent = creator;
            document.getElementById('tr-idr').textContent = idr;
            document.getElementById('tr-bank').textContent = bank;
            document.getElementById('tr-acc-num').textContent = accNum;
            document.getElementById('tr-holder').textContent = holder;
            modal.classList.remove('hidden');
            modal.classList.add('flex');
        }

        function closeTransferProofModal() {
            const modal = document.getElementById('modal-transfer-proof');
            modal.classList.add('hidden');
            modal.classList.remove('flex');
        }

        function openRejectPayoutModal(actionUrl, code, creator, amount, isApproved) {
            const modal = document.getElementById('modal-reject-payout');
            document.getElementById('form-reject-payout').action = actionUrl;
            document.getElementById('rj-code').textContent = code;
            document.getElementById('rj-creator').textContent = creator;
            document.getElementById('rj-amount').textContent = amount;
            const notice = document.getElementById('rj-refund-notice');
            if (isApproved) {
                notice.classList.remove('hidden');
            } else {
                notice.classList.add('hidden');
            }
            modal.classList.remove('hidden');
            modal.classList.add('flex');
        }

        function closeRejectPayoutModal() {
            const modal = document.getElementById('modal-reject-payout');
            modal.classList.add('hidden');
            modal.classList.remove('flex');
        }
    </script>
</div>
@endsection
