@props(['balance', 'cashIn', 'cashOut', 'accountLabel', 'rupiah'])

<x-summary-hero data-balance-card aria-label="Saldo dan arus kas periode ini" {{ $attributes->class(['bg-brand-900 shadow-sm']) }}>
    <div class="grid grid-cols-1 gap-3 xl:grid-cols-[minmax(0,1.2fr)_minmax(0,0.8fr)] xl:items-end xl:gap-8">
        <div class="min-w-0">
            <p class="text-sm font-medium text-brand-100">Saldo saat ini</p>
            <p class="mt-2 break-words text-2xl font-semibold tracking-tight tabular-nums sm:mt-3 sm:text-4xl">{{ $rupiah($balance) }}</p>
            <p class="mt-1 truncate text-xs text-brand-100 sm:mt-2">{{ $accountLabel }}</p>
        </div>
        <div class="grid grid-cols-2 gap-2.5 sm:gap-3">
            <div class="rounded-2xl border border-white/10 bg-white/10 px-3 py-2 xl:px-4 xl:py-3">
                <p class="text-xs text-brand-100">Kas masuk</p>
                <p class="mt-1 whitespace-nowrap text-xs font-semibold tabular-nums min-[375px]:text-sm xl:text-lg">{{ (float) $cashIn === 0.0 ? '' : '+' }}{{ $rupiah($cashIn) }}</p>
            </div>
            <div class="rounded-2xl border border-white/10 bg-white/10 px-3 py-2 xl:px-4 xl:py-3">
                <p class="text-xs text-brand-100">Kas keluar</p>
                <p class="mt-1 whitespace-nowrap text-xs font-semibold tabular-nums min-[375px]:text-sm xl:text-lg">{{ (float) $cashOut === 0.0 ? '' : '−' }}{{ $rupiah($cashOut) }}</p>
            </div>
        </div>
    </div>
    <details class="group mt-3 border-t border-white/15 pt-2 sm:mt-4 sm:pt-3">
        <summary class="inline-flex min-h-11 cursor-pointer list-none items-center gap-2 text-xs font-medium text-brand-100 [&::-webkit-details-marker]:hidden"><span>Lihat rincian periode dan ledger</span><x-app-icon name="chevron" class="size-4 transition-transform group-open:rotate-180" /></summary>
        <div class="mt-3 grid grid-cols-1 gap-3 text-xs text-brand-100 sm:grid-cols-2">
            {{ $slot }}
        </div>
    </details>
</x-summary-hero>
