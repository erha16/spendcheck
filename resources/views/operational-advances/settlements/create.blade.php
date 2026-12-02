@extends('layouts.app')

@section('title', 'Laporan belanja bon')
@section('breadcrumb', 'Bon operasional / '.$advance->number.' / Laporan belanja')

@section('content')
    @php
        $settlementItems = old('items');
        if (! is_array($settlementItems) || $settlementItems === []) {
            $settlementItems = [['occurred_at' => now()->subDay()->format('Y-m-d\\TH:i')]];
        }
        $maxOccurredAt = now()->format('Y-m-d\\TH:i');
    @endphp

    <div class="mx-auto max-w-3xl">
        <a href="{{ route('operational-advances.show', $advance) }}" class="inline-flex min-h-11 items-center text-sm font-medium text-success-text underline">Kembali ke bon</a>
        <h1 class="mt-2 text-3xl font-semibold tracking-tight">Laporkan penggunaan bon</h1>
        <p class="mt-1 text-sm font-medium text-slate-600">{{ $advance->number }}</p>

        <form method="POST" action="{{ route('operational-advances.settlements.store', $advance) }}" enctype="multipart/form-data" data-custom-selects data-custom-date-pickers class="mt-5 space-y-4 pb-[calc(9rem+env(safe-area-inset-bottom))] lg:pb-0">
            @csrf
            <input type="hidden" name="submission_key" value="{{ old('submission_key', $submissionKey) }}">
            @if($errors->any())
                <div role="alert" class="rounded-xl border border-danger-border-subtle bg-danger-soft p-4 text-sm text-danger-text">
                    <p class="font-semibold">Periksa kembali rincian belanja.</p>
                    <ul class="mt-2 list-inside list-disc space-y-1">@foreach($errors->all() as $message)<li>{{ $message }}</li>@endforeach</ul>
                    <p class="mt-2 text-xs">Bukti perlu dipilih ulang setelah formulir dikirim kembali.</p>
                </div>
            @endif
            <div id="settlement-items" class="space-y-2">
                @foreach($settlementItems as $index => $settlementItem)
                    @include('operational-advances.settlements.item', ['index' => $index, 'item' => $settlementItem, 'number' => $loop->iteration])
                @endforeach
            </div>
            <template id="settlement-item-template">@include('operational-advances.settlements.item', ['index' => '__INDEX__', 'item' => [], 'number' => '__NUMBER__'])</template>
            <div class="flex flex-col-reverse gap-2 border-t border-border-subtle pt-4 sm:flex-row sm:items-center sm:justify-between">
                <button type="button" id="add-settlement-item" class="min-h-11 rounded-xl border border-border-control bg-surface px-4 text-sm font-semibold text-text-secondary hover:bg-surface-sunken">+ Tambah belanja</button>
                <button type="submit" class="app-quick-action justify-center">Kirim laporan</button>
            </div>
        </form>
    </div>

    <script>
        (() => {
            const list = document.getElementById('settlement-items');
            const template = document.getElementById('settlement-item-template');
            if (!list || !template) return;
            const itemRows = () => [...list.querySelectorAll('[data-settlement-item]')];
            const currentIndices = [...list.querySelectorAll('[data-settlement-item] [name]')]
                .map((field) => Number(/items\[(\d+)\]/.exec(field.name)?.[1] ?? -1));
            let nextIndex = Math.max(-1, ...currentIndices) + 1;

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

            const connectItem = (item) => {
                item.addEventListener('input', () => updateSummary(item, itemRows().indexOf(item)));
                item.addEventListener('change', () => {
                    filterSubcategories(item);
                    updateSummary(item, itemRows().indexOf(item));
                });
                item.addEventListener('toggle', () => {
                    if (item.open) itemRows().filter((other) => other !== item).forEach((other) => other.removeAttribute('open'));
                });
                filterSubcategories(item);
            };

            const renumber = () => itemRows().forEach((item, index, rows) => {
                item.querySelector('[data-item-number]').value = String(index + 1);
                item.querySelectorAll('[name]').forEach((field) => {
                    field.name = field.name.replace(/items\[[^\]]+\]/, `items[${index}]`);
                });
                item.querySelector('[data-remove-settlement-item]')?.toggleAttribute('hidden', rows.length === 1);
                updateSummary(item, index);
            });

            itemRows().forEach(connectItem);
            renumber();

            document.getElementById('add-settlement-item')?.addEventListener('click', () => {
                const index = nextIndex++;
                const html = template.innerHTML.replaceAll('__INDEX__', String(index)).replaceAll('__NUMBER__', String(itemRows().length + 1));
                list.insertAdjacentHTML('beforeend', html);
                const item = list.lastElementChild;
                itemRows().filter((other) => other !== item).forEach((other) => other.removeAttribute('open'));
                item.setAttribute('open', '');
                connectItem(item);
                renumber();
                document.dispatchEvent(new CustomEvent('spendcheck:initialize-date-pickers', { detail: { root: item } }));
                document.dispatchEvent(new CustomEvent('spendcheck:initialize-money-inputs', { detail: { root: item } }));
                item.querySelector('[data-transaction-date-picker] button')?.focus();
            });

            list.addEventListener('click', (event) => {
                const remove = event.target.closest('[data-remove-settlement-item]');
                if (!remove) return;
                event.preventDefault();
                event.stopPropagation();
                const rows = itemRows();
                const removedIndex = rows.indexOf(remove.closest('[data-settlement-item]'));
                rows[removedIndex]?.remove();
                renumber();
                const remaining = itemRows();
                if (remaining.length) remaining[Math.max(0, removedIndex - 1)]?.setAttribute('open', '');
            });
        })();
    </script>
@endsection
