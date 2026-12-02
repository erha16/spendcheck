@extends('layouts.app')

@section('title', 'Transaksi')
@section('breadcrumb', 'Transaksi')

@section('content')
    @php
        $statusLabels = ['draft' => 'Draft', 'submitted' => 'Diajukan', 'revision_requested' => 'Perlu revisi', 'rejected' => 'Ditolak', 'posted' => 'Tercatat', 'reversed' => 'Dikoreksi', 'cancelled' => 'Dibatalkan'];
        $typeLabels = ['income' => 'Pemasukan', 'expense' => 'Pengeluaran', 'transfer' => 'Transfer'];
        $today = now()->toDateString();
        $yesterday = now()->subDay()->toDateString();
        $activeFilterCount = collect($filters)->except('search')->filter(fn ($value) => $value !== null && $value !== '' && $value !== [])->count();
        $hasActiveFilters = collect($filters)->filter(fn ($value) => $value !== null && $value !== '' && $value !== [])->isNotEmpty();
        $groupedTransactions = $transactions->getCollection()->groupBy(fn ($transaction) => $transaction->occurred_at->toDateString());
    @endphp

    <div class="flex flex-col justify-between gap-4 sm:flex-row sm:items-end">
        <div><p class="text-sm font-medium text-slate-500">Riwayat keuangan</p><h1 class="mt-1 text-3xl font-semibold tracking-tight text-slate-950">Transaksi</h1><p class="mt-2 text-sm text-slate-600">Catatan pemasukan, pengeluaran, dan transfer.</p></div>
        <div class="flex flex-wrap gap-2">
            @can('transactions.review')<a href="{{ route('transactions.review-queue') }}" class="flex min-h-11 items-center rounded-xl border border-border-control bg-surface px-4 text-sm font-semibold text-text-secondary transition-colors hover:bg-surface-sunken">Perlu diperiksa</a>@endcan
            @canany(['transactions.income.create', 'transactions.expense.create', 'transactions.transfer.create'])<a href="{{ route('transactions.create') }}" class="app-quick-action self-start sm:self-auto"><x-app-icon name="plus" class="size-[1.125rem]" /><span>Transaksi baru</span></a>@endcanany
        </div>
    </div>

    <section aria-label="Pencarian dan filter transaksi" class="mt-6 rounded-2xl border border-border-subtle bg-surface p-3 sm:p-4">
        <div class="flex items-center gap-2.5 sm:gap-3">
            <form id="transaction-filter-form" method="GET" action="{{ route('transactions.index') }}" class="flex min-w-0 flex-1 items-center gap-2">
                <label class="min-w-0 flex-1"><span class="sr-only">Cari transaksi</span><input name="search" value="{{ $filters['search'] ?? '' }}" placeholder="Cari nomor atau deskripsi" class="min-h-11 w-full rounded-xl border border-border-control bg-surface px-3.5 text-sm text-text-primary placeholder:text-text-muted focus:border-brand-primary focus:outline-none focus:ring-1 focus:ring-brand-primary"></label>
                <button type="submit" class="min-h-11 shrink-0 rounded-xl bg-brand-primary px-4 text-sm font-semibold text-text-inverse transition-colors hover:bg-brand-hover">Cari</button>
                @if($hasActiveFilters)<a href="{{ route('transactions.index') }}" class="hidden min-h-11 shrink-0 items-center rounded-xl px-3 text-sm font-medium text-text-secondary transition-colors hover:bg-surface-sunken sm:inline-flex">Reset</a>@endif
            </form>
            <details data-viewport-popover data-popover-mobile="sheet" data-popover-align="end" @if($activeFilterCount > 0) open @endif>
                <summary data-popover-trigger aria-label="Buka filter transaksi" aria-haspopup="dialog" aria-controls="transaction-filters-panel" aria-expanded="{{ $activeFilterCount > 0 ? 'true' : 'false' }}" class="relative inline-flex min-h-11 shrink-0 cursor-pointer list-none items-center justify-center gap-2 rounded-xl border border-border-control bg-surface px-3.5 text-sm font-semibold text-text-primary transition-colors hover:bg-surface-sunken [&::-webkit-details-marker]:hidden">
                    <x-app-icon name="sliders" class="size-4" />
                    <span>Filter</span>
                    @if($activeFilterCount > 0)<span class="flex size-5 items-center justify-center rounded-full bg-brand-subtle text-xs font-semibold text-brand-primary">{{ $activeFilterCount }}</span>@endif
                </summary>
                <div class="app-viewport-popover-backdrop" data-popover-backdrop aria-hidden="true" hidden></div>
                <div id="transaction-filters-panel" data-popover-panel role="dialog" aria-labelledby="transaction-filters-title" tabindex="-1" hidden class="app-viewport-popover p-4 sm:p-5">
                    <div class="mb-4 flex items-center justify-between gap-3"><h2 id="transaction-filters-title" class="text-base font-semibold text-text-primary">Filter transaksi</h2><button type="button" data-popover-close aria-label="Tutup filter" class="app-overlay-close"><x-app-icon name="close" class="size-4" /></button></div>
                    <div class="app-overlay-scroll grid grid-cols-1 gap-3 sm:grid-cols-2">
                        <label><span class="mb-1 block text-xs font-medium text-text-secondary">Jenis</span><select name="type" form="transaction-filter-form" class="min-h-11 w-full rounded-xl border border-border-control bg-surface px-3 text-sm text-text-primary focus:border-brand-primary focus:outline-none focus:ring-1 focus:ring-brand-primary"><option value="">Semua jenis</option>@foreach($typeLabels as $value => $label)<option value="{{ $value }}" @selected(($filters['type'] ?? '') === $value)>{{ $label }}</option>@endforeach</select></label>
                        <label><span class="mb-1 block text-xs font-medium text-text-secondary">Status</span><select name="status" form="transaction-filter-form" class="min-h-11 w-full rounded-xl border border-border-control bg-surface px-3 text-sm text-text-primary focus:border-brand-primary focus:outline-none focus:ring-1 focus:ring-brand-primary"><option value="">Semua status</option>@foreach($statusLabels as $value => $label)<option value="{{ $value }}" @selected(($filters['status'] ?? '') === $value)>{{ $label }}</option>@endforeach</select></label>
                        <x-date-picker id="transaction-filter-date-from" name="date_from" :value="$filters['date_from'] ?? ''" label="Mulai tanggal" form="transaction-filter-form" :required="false" />
                        <x-date-picker id="transaction-filter-date-to" name="date_to" :value="$filters['date_to'] ?? ''" label="Sampai tanggal" form="transaction-filter-form" :required="false" />
                        @if($responsibleUsers->isNotEmpty())
                            <label class="sm:col-span-2"><span class="mb-1 block text-xs font-medium text-text-secondary">Penanggung jawab</span><select name="responsible_user_id" form="transaction-filter-form" class="min-h-11 w-full rounded-xl border border-border-control bg-surface px-3 text-sm text-text-primary focus:border-brand-primary focus:outline-none focus:ring-1 focus:ring-brand-primary"><option value="">Semua orang</option>@foreach($responsibleUsers as $responsibleUser)<option value="{{ $responsibleUser->id }}" @selected((string) ($filters['responsible_user_id'] ?? '') === (string) $responsibleUser->id)>{{ $responsibleUser->name }}</option>@endforeach</select></label>
                        @endif
                    </div>
                    <div class="mt-4 flex gap-2 border-t border-border-subtle pt-3">
                        @if($hasActiveFilters)<a href="{{ route('transactions.index') }}" class="inline-flex min-h-11 items-center justify-center rounded-xl border border-border-control px-4 text-sm font-medium text-text-secondary hover:bg-surface-sunken sm:hidden">Reset</a>@endif
                        <button type="submit" form="transaction-filter-form" class="app-quick-action flex-1">Terapkan filter</button>
                    </div>
                </div>
            </details>
        </div>
        @if($hasActiveFilters)<div class="mt-1 flex justify-end sm:hidden"><a href="{{ route('transactions.index') }}" class="inline-flex min-h-11 items-center px-2 text-sm font-medium text-text-secondary underline underline-offset-2">Reset pencarian dan filter</a></div>@endif
    </section>

    @if($transactions->isEmpty())
        <section class="mt-8 rounded-2xl border border-border-subtle bg-surface px-5 py-10 text-center">
            <span class="mx-auto flex size-11 items-center justify-center rounded-2xl bg-brand-50 text-brand-800"><x-app-icon name="receipt" class="size-5" /></span>
            <h2 class="mt-3 text-sm font-semibold text-slate-900">Belum ada transaksi yang cocok</h2>
            <p class="mx-auto mt-1 max-w-sm text-sm leading-6 text-slate-500">Ubah kata kunci atau filter untuk melihat catatan lainnya.</p>
        </section>
    @else
        <section aria-label="Aktivitas transaksi" class="mt-8 space-y-7">
            @foreach($groupedTransactions as $date => $dayTransactions)
                @php($dateLabel = $date === $today ? 'Hari ini' : ($date === $yesterday ? 'Kemarin' : \Carbon\CarbonImmutable::parse($date)->locale('id')->translatedFormat('l, d F Y')))
                <div>
                    <h2 class="mb-2 text-sm font-semibold text-slate-700">{{ $dateLabel }}</h2>
                    <ul class="divide-y divide-border-subtle rounded-2xl border border-border-subtle bg-surface px-4 sm:px-5">
                        @foreach($dayTransactions as $transaction)
                            @php($isInflow = $transaction->type === 'income')
                            <li><a href="{{ route('transactions.show', $transaction) }}" class="flex min-h-[4.5rem] items-center gap-3 py-3 sm:gap-4">
                                <span class="flex size-10 shrink-0 items-center justify-center rounded-xl {{ $transaction->type === 'transfer' ? 'bg-slate-100 text-slate-600' : ($isInflow ? 'bg-success-soft text-success-text' : 'bg-danger-soft text-danger-text') }}"><x-app-icon :name="$transaction->type === 'transfer' ? 'wallet' : ($isInflow ? 'arrow-up-right' : 'receipt')" class="size-[1.125rem]" /></span>
                                <span class="min-w-0 flex-1"><span class="block truncate text-sm font-semibold text-slate-900">{{ $transaction->description }}</span><span class="mt-1 block truncate text-xs text-slate-500">{{ $transaction->number }} · {{ $typeLabels[$transaction->type] }} · {{ $transaction->occurred_at->locale('id')->translatedFormat('H:i') }}@if($transaction->responsibleUser) · {{ $transaction->responsibleUser->name }}@endif</span></span>
                                <span class="shrink-0 text-right"><span class="block text-sm font-semibold {{ $isInflow ? 'text-success-text' : 'text-slate-900' }}">{{ $isInflow ? '+' : ($transaction->type === 'expense' ? '−' : '') }}Rp {{ number_format((float) $transaction->total_amount, 2, ',', '.') }}</span><span class="mt-1 inline-block rounded-full bg-slate-100 px-2 py-0.5 text-[0.68rem] font-medium text-slate-600">{{ $statusLabels[$transaction->status] ?? $transaction->status }}</span></span>
                            </a></li>
                        @endforeach
                    </ul>
                </div>
            @endforeach
        </section>
        <div class="mt-6">{{ $transactions->links() }}</div>
    @endif
@endsection
