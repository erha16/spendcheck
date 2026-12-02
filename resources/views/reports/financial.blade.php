@extends('layouts.app')

@section('title', 'Laporan keuangan')
@section('breadcrumb', 'Laporan keuangan')

@section('content')
    @php
        $rupiah = static function (?string $amount): string {
            $amount = $amount ?? '0';
            $negative = str_starts_with($amount, '-');
            $whole = explode('.', ltrim($amount, '-'))[0];

            return ($negative ? '-Rp ' : 'Rp ').preg_replace('/\B(?=(\d{3})+(?!\d))/', '.', $whole);
        };
        $statusLabels = [
            'draft' => 'Draft', 'submitted' => 'Diajukan', 'revision_requested' => 'Perlu revisi', 'approved' => 'Disetujui',
            'disbursed' => 'Dicairkan', 'settlement_in_review' => 'Pemeriksaan', 'partially_accounted' => 'Sebagian dipertanggungjawabkan',
            'return_due' => 'Menunggu pengembalian', 'reimbursement_due' => 'Menunggu pembayaran', 'settled' => 'Selesai',
            'rejected' => 'Ditolak', 'cancelled' => 'Dibatalkan',
        ];
        $activeFilterCount = collect($filters)->only([
            'person_user_id', 'category_id', 'subcategory_id', 'activity_id', 'cash_account_id', 'advance_status', 'type',
        ])->filter(fn ($value) => filled($value))->count();
        $periodLabel = \Carbon\CarbonImmutable::parse($filters['date_from'])->locale('id')->translatedFormat('d M Y')
            .' – '.\Carbon\CarbonImmutable::parse($filters['date_to'])->locale('id')->translatedFormat('d M Y');
        $ownAdvanceOnly = ! auth()->user()->can('cashflow.view')
            && ! auth()->user()->can('transactions.view')
            && ! auth()->user()->can('operational_advances.view')
            && auth()->user()->can('operational_advances.view_own');
        $visibleMetricCount = (auth()->user()->can('cashflow.view') ? 6 : 0)
            + (auth()->user()->can('transactions.view') || auth()->user()->can('operational_advances.view') || auth()->user()->can('operational_advances.view_own') ? 1 : 0);
        $metricGridColumns = $visibleMetricCount === 1 ? 'xl:grid-cols-1' : 'xl:grid-cols-3';
    @endphp

    <div class="flex flex-col justify-between gap-4 sm:flex-row sm:items-end">
        <div><p class="text-sm font-medium text-slate-500">{{ $ownAdvanceOnly ? 'Bon operasional Anda' : 'Pelaporan' }}</p><h1 class="mt-1 text-3xl font-semibold tracking-tight text-slate-950">{{ $ownAdvanceOnly ? 'Laporan bon dan pengeluaran Anda' : 'Laporan keuangan operasional' }}</h1><p class="mt-2 text-sm text-slate-600">{{ $ownAdvanceOnly ? 'Ringkasan realisasi belanja bon dan sisa tanggung jawab Anda.' : 'Ringkasan uang masuk, pengeluaran, dan sisa bon.' }}</p></div>
        <details data-viewport-popover data-popover-mobile="sheet" data-popover-align="end">
            <summary data-popover-trigger aria-label="Buka opsi ekspor laporan" aria-haspopup="dialog" aria-controls="financial-report-export" aria-expanded="false" class="flex min-h-11 cursor-pointer list-none items-center gap-2 rounded-xl border border-slate-300 bg-white px-4 text-sm font-semibold text-slate-700 hover:bg-slate-50 [&::-webkit-details-marker]:hidden">Ekspor</summary>
            <button type="button" data-popover-backdrop class="app-viewport-popover-backdrop" aria-label="Tutup ekspor" tabindex="-1" hidden></button>
            <div id="financial-report-export" data-popover-panel data-mobile-sheet role="dialog" aria-labelledby="financial-report-export-title" class="app-viewport-popover" hidden>
                <div class="mb-4 flex items-center justify-between"><h3 id="financial-report-export-title" class="text-sm font-semibold text-slate-900">Ekspor laporan</h3><button type="button" data-popover-close class="app-overlay-close" aria-label="Tutup ekspor"><x-app-icon name="close" class="size-4" /></button></div>
                <form method="GET" action="{{ route('reports.financial.export', ['format' => 'pdf']) }}" class="space-y-4">
                    @foreach(['date_from', 'date_to', 'person_user_id', 'category_id', 'subcategory_id', 'activity_id', 'cash_account_id', 'advance_status', 'type'] as $exportFilter)
                        @if(filled($filters[$exportFilter] ?? null))<input type="hidden" name="{{ $exportFilter }}" value="{{ $filters[$exportFilter] }}">@endif
                    @endforeach
                    <label class="flex cursor-pointer items-start gap-3 rounded-xl border border-slate-200 p-3 text-sm text-slate-800"><input type="checkbox" name="include_attachments" value="1" class="mt-0.5 size-4 rounded border border-slate-300 text-brand-800 focus:ring-brand-500"><span><span class="block font-medium">Sertakan bukti transaksi</span><span class="mt-1 block text-xs leading-5 text-slate-500">Jika bukti tidak dapat digabung ke PDF, unduhan berisi laporan dan berkas asli dalam ZIP.</span></span></label>
                    <div class="flex flex-col gap-2 sm:flex-row"><button type="submit" class="min-h-11 flex-1 rounded-xl bg-brand-800 px-4 text-sm font-semibold text-white hover:bg-brand-900">Ekspor PDF</button><button type="submit" formaction="{{ route('reports.financial.export', ['format' => 'excel']) }}" class="min-h-11 flex-1 rounded-xl border border-slate-300 bg-white px-4 text-sm font-semibold text-slate-700 hover:bg-slate-50">Ekspor Excel</button></div>
                </form>
            </div>
        </details>
    </div>

    <form id="financial-report-filter-form" method="GET" action="{{ route('reports.financial') }}" data-custom-selects data-custom-date-pickers class="relative mt-6 rounded-2xl border border-slate-200 bg-white p-3 sm:p-4">
        <div class="flex flex-col gap-3 sm:flex-row sm:items-center sm:justify-between">
            <div>
                <p class="text-xs font-medium text-slate-500">Periode laporan</p>
                <p class="mt-1 text-sm font-semibold text-slate-900">{{ $periodLabel }}</p>
            </div>
            <details data-viewport-popover data-popover-mobile="sheet" data-popover-align="end">
                <summary data-popover-trigger aria-label="Buka filter laporan" aria-haspopup="dialog" aria-controls="financial-report-filters" aria-expanded="false" class="relative flex min-h-11 cursor-pointer list-none items-center justify-center gap-2 rounded-xl border border-slate-300 px-4 text-sm font-semibold text-slate-700 hover:bg-slate-50 [&::-webkit-details-marker]:hidden"><x-app-icon name="sliders" class="size-5" /><span>Filter</span>@if($activeFilterCount > 0)<span class="flex size-5 items-center justify-center rounded-full bg-brand-800 text-[0.65rem] font-semibold text-white">{{ $activeFilterCount }}</span>@endif</summary>
                <button type="button" data-popover-backdrop class="app-viewport-popover-backdrop" aria-label="Tutup filter" tabindex="-1" hidden></button>
                <div id="financial-report-filters" data-popover-panel data-mobile-sheet role="dialog" aria-labelledby="financial-report-filters-title" class="app-viewport-popover" hidden>
                    <div class="mb-4 flex items-center justify-between"><h3 id="financial-report-filters-title" class="text-sm font-semibold text-slate-900">Filter laporan keuangan</h3><button type="button" data-popover-close class="app-overlay-close" aria-label="Tutup filter"><x-app-icon name="close" class="size-4" /></button></div>
                    <div class="grid grid-cols-1 gap-3 sm:grid-cols-2 lg:grid-cols-3">
                        <x-date-picker id="financial-report-date-from" name="date_from" :value="$filters['date_from']" label="Dari tanggal" form="financial-report-filter-form" />
                        <x-date-picker id="financial-report-date-to" name="date_to" :value="$filters['date_to']" label="Sampai tanggal" form="financial-report-filter-form" />
                        <label><span class="mb-1 block text-xs font-medium text-slate-600">Orang / pemegang bon</span><select form="financial-report-filter-form" name="person_user_id" class="min-h-11 w-full rounded-xl border border-slate-300 bg-white px-3.5 py-2.5 text-sm shadow-sm focus:border-brand-500 focus:ring-1 focus:ring-brand-500"><option value="">Semua dalam cakupan akses</option>@foreach($people as $person)<option value="{{ $person->id }}" @selected((string) ($filters['person_user_id'] ?? '') === (string) $person->id)>{{ $person->name }}</option>@endforeach</select></label>
                        <label><span class="mb-1 block text-xs font-medium text-slate-600">Kategori</span><select form="financial-report-filter-form" name="category_id" class="min-h-11 w-full rounded-xl border border-slate-300 bg-white px-3.5 py-2.5 text-sm shadow-sm focus:border-brand-500 focus:ring-1 focus:ring-brand-500"><option value="">Semua kategori</option>@foreach($categories as $category)<option value="{{ $category->id }}" @selected((string) ($filters['category_id'] ?? '') === (string) $category->id)>{{ $category->name }}</option>@endforeach</select></label>
                        <label><span class="mb-1 block text-xs font-medium text-slate-600">Subkategori</span><select form="financial-report-filter-form" name="subcategory_id" class="min-h-11 w-full rounded-xl border border-slate-300 bg-white px-3.5 py-2.5 text-sm shadow-sm focus:border-brand-500 focus:ring-1 focus:ring-brand-500"><option value="">Semua subkategori</option>@foreach($subcategories as $subcategory)<option value="{{ $subcategory->id }}" @selected((string) ($filters['subcategory_id'] ?? '') === (string) $subcategory->id)>{{ $subcategory->name }}</option>@endforeach</select></label>
                        <label><span class="mb-1 block text-xs font-medium text-slate-600">Kegiatan</span><select form="financial-report-filter-form" name="activity_id" class="min-h-11 w-full rounded-xl border border-slate-300 bg-white px-3.5 py-2.5 text-sm shadow-sm focus:border-brand-500 focus:ring-1 focus:ring-brand-500"><option value="">Semua kegiatan</option>@foreach($activities as $activity)<option value="{{ $activity->id }}" @selected((string) ($filters['activity_id'] ?? '') === (string) $activity->id)>{{ $activity->name }}</option>@endforeach</select></label>
                        @if(auth()->user()->can('cashflow.view'))<label><span class="mb-1 block text-xs font-medium text-slate-600">Akun kas</span><select form="financial-report-filter-form" name="cash_account_id" class="min-h-11 w-full rounded-xl border border-slate-300 bg-white px-3.5 py-2.5 text-sm shadow-sm focus:border-brand-500 focus:ring-1 focus:ring-brand-500"><option value="">Semua akun</option>@foreach($cashAccounts as $account)<option value="{{ $account->id }}" @selected((string) ($filters['cash_account_id'] ?? '') === (string) $account->id)>{{ $account->name }}</option>@endforeach</select></label>@endif
                        @if(auth()->user()->can('operational_advances.report') || auth()->user()->can('operational_advances.view'))<label><span class="mb-1 block text-xs font-medium text-slate-600">Status bon</span><select form="financial-report-filter-form" name="advance_status" class="min-h-11 w-full rounded-xl border border-slate-300 bg-white px-3.5 py-2.5 text-sm shadow-sm focus:border-brand-500 focus:ring-1 focus:ring-brand-500"><option value="">Semua status</option>@foreach($statuses as $status)<option value="{{ $status->value }}" @selected(($filters['advance_status'] ?? '') === $status->value)>{{ $statusLabels[$status->value] ?? $status->value }}</option>@endforeach</select></label>@endif
                        <label><span class="mb-1 block text-xs font-medium text-slate-600">Jenis transaksi / sumber</span><select form="financial-report-filter-form" name="type" class="min-h-11 w-full rounded-xl border border-slate-300 bg-white px-3.5 py-2.5 text-sm shadow-sm focus:border-brand-500 focus:ring-1 focus:ring-brand-500"><option value="">Semua jenis</option>@foreach($types as $type => $label)<option value="{{ $type }}" @selected(($filters['type'] ?? '') === $type)>{{ $label }}</option>@endforeach</select></label>
                    </div>
                    <div class="mt-4 flex flex-col gap-2 sm:flex-row"><button form="financial-report-filter-form" class="min-h-11 flex-1 rounded-xl bg-brand-800 px-4 text-sm font-semibold text-white hover:bg-brand-900">Terapkan filter</button><a href="{{ route('reports.financial', ['reset_period' => 1]) }}" class="flex min-h-11 items-center justify-center rounded-xl px-4 text-sm font-medium text-slate-600 hover:bg-slate-100">Reset periode dan filter</a></div>
                    <p class="mt-3 text-xs leading-5 text-slate-500">Tanggal, orang, dan kegiatan berlaku untuk seluruh laporan. Filter lainnya hanya berlaku pada bagian terkait.</p>
                </div>
            </details>
        </div>
    </form>

    <section class="mt-6" aria-labelledby="financial-report-summary-title">
        <div class="mb-3">
            <h2 id="financial-report-summary-title" class="text-lg font-semibold text-slate-950">Ringkasan keuangan</h2>
            <p class="mt-1 text-sm text-slate-600">Kas masuk, kas keluar, dan realisasi beban pada periode terpilih.</p>
        </div>
        <div class="grid grid-cols-1 gap-3 sm:grid-cols-2 {{ $metricGridColumns }}">
        @if(auth()->user()->can('cashflow.view'))
            <x-report-metric-card label="Kas masuk aktual" :value="$rupiah($cash_in)" tone="text-success-text" />
            <x-report-metric-card label="Kas keluar aktual" :value="$rupiah($cash_out)" tone="text-danger-text" />
            <x-report-metric-card label="Pencairan bon · kas keluar" :value="$rupiah($cash_event_totals['advance_payout'])" />
            <x-report-metric-card label="Pengembalian · kas masuk" :value="$rupiah($cash_event_totals['advance_return'])" />
            <x-report-metric-card label="Pembayaran kekurangan · kas keluar" :value="$rupiah($cash_event_totals['advance_repay'])" />
            <x-report-metric-card label="Pembayaran reimburse · kas keluar" :value="$rupiah($cash_event_totals['reimburse_pay'])" />
        @endif
        @if(auth()->user()->can('transactions.view') || auth()->user()->can('operational_advances.view') || auth()->user()->can('operational_advances.view_own'))<x-report-metric-card label="Realisasi beban sah" :value="$rupiah($expense_total)" />@endif
        </div>
    </section>

    @if(auth()->user()->can('cashflow.view'))
        <x-reports.cashflow-widget :cashflow="$cashflow" :rupiah="$rupiah" />
    @endif

    <x-reports.expense-widget :expenses="$expenses" :rupiah="$rupiah" />

    @if(auth()->user()->can('operational_advances.report') || auth()->user()->can('operational_advances.view') || auth()->user()->can('operational_advances.view_own'))
        <x-reports.advance-widget :advances="$advances" :status-labels="$statusLabels" :rupiah="$rupiah" />
    @endif
@endsection
