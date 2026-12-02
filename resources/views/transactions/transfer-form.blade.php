@extends('layouts.app')

@section('title', $transaction->exists ? 'Edit transfer' : 'Buat transfer')
@section('content')
    @php
        $formAction = isset($correctionOriginal) ? route('transactions.corrections.store', $transaction) : ($transaction->exists ? route('transactions.update', $transaction) : route('transactions.store'));
    @endphp
    <div class="mx-auto max-w-4xl">
        <div class="flex flex-wrap items-end justify-between gap-3">
            <div><h1 class="text-2xl font-semibold tracking-tight text-slate-950">{{ isset($correctionOriginal) ? 'Koreksi transfer' : ($transaction->exists ? 'Edit draft transfer' : 'Catat transfer') }}</h1></div>
            @if($transaction->exists)<span class="rounded-full bg-white px-3 py-1.5 text-xs font-medium text-slate-600">{{ $transaction->number }}</span>@endif
        </div>

        @if($transaction->revision_reason)<div class="mt-5 rounded-2xl bg-warning-soft p-4 text-sm text-warning-strong"><strong>Perlu perbaikan.</strong> {{ $transaction->revision_reason }}</div>@endif
        @if(isset($correctionOriginal))
            <section class="mt-5 rounded-2xl bg-warning-soft p-4 text-sm text-warning-strong"><h2 class="font-semibold">Transfer yang dikoreksi · {{ $correctionOriginal->number }}</h2><p class="mt-1">{{ $correctionOriginal->occurred_at->locale('id')->translatedFormat('d M Y, H:i') }} · {{ $correctionOriginal->description }} · Rp {{ number_format((float) $correctionOriginal->total_amount, 2, ',', '.') }}</p><p class="mt-1">{{ $correctionOriginal->sourceCashAccount?->name }} → {{ $correctionOriginal->destinationCashAccount?->name }}</p></section>
        @endif

        @if(! isset($correctionOriginal) && ! $transaction->exists)
            <nav aria-label="Jenis transaksi" class="mt-5 flex flex-wrap gap-2">
                @can('transactions.expense.create')<a href="{{ route('transactions.create', ['type' => 'expense']) }}" class="inline-flex min-h-11 items-center whitespace-nowrap rounded-full bg-white px-4 py-2 text-sm font-semibold text-slate-600">Pengeluaran</a>@endcan
                @can('transactions.income.create')<a href="{{ route('transactions.create', ['type' => 'income']) }}" class="inline-flex min-h-11 items-center whitespace-nowrap rounded-full bg-white px-4 py-2 text-sm font-semibold text-slate-600">Pemasukan</a>@endcan
                @can('transactions.transfer.create')<span aria-current="page" class="inline-flex min-h-11 items-center whitespace-nowrap rounded-full bg-brand-900 px-4 py-2 text-sm font-semibold text-white">Transfer</span>@endcan
            </nav>
        @endif

        @php
            $occurredAt = old('occurred_at', $transaction->exists ? $transaction->occurred_at->format('Y-m-d\TH:i') : now()->format('Y-m-d\TH:i'));
        @endphp
        <form method="POST" enctype="multipart/form-data" action="{{ $formAction }}" class="mt-5 space-y-4 pb-[calc(9rem+env(safe-area-inset-bottom))] lg:pb-0" data-transaction-form data-type="transfer">
            @csrf
            @if($transaction->exists && ! isset($correctionOriginal))@method('PUT')@endif
            <input type="hidden" name="type" value="transfer">

            <section class="rounded-2xl border border-border-subtle bg-surface p-5 sm:p-6">
                <label for="transfer_amount" class="block text-center"><span class="text-sm font-medium text-slate-500">Nominal transfer</span><span class="mt-3 flex items-baseline justify-center gap-2"><span class="text-xl font-medium text-slate-500">Rp</span><input id="transfer_amount" type="text" name="transfer_amount" inputmode="decimal" data-money-input required value="{{ old('transfer_amount', $transaction->exists ? $transaction->total_amount : '') }}" placeholder="0" class="w-56 border-0 p-0 text-center text-4xl font-semibold tracking-tight text-slate-950 focus:ring-0 sm:text-5xl"></span></label>
                @error('transfer_amount')<p class="mt-2 text-sm text-danger-text">{{ $message }}</p>@enderror
                <p class="mt-3 text-center text-xs text-slate-500">Saldo sumber harus mencukupi saat transfer diposting.</p>
            </section>

            <section class="rounded-2xl border border-border-subtle bg-surface p-5 sm:p-6">
                <h2 class="text-base font-semibold text-slate-900">Pindahkan dana</h2>
                <div class="mt-4 divide-y divide-slate-100 rounded-2xl border border-slate-100">
                    <x-transaction-field-row icon="wallet" label="Dari akun"><select name="source_cash_account_id" aria-label="Dari akun" data-align-end required><option value="">Pilih akun sumber</option>@foreach($cashAccounts as $account)<option value="{{ $account->id }}" @selected((string) old('source_cash_account_id', $transaction->source_cash_account_id) === (string) $account->id)>{{ $account->name }}{{ $account->is_active ? '' : ' (nonaktif; untuk penyelesaian saldo)' }}</option>@endforeach</select></x-transaction-field-row>
                    <x-transaction-field-row icon="bank" label="Ke akun"><select name="destination_cash_account_id" aria-label="Ke akun" data-align-end required><option value="">Pilih akun tujuan</option>@foreach($cashAccounts->where('is_active', true) as $account)<option value="{{ $account->id }}" @selected((string) old('destination_cash_account_id', $transaction->destination_cash_account_id) === (string) $account->id)>{{ $account->name }}</option>@endforeach</select></x-transaction-field-row>
                </div>
                @error('source_cash_account_id')<p class="mt-1 text-sm text-danger-text">{{ $message }}</p>@enderror
                @error('destination_cash_account_id')<p class="mt-1 text-sm text-danger-text">{{ $message }}</p>@enderror
            </section>

            <section class="rounded-2xl border border-border-subtle bg-surface p-5 sm:p-6">
                <h2 class="text-base font-semibold text-slate-900">Keterangan</h2>
                <div class="mt-4 divide-y divide-slate-100 rounded-2xl border border-slate-100">
                    <x-transaction-date-time-picker id="transfer-occurred-at" :value="$occurredAt" label="Tanggal" layout="row" />
                    <x-transaction-field-row icon="clipboard" label="Deskripsi"><input name="description" required maxlength="5000" value="{{ old('description', $transaction->description) }}" placeholder="Contoh: Pindah dana ke rekening kegiatan" class="min-w-0 w-full border-0 bg-transparent py-2 text-right text-sm text-slate-900 placeholder:text-slate-400 focus:ring-0">@error('description')<span class="mt-1 block text-xs text-danger-text">{{ $message }}</span>@enderror</x-transaction-field-row>
                </div>
                <details class="group mt-3" @if($errors->has('notes')) open @endif><summary class="flex min-h-11 cursor-pointer list-none items-center gap-2 text-sm font-medium text-brand-800 [&::-webkit-details-marker]:hidden"><x-app-icon name="chevron" class="size-4 transition-transform group-open:rotate-180" /> Catatan tambahan <span class="font-normal text-slate-400">(opsional)</span></summary><textarea name="notes" rows="3" maxlength="5000" placeholder="Tambahkan konteks bila diperlukan" class="mt-2 w-full rounded-xl border border-slate-300 bg-white px-3.5 py-2.5 text-sm shadow-sm placeholder:text-slate-400 focus:border-brand-500 focus:ring-1 focus:ring-brand-500">{{ old('notes', $transaction->notes) }}</textarea>@error('notes')<span class="mt-1 block text-xs text-danger-text">{{ $message }}</span>@enderror</details>
                @error('type')<p class="mt-3 text-sm text-danger-text">{{ $message }}</p>@enderror
            </section>

            <section class="rounded-2xl border border-border-subtle bg-surface p-5 sm:p-6">
                <div><h2 class="text-base font-semibold text-slate-900">Bukti transfer</h2><p class="mt-1 text-sm text-slate-500">Lampirkan bukti sebelum posting. JPG, PNG, PDF, atau HEIC; maksimal 10 MB per berkas.</p></div>
                @if($transaction->exists && ! isset($correctionOriginal) && $transaction->attachments->isNotEmpty())<ul class="mt-3 space-y-2 text-sm">@foreach($transaction->attachments as $attachment)<li><a class="font-medium text-brand-800 underline" href="{{ route('transactions.attachments', ['transaction' => $transaction, 'attachment' => $attachment, 'mode' => 'download']) }}">{{ $attachment->original_name }}</a> <span class="text-xs text-slate-500">({{ number_format($attachment->size_bytes / 1024, 0) }} KB)</span></li>@endforeach</ul>@endif
                @if(isset($correctionOriginal))<p class="mt-2 text-xs text-warning-text">Bukti lama hanya untuk referensi. Unggah bukti baru untuk transfer pengganti.</p>@endif
                <label for="transfer-attachments" class="mt-4 flex min-h-20 cursor-pointer flex-col items-center justify-center rounded-xl border border-dashed border-slate-300 bg-slate-50 px-4 py-4 text-center hover:border-brand-600 hover:bg-brand-50/40"><x-app-icon name="upload" class="size-5 text-brand-800" /><span class="mt-2 text-sm font-semibold text-slate-800">Pilih foto atau berkas</span><span class="mt-1 text-xs text-slate-500">Di ponsel, Anda juga bisa mengambil foto bukti.</span></label>
                <input id="transfer-attachments" type="file" name="attachments[]" multiple accept=".jpg,.jpeg,.png,.pdf,.heic" @required(isset($correctionOriginal)) data-file-input class="sr-only">
                <div data-file-list aria-live="polite" class="mt-2 text-xs text-slate-600"></div>
                @error('attachments')<p class="mt-2 text-sm text-danger-text">{{ $message }}</p>@enderror
                @foreach($errors->get('attachments.*') as $message)<p class="mt-1 text-sm text-danger-text">{{ $message }}</p>@endforeach
            </section>

            @if(isset($correctionOriginal))
                <section class="rounded-2xl bg-warning-soft p-5"><label class="block"><span class="text-sm font-semibold text-warning-strong">Alasan koreksi</span><textarea name="correction_reason" required minlength="5" maxlength="5000" rows="3" placeholder="Jelaskan koreksi yang diperlukan" class="mt-2 w-full rounded-xl border border-warning-border bg-white px-3.5 py-2.5 text-sm shadow-sm placeholder:text-slate-400 focus:border-brand-500 focus:ring-1 focus:ring-brand-500">{{ old('correction_reason') }}</textarea>@error('correction_reason')<span class="mt-1 block text-sm text-danger-text">{{ $message }}</span>@enderror</label></section>
            @elseif($transaction->exists && auth()->id() !== $transaction->created_by && auth()->user()->can('transactions.manage'))
                <label class="block rounded-2xl bg-warning-soft p-4"><span class="mb-1 block text-sm font-semibold text-warning-strong">Alasan perubahan draft milik pengguna lain</span><textarea name="change_reason" rows="2" required class="w-full rounded-xl border border-warning-border bg-white px-3.5 py-2.5 text-sm shadow-sm focus:border-brand-500 focus:ring-1 focus:ring-brand-500">{{ old('change_reason') }}</textarea>@error('change_reason')<span class="mt-1 block text-sm text-danger-text">{{ $message }}</span>@enderror</label>
            @endif

            <x-form-action-bar data-transaction-submit-bar>
                <div class="mx-auto flex w-full max-w-app flex-col gap-2 px-4 py-3 sm:px-6 lg:mx-0 lg:w-auto lg:flex-row lg:gap-2 lg:px-0 lg:py-0">
                    <a href="{{ $transaction->exists ? route('transactions.show', $transaction) : route('transactions.index', ['type' => 'transfer']) }}" class="hidden min-h-11 items-center justify-center rounded-xl px-5 text-sm font-medium text-slate-600 hover:bg-slate-100 lg:flex">Batal</a>
                    <button class="min-h-11 w-full rounded-xl bg-brand-800 px-5 text-sm font-semibold text-white hover:bg-brand-900 lg:w-auto">{{ isset($correctionOriginal) ? 'Konfirmasi koreksi dan posting pengganti' : 'Simpan draft' }}</button>
                </div>
            </x-form-action-bar>
        </form>
    </div>
@endsection
