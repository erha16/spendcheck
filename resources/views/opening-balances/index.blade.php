@extends('layouts.app')

@section('title', 'Saldo awal')

@section('content')
    <div class="flex flex-wrap items-end justify-between gap-3">
        <div>
            <h1 class="text-2xl font-semibold tracking-tight text-text-primary">Usulan saldo awal</h1>
            <p class="mt-1 text-sm text-text-secondary">Saldo awal memengaruhi saldo akun setelah disetujui oleh Kepala Sarpras.</p>
        </div>
        <a href="{{ route('cashflow.index') }}" class="inline-flex min-h-11 items-center rounded-xl border border-border-control bg-surface px-4 text-sm font-semibold text-text-primary hover:bg-slate-50">Kembali ke arus kas</a>
    </div>

    @if (session('status'))
        <div role="status" class="mt-5 rounded-xl border border-success/30 bg-success-soft px-4 py-3 text-sm font-medium text-success-strong">{{ session('status') }}</div>
    @endif

    @can('cash_accounts.opening_balance.propose')
        <section aria-labelledby="opening-balance-form-title" class="mt-6 rounded-2xl border border-border-subtle bg-surface p-4 sm:p-6">
            <h2 id="opening-balance-form-title" class="text-lg font-semibold text-text-primary">Ajukan saldo awal</h2>
            <p class="mt-1 text-sm text-text-secondary">Usulan yang masih menunggu pemeriksaan belum mengubah saldo ledger.</p>

            <form method="POST" action="{{ route('opening-balances.store') }}" class="mt-4 grid gap-4 sm:grid-cols-2">
                @csrf
                <label class="block">
                    <span class="mb-1 block text-sm font-medium text-text-primary">Akun kas</span>
                    <select name="cash_account_id" required class="min-h-11 w-full rounded-xl border {{ $errors->has('cash_account_id') ? 'border-danger' : 'border-border-control' }} bg-surface px-3 text-sm text-text-primary focus:border-brand-primary focus:outline-none focus:ring-1 focus:ring-brand-primary" @if($errors->has('cash_account_id')) aria-invalid="true" aria-describedby="cash-account-error" @endif>
                        <option value="">Pilih akun kas</option>
                        @foreach($accounts as $account)
                            <option value="{{ $account->id }}" @selected((string) old('cash_account_id') === (string) $account->id)>{{ $account->name }}</option>
                        @endforeach
                    </select>
                    @error('cash_account_id')<span id="cash-account-error" role="alert" class="mt-1 block text-sm text-danger-text">{{ $message }}</span>@enderror
                </label>

                <label class="block">
                    <span class="mb-1 block text-sm font-medium text-text-primary">Nominal saldo awal</span>
                    <span class="flex min-h-11 items-center gap-2 rounded-xl border {{ $errors->has('amount') ? 'border-danger' : 'border-border-control' }} bg-surface px-3 focus-within:border-brand-primary focus-within:ring-1 focus-within:ring-brand-primary">
                        <span class="text-sm text-text-secondary">Rp</span>
                        <input type="number" name="amount" min="0.01" step="0.01" value="{{ old('amount') }}" required class="min-h-10 min-w-0 flex-1 border-0 bg-transparent px-0 text-sm text-text-primary focus:ring-0" @if($errors->has('amount')) aria-invalid="true" aria-describedby="opening-amount-error" @endif>
                    </span>
                    @error('amount')<span id="opening-amount-error" role="alert" class="mt-1 block text-sm text-danger-text">{{ $message }}</span>@enderror
                </label>

                <label class="block">
                    <span class="mb-1 block text-sm font-medium text-text-primary">Tanggal berlaku</span>
                    <input type="datetime-local" name="effective_at" value="{{ old('effective_at', now()->format('Y-m-d\TH:i')) }}" required class="min-h-11 w-full rounded-xl border {{ $errors->has('effective_at') ? 'border-danger' : 'border-border-control' }} bg-surface px-3 text-sm text-text-primary focus:border-brand-primary focus:outline-none focus:ring-1 focus:ring-brand-primary" @if($errors->has('effective_at')) aria-invalid="true" aria-describedby="effective-at-error" @endif>
                    @error('effective_at')<span id="effective-at-error" role="alert" class="mt-1 block text-sm text-danger-text">{{ $message }}</span>@enderror
                </label>

                <label class="block sm:col-span-2">
                    <span class="mb-1 block text-sm font-medium text-text-primary">Alasan dan referensi</span>
                    <textarea name="reason" rows="3" maxlength="5000" required class="w-full rounded-xl border {{ $errors->has('reason') ? 'border-danger' : 'border-border-control' }} bg-surface px-3 py-2.5 text-sm text-text-primary focus:border-brand-primary focus:outline-none focus:ring-1 focus:ring-brand-primary" @if($errors->has('reason')) aria-invalid="true" aria-describedby="opening-reason-error" @endif>{{ old('reason') }}</textarea>
                    @error('reason')<span id="opening-reason-error" role="alert" class="mt-1 block text-sm text-danger-text">{{ $message }}</span>@enderror
                </label>

                <div class="sm:col-span-2">
                    <button type="submit" class="inline-flex min-h-11 items-center justify-center rounded-xl bg-brand-800 px-5 text-sm font-semibold text-white hover:bg-brand-900">Ajukan pemeriksaan</button>
                </div>
            </form>
        </section>
    @endcan

    <section aria-labelledby="opening-balance-list-title" class="mt-7">
        <div class="flex flex-wrap items-end justify-between gap-3">
            <div>
                <h2 id="opening-balance-list-title" class="text-lg font-semibold text-text-primary">Riwayat usulan</h2>
                <p class="mt-1 text-sm text-text-secondary">Usulan menunggu pemeriksaan tampil lebih dahulu.</p>
            </div>
            <span class="text-xs text-text-secondary">{{ number_format($requests->total(), 0, ',', '.') }} usulan</span>
        </div>

        @if($requests->isEmpty())
            <div class="mt-4 rounded-2xl border border-border-subtle bg-surface px-5 py-8 text-center">
                <p class="font-medium text-text-primary">Belum ada usulan saldo awal.</p>
                @can('cash_accounts.opening_balance.propose')<p class="mt-1 text-sm text-text-secondary">Gunakan formulir di atas untuk mengajukan saldo akun kas.</p>@endcan
            </div>
        @else
            <div class="mt-4 space-y-3">
                @foreach($requests as $openingBalanceRequest)
                    @php
                        $statusLabel = match ($openingBalanceRequest->status) {
                            'pending' => 'Menunggu pemeriksaan',
                            'approved' => 'Disetujui',
                            'rejected' => 'Ditolak',
                            default => $openingBalanceRequest->status,
                        };
                        $canReview = auth()->user()->can('cash_accounts.opening_balance.approve')
                            && $openingBalanceRequest->status === 'pending'
                            && $openingBalanceRequest->proposed_by !== auth()->id();
                    @endphp
                    <article class="rounded-2xl border border-border-subtle bg-surface p-4 sm:p-5">
                        <div class="flex flex-wrap items-start justify-between gap-3">
                            <div class="min-w-0">
                                <h3 class="font-semibold text-text-primary">{{ $openingBalanceRequest->cashAccount?->name ?? 'Akun kas tidak tersedia' }}</h3>
                                <p class="mt-1 text-sm text-text-secondary">Diajukan {{ $openingBalanceRequest->proposed_at?->locale('id')->translatedFormat('d M Y, H:i') }} oleh {{ $openingBalanceRequest->proposer?->name ?? 'Pengguna tidak tersedia' }}</p>
                            </div>
                            <span class="rounded-full px-3 py-1 text-xs font-semibold {{ $openingBalanceRequest->status === 'pending' ? 'bg-warning-soft text-warning-strong' : ($openingBalanceRequest->status === 'approved' ? 'bg-success-soft text-success-strong' : 'bg-danger-soft text-danger-text') }}">{{ $statusLabel }}</span>
                        </div>

                        <dl class="mt-4 grid gap-3 border-t border-border-subtle pt-4 sm:grid-cols-3">
                            <div><dt class="text-xs text-text-secondary">Nominal</dt><dd class="mt-1 font-semibold tabular-nums text-text-primary">Rp {{ number_format((float) $openingBalanceRequest->amount, 2, ',', '.') }}</dd></div>
                            <div><dt class="text-xs text-text-secondary">Tanggal berlaku</dt><dd class="mt-1 text-sm font-medium text-text-primary">{{ $openingBalanceRequest->effective_at?->locale('id')->translatedFormat('d M Y, H:i') }}</dd></div>
                            <div><dt class="text-xs text-text-secondary">Ditinjau</dt><dd class="mt-1 text-sm font-medium text-text-primary">{{ $openingBalanceRequest->reviewed_at?->locale('id')->translatedFormat('d M Y, H:i') ?? 'Belum ditinjau' }}@if($openingBalanceRequest->reviewer)<span class="block text-xs font-normal text-text-secondary">oleh {{ $openingBalanceRequest->reviewer->name }}</span>@endif</dd></div>
                        </dl>
                        <p class="mt-4 whitespace-pre-line text-sm leading-6 text-text-primary">{{ $openingBalanceRequest->reason }}</p>
                        @if($openingBalanceRequest->review_notes)<p class="mt-3 rounded-xl bg-slate-50 px-3 py-2 text-sm text-text-secondary"><span class="font-medium text-text-primary">Catatan pemeriksaan:</span> {{ $openingBalanceRequest->review_notes }}</p>@endif

                        @if($openingBalanceRequest->status === 'pending' && ! $canReview && auth()->user()->can('cash_accounts.opening_balance.approve') && $openingBalanceRequest->proposed_by === auth()->id())
                            <p class="mt-4 text-sm text-warning-strong">Anda mengajukan usulan ini dan tidak dapat meninjaunya sendiri.</p>
                        @endif

                        @if($canReview)
                            <form method="POST" action="{{ route('opening-balances.review', $openingBalanceRequest->public_id) }}" class="mt-4 border-t border-border-subtle pt-4">
                                @csrf
                                <label class="block">
                                    <span class="mb-1 block text-sm font-medium text-text-primary">Catatan pemeriksaan <span class="font-normal text-text-secondary">(opsional)</span></span>
                                    <textarea name="review_notes" rows="2" maxlength="5000" class="w-full rounded-xl border border-border-control bg-surface px-3 py-2.5 text-sm text-text-primary focus:border-brand-primary focus:outline-none focus:ring-1 focus:ring-brand-primary" @if($errors->has('review_notes')) aria-invalid="true" aria-describedby="review-notes-error" @endif>{{ old('review_notes') }}</textarea>
                                    @error('review_notes')<span id="review-notes-error" role="alert" class="mt-1 block text-sm text-danger-text">{{ $message }}</span>@enderror
                                </label>
                                <div class="mt-3 flex flex-wrap gap-2">
                                    <button type="submit" name="decision" value="approved" class="inline-flex min-h-11 items-center justify-center rounded-xl bg-brand-800 px-4 text-sm font-semibold text-white hover:bg-brand-900">Setujui saldo awal</button>
                                    <button type="submit" name="decision" value="rejected" class="inline-flex min-h-11 items-center justify-center rounded-xl border border-danger/40 px-4 text-sm font-semibold text-danger-text hover:bg-danger-soft">Tolak usulan</button>
                                </div>
                            </form>
                        @endif
                    </article>
                @endforeach
            </div>

            @if($requests->hasPages())<div class="mt-5">{{ $requests->links() }}</div>@endif
        @endif
    </section>
@endsection
