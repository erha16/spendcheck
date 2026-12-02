<section class="space-y-5 rounded-xl border border-slate-200 bg-white p-5">
    @php
        $cashDecimal = fn (string $amount): string => number_format((float) $amount, 2, ',', '.');
        $cashEventStatuses = ['submitted' => 'Menunggu pemeriksaan', 'posted' => 'Selesai dicatat', 'rejected' => 'Ditolak', 'reversed' => 'Dibatalkan'];
        $eventLabels = ['advance_return' => 'Pengembalian sisa uang', 'advance_repay' => 'Penggantian belanja'];
        $returnErrors = $errors->getBag('advanceReturn');
        $reimbursementErrors = $errors->getBag('advanceReimbursement');
        $isDriver = auth()->user()->hasRole('driver');
    @endphp
    <div>
        <h2 class="text-xl font-semibold">{{ $isDriver ? 'Uang sisa bon' : 'Pengembalian dan penggantian' }}</h2>
        @unless($isDriver)<p class="mt-1 text-sm text-slate-600">Catat sisa uang yang dikembalikan atau biaya tambahan yang perlu dibayarkan kepada penerima.</p>@endunless
    </div>

    @if($canSubmitReturn)
        @if($isDriver)
            <details class="group">
                <summary class="flex min-h-11 cursor-pointer list-none items-center justify-between gap-3 border-t border-border-subtle pt-3 font-semibold [&::-webkit-details-marker]:hidden">
                    <span>Catat pengembalian</span>
                    <x-app-icon name="chevron" class="size-4 shrink-0 text-slate-500 transition-transform group-open:rotate-180" />
                </summary>
        @endif
        <form method="POST" action="{{ route('operational-advances.returns.store', $advance) }}" class="grid grid-cols-1 gap-3 {{ $isDriver ? 'pt-3' : 'rounded-lg border border-info-border-subtle bg-info-soft p-4' }} sm:grid-cols-2">
            @csrf
            <input type="hidden" name="advance_event_key" value="{{ $returnErrors->any() ? old('advance_event_key', $cashEventSubmissionKey) : $cashEventSubmissionKey }}">
            @unless($isDriver)<h3 class="font-semibold sm:col-span-2">Catat pengembalian sisa uang</h3>@endunless
            @if($returnErrors->has('advance_event_key'))<p role="alert" class="rounded-lg border border-danger-border-subtle bg-danger-soft p-3 text-sm text-danger-text sm:col-span-2">{{ $returnErrors->first('advance_event_key') }}</p>@endif
            <label class="block text-sm font-medium">Jumlah (Rp)
                <input type="text" name="amount" inputmode="decimal" data-money-input value="{{ $returnErrors->any() ? old('amount') : '' }}" required @if($returnErrors->has('amount')) aria-invalid="true" aria-describedby="advance-return-amount-error" @endif class="mt-1 min-h-11 w-full rounded-xl border {{ $returnErrors->has('amount') ? 'border-danger focus:border-danger focus:ring-danger' : 'border-slate-300' }} bg-white px-3 py-2.5 text-sm shadow-sm focus:outline-none focus:ring-1 focus:ring-brand-500">
                @if($returnErrors->has('amount'))<span id="advance-return-amount-error" role="alert" class="mt-1 block text-sm text-danger-text">{{ $returnErrors->first('amount') }}</span>@endif
            </label>
            <x-transaction-date-time-picker id="advance-return-date" :value="$returnErrors->any() ? old('occurred_at', now()->format('Y-m-d\\TH:i')) : now()->format('Y-m-d\\TH:i')" label="Tanggal dana diserahkan" :max="now()->format('Y-m-d\\TH:i')" error-bag="advanceReturn" />
            @unless($isDriver)<label class="block text-sm font-medium sm:col-span-2">Catatan opsional
                <textarea name="notes" rows="2" @if($returnErrors->has('notes')) aria-invalid="true" aria-describedby="advance-return-notes-error" @endif class="mt-1 min-h-20 w-full rounded-xl border {{ $returnErrors->has('notes') ? 'border-danger focus:border-danger focus:ring-danger' : 'border-slate-300' }} bg-white px-3 py-2.5 text-sm shadow-sm focus:outline-none focus:ring-1 focus:ring-brand-500">{{ $returnErrors->any() ? old('notes') : '' }}</textarea>
                @if($returnErrors->has('notes'))<span id="advance-return-notes-error" role="alert" class="mt-1 block text-sm text-danger-text">{{ $returnErrors->first('notes') }}</span>@endif
            </label>@endunless
            @unless($isDriver)<p class="text-xs text-slate-600 sm:col-span-2">Tim Keuangan akan memeriksa pengembalian ini dan memperbarui saldo setelah dikonfirmasi.</p>@endunless
            <button class="min-h-11 w-fit rounded-lg {{ $isDriver ? 'bg-brand-primary' : 'bg-info' }} px-4 py-2 text-sm font-semibold text-white">{{ $isDriver ? 'Kirim pengembalian' : 'Kirim catatan' }}</button>
        </form>
        @if($isDriver)
            </details>
        @endif
    @endif

    @if($canPayReimbursement)
        <form method="POST" action="{{ route('operational-advances.reimbursements.store', $advance) }}" class="grid grid-cols-1 gap-3 rounded-lg border border-danger-border-subtle bg-danger-soft p-4 sm:grid-cols-2">
            @csrf
            <input type="hidden" name="advance_event_key" value="{{ $reimbursementErrors->any() ? old('advance_event_key', $cashEventPaymentKey) : $cashEventPaymentKey }}">
            <h3 class="font-semibold sm:col-span-2">Bayar kekurangan belanja</h3>
            @if($reimbursementErrors->has('advance_event_key'))<p role="alert" class="rounded-lg border border-danger-border-subtle bg-danger-soft p-3 text-sm text-danger-text sm:col-span-2">{{ $reimbursementErrors->first('advance_event_key') }}</p>@endif
            <label class="block text-sm font-medium">Jumlah dibayar (Rp)
                <input type="text" name="amount" inputmode="decimal" data-money-input value="{{ $reimbursementErrors->any() ? old('amount') : '' }}" required @if($reimbursementErrors->has('amount')) aria-invalid="true" aria-describedby="advance-reimbursement-amount-error" @endif class="mt-1 min-h-11 w-full rounded-xl border {{ $reimbursementErrors->has('amount') ? 'border-danger focus:border-danger focus:ring-danger' : 'border-slate-300' }} bg-white px-3 py-2.5 text-sm shadow-sm focus:outline-none focus:ring-1 focus:ring-brand-500">
                @if($reimbursementErrors->has('amount'))<span id="advance-reimbursement-amount-error" role="alert" class="mt-1 block text-sm text-danger-text">{{ $reimbursementErrors->first('amount') }}</span>@endif
            </label>
            <x-transaction-date-time-picker id="advance-reimbursement-date" :value="$reimbursementErrors->any() ? old('occurred_at', now()->format('Y-m-d\\TH:i')) : now()->format('Y-m-d\\TH:i')" label="Tanggal pembayaran aktual" :max="now()->format('Y-m-d\\TH:i')" error-bag="advanceReimbursement" />
            <label class="block text-sm font-medium sm:col-span-2">Rekening untuk pembayaran
                <select name="cash_account_id" required @if($reimbursementErrors->has('cash_account_id')) aria-invalid="true" aria-describedby="advance-reimbursement-cash-account-error" @endif class="mt-1 min-h-11 w-full rounded-xl border {{ $reimbursementErrors->has('cash_account_id') ? 'border-danger focus:border-danger focus:ring-danger' : 'border-slate-300' }} bg-white px-3 py-2.5 text-sm shadow-sm focus:outline-none focus:ring-1 focus:ring-brand-500"><option value="">Pilih rekening kas</option>@foreach($disbursementCashAccounts as $cashAccount)<option value="{{ $cashAccount->id }}" @selected($reimbursementErrors->any() && (string) old('cash_account_id') === (string) $cashAccount->id)>{{ $cashAccount->name }}</option>@endforeach</select>
                @if($reimbursementErrors->has('cash_account_id'))<span id="advance-reimbursement-cash-account-error" role="alert" class="mt-1 block text-sm text-danger-text">{{ $reimbursementErrors->first('cash_account_id') }}</span>@endif
            </label>
            @can('transactions.negative_balance.override')
                <label class="flex min-h-11 items-start gap-2 text-sm text-slate-700 sm:col-span-2"><input type="checkbox" name="allow_negative" value="1" @checked($reimbursementErrors->any() && old('allow_negative')) class="mt-1 rounded border border-slate-300"><span>Lanjutkan meski saldo rekening tidak cukup</span></label>
                <label class="block text-sm font-medium sm:col-span-2">Keterangan<textarea name="override_reason" rows="2" @if($reimbursementErrors->has('override_reason')) aria-invalid="true" aria-describedby="advance-reimbursement-override-reason-error" @endif class="mt-1 min-h-20 w-full rounded-xl border {{ $reimbursementErrors->has('override_reason') ? 'border-danger focus:border-danger focus:ring-danger' : 'border-slate-300' }} bg-white px-3 py-2.5 text-sm shadow-sm focus:outline-none focus:ring-1 focus:ring-brand-500">{{ $reimbursementErrors->any() ? old('override_reason') : '' }}</textarea>@if($reimbursementErrors->has('override_reason'))<span id="advance-reimbursement-override-reason-error" role="alert" class="mt-1 block text-sm text-danger-text">{{ $reimbursementErrors->first('override_reason') }}</span>@endif</label>
            @endcan
            <p class="text-xs text-slate-600 sm:col-span-2">Gunakan jika penerima memakai uang pribadi untuk kebutuhan bon. Belanja tetap dicatat pada laporan belanja bon.</p>
            <button @disabled($disbursementCashAccounts->isEmpty()) class="min-h-11 w-fit rounded-lg bg-danger-strong px-4 py-2 text-sm font-semibold text-white disabled:opacity-50">Catat pembayaran</button>
        </form>
    @endif

    @if($canReceiveReturn)
        @foreach($cashEventTransactions->where('type', 'advance_return')->where('status', 'submitted') as $returnRequest)
            <article class="space-y-3 rounded-lg border border-warning-border-subtle bg-warning-soft p-4">
                <div><h3 class="font-semibold">Verifikasi pengembalian &middot; {{ $returnRequest->number }}</h3><p class="mt-1 text-sm">Rp {{ $cashDecimal($returnRequest->total_amount) }} diserahkan {{ $returnRequest->occurred_at->format('d M Y H:i') }} oleh {{ $returnRequest->creator?->name }}</p>@if($returnRequest->notes)<p class="mt-1 whitespace-pre-line text-sm text-slate-600">{{ $returnRequest->notes }}</p>@endif</div>
                <form method="POST" action="{{ route('operational-advances.returns.receive', ['operationalAdvance' => $advance, 'transaction' => $returnRequest]) }}" class="grid grid-cols-1 gap-2 sm:grid-cols-[1fr_auto]">
                    @csrf
                    @php($receiveBag = 'advanceReturnReceive-'.$returnRequest->public_id)
                    @php($receiveErrors = $errors->getBag($receiveBag))
                    <label class="block text-sm font-medium">Rekening tujuan pengembalian
                        <select name="cash_account_id" required @if($receiveErrors->has('cash_account_id')) aria-invalid="true" aria-describedby="{{ 'advance-return-receive-'.$returnRequest->public_id.'-cash-account-error' }}" @endif class="mt-1 min-h-11 w-full rounded-xl border {{ $receiveErrors->has('cash_account_id') ? 'border-danger focus:border-danger focus:ring-danger' : 'border-slate-300' }} bg-white px-3 py-2.5 text-sm shadow-sm focus:outline-none focus:ring-1 focus:ring-brand-500"><option value="">Pilih rekening penerimaan aktif</option>@foreach($disbursementCashAccounts as $cashAccount)<option value="{{ $cashAccount->id }}" @selected($receiveErrors->any() && (string) old('cash_account_id') === (string) $cashAccount->id)>{{ $cashAccount->name }}</option>@endforeach</select>
                        @if($receiveErrors->has('cash_account_id'))<span id="advance-return-receive-{{ $returnRequest->public_id }}-cash-account-error" role="alert" class="mt-1 block text-sm text-danger-text">{{ $receiveErrors->first('cash_account_id') }}</span>@endif
                    </label>
                    <button @disabled($disbursementCashAccounts->isEmpty()) class="min-h-11 rounded-lg bg-brand-primary px-3 py-2 text-sm font-semibold text-white disabled:opacity-50">Konfirmasi penerimaan</button>
                </form>
                <form method="POST" action="{{ route('operational-advances.returns.reject', ['operationalAdvance' => $advance, 'transaction' => $returnRequest]) }}" class="grid grid-cols-1 gap-2 sm:grid-cols-[1fr_auto]">
                    @csrf
                    @php($rejectBag = 'advanceReturnReject-'.$returnRequest->public_id)
                    @php($rejectErrors = $errors->getBag($rejectBag))
                    <label class="block text-sm font-medium">Alasan penolakan
                        <input name="reason" required minlength="5" placeholder="Tulis alasan (min. 5 karakter)" value="{{ $rejectErrors->any() ? old('reason') : '' }}" @if($rejectErrors->has('reason')) aria-invalid="true" aria-describedby="advance-return-reject-{{ $returnRequest->public_id }}-reason-error" @endif class="mt-1 min-h-11 w-full rounded-xl border {{ $rejectErrors->has('reason') ? 'border-danger focus:border-danger focus:ring-danger' : 'border-slate-300' }} bg-white px-3 py-2.5 text-sm shadow-sm focus:outline-none focus:ring-1 focus:ring-brand-500">
                        @if($rejectErrors->has('reason'))<span id="advance-return-reject-{{ $returnRequest->public_id }}-reason-error" role="alert" class="mt-1 block text-sm text-danger-text">{{ $rejectErrors->first('reason') }}</span>@endif
                    </label>
                    <button class="min-h-11 rounded-lg border border-danger-border px-3 py-2 text-sm font-semibold text-danger-text">Tolak pengajuan</button>
                </form>
            </article>
        @endforeach
    @endif

    @if(! $isDriver || $cashEventTransactions->isNotEmpty())
    <div class="space-y-3">
        <h3 class="font-semibold">Riwayat pengembalian dan pembayaran</h3>
        @forelse($cashEventTransactions as $event)
            <article class="space-y-3 rounded-lg border border-slate-200 p-4">
                <div class="flex flex-wrap items-start justify-between gap-3">
                    <div>
                        <p class="font-semibold">{{ $eventLabels[$event->type] ?? $event->type }} &middot; {{ $event->number }}</p>
                        <p class="mt-1 text-sm text-slate-600">Rp {{ $cashDecimal($event->total_amount) }} &middot; {{ $event->occurred_at->format('d M Y H:i') }} &middot; {{ $cashEventStatuses[$event->status] ?? $event->status }}</p>
                        @if($event->destinationCashAccount || $event->sourceCashAccount)<p class="mt-1 text-xs text-slate-500">Rekening {{ $event->destinationCashAccount?->name ?? $event->sourceCashAccount?->name }} &middot; diajukan {{ $event->creator?->name }}@if($event->poster) &middot; dicatat {{ $event->poster->name }} @endif</p>@else<p class="mt-1 text-xs text-slate-500">Diajukan oleh {{ $event->creator?->name }}</p>@endif
                        @if($event->rejection_reason)<p class="mt-1 whitespace-pre-line text-sm text-danger-text">Alasan penolakan: {{ $event->rejection_reason }}</p>@endif
                    </div>
                @if($event->status === 'posted' && auth()->user()->can('transactions.view'))<a href="{{ route('transactions.show', $event) }}" class="inline-flex min-h-11 items-center text-sm text-success-text underline">{{ $event->number }}</a>@endif
                </div>
                @if($canCorrectCashEvents && $event->status === 'posted' && (($event->type === 'advance_return' && auth()->user()->can('operational_advances.return')) || ($event->type === 'advance_repay' && auth()->user()->can('operational_advances.reimburse'))))
                    <details class="border-t border-slate-100 pt-3">
                        <summary class="cursor-pointer text-sm font-semibold text-warning-text">Perbaiki catatan ini</summary>
                        @php($correctionBag = 'cashEventCorrection-'.$event->public_id)
                        @php($correctionErrors = $errors->getBag($correctionBag))
                        <form method="POST" action="{{ route('operational-advances.cash-events.correct', ['operationalAdvance' => $advance, 'transaction' => $event]) }}" class="mt-3 grid grid-cols-1 gap-2 sm:grid-cols-2">
                            @csrf
                            <input type="hidden" name="advance_event_key" value="{{ $correctionErrors->any() ? old('advance_event_key') : (string) \Illuminate\Support\Str::uuid7() }}">
                            @if($correctionErrors->has('advance_event_key'))<p role="alert" class="rounded-lg border border-danger-border-subtle bg-danger-soft p-3 text-sm text-danger-text sm:col-span-2">{{ $correctionErrors->first('advance_event_key') }}</p>@endif
                            <label class="block text-xs font-medium">Jumlah yang benar<input type="text" name="amount" inputmode="decimal" data-money-input value="{{ $correctionErrors->any() ? old('amount') : $event->total_amount }}" required @if($correctionErrors->has('amount')) aria-invalid="true" aria-describedby="cash-event-correction-{{ $event->public_id }}-amount-error" @endif class="mt-1 min-h-11 w-full rounded-xl border {{ $correctionErrors->has('amount') ? 'border-danger focus:border-danger focus:ring-danger' : 'border-slate-300' }} bg-white px-3 py-2.5 text-sm shadow-sm focus:outline-none focus:ring-1 focus:ring-brand-500">@if($correctionErrors->has('amount'))<span id="cash-event-correction-{{ $event->public_id }}-amount-error" role="alert" class="mt-1 block text-sm text-danger-text">{{ $correctionErrors->first('amount') }}</span>@endif</label>
                            <x-transaction-date-time-picker id="cash-event-correction-date-{{ $event->public_id }}" :value="$correctionErrors->any() ? old('occurred_at', now()->format('Y-m-d\\TH:i')) : now()->format('Y-m-d\\TH:i')" label="Tanggal koreksi" :max="now()->format('Y-m-d\\TH:i')" :error-bag="$correctionBag" />
                            <label class="block text-xs font-medium sm:col-span-2">Rekening kas aktif<select name="cash_account_id" required @if($correctionErrors->has('cash_account_id')) aria-invalid="true" aria-describedby="cash-event-correction-{{ $event->public_id }}-cash-account-error" @endif class="mt-1 min-h-11 w-full rounded-xl border {{ $correctionErrors->has('cash_account_id') ? 'border-danger focus:border-danger focus:ring-danger' : 'border-slate-300' }} bg-white px-3 py-2.5 text-sm shadow-sm focus:outline-none focus:ring-1 focus:ring-brand-500"><option value="">Pilih rekening</option>@foreach($disbursementCashAccounts as $cashAccount)<option value="{{ $cashAccount->id }}" @selected($correctionErrors->any() && (string) old('cash_account_id') === (string) $cashAccount->id)>{{ $cashAccount->name }}</option>@endforeach</select>@if($correctionErrors->has('cash_account_id'))<span id="cash-event-correction-{{ $event->public_id }}-cash-account-error" role="alert" class="mt-1 block text-sm text-danger-text">{{ $correctionErrors->first('cash_account_id') }}</span>@endif</label>
                            <label class="block text-xs font-medium sm:col-span-2">Alasan koreksi<textarea name="correction_reason" required minlength="5" rows="2" @if($correctionErrors->has('correction_reason')) aria-invalid="true" aria-describedby="cash-event-correction-{{ $event->public_id }}-reason-error" @endif class="mt-1 min-h-20 w-full rounded-xl border {{ $correctionErrors->has('correction_reason') ? 'border-danger focus:border-danger focus:ring-danger' : 'border-slate-300' }} bg-white px-3 py-2.5 text-sm shadow-sm focus:outline-none focus:ring-1 focus:ring-brand-500">{{ $correctionErrors->any() ? old('correction_reason') : '' }}</textarea>@if($correctionErrors->has('correction_reason'))<span id="cash-event-correction-{{ $event->public_id }}-reason-error" role="alert" class="mt-1 block text-sm text-danger-text">{{ $correctionErrors->first('correction_reason') }}</span>@endif</label>
                            @if($event->type === 'advance_repay' && auth()->user()->can('transactions.negative_balance.override'))<label class="flex min-h-11 items-center gap-2 text-xs sm:col-span-2"><input type="checkbox" name="allow_negative" value="1" @checked($correctionErrors->any() && old('allow_negative')) class="rounded border border-slate-300">Lanjutkan meski saldo tidak cukup</label><label class="block text-xs font-medium sm:col-span-2">Keterangan<textarea name="override_reason" rows="2" @if($correctionErrors->has('override_reason')) aria-invalid="true" aria-describedby="cash-event-correction-{{ $event->public_id }}-override-reason-error" @endif class="mt-1 min-h-20 w-full rounded-xl border {{ $correctionErrors->has('override_reason') ? 'border-danger focus:border-danger focus:ring-danger' : 'border-slate-300' }} bg-white px-3 py-2.5 text-sm shadow-sm focus:outline-none focus:ring-1 focus:ring-brand-500">{{ $correctionErrors->any() ? old('override_reason') : '' }}</textarea>@if($correctionErrors->has('override_reason'))<span id="cash-event-correction-{{ $event->public_id }}-override-reason-error" role="alert" class="mt-1 block text-sm text-danger-text">{{ $correctionErrors->first('override_reason') }}</span>@endif</label>@endif
                            <button class="min-h-11 w-fit rounded bg-warning px-3 py-2 text-sm font-semibold text-white sm:col-span-2">Simpan perbaikan</button>
                        </form>
                    </details>
                @endif
            </article>
        @empty
            <p class="rounded-lg bg-slate-50 p-4 text-sm text-slate-500">Belum ada pengembalian atau pembayaran.</p>
        @endforelse
    </div>
    @endif
</section>
