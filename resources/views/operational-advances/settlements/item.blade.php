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
    $dateValue = is_scalar($dateValue) ? (string) $dateValue : '';
    $dateSummary = null;
    if (filled($dateValue)) {
        try {
            $dateSummary = \Carbon\CarbonImmutable::parse($dateValue)->locale('id')->translatedFormat('d M Y');
        } catch (\Exception) {
            $dateSummary = null;
        }
    }
    $summaryMeta = collect([
        $dateSummary,
        $selectedCategory?->name,
    ])->filter()->implode(' · ');
    $hasItemErrors = $errors->has($dateKey) || $errors->has($amountKey) || $errors->has($descriptionKey)
        || $errors->has($categoryKey) || $errors->has($subcategoryKey) || $errors->has($activityKey) || $attachmentErrors !== [];
    $attachmentErrorId = 'settlement-item-'.$index.'-attachments-error';
@endphp
<details data-settlement-item class="group rounded-2xl border border-border-subtle bg-surface" @if((int) $number === 1 || $hasItemErrors) open @endif>
    <summary class="flex min-h-[4.5rem] cursor-pointer list-none items-center justify-between gap-3 px-4 py-3 [&::-webkit-details-marker]:hidden sm:px-5">
        <span class="min-w-0"><span data-item-title class="block truncate text-sm font-semibold text-slate-900">{{ filled($descriptionValue) ? $descriptionValue : 'Belanja '.$number }}</span><span data-item-meta class="mt-1 block truncate text-xs text-slate-500">{{ $summaryMeta ?: 'Tanggal dan kategori belum diisi' }}</span></span>
        <span class="flex shrink-0 items-center gap-2"><span data-item-amount class="text-right text-sm font-semibold tabular-nums text-slate-800">{{ filled($amountValue) ? 'Rp '.number_format((float) str_replace(',', '.', (string) $amountValue), 0, ',', '.') : 'Belum diisi' }}</span><x-app-icon name="chevron" class="size-4 text-slate-500 transition-transform group-open:rotate-180" /></span>
    </summary>
    <fieldset class="grid grid-cols-1 gap-3 border-t border-border-subtle p-4 sm:grid-cols-2 sm:gap-4 sm:p-5">
        <legend class="sr-only">Belanja {{ $number }}</legend>
        <input type="hidden" data-item-number value="{{ $number }}">
        @unless((int) $number === 1)<button type="button" data-remove-settlement-item class="min-h-9 justify-self-end text-xs font-medium text-danger-text underline sm:col-span-2">Hapus belanja</button>@endunless
        <x-transaction-date-time-picker id="settlement-item-date-{{ $index }}" name="items[{{ $index }}][occurred_at]" :value="$dateValue" :error-key="$dateKey" label="Tanggal belanja" :max="$maxOccurredAt" />
        <label class="block text-sm font-medium">Jumlah (Rp)
            <input name="items[{{ $index }}][amount]" type="text" inputmode="decimal" data-money-input data-summary-amount value="{{ $amountValue }}" required @if($errors->has($amountKey)) aria-invalid="true" aria-describedby="settlement-item-{{ $index }}-amount-error" @endif class="mt-1 min-h-11 w-full rounded-xl border {{ $errors->has($amountKey) ? 'border-danger' : 'border-slate-300' }} bg-white px-3 py-2.5 text-sm shadow-sm focus:border-brand-500 focus:outline-none focus:ring-1 focus:ring-brand-500">
            @error($amountKey)<span id="settlement-item-{{ $index }}-amount-error" role="alert" class="mt-1 block text-sm text-danger-text">{{ $message }}</span>@enderror
        </label>
        <label class="block text-sm font-medium sm:col-span-2">Nama belanja
            <input name="items[{{ $index }}][description]" data-summary-description required maxlength="1000" value="{{ $descriptionValue }}" placeholder="Contoh: BBM, parkir, atau makan" @if($errors->has($descriptionKey)) aria-invalid="true" aria-describedby="settlement-item-{{ $index }}-description-error" @endif class="mt-1 min-h-11 w-full rounded-xl border {{ $errors->has($descriptionKey) ? 'border-danger' : 'border-slate-300' }} bg-white px-3 py-2.5 text-sm shadow-sm focus:border-brand-500 focus:outline-none focus:ring-1 focus:ring-brand-500">
            @error($descriptionKey)<span id="settlement-item-{{ $index }}-description-error" role="alert" class="mt-1 block text-sm text-danger-text">{{ $message }}</span>@enderror
        </label>
        <label class="block text-sm font-medium">Kategori
            <select name="items[{{ $index }}][category_id]" data-category data-summary-category required @if($errors->has($categoryKey)) aria-invalid="true" aria-describedby="settlement-item-{{ $index }}-category-error" @endif class="mt-1 min-h-11 w-full rounded-xl border {{ $errors->has($categoryKey) ? 'border-danger' : 'border-slate-300' }} bg-white px-3 py-2.5 text-sm focus:border-brand-500 focus:outline-none focus:ring-1 focus:ring-brand-500"><option value="">Pilih kategori</option>@foreach($categories as $category)<option value="{{ $category->id }}" @selected((string) $categoryValue === (string) $category->id)>{{ $category->name }}</option>@endforeach</select>
            @error($categoryKey)<span id="settlement-item-{{ $index }}-category-error" role="alert" class="mt-1 block text-sm text-danger-text">{{ $message }}</span>@enderror
        </label>
        <label data-subcategory-field @unless($hasSubcategories) hidden @endunless class="block text-sm font-medium">Subkategori
            <select name="items[{{ $index }}][subcategory_id]" data-subcategory @required($hasSubcategories) @if($errors->has($subcategoryKey)) aria-invalid="true" aria-describedby="settlement-item-{{ $index }}-subcategory-error" @endif class="mt-1 min-h-11 w-full rounded-xl border {{ $errors->has($subcategoryKey) ? 'border-danger' : 'border-slate-300' }} bg-white px-3 py-2.5 text-sm focus:border-brand-500 focus:outline-none focus:ring-1 focus:ring-brand-500"><option value="">Pilih subkategori</option>@foreach($categories as $category)@foreach($category->subcategories as $subcategory)<option value="{{ $subcategory->id }}" data-category-id="{{ $category->id }}" @selected((string) old($subcategoryKey, $item['subcategory_id'] ?? '') === (string) $subcategory->id)>{{ $subcategory->name }}</option>@endforeach @endforeach</select>
            @error($subcategoryKey)<span id="settlement-item-{{ $index }}-subcategory-error" role="alert" class="mt-1 block text-sm text-danger-text">{{ $message }}</span>@enderror
        </label>
        <label class="block text-sm font-medium sm:col-span-2">Bukti belanja
            <input type="file" name="items[{{ $index }}][attachments][]" multiple required accept=".jpg,.jpeg,.png,.pdf,.heic" @if($attachmentErrors !== []) aria-invalid="true" aria-describedby="{{ $attachmentErrorId }}" @endif class="mt-1 min-h-11 w-full rounded-xl border {{ $attachmentErrors !== [] ? 'border-danger' : 'border-slate-300' }} bg-white px-2 py-2 text-sm file:mr-3 file:min-h-8 file:rounded-lg file:border-0 file:bg-success-soft file:px-3 file:font-medium file:text-success-text">
            @if($attachmentErrors !== [])<span id="{{ $attachmentErrorId }}" role="alert" class="mt-1 block space-y-1 text-sm text-danger-text">@foreach($attachmentErrors as $message)<span class="block">{{ $message }}</span>@endforeach</span>@endif
            <span class="mt-1 block text-xs font-normal text-slate-500">JPG, PNG, PDF, atau HEIC · maksimal 10 MB per file</span>
        </label>
        <details class="sm:col-span-2" @if($errors->has($activityKey) || ! empty($item['activity_id'])) open @endif>
            <summary class="min-h-10 cursor-pointer py-2 text-sm font-medium text-brand-800">Tambahan opsional</summary>
            <label class="block text-sm font-medium">Kegiatan
                <select name="items[{{ $index }}][activity_id]" @if($errors->has($activityKey)) aria-invalid="true" aria-describedby="settlement-item-{{ $index }}-activity-error" @endif class="mt-1 min-h-11 w-full rounded-xl border {{ $errors->has($activityKey) ? 'border-danger' : 'border-slate-300' }} bg-white px-3 py-2.5 text-sm focus:border-brand-500 focus:outline-none focus:ring-1 focus:ring-brand-500"><option value="">Tanpa kegiatan khusus</option>@foreach($activities as $activity)<option value="{{ $activity->id }}" @selected((string) old($activityKey, $item['activity_id'] ?? '') === (string) $activity->id)>{{ $activity->name }}</option>@endforeach</select>
                @error($activityKey)<span id="settlement-item-{{ $index }}-activity-error" role="alert" class="mt-1 block text-sm text-danger-text">{{ $message }}</span>@enderror
            </label>
        </details>
    </fieldset>
</details>
