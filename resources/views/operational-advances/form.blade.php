@extends('layouts.app')

@section('title', $isEditing ? 'Ubah draft bon' : 'Ajukan bon')
@section('breadcrumb', 'Bon operasional / '.($isEditing ? 'Ubah draft' : 'Pengajuan'))

@section('content')
    <div class="max-w-3xl">
        <p class="text-sm font-medium text-slate-500">{{ $isEditing ? 'Draft pengajuan' : 'Pengajuan baru' }}</p>
        <h1 class="mt-1 text-3xl font-semibold tracking-tight text-slate-950">{{ $isEditing ? 'Ubah draft bon' : 'Ajukan bon operasional' }}</h1>
        <p class="mt-2 text-sm text-slate-600">Bon yang disetujui belum dicairkan. Pencairan dicatat pada subfase berikutnya.</p>

        <form method="POST" action="{{ $isEditing ? route('operational-advances.update', $advance) : route('operational-advances.store') }}" enctype="multipart/form-data" data-custom-selects data-custom-date-pickers class="mt-6 space-y-5 rounded-2xl border border-border-subtle bg-surface p-5 pb-[calc(9rem+env(safe-area-inset-bottom))] sm:p-6 sm:pb-[calc(9rem+env(safe-area-inset-bottom))] lg:pb-6">
            @csrf
            @if($isEditing) @method('PUT') @endif

            @if($users->isNotEmpty())
                <div class="grid grid-cols-1 gap-4 sm:grid-cols-2">
                    @php($requesterErrorId = 'advance-requester-user-id-error')
                    <label><span class="mb-1 block text-xs font-medium text-slate-600">Pemohon</span><select name="requester_user_id" @if($errors->has('requester_user_id')) aria-invalid="true" aria-describedby="{{ $requesterErrorId }}" @endif class="min-h-11 w-full rounded-xl border {{ $errors->has('requester_user_id') ? 'border-danger' : 'border-slate-300' }} bg-white px-3.5 py-2.5 text-sm shadow-sm focus:border-brand-500 focus:ring-1 focus:ring-brand-500"><option value="{{ auth()->id() }}">{{ auth()->user()->name }} (saya)</option>@foreach($users as $user)<option value="{{ $user->id }}" @selected((string) old('requester_user_id', $advance->requester_user_id) === (string) $user->id)>{{ $user->name }}</option>@endforeach</select>@error('requester_user_id')<span id="{{ $requesterErrorId }}" role="alert" class="mt-1 block text-sm text-danger-text">{{ $message }}</span>@enderror</label>
                    @php($responsibleErrorId = 'advance-responsible-user-id-error')
                    <label><span class="mb-1 block text-xs font-medium text-slate-600">Penerima / penanggung jawab</span><select name="responsible_user_id" @if($errors->has('responsible_user_id')) aria-invalid="true" aria-describedby="{{ $responsibleErrorId }}" @endif class="min-h-11 w-full rounded-xl border {{ $errors->has('responsible_user_id') ? 'border-danger' : 'border-slate-300' }} bg-white px-3.5 py-2.5 text-sm shadow-sm focus:border-brand-500 focus:ring-1 focus:ring-brand-500"><option value="{{ auth()->id() }}">{{ auth()->user()->name }} (saya)</option>@foreach($users as $user)<option value="{{ $user->id }}" @selected((string) old('responsible_user_id', $advance->responsible_user_id) === (string) $user->id)>{{ $user->name }}</option>@endforeach</select>@error('responsible_user_id')<span id="{{ $responsibleErrorId }}" role="alert" class="mt-1 block text-sm text-danger-text">{{ $message }}</span>@enderror</label>
                </div>
                @php($mandateReasonErrorId = 'advance-mandate-reason-error')
                <label class="block"><span class="mb-1 block text-xs font-medium text-slate-600">Alasan mandat jika mengajukan untuk orang lain</span><textarea name="mandate_reason" rows="2" @if($errors->has('mandate_reason')) aria-invalid="true" aria-describedby="{{ $mandateReasonErrorId }}" @endif class="w-full rounded-xl border {{ $errors->has('mandate_reason') ? 'border-danger' : 'border-slate-300' }} bg-white px-3.5 py-2.5 text-sm shadow-sm focus:border-brand-500 focus:ring-1 focus:ring-brand-500">{{ old('mandate_reason', $advance->mandate_reason) }}</textarea>@error('mandate_reason')<span id="{{ $mandateReasonErrorId }}" role="alert" class="mt-1 block text-sm text-danger-text">{{ $message }}</span>@enderror</label>
            @endif

            @php($purposeErrorId = 'advance-purpose-error')
            <label class="block"><span class="mb-1 block text-xs font-medium text-slate-600">Tujuan bon</span><textarea name="purpose" required rows="3" @if($errors->has('purpose')) aria-invalid="true" aria-describedby="{{ $purposeErrorId }}" @endif class="w-full rounded-xl border {{ $errors->has('purpose') ? 'border-danger' : 'border-slate-300' }} bg-white px-3.5 py-2.5 text-sm shadow-sm focus:border-brand-500 focus:ring-1 focus:ring-brand-500">{{ old('purpose', $advance->purpose) }}</textarea>@error('purpose')<span id="{{ $purposeErrorId }}" role="alert" class="mt-1 block text-sm text-danger-text">{{ $message }}</span>@enderror</label>
            <div class="grid grid-cols-1 gap-4 sm:grid-cols-2">
                @php($requestedAmountErrorId = 'advance-requested-amount-error')
                <label><span class="mb-1 block text-xs font-medium text-slate-600">Nominal diminta (Rp)</span><input name="requested_amount" type="text" inputmode="decimal" data-money-input value="{{ old('requested_amount', $advance->requested_amount) }}" required @if($errors->has('requested_amount')) aria-invalid="true" aria-describedby="{{ $requestedAmountErrorId }}" @endif class="w-full rounded-xl border {{ $errors->has('requested_amount') ? 'border-danger' : 'border-slate-300' }} bg-white px-3.5 py-2.5 text-sm shadow-sm focus:border-brand-500 focus:ring-1 focus:ring-brand-500">@error('requested_amount')<span id="{{ $requestedAmountErrorId }}" role="alert" class="mt-1 block text-sm text-danger-text">{{ $message }}</span>@enderror</label>
                <x-date-picker id="operational-advance-due-date" name="due_date" :value="old('due_date', $advance->due_date?->format('Y-m-d') ?? ($isEditing ? null : now()->addDays(14)->toDateString()))" label="Batas waktu pertanggungjawaban" />
            </div>
            <div class="grid grid-cols-1 gap-4 {{ auth()->user()->hasRole('keuangan_sarpras') ? 'sm:grid-cols-2' : '' }}">
                @if(auth()->user()->hasRole('keuangan_sarpras'))
                    @php($plannedAccountErrorId = 'advance-planned-cash-account-error')
                    <label><span class="mb-1 block text-xs font-medium text-slate-600">Akun kas rencana (opsional)</span><select name="planned_cash_account_id" @if($errors->has('planned_cash_account_id')) aria-invalid="true" aria-describedby="{{ $plannedAccountErrorId }}" @endif class="min-h-11 w-full rounded-xl border {{ $errors->has('planned_cash_account_id') ? 'border-danger' : 'border-slate-300' }} bg-white px-3.5 py-2.5 text-sm shadow-sm focus:border-brand-500 focus:ring-1 focus:ring-brand-500"><option value="">Belum ditentukan</option>@foreach($cashAccounts as $cashAccount)<option value="{{ $cashAccount->id }}" @selected((string) old('planned_cash_account_id', $advance->planned_cash_account_id) === (string) $cashAccount->id)>{{ $cashAccount->name }}</option>@endforeach</select>@error('planned_cash_account_id')<span id="{{ $plannedAccountErrorId }}" role="alert" class="mt-1 block text-sm text-danger-text">{{ $message }}</span>@enderror</label>
                @endif
                @php($activityErrorId = 'advance-activity-error')
                <label><span class="mb-1 block text-xs font-medium text-slate-600">Kegiatan (opsional)</span><select name="activity_id" @if($errors->has('activity_id')) aria-invalid="true" aria-describedby="{{ $activityErrorId }}" @endif class="min-h-11 w-full rounded-xl border {{ $errors->has('activity_id') ? 'border-danger' : 'border-slate-300' }} bg-white px-3.5 py-2.5 text-sm shadow-sm focus:border-brand-500 focus:ring-1 focus:ring-brand-500"><option value="">Tidak ada kegiatan khusus</option>@foreach($activities as $activity)<option value="{{ $activity->id }}" @selected((string) old('activity_id', $advance->activity_id) === (string) $activity->id)>{{ $activity->name }}</option>@endforeach</select>@error('activity_id')<span id="{{ $activityErrorId }}" role="alert" class="mt-1 block text-sm text-danger-text">{{ $message }}</span>@enderror</label>
            </div>
            @php($attachmentErrors = array_merge($errors->get('attachments'), $errors->get('attachments.*')))
            @php($attachmentErrorId = 'advance-attachments-error')
            <label class="block"><span class="mb-1 block text-xs font-medium text-slate-600">Lampiran pengajuan (opsional, maks. 10 MB per file)</span><input type="file" name="attachments[]" multiple accept=".jpg,.jpeg,.png,.pdf,.heic" @if($attachmentErrors !== []) aria-invalid="true" aria-describedby="{{ $attachmentErrorId }}" @endif class="min-h-11 w-full rounded-xl border {{ $attachmentErrors !== [] ? 'border-danger' : 'border-slate-300' }} bg-white px-3.5 py-2.5 text-sm shadow-sm file:mr-3 file:rounded-lg file:border-0 file:bg-brand-50 file:px-3 file:py-1.5 file:text-sm file:font-medium file:text-brand-800">@if($attachmentErrors !== [])<div id="{{ $attachmentErrorId }}" role="alert" class="mt-1 space-y-1 text-sm text-danger-text">@foreach($attachmentErrors as $message)<p>{{ $message }}</p>@endforeach</div>@endif</label>

            @if($advance->exists && $advance->attachments->isNotEmpty())
                <div><p class="text-sm font-medium">Lampiran tersimpan</p><ul class="mt-2 list-inside list-disc text-sm text-slate-600">@foreach($advance->attachments as $attachment)<li>{{ $attachment->original_name }}</li>@endforeach</ul></div>
            @endif

            <x-form-action-bar data-advance-submit-bar content-class="mx-auto flex w-full max-w-3xl gap-3 px-4 py-3 sm:px-6 lg:mx-0 lg:px-0 lg:py-0">
                <button class="min-h-11 flex-1 rounded-xl bg-brand-800 px-5 text-sm font-semibold text-white hover:bg-brand-900">Simpan draft</button>
                <a href="{{ $advance->exists ? route('operational-advances.show', $advance) : route('operational-advances.index') }}" class="flex min-h-11 shrink-0 items-center rounded-xl border border-slate-300 bg-white px-5 text-sm font-medium text-slate-700 hover:bg-slate-50">Kembali</a>
            </x-form-action-bar>
        </form>
    </div>
@endsection
