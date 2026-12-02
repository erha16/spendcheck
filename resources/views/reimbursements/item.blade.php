@php
    $dateKey = "items.$index.occurred_at";
    $amountKey = "items.$index.amount";
    $descriptionKey = "items.$index.description";
    $categoryKey = "items.$index.category_id";
    $subcategoryKey = "items.$index.subcategory_id";
    $activityKey = "items.$index.activity_id";
    $attachmentKey = "items.$index.attachments";
    $item = is_array($item) ? $item : [];
    $attachmentErrors = collect($errors->getMessages())->filter(fn (array $messages, string $key): bool => str_starts_with($key, $attachmentKey))->flatten()->all();
    $descriptionValue = old($descriptionKey, $item['description'] ?? '');
    $amountValue = old($amountKey, $item['amount'] ?? '');
    $categoryValue = old($categoryKey, $item['category_id'] ?? '');
    $selectedCategory = $categories->firstWhere('id', $categoryValue);
    $selectedSubcategories = $selectedCategory?->subcategories ?? collect();
    $hasSubcategories = $selectedSubcategories->isNotEmpty();
    $dateValue = old($dateKey, $item['occurred_at'] ?? now()->subDay()->format('Y-m-d\\TH:i'));
    $summaryMeta = collect([
        filled($dateValue) ? \Carbon\CarbonImmutable::parse($dateValue)->locale('id')->translatedFormat('d M Y') : null,
        $selectedCategory?->name,
    ])->filter()->implode(' · ');
@endphp
<details data-reimbursement-item class="group rounded-2xl border border-border-subtle bg-surface" @if((int) $number === 1 || $errors->has($dateKey) || $errors->has($amountKey) || $errors->has($descriptionKey) || $errors->has($categoryKey) || $errors->has($subcategoryKey) || $errors->has($activityKey) || $attachmentErrors !== []) open @endif>
    <summary class="flex min-h-[4.5rem] cursor-pointer list-none items-center justify-between gap-3 px-4 py-3 [&::-webkit-details-marker]:hidden sm:px-5">
        <span class="min-w-0"><span data-item-title class="block truncate text-sm font-semibold text-slate-900">{{ filled($descriptionValue) ? $descriptionValue : 'Belanja '.$number }}</span><span data-item-meta class="mt-1 block truncate text-xs text-slate-500">{{ $summaryMeta ?: 'Tanggal dan kategori belum diisi' }}</span></span>
        <span class="flex shrink-0 items-center gap-2"><span data-item-amount class="text-right text-sm font-semibold tabular-nums text-slate-800">{{ filled($amountValue) ? 'Rp '.number_format((float) str_replace(',', '.', (string) $amountValue), 0, ',', '.') : 'Belum diisi' }}</span><x-app-icon name="chevron" class="size-4 text-slate-500 transition-transform group-open:rotate-180" /></span>
    </summary>
    <fieldset class="grid grid-cols-1 gap-3 border-t border-border-subtle p-4 sm:grid-cols-2 sm:gap-4 sm:p-5">
        <legend class="sr-only">Belanja {{ $number }}</legend>
        <input type="hidden" data-item-number value="{{ $number }}">
        @unless((int) $number === 1)<button type="button" data-remove-reimbursement-item class="min-h-9 justify-self-end text-xs font-medium text-danger-text underline sm:col-span-2">Hapus belanja</button>@endunless
        <x-transaction-date-time-picker id="reimbursement-date-{{ $index }}" name="items[{{ $index }}][occurred_at]" :value="$dateValue" label="Tanggal belanja" :max="$maxOccurredAt" />
        <label class="block text-sm font-medium">Jumlah (Rp)
            <input name="items[{{ $index }}][amount]" type="text" inputmode="decimal" data-money-input data-summary-amount value="{{ $amountValue }}" required class="mt-1 min-h-11 w-full rounded-xl border {{ $errors->has($amountKey) ? 'border-danger' : 'border-slate-300' }} bg-white px-3 py-2.5 text-sm shadow-sm focus:border-brand-500 focus:outline-none focus:ring-1 focus:ring-brand-500">
            @error($amountKey)<span role="alert" class="mt-1 block text-sm text-danger-text">{{ $message }}</span>@enderror
        </label>
        <label class="block text-sm font-medium sm:col-span-2">Nama belanja
            <input name="items[{{ $index }}][description]" data-summary-description required maxlength="1000" value="{{ $descriptionValue }}" placeholder="Contoh: BBM, parkir, atau makan" class="mt-1 min-h-11 w-full rounded-xl border {{ $errors->has($descriptionKey) ? 'border-danger' : 'border-slate-300' }} bg-white px-3 py-2.5 text-sm shadow-sm focus:border-brand-500 focus:outline-none focus:ring-1 focus:ring-brand-500">
            @error($descriptionKey)<span role="alert" class="mt-1 block text-sm text-danger-text">{{ $message }}</span>@enderror
        </label>
        <label class="block text-sm font-medium">Kategori
            <select name="items[{{ $index }}][category_id]" data-category data-summary-category required class="mt-1 min-h-11 w-full rounded-xl border {{ $errors->has($categoryKey) ? 'border-danger' : 'border-slate-300' }} bg-white px-3 py-2.5 text-sm focus:border-brand-500 focus:outline-none focus:ring-1 focus:ring-brand-500"><option value="">Pilih kategori</option>@foreach($categories as $category)<option value="{{ $category->id }}" @selected((string) $categoryValue === (string) $category->id)>{{ $category->name }}</option>@endforeach</select>
            @error($categoryKey)<span role="alert" class="mt-1 block text-sm text-danger-text">{{ $message }}</span>@enderror
        </label>
        <label data-subcategory-field @unless($hasSubcategories) hidden @endunless class="block text-sm font-medium">Subkategori
            <select name="items[{{ $index }}][subcategory_id]" data-subcategory @required($hasSubcategories) class="mt-1 min-h-11 w-full rounded-xl border {{ $errors->has($subcategoryKey) ? 'border-danger' : 'border-slate-300' }} bg-white px-3 py-2.5 text-sm focus:border-brand-500 focus:outline-none focus:ring-1 focus:ring-brand-500"><option value="">Pilih subkategori</option>@foreach($categories as $category)@foreach($category->subcategories as $subcategory)<option value="{{ $subcategory->id }}" data-category-id="{{ $category->id }}" @selected((string) old($subcategoryKey, $item['subcategory_id'] ?? '') === (string) $subcategory->id)>{{ $subcategory->name }}</option>@endforeach @endforeach</select>
            @error($subcategoryKey)<span role="alert" class="mt-1 block text-sm text-danger-text">{{ $message }}</span>@enderror
        </label>
        <label class="block text-sm font-medium sm:col-span-2">Bukti belanja
            <input name="items[{{ $index }}][attachments][]" type="file" accept=".jpg,.jpeg,.png,.pdf,.heic" multiple required class="mt-1 min-h-11 w-full rounded-xl border {{ $attachmentErrors !== [] ? 'border-danger' : 'border-slate-300' }} bg-white px-2 py-2 text-sm file:mr-3 file:min-h-8 file:rounded-lg file:border-0 file:bg-success-soft file:px-3 file:font-medium file:text-success-text">
            @foreach($attachmentErrors as $message)<span role="alert" class="mt-1 block text-sm text-danger-text">{{ $message }}</span>@endforeach
            <span class="mt-1 block text-xs font-normal text-slate-500">JPG, PNG, PDF, atau HEIC · maksimal 10 MB per file</span>
        </label>
        <details class="sm:col-span-2"><summary class="min-h-10 cursor-pointer py-2 text-sm font-medium text-brand-800">Tambahan opsional</summary><div class="grid grid-cols-1 gap-3 pt-1 sm:grid-cols-2">
            <label class="block text-sm font-medium">Kegiatan
                <select name="items[{{ $index }}][activity_id]" class="mt-1 min-h-11 w-full rounded-xl border border-slate-300 bg-white px-3 py-2.5 text-sm focus:border-brand-500 focus:outline-none focus:ring-1 focus:ring-brand-500"><option value="">Tanpa kegiatan khusus</option>@foreach($activities as $activity)<option value="{{ $activity->id }}" @selected((string) old($activityKey, $item['activity_id'] ?? '') === (string) $activity->id)>{{ $activity->name }}</option>@endforeach</select>
            </label>
            <label class="block text-sm font-medium">Vendor (opsional)
                <select name="items[{{ $index }}][vendor_id]" class="mt-1 min-h-11 w-full rounded-xl border border-slate-300 bg-white px-3 py-2.5 text-sm focus:border-brand-500 focus:outline-none focus:ring-1 focus:ring-brand-500"><option value="">Tanpa vendor</option>@foreach($vendors as $vendor)<option value="{{ $vendor->id }}" @selected((string) old("items.$index.vendor_id", $item['vendor_id'] ?? '') === (string) $vendor->id)>{{ $vendor->name }}</option>@endforeach</select>
            </label>
        </div></details>
    </fieldset>
</details>
