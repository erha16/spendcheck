@props(['summary', 'filters', 'rupiah'])

<x-balance-card
    data-dashboard-widget="balance"
    :balance="$summary['accounts']['total']"
    :cash-in="$summary['summary']['cash_in']"
    :cash-out="$summary['summary']['cash_out']"
    account-label="Seluruh akun kas"
    :rupiah="$rupiah"
    {{ $attributes }}
>
    <p>Periode @if(($filters['period'] ?? null) === 'all')semua periode sampai {{ \Carbon\CarbonImmutable::parse($filters['date_to'])->locale('id')->translatedFormat('d M Y') }}@else{{ \Carbon\CarbonImmutable::parse($filters['date_from'])->locale('id')->translatedFormat('d M') }} sampai {{ \Carbon\CarbonImmutable::parse($filters['date_to'])->locale('id')->translatedFormat('d M Y') }}@endif.</p>
    <p>Transfer internal termasuk dalam mutasi kas, tetapi bukan pendapatan atau pengeluaran.</p>
</x-balance-card>
