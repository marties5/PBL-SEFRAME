@extends('layouts.app')
@section('title', 'Promo Bonus Token')

@section('content')
<div class="space-y-8">
    @include('admin.payments._nav')

    <div class="border border-black bg-white">
        <div class="px-6 py-4 border-b border-black"><h2 class="font-medium text-base">Ajukan Promo Bonus (Maker)</h2></div>
        <form method="POST" action="{{ route('admin.payments.promotions.store') }}" class="p-6 sm:p-7 grid grid-cols-2 lg:grid-cols-4 gap-5 sm:gap-6">
            @csrf
            <div class="col-span-2">
                <label class="block font-mono text-[11px] uppercase tracking-wider font-semibold text-neutral-700 mb-2">Nama Promo</label>
                <input type="text" name="name" value="{{ old('name') }}" required maxlength="120"
                       class="w-full h-11 px-4 text-sm bg-white border border-black rounded-[16px] outline-none focus:ring-1 focus:ring-black">
            </div>
            <div>
                <label class="block font-mono text-[11px] uppercase tracking-wider font-semibold text-neutral-700 mb-2">Tipe</label>
                <select name="type" id="promoType" class="w-full h-11 px-3 text-sm bg-white border border-black rounded-[16px]">
                    <option value="PERCENT_BONUS" {{ old('type') === 'PERCENT_BONUS' ? 'selected' : '' }}>Bonus Persen</option>
                    <option value="FIXED_BONUS" {{ old('type') === 'FIXED_BONUS' ? 'selected' : '' }}>Bonus Tetap</option>
                    <option value="MULTIPLIER" {{ old('type') === 'MULTIPLIER' ? 'selected' : '' }}>Multiplier (N×)</option>
                </select>
            </div>
            <div id="percentField">
                <label class="block font-mono text-[11px] uppercase tracking-wider font-semibold text-neutral-700 mb-2">Bonus (bps, 1000 = +10%, 10000 = 2×)</label>
                <input type="number" name="bonus_bps" value="{{ old('bonus_bps', 1000) }}" min="1"
                       class="w-full h-11 px-4 text-sm bg-white border border-black rounded-[16px]">
            </div>
            <div id="fixedField" class="hidden">
                <label class="block font-mono text-[11px] uppercase tracking-wider font-semibold text-neutral-700 mb-2">Bonus Token Tetap</label>
                <input type="number" name="bonus_fixed_tokens" value="{{ old('bonus_fixed_tokens') }}" min="1"
                       class="w-full h-11 px-4 text-sm bg-white border border-black rounded-[16px]">
            </div>

            @foreach ([
                ['max_bonus_tokens', 'Cap Bonus (token)'],
                ['min_amount_idr', 'Min Top-Up (Rp)'],
                ['quota_total', 'Kuota Total (redemption)'],
                ['per_user_limit', 'Batas per User'],
                ['budget_tokens', 'Budget Bonus (token)'],
                ['priority', 'Prioritas (kecil dulu)'],
            ] as [$name, $label])
                <div>
                    <label class="block font-mono text-[11px] uppercase tracking-wider font-semibold text-neutral-700 mb-2">{{ $label }}</label>
                    <input type="number" name="{{ $name }}" value="{{ old($name) }}" min="0"
                           class="w-full h-11 px-4 text-sm bg-white border border-black rounded-[16px]">
                </div>
            @endforeach
            <div>
                <label class="block font-mono text-[11px] uppercase tracking-wider font-semibold text-neutral-700 mb-2">Mulai</label>
                <input type="datetime-local" name="starts_at" value="{{ old('starts_at') }}" class="w-full h-11 px-3 text-sm bg-white border border-black rounded-[16px]">
            </div>
            <div>
                <label class="block font-mono text-[11px] uppercase tracking-wider font-semibold text-neutral-700 mb-2">Berakhir</label>
                <input type="datetime-local" name="ends_at" value="{{ old('ends_at') }}" class="w-full h-11 px-3 text-sm bg-white border border-black rounded-[16px]">
            </div>
            <div class="col-span-2 flex items-end">
                <label class="flex items-center gap-2.5 text-sm cursor-pointer py-1">
                    <input type="checkbox" name="first_topup_only" value="1" class="w-4 h-4 accent-black" {{ old('first_topup_only') ? 'checked' : '' }}>
                    <span>Hanya untuk top-up pertama</span>
                </label>
            </div>
            <div class="col-span-2 lg:col-span-4 pt-4 border-t border-black flex flex-wrap items-center gap-3">
                <x-button type="submit" class="h-10 px-5 text-xs">Ajukan Promo</x-button>
                <span class="text-[11px] text-neutral-500">Tidak stacking: promo dengan bonus terbesar yang dipakai. Perlu disetujui superadmin lain.</span>
            </div>
        </form>
    </div>

    <div class="border border-black bg-white">
        <div class="px-6 py-4 border-b border-black"><h2 class="font-medium text-base">Daftar Promo</h2></div>
        <div class="overflow-x-auto p-6">
            <table class="w-full text-left text-xs">
                <thead>
                    <tr class="border-b border-black font-mono text-neutral-500 uppercase bg-neutral-50">
                        <th class="py-3.5 px-4">Promo</th><th class="py-3.5 px-4">Bonus</th><th class="py-3.5 px-4">Periode</th>
                        <th class="py-3.5 px-4">Kuota</th><th class="py-3.5 px-4">Budget</th><th class="py-3.5 px-4">Maker → Checker</th>
                        <th class="py-3.5 px-4">Status</th><th class="py-3.5 px-4 text-right">Aksi</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-neutral-200">
                    @forelse ($promotions as $promo)
                        <tr>
                            <td class="py-3.5 px-4 font-medium">{{ $promo->name }}<div class="font-mono text-[10px] text-neutral-500">min Rp{{ number_format($promo->min_amount_idr, 0, ',', '.') }}{{ $promo->first_topup_only ? ' · top-up pertama' : '' }}</div></td>
                            <td class="py-3.5 px-4 font-mono">
                                @if (in_array($promo->type, ['PERCENT_BONUS', 'MULTIPLIER'], true))
                                    {{ ($promo->bonus_bps / 100).'%' }}
                                @elseif ($promo->type === 'TIERED_BONUS')
                                    {{ $promo->tiers->count() }} tier
                                @else
                                    +{{ $promo->bonus_fixed_tokens }} token
                                @endif
                                @if ($promo->max_bonus_tokens) <div class="text-[10px] text-neutral-500">cap {{ $promo->max_bonus_tokens }}</div> @endif
                            </td>
                            <td class="py-3.5 px-4 font-mono">{{ $promo->starts_at?->format('d M Y H:i') ?? '-' }}<br>s/d {{ $promo->ends_at?->format('d M Y H:i') ?? '∞' }}</td>
                            <td class="py-3.5 px-4 font-mono">{{ $promo->quota_used }} / {{ $promo->quota_total ?? '∞' }}</td>
                            <td class="py-3.5 px-4 font-mono">{{ $promo->budget_used }} / {{ $promo->budget_tokens ?? '∞' }}</td>
                            <td class="py-3.5 px-4">{{ $promo->creator?->name ?? '-' }} → {{ $promo->approver?->name ?? '-' }}</td>
                            <td class="py-3.5 px-4"><x-badge variant="{{ $promo->status === 'ACTIVE' ? 'mint' : 'mono' }}">{{ $promo->status }}</x-badge></td>
                            <td class="py-3.5 px-4 text-right whitespace-nowrap">
                                @if ($promo->status === 'PENDING')
                                    @if ($promo->created_by !== auth()->id())
                                        <form method="POST" action="{{ route('admin.payments.promotions.approve', $promo) }}" class="inline">@csrf<x-button size="sm" type="submit">Setujui</x-button></form>
                                    @else
                                        <span class="text-[11px] text-neutral-500">Menunggu admin lain</span>
                                    @endif
                                @elseif ($promo->status === 'ACTIVE')
                                    <form method="POST" action="{{ route('admin.payments.promotions.pause', $promo) }}" class="inline">@csrf<x-button size="sm" variant="secondary" type="submit">Jeda</x-button></form>
                                @elseif ($promo->status === 'PAUSED')
                                    <form method="POST" action="{{ route('admin.payments.promotions.resume', $promo) }}" class="inline">@csrf<x-button size="sm" type="submit">Aktifkan</x-button></form>
                                @endif
                            </td>
                        </tr>
                    @empty
                        <tr><td colspan="8" class="py-6 text-center text-neutral-400">Belum ada promo.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>

    <script>
        (function () {
            const select = document.getElementById('promoType');
            const percent = document.getElementById('percentField');
            const fixed = document.getElementById('fixedField');
            const sync = () => {
                const isPercent = select.value === 'PERCENT_BONUS' || select.value === 'MULTIPLIER';
                percent.classList.toggle('hidden', !isPercent);
                fixed.classList.toggle('hidden', isPercent);
            };
            select.addEventListener('change', sync);
            sync();
        })();
    </script>
</div>
@endsection
