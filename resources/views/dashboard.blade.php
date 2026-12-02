@extends('layouts.app')

@section('title', 'Beranda')

@section('content')
    @php
        $rupiah = static function ($amount): string {
            $amount = (string) ($amount ?? '0');
            $negative = str_starts_with($amount, '-');
            $parts = explode('.', ltrim($amount, '-'));
            $whole = $parts[0];
            $fraction = str_pad(substr($parts[1] ?? '00', 0, 2), 2, '0');
            $decimal = trim($fraction, '0') === '' ? '' : ','.$fraction;

            return ($negative ? '-Rp ' : 'Rp ').preg_replace('/\B(?=(\d{3})+(?!\d))/', '.', $whole).$decimal;
        };
        $statusLabels = [
            'draft' => 'Draft', 'submitted' => 'Diajukan', 'revision_requested' => 'Perlu revisi', 'approved' => 'Disetujui',
            'disbursed' => 'Dicairkan', 'settlement_in_review' => 'Sedang diperiksa', 'partially_accounted' => 'Sebagian dipertanggungjawabkan',
            'return_due' => 'Menunggu pengembalian', 'reimbursement_due' => 'Menunggu pembayaran', 'settled' => 'Selesai',
            'rejected' => 'Ditolak', 'cancelled' => 'Dibatalkan', 'posted' => 'Tercatat',
            'revision_requested' => 'Perlu perbaikan', 'partially_paid' => 'Dibayar sebagian', 'paid' => 'Dibayar',
        ];
        $monthCash = $summary['analytics']['cash_chart'];
        $maxCash = max(1, ...array_map(fn ($row) => max((float) $row['in'], (float) $row['out']), $monthCash ?: [['in' => '0', 'out' => '0']]));
        $monthExpense = $summary['analytics']['expense_trend'];
        $maxExpense = max(1, ...array_map(fn ($row) => abs((float) $row['amount']), $monthExpense ?: [['amount' => '0']]));
        $hasFinancialWidgets = $summary['visibility']['cashflow'] || $summary['visibility']['transactions'] || $summary['visibility']['advances'] || $summary['visibility']['reimbursements'];
        $taskInboxVisible = $summary['visibility']['task_inbox'];
        $cashflowVisible = $summary['visibility']['cashflow'];
        $taskPlacement = $cashflowVisible
            ? 'lg:col-span-5 lg:col-start-8 lg:row-start-2'
            : 'lg:col-span-6 lg:col-start-1 lg:row-start-1';
        $periodPlacement = $cashflowVisible
            ? 'lg:col-span-5 lg:col-start-8 lg:row-start-3'
            : ($taskInboxVisible ? 'lg:col-span-6 lg:col-start-7 lg:row-start-1' : 'lg:col-span-6 lg:col-start-1 lg:row-start-1');
        $activityPlacement = $cashflowVisible
            ? 'lg:col-span-7 lg:col-start-1 lg:row-start-3'
            : ($hasFinancialWidgets
                ? ($taskInboxVisible ? 'lg:col-span-12 lg:col-start-1 lg:row-start-2' : 'lg:col-span-6 lg:col-start-7 lg:row-start-1')
                : 'lg:col-span-12 lg:col-start-1 lg:row-start-1');
        $analyticsPlacement = $cashflowVisible
            ? 'lg:row-start-4'
            : ($taskInboxVisible ? 'lg:row-start-3' : 'lg:row-start-2');
        $activityUrl = $summary['visibility']['transactions']
            ? route('transactions.index')
            : ($summary['visibility']['cashflow'] ? route('cashflow.index') : null);
        $periodButtonLabel = ($filters['period'] ?? null) === 'all'
            ? 'Semua periode'
            : \Carbon\CarbonImmutable::parse($filters['date_from'])->locale('id')->translatedFormat('d M').' – '.\Carbon\CarbonImmutable::parse($filters['date_to'])->locale('id')->translatedFormat('d M Y');
    @endphp

    <div class="flex flex-wrap items-center justify-between gap-3">
        <h1 class="text-2xl font-semibold tracking-tight text-slate-950 sm:text-3xl">Beranda</h1>
        @if($hasFinancialWidgets)
            <x-period-picker
                id="dashboard-period"
                :action="route('dashboard')"
                :date-from="$filters['date_from'] ?? null"
                :date-to="$filters['date_to'] ?? null"
                :label="$periodButtonLabel"
                :month-url="route('dashboard', ['reset_period' => 1])"
                :all-url="route('dashboard', ['period' => 'all'])"
                :all-selected="($filters['period'] ?? null) === 'all'"
            />
        @endif
    </div>

    @if(! $summary['visibility']['has_financial_data'])
        <section class="mt-8 rounded-3xl border border-slate-200 bg-white px-6 py-10 text-center sm:px-10">
            <span class="mx-auto flex size-12 items-center justify-center rounded-2xl bg-brand-50 text-brand-800"><x-app-icon name="home" class="size-6" /></span>
            <h2 class="mt-4 text-lg font-semibold text-slate-900">Ruang kerja Anda siap</h2>
            <p class="mx-auto mt-2 max-w-md text-sm leading-6 text-slate-600">Belum ada ringkasan keuangan untuk ditampilkan. Menu yang tersedia sudah disesuaikan dengan tugas Anda.</p>
        </section>
    @endif

    <div class="mt-5 grid grid-cols-1 items-start gap-0 lg:grid-cols-12 lg:gap-x-6 lg:gap-y-6">
        @if($summary['visibility']['cashflow'])
            <x-dashboard.balance-card :summary="$summary" :filters="$filters" :rupiah="$rupiah" class="lg:col-span-12 lg:row-start-1" />
        @endif

        @if($taskInboxVisible)
            <x-dashboard.task-inbox :inbox="$summary['task_inbox']" :status-labels="$statusLabels" :rupiah="$rupiah" class="mt-5 {{ $taskPlacement }} lg:mt-0" />
        @endif

        @if($hasFinancialWidgets)
            <x-dashboard.period-summary :summary="$summary['summary']" :visibility="$summary['visibility']" :period="$filters" :rupiah="$rupiah" class="{{ $periodPlacement }}" />
        @endif

        @if($summary['visibility']['cashflow'])
            <x-dashboard.account-list :accounts="$summary['accounts']" :rupiah="$rupiah" class="mt-6 {{ $taskInboxVisible ? 'lg:col-span-7' : 'lg:col-span-12' }} lg:col-start-1 lg:row-start-2 lg:mt-0" />
        @endif

        <x-dashboard.activity-feed :activities="$summary['activities']" :status-labels="$statusLabels" :rupiah="$rupiah" :all-url="$activityUrl" class="mt-6 {{ $activityPlacement }} lg:mt-0" />

        @if($hasFinancialWidgets || $summary['analytics']['cash_chart'] !== [] || $summary['analytics']['expense_trend'] !== [])
            <x-dashboard.analytics :summary="$summary" :filters="$filters" :rupiah="$rupiah" :max-cash="$maxCash" :max-expense="$maxExpense" class="mt-6 lg:col-span-12 {{ $analyticsPlacement }} lg:mt-0" />
        @endif
    </div>
@endsection
