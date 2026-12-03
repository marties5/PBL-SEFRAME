@extends('layouts.app')
@section('title', 'Dashboard Superadmin - Control Plane')

@section('content')
<div class="space-y-10">
    @if ($reviewCount > 0)
        <div class="border border-amber-600 bg-amber-50 p-5 flex flex-col sm:flex-row sm:items-center justify-between gap-4 text-xs text-amber-950">
            <div>
                <div class="flex items-center gap-2 mb-1">
                    <span class="px-2 py-0.5 text-[10px] font-mono uppercase tracking-wider font-semibold bg-amber-600 text-white">PERLU REVIEW MANUAL</span>
                    <strong class="font-mono">{{ $reviewCount }} Transaksi Top-Up Bernilai Besar (Total Rp{{ number_format($reviewAmountIdr, 0, ',', '.') }})</strong>
                </div>
                <p class="text-amber-900">Dana telah berstatus settlement di Midtrans dan menunggu keputusan Setujui Kredit atau Tolak Review.</p>
            </div>
            <x-button size="sm" href="{{ route('admin.payments.topups') }}" class="whitespace-nowrap">
                Tinjau Transaksi Sekarang &rarr;
            </x-button>
        </div>
    @endif

    @if (($pendingPayoutsCount ?? 0) > 0 || ($approvedPayoutsCount ?? 0) > 0)
        <div class="border border-black bg-[#f0fdf9] p-5 flex flex-col sm:flex-row sm:items-center justify-between gap-4 text-xs text-teal-950">
            <div>
                <div class="flex items-center gap-2 mb-1">
                    <x-badge variant="mint">PENUKARAN TOKEN CREATOR</x-badge>
                    <strong class="font-mono">{{ $pendingPayoutsCount }} Menunggu Approval &bull; {{ $approvedPayoutsCount }} Siap Ditransfer Manual</strong>
                </div>
                <p class="text-teal-900">Tinjau pengajuan pencairan kreator, lakukan auto-deduct token, dan unggah bukti transfer manual.</p>
            </div>
            <x-button size="sm" href="{{ route('admin.payments.payouts') }}" class="whitespace-nowrap">
                Kelola Penukaran Creator &rarr;
            </x-button>
        </div>
    @endif

    <!-- Header Banner (DESIGN.md: Serif-Sans Split & Asymmetric Breathing Room) -->
    <div class="border border-black bg-white p-6 sm:p-8 lg:p-10">
        <div class="flex flex-col md:flex-row justify-between items-start md:items-center gap-6">
            <div class="max-w-2xl">
                <div class="flex items-center gap-2 mb-3 flex-wrap">
                    <x-badge variant="mint">ROOT ACCESS</x-badge>
                    <span class="font-mono text-xs text-neutral-500 uppercase tracking-wider">REVENUE &amp; TOKEN ECONOMY CONTROL PLANE</span>
                </div>
                <h1 class="text-3xl sm:text-4xl text-black tracking-tight mb-2">
                    <span class="font-sans font-light">Superadmin</span>
                    <span class="font-serif italic font-normal ml-1">Control Plane.</span>
                </h1>
                <p class="font-sans font-light text-neutral-600 text-sm sm:text-base leading-relaxed">
                    Pantau pendapatan bersih Midtrans (IDR), sirkulasi token beredar di dompet pengguna, realisasi token yang digunakan pada bingkai berbayar, serta integritas buku besar secara real-time.
                </p>
            </div>

            <div class="flex flex-wrap items-center gap-2.5 shrink-0">
                <x-button variant="secondary" size="sm" href="{{ route('admin.logs.index') }}">Laravel Logs</x-button>
                <x-button variant="secondary" size="sm" href="{{ route('admin.payments.ledger') }}">Log Token &amp; Audit Fraud</x-button>
                <x-button variant="secondary" size="sm" href="{{ route('admin.payments.payouts') }}">Penukaran Creator</x-button>
                <x-button size="sm" href="{{ route('admin.payments.topups') }}">Kelola Top-Up &rarr;</x-button>
            </div>
        </div>
    </div>

    <!-- 4 Key Revenue & Token Economy Metrics -->
    <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-4 sm:gap-6">
        <x-stat-card
            title="TOTAL PENDAPATAN (IDR)"
            value="Rp{{ number_format($totalRevenueIdr, 0, ',', '.') }}"
            subtext="Bulan ini: Rp{{ number_format($monthRevenueIdr, 0, ',', '.') }} &bull; Hari ini: Rp{{ number_format($todayRevenueIdr, 0, ',', '.') }}"
            badge="{{ number_format($totalCreditedCount, 0, ',', '.') }} SETTLED"
            badgeType="mint"
            footer="SISA PEMBULATAN: RP{{ number_format($roundingRemainderIdr, 0, ',', '.') }}"
        />

        <x-stat-card
            title="TOKEN BEREDAR (SUPPLY)"
            value="{{ number_format($circulatingTokens, 0, ',', '.') }} Token"
            subtext="Utama (MAIN): {{ number_format($circulatingMainTokens, 0, ',', '.') }} &bull; Bonus: {{ number_format($circulatingBonusTokens, 0, ',', '.') }}"
            badge="AKTIF DI WALLET"
            badgeType="mint"
            footer="TOTAL DITERBITKAN: {{ number_format($totalMintedTokens, 0, ',', '.') }} TOKEN"
        />

        <x-stat-card
            title="TOKEN DIGUNAKAN (SPENT)"
            value="{{ number_format($totalSpentTokens, 0, ',', '.') }} Token"
            subtext="Bulan ini: {{ number_format($monthSpentTokens, 0, ',', '.') }} &bull; Hari ini: {{ number_format($todaySpentTokens, 0, ',', '.') }}"
            badge="BURN {{ $burnRatePercent }}%"
            badgeType="mono"
            footer="{{ number_format($spendTransactionsCount, 0, ',', '.') }} SESI FRAME BERBAYAR"
        />

        <x-stat-card
            title="INTEGRITAS LEDGER &amp; RISIKO"
            value="{{ $ledgerDiscrepancy === 0 ? 'Seimbang (0)' : 'Selisih '.$ledgerDiscrepancy }}"
            subtext="Antrean Review: {{ $reviewCount }} (Rp{{ number_format($reviewAmountIdr, 0, ',', '.') }})"
            badge="{{ $ledgerDiscrepancy === 0 ? 'VALID' : 'CEK LEDGER' }}"
            badgeType="{{ $ledgerDiscrepancy === 0 ? 'mint' : 'mono' }}"
            footer="FROZEN WALLET: {{ $frozenWalletsCount }} &bull; CLAWBACK: {{ $clawbackCount }}"
        />
    </div>

    <!-- Siklus Aliran Token (Minted -> Spent -> Circulating) & Governance Bar -->
    <div class="border border-black bg-white p-6 sm:p-8">
        <div class="flex flex-col md:flex-row justify-between items-start md:items-center gap-4 pb-5 border-b border-black mb-6">
            <div>
                <span class="font-mono text-[11px] uppercase tracking-widest text-neutral-500">DOUBLE-ENTRY LEDGER BALANCE SHEET</span>
                <h2 class="font-sans font-medium text-xl text-black tracking-tight mt-0.5">Neraca Sirkulasi &amp; Konsumsi Token</h2>
            </div>
            <div class="flex flex-wrap items-center gap-2 text-xs font-mono">
                <a href="{{ route('admin.payments.rates') }}" class="px-3 py-1.5 border border-black bg-neutral-50 hover:bg-black hover:text-white transition">
                    Rate: {{ $activeRate ? $activeRate->describe() : 'Belum diset' }}
                </a>
                <a href="{{ route('admin.payments.promotions') }}" class="px-3 py-1.5 border border-black bg-neutral-50 hover:bg-black hover:text-white transition">
                    Promo Aktif: {{ $activePromotionsCount }}
                </a>
            </div>
        </div>

        <div class="grid grid-cols-1 md:grid-cols-3 gap-5 sm:gap-6">
            <div class="border border-neutral-300 bg-neutral-50 p-5 sm:p-6 space-y-2.5">
                <div class="flex items-center justify-between">
                    <span class="font-mono text-[11px] uppercase text-neutral-500">1. Total Token Diterbitkan (Minted)</span>
                    <x-badge variant="mono">J2 + J3</x-badge>
                </div>
                <div class="text-2xl font-mono font-medium text-black">{{ number_format($totalMintedTokens, 0, ',', '.') }} <span class="text-xs font-sans text-neutral-500">token</span></div>
                <p class="text-xs text-neutral-600 font-mono">
                    Token Dasar: {{ number_format($mintedBaseTokens, 0, ',', '.') }} &bull; Bonus Promo: {{ number_format($mintedBonusTokens, 0, ',', '.') }}
                </p>
            </div>

            <div class="border border-neutral-300 bg-neutral-50 p-5 sm:p-6 space-y-2.5">
                <div class="flex items-center justify-between">
                    <span class="font-mono text-[11px] uppercase text-neutral-500">2. Total Token Digunakan (Realized)</span>
                    <x-badge variant="mono">SPEND</x-badge>
                </div>
                <div class="text-2xl font-mono font-medium text-teal-800">{{ number_format($totalSpentTokens, 0, ',', '.') }} <span class="text-xs font-sans text-neutral-500">token ({{ $burnRatePercent }}%)</span></div>
                <p class="text-xs text-neutral-600 font-mono">
                    Dibelanjakan pada {{ number_format($spendTransactionsCount, 0, ',', '.') }} sesi frame berbayar
                </p>
            </div>

            <div class="border border-neutral-300 bg-neutral-50 p-5 sm:p-6 space-y-2.5">
                <div class="flex items-center justify-between">
                    <span class="font-mono text-[11px] uppercase text-neutral-500">3. Saldo Token Beredar (Liability)</span>
                    <x-badge variant="mint">WALLET</x-badge>
                </div>
                <div class="text-2xl font-mono font-medium text-black">{{ number_format($circulatingTokens, 0, ',', '.') }} <span class="text-xs font-sans text-neutral-500">token</span></div>
                <p class="text-xs text-neutral-600 font-mono">
                    Lot Utama: {{ number_format($circulatingMainTokens, 0, ',', '.') }} &bull; Lot Bonus: {{ number_format($circulatingBonusTokens, 0, ',', '.') }}
                </p>
            </div>
        </div>
    </div>

    <!-- 2-Column Monitoring: Recent Topups & Top Paid Frames by Token Consumption -->
    <div class="grid grid-cols-1 lg:grid-cols-12 gap-8 items-start">
        <!-- Transaksi Top-Up Terkini -->
        <div class="lg:col-span-7 border border-black bg-white">
            <div class="px-6 py-4 border-b border-black flex items-center justify-between">
                <div>
                    <h2 class="font-medium text-base">Transaksi Top-Up Terkini</h2>
                    <p class="text-xs text-neutral-500">Aliran masuk pembayaran Midtrans &amp; kredit token</p>
                </div>
                <a href="{{ route('admin.payments.topups') }}" class="text-xs font-mono underline text-black">Semua Transaksi &rarr;</a>
            </div>
            <div class="overflow-x-auto p-6">
                <table class="w-full text-left text-xs">
                    <thead>
                        <tr class="border-b border-black font-mono text-neutral-500 uppercase bg-neutral-50">
                            <th class="py-3.5 px-4">Order</th>
                            <th class="py-3.5 px-4">User</th>
                            <th class="py-3.5 px-4">Nominal</th>
                            <th class="py-3.5 px-4">Token</th>
                            <th class="py-3.5 px-4">Status</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-neutral-200">
                        @forelse ($recentTopups as $topup)
                            <tr>
                                <td class="py-3.5 px-4 font-mono">
                                    {{ $topup->order_id }}
                                    <div class="text-[10px] text-neutral-500">{{ $topup->created_at->format('d M H:i') }}</div>
                                </td>
                                <td class="py-3.5 px-4">{{ $topup->user?->name ?? '-' }}</td>
                                <td class="py-3.5 px-4 font-mono">Rp{{ number_format($topup->amount, 0, ',', '.') }}</td>
                                <td class="py-3.5 px-4 font-mono">{{ number_format($topup->total_tokens, 0, ',', '.') }}</td>
                                <td class="py-3.5 px-4">
                                    <x-badge variant="{{ $topup->status->value === 'CREDITED' ? 'mint' : 'mono' }}">
                                        {{ $topup->displayStatusLabel() }}
                                    </x-badge>
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="5" class="py-6 text-center text-neutral-400">Belum ada transaksi top-up.</td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>

        <!-- Top Frame Berbayar Penyerap Token -->
        <div class="lg:col-span-5 border border-black bg-white">
            <div class="px-6 py-4 border-b border-black flex items-center justify-between">
                <div>
                    <h2 class="font-medium text-base">Konsumsi Token per Frame</h2>
                    <p class="text-xs text-neutral-500">Bingkai berbayar paling banyak digunakan</p>
                </div>
                <a href="{{ route('frames.index') }}" class="text-xs font-mono underline text-black">Katalog &rarr;</a>
            </div>
            <div class="p-6">
                <table class="w-full text-left text-xs">
                    <thead>
                        <tr class="border-b border-black font-mono text-neutral-500 uppercase bg-neutral-50">
                            <th class="py-3.5 px-4">Frame</th>
                            <th class="py-3.5 px-4 text-right">Sesi</th>
                            <th class="py-3.5 px-4 text-right">Token Terpakai</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-neutral-200">
                        @forelse ($topFramesByToken as $frameStat)
                            <tr>
                                <td class="py-3.5 px-4">
                                    <div class="font-medium text-black">{{ $frameStat->title }}</div>
                                    <div class="font-mono text-[10px] text-neutral-500">Harga: {{ number_format($frameStat->price_points, 0, ',', '.') }} token/sesi</div>
                                </td>
                                <td class="py-3.5 px-4 text-right font-mono">{{ number_format($frameStat->usage_count, 0, ',', '.') }}x</td>
                                <td class="py-3.5 px-4 text-right font-mono font-semibold text-teal-800">{{ number_format($frameStat->tokens_spent, 0, ',', '.') }} token</td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="3" class="py-6 text-center text-neutral-400">Belum ada pemakaian token pada frame berbayar.</td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>
    </div>

    <!-- Aktivitas Sesi Photobooth Aktif & Ringkasan Platform -->
    <div class="border border-black bg-white p-6 sm:p-8">
        <div class="flex flex-col sm:flex-row justify-between items-start sm:items-center gap-4 mb-6 pb-4 border-b border-black">
            <div>
                <h2 class="font-sans font-medium text-lg text-black tracking-tight">Bilik Photobooth Aktif ({{ $activeSessionsCount }} Sesi)</h2>
                <p class="text-xs text-neutral-500 font-light mt-0.5">Total Pengguna Terdaftar: {{ number_format($totalUsersCount, 0, ',', '.') }} &bull; Frame Aktif: {{ number_format($activeFramesCount, 0, ',', '.') }}</p>
            </div>
        </div>

        <div class="overflow-x-auto">
            <table class="w-full text-left text-xs border-collapse">
                <thead>
                    <tr class="border-b border-black font-mono text-neutral-500 uppercase bg-neutral-50">
                        <th class="py-3 px-4">Kode Bilik</th>
                        <th class="py-3 px-4">Host</th>
                        <th class="py-3 px-4">Judul Sesi</th>
                        <th class="py-3 px-4">Frame</th>
                        <th class="py-3 px-4">Take</th>
                        <th class="py-3 px-4">Status</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-neutral-200">
                    @forelse ($activeSessions as $session)
                        <tr class="hover:bg-neutral-50 transition">
                            <td class="py-3 px-4 font-mono font-medium">{{ $session->session_code }}</td>
                            <td class="py-3 px-4">{{ $session->host?->name ?? '-' }}</td>
                            <td class="py-3 px-4">{{ $session->title }}</td>
                            <td class="py-3 px-4">{{ $session->frame?->title ?? '-' }}</td>
                            <td class="py-3 px-4 font-mono">{{ $session->current_take }} / {{ $session->take_limit }}</td>
                            <td class="py-3 px-4"><x-badge variant="mint">{{ strtoupper($session->status) }}</x-badge></td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="6" class="py-6 text-center text-neutral-400">Tidak ada bilik foto yang sedang aktif saat ini.</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>
</div>
@endsection
