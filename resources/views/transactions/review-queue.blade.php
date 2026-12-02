@extends('layouts.app')

@section('title', 'Antrean pemeriksaan')
@section('breadcrumb', 'Transaksi / Pemeriksaan')

@section('content')
    <div><p class="text-sm font-medium text-slate-500">Pekerjaan yang menunggu Anda</p><h1 class="mt-1 text-3xl font-semibold tracking-tight text-slate-950">Pemeriksaan transaksi</h1><p class="mt-2 text-sm text-slate-600">Buka catatan untuk meminta perbaikan, menolak, atau mempostingnya.</p></div>
    @if($transactions->isEmpty())
        <section class="mt-6 rounded-2xl border border-border-subtle bg-surface px-5 py-8 text-center"><span class="mx-auto flex size-10 items-center justify-center rounded-xl bg-brand-50 text-brand-800"><x-app-icon name="clipboard" class="size-5" /></span><p class="mt-3 text-sm font-semibold text-slate-900">Tidak ada transaksi untuk diperiksa</p><p class="mt-1 text-sm text-slate-500">Transaksi yang diajukan akan muncul di sini.</p></section>
    @else
        <ol class="mt-6 divide-y divide-border-subtle rounded-2xl border border-border-subtle bg-surface px-4 sm:px-5">
            @foreach($transactions as $transaction)
                <li><a href="{{ route('transactions.show', $transaction) }}" class="flex min-h-20 items-center gap-3 py-4 sm:gap-4">
                    <span class="flex size-10 shrink-0 items-center justify-center rounded-xl bg-warning-soft text-warning-text"><x-app-icon :name="$transaction->type === 'transfer' ? 'wallet' : 'receipt'" class="size-[1.125rem]" /></span>
                    <span class="min-w-0 flex-1"><span class="block truncate text-sm font-semibold text-slate-900">{{ $transaction->description }}</span><span class="mt-1 block truncate text-xs text-slate-500">{{ $transaction->number }} · {{ ['income' => 'Pemasukan', 'expense' => 'Pengeluaran', 'transfer' => 'Transfer'][$transaction->type] ?? $transaction->type }} · {{ $transaction->creator?->name }} · {{ $transaction->submitted_at?->locale('id')->translatedFormat('d M, H:i') }}</span></span>
                    <span class="shrink-0 text-right"><span class="block text-sm font-semibold text-slate-900">Rp {{ number_format((float) $transaction->total_amount, 2, ',', '.') }}</span><span class="mt-1 block text-xs font-semibold text-brand-800">Periksa</span></span>
                </a></li>
            @endforeach
        </ol>
        <div class="mt-5">{{ $transactions->links() }}</div>
    @endif
@endsection
