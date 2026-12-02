@props(['accounts', 'rupiah'])

<section data-dashboard-widget="account-list" aria-labelledby="accounts-title" {{ $attributes->class(['min-w-0']) }}>
    <div class="flex items-center justify-between gap-3">
        <h2 id="accounts-title" class="text-lg font-semibold text-slate-950">Akun kas</h2>
        <a href="{{ route('cashflow.index') }}" class="text-sm font-semibold text-brand-800 hover:text-brand-900">Lihat arus kas</a>
    </div>
    @if($accounts['items']->isNotEmpty())
        <div class="mt-3 grid grid-cols-1 gap-2 min-[375px]:grid-cols-2 sm:gap-3 lg:grid-cols-[repeat(auto-fit,minmax(15rem,1fr))]">
            @foreach($accounts['items'] as $account)
                <x-account-card :account="$account" :balance="$rupiah($account->ledger_balance)" :href="route('cashflow.index', ['cash_account_ids' => [$account->id]])" />
            @endforeach
        </div>
        @if($accounts['remaining'] > 0)
            <p class="mt-3 text-xs text-slate-500">+{{ $accounts['remaining'] }} akun kas lain</p>
        @endif
    @else
        <p class="mt-4 rounded-2xl border border-slate-200 bg-white p-5 text-sm text-slate-600">Belum ada akun kas aktif. Hubungi pengelola untuk menyiapkan akun.</p>
    @endif
</section>
