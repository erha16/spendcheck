@extends('layouts.app')

@section('title', $transaction->number)
@section('breadcrumb', 'Transaksi / '.$transaction->number)

@section('content')
    @php
        $canEdit = in_array($transaction->status, ['draft', 'revision_requested'], true)
            && $transaction->operational_advance_id === null
            && ($transaction->created_by === auth()->id() || auth()->user()->can('transactions.manage'))
            && ($transaction->status !== 'revision_requested' || $transaction->created_by === auth()->id());
        $canSubmit = $transaction->operational_advance_id === null && $transaction->created_by === auth()->id() && in_array($transaction->status, ['draft', 'revision_requested'], true);
        $statusLabels = ['draft' => 'Draft', 'submitted' => 'Diajukan', 'revision_requested' => 'Perlu revisi', 'rejected' => 'Ditolak', 'posted' => 'Tercatat', 'reversed' => 'Dikoreksi', 'cancelled' => 'Dibatalkan'];
        $typeLabels = ['income' => 'PEMASUKAN', 'expense' => 'PENGELUARAN', 'transfer' => 'TRANSFER ANTAR AKUN', 'advance_payout' => 'PENCAIRAN BON', 'advance_return' => 'PENGEMBALIAN SISA BON', 'advance_repay' => 'PEMBAYARAN PENGGANTIAN BON', 'reimburse_pay' => 'PEMBAYARAN REIMBURSE'];
        $amountLabel = match($transaction->type) {
            'transfer' => 'Nominal transfer',
            'expense' => 'Nilai pengeluaran',
            'income' => 'Nilai pemasukan',
            'advance_payout' => 'Nominal pencairan bon',
            'advance_return' => 'Nominal pengembalian sisa bon',
            'advance_repay' => 'Nominal pembayaran penggantian kepada penerima',
            'reimburse_pay' => 'Nominal pembayaran reimburse',
            default => 'Nilai transaksi',
        };
        $cashAccountIsSource = in_array($transaction->type, ['expense', 'advance_payout', 'advance_repay', 'reimburse_pay'], true);
        $standardTransaction = $transaction->operational_advance_id === null && in_array($transaction->type, ['income', 'expense', 'transfer'], true);
        $canReview = $standardTransaction && $transaction->status === 'submitted' && auth()->user()->can('transactions.review');
        $hasSidebar = $transaction->status === 'posted' || $canReview;
        $formatCurrency = static fn (mixed $amount): string => rtrim(rtrim(number_format((float) $amount, 2, ',', '.'), '0'), ',');
        $formatQuantity = static fn (mixed $quantity): string => rtrim(rtrim(number_format((float) $quantity, 4, ',', '.'), '0'), ',');
    @endphp
    <div class="flex flex-col gap-4 lg:flex-row lg:items-start lg:justify-between">
        <div><p class="text-sm font-semibold text-success">{{ $typeLabels[$transaction->type] ?? $transaction->type }} · {{ $statusLabels[$transaction->status] ?? $transaction->status }}</p><h1 class="mt-2 break-all text-2xl font-semibold sm:text-3xl">{{ $transaction->number }}</h1><p class="mt-2 text-sm text-slate-600">Dibuat {{ $transaction->created_at->locale('id')->translatedFormat('d M Y, H:i') }} oleh {{ $transaction->creator?->name }}</p></div>
        @if($canEdit || ($standardTransaction && $transaction->status === 'posted' && auth()->user()->can('transactions.correct') && $transaction->replacements->isEmpty()) || ($canSubmit && auth()->user()->can('transactions.'.$transaction->type.'.create')) || ($standardTransaction && $transaction->status === 'draft' && ($transaction->created_by === auth()->id() || auth()->user()->can('transactions.cancel'))))
            <div class="flex flex-col gap-3 rounded-2xl border border-slate-200 bg-white p-3 sm:flex-row sm:flex-wrap sm:items-center sm:justify-between sm:p-4">
            @if($canEdit)<a href="{{ route('transactions.edit', $transaction) }}" class="rounded-lg border border-slate-300 px-4 py-2.5 text-sm font-semibold">Edit draft</a>@endif
            @if($standardTransaction && $transaction->status === 'posted' && auth()->user()->can('transactions.correct') && $transaction->replacements->isEmpty())<a href="{{ route('transactions.corrections.create', $transaction) }}" class="rounded-lg border border-warning-border px-4 py-2.5 text-sm font-semibold text-warning-strong">Koreksi transaksi</a>@endif
            @if($canSubmit && auth()->user()->can('transactions.'.$transaction->type.'.create'))<form method="POST" action="{{ route('transactions.submit', $transaction) }}">@csrf<button class="min-h-11 rounded-lg bg-brand-primary px-4 py-2.5 text-sm font-semibold text-white">Ajukan pemeriksaan</button></form>@endif
            @if($standardTransaction && $transaction->status === 'draft' && ($transaction->created_by === auth()->id() || auth()->user()->can('transactions.cancel')))
                <form method="POST" action="{{ route('transactions.cancel', $transaction) }}" class="flex w-full gap-2 sm:w-auto">@csrf<input name="reason" required placeholder="Alasan pembatalan" class="min-h-11 min-w-0 flex-1 rounded-lg border border-slate-300 text-sm sm:w-56 sm:flex-none"><button class="min-h-11 shrink-0 rounded-lg border border-danger-border px-3 py-2 text-sm text-danger-text">Batalkan</button></form>
            @endif
            </div>
        @endif
    </div>

    <section class="mt-5 rounded-3xl bg-brand-900 p-5 text-white sm:flex sm:items-end sm:justify-between sm:gap-5 sm:px-7 sm:py-6">
        <div><p class="text-sm font-medium text-brand-100">{{ $amountLabel }}</p><p class="mt-1 text-3xl font-semibold tracking-tight sm:text-4xl">Rp {{ $formatCurrency($transaction->total_amount) }}</p></div>
        <p class="mt-3 text-sm text-brand-100 sm:mt-0">{{ $transaction->occurred_at->locale('id')->translatedFormat('d M Y, H:i') }}</p>
    </section>

    @if($transaction->operationalAdvance)
        <div class="mt-5 rounded-xl border border-info-border-subtle bg-info-soft p-4 text-sm text-info-strongest">
            Event ini bagian dari bon operasional. <a class="font-semibold underline" href="{{ route('operational-advances.show', $transaction->operationalAdvance) }}">Lihat riwayat dan rekonsiliasi bon {{ $transaction->operationalAdvance->number }}</a>.
        </div>
    @endif

    @if($transaction->revision_reason)<div class="mt-5 rounded-xl border border-warning-border-subtle bg-warning-soft p-4 text-sm text-warning-strong"><strong>Alasan revisi:</strong> {{ $transaction->revision_reason }}</div>@endif
    @if($transaction->rejection_reason)<div class="mt-5 rounded-xl border border-danger-border-subtle bg-danger-soft p-4 text-sm text-danger-text"><strong>Alasan penolakan:</strong> {{ $transaction->rejection_reason }}</div>@endif
    @if($transaction->cancellation_reason)<div class="mt-5 rounded-xl border border-slate-200 bg-slate-100 p-4 text-sm text-slate-800"><strong>Alasan pembatalan:</strong> {{ $transaction->cancellation_reason }}</div>@endif
    @if($transaction->status === 'reversed')<div class="mt-5 rounded-xl border border-warning-border-subtle bg-warning-soft p-4 text-sm text-warning-strong"><strong>Transaksi ini telah dikoreksi.</strong> @if($transaction->replacements->isNotEmpty()) Pengganti: @foreach($transaction->replacements as $replacement)@if(!auth()->user()->hasRole('petugas_sarpras') || $replacement->created_by === auth()->id())<a class="underline" href="{{ route('transactions.show', $replacement) }}">{{ $replacement->number }}</a>@else{{ $replacement->number }}@endif @endforeach @endif</div>@endif
    @if($transaction->reversalOf)<div class="mt-5 rounded-xl border border-info-border-subtle bg-info-soft p-4 text-sm text-info-strongest">Transaksi pengganti dari @if(!auth()->user()->hasRole('petugas_sarpras') || $transaction->reversalOf->created_by === auth()->id())<a class="underline" href="{{ route('transactions.show', $transaction->reversalOf) }}">{{ $transaction->reversalOf->number }}</a>@else{{ $transaction->reversalOf->number }}@endif.</div>@endif

    @if($transaction->revisions->isNotEmpty() || $transaction->replacementRevision)<section class="mt-5 rounded-xl border border-slate-200 bg-white p-5"><h2 class="font-semibold">Riwayat koreksi</h2><ol class="mt-3 space-y-4">@foreach($transaction->revisions as $revision)<li class="border-l-2 border-warning-border pl-4 text-sm"><p class="font-medium">Revisi {{ $revision->revision_number }} · {{ $revision->corrected_at->locale('id')->translatedFormat('d M Y, H:i') }} oleh {{ $revision->corrector?->name }}</p><p class="mt-1">Alasan: {{ $revision->reason }}</p><p class="mt-1">{{ $transaction->number }} → @if(!auth()->user()->hasRole('petugas_sarpras') || $revision->replacement?->created_by === auth()->id())<a class="underline" href="{{ route('transactions.show', $revision->replacement) }}">{{ $revision->replacement?->number }}</a>@else{{ $revision->replacement?->number }}@endif</p></li>@endforeach @if($transaction->replacementRevision)<li class="border-l-2 border-info-border pl-4 text-sm"><p class="font-medium">Pengganti dari transaksi terdahulu</p><p class="mt-1">Alasan: {{ $transaction->replacementRevision->reason }} · {{ $transaction->replacementRevision->corrected_at->locale('id')->translatedFormat('d M Y, H:i') }} oleh {{ $transaction->replacementRevision->corrector?->name }}</p></li>@endif</ol></section>@endif

    <div class="mt-6 grid gap-5 {{ $hasSidebar ? 'xl:grid-cols-[minmax(0,1.65fr)_minmax(24rem,0.85fr)]' : '' }}">
        <div class="space-y-5">
            <section class="rounded-xl border border-slate-200 bg-white p-5 sm:p-6">
                <h2 class="text-lg font-semibold">Ringkasan</h2>
                <dl class="mt-4 grid grid-cols-1 gap-x-6 gap-y-4 text-sm sm:grid-cols-2">
                    @if($transaction->type !== 'transfer')<div><dt class="text-slate-500">Penanggung jawab</dt><dd class="mt-1 font-medium">{{ $transaction->responsibleUser?->name ?? '—' }}</dd></div>@endif
                    @if($transaction->type === 'transfer')
                        <div><dt class="text-slate-500">Akun kas sumber</dt><dd class="mt-1 font-medium">{{ $transaction->sourceCashAccount?->name }}</dd></div>
                        <div><dt class="text-slate-500">Akun kas tujuan</dt><dd class="mt-1 font-medium">{{ $transaction->destinationCashAccount?->name }}</dd></div>
                    @else
                        <div><dt class="text-slate-500">{{ $cashAccountIsSource ? 'Akun kas sumber' : 'Akun kas tujuan' }}</dt><dd class="mt-1 font-medium">{{ $cashAccountIsSource ? $transaction->sourceCashAccount?->name : $transaction->destinationCashAccount?->name }}</dd></div>
                        @if(! in_array($transaction->type, ['advance_payout', 'advance_return', 'advance_repay', 'reimburse_pay'], true) && $transaction->paymentMethod)<div><dt class="text-slate-500">Metode pembayaran</dt><dd class="mt-1 font-medium">{{ $transaction->paymentMethod->name }}</dd></div>@endif
                    @endif
                    @if($transaction->type === 'expense' && $transaction->fundSource)<div><dt class="text-slate-500">Sumber dana</dt><dd class="mt-1 font-medium">{{ $transaction->fundSource->name }}</dd></div>@endif
                    @if($transaction->type === 'expense' && $transaction->vendor)<div><dt class="text-slate-500">Vendor</dt><dd class="mt-1 font-medium">{{ $transaction->vendor->name }}</dd></div>@endif
                    <div class="sm:col-span-2"><dt class="text-slate-500">Deskripsi</dt><dd class="mt-1 whitespace-pre-line font-medium">{{ $transaction->description }}</dd></div>
                    @if($transaction->type === 'transfer' && $transaction->notes)<div class="sm:col-span-2"><dt class="text-slate-500">Catatan</dt><dd class="mt-1 whitespace-pre-line font-medium">{{ $transaction->notes }}</dd></div>@endif
                </dl>
            </section>

            @if($transaction->items->isNotEmpty())
                <section class="rounded-2xl border border-border-subtle bg-surface p-5 sm:p-6">
                    <div><h2 class="text-base font-semibold text-slate-900">Rincian item</h2><p class="mt-1 text-xs text-slate-500">{{ $transaction->items->count() }} item</p></div>
                    <ul class="mt-4 divide-y divide-slate-100">
                        @foreach($transaction->items as $item)
                            <li class="flex items-start justify-between gap-4 py-3"><span class="min-w-0"><span class="block text-sm font-medium text-slate-900">{{ $item->description }}</span><span class="mt-1 block text-xs text-slate-500">@if($transaction->type === 'expense'){{ $item->category?->name }}@if($item->subcategory) · {{ $item->subcategory->name }}@endif · @endif{{ $formatQuantity($item->quantity) }} {{ $item->unit }} × Rp {{ $formatCurrency($item->unit_price) }}@if($item->activity) · {{ $item->activity->name }}@endif</span></span><span class="shrink-0 text-sm font-semibold text-slate-900">Rp {{ $formatCurrency($item->subtotal) }}</span></li>
                        @endforeach
                    </ul>
                </section>
            @endif

            @if(($transaction->type === 'transfer' || in_array($transaction->type, ['advance_return', 'advance_repay', 'reimburse_pay'], true)) && $transaction->movements->isNotEmpty())
                <section class="rounded-2xl border border-border-subtle bg-surface p-5 sm:p-6">
                    <h2 class="text-base font-semibold text-slate-900">Pergerakan kas</h2>
                    <ol class="mt-3 divide-y divide-slate-100">@foreach($transaction->movements as $movement)<li class="flex items-center gap-3 py-3"><span class="flex size-9 shrink-0 items-center justify-center rounded-xl {{ $movement->direction === 'in' ? 'bg-success-soft text-success-text' : 'bg-slate-100 text-slate-600' }}"><x-app-icon :name="$movement->direction === 'in' ? 'arrow-up-right' : 'receipt'" class="size-4" /></span><div class="min-w-0 flex-1"><p class="text-sm font-medium text-slate-900">{{ ['transfer_out' => 'Transfer keluar', 'transfer_in' => 'Transfer masuk', 'advance_return' => 'Pengembalian sisa bon', 'advance_repay' => 'Pembayaran penggantian kepada penerima', 'reimburse_pay' => 'Pembayaran reimburse'][$movement->kind] ?? $movement->kind }}</p><p class="mt-1 truncate text-xs text-slate-500">{{ $movement->cashAccount?->name }} · {{ $movement->direction === 'in' ? 'Kas masuk' : 'Kas keluar' }}</p></div><p class="shrink-0 text-right text-sm font-semibold text-slate-900">Rp {{ $formatCurrency($movement->amount) }}</p></li>@endforeach</ol>
                </section>
            @endif

            <section class="rounded-xl border border-slate-200 bg-white p-5 sm:p-6">
                <h2 class="text-lg font-semibold">Bukti transaksi <span class="font-normal text-slate-500">({{ $transaction->attachments->count() }})</span></h2>
                @if($transaction->attachments->isEmpty())<p class="mt-3 text-sm text-slate-500">Belum ada bukti yang dilampirkan.</p>@else
                    <ul class="mt-4 divide-y divide-slate-100">@foreach($transaction->attachments as $attachment)<li class="flex flex-wrap items-center justify-between gap-3 py-3"><div><p class="text-sm font-medium">{{ $attachment->original_name }}</p><p class="mt-1 text-xs text-slate-500">Diunggah {{ $attachment->created_at->locale('id')->translatedFormat('d M Y, H:i') }} oleh {{ $attachment->uploader?->name }} · {{ number_format($attachment->size_bytes / 1024, 0) }} KB</p></div><div class="flex gap-3 text-sm"><a href="{{ route('transactions.attachments', ['transaction' => $transaction, 'attachment' => $attachment, 'mode' => 'preview']) }}" target="_blank" rel="noopener" class="text-success-text underline">Lihat</a><a href="{{ route('transactions.attachments', ['transaction' => $transaction, 'attachment' => $attachment, 'mode' => 'download']) }}" class="text-success-text underline">Unduh</a></div></li>@endforeach</ul>
                @endif
            </section>

            <section class="rounded-xl border border-slate-200 bg-white p-5 sm:p-6"><h2 class="text-lg font-semibold">Riwayat tindakan</h2><ol class="mt-4 space-y-4">@forelse($auditLogs as $entry)<li class="border-l-2 border-success-border pl-4"><p class="text-sm font-medium">{{ $entry->description }}</p><p class="mt-1 text-xs text-slate-500">{{ $entry->user?->name ?? 'Sistem' }} · {{ $entry->created_at->locale('id')->translatedFormat('d M Y, H:i') }}</p>@if(data_get($entry->new_values, 'reason'))<p class="mt-2 whitespace-pre-line text-sm text-slate-600">{{ data_get($entry->new_values, 'reason') }}</p>@endif</li>@empty<li class="text-sm text-slate-500">Belum ada riwayat tindakan.</li>@endforelse</ol></section>
        </div>

        <aside class="space-y-5">
            @if($transaction->status === 'posted')
                <section class="rounded-xl border border-success-border bg-success-soft p-4"><p class="text-sm text-success-strong">Diposting {{ $transaction->posted_at?->locale('id')->translatedFormat('d M Y, H:i') }} oleh {{ $transaction->poster?->name }}</p>@if($transaction->negative_balance_override)<p class="mt-3 text-sm text-warning-text">Saldo negatif diizinkan sebesar Rp {{ $formatCurrency($transaction->negative_balance_shortfall) }}. Alasan: {{ $transaction->negative_balance_override_reason }}</p>@endif</section>
            @endif

            @if($canReview)
                <section class="space-y-4 rounded-xl border border-slate-200 bg-white p-5"><h2 class="font-semibold">Pemeriksaan Keuangan</h2>
                    <form method="POST" action="{{ route('transactions.review', $transaction) }}" class="space-y-2">@csrf<input type="hidden" name="decision" value="revision"><label class="block text-sm font-medium">Minta revisi</label><textarea name="reason" required rows="3" placeholder="Jelaskan perbaikan yang diperlukan" class="w-full rounded-lg border border-slate-300 text-sm"></textarea><button class="min-h-11 w-full rounded-lg border border-warning-border px-3 py-2 text-sm font-semibold text-warning-text">Kirim permintaan revisi</button></form>
                    <form method="POST" action="{{ route('transactions.review', $transaction) }}" class="space-y-2">@csrf<input type="hidden" name="decision" value="reject"><label class="block text-sm font-medium">Tolak permanen</label><textarea name="reason" required rows="3" placeholder="Alasan penolakan" class="w-full rounded-lg border border-slate-300 text-sm"></textarea><button class="min-h-11 w-full rounded-lg border border-danger-border px-3 py-2 text-sm font-semibold text-danger-text">Tolak transaksi</button></form>
                    <form method="POST" action="{{ route('transactions.post', $transaction) }}" class="space-y-3 border-t border-slate-100 pt-4">@csrf<h3 class="font-medium">Posting</h3>@if($transaction->type === 'expense')<label class="flex items-start gap-2 text-sm"><input type="checkbox" name="allow_negative" value="1" class="mt-1 rounded border border-slate-300"><span>Izinkan saldo menjadi negatif jika saldo kas tidak mencukupi</span></label><label class="block text-sm">Alasan override<textarea name="override_reason" rows="2" class="mt-1 w-full rounded-lg border border-slate-300 text-sm"></textarea></label>@elseif($transaction->type === 'transfer')<p class="text-sm text-slate-600">Saldo akun sumber harus mencukupi. Transfer tidak dapat membuat saldo negatif.</p>@endif<button class="min-h-11 w-full rounded-lg bg-brand-primary px-3 py-2.5 text-sm font-semibold text-white">Posting ke ledger</button></form>
                </section>
            @endif
        </aside>
    </div>
@endsection
