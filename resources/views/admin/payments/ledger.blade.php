@extends('layouts.app')
@section('title', 'Log Token Masuk/Keluar & Audit Anti-Fraud')

@section('content')
<div class="space-y-8">
    @include('admin.payments._nav')

    <!-- Status Rekonsiliasi Invarian Buku Besar vs Seluruh Dompet -->
    @if ($summary['globalDiscrepancy'] !== 0 || $anomalies['wallet_discrepancies']->isNotEmpty())
        <div class="border-2 border-rose-600 bg-rose-50 p-6 text-xs text-rose-950 space-y-3">
            <div class="flex items-center gap-2">
                <x-badge variant="danger">PERINGATAN ANOMALI BUKU BESAR</x-badge>
                <strong class="font-mono text-sm">Terdeteksi Selisih Saldo Dompet terhadap Append-Only Ledger!</strong>
            </div>
            <p>Total selisih sistem: <strong>{{ $summary['globalDiscrepancy'] }} token</strong>. Berikut dompet yang tidak sesuai dengan mutasi resmi (indikasi perubahan database di luar transaksi sah):</p>
            <div class="overflow-x-auto">
                <table class="w-full text-left font-mono text-[11px] bg-white border border-rose-400">
                    <thead>
                        <tr class="border-b border-rose-300 bg-rose-100">
                            <th class="py-2 px-3">Wallet / User</th>
                            <th class="py-2 px-3">Saldo Tabel Wallet</th>
                            <th class="py-2 px-3">Seharusnya (Credit - Debit)</th>
                            <th class="py-2 px-3">Selisih</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach ($anomalies['wallet_discrepancies'] as $disc)
                            <tr class="border-b border-rose-100">
                                <td class="py-2 px-3">#{{ $disc->wallet_id }} &bull; {{ $disc->user_name }} ({{ $disc->user_email }})</td>
                                <td class="py-2 px-3">{{ $disc->token_balance }}</td>
                                <td class="py-2 px-3">{{ $disc->expected_balance }}</td>
                                <td class="py-2 px-3 font-bold text-rose-700">{{ $disc->discrepancy > 0 ? '+' : '' }}{{ $disc->discrepancy }}</td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        </div>
    @else
        <div class="border border-black bg-[#f0fdf9] p-5 flex flex-col sm:flex-row sm:items-center justify-between gap-4 text-xs text-teal-950">
            <div class="flex items-center gap-3">
                <x-badge variant="mint">INTEGRITAS 100% VALID</x-badge>
                <span>Seluruh saldo dompet pengguna &amp; kreator cocok sempurna dengan selisih <strong>Token Masuk ({{ number_format($summary['totalTokensIn'], 0, ',', '.') }}) &minus; Token Keluar ({{ number_format($summary['totalTokensOut'], 0, ',', '.') }}) = {{ number_format($summary['expectedNetTokens'], 0, ',', '.') }} Token</strong> (0 selisih).</span>
            </div>
            <span class="font-mono text-[10px] uppercase text-teal-800 shrink-0">APPEND-ONLY IMMUTABLE LEDGER</span>
        </div>
    @endif

    <!-- 4 Kartu Utama Token Masuk, Token Keluar, Saldo Beredar, & Deteksi Fraud -->
    <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-4 sm:gap-6">
        <x-stat-card
            title="TOTAL TOKEN MASUK (IN)"
            :value="'+' . number_format($summary['totalTokensIn'], 0, ',', '.') . ' Token'"
            :subtext="'Hari ini: +' . number_format($summary['todayTokensIn'], 0, ',', '.') . ' • Bulan ini: +' . number_format($summary['monthTokensIn'], 0, ',', '.')"
            badge="CREDIT WALLET"
            badgeType="mint"
            :footer="'TOPUP: ' . $summary['topupMainIn'] . ' • BONUS: ' . $summary['promoBonusIn'] . ' • ROYALTI: ' . $summary['royaltyIn'] . ' • TRIAL: ' . $summary['trialAndDemoIn']"
        />

        <x-stat-card
            title="TOTAL TOKEN KELUAR (OUT)"
            :value="'-' . number_format($summary['totalTokensOut'], 0, ',', '.') . ' Token'"
            :subtext="'Hari ini: -' . number_format($summary['todayTokensOut'], 0, ',', '.') . ' • Bulan ini: -' . number_format($summary['monthTokensOut'], 0, ',', '.')"
            badge="DEBIT WALLET"
            badgeType="mono"
            :footer="'SESI: ' . $summary['sessionSpendOut'] . ' • PENUKARAN: ' . $summary['creatorPayoutOut'] . ' • CLAWBACK: ' . $summary['clawbackOut']"
        />

        <x-stat-card
            title="SALDO AKTIF 1 APLIKASI"
            :value="number_format($summary['circulatingWalletTokens'], 0, ',', '.') . ' Token'"
            :subtext="'Ekspektasi Ledger: ' . number_format($summary['expectedNetTokens'], 0, ',', '.') . ' Token'"
            :badge="$summary['globalDiscrepancy'] === 0 ? 'SEIMBANG (0)' : 'SELISIH ' . $summary['globalDiscrepancy']"
            :badgeType="$summary['globalDiscrepancy'] === 0 ? 'mint' : 'mono'"
            :footer="'REVERSAL PENUKARAN: +' . $summary['payoutReversalIn'] . ' TOKEN'"
        />

        <x-stat-card
            title="MONITORING ANTI-FRAUD"
            :value="$anomalies['total_alerts'] . ' Temuan Aktif'"
            :subtext="'Rekening Ganda: ' . $anomalies['shared_bank_accounts']->count() . ' • Wallet Beku/Negatif: ' . $anomalies['frozen_or_negative_wallets']->count()"
            :badge="$anomalies['total_alerts'] === 0 ? 'BERSIH' : 'PERLU AUDIT'"
            :badgeType="$anomalies['total_alerts'] === 0 ? 'mint' : 'mono'"
            footer="REAL-TIME RISK ENGINE"
        />
    </div>

    <!-- Panel Radar Anti-Fraud (Bila Ada Temuan Rekening Bersama / Flagged Payout / Frozen Wallet) -->
    @if ($anomalies['shared_bank_accounts']->isNotEmpty() || $anomalies['flagged_payouts']->isNotEmpty() || $anomalies['frozen_or_negative_wallets']->isNotEmpty())
        <div class="border border-black bg-white p-6 space-y-6">
            <div class="pb-4 border-b border-black flex items-center justify-between">
                <div>
                    <x-badge variant="warning" class="mb-1">RADAR PENCEGAHAN FRAUD</x-badge>
                    <h2 class="font-medium text-base text-black">Indikator Risiko Multi-Akun, Penukaran Mencurigakan, &amp; Dompet Dibekukan</h2>
                </div>
            </div>

            <div class="grid grid-cols-1 lg:grid-cols-3 gap-6 text-xs">
                <!-- Rekening Bank Dipakai Bersama -->
                <div class="border border-neutral-300 p-4 bg-neutral-50">
                    <div class="font-mono text-[11px] font-bold uppercase text-black mb-2">
                        1. Rekening Dipakai &gt; 1 Akun ({{ $anomalies['shared_bank_accounts']->count() }})
                    </div>
                    @forelse ($anomalies['shared_bank_accounts'] as $shared)
                        <div class="py-2 border-t border-neutral-200 font-mono">
                            <div class="font-semibold text-rose-700">{{ $shared->bank_name }} &bull; {{ $shared->account_number_normalized }}</div>
                            <div class="text-[11px] text-neutral-600">Dipakai {{ $shared->distinct_users_count }} akun berbeda ({{ $shared->requests_count }}x request, total {{ $shared->total_tokens }} token)</div>
                        </div>
                    @empty
                        <p class="text-neutral-500">Tidak ada nomor rekening yang dipakai lintas akun.</p>
                    @endforelse
                </div>

                <!-- Pengajuan Berisiko Aktif -->
                <div class="border border-neutral-300 p-4 bg-neutral-50">
                    <div class="font-mono text-[11px] font-bold uppercase text-black mb-2">
                        2. Antrean Penukaran Berisiko ({{ $anomalies['flagged_payouts']->count() }})
                    </div>
                    @forelse ($anomalies['flagged_payouts'] as $fp)
                        <div class="py-2 border-t border-neutral-200">
                            <div class="flex justify-between font-mono">
                                <a href="{{ route('admin.payments.payouts', ['search' => $fp->payout_code]) }}" class="underline font-semibold">{{ $fp->payout_code }}</a>
                                <span class="text-amber-800 font-bold">Skor {{ $fp->risk_score }}</span>
                            </div>
                            <div class="text-[11px] text-neutral-600">{{ $fp->user?->name }} &bull; {{ $fp->tokens_requested }} token</div>
                        </div>
                    @empty
                        <p class="text-neutral-500">Tidak ada antrean penukaran dengan skor risiko.</p>
                    @endforelse
                </div>

                <!-- Dompet Beku / Saldo Negatif -->
                <div class="border border-neutral-300 p-4 bg-neutral-50">
                    <div class="font-mono text-[11px] font-bold uppercase text-black mb-2">
                        3. Dompet Beku / Saldo Negatif ({{ $anomalies['frozen_or_negative_wallets']->count() }})
                    </div>
                    @forelse ($anomalies['frozen_or_negative_wallets'] as $fw)
                        <div class="py-2 border-t border-neutral-200 flex justify-between items-center">
                            <div>
                                <div class="font-medium text-black">{{ $fw->user?->name ?? 'User #'.$fw->user_id }}</div>
                                <div class="text-[10px] font-mono text-neutral-500">{{ $fw->user?->email }}</div>
                            </div>
                            <div class="text-right font-mono">
                                <div class="font-bold {{ $fw->token_balance < 0 ? 'text-rose-700' : 'text-black' }}">{{ $fw->token_balance }} token</div>
                                @if ($fw->is_frozen)
                                    <span class="text-[9px] bg-rose-600 text-white px-1.5 py-0.5">FROZEN</span>
                                @endif
                            </div>
                        </div>
                    @empty
                        <p class="text-neutral-500">Seluruh dompet berstatus aktif &amp; bersaldo positif.</p>
                    @endforelse
                </div>
            </div>
        </div>
    @endif

    <!-- Tabel Utama: Log Aliran Token Masuk & Token Keluar (1 Aplikasi) -->
    <div class="border border-black bg-white">
        <div class="px-6 py-5 border-b border-black space-y-4">
            <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-2">
                <div>
                    <h2 class="font-medium text-lg text-black">Log Aliran Token Masuk &amp; Token Keluar (Seluruh Aplikasi)</h2>
                    <p class="text-xs text-neutral-500">Setiap baris berasal langsung dari <code>ledger_entries</code> (append-only) untuk User, Creator, dan Superadmin</p>
                </div>
                <x-badge variant="mono">{{ number_format($entries->total(), 0, ',', '.') }} MUTASI</x-badge>
            </div>

            <form method="GET" action="{{ route('admin.payments.ledger') }}" class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-6 gap-3 text-xs">
                <select name="direction" class="px-3 py-2 border border-black bg-white font-mono">
                    <option value="">Semua Arah (IN &amp; OUT)</option>
                    <option value="IN" @selected(($filters['direction'] ?? '') === 'IN')>Token Masuk (+ CREDIT)</option>
                    <option value="OUT" @selected(($filters['direction'] ?? '') === 'OUT')>Token Keluar (- DEBIT)</option>
                </select>

                <select name="journal" class="px-3 py-2 border border-black bg-white font-mono">
                    <option value="">Semua Kategori Jurnal</option>
                    <option value="J2" @selected(($filters['journal'] ?? '') === 'J2')>Top-Up Utama (J2)</option>
                    <option value="J3" @selected(($filters['journal'] ?? '') === 'J3')>Bonus Promo (J3)</option>
                    <option value="TRIAL" @selected(($filters['journal'] ?? '') === 'TRIAL')>Token Trial (TRIAL)</option>
                    <option value="ROYALTY" @selected(($filters['journal'] ?? '') === 'ROYALTY')>Royalti Creator (ROYALTY)</option>
                    <option value="SPEND" @selected(($filters['journal'] ?? '') === 'SPEND')>Sesi Photobooth (SPEND)</option>
                    <option value="PAYOUT" @selected(($filters['journal'] ?? '') === 'PAYOUT')>Penukaran Creator (PAYOUT)</option>
                    <option value="PAYOUT_REV" @selected(($filters['journal'] ?? '') === 'PAYOUT_REV')>Reversal Penukaran (PAYOUT_REV)</option>
                    <option value="CLAWBACK" @selected(($filters['journal'] ?? '') === 'CLAWBACK')>Clawback Fraud (R2/R3)</option>
                </select>

                <select name="role" class="px-3 py-2 border border-black bg-white font-mono">
                    <option value="">Semua Role</option>
                    <option value="user" @selected(($filters['role'] ?? '') === 'user')>Role: User</option>
                    <option value="creator" @selected(($filters['role'] ?? '') === 'creator')>Role: Creator</option>
                    <option value="superadmin" @selected(($filters['role'] ?? '') === 'superadmin')>Role: Superadmin</option>
                </select>

                <input type="date" name="date_from" value="{{ $filters['date_from'] ?? '' }}" class="px-3 py-2 border border-black bg-white font-mono" title="Dari tanggal" />
                <input type="date" name="date_to" value="{{ $filters['date_to'] ?? '' }}" class="px-3 py-2 border border-black bg-white font-mono" title="Sampai tanggal" />

                <div class="flex gap-2">
                    <input type="text" name="search" value="{{ $filters['search'] ?? '' }}" placeholder="Nama, email, order, kode..." class="w-full px-3 py-2 border border-black bg-white outline-none" />
                    <x-button size="sm" type="submit">Cari</x-button>
                </div>
            </form>
        </div>

        <div class="overflow-x-auto p-6">
            <table class="w-full text-left text-xs">
                <thead>
                    <tr class="border-b border-black font-mono text-neutral-500 uppercase bg-neutral-50">
                        <th class="py-3.5 px-4">ID &amp; Waktu</th>
                        <th class="py-3.5 px-4">Pemilik Dompet</th>
                        <th class="py-3.5 px-4">Kategori &amp; Jurnal</th>
                        <th class="py-3.5 px-4">Referensi Transaksi</th>
                        <th class="py-3.5 px-4">Aliran</th>
                        <th class="py-3.5 px-4">Sumber Lot</th>
                        <th class="py-3.5 px-4 text-right">Mutasi Token</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-neutral-200">
                    @forelse ($entries as $entry)
                        @php
                            $isIn = $entry->isTokenIn();
                            $owner = $entry->wallet?->user;
                            $refLabel = $entry->ref_type . ($entry->ref_id ? ' #' . $entry->ref_id : '');
                            if ($entry->ref_type === 'PHOTO_SESSION' && isset($references['sessions'][$entry->ref_id])) {
                                $s = $references['sessions'][$entry->ref_id];
                                $refLabel = 'Sesi ' . $s->session_code . ($s->frame ? ' • ' . $s->frame->title : '');
                            } elseif ($entry->ref_type === 'CREATOR_PAYOUT' && isset($references['payouts'][$entry->ref_id])) {
                                $p = $references['payouts'][$entry->ref_id];
                                $refLabel = $p->payout_code . ' (' . $p->bank_name . ' ' . $p->account_number . ')';
                            } elseif ($entry->topup) {
                                $refLabel = 'Order ' . $entry->topup->order_id . ' (Rp' . number_format($entry->topup->amount, 0, ',', '.') . ')';
                            } elseif ($entry->ref_type === 'TOPUP' && isset($references['topups'][$entry->ref_id])) {
                                $t = $references['topups'][$entry->ref_id];
                                $refLabel = 'Order ' . $t->order_id;
                            }
                        @endphp
                        <tr class="hover:bg-neutral-50/70">
                            <td class="py-3.5 px-4 font-mono">
                                <div class="font-semibold text-black">#{{ $entry->id }}</div>
                                <div class="text-[10px] text-neutral-500">{{ $entry->created_at?->format('d M Y H:i:s') }}</div>
                            </td>
                            <td class="py-3.5 px-4">
                                <div class="font-medium text-black">{{ $owner?->name ?? 'Wallet #' . $entry->wallet_id }}</div>
                                <div class="text-[10px] font-mono text-neutral-500">
                                    {{ strtoupper($owner?->role?->slug ?? '-') }} &bull; {{ $owner?->email ?? '-' }}
                                </div>
                            </td>
                            <td class="py-3.5 px-4">
                                <div class="font-medium text-black">{{ $entry->categoryLabel() }}</div>
                                <div class="text-[10px] font-mono text-neutral-500">Jurnal: {{ $entry->journal }}</div>
                            </td>
                            <td class="py-3.5 px-4 font-mono text-[11px] text-neutral-700">{{ $refLabel }}</td>
                            <td class="py-3.5 px-4">
                                <x-badge :variant="$isIn ? 'mint' : 'mono'">
                                    {{ $isIn ? 'MASUK (IN)' : 'KELUAR (OUT)' }}
                                </x-badge>
                            </td>
                            <td class="py-3.5 px-4 font-mono text-[11px]">{{ $entry->token_source ?? '-' }}</td>
                            <td class="py-3.5 px-4 text-right font-mono font-bold {{ $isIn ? 'text-teal-800' : 'text-rose-700' }}">
                                {{ $isIn ? '+' : '-' }}{{ number_format($entry->amount, 0, ',', '.') }}
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="7" class="py-8 text-center text-neutral-400">Belum ada aliran token yang cocok dengan filter pencarian.</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>

            @if ($entries->hasPages())
                <div class="mt-6 pt-4 border-t border-neutral-200">
                    {{ $entries->links() }}
                </div>
            @endif
        </div>
    </div>

    <!-- Jejak Audit Keamanan & Aksi Sensitif (audit_logs) -->
    <div class="border border-black bg-white">
        <div class="px-6 py-4 border-b border-black flex flex-col sm:flex-row sm:items-center justify-between gap-3">
            <div>
                <h2 class="font-medium text-base text-black">Jejak Audit Anti-Fraud &amp; Aksi Admin/Kreator (Audit Trail)</h2>
                <p class="text-xs text-neutral-500">Merekam pelaku, IP address, serta state sebelum &amp; sesudah untuk seluruh aksi sensitif</p>
            </div>
            <div class="flex flex-wrap gap-1.5 text-[11px] font-mono">
                @foreach (['' => 'Semua', 'payout.' => 'Pencairan', 'topup.' => 'Top-Up/Clawback', 'token_rate.' => 'Kurs', 'promotion.' => 'Promo'] as $prefix => $lbl)
                    <a
                        href="{{ route('admin.payments.ledger', array_merge($filters, ['audit_action' => $prefix])) }}"
                        class="px-3 py-1 border {{ $auditAction === $prefix ? 'bg-black text-white border-black' : 'border-neutral-300 text-neutral-700 hover:border-black' }}"
                    >
                        {{ $lbl }}
                    </a>
                @endforeach
            </div>
        </div>

        <div class="overflow-x-auto p-6">
            <table class="w-full text-left text-xs">
                <thead>
                    <tr class="border-b border-black font-mono text-neutral-500 uppercase bg-neutral-50">
                        <th class="py-3 px-4">Waktu &amp; IP</th>
                        <th class="py-3 px-4">Pelaku</th>
                        <th class="py-3 px-4">Aksi</th>
                        <th class="py-3 px-4">Detail Perubahan (Before &rarr; After)</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-neutral-200">
                    @forelse ($auditLogs as $log)
                        <tr>
                            <td class="py-3 px-4 font-mono align-top whitespace-nowrap">
                                <div>{{ $log->created_at?->format('d M Y H:i:s') }}</div>
                                <div class="text-[10px] text-neutral-500">IP: {{ $log->ip_address ?? '-' }}</div>
                            </td>
                            <td class="py-3 px-4 align-top">
                                <div class="font-medium text-black">{{ $log->user?->name ?? 'Sistem / Webhook' }}</div>
                                <div class="text-[10px] font-mono text-neutral-500">{{ strtoupper($log->user?->role?->slug ?? 'SYSTEM') }}</div>
                            </td>
                            <td class="py-3 px-4 font-mono align-top">
                                <x-badge :variant="str_contains($log->action, 'fraud') || str_contains($log->action, 'clawed') || str_contains($log->action, 'rejected') ? 'danger' : 'mono'">
                                    {{ $log->action }}
                                </x-badge>
                                @if ($log->auditable_id)
                                    <div class="text-[10px] text-neutral-500 mt-1">{{ class_basename((string) $log->auditable_type) }} #{{ $log->auditable_id }}</div>
                                @endif
                            </td>
                            <td class="py-3 px-4 font-mono text-[11px] text-neutral-700 align-top">
                                @if ($log->before)
                                    <div class="text-neutral-500 break-all">Before: {{ json_encode($log->before, JSON_UNESCAPED_SLASHES) }}</div>
                                @endif
                                @if ($log->after)
                                    <div class="text-black break-all">After: {{ json_encode($log->after, JSON_UNESCAPED_SLASHES) }}</div>
                                @endif
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="4" class="py-6 text-center text-neutral-400">Belum ada catatan audit keamanan.</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>
</div>
@endsection
