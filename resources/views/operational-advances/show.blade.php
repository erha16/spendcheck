<div>
    <!-- Simplicity is the essence of happiness. - Cedric Bledsoe -->
</div>
@extends('layouts.app')

@section('title', $advance->number)
@section('breadcrumb', 'Bon operasional / '.$advance->number)

@section('content')
    @php
        $statusLabels = [
            'draft' => 'Draft', 'submitted' => 'Diajukan', 'revision_requested' => 'Perlu revisi',
            'approved' => 'Disetujui, menunggu pencairan', 'disbursed' => 'Dicairkan',
            'settlement_in_review' => 'Laporan belanja sedang diperiksa', 'partially_accounted' => 'Sebagian belanja dilaporkan',
            'return_due' => 'Menunggu pengembalian', 'reimbursement_due' => 'Menunggu penggantian',
            'settled' => 'Selesai', 'rejected' => 'Ditolak', 'cancelled' => 'Dibatalkan',
        ];
        $isDriver = auth()->user()->hasRole('driver');
        $sameRequesterAndResponsible = (int) $advance->requester_user_id === (int) $advance->responsible_user_id;
        $creatorIsParticipant = in_array((int) $advance->created_by, [(int) $advance->requester_user_id, (int) $advance->responsible_user_id], true);
    @endphp
    <div class="mt-6 grid grid-cols-1 gap-5 lg:grid-cols-[minmax(0,1fr)_20rem]">
        <div class="space-y-5">
            <section class="grid grid-cols-2 gap-x-4 gap-y-5 rounded-xl border border-slate-200 bg-white p-5">
                <div class="col-span-2 flex items-start justify-between gap-3 border-b border-slate-100 pb-4">
                    <div><p class="text-xs text-slate-500">Kode bon</p><h1 class="mt-1 text-lg font-semibold tracking-tight text-slate-950">{{ $advance->number }}</h1></div>
                    <span class="w-fit shrink-0 rounded-full bg-slate-100 px-3 py-1.5 text-sm font-medium text-slate-700">{{ $statusLabels[$advance->status] ?? $advance->status }}</span>
                </div>
                <div class="col-span-2"><p class="text-xs text-slate-500">Keterangan</p><p class="mt-1 font-medium">{{ $advance->purpose }}</p></div>
                @if($isDriver)
                    <div><p class="text-xs text-slate-500">Penerima</p><p class="mt-1 font-medium">{{ $advance->responsibleUser?->name }}</p></div>
                    <div><p class="text-xs text-slate-500">Jumlah bon</p><p class="mt-1 font-semibold">Rp {{ number_format((float) ($advance->approved_amount ?? $advance->requested_amount), 0, ',', '.') }}</p></div>
                @else
                    <div class="col-span-2 sm:col-span-1"><p class="text-xs text-slate-500">{{ $sameRequesterAndResponsible ? 'Pemohon / penerima' : 'Pemohon' }}</p><p class="mt-1 font-medium">{{ $advance->requester?->name }}</p></div>
                    @unless($sameRequesterAndResponsible)<div><p class="text-xs text-slate-500">Penerima</p><p class="mt-1 font-medium">{{ $advance->responsibleUser?->name }}</p></div>@endunless
                    <div><p class="text-xs text-slate-500">Nominal diminta</p><p class="mt-1 font-semibold">Rp {{ number_format((float) $advance->requested_amount, 0, ',', '.') }}</p></div>
                    @if($advance->approved_amount !== null)<div><p class="text-xs text-slate-500">Nominal disetujui</p><p class="mt-1 font-semibold">Rp {{ number_format((float) $advance->approved_amount, 0, ',', '.') }}</p></div>@endif
                @endif
                <div><p class="text-xs text-slate-500">Batas waktu</p><p class="mt-1">{{ $advance->due_date->format('d M Y') }}</p></div>
                @if(! $isDriver && $advance->plannedCashAccount)<div><p class="text-xs text-slate-500">Akun kas rencana</p><p class="mt-1">{{ $advance->plannedCashAccount->name }}</p></div>@endif
                @if($advance->activity)<div class="col-span-2 sm:col-span-1"><p class="text-xs text-slate-500">Kegiatan</p><p class="mt-1">{{ $advance->activity->name }}</p></div>@endif
                @unless($creatorIsParticipant)<div><p class="text-xs text-slate-500">Dibuat oleh</p><p class="mt-1">{{ $advance->creator?->name }}</p></div>@endunless
                @if($advance->mandate_reason)<div class="col-span-2"><p class="text-xs text-slate-500">Alasan mandat</p><p class="mt-1 whitespace-pre-line">{{ $advance->mandate_reason }}</p></div>@endif
                @if($advance->revision_reason)<div class="col-span-2 rounded-lg bg-warning-soft p-3"><p class="text-xs font-medium text-warning-text">Perlu revisi</p><p class="mt-1 whitespace-pre-line text-sm text-warning-text">{{ $advance->revision_reason }}</p></div>@endif
                @if($advance->rejection_reason)<div class="col-span-2 rounded-lg bg-danger-soft p-3"><p class="text-xs font-medium text-danger-text">Alasan penolakan</p><p class="mt-1 whitespace-pre-line text-sm text-danger-text">{{ $advance->rejection_reason }}</p></div>@endif
            </section>

            @if($advance->attachments->isNotEmpty())
                <section class="rounded-xl border border-slate-200 bg-white p-5"><h2 class="font-semibold">Lampiran</h2>
                    <ul class="mt-2 divide-y divide-slate-100">@foreach($advance->attachments as $attachment)<li class="flex flex-wrap items-center justify-between gap-3 py-3"><div><p class="font-medium">{{ $attachment->original_name }}</p><p class="mt-1 text-xs text-slate-500">{{ number_format($attachment->size_bytes / 1024, 0) }} KB</p></div><div class="flex gap-3 text-sm"><a href="{{ route('operational-advances.attachments', ['operationalAdvance' => $advance, 'attachment' => $attachment, 'mode' => 'preview']) }}" target="_blank" rel="noopener" class="inline-flex min-h-11 items-center text-success-text underline">Lihat</a><a href="{{ route('operational-advances.attachments', ['operationalAdvance' => $advance, 'attachment' => $attachment, 'mode' => 'download']) }}" class="inline-flex min-h-11 items-center text-success-text underline">Unduh</a></div></li>@endforeach</ul>
                </section>
            @endif

            @if($isDriver && $advance->payoutTransaction)
                <section class="rounded-xl border border-success-border bg-success-soft p-4 text-sm text-success-strongest">
                    <p class="font-semibold">Bon sudah dicairkan</p>
                    <p class="mt-1">Rp {{ number_format((float) $advance->disbursed_amount, 0, ',', '.') }} · {{ $advance->disbursed_at?->format('d M Y') }}</p>
                </section>
            @elseif($advance->payoutTransaction)
                <section class="rounded-xl border border-success-border bg-success-soft p-5">
                    <h2 class="font-semibold text-success-strongest">Dana sudah dicairkan</h2>
                    <dl class="mt-4 grid grid-cols-1 gap-4 text-sm sm:grid-cols-2">
                        <div><dt class="text-success-text">Jumlah yang dicairkan</dt><dd class="mt-1 font-semibold">Rp {{ number_format((float) $advance->disbursed_amount, 2, ',', '.') }}</dd></div>
                        <div><dt class="text-success-text">Dari rekening</dt><dd class="mt-1 font-medium">{{ $advance->payoutTransaction->sourceCashAccount?->name }}</dd></div>
                        <div><dt class="text-success-text">Tanggal pencairan</dt><dd class="mt-1">{{ $advance->disbursed_at?->format('d M Y H:i') }}</dd></div>
                        <div><dt class="text-success-text">Diproses oleh</dt><dd class="mt-1">{{ $advance->payoutTransaction->poster?->name }} · {{ $advance->payoutTransaction->posted_at?->format('d M Y H:i') }}</dd></div>
                        <div class="sm:col-span-2"><dt class="text-success-text">Nomor transaksi</dt><dd class="mt-1 font-medium">
                            @can('transactions.view')
                                <a href="{{ route('transactions.show', $advance->payoutTransaction) }}" class="underline">{{ $advance->payoutTransaction->number }}</a>
                            @else
                                {{ $advance->payoutTransaction->number }}
                            @endcan
                        </dd></div>
                    </dl>
                    <p class="mt-4 border-t border-success-border pt-3 text-sm text-success-strong">Uang sudah diberikan kepada penerima. Catat pembelian dan bukti penggunaannya pada bagian laporan belanja bon.</p>
                </section>
            @endif

            @if($advance->disbursed_at)
                @if($isDriver)
                    @include('operational-advances.settlements.history')
                    @if($canSubmitReturn || $cashEventTransactions->isNotEmpty())
                        @include('operational-advances.reconciliation')
                    @endif
                @else
                    @include('operational-advances.reconciliation')
                    @include('operational-advances.settlements.history')
                @endif
            @endif

            <details class="group rounded-xl border border-slate-200 bg-white p-5">
                <summary class="flex min-h-6 cursor-pointer list-none items-center justify-between font-semibold [&::-webkit-details-marker]:hidden"><span>Riwayat tindakan <span class="ml-1 text-sm font-normal text-slate-500">({{ $auditLogs->count() }})</span></span><x-app-icon name="chevron" class="size-4 text-slate-500 transition-transform group-open:rotate-180" /></summary>
                <ol class="mt-4 space-y-4">@forelse($auditLogs as $entry)<li class="border-l-2 border-success-border pl-4"><p class="text-sm font-medium">{{ $entry->description }}</p><p class="mt-1 text-xs text-slate-500">{{ $entry->user?->name ?? 'Sistem' }} · {{ $entry->created_at->format('d M Y H:i') }}</p>@if(data_get($entry->new_values, 'reason'))<p class="mt-2 whitespace-pre-line text-sm text-slate-600">{{ data_get($entry->new_values, 'reason') }}</p>@endif</li>@empty<li class="text-sm text-slate-500">Belum ada riwayat tindakan.</li>@endforelse</ol>
            </details>
        </div>

        <aside class="space-y-4">
            @if($canEdit)<a href="{{ route('operational-advances.edit', $advance) }}" class="flex min-h-11 items-center justify-center rounded-xl border border-slate-300 bg-white px-4 text-center text-sm font-semibold">Ubah draft</a>@endif
            @if(in_array($advance->status, ['draft', 'revision_requested'], true) && (auth()->user()->can('operational_advances.submit') && ($advance->isParticipant(auth()->user()) || $advance->created_by === auth()->id())))
                <form method="POST" action="{{ route('operational-advances.submit', $advance) }}" class="rounded-xl border border-slate-200 bg-white p-4">@csrf<p class="text-sm text-slate-600">Ajukan bon untuk diperiksa Keuangan Sarpras.</p><button class="min-h-11 mt-3 w-full rounded-lg bg-brand-primary px-3 py-2.5 text-sm font-semibold text-white">Ajukan bon</button></form>
            @endif
            @if($canReview)
                <section class="space-y-4 rounded-xl border border-slate-200 bg-white p-4"><h2 class="font-semibold">Pemeriksaan Keuangan</h2>
                    @can('operational_advances.approve')
                        <form method="POST" action="{{ route('operational-advances.approve', $advance) }}" class="space-y-2">@csrf<label class="block text-sm font-medium">Nominal disetujui (Rp)<input name="approved_amount" type="text" inputmode="decimal" data-money-input value="{{ $advance->requested_amount }}" class="mt-1 min-h-11 w-full rounded-xl border border-slate-300 bg-white px-3 py-2.5 text-sm shadow-sm focus:border-brand-500 focus:outline-none focus:ring-1 focus:ring-brand-500"></label><button class="min-h-11 w-full rounded-lg bg-brand-primary px-3 py-2 text-sm font-semibold text-white">Setujui pengajuan</button><p class="text-xs text-slate-500">Persetujuan belum mencairkan dana.</p></form>
                    @endcan
                    <form method="POST" action="{{ route('operational-advances.review', $advance) }}" class="space-y-2 border-t border-slate-100 pt-4">@csrf<label class="block text-sm font-medium">Alasan</label><textarea name="reason" required rows="3" class="w-full border border-slate-300 text-sm min-h-20 rounded-xl bg-white px-3 py-2.5 focus:border-brand-500 focus:ring-1 focus:ring-brand-500"></textarea><div class="flex gap-2"><button name="decision" value="revision_requested" class="min-h-11 flex-1 rounded-lg border border-warning-border px-3 py-2 text-sm font-semibold text-warning-text">Minta revisi</button><button name="decision" value="rejected" class="min-h-11 flex-1 rounded-lg border border-danger-border px-3 py-2 text-sm font-semibold text-danger-text">Tolak</button></div></form>
                </section>
            @endif
            @if($canCancel)<form method="POST" action="{{ route('operational-advances.cancel', $advance) }}" class="space-y-2 rounded-xl border border-slate-200 bg-white p-4">@csrf<label class="block text-sm font-medium">Alasan pembatalan<textarea name="reason" required rows="2" class="mt-1 w-full border border-slate-300 text-sm min-h-20 rounded-xl bg-white px-3 py-2.5 focus:border-brand-500 focus:ring-1 focus:ring-brand-500"></textarea></label><button class="min-h-11 w-full rounded-lg border border-danger-border px-3 py-2 text-sm font-semibold text-danger-text">Batalkan sebelum pencairan</button></form>@endif
            @if($canDisburse)
                <form method="POST" action="{{ route('operational-advances.disburse', $advance) }}" class="space-y-3 rounded-xl border border-info-border-subtle bg-white p-4">
                    @csrf
                    <h2 class="font-semibold">Pencairan bon</h2>
                    <p class="text-sm text-slate-600">Jumlah yang disetujui: <strong>Rp {{ number_format((float) $advance->approved_amount, 2, ',', '.') }}</strong>. Setelah dicairkan, catat pembelian dan bukti penggunaannya pada laporan belanja bon.</p>
                    <div><p class="mb-1 text-sm font-medium">Rekening kas aktif</p><x-cash-account-picker id="advance-disbursement-account" name="cash_account_id" :accounts="$disbursementCashAccounts" :selected="old('cash_account_id')" label="Pilih rekening kas" /></div>
                    <x-transaction-date-time-picker id="advance-disbursement-date" :value="old('occurred_at', now()->format('Y-m-d\\TH:i'))" label="Tanggal pencairan aktual" :max="now()->format('Y-m-d\\TH:i')" />
                    @can('transactions.negative_balance.override')
                        <label class="flex items-start gap-2 text-sm text-slate-700"><input type="checkbox" name="allow_negative" value="1" @checked(old('allow_negative')) class="mt-1 rounded border border-slate-300"><span>Izinkan saldo rekening negatif</span></label>
                        <label class="block text-sm font-medium">Alasan<textarea name="override_reason" rows="2" class="mt-1 w-full border border-slate-300 text-sm min-h-20 rounded-xl bg-white px-3 py-2.5 focus:border-brand-500 focus:ring-1 focus:ring-brand-500">{{ old('override_reason') }}</textarea></label>
                    @endcan
                    <button @disabled($disbursementCashAccounts->isEmpty()) class="min-h-11 w-full rounded-lg bg-brand-primary px-3 py-2.5 text-sm font-semibold text-white disabled:cursor-not-allowed disabled:opacity-50">Cairkan penuh</button>
                    @if($disbursementCashAccounts->isEmpty())<p class="text-xs text-warning-text">Tidak ada rekening yang bisa digunakan untuk pencairan.</p>@endif
                </form>
            @elseif($advance->status === 'approved')
                <p class="rounded-lg bg-info-soft p-4 text-sm text-info-strong">Bon disetujui dan menunggu pencairan oleh Keuangan Sarpras.</p>
            @endif
            @if($canCorrectPayout)
                <form method="POST" action="{{ route('operational-advances.payout-correction', $advance) }}" class="space-y-3 rounded-xl border border-warning-border-subtle bg-white p-4">
                    @csrf
                    <h2 class="font-semibold">Perbaiki pencairan</h2>
                    <p class="text-sm text-slate-600">Gunakan jika jumlah atau rekening pencairan sebelumnya salah. Sistem akan memperbarui catatan pencairan.</p>
                    <div><p class="mb-1 text-sm font-medium">Rekening sumber</p><x-cash-account-picker id="advance-payout-correction-account" name="cash_account_id" :accounts="$disbursementCashAccounts" :selected="old('cash_account_id')" label="Pilih rekening kas" /></div>
                    <x-transaction-date-time-picker id="advance-payout-correction-date" :value="old('occurred_at', $advance->disbursed_at?->format('Y-m-d\\TH:i'))" label="Tanggal pencairan" :max="now()->format('Y-m-d\\TH:i')" />
                    <label class="block text-sm font-medium">Apa yang perlu diperbaiki?<textarea name="correction_reason" required minlength="5" rows="2" class="mt-1 w-full border border-slate-300 text-sm min-h-20 rounded-xl bg-white px-3 py-2.5 focus:border-brand-500 focus:ring-1 focus:ring-brand-500">{{ old('correction_reason') }}</textarea></label>
                    @can('transactions.negative_balance.override')
                        <label class="flex items-start gap-2 text-sm text-slate-700"><input type="checkbox" name="allow_negative" value="1" @checked(old('allow_negative')) class="mt-1 rounded border border-slate-300"><span>Lanjutkan meski saldo rekening tidak cukup</span></label>
                        <label class="block text-sm font-medium">Keterangan<textarea name="override_reason" rows="2" class="mt-1 w-full border border-slate-300 text-sm min-h-20 rounded-xl bg-white px-3 py-2.5 focus:border-brand-500 focus:ring-1 focus:ring-brand-500">{{ old('override_reason') }}</textarea></label>
                    @endcan
                    <button @disabled($disbursementCashAccounts->isEmpty()) class="min-h-11 w-full rounded-lg bg-warning px-3 py-2.5 text-sm font-semibold text-white disabled:cursor-not-allowed disabled:opacity-50">Simpan perbaikan</button>
                </form>
            @endif
        </aside>
    </div>
@endsection
