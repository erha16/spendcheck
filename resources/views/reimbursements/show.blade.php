@extends('layouts.app')

@section('title', $claim->number.' · Reimburse')
@section('breadcrumb', 'Reimburse / '.$claim->number)

@section('content')
    @php
        $rupiah = fn ($amount): string => 'Rp '.preg_replace('/\B(?=(\d{3})+(?!\d))/', '.', explode('.', ltrim((string) $amount, '-'))[0]);
        $status = $statusLabels[$claim->status] ?? $claim->status;
    @endphp
    <div class="mx-auto max-w-5xl space-y-4">
        <a href="{{ route('reimbursements.index') }}" class="inline-flex min-h-10 items-center text-sm font-medium text-success-text underline">Kembali ke reimburse</a>
        @if(session('status'))<div role="status" class="rounded-xl border border-success-border-subtle bg-success-soft px-4 py-3 text-sm text-success-text">{{ session('status') }}</div>@endif
        <section class="rounded-2xl border border-border-subtle bg-surface p-4 sm:p-6">
            <div class="flex flex-wrap items-start justify-between gap-3"><div><p class="text-xs font-medium uppercase tracking-wide text-slate-500">Reimburse mandiri</p><h1 class="mt-1 text-2xl font-semibold tracking-tight text-slate-950">{{ $claim->number }}</h1><p class="mt-2 text-sm text-slate-600">{{ $claim->claimant?->name }} · Diajukan {{ $claim->created_at->locale('id')->translatedFormat('d M Y') }}</p></div><span class="rounded-full bg-slate-100 px-3 py-1.5 text-sm font-medium text-slate-700">{{ $status }}</span></div>
            <dl class="mt-5 grid grid-cols-2 gap-3 border-t border-border-subtle pt-4 sm:grid-cols-3"><div><dt class="text-xs text-slate-500">Jumlah diajukan</dt><dd class="mt-1 font-semibold tabular-nums">{{ $rupiah($requestedTotal) }}</dd></div><div><dt class="text-xs text-slate-500">Jumlah disetujui</dt><dd class="mt-1 font-semibold tabular-nums">{{ $rupiah($approvedTotal) }}</dd></div><div><dt class="text-xs text-slate-500">Sudah dibayar</dt><dd class="mt-1 font-semibold tabular-nums">{{ $rupiah($paidTotal) }}</dd></div></dl>
        </section>

        @if($latestSubmission)
            @if($latestSubmission->review_reason)<div class="rounded-xl border border-warning-border-subtle bg-warning-soft p-4 text-sm text-warning-text"><span class="font-semibold">Catatan pemeriksaan:</span> {{ $latestSubmission->review_reason }}</div>@endif
            <section class="rounded-2xl border border-border-subtle bg-surface p-4 sm:p-6">
                <div class="flex items-center justify-between gap-3"><h2 class="text-lg font-semibold">Rincian belanja</h2><span class="text-sm text-slate-500">{{ $latestSubmission->items->count() }} item</span></div>
                <div class="mt-4 divide-y divide-border-subtle">
                    @foreach($latestSubmission->items as $item)
                        <article class="grid gap-3 py-4 sm:grid-cols-[minmax(0,1fr)_auto] sm:items-start">
                            <div><p class="font-semibold text-slate-900">{{ $item->description }}</p><p class="mt-1 text-sm text-slate-600">{{ $item->category?->name }}@if($item->subcategory) · {{ $item->subcategory->name }}@endif@if($item->activity) · {{ $item->activity->name }}@endif</p><p class="mt-1 text-xs text-slate-500">{{ $item->occurred_at->locale('id')->translatedFormat('d M Y, H:i') }}@if($item->vendor) · {{ $item->vendor->name }}@endif</p>
                                <div class="mt-2 flex flex-wrap gap-2">@foreach($item->attachments as $attachment)<a href="{{ route('reimbursements.attachments', [$claim, $attachment]) }}" target="_blank" rel="noopener" class="inline-flex min-h-9 items-center rounded-lg border border-border-control px-3 text-xs font-medium text-brand-800 hover:bg-surface-sunken">{{ $attachment->original_name }}</a>@endforeach</div></div>
                            <p class="font-semibold tabular-nums sm:text-right">{{ $rupiah($item->amount) }}</p>
                        </article>
                    @endforeach
                </div>
            </section>
        @endif

        @if($canReview)
            <section class="rounded-2xl border border-border-subtle bg-surface p-4 sm:p-6"><h2 class="text-lg font-semibold">Pemeriksaan Keuangan</h2>
                <form method="POST" action="{{ route('reimbursements.review', $claim) }}" class="mt-4 grid gap-3 sm:grid-cols-2">@csrf
                    <label class="block text-sm font-medium">Keputusan<select name="decision" required class="mt-1 min-h-11 w-full rounded-xl border border-slate-300 bg-white px-3"><option value="approved">Setujui</option><option value="revision_requested">Minta perbaikan</option><option value="rejected">Tolak</option></select></label>
                    <label class="block text-sm font-medium sm:col-span-2">Catatan <span class="font-normal text-slate-500">(wajib jika meminta perbaikan atau menolak)</span><textarea name="reason" rows="3" maxlength="5000" class="mt-1 w-full rounded-xl border border-slate-300 bg-white px-3 py-2.5 text-sm focus:border-brand-500 focus:outline-none focus:ring-1 focus:ring-brand-500"></textarea></label>
                    <button class="app-quick-action justify-center sm:col-span-2">Simpan pemeriksaan</button>
                </form>
            </section>
        @endif

        @if($claim->status === 'revision_requested' && (int) $claim->claimant_user_id === (int) auth()->id())<a href="{{ route('reimbursements.revise', $claim) }}" class="app-quick-action justify-center">Perbaiki pengajuan</a>@endif

        @if($canPay)
            @php($remainingDecimal = \Brick\Math\BigDecimal::of($approvedTotal)->minus(\Brick\Math\BigDecimal::of($paidTotal))->toScale(2))
            @php($remaining = $remainingDecimal->isLessThan('0') ? '0.00' : (string) $remainingDecimal)
            <section class="rounded-2xl border border-border-subtle bg-surface p-4 sm:p-6"><h2 class="text-lg font-semibold">Pembayaran reimburse</h2><p class="mt-1 text-sm text-slate-600">Sisa yang perlu dibayar: <strong class="text-slate-900">{{ $rupiah((string) $remaining) }}</strong></p>
                <form method="POST" action="{{ route('reimbursements.pay', $claim) }}" data-custom-date-pickers class="mt-4 grid gap-3 sm:grid-cols-2">@csrf<input type="hidden" name="payment_key" value="{{ $paymentKey }}">
                    <label class="block text-sm font-medium">Jumlah pembayaran (Rp)<input name="amount" type="text" inputmode="decimal" data-money-input value="{{ old('amount', $remaining) }}" required class="mt-1 min-h-11 w-full rounded-xl border border-slate-300 bg-white px-3 py-2.5 text-sm focus:border-brand-500 focus:outline-none focus:ring-1 focus:ring-brand-500">@error('amount')<span class="mt-1 block text-sm text-danger-text">{{ $message }}</span>@enderror</label>
                    <x-cash-account-picker id="reimbursement-cash-account" name="cash_account_id" :accounts="$accounts" label="Pilih akun kas" />
                    <x-transaction-date-time-picker id="reimbursement-payment-date" name="occurred_at" :value="old('occurred_at', now()->format('Y-m-d\\TH:i'))" label="Tanggal pembayaran" :max="now()->format('Y-m-d\\TH:i')" />
                    <button class="app-quick-action justify-center self-end">Catat pembayaran</button>
                </form>
            </section>
        @endif

        @if($claim->payments->isNotEmpty())
            <section class="rounded-2xl border border-border-subtle bg-surface p-4 sm:p-6"><h2 class="text-lg font-semibold">Riwayat pembayaran</h2><ul class="mt-3 divide-y divide-border-subtle">@foreach($claim->payments as $payment)<li class="py-3"><div class="flex flex-wrap items-center justify-between gap-3"><span><span class="block text-sm font-medium">{{ $payment->number }} · {{ $payment->sourceCashAccount?->name }}</span><span class="mt-1 block text-xs text-slate-500">{{ $payment->occurred_at->locale('id')->translatedFormat('d M Y, H:i') }} · {{ $payment->poster?->name }} · {{ $payment->status === 'reversed' ? 'Dikoreksi' : 'Tercatat' }}</span></span><span class="font-semibold tabular-nums">{{ $rupiah($payment->total_amount) }}</span></div>
                    @if($canCorrectPayment && $payment->status === 'posted' && $payment->replacements->isEmpty())
                        <details class="mt-3 rounded-xl border border-border-subtle bg-surface-sunken p-3"><summary class="cursor-pointer text-sm font-medium text-brand-800">Koreksi pembayaran</summary><form method="POST" action="{{ route('reimbursements.payments.correct', [$claim, $payment]) }}" data-custom-date-pickers class="mt-3 grid gap-3 sm:grid-cols-2">@csrf<input type="hidden" name="payment_key" value="{{ \Illuminate\Support\Str::uuid7() }}">
                            <label class="block text-sm font-medium">Jumlah yang benar (Rp)<input name="amount" type="text" inputmode="decimal" data-money-input value="{{ $payment->total_amount }}" required class="mt-1 min-h-11 w-full rounded-xl border border-slate-300 bg-white px-3 py-2.5 text-sm focus:border-brand-500 focus:outline-none focus:ring-1 focus:ring-brand-500"></label>
                            <x-cash-account-picker id="reimbursement-correction-account-{{ $payment->public_id }}" name="cash_account_id" :accounts="$accounts" :selected="$payment->source_cash_account_id" label="Pilih akun kas" />
                            <x-transaction-date-time-picker id="reimbursement-correction-date-{{ $payment->public_id }}" name="occurred_at" :value="$payment->occurred_at->format('Y-m-d\\TH:i')" label="Tanggal pembayaran yang benar" :max="now()->format('Y-m-d\\TH:i')" />
                            <label class="block text-sm font-medium sm:col-span-2">Alasan koreksi<textarea name="reason" rows="2" required maxlength="5000" class="mt-1 w-full rounded-xl border border-slate-300 bg-white px-3 py-2.5 text-sm focus:border-brand-500 focus:outline-none focus:ring-1 focus:ring-brand-500"></textarea></label>
                            <button class="min-h-11 rounded-xl bg-warning-strong px-4 text-sm font-semibold text-white sm:col-span-2">Simpan koreksi</button>
                        </form></details>
                    @endif
                </li>@endforeach</ul></section>
        @endif

        @if($claim->submissions->count() > 1)
            <details class="rounded-2xl border border-border-subtle bg-surface p-4"><summary class="cursor-pointer font-semibold">Riwayat pengajuan</summary><ol class="mt-3 space-y-2">@foreach($claim->submissions->sortBy('revision_number') as $submission)<li class="rounded-xl bg-surface-sunken p-3 text-sm">Versi {{ $submission->revision_number }} · {{ $statusLabels[$submission->status] ?? $submission->status }} · {{ $submission->submitted_at->locale('id')->translatedFormat('d M Y, H:i') }}@if($submission->review_reason)<p class="mt-1 text-slate-600">{{ $submission->review_reason }}</p>@endif</li>@endforeach</ol></details>
        @endif
    </div>
@endsection
