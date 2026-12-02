@props(['activities', 'statusLabels', 'rupiah', 'allUrl' => null, 'class' => ''])

<section data-dashboard-widget="activity-feed" aria-labelledby="activity-title" {{ $attributes->class(['min-w-0', $class]) }}>
    <div class="flex items-center justify-between gap-4">
        <div>
            <h2 id="activity-title" class="text-lg font-semibold text-slate-950">Aktivitas terbaru</h2>
            <p class="mt-1 text-sm text-slate-500">Catatan terbaru sesuai izin Anda.</p>
        </div>
        @if($allUrl)
            <a href="{{ $allUrl }}" class="shrink-0 text-sm font-semibold text-brand-800 hover:text-brand-900">Lihat semua</a>
        @endif
    </div>

    @if($activities !== [])
        <ol class="mt-3 divide-y divide-slate-100 rounded-2xl border border-slate-200 bg-white px-3 sm:px-5">
            @foreach(array_slice($activities, 0, 3) as $activity)
                @php
                    $activityLabel = match ($activity['label']) {
                        'transfer_in' => 'Transfer masuk',
                        'transfer_out' => 'Transfer keluar',
                        'income' => 'Pemasukan',
                        'expense' => 'Pengeluaran',
                        'opening_balance' => 'Saldo awal',
                        'advance_payout' => 'Pencairan bon',
                        'advance_return' => 'Pengembalian sisa bon',
                        'advance_repay' => 'Pembayaran penggantian',
                        'reversal' => 'Pembalikan transaksi',
                        default => $activity['label'],
                    };
                    $activityDirection = $activity['type'] === 'transaction'
                        ? match ($activityLabel) { 'Pemasukan' => 'in', 'Pengeluaran' => 'out', default => null }
                        : (($activity['type'] === 'movement' && isset($activity['direction'])) ? $activity['direction'] : null);
                    $activityPrefix = $activity['amount'] === null || (float) $activity['amount'] === 0.0
                        ? ''
                        : match ($activityDirection) { 'in' => '+', 'out' => '−', default => '' };
                    $activityAmountTone = match ($activityDirection) { 'in' => 'text-success-text', 'out' => 'text-danger-text', default => 'text-slate-900' };
                    $activityIcon = match ($activityLabel) {
                        'Pemasukan', 'Transfer masuk', 'Pengembalian sisa bon' => 'arrow-up-right',
                        'Pengeluaran', 'Pembayaran penggantian' => 'receipt',
                        'Transfer', 'Transfer keluar' => 'wallet',
                        'Saldo awal' => 'bank',
                        'Pencairan bon' => 'briefcase',
                        'Pembalikan transaksi' => 'history',
                        default => $activity['type'] === 'advance' ? 'briefcase' : 'receipt',
                    };
                    $activityIconTone = $activityLabel === 'Transfer masuk' || $activityLabel === 'Transfer keluar'
                        ? 'bg-info-soft text-info-text'
                        : match ($activityDirection) { 'in' => 'bg-success-soft text-success-text', 'out' => 'bg-danger-soft text-danger-text', default => 'bg-slate-50 text-slate-600' };
                @endphp
                <x-activity-feed-row :href="$activity['url']" :icon="$activityIcon" :icon-tone="$activityIconTone" :amount="$activity['amount'] === null ? '' : $activityPrefix.$rupiah($activity['amount'])" :amount-tone="$activityAmountTone" :status="$activity['status'] ? ($statusLabels[$activity['status']] ?? $activity['status']) : null">
                    <x-slot:title>{{ $activity['title'] ?: $activityLabel }}</x-slot:title>
                    <x-slot:meta>{{ $activityLabel }}@if($activity['reference']) | {{ $activity['reference'] }}@endif @if($activity['actor']) | {{ $activity['actor'] }}@endif</x-slot:meta>
                    <x-slot:time>{{ $activity['updated_at']->locale('id')->translatedFormat('d M, H:i') }}</x-slot:time>
                </x-activity-feed-row>
            @endforeach
        </ol>
    @else
        <div class="mt-3 rounded-2xl border border-slate-200 bg-white px-5 py-7 text-center">
            <p class="text-sm font-semibold text-slate-900">Belum ada aktivitas</p>
            <p class="mt-1 text-xs text-slate-500">Aktivitas yang relevan akan muncul di sini.</p>
        </div>
    @endif
</section>
