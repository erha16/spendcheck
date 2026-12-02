@props(['summary', 'filters', 'rupiah', 'maxCash', 'maxExpense'])

<details data-dashboard-widget="analytics" {{ $attributes->class(['group rounded-3xl border border-slate-200 bg-white p-5 sm:p-6']) }}>
    <summary class="flex min-h-11 cursor-pointer list-none items-center justify-between gap-4 [&::-webkit-details-marker]:hidden">
        <span><span class="block text-base font-semibold text-slate-900"><span class="lg:hidden">Analitik periode</span><span class="hidden lg:block">Lihat tren</span></span><span class="mt-1 hidden text-sm text-slate-500 lg:block">Analitik ringkas untuk periode yang dipilih.</span></span>
        <x-app-icon name="chevron" class="size-5 text-slate-500 transition-transform group-open:rotate-180" />
    </summary>
    <div class="mt-4 divide-y divide-white/15 rounded-2xl bg-brand-900 px-4 text-white sm:px-5 lg:hidden">
        <p class="py-3 text-xs text-brand-100">Periode @if(($filters['period'] ?? null) === 'all')semua@else{{ \Carbon\CarbonImmutable::parse($filters['date_from'])->locale('id')->translatedFormat('d M') }}–@endif{{ \Carbon\CarbonImmutable::parse($filters['date_to'])->locale('id')->translatedFormat('d M Y') }}</p>
        @if($summary['visibility']['cashflow'])
            <div class="flex items-center justify-between gap-3 py-3"><span class="text-sm text-brand-100">Kas masuk</span><span class="text-sm font-semibold tabular-nums">+{{ $rupiah($summary['summary']['cash_in']) }}</span></div>
            <div class="flex items-center justify-between gap-3 py-3"><span class="text-sm text-brand-100">Kas keluar</span><span class="text-sm font-semibold tabular-nums">−{{ $rupiah($summary['summary']['cash_out']) }}</span></div>
        @endif
        @if($summary['visibility']['transactions'] || $summary['visibility']['advances'])
            <div class="flex items-center justify-between gap-3 py-3"><span class="text-sm text-brand-100">Pengeluaran terverifikasi</span><span class="text-right text-sm font-semibold tabular-nums">{{ $rupiah($summary['summary']['expense_total']) }}</span></div>
        @endif
        @if($summary['visibility']['advances'])
            <div class="flex items-center justify-between gap-3 py-3"><span class="text-sm text-brand-100">Bon belum selesai</span><span class="text-sm font-semibold">{{ number_format($summary['summary']['open_advance_count'], 0, ',', '.') }}</span></div>
        @endif
    </div>
    <div class="mt-5 grid grid-cols-1 gap-6 md:grid-cols-2">
        @if($summary['analytics']['cash_chart'] !== [])
            <div>
                <h3 class="text-sm font-semibold text-slate-800">Arus kas per bulan</h3>
                <div class="mt-4 space-y-3">
                    @foreach($summary['analytics']['cash_chart'] as $row)
                        <div>
                            <div class="mb-1 flex justify-between gap-3 text-xs text-slate-600"><span>{{ $row['label'] }}</span><span>Masuk {{ $rupiah($row['in']) }} · Keluar {{ $rupiah($row['out']) }}</span></div>
                            <div class="flex h-1.5 gap-1"><span class="rounded-full bg-success" style="width: {{ min(100, (float) $row['in'] / $maxCash * 100) }}%"></span><span class="rounded-full bg-danger" style="width: {{ min(100, (float) $row['out'] / $maxCash * 100) }}%"></span></div>
                        </div>
                    @endforeach
                </div>
                <p class="mt-3 text-xs text-slate-500">Transfer dihitung sebagai pergerakan akun, bukan pendapatan atau beban.</p>
            </div>
        @endif
        @if($summary['analytics']['expense_trend'] !== [])
            <div>
                <h3 class="text-sm font-semibold text-slate-800">Pengeluaran terverifikasi per bulan</h3>
                <div class="mt-4 space-y-3">
                    @foreach($summary['analytics']['expense_trend'] as $row)
                        <div>
                            <div class="mb-1 flex justify-between gap-3 text-xs text-slate-600"><span>{{ $row['label'] }}</span><span>{{ $rupiah($row['amount']) }}</span></div>
                            <div class="h-1.5 rounded-full bg-slate-100"><div class="h-1.5 rounded-full bg-brand-700" style="width: {{ min(100, abs((float) $row['amount']) / $maxExpense * 100) }}%"></div></div>
                        </div>
                    @endforeach
                </div>
                <p class="mt-3 text-xs text-slate-500">Pencairan bon bukan pengeluaran terverifikasi.</p>
            </div>
        @endif
    </div>
</details>
