@extends('layouts.app')
@section('title', 'Rate Token')

@section('content')
<div class="space-y-8">
    @include('admin.payments._nav')

    <div class="border border-black bg-white p-6 flex flex-wrap items-center justify-between gap-3">
        <div>
            <div class="font-mono text-[11px] uppercase tracking-wider text-neutral-500">Rate aktif sekarang</div>
            <div class="text-2xl font-medium mt-1">{{ $activeRate ? $activeRate->describe() : 'Belum ada rate aktif' }}</div>
            @if ($activeRate)
                <div class="text-xs text-neutral-500 mt-1">
                    Min Rp{{ number_format($activeRate->min_topup_idr, 0, ',', '.') }} · Maks Rp{{ number_format($activeRate->max_topup_idr, 0, ',', '.') }} · Kelipatan Rp{{ number_format($activeRate->step_idr, 0, ',', '.') }}
                </div>
            @endif
        </div>
        <x-badge variant="mint">PEMBULATAN: FLOOR</x-badge>
    </div>

    <div class="border border-black bg-white">
        <div class="px-6 py-4 border-b border-black"><h2 class="font-medium text-base">Ajukan Rate Baru (Maker)</h2></div>
        <form method="POST" action="{{ route('admin.payments.rates.store') }}" class="p-6 sm:p-7 grid grid-cols-2 lg:grid-cols-4 gap-5 sm:gap-6">
            @csrf
            @foreach ([
                ['token_units', 'Token', '1'],
                ['idr_units', 'Per Rupiah', '1000'],
                ['min_topup_idr', 'Min Top-Up (Rp)', '10000'],
                ['max_topup_idr', 'Maks Top-Up (Rp)', '5000000'],
                ['step_idr', 'Kelipatan (Rp)', '1000'],
            ] as [$name, $label, $default])
                <div>
                    <label class="block font-mono text-[11px] uppercase tracking-wider font-semibold text-neutral-700 mb-2">{{ $label }}</label>
                    <input type="number" name="{{ $name }}" value="{{ old($name, $default) }}" min="1" required
                           class="w-full h-11 px-4 text-sm bg-white border border-black rounded-[16px] outline-none focus:ring-1 focus:ring-black">
                </div>
            @endforeach
            <div>
                <label class="block font-mono text-[11px] uppercase tracking-wider font-semibold text-neutral-700 mb-2">Berlaku Mulai</label>
                <input type="datetime-local" name="effective_from" value="{{ old('effective_from') }}"
                       class="w-full h-11 px-3 text-sm bg-white border border-black rounded-[16px] outline-none focus:ring-1 focus:ring-black">
            </div>
            <div class="col-span-2">
                <label class="block font-mono text-[11px] uppercase tracking-wider font-semibold text-neutral-700 mb-2">Catatan</label>
                <input type="text" name="note" value="{{ old('note') }}" maxlength="200"
                       class="w-full h-11 px-4 text-sm bg-white border border-black rounded-[16px] outline-none focus:ring-1 focus:ring-black">
            </div>
            <div class="col-span-2 lg:col-span-4 pt-4 border-t border-black flex flex-wrap items-center gap-3">
                <x-button type="submit" class="h-10 px-5 text-xs">Ajukan Rate</x-button>
                <span class="text-[11px] text-neutral-500">Perlu disetujui superadmin lain. Rate aktif tidak diubah; versi baru menutup versi lama.</span>
            </div>
        </form>
    </div>

    <div class="border border-black bg-white">
        <div class="px-6 py-4 border-b border-black"><h2 class="font-medium text-base">Riwayat Versi Rate</h2></div>
        <div class="overflow-x-auto p-6">
            <table class="w-full text-left text-xs">
                <thead>
                    <tr class="border-b border-black font-mono text-neutral-500 uppercase bg-neutral-50">
                        <th class="py-3.5 px-4">#</th><th class="py-3.5 px-4">Rate</th><th class="py-3.5 px-4">Batas</th><th class="py-3.5 px-4">Berlaku</th>
                        <th class="py-3.5 px-4">Maker / Checker</th><th class="py-3.5 px-4">Status</th><th class="py-3.5 px-4 text-right">Aksi</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-neutral-200">
                    @forelse ($rates as $rate)
                        <tr>
                            <td class="py-3.5 px-4 font-mono">{{ $rate->id }}</td>
                            <td class="py-3.5 px-4 font-medium">{{ $rate->describe() }}</td>
                            <td class="py-3.5 px-4 font-mono">{{ number_format($rate->min_topup_idr, 0, ',', '.') }}–{{ number_format($rate->max_topup_idr, 0, ',', '.') }} / {{ number_format($rate->step_idr, 0, ',', '.') }}</td>
                            <td class="py-3.5 px-4 font-mono">{{ $rate->effective_from?->format('d M Y H:i') ?? '-' }}<br>s/d {{ $rate->effective_to?->format('d M Y H:i') ?? '∞' }}</td>
                            <td class="py-3.5 px-4">{{ $rate->creator?->name ?? 'System' }} → {{ $rate->approver?->name ?? '-' }}</td>
                            <td class="py-3.5 px-4"><x-badge variant="{{ $rate->status === 'APPROVED' ? 'mint' : 'mono' }}">{{ $rate->status }}</x-badge></td>
                            <td class="py-3.5 px-4 text-right">
                                <div class="inline-flex items-center justify-end gap-2">
                                    @if ($rate->status === 'PENDING')
                                        @if ($rate->created_by !== auth()->id())
                                            <form method="POST" action="{{ route('admin.payments.rates.approve', $rate) }}" class="inline">@csrf
                                                <x-button size="sm" type="submit">Setujui</x-button></form>
                                            <form method="POST" action="{{ route('admin.payments.rates.reject', $rate) }}" class="inline">@csrf
                                                <x-button size="sm" variant="secondary" type="submit">Tolak</x-button></form>
                                        @else
                                            <span class="text-[11px] text-neutral-500">Menunggu admin lain</span>
                                        @endif
                                    @endif
                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr><td colspan="7" class="py-6 text-center text-neutral-400">Belum ada rate.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>
</div>
@endsection

