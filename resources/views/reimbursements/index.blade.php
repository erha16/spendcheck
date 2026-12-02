@extends('layouts.app')

@section('title', 'Reimburse')
@section('breadcrumb', 'Reimburse')

@section('content')
    @php
        $statusLabels = [
            'submitted' => 'Menunggu pemeriksaan', 'revision_requested' => 'Perlu perbaikan', 'approved' => 'Disetujui',
            'partially_paid' => 'Dibayar sebagian', 'paid' => 'Dibayar', 'rejected' => 'Ditolak',
        ];
        $rupiah = fn (string $amount): string => 'Rp '.number_format((float) $amount, 0, ',', '.');
    @endphp

    <div class="flex flex-col justify-between gap-4 sm:flex-row sm:items-end">
        <div><h1 class="text-3xl font-semibold tracking-tight text-slate-950">Reimburse</h1><p class="mt-2 text-sm text-slate-600">Penggantian belanja yang dibayar dengan uang pribadi.</p></div>
        @can('reimbursements.create')<a href="{{ route('reimbursements.create') }}" class="app-quick-action self-start sm:self-auto"><x-app-icon name="plus" class="size-[1.125rem]" /><span>Ajukan reimburse</span></a>@endcan
    </div>

    <form method="GET" action="{{ route('reimbursements.index') }}" class="mt-6 flex flex-wrap gap-2 rounded-2xl border border-border-subtle bg-surface p-3 sm:p-4">
        <label class="min-w-[12rem] flex-1"><span class="sr-only">Cari nomor reimburse</span><input name="search" value="{{ $filters['search'] ?? '' }}" placeholder="Cari nomor reimburse" class="min-h-11 w-full rounded-xl border border-slate-300 bg-white px-3.5 py-2.5 text-sm shadow-sm focus:border-brand-500 focus:ring-1 focus:ring-brand-500"></label>
        <label><span class="sr-only">Status</span><select name="status" class="min-h-11 min-w-44 rounded-xl border border-slate-300 bg-white px-3.5 py-2.5 text-sm focus:border-brand-500 focus:ring-1 focus:ring-brand-500"><option value="">Semua status</option>@foreach($statusLabels as $status => $label)<option value="{{ $status }}" @selected(($filters['status'] ?? '') === $status)>{{ $label }}</option>@endforeach</select></label>
        <button class="min-h-11 rounded-xl bg-brand-800 px-4 text-sm font-semibold text-white">Cari</button>
    </form>

    <div class="mt-5 space-y-3">
        @forelse($claims as $claim)
            <a href="{{ route('reimbursements.show', $claim) }}" class="block rounded-2xl border border-border-subtle bg-surface p-4 transition-colors hover:border-brand-200 sm:p-5">
                <div class="flex items-start justify-between gap-3"><div class="min-w-0"><p class="font-semibold text-success-strong">{{ $claim->number }}</p><p class="mt-1 text-sm text-slate-600">{{ $isFinance ? $claim->claimant?->name : 'Pengajuan saya' }}</p></div><span class="shrink-0 rounded-full bg-slate-100 px-2.5 py-1 text-xs font-medium text-slate-700">{{ $statusLabels[$claim->status] ?? $claim->status }}</span></div>
                <div class="mt-3 flex items-center justify-between border-t border-border-subtle pt-3 text-sm"><span class="text-slate-500">{{ $claim->latestSubmission?->items->count() ?? 0 }} item belanja</span><span class="font-semibold tabular-nums">{{ $rupiah($claim->requested_total) }}</span></div>
            </a>
        @empty
            <div class="rounded-2xl border border-border-subtle bg-surface px-4 py-12 text-center text-sm text-slate-500">Belum ada pengajuan reimburse.</div>
        @endforelse
    </div>
    <div class="mt-5">{{ $claims->links() }}</div>
@endsection
