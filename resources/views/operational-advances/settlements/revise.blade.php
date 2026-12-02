@extends('layouts.app')

@section('title', 'Revisi item pertanggungjawaban')
@section('breadcrumb', 'Bon operasional / '.$advance->number.' / Revisi item')

@section('content')
    <div class="mx-auto max-w-3xl">
        <a href="{{ route('operational-advances.show', $advance) }}" class="inline-flex min-h-11 items-center text-sm font-medium text-success-text underline">Kembali ke bon</a>
        <h1 class="mt-3 text-3xl font-semibold tracking-tight">Ajukan ulang item</h1>
        <p class="mt-2 text-sm text-slate-600">Versi lama akan dipertahankan dan ditandai superseded. Versi baru menunggu pemeriksaan.</p>
        <div class="mt-5 rounded-xl border border-warning-border-subtle bg-warning-soft p-4 text-sm text-warning-strong">
            <p class="font-semibold">Catatan pemeriksa</p>
            <p class="mt-1 whitespace-pre-line">{{ $item->review_reason }}</p>
        </div>

        <form method="POST" action="{{ route('operational-advances.settlement-items.revisions.store', ['operationalAdvance' => $advance, 'item' => $item]) }}" enctype="multipart/form-data" data-custom-selects data-custom-date-pickers class="mt-5 space-y-4 rounded-2xl border border-border-subtle bg-surface p-5 pb-[calc(9rem+env(safe-area-inset-bottom))] sm:p-6 sm:pb-[calc(9rem+env(safe-area-inset-bottom))] lg:pb-6">
            @csrf
            <x-transaction-date-time-picker id="settlement-revision-date" :value="old('occurred_at', $item->occurred_at?->format('Y-m-d\\TH:i'))" label="Tanggal pengeluaran" :max="now()->format('Y-m-d\\TH:i')" />
            @if($errors->any())
                <div role="alert" class="rounded-xl border border-danger-border-subtle bg-danger-soft p-4 text-sm text-danger-text">
                    <p class="font-semibold">Periksa kembali rincian revisi.</p>
                    <ul class="mt-2 list-inside list-disc space-y-1">@foreach($errors->all() as $message)<li>{{ $message }}</li>@endforeach</ul>
                    <p class="mt-2 text-xs">Bukti file perlu dipilih ulang setelah formulir dikirim kembali.</p>
                </div>
            @endif
            <label class="block text-sm font-medium">Deskripsi
                <textarea name="description" required rows="3" @if($errors->has('description')) aria-invalid="true" aria-describedby="settlement-revision-description-error" @endif class="mt-1 min-h-20 w-full rounded-xl border {{ $errors->has('description') ? 'border-danger focus:border-danger focus:ring-danger' : 'border-slate-300' }} bg-white px-3 py-2.5 text-sm shadow-sm focus:outline-none focus:ring-1 focus:ring-brand-500">{{ old('description', $item->description) }}</textarea>
                @error('description')<span id="settlement-revision-description-error" role="alert" class="mt-1 block text-sm text-danger-text">{{ $message }}</span>@enderror
            </label>
            <div class="grid grid-cols-1 gap-4 sm:grid-cols-2">
                <label class="block text-sm font-medium">Nominal (Rp)<input name="amount" type="text" inputmode="decimal" data-money-input value="{{ old('amount', $item->amount) }}" required @if($errors->has('amount')) aria-invalid="true" aria-describedby="settlement-revision-amount-error" @endif class="mt-1 min-h-11 w-full rounded-xl border {{ $errors->has('amount') ? 'border-danger focus:border-danger focus:ring-danger' : 'border-slate-300' }} bg-white px-3 py-2.5 text-sm shadow-sm focus:outline-none focus:ring-1 focus:ring-brand-500">@error('amount')<span id="settlement-revision-amount-error" role="alert" class="mt-1 block text-sm text-danger-text">{{ $message }}</span>@enderror</label>
                <label class="block text-sm font-medium">Kategori
                    <select name="category_id" required @if($errors->has('category_id')) aria-invalid="true" aria-describedby="settlement-revision-category-error" @endif class="mt-1 min-h-11 w-full rounded-xl border {{ $errors->has('category_id') ? 'border-danger focus:border-danger focus:ring-danger' : 'border-slate-300' }} bg-white px-3 py-2.5 text-sm focus:outline-none focus:ring-1 focus:ring-brand-500"><option value="">Pilih kategori</option>@foreach($categories as $category)<option value="{{ $category->id }}" @selected((string) old('category_id', $item->category_id) === (string) $category->id)>{{ $category->name }}</option>@endforeach</select>
                    @error('category_id')<span id="settlement-revision-category-error" role="alert" class="mt-1 block text-sm text-danger-text">{{ $message }}</span>@enderror
                </label>
                <label class="block text-sm font-medium">Subkategori
                    <select name="subcategory_id" @if($errors->has('subcategory_id')) aria-invalid="true" aria-describedby="settlement-revision-subcategory-error" @endif class="mt-1 min-h-11 w-full rounded-xl border {{ $errors->has('subcategory_id') ? 'border-danger focus:border-danger focus:ring-danger' : 'border-slate-300' }} bg-white px-3 py-2.5 text-sm focus:outline-none focus:ring-1 focus:ring-brand-500"><option value="">Pilih jika tersedia</option>@foreach($categories as $category)@foreach($category->subcategories as $subcategory)<option value="{{ $subcategory->id }}" @selected((string) old('subcategory_id', $item->subcategory_id) === (string) $subcategory->id)>{{ $category->name }} · {{ $subcategory->name }}</option>@endforeach @endforeach</select>
                    @error('subcategory_id')<span id="settlement-revision-subcategory-error" role="alert" class="mt-1 block text-sm text-danger-text">{{ $message }}</span>@enderror
                </label>
                <label class="block text-sm font-medium">Kegiatan (opsional)
                    <select name="activity_id" @if($errors->has('activity_id')) aria-invalid="true" aria-describedby="settlement-revision-activity-error" @endif class="mt-1 min-h-11 w-full rounded-xl border {{ $errors->has('activity_id') ? 'border-danger focus:border-danger focus:ring-danger' : 'border-slate-300' }} bg-white px-3 py-2.5 text-sm focus:outline-none focus:ring-1 focus:ring-brand-500"><option value="">Tanpa kegiatan khusus</option>@foreach($activities as $activity)<option value="{{ $activity->id }}" @selected((string) old('activity_id', $item->activity_id) === (string) $activity->id)>{{ $activity->name }}</option>@endforeach</select>
                    @error('activity_id')<span id="settlement-revision-activity-error" role="alert" class="mt-1 block text-sm text-danger-text">{{ $message }}</span>@enderror
                </label>
            </div>
            <label class="block text-sm font-medium">Bukti baru (JPG, PNG, PDF, HEIC; maks. 10 MB per file)
                @php
                    $attachmentErrors = collect($errors->getMessages())
                        ->filter(fn (array $messages, string $key): bool => str_starts_with($key, 'attachments'))
                        ->flatten()
                        ->all();
                @endphp
                <input type="file" name="attachments[]" multiple required accept=".jpg,.jpeg,.png,.pdf,.heic" @if($attachmentErrors !== []) aria-invalid="true" aria-describedby="settlement-revision-attachments-error" @endif class="mt-1 block min-h-11 w-full rounded-xl border {{ $attachmentErrors !== [] ? 'border-danger focus:border-danger focus:ring-danger' : 'border-slate-300' }} bg-white px-2 py-1.5 text-sm text-slate-700 file:mr-3 file:rounded-lg file:border-0 file:bg-success-soft file:px-3 file:py-2 file:font-medium file:text-success-strong">
                @if($attachmentErrors !== [])<span id="settlement-revision-attachments-error" role="alert" class="mt-1 block space-y-1 text-sm text-danger-text">@foreach($attachmentErrors as $message)<span class="block">{{ $message }}</span>@endforeach</span>@endif
            </label>
            <x-form-action-bar data-settlement-revision-action content-class="mx-auto flex w-full max-w-3xl gap-3 px-4 py-3 sm:px-6 lg:mx-0 lg:px-0 lg:py-0">
                <button class="min-h-11 flex-1 rounded-xl bg-brand-800 px-5 text-sm font-semibold text-white hover:bg-brand-900">Ajukan versi baru</button>
            </x-form-action-bar>
        </form>
    </div>
@endsection
