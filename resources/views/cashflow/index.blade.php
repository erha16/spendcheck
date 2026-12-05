@extends('layouts.app')

@section('title', 'Arus kas')

@section('content')
    @php
        $selectedAccountIds = array_map('intval', $filters['cash_account_ids'] ?? []);
        $selectedKinds = $filters['movement_kinds'] ?? [];
        $quickFilter = $filters['quick_filter'] ?? 'all';
        $activeFilterCount = count($selectedAccountIds) + count($selectedKinds);
        $rupiah = static function ($amount): string {
            $amount = (string) ($amount ?? '0');
            $negative = str_starts_with($amount, '-');
            $parts = explode('.', ltrim($amount, '-'));
            $whole = $parts[0];
            $fraction = str_pad(substr($parts[1] ?? '00', 0, 2), 2, '0');
            $decimal = trim($fraction, '0') === '' ? '' : ','.$fraction;

            return ($negative ? '-Rp ' : 'Rp ').preg_replace('/\B(?=(\d{3})+(?!\d))/', '.', $whole).$decimal;
        };
        $accountLinkFilters = $filters;
        unset($accountLinkFilters['cash_account_ids']);
        $quickLinkFilters = $filters;
        unset($quickLinkFilters['quick_filter']);
        $periodCarryFilters = $filters;
        unset($periodCarryFilters['date_from'], $periodCarryFilters['date_to'], $periodCarryFilters['period']);
        $allPeriodsFilters = [...$periodCarryFilters, 'period' => 'all'];
        $thisMonthFilters = [...$periodCarryFilters, 'date_from' => now()->startOfMonth()->toDateString(), 'date_to' => now()->toDateString()];
        $advancedResetFilters = $filters;
        unset($advancedResetFilters['movement_kinds']);
        $movementGroups = $movements->getCollection()->groupBy(fn ($movement) => \Illuminate\Support\Carbon::parse($movement->occurred_at)->toDateString());
        $today = now()->toDateString();
        $yesterday = now()->subDay()->toDateString();
        $periodLabel = ($filters['period'] ?? null) === 'all' ? 'semua periode' : match (true) {
            ! empty($filters['date_from']) && ! empty($filters['date_to']) => \Illuminate\Support\Carbon::parse($filters['date_from'])->locale('id')->translatedFormat('d M Y').' sampai '.\Illuminate\Support\Carbon::parse($filters['date_to'])->locale('id')->translatedFormat('d M Y'),
            ! empty($filters['date_from']) => 'mulai '.\Illuminate\Support\Carbon::parse($filters['date_from'])->locale('id')->translatedFormat('d M Y'),
            ! empty($filters['date_to']) => 'sampai '.\Illuminate\Support\Carbon::parse($filters['date_to'])->locale('id')->translatedFormat('d M Y'),
            default => 'semua catatan',
        };
        $periodButtonLabel = ($filters['period'] ?? null) === 'all' ? 'Semua periode' : match (true) {
            ! empty($filters['date_from']) && ! empty($filters['date_to']) => \Illuminate\Support\Carbon::parse($filters['date_from'])->locale('id')->translatedFormat('d M').' – '.\Illuminate\Support\Carbon::parse($filters['date_to'])->locale('id')->translatedFormat('d M Y'),
            ! empty($filters['date_from']) => 'Mulai '.\Illuminate\Support\Carbon::parse($filters['date_from'])->locale('id')->translatedFormat('d M Y'),
            ! empty($filters['date_to']) => 'Sampai '.\Illuminate\Support\Carbon::parse($filters['date_to'])->locale('id')->translatedFormat('d M Y'),
            default => 'Semua catatan',
        };
        $quickFilters = ['all' => 'Semua', 'in' => 'Masuk', 'out' => 'Keluar', 'transfer' => 'Transfer'];
    @endphp

    <div class="flex flex-wrap items-center justify-between gap-3">
        <h1 class="text-3xl font-semibold tracking-tight text-slate-950">Arus kas</h1>
        <div class="flex flex-wrap items-center gap-2">
            <a href="{{ route('opening-balances.index') }}" class="inline-flex min-h-11 items-center rounded-xl border border-border-control bg-surface px-3 text-sm font-semibold text-text-primary hover:bg-slate-50">Saldo awal</a>
            <x-period-picker
                id="cashflow-period"
                :action="route('cashflow.index')"
                :date-from="$filters['date_from'] ?? null"
                :date-to="$filters['date_to'] ?? null"
                :label="$periodButtonLabel"
                :month-url="route('cashflow.index', $thisMonthFilters)"
                :all-url="route('cashflow.index', $allPeriodsFilters)"
                :all-selected="($filters['period'] ?? null) === 'all'"
            >
                @foreach($periodCarryFilters as $filterName => $filterValue)
                    @if(is_array($filterValue))
                        @foreach($filterValue as $value)<input type="hidden" name="{{ $filterName }}[]" value="{{ $value }}">@endforeach
                    @elseif(filled($filterValue))
                        <input type="hidden" name="{{ $filterName }}" value="{{ $filterValue }}">
                    @endif
                @endforeach
            </x-period-picker>
        </div>
    </div>

    <x-balance-card
        :balance="$currentBalance"
        :cash-in="$periodTotals['cash_in']"
        :cash-out="$periodTotals['cash_out']"
        :account-label="count($selectedAccountIds) === 1 ? ($cashAccounts->firstWhere('id', $selectedAccountIds[0])?->name ?? 'Akun terpilih') : (count($selectedAccountIds) > 1 ? count($selectedAccountIds).' akun terpilih' : 'Seluruh akun kas')"
        :rupiah="$rupiah"
        class="mt-5"
    >
        <p>Saldo akhir periode | {{ \Illuminate\Support\Carbon::parse($periodEndDate)->locale('id')->translatedFormat('d M Y') }}: <span class="font-semibold text-white">{{ $rupiah($periodEndBalance) }}</span></p>
        <p>Arus kas {{ $periodLabel }}. Saldo dihitung dari ledger kas. Transfer internal termasuk dalam mutasi, tetapi bukan pendapatan atau pengeluaran.</p>
    </x-balance-card>

    <section aria-labelledby="accounts-title" class="mt-6 lg:mt-7">
        <div class="flex flex-wrap items-end justify-between gap-3"><div><h2 id="accounts-title" class="text-lg font-semibold text-slate-950">Akun kas</h2><p class="mt-1 text-xs text-slate-500">{{ $selectedAccountIds === [] ? 'Pilih akun untuk menyaring mutasi.' : count($selectedAccountIds).' akun dipilih.' }}</p></div><a href="{{ route('cashflow.index', $accountLinkFilters) }}" @if($selectedAccountIds === []) aria-current="true" @endif class="rounded-full px-3 py-2 text-xs font-semibold {{ $selectedAccountIds === [] ? 'bg-brand-100 text-brand-900' : 'bg-white text-slate-600 hover:bg-slate-100' }}">Semua akun</a></div>
        @if($cashAccounts->isNotEmpty())
            <div class="mt-3 grid grid-cols-2 gap-2 sm:gap-3 lg:grid-cols-[repeat(auto-fit,minmax(15rem,1fr))]">
                @foreach($cashAccounts as $cashAccount)
                    @php
                        $isSelectedAccount = in_array($cashAccount->id, $selectedAccountIds, true);
                        $accountSelection = $selectedAccountIds;
                        if ($isSelectedAccount) {
                            $accountSelection = array_values(array_diff($accountSelection, [$cashAccount->id]));
                        } else {
                            $accountSelection[] = $cashAccount->id;
                        }
                        $accountSelectionFilters = $accountSelection === [] ? $accountLinkFilters : array_merge($accountLinkFilters, ['cash_account_ids' => $accountSelection]);
                    @endphp
                    <x-account-card :account="$cashAccount" :balance="$rupiah($cashAccount->ledger_balance)" :href="route('cashflow.index', $accountSelectionFilters)" :selected="$isSelectedAccount" />
                @endforeach
            </div>
        @else
            <p class="mt-3 rounded-2xl border border-border-subtle bg-surface p-5 text-sm text-text-secondary">Belum ada akun kas yang dapat ditampilkan.</p>
        @endif
    </section>

    <section aria-labelledby="movement-title" class="mt-7">
        <div class="flex items-center justify-between gap-3"><h2 id="movement-title" class="text-lg font-semibold text-slate-950">Mutasi kas</h2><span class="text-xs text-slate-500">{{ number_format($movements->total(), 0, ',', '.') }} catatan</span></div>

        <form id="cashflow-filter-form" method="GET" action="{{ route('cashflow.index') }}" class="relative mt-4 rounded-2xl border border-border-subtle bg-surface p-3 sm:p-4">
            @if($quickFilter !== 'all')<input type="hidden" name="quick_filter" value="{{ $quickFilter }}">@endif
            @if(($filters['period'] ?? null) === 'all')<input type="hidden" name="period" value="all">@endif
            @if(filled($filters['date_from'] ?? null))<input type="hidden" name="date_from" value="{{ $filters['date_from'] }}">@endif
            @if(filled($filters['date_to'] ?? null))<input type="hidden" name="date_to" value="{{ $filters['date_to'] }}">@endif
            @foreach($selectedAccountIds as $selectedAccountId)<input type="hidden" name="cash_account_ids[]" value="{{ $selectedAccountId }}">@endforeach
            <div class="flex items-center gap-2">
                <label class="min-w-0 flex-1"><span class="sr-only">Cari catatan arus kas</span><input name="search" value="{{ $filters['search'] ?? '' }}" placeholder="Cari keterangan atau nomor" class="min-h-11 w-full rounded-xl border border-slate-300 text-sm"></label>
                <button class="min-h-11 shrink-0 rounded-xl bg-brand-800 px-4 text-sm font-semibold text-white hover:bg-brand-900">Cari</button>
                <details data-viewport-popover data-popover-mobile="sheet" data-popover-align="end">
                    <summary data-popover-trigger aria-label="Buka filter lanjutan" aria-haspopup="dialog" aria-controls="cashflow-advanced-filters" aria-expanded="false" class="relative flex size-11 cursor-pointer list-none items-center justify-center rounded-xl border border-slate-300 text-slate-700 hover:bg-slate-50 [&::-webkit-details-marker]:hidden"><x-app-icon name="sliders" class="size-5" />@if($activeFilterCount > 0)<span class="absolute -right-1 -top-1 flex size-5 items-center justify-center rounded-full bg-brand-800 text-[0.65rem] font-semibold text-white">{{ $activeFilterCount }}</span>@endif</summary>
                    <button type="button" data-popover-backdrop class="app-viewport-popover-backdrop" aria-label="Tutup filter" tabindex="-1" hidden></button>
                    <div id="cashflow-advanced-filters" data-popover-panel data-mobile-sheet role="dialog" aria-labelledby="cashflow-advanced-filters-title" class="app-viewport-popover" hidden>
                        <div class="mb-4 flex items-center justify-between"><h3 id="cashflow-advanced-filters-title" class="text-sm font-semibold text-slate-900">Filter lanjutan</h3><button type="button" data-popover-close class="app-overlay-close" aria-label="Tutup filter"><x-app-icon name="close" class="size-4" /></button></div>
                        <div class="grid grid-cols-1 gap-4">
                            <fieldset class="rounded-2xl border border-slate-200 bg-slate-50 p-3 sm:p-4">
                                <legend class="px-1 text-xs font-semibold text-slate-700">Jenis mutasi</legend>
                                <p class="mb-3 text-xs text-slate-500">Pilih satu atau beberapa jenis yang ingin ditampilkan.</p>
                                <div class="grid max-h-64 grid-cols-1 gap-2 overflow-y-auto sm:grid-cols-2 xl:grid-cols-3">
                                    @foreach($movementTypes as $kind => $label)
                                        <label class="flex min-h-11 cursor-pointer items-center gap-3 rounded-xl border border-slate-200 bg-white px-3 text-sm text-slate-700 transition hover:border-brand-300 hover:bg-brand-50">
                                            <input form="cashflow-filter-form" type="checkbox" name="movement_kinds[]" value="{{ $kind }}" @checked(in_array($kind, $selectedKinds, true)) class="size-4 shrink-0 rounded border border-slate-300 text-brand-800 focus:ring-brand-500">
                                            <span>{{ $label }}</span>
                                        </label>
                                    @endforeach
                                </div>
                            </fieldset>
                        </div>
                        <div class="mt-4 flex flex-col gap-2 sm:flex-row">
                            <button form="cashflow-filter-form" class="min-h-11 flex-1 rounded-xl bg-brand-800 px-4 text-sm font-semibold text-white hover:bg-brand-900">Terapkan filter</button>
                            @if($selectedKinds !== [])<a href="{{ route('cashflow.index', $advancedResetFilters) }}" class="flex min-h-11 items-center justify-center rounded-xl border border-slate-300 bg-white px-4 text-sm font-medium text-slate-700 hover:bg-slate-50">Reset jenis</a>@endif
                        </div>
                    </div>
                </details>
            </div>
        </form>

        <nav aria-label="Filter cepat mutasi" class="mt-3 grid grid-cols-4 gap-1 rounded-2xl bg-slate-100 p-1 sm:inline-grid sm:min-w-[25rem]">
            @foreach($quickFilters as $filterValue => $filterLabel)
                <a href="{{ route('cashflow.index', $filterValue === 'all' ? $quickLinkFilters : array_merge($quickLinkFilters, ['quick_filter' => $filterValue])) }}" @if($quickFilter === $filterValue) aria-current="page" @endif class="flex min-h-10 items-center justify-center rounded-xl px-2 text-xs font-semibold transition-colors sm:px-4 sm:text-sm {{ $quickFilter === $filterValue ? 'bg-white text-brand-900 shadow-sm' : 'text-slate-600 hover:text-slate-950' }}">{{ $filterLabel }}</a>
            @endforeach
        </nav>

        @if($movements->isEmpty())
            <div class="mt-4 rounded-2xl border border-border-subtle bg-surface px-5 py-7 text-center"><h3 class="text-sm font-semibold text-slate-900">Belum ada mutasi yang cocok</h3><p class="mt-1 text-xs text-slate-500">Ubah filter atau <a href="{{ route('cashflow.index') }}" class="font-semibold text-brand-800 hover:text-brand-900">hapus filter</a>.</p></div>
        @else
            @foreach($movementGroups as $date => $group)
                @php
                    $dateLabel = $date === $today
                        ? 'Hari ini'
                        : ($date === $yesterday ? 'Kemarin' : \Illuminate\Support\Carbon::parse($date)->locale('id')->translatedFormat('l, d F Y'));
                @endphp
                <section aria-label="Mutasi {{ $dateLabel }}" class="mt-5">
                    <h3 class="mb-2 px-1 text-sm font-semibold text-slate-700">{{ $dateLabel }}</h3>
                    <ol class="divide-y divide-slate-100 rounded-2xl border border-border-subtle bg-surface px-3 sm:px-5">
                        @foreach($group as $movement)
                            @php
                                $movementLabel = $movementTypes[$movement->kind] ?? $movement->kind;
                                $movementIcon = match ($movement->kind) {
                                    'income', 'advance_return' => 'arrow-up-right',
                                    'expense', 'advance_repay', 'reimburse_pay' => 'receipt',
                                    'transfer_in', 'transfer_out' => 'wallet',
                                    'opening_balance' => 'bank',
                                    'advance_payout' => 'briefcase',
                                    'reversal' => 'history',
                                    default => 'wallet',
                                };
                                $amountPrefix = (float) $movement->amount == 0.0 ? '' : ($movement->direction === 'in' ? '+' : '-');
                                $amountColor = $movement->direction === 'in' ? 'text-success-text' : 'text-danger-text';
                            @endphp
                            <li class="py-3 sm:py-4">
                                <div class="flex min-w-0 items-start gap-3 sm:items-center sm:gap-4">
                                    <span class="mt-0.5 flex size-9 shrink-0 items-center justify-center rounded-xl {{ $movement->kind === 'transfer_in' || $movement->kind === 'transfer_out' ? 'bg-info-soft text-info-text' : ($movement->direction === 'in' ? 'bg-success-soft text-success-text' : 'bg-danger-soft text-danger-text') }}"><x-app-icon :name="$movementIcon" class="size-[1.125rem]" /></span>
                                    <div class="min-w-0 flex-1">
                                        @if($movement->transaction_public_id && auth()->user()->can('transactions.view'))
                                            <a href="{{ route('transactions.show', ['transaction' => $movement->transaction_public_id]) }}" class="block truncate text-sm font-semibold text-slate-900 hover:text-brand-800">{{ $movement->description }}</a>
                                        @else
                                            <p class="truncate text-sm font-semibold text-slate-900">{{ $movement->description }}</p>
                                        @endif
                                        <div class="mt-1 flex flex-wrap items-center gap-x-2 gap-y-1 text-xs text-slate-500"><span class="font-medium {{ str_starts_with($movement->kind, 'transfer_') ? 'text-info-text' : '' }}">{{ $movementLabel }}</span><span>| {{ $movement->cash_account_name }}</span><span>| {{ \Illuminate\Support\Carbon::parse($movement->occurred_at)->locale('id')->translatedFormat('H:i') }}</span></div>
                                    </div>
                                    <div class="w-[42%] max-w-44 shrink-0 text-right"><p class="break-words text-sm font-semibold tabular-nums {{ $amountColor }}">{{ $amountPrefix }}{{ $rupiah($movement->amount) }}</p><p class="mt-1 break-words text-[0.68rem] tabular-nums text-slate-500">Saldo berjalan {{ $rupiah($movement->running_balance) }}</p></div>
                                </div>
                                <details class="group ml-12 mt-2 sm:ml-[3.25rem]">
                                    <summary class="inline-flex min-h-11 cursor-pointer list-none items-center gap-1.5 text-xs font-medium text-brand-800 [&::-webkit-details-marker]:hidden"><span>Detail mutasi</span><x-app-icon name="chevron" class="size-3 transition-transform group-open:rotate-180" /></summary>
                                    <dl class="mt-2 grid grid-cols-1 gap-x-5 gap-y-2 rounded-xl bg-slate-50 p-3 text-xs sm:grid-cols-2">
                                        <div><dt class="text-slate-500">Jenis mutasi</dt><dd class="mt-0.5 font-medium text-slate-800">{{ $movementLabel }}@if(str_starts_with($movement->kind, 'transfer_')) | Transfer internal @endif</dd></div>
                                        <div><dt class="text-slate-500">Arah saldo</dt><dd class="mt-0.5 font-medium text-slate-800">{{ $movement->direction === 'in' ? 'Kas masuk' : 'Kas keluar' }}</dd></div>
                                        <div><dt class="text-slate-500">Tanggal kejadian</dt><dd class="mt-0.5 font-medium text-slate-800">{{ \Illuminate\Support\Carbon::parse($movement->occurred_at)->locale('id')->translatedFormat('d M Y, H:i') }}</dd></div>
                                        <div><dt class="text-slate-500">Dicatat</dt><dd class="mt-0.5 font-medium text-slate-800">{{ \Illuminate\Support\Carbon::parse($movement->recorded_at)->locale('id')->translatedFormat('d M Y, H:i') }}</dd></div>
                                        @if($movement->transaction_public_id)<div><dt class="text-slate-500">Nomor transaksi</dt><dd class="mt-0.5 font-medium text-slate-800">{{ $movement->transaction_number }}</dd></div>@endif
                                        <div><dt class="text-slate-500">Saldo akun setelah mutasi</dt><dd class="mt-0.5 font-semibold tabular-nums text-slate-900">{{ $rupiah($movement->running_balance) }}</dd></div>
                                    </dl>
                                </details>
                            </li>
                        @endforeach
                    </ol>
                </section>
            @endforeach
            <div class="mt-5">{{ $movements->onEachSide(1)->links() }}</div>
        @endif
    </section>
@endsection
