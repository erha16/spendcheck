@props([
    'id',
    'action',
    'dateFrom' => null,
    'dateTo' => null,
    'label',
    'monthUrl',
    'allUrl',
    'allSelected' => false,
])

<details data-period-picker data-viewport-popover data-popover-mobile="sheet" data-popover-align="end" class="group self-start sm:self-auto">
    <summary data-popover-trigger aria-label="Pilih periode" aria-haspopup="dialog" aria-expanded="false" class="flex min-h-11 max-w-full cursor-pointer list-none items-center gap-2 rounded-xl border border-slate-200 bg-white px-3 text-sm font-medium text-slate-700 shadow-sm transition hover:border-brand-300 hover:bg-brand-50 [&::-webkit-details-marker]:hidden">
        <x-app-icon name="calendar" class="size-4 shrink-0" />
        <span class="min-w-0 truncate">Periode: {{ $label }}</span>
        <x-app-icon name="chevron" class="size-4 shrink-0 transition-transform group-open:rotate-180" />
    </summary>
    <button type="button" data-popover-backdrop class="app-viewport-popover-backdrop" aria-label="Tutup pemilih periode" tabindex="-1" hidden></button>
    <div data-popover-panel role="dialog" aria-label="Pilih periode" tabindex="-1" hidden class="app-overlay-panel">
        <div class="mb-4 flex items-center justify-between">
            <h2 class="text-base font-semibold text-slate-900">Pilih periode</h2>
            <button type="button" data-popover-close aria-label="Tutup pemilih periode" class="app-overlay-close"><x-app-icon name="close" class="size-4" /></button>
        </div>
        <form method="GET" action="{{ $action }}" class="app-overlay-scroll space-y-3">
            {{ $slot }}
            @if($allSelected)<input type="hidden" name="period" value="all">@endif
            <x-date-picker :id="$id.'-date-from'" name="date_from" :value="$allSelected ? '' : ($dateFrom ?? '')" label="Mulai tanggal" :required="false" />
            <x-date-picker :id="$id.'-date-to'" name="date_to" :value="$allSelected ? '' : ($dateTo ?? '')" label="Sampai tanggal" :required="false" />
            <div class="flex flex-col gap-2 border-t border-slate-100 pt-3 sm:flex-row">
                <button class="min-h-11 flex-1 rounded-xl bg-brand-800 px-4 text-sm font-semibold text-white transition hover:bg-brand-900">Terapkan</button>
                <a href="{{ $monthUrl }}" class="flex min-h-11 items-center justify-center rounded-xl border border-slate-300 px-4 text-sm font-semibold text-slate-700 transition hover:bg-slate-50">Bulan ini</a>
            </div>
            <a href="{{ $allUrl }}" aria-current="{{ $allSelected ? 'page' : 'false' }}" class="flex min-h-11 w-full items-center justify-center rounded-xl px-4 text-sm font-medium text-slate-600 transition hover:bg-slate-50 {{ $allSelected ? 'bg-brand-50 text-brand-900' : '' }}">Semua periode</a>
        </form>
    </div>
</details>
