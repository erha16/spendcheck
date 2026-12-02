@extends('layouts.app')

@section('title', 'Bon operasional')
@section('breadcrumb', 'Bon operasional')

@section('content')
    @php
        $statusLabels = [
            'draft' => 'Draft', 'submitted' => 'Diajukan', 'revision_requested' => 'Perlu revisi',
            'approved' => 'Disetujui, menunggu pencairan', 'disbursed' => 'Dicairkan',
            'settlement_in_review' => 'Pemeriksaan pertanggungjawaban', 'partially_accounted' => 'Sebagian dipertanggungjawabkan',
            'return_due' => 'Menunggu pengembalian', 'reimbursement_due' => 'Menunggu penggantian',
            'settled' => 'Selesai', 'rejected' => 'Ditolak', 'cancelled' => 'Dibatalkan',
        ];
        $rupiah = static function (?string $amount): string {
            $integer = explode('.', $amount ?? '0')[0];

            return 'Rp '.preg_replace('/\\B(?=(\\d{3})+(?!\\d))/', '.', $integer);
        };
        $isDriver = auth()->user()->hasRole('driver');
        $driverStatusLabels = [
            'draft' => 'Draft', 'submitted' => 'Diajukan', 'revision_requested' => 'Perlu revisi',
            'approved' => 'Disetujui', 'disbursed' => 'Dicairkan', 'settlement_in_review' => 'Laporan diperiksa',
            'partially_accounted' => 'Sebagian dilaporkan', 'return_due' => 'Menunggu pengembalian',
            'reimbursement_due' => 'Menunggu penggantian', 'settled' => 'Selesai', 'rejected' => 'Ditolak',
            'cancelled' => 'Dibatalkan',
        ];
        $activeFilterCount = collect($filters)->only(['person_user_id', 'activity_id', 'period_from', 'period_to', 'status'])->filter(fn ($value) => filled($value))->count();
    @endphp

    <div class="flex flex-col justify-between gap-4 sm:flex-row sm:items-end">
        <div>
            @unless($isDriver)<p class="text-sm font-medium text-slate-500">Pengajuan dan pertanggungjawaban</p>@endunless
            <h1 class="{{ $isDriver ? '' : 'mt-1' }} text-3xl font-semibold tracking-tight text-slate-950">Bon operasional</h1>
            @unless($isDriver)<p class="mt-2 text-sm text-slate-600">Ringkasan pencairan, beban yang diterima, dan kewajiban setiap bon.</p>@endunless
        </div>
        @can('operational_advances.create')
            <a href="{{ route('operational-advances.create') }}" class="app-quick-action self-start sm:self-auto"><x-app-icon name="plus" class="size-[1.125rem]" /><span>Ajukan bon</span></a>
        @endcan
    </div>

    <form id="operational-advances-filter-form" method="GET" action="{{ route('operational-advances.index') }}" class="relative mt-6 rounded-2xl border border-border-subtle bg-surface p-3 sm:p-4">
        <div class="flex items-center gap-2">
            <label class="min-w-0 flex-1"><span class="sr-only">Cari nomor atau tujuan bon</span><input name="search" value="{{ $filters['search'] ?? '' }}" placeholder="Cari nomor atau tujuan" class="min-h-11 w-full rounded-xl border border-slate-300 bg-white px-3.5 py-2.5 text-sm shadow-sm focus:border-brand-500 focus:ring-1 focus:ring-brand-500"></label>
            <button class="min-h-11 shrink-0 rounded-xl bg-brand-800 px-4 text-sm font-semibold text-white hover:bg-brand-900">Cari</button>
            <details data-viewport-popover data-popover-mobile="sheet" data-popover-align="end">
                <summary data-popover-trigger aria-label="Buka filter bon operasional" aria-haspopup="dialog" aria-controls="operational-advances-filters" aria-expanded="false" class="relative flex size-11 cursor-pointer list-none items-center justify-center rounded-xl border border-slate-300 text-slate-700 hover:bg-slate-50 [&::-webkit-details-marker]:hidden"><x-app-icon name="sliders" class="size-5" />@if($activeFilterCount > 0)<span class="absolute -right-1 -top-1 flex size-5 items-center justify-center rounded-full bg-brand-800 text-[0.65rem] font-semibold text-white">{{ $activeFilterCount }}</span>@endif</summary>
                <button type="button" data-popover-backdrop class="app-viewport-popover-backdrop" aria-label="Tutup filter" tabindex="-1" hidden></button>
                <div id="operational-advances-filters" data-popover-panel data-mobile-sheet role="dialog" aria-labelledby="operational-advances-filters-title" class="app-viewport-popover" hidden>
                    <div class="mb-4 flex items-center justify-between"><h3 id="operational-advances-filters-title" class="text-sm font-semibold text-slate-900">Filter bon operasional</h3><button type="button" data-popover-close class="app-overlay-close" aria-label="Tutup filter"><x-app-icon name="close" class="size-4" /></button></div>
                    <div class="grid grid-cols-1 gap-3 sm:grid-cols-2">
                        <label><span class="mb-1 block text-xs font-medium text-slate-600">Pemohon atau penerima</span><select form="operational-advances-filter-form" name="person_user_id" class="min-h-11 w-full rounded-xl border border-slate-300 bg-white px-3.5 py-2.5 text-sm shadow-sm focus:border-brand-500 focus:ring-1 focus:ring-brand-500"><option value="">Semua orang dalam cakupan akses</option>@foreach($people as $person)<option value="{{ $person->id }}" @selected((string) ($filters['person_user_id'] ?? '') === (string) $person->id)>{{ $person->name }}</option>@endforeach</select></label>
                        <label><span class="mb-1 block text-xs font-medium text-slate-600">Kegiatan</span><select form="operational-advances-filter-form" name="activity_id" class="min-h-11 w-full rounded-xl border border-slate-300 bg-white px-3.5 py-2.5 text-sm shadow-sm focus:border-brand-500 focus:ring-1 focus:ring-brand-500"><option value="">Semua kegiatan</option>@foreach($activities as $activity)<option value="{{ $activity->id }}" @selected((string) ($filters['activity_id'] ?? '') === (string) $activity->id)>{{ $activity->name }}</option>@endforeach</select></label>
                        <x-date-picker id="advance-filter-period-from" name="period_from" :value="$filters['period_from'] ?? ''" label="Periode pengajuan mulai" form="operational-advances-filter-form" :required="false" />
                        <x-date-picker id="advance-filter-period-to" name="period_to" :value="$filters['period_to'] ?? ''" label="Periode pengajuan sampai" form="operational-advances-filter-form" :required="false" />
                        <label><span class="mb-1 block text-xs font-medium text-slate-600">Status</span><select form="operational-advances-filter-form" name="status" class="min-h-11 w-full rounded-xl border border-slate-300 bg-white px-3.5 py-2.5 text-sm shadow-sm focus:border-brand-500 focus:ring-1 focus:ring-brand-500"><option value="">Semua status</option>@foreach($statuses as $status)<option value="{{ $status->value }}" @selected(($filters['status'] ?? '') === $status->value)>{{ $statusLabels[$status->value] ?? $status->value }}</option>@endforeach</select></label>
                    </div>
                    <div class="mt-4 flex items-center gap-3"><button form="operational-advances-filter-form" class="min-h-11 flex-1 rounded-xl bg-brand-800 px-4 text-sm font-semibold text-white hover:bg-brand-900">Terapkan filter</button><a href="{{ route('operational-advances.index') }}" class="flex min-h-11 items-center rounded-xl px-4 text-sm font-medium text-slate-600 hover:bg-slate-100">Reset</a></div>
                </div>
            </details>
        </div>
    </form>

    <div class="{{ $isDriver ? 'mt-6 2xl:overflow-hidden 2xl:rounded-2xl 2xl:border 2xl:border-border-subtle 2xl:bg-surface' : 'mt-8 overflow-hidden rounded-2xl border border-border-subtle bg-surface' }}">
        <div class="grid gap-3 {{ $isDriver ? '' : 'p-3 2xl:hidden sm:p-4' }} 2xl:hidden">
            @forelse($advances as $advance)
                <article class="rounded-2xl border border-border-subtle bg-surface p-4">
                    @if($isDriver)
                        <div class="flex items-start justify-between gap-3">
                            <div class="min-w-0">
                                <a href="{{ route('operational-advances.show', $advance) }}" class="font-semibold text-success-strong hover:underline">{{ $advance->number }}</a>
                                <p class="mt-1 break-words text-sm text-slate-700">{{ $advance->purpose }}</p>
                            </div>
                            <span class="shrink-0 rounded-full bg-slate-100 px-2.5 py-1 text-xs font-medium text-slate-700">{{ $driverStatusLabels[$advance->status] ?? $advance->status }}</span>
                        </div>
                        <div class="mt-3 flex items-end justify-between gap-3 border-t border-border-subtle pt-3">
                            <div><p class="text-xs text-slate-500">{{ $advance->approved_amount === null ? 'Nominal diajukan' : 'Nominal disetujui' }}</p><p class="mt-0.5 font-semibold tabular-nums text-slate-900">{{ $rupiah($advance->approved_amount ?? $advance->requested_amount) }}</p></div>
                            <div class="text-right"><p class="text-xs text-slate-500">Jatuh tempo</p><p class="mt-0.5 text-sm font-medium text-slate-900">{{ $advance->due_date->format('d M Y') }}</p>@if($advance->overdue_days > 0)<p class="mt-0.5 text-xs font-medium text-danger-text">Terlambat {{ $advance->overdue_days }} hari</p>@endif</div>
                        </div>
                        @if((float) $advance->reconciliation_summary['reimbursement_outstanding'] > 0 || (in_array($advance->status, ['disbursed', 'partially_accounted', 'return_due', 'reimbursement_due'], true) && (int) $advance->responsible_user_id === (int) auth()->id() && auth()->user()->can('operational_advances.submit')))
                            <div class="mt-3 flex flex-wrap items-center justify-between gap-2 border-t border-border-subtle pt-3">
                                @if((float) $advance->reconciliation_summary['reimbursement_outstanding'] > 0)<p class="text-xs font-medium text-info-strong">Reimburse belum dibayar · {{ $rupiah($advance->reconciliation_summary['reimbursement_outstanding']) }}</p>@else<span></span>@endif
                                @if(in_array($advance->status, ['disbursed', 'partially_accounted', 'return_due', 'reimbursement_due'], true) && (int) $advance->responsible_user_id === (int) auth()->id() && auth()->user()->can('operational_advances.submit'))
                                    <a href="{{ route('operational-advances.settlements.create', $advance) }}" class="inline-flex min-h-9 items-center rounded-lg bg-brand-primary px-3 text-xs font-semibold text-white">Lapor belanja</a>
                                @endif
                            </div>
                        @endif
                    @else
                    <div class="flex items-start justify-between gap-3">
                        <div class="min-w-0">
                            <a href="{{ route('operational-advances.show', $advance) }}" class="font-semibold text-success-strong hover:underline">{{ $advance->number }}</a>
                            <p class="mt-1 break-words text-sm font-medium text-slate-900">{{ $advance->purpose }}</p>
                            <p class="mt-1 text-xs text-slate-500">{{ $advance->activity?->name ?? 'Tanpa kegiatan' }}</p>
                        </div>
                        <span class="shrink-0 rounded-full bg-slate-100 px-2.5 py-1 text-xs font-medium text-slate-700">{{ $statusLabels[$advance->status] ?? $advance->status }}</span>
                    </div>
                    <dl class="mt-4 grid grid-cols-2 gap-x-4 gap-y-3 border-t border-slate-100 pt-3 text-sm">
                        <div><dt class="text-xs text-slate-500">Pemohon</dt><dd class="mt-0.5 break-words font-medium text-slate-900">{{ $advance->requester?->name }}</dd></div>
                        <div><dt class="text-xs text-slate-500">Penerima</dt><dd class="mt-0.5 break-words font-medium text-slate-900">{{ $advance->responsibleUser?->name }}</dd></div>
                        <div><dt class="text-xs text-slate-500">Diminta</dt><dd class="mt-0.5 font-semibold tabular-nums text-slate-900">{{ $rupiah($advance->requested_amount) }}</dd></div>
                        <div><dt class="text-xs text-slate-500">Disetujui</dt><dd class="mt-0.5 font-semibold tabular-nums text-slate-900">{{ $advance->approved_amount === null ? '—' : $rupiah($advance->approved_amount) }}</dd></div>
                        <div><dt class="text-xs text-slate-500">Dicairkan neto</dt><dd class="mt-0.5 font-semibold tabular-nums text-slate-900">{{ $rupiah($advance->reconciliation_summary['disbursed']) }}</dd></div>
                        <div><dt class="text-xs text-slate-500">Beban diterima</dt><dd class="mt-0.5 font-semibold tabular-nums text-slate-900">{{ $rupiah($advance->reconciliation_summary['accepted_expense']) }}</dd></div>
                        <div><dt class="text-xs text-slate-500">Sisa dikembalikan</dt><dd class="mt-0.5 font-semibold tabular-nums text-slate-900">{{ $rupiah($advance->reconciliation_summary['return_outstanding']) }}</dd></div>
                        <div><dt class="text-xs text-slate-500">Penggantian tertunda</dt><dd class="mt-0.5 font-semibold tabular-nums text-slate-900">{{ $rupiah($advance->reconciliation_summary['reimbursement_outstanding']) }}</dd></div>
                    </dl>
                    <div class="mt-3 flex flex-wrap items-center justify-between gap-2 border-t border-slate-100 pt-3 text-xs">
                        <span class="text-slate-600">Jatuh tempo <strong class="font-semibold text-slate-900">{{ $advance->due_date->format('d M Y') }}</strong></span>
                        @if($advance->overdue_days > 0)<span class="font-medium text-danger-text">Terlambat {{ $advance->overdue_days }} hari</span>@endif
                    </div>
                    @endif
                </article>
            @empty
                <p class="px-4 py-12 text-center text-sm text-slate-500">Belum ada bon yang sesuai dengan filter.</p>
            @endforelse
        </div>
        <div role="region" aria-label="Daftar bon operasional, tabel lebar dapat digulir horizontal" tabindex="0" class="hidden overflow-x-auto 2xl:block">
            @if($isDriver)
                <table class="min-w-[840px] text-left text-sm">
                    <thead class="bg-slate-50 text-xs uppercase text-slate-500"><tr><th class="px-4 py-3">Bon operasional</th><th class="px-4 py-3 text-right">Nominal</th><th class="px-4 py-3">Jatuh tempo</th><th class="px-4 py-3">Status</th><th class="px-4 py-3">Aksi</th></tr></thead>
                    <tbody class="divide-y divide-slate-100">
                        @forelse($advances as $advance)
                            <tr>
                                <td class="max-w-md px-4 py-4"><a href="{{ route('operational-advances.show', $advance) }}" class="font-semibold text-success-strong hover:underline">{{ $advance->number }}</a><p class="mt-1 truncate text-slate-600">{{ $advance->purpose }}</p></td>
                                <td class="whitespace-nowrap px-4 py-4 text-right font-medium">{{ $rupiah($advance->approved_amount ?? $advance->requested_amount) }}</td>
                                <td class="whitespace-nowrap px-4 py-4">{{ $advance->due_date->format('d M Y') }}@if($advance->overdue_days > 0)<span class="mt-1 block text-xs font-medium text-danger-text">Terlambat {{ $advance->overdue_days }} hari</span>@endif</td>
                                <td class="whitespace-nowrap px-4 py-4"><span class="rounded-full bg-slate-100 px-2.5 py-1 text-xs font-medium text-slate-700">{{ $driverStatusLabels[$advance->status] ?? $advance->status }}</span>@if((float) $advance->reconciliation_summary['reimbursement_outstanding'] > 0)<span class="mt-1 block text-xs font-medium text-info-strong">Reimburse belum dibayar · {{ $rupiah($advance->reconciliation_summary['reimbursement_outstanding']) }}</span>@endif</td>
                                <td class="whitespace-nowrap px-4 py-4">@if(in_array($advance->status, ['disbursed', 'partially_accounted', 'return_due', 'reimbursement_due'], true) && (int) $advance->responsible_user_id === (int) auth()->id() && auth()->user()->can('operational_advances.submit'))<a href="{{ route('operational-advances.settlements.create', $advance) }}" class="font-semibold text-success-strong hover:underline">Lapor belanja</a>@else<span class="text-slate-400">—</span>@endif</td>
                            </tr>
                        @empty
                            <tr><td colspan="5" class="px-4 py-12 text-center text-slate-500">Belum ada bon yang sesuai dengan filter.</td></tr>
                        @endforelse
                    </tbody>
                </table>
            @else
            <table class="min-w-[1400px] text-left text-sm">
                <thead class="bg-slate-50 text-xs uppercase text-slate-500"><tr><th class="whitespace-nowrap px-4 py-3">Bon / Kegiatan</th><th class="whitespace-nowrap px-4 py-3">Pemohon / Penerima</th><th class="whitespace-nowrap px-4 py-3 text-right">Diminta</th><th class="whitespace-nowrap px-4 py-3 text-right">Disetujui</th><th class="whitespace-nowrap px-4 py-3 text-right">Dicairkan neto</th><th class="whitespace-nowrap px-4 py-3 text-right">Beban diterima</th><th class="whitespace-nowrap px-4 py-3 text-right">Sisa dikembalikan</th><th class="whitespace-nowrap px-4 py-3 text-right">Payable</th><th class="whitespace-nowrap px-4 py-3">Jatuh tempo / status</th></tr></thead>
                <tbody class="divide-y divide-slate-100">
                    @forelse($advances as $advance)
                        <tr>
                            <td class="max-w-sm px-4 py-4"><a href="{{ route('operational-advances.show', $advance) }}" class="font-semibold text-success-strong hover:underline">{{ $advance->number }}</a><p class="mt-1 truncate text-slate-600">{{ $advance->purpose }}</p><p class="mt-1 text-xs text-slate-500">{{ $advance->activity?->name ?? 'Tanpa kegiatan' }}</p></td>
                            <td class="whitespace-nowrap px-4 py-4"><span class="block">{{ $advance->requester?->name }}</span><span class="mt-1 block text-xs text-slate-500">Penerima: {{ $advance->responsibleUser?->name }}</span></td>
                            <td class="whitespace-nowrap px-4 py-4 text-right">{{ $rupiah($advance->requested_amount) }}</td>
                            <td class="whitespace-nowrap px-4 py-4 text-right">{{ $advance->approved_amount === null ? '—' : $rupiah($advance->approved_amount) }}</td>
                            <td class="whitespace-nowrap px-4 py-4 text-right">{{ $rupiah($advance->reconciliation_summary['disbursed']) }}</td>
                            <td class="whitespace-nowrap px-4 py-4 text-right">{{ $rupiah($advance->reconciliation_summary['accepted_expense']) }}</td>
                            <td class="whitespace-nowrap px-4 py-4 text-right">{{ $rupiah($advance->reconciliation_summary['return_outstanding']) }}</td>
                            <td class="whitespace-nowrap px-4 py-4 text-right">{{ $rupiah($advance->reconciliation_summary['reimbursement_outstanding']) }}</td>
                            <td class="whitespace-nowrap px-4 py-4"><span class="block">{{ $advance->due_date->format('d M Y') }}</span><span class="mt-1 inline-block rounded-full bg-slate-100 px-2.5 py-1 text-xs font-medium text-slate-700">{{ $statusLabels[$advance->status] ?? $advance->status }}</span>@if($advance->overdue_days > 0)<span class="mt-1 block text-xs font-medium text-danger-text">Terlambat {{ $advance->overdue_days }} hari</span>@endif</td>
                        </tr>
                    @empty
                        <tr><td colspan="9" class="px-4 py-12 text-center text-slate-500">Belum ada bon yang sesuai dengan filter.</td></tr>
                    @endforelse
                </tbody>
            </table>
            @endif
        </div>
    </div>
    <div class="mt-5">{{ $advances->links() }}</div>
@endsection
