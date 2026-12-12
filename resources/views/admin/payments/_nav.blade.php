@php
    $tabs = [
        ['route' => 'admin.payments.settings', 'label' => 'Midtrans'],
        ['route' => 'admin.payments.rates', 'label' => 'Rate Token'],
        ['route' => 'admin.payments.promotions', 'label' => 'Promo Bonus'],
        ['route' => 'admin.payments.topups', 'label' => 'Transaksi Top-Up'],
        ['route' => 'admin.payments.payouts', 'label' => 'Penukaran Creator'],
        ['route' => 'admin.payments.ledger', 'label' => 'Log Token & Audit Fraud'],
    ];
@endphp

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

<div class="border border-black bg-white p-4 sm:p-5 flex flex-wrap items-center gap-2.5 sm:gap-3">
    <x-badge variant="mint">PEMBAYARAN</x-badge>
    @foreach ($tabs as $tab)
        <a href="{{ route($tab['route']) }}"
           class="px-4 py-2 rounded-full text-xs transition {{ request()->routeIs($tab['route']) ? 'bg-[#3c3c3c] text-white font-medium' : 'text-neutral-600 hover:text-black hover:bg-neutral-100' }}">
            {{ $tab['label'] }}
        </a>
    @endforeach
</div>

