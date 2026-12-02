@props(['summary', 'visibility', 'period', 'rupiah'])

@php
    $hasPeriodData = ($visibility['cashflow'] && ($summary['cash_in'] !== '0.00' || $summary['cash_out'] !== '0.00'))
        || (($visibility['transactions'] || $visibility['advances']) && $summary['expense_total'] !== '0.00')
        || ($visibility['advances'] && $summary['open_advance_count'] > 0);
@endphp

<section data-dashboard-widget="period-summary" aria-labelledby="summary-title" {{ $attributes->class(['hidden self-start rounded-3xl border border-slate-200 bg-white p-5 sm:p-6 lg:block']) }}>
    <div>
        <h2 id="summary-title" class="text-lg font-semibold text-slate-950">Ringkasan periode</h2>
        <p class="mt-1 text-sm text-slate-500">@if(($period['period'] ?? null) === 'all')Semua periode sampai {{ \Carbon\CarbonImmutable::parse($period['date_to'])->locale('id')->translatedFormat('d M Y') }}@else{{ \Carbon\CarbonImmutable::parse($period['date_from'])->locale('id')->translatedFormat('d M') }} – {{ \Carbon\CarbonImmutable::parse($period['date_to'])->locale('id')->translatedFormat('d M Y') }}@endif</p>
    </div>
    <dl class="mt-4 divide-y divide-slate-100">
        @if($visibility['cashflow'])
            <div class="flex items-center justify-between gap-4 py-3"><dt class="text-sm text-slate-600">Kas masuk</dt><dd class="text-sm font-semibold text-success-text">{{ $rupiah($summary['cash_in']) }}</dd></div>
            <div class="flex items-center justify-between gap-4 py-3"><dt class="text-sm text-slate-600">Kas keluar</dt><dd class="text-sm font-semibold text-slate-900">{{ $rupiah($summary['cash_out']) }}</dd></div>
        @endif
        @if($visibility['transactions'] || $visibility['advances'])
            <div class="flex items-center justify-between gap-4 py-3"><dt class="text-sm text-slate-600">Pengeluaran terverifikasi</dt><dd class="text-sm font-semibold text-slate-900">{{ $rupiah($summary['expense_total']) }}</dd></div>
        @endif
        @if($visibility['advances'])
            <div class="flex items-center justify-between gap-4 py-3"><dt class="text-sm text-slate-600">Bon belum selesai</dt><dd class="text-sm font-semibold text-slate-900">{{ number_format($summary['open_advance_count'], 0, ',', '.') }}</dd></div>
        @endif
    </dl>
    @if(! $hasPeriodData)
        <p class="mt-3 rounded-xl bg-slate-50 p-3 text-xs leading-5 text-slate-500">Belum ada catatan pada periode ini. Pilih periode lain untuk melihat ringkasan sebelumnya.</p>
    @endif
</section>
