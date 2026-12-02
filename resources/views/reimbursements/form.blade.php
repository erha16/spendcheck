@php
    $items = old('items');
    if (! is_array($items) || $items === []) {
        $items = $claim?->latestSubmission?->items?->map(fn ($item) => [
            'occurred_at' => $item->occurred_at->format('Y-m-d\\TH:i'),
            'description' => $item->description,
            'amount' => (string) $item->amount,
            'category_id' => $item->category_id,
            'subcategory_id' => $item->subcategory_id,
            'activity_id' => $item->activity_id,
            'vendor_id' => $item->vendor_id,
        ])->all() ?? [['occurred_at' => now()->subDay()->format('Y-m-d\\TH:i')]];
    }
    $items = $items ?: [['occurred_at' => now()->subDay()->format('Y-m-d\\TH:i')]];
    $maxOccurredAt = now()->format('Y-m-d\\TH:i');
@endphp

<form method="POST" action="{{ $claim ? route('reimbursements.submissions.store', $claim) : route('reimbursements.store') }}" enctype="multipart/form-data" data-custom-selects data-custom-date-pickers class="mt-5 space-y-4 pb-[calc(9rem+env(safe-area-inset-bottom))] lg:pb-0">
    @csrf
    <input type="hidden" name="submission_key" value="{{ old('submission_key', $submissionKey) }}">
    @if($errors->any())
        <div role="alert" class="rounded-xl border border-danger-border-subtle bg-danger-soft p-4 text-sm text-danger-text">
            <p class="font-semibold">Periksa kembali data reimburse.</p>
            <ul class="mt-2 list-inside list-disc space-y-1">@foreach($errors->all() as $message)<li>{{ $message }}</li>@endforeach</ul>
            <p class="mt-2 text-xs">Bukti perlu dipilih ulang setelah formulir dikirim kembali.</p>
        </div>
    @endif
    <div id="reimbursement-items" class="space-y-2">
        @foreach($items as $index => $item)
            @include('reimbursements.item', ['index' => $index, 'item' => $item, 'number' => $loop->iteration])
        @endforeach
    </div>
    <template id="reimbursement-item-template">@include('reimbursements.item', ['index' => '__INDEX__', 'item' => [], 'number' => '__NUMBER__'])</template>
    <div class="flex flex-col-reverse gap-2 border-t border-border-subtle pt-4 sm:flex-row sm:items-center sm:justify-between">
        <button type="button" data-add-reimbursement-item class="min-h-11 rounded-xl border border-border-control bg-surface px-4 text-sm font-semibold text-text-secondary hover:bg-surface-sunken">+ Tambah belanja</button>
        <button type="submit" class="app-quick-action justify-center">{{ $claim ? 'Kirim perbaikan' : 'Kirim pengajuan' }}</button>
    </div>
</form>

@push('scripts')
<script>
    (() => {
        const list = document.getElementById('reimbursement-items');
        const template = document.getElementById('reimbursement-item-template');
        if (!list || !template) return;
        const currentIndices = [...list.querySelectorAll('[data-reimbursement-item] [name]')]
            .map((field) => Number(/items\[(\d+)\]/.exec(field.name)?.[1] ?? -1));
        let nextIndex = Math.max(-1, ...currentIndices) + 1;
        const itemRows = () => [...list.querySelectorAll('[data-reimbursement-item]')];
        const updateSummary = (item, index) => {
            const description = item.querySelector('[data-summary-description]')?.value.trim();
            const amount = item.querySelector('[data-summary-amount]')?.value.trim();
            const date = item.querySelector('[data-transaction-datetime]')?.value;
            const category = item.querySelector('[data-summary-category]');
            const subcategory = item.querySelector('[data-subcategory]');
            const meta = [
                date ? new Intl.DateTimeFormat('id-ID', { day: 'numeric', month: 'short', year: 'numeric' }).format(new Date(date)) : null,
                category?.selectedOptions[0]?.value ? category.selectedOptions[0].textContent.trim() : null,
                subcategory?.selectedOptions[0]?.value ? subcategory.selectedOptions[0].textContent.trim() : null,
            ].filter(Boolean);
            item.querySelector('[data-item-title]').textContent = description || `Belanja ${index + 1}`;
            item.querySelector('[data-item-meta]').textContent = meta.join(' · ') || 'Tanggal dan kategori belum diisi';
            item.querySelector('[data-item-amount]').textContent = amount ? `Rp ${amount}` : 'Belum diisi';
        };
        const filterSubcategories = (item) => {
            const category = item.querySelector('[data-category]');
            const select = item.querySelector('[data-subcategory]');
            const field = item.querySelector('[data-subcategory-field]');
            if (!category || !select || !field) return;
            const matchingOptions = [...select.options].filter((option) => option.value && option.dataset.categoryId === category.value);
            select.required = matchingOptions.length > 0;
            field.hidden = matchingOptions.length === 0;
            [...select.options].forEach((option) => {
                if (!option.value) return;
                const matches = option.dataset.categoryId === category.value;
                option.hidden = !matches;
                option.disabled = !matches;
                if (!matches && option.selected) select.value = '';
            });
        };
        const connectItem = (item, index) => {
            item.addEventListener('input', () => updateSummary(item, itemRows().indexOf(item)));
            item.addEventListener('change', () => {
                filterSubcategories(item);
                updateSummary(item, itemRows().indexOf(item));
            });
            item.addEventListener('toggle', () => {
                if (item.open) itemRows().filter((other) => other !== item).forEach((other) => other.removeAttribute('open'));
            });
            filterSubcategories(item);
            updateSummary(item, index);
        };
        const renumber = () => itemRows().forEach((item, index, rows) => {
            item.querySelector('[data-item-number]').value = String(index + 1);
            item.querySelectorAll('[name]').forEach((field) => {
                field.name = field.name.replace(/items\[[^\]]+\]/, `items[${index}]`);
            });
            item.querySelector('[data-remove-reimbursement-item]')?.toggleAttribute('hidden', rows.length === 1);
            updateSummary(item, index);
        });
        itemRows().forEach(connectItem);
        list.addEventListener('click', (event) => {
            const remove = event.target.closest('[data-remove-reimbursement-item]');
            if (remove) {
                event.preventDefault();
                event.stopPropagation();
                const rows = itemRows();
                const removedIndex = rows.indexOf(remove.closest('[data-reimbursement-item]'));
                rows[removedIndex]?.remove();
                renumber();
                const remaining = itemRows();
                if (remaining.length) remaining[Math.max(0, removedIndex - 1)]?.setAttribute('open', '');
            }
        });
        document.querySelector('[data-add-reimbursement-item]')?.addEventListener('click', () => {
            const html = template.innerHTML.replaceAll('__INDEX__', String(nextIndex)).replaceAll('__NUMBER__', String(nextIndex + 1));
            list.insertAdjacentHTML('beforeend', html);
            const item = list.lastElementChild;
            item.querySelectorAll('input[type="file"]').forEach((input) => input.value = '');
            itemRows().filter((other) => other !== item).forEach((other) => other.removeAttribute('open'));
            item.setAttribute('open', '');
            connectItem(item, nextIndex);
            document.dispatchEvent(new CustomEvent('spendcheck:initialize-date-pickers', { detail: { root: item } }));
            document.dispatchEvent(new CustomEvent('spendcheck:initialize-money-inputs', { detail: { root: item } }));
            nextIndex++;
            renumber();
            item.querySelector('[data-transaction-date-picker] button')?.focus();
        });
        renumber();
    })();
</script>
@endpush
