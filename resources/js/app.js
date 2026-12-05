import './viewport-popover.js';
import { initializeTransactionSelects } from './transaction-selects.js';
import { initializeTransactionDatePicker } from './transaction-date-picker.js';
import { initializePasswordFeedback } from './password-feedback.js';
import { formatMoneyField, initializeMoneyInputs, readMoneyValue } from './money-input.js';
import { initializeFinancialReportExport } from './financial-report-export.js';

initializeTransactionSelects();
initializeMoneyInputs();
document.querySelectorAll('[data-custom-selects]').forEach(initializeTransactionSelects);
initializeTransactionDatePicker();
document.addEventListener('spendcheck:initialize-date-pickers', (event) => {
    initializeTransactionDatePicker(event.detail?.root ?? document);
});
initializePasswordFeedback();
initializeFinancialReportExport();
document.addEventListener('spendcheck:initialize-money-inputs', (event) => {
    event.detail?.root?.querySelectorAll('[data-money-input]').forEach(formatMoneyField);
});

document.addEventListener('click', (event) => {
    document.querySelectorAll('details[data-shell-menu][open]').forEach((menu) => {
        if (!menu.contains(event.target)) {
            menu.removeAttribute('open');
        }
    });
});

document.addEventListener('keydown', (event) => {
    if (event.key !== 'Escape') {
        return;
    }

    document.querySelectorAll('details[data-shell-menu][open]').forEach((menu) => {
        menu.removeAttribute('open');
        menu.querySelector('summary')?.focus();
    });
});

document.querySelectorAll('[data-transaction-form]').forEach((form) => {
    const rows = () => [...form.querySelectorAll('[data-item-row]')];
    let nextItemIndex = rows().length;
    const updateTotals = () => {
        const itemTotal = rows().reduce((sum, row) => {
            const quantity = Number(row.querySelector('.item-quantity')?.value ?? 1);
            const price = readMoneyValue(row.querySelector('.item-unit-price')?.value ?? 0);
            const subtotal = quantity * price;
            const subtotalLabel = row.querySelector('[data-subtotal]');
            if (subtotalLabel) {
                subtotalLabel.textContent = new Intl.NumberFormat('id-ID', { style: 'currency', currency: 'IDR', minimumFractionDigits: 0, maximumFractionDigits: 2 }).format(subtotal);
            }

            return sum + subtotal;
        }, 0);
        const directAmount = readMoneyValue(form.querySelector('[name="income_amount"]')?.value ?? 0);
        const isIncomeDirect = form.dataset.type === 'income'
            && form.querySelector('[data-income-mode]')?.value === 'direct';
        const isExpenseQuick = form.dataset.type === 'expense'
            && form.querySelector('[data-expense-mode]')?.value === 'quick';
        const expenseAmount = readMoneyValue(form.querySelector('[data-expense-amount]')?.value ?? 0);
        const total = isIncomeDirect ? directAmount : (isExpenseQuick ? expenseAmount : itemTotal);
        const quickPrice = form.querySelector('[data-quick-price]');
        if (quickPrice && isExpenseQuick) {
            quickPrice.value = Number.isFinite(expenseAmount) ? expenseAmount.toFixed(2) : '';
        }
        const totalLabel = form.querySelector('[data-total]');
        if (totalLabel) {
            totalLabel.textContent = new Intl.NumberFormat('id-ID', { style: 'currency', currency: 'IDR', minimumFractionDigits: 0, maximumFractionDigits: 2 }).format(total);
        }
    };

    const filterSubcategories = (row) => {
        const categoryId = row.querySelector('[data-category]')?.value;
        const select = row.querySelector('[data-subcategory]');
        if (!select) {
            return;
        }
        [...select.options].forEach((option) => {
            if (option.value === '') {
                option.hidden = false;
                return;
            }
            const matches = option.dataset.parent === categoryId;
            option.hidden = !matches;
            option.disabled = !matches;
            if (!matches && option.selected) {
                select.value = '';
            }
        });
    };

    const reindexRows = () => {
        rows().forEach((row, index) => {
            const itemNumber = row.querySelector('[data-item-number]');
            if (itemNumber) itemNumber.textContent = `Sumber ${index + 1}`;
            row.querySelectorAll('[name]').forEach((field) => {
                field.name = field.name.replace(/items\[\d+\]/, `items[${index}]`);
            });
            row.querySelectorAll('[data-item-validation-error]').forEach((message) => {
                const field = message.dataset.itemValidationError;
                const errorId = `transaction-item-${index}-${field}-error`;
                message.id = errorId;
                row.querySelectorAll(`[data-item-validation-field="${field}"]`).forEach((control) => {
                    control.setAttribute('aria-describedby', errorId);
                });
            });
        });
        nextItemIndex = rows().length;
    };

    const setIncomeMode = (mode) => {
        const directSection = form.querySelector('[data-direct-income]');
        const itemSection = form.querySelector('[data-items-section]');
        if (!directSection || !itemSection) {
            return;
        }
        form.querySelector('[data-income-mode]').value = mode;
        const modeToggle = form.querySelector('[data-income-mode-toggle]');
        if (modeToggle) {
            modeToggle.textContent = mode === 'direct' ? 'Rincian item' : 'Satu nilai';
            modeToggle.setAttribute('aria-pressed', mode === 'items' ? 'true' : 'false');
        }
        directSection.classList.toggle('hidden', mode !== 'direct');
        itemSection.classList.toggle('hidden', mode !== 'items');
        directSection.querySelectorAll('input').forEach((input) => { input.disabled = mode !== 'direct'; });
        itemSection.querySelectorAll('input, select, textarea').forEach((input) => { input.disabled = mode !== 'items'; });
        itemSection.querySelectorAll('button').forEach((button) => { button.disabled = mode !== 'items'; });
        updateTotals();
    };

    const setExpenseMode = (mode, confirmed = false) => {
        const quickSection = form.querySelector('[data-expense-quick-section]');
        const itemSection = form.querySelector('[data-expense-item-fields]');
        const modeInput = form.querySelector('[data-expense-mode]');
        if (!quickSection || !itemSection || !modeInput) {
            return;
        }

        const itemRows = rows();
        const first = itemRows[0];
        const descriptionInput = form.querySelector('[data-expense-description]');
        const firstDescription = first?.querySelector('[name$="[description]"]')?.value ?? '';
        const firstQuantity = Number(first?.querySelector('.item-quantity')?.value ?? 1);
        const firstUnit = first?.querySelector('[name$="[unit]"]')?.value ?? 'paket';
        const combinesOrChangesItems = itemRows.length > 1 || firstQuantity !== 1 || firstUnit !== 'paket'
            || (descriptionInput && firstDescription !== descriptionInput.value);
        if (mode === 'quick' && modeInput.value === 'items' && combinesOrChangesItems && ! confirmed
            && ! window.confirm('Mode cepat hanya menyimpan satu item. Lanjutkan dan gabungkan rincian menjadi satu item?')) {
            return;
        }

        const quickPrice = form.querySelector('[data-quick-price]');
        const quickDescription = form.querySelector('[data-quick-description]');
        const quickCategory = form.querySelector('[data-quick-category]');
        const quickSubcategory = form.querySelector('[data-quick-subcategory]');
        const amountInput = form.querySelector('[data-expense-amount]');
        if (mode === 'items' && modeInput.value === 'quick' && first) {
            first.querySelector('[name$="[description]"]')?.setAttribute('value', descriptionInput?.value ?? '');
            const itemDescription = first.querySelector('[name$="[description]"]');
            if (itemDescription) itemDescription.value = descriptionInput?.value ?? '';
            const categorySelect = first.querySelector('[data-category]');
            if (categorySelect) categorySelect.value = quickCategory?.value ?? '';
            const subcategorySelect = first.querySelector('[data-subcategory]');
            if (subcategorySelect) subcategorySelect.value = quickSubcategory?.value ?? '';
            const quantity = first.querySelector('.item-quantity');
            if (quantity) quantity.value = '1';
            const unit = first.querySelector('[name$="[unit]"]');
            if (unit) unit.value = 'paket';
            const price = first.querySelector('.item-unit-price');
            if (price) price.value = amountInput?.value ?? '';
            const activitySelect = form.querySelector('[data-quick-activity-select]');
            const activity = first.querySelector('[name$="[activity_id]"]');
            if (activitySelect) activitySelect.value = activity?.value ?? '';
            const quickActivity = form.querySelector('[data-quick-activity]');
            if (quickActivity) quickActivity.value = activity?.value ?? '';
        }
        if (mode === 'quick' && modeInput.value === 'items' && first) {
            const total = itemRows.reduce((sum, row) => sum + (Number(row.querySelector('.item-quantity')?.value ?? 1) * readMoneyValue(row.querySelector('.item-unit-price')?.value ?? 0)), 0);
            if (amountInput) {
                amountInput.value = total.toFixed(2);
                formatMoneyField(amountInput);
            }
            if (quickPrice) quickPrice.value = String(total.toFixed(2));
            if (quickDescription) quickDescription.value = first.querySelector('[name$="[description]"]')?.value ?? '';
            if (quickCategory) quickCategory.value = first.querySelector('[data-category]')?.value ?? '';
            if (quickSubcategory) quickSubcategory.value = first.querySelector('[data-subcategory]')?.value ?? '';
            const activity = form.querySelector('[data-quick-activity]');
            const activitySelect = form.querySelector('[data-quick-activity-select]');
            const rowActivity = first.querySelector('[name$="[activity_id]"]');
            if (activity) activity.value = rowActivity?.value ?? '';
            if (activitySelect) activitySelect.value = rowActivity?.value ?? '';
            if (descriptionInput && ! descriptionInput.value) descriptionInput.value = quickDescription?.value ?? '';
        }

        modeInput.value = mode;
        quickSection.classList.toggle('hidden', mode !== 'quick');
        itemSection.classList.toggle('hidden', mode !== 'items');
        quickSection.querySelectorAll('input, select, textarea, button[data-open-category-picker], button[data-open-account-picker], button[data-date-picker-toggle], button[data-custom-select-trigger]').forEach((field) => {
            field.disabled = mode !== 'quick';
        });
        itemSection.querySelectorAll('input, select, textarea, button[data-remove-item], button[data-custom-select-trigger]').forEach((field) => {
            field.disabled = mode !== 'items';
        });
        if (mode !== 'quick') {
            document.querySelector('[data-category-popover]')?.removeAttribute('open');
            document.querySelector('[data-account-popover]')?.removeAttribute('open');
            const datePickerPanel = document.querySelector('[data-date-picker-panel]');
            const datePickerToggle = document.querySelector('[data-date-picker-toggle]');
            if (datePickerPanel) datePickerPanel.hidden = true;
            datePickerToggle?.setAttribute('aria-expanded', 'false');
        }
        quickSection.querySelectorAll('[data-quick-field], [data-quick-price], [data-quick-description], [data-quick-category], [data-quick-subcategory]').forEach((field) => {
            field.disabled = mode !== 'quick';
        });
        updateTotals();
    };

    const addRow = () => {
        const firstRow = rows()[0];
        if (!firstRow) {
            return;
        }
        const row = firstRow.cloneNode(true);
        row.querySelectorAll('[data-item-validation-error]').forEach((message) => message.remove());
        row.querySelectorAll('[aria-invalid], [aria-describedby]').forEach((field) => {
            field.removeAttribute('aria-invalid');
            field.removeAttribute('aria-describedby');
        });
        row.querySelectorAll('.border-danger').forEach((field) => {
            field.classList.remove('border-danger');
            field.classList.add(field.matches('[data-open-item-category-picker]') ? 'border-slate-200' : 'border-slate-300');
        });
        const itemNumber = row.querySelector('[data-item-number]');
        if (itemNumber) itemNumber.textContent = `Sumber ${nextItemIndex + 1}`;
        row.querySelectorAll('input').forEach((field) => {
            field.value = field.type === 'hidden' && field.name.endsWith('[quantity]') ? '1' : '';
        });
        row.querySelectorAll('select').forEach((field) => { field.selectedIndex = 0; });
        const categoryButton = row.querySelector('[data-open-item-category-picker]');
        const categoryButtonLabel = categoryButton?.querySelector('span');
        if (categoryButtonLabel) categoryButtonLabel.textContent = 'Pilih kategori';
        const subtotal = row.querySelector('[data-subtotal]');
        if (subtotal) {
            subtotal.textContent = new Intl.NumberFormat('id-ID', { style: 'currency', currency: 'IDR', minimumFractionDigits: 2, maximumFractionDigits: 2 }).format(0);
        }
        row.querySelectorAll('[name]').forEach((field) => {
            field.name = field.name.replace(/items\[\d+\]/, `items[${nextItemIndex}]`);
        });
        nextItemIndex += 1;
        form.querySelector('[data-items-container]').append(row);
        filterSubcategories(row);
        updateTotals();
    };

    form.querySelectorAll('[data-add-item]').forEach((button) => button.addEventListener('click', addRow));
    form.addEventListener('click', (event) => {
        if (event.target.closest('[data-remove-item]')) {
            const row = event.target.closest('[data-item-row]');
            if (rows().length === 1) {
                row.querySelectorAll('input:not([type="hidden"]), select').forEach((field) => { field.value = ''; });
                row.querySelectorAll('input[type="hidden"]').forEach((field) => { field.value = '1'; });
            } else {
                row.remove();
                reindexRows();
            }
            updateTotals();
        }
    });
    form.addEventListener('input', updateTotals);
    form.addEventListener('change', (event) => {
        if (event.target.matches('[data-category]')) {
            filterSubcategories(event.target.closest('[data-item-row]'));
        }
    });

    rows().forEach(filterSubcategories);
    reindexRows();
    if (form.dataset.type === 'income') {
        form.querySelector('[data-income-mode-toggle]')?.addEventListener('click', () => {
            const currentMode = form.querySelector('[data-income-mode]').value;
            setIncomeMode(currentMode === 'direct' ? 'items' : 'direct');
        });
        setIncomeMode(form.querySelector('[data-income-mode]').value);
    }
    if (form.dataset.type === 'expense') {
        form.querySelector('[data-expense-mode-toggle]')?.addEventListener('click', () => {
            const currentMode = form.querySelector('[data-expense-mode]').value;
            setExpenseMode(currentMode === 'quick' ? 'items' : 'quick');
            const toggle = form.querySelector('[data-expense-mode-toggle]');
            if (toggle) toggle.textContent = form.querySelector('[data-expense-mode]').value === 'quick' ? 'Rincian item' : 'Pencatatan cepat';
        });
        form.querySelector('[data-expense-amount]')?.addEventListener('input', () => {
            const description = form.querySelector('[data-expense-description]')?.value ?? '';
            const quickDescription = form.querySelector('[data-quick-description]');
            if (quickDescription) quickDescription.value = description;
            updateTotals();
        });
        form.querySelector('[data-expense-description]')?.addEventListener('input', (event) => {
            const quickDescription = form.querySelector('[data-quick-description]');
            if (quickDescription) quickDescription.value = event.currentTarget.value;
        });
        setExpenseMode(form.querySelector('[data-expense-mode]').value, true);
        form.addEventListener('submit', () => {
            if (form.querySelector('[data-expense-mode]')?.value !== 'quick') return;
            const quickDescription = form.querySelector('[data-quick-description]');
            const descriptionInput = form.querySelector('[data-expense-description]');
            if (quickDescription && descriptionInput) quickDescription.value = descriptionInput.value;
        });
        form.querySelector('[data-quick-activity-select]')?.addEventListener('change', (event) => {
            const activity = form.querySelector('[data-quick-activity]');
            if (activity) activity.value = event.currentTarget.value;
        });
        const initialActivity = form.querySelector('[data-quick-activity]');
        if (initialActivity) initialActivity.value = form.querySelector('[data-quick-activity-select]')?.value ?? '';
    }
    updateTotals();
});

let activeCategoryRow = null;
const openCategoryPicker = (anchor, row = null) => {
    const picker = document.querySelector('[data-category-popover]');
    if (! picker) return;
    if (picker.open && picker.activeViewportAnchor === anchor) {
        picker.open = false;
        return;
    }
    activeCategoryRow = row;
    picker.setViewportPopoverAnchor?.(anchor, anchor);
    picker.open = true;
};

document.querySelector('[data-open-category-picker]')?.addEventListener('click', (event) => {
    openCategoryPicker(event.currentTarget);
});

document.addEventListener('click', (event) => {
    const trigger = event.target.closest('[data-open-account-picker]');
    if (!trigger) {
        return;
    }

    const root = trigger.closest('[data-account-picker]') ?? document;
    const picker = root.querySelector('[data-account-popover]');
    if (picker) {
        if (picker.open && picker.activeViewportAnchor === trigger) {
            picker.open = false;
            return;
        }
        picker.setViewportPopoverAnchor?.(trigger, trigger);
        picker.open = true;
    }
});

const syncSelectedAccount = (select) => {
    const root = select.closest('[data-account-picker]') ?? document;
    const selectedId = select.value;
    root.querySelectorAll('[data-account-option]').forEach((option) => {
        const selected = option.dataset.accountId === selectedId;
        option.setAttribute('aria-pressed', selected ? 'true' : 'false');
        option.classList.toggle('bg-brand-50', selected);
        const label = option.querySelector('[data-account-selected-label]');
        if (label) label.hidden = ! selected;
    });
};

document.querySelectorAll('[data-account-select]').forEach((select) => {
    select.addEventListener('change', () => syncSelectedAccount(select));
    syncSelectedAccount(select);
});

document.addEventListener('click', (event) => {
    const openItemCategory = event.target.closest('[data-open-item-category-picker]');
    if (openItemCategory) {
        openCategoryPicker(openItemCategory, openItemCategory.closest('[data-item-row]'));
        return;
    }
    const openCategory = event.target.closest('[data-category-option]');
    const chooseSubcategory = event.target.closest('[data-subcategory-option]');
    const categoryPopover = document.querySelector('[data-category-popover]');
    const mainPage = document.querySelector('[data-category-page="main"]');
    if (openCategory) {
        if (openCategory.dataset.hasChildren === '1') {
            mainPage?.classList.add('hidden');
            document.querySelectorAll('[data-category-page="children"]').forEach((page) => {
                page.classList.toggle('hidden', page.dataset.parentId !== openCategory.dataset.categoryId);
            });
            return;
        }
        const category = activeCategoryRow?.querySelector('[data-category]') ?? document.querySelector('[data-quick-category]');
        const subcategory = activeCategoryRow?.querySelector('[data-subcategory]') ?? document.querySelector('[data-quick-subcategory]');
        const display = activeCategoryRow?.querySelector('[data-open-item-category-picker]') ?? document.querySelector('[data-open-category-picker]');
        if (category) category.value = openCategory.dataset.categoryId;
        category?.dispatchEvent(new Event('change', { bubbles: true }));
        if (subcategory) subcategory.value = '';
        subcategory?.dispatchEvent(new Event('change', { bubbles: true }));
        const displayLabel = activeCategoryRow ? display?.querySelector('span') : display;
        if (displayLabel) displayLabel.textContent = openCategory.dataset.categoryName;
        if (categoryPopover) categoryPopover.open = false;
        display?.focus();
        activeCategoryRow = null;
    }
    if (chooseSubcategory) {
        const category = activeCategoryRow?.querySelector('[data-category]') ?? document.querySelector('[data-quick-category]');
        const subcategory = activeCategoryRow?.querySelector('[data-subcategory]') ?? document.querySelector('[data-quick-subcategory]');
        const display = activeCategoryRow?.querySelector('[data-open-item-category-picker]') ?? document.querySelector('[data-open-category-picker]');
        if (category) category.value = chooseSubcategory.dataset.categoryId;
        category?.dispatchEvent(new Event('change', { bubbles: true }));
        if (subcategory) subcategory.value = chooseSubcategory.dataset.subcategoryId;
        subcategory?.dispatchEvent(new Event('change', { bubbles: true }));
        const displayLabel = activeCategoryRow ? display?.querySelector('span') : display;
        if (displayLabel) displayLabel.textContent = `${chooseSubcategory.dataset.categoryName} / ${chooseSubcategory.dataset.subcategoryName}`;
        if (categoryPopover) categoryPopover.open = false;
        display?.focus();
        activeCategoryRow = null;
    }
    const chooseAccount = event.target.closest('[data-account-option]');
    if (chooseAccount) {
        const root = chooseAccount.closest('[data-account-picker]') ?? document;
        const select = root.querySelector('[data-account-select]');
        const trigger = root.querySelector('[data-open-account-picker]');
        const accountPopover = root.querySelector('[data-account-popover]');
        if (select) select.value = chooseAccount.dataset.accountId;
        const triggerLabel = trigger?.querySelector('[data-account-trigger-label]');
        if (triggerLabel) triggerLabel.textContent = chooseAccount.dataset.accountName;
        trigger?.focus();
        if (accountPopover) accountPopover.open = false;
        select?.dispatchEvent(new Event('change', { bubbles: true }));
    }
    if (event.target.closest('[data-category-back]')) {
        mainPage?.classList.remove('hidden');
        document.querySelectorAll('[data-category-page="children"]').forEach((page) => page.classList.add('hidden'));
    }
});

document.querySelector('[data-category-search]')?.addEventListener('input', (event) => {
    const query = event.currentTarget.value.trim().toLocaleLowerCase('id');
    const mainPage = document.querySelector('[data-category-page="main"]');
    if (! mainPage) return;
    mainPage.classList.remove('hidden');
    document.querySelectorAll('[data-category-page="children"]').forEach((page) => page.classList.add('hidden'));
    mainPage.querySelectorAll('[data-category-option]').forEach((option) => {
        option.hidden = query !== '' && ! `${option.textContent} ${option.dataset.searchTerms ?? ''}`.toLocaleLowerCase('id').includes(query);
    });
});

document.querySelectorAll('[data-transaction-form]').forEach((form) => {
    let dirty = false;
    form.addEventListener('input', (event) => { if (! event.target.matches('[data-category-search]')) dirty = true; });
    form.addEventListener('change', () => { dirty = true; });
    form.addEventListener('click', (event) => {
        if (event.target.closest('[data-expense-mode-toggle], [data-add-item], [data-remove-item]')) dirty = true;
    });
    form.addEventListener('invalid', (event) => {
        const disclosure = event.target.closest('details');
        if (disclosure) disclosure.open = true;
    }, true);
    form.addEventListener('submit', () => { dirty = false; });
    window.addEventListener('beforeunload', (event) => {
        if (! dirty) return;
        event.preventDefault();
        event.returnValue = '';
    });
});

document.querySelectorAll('[data-file-input]').forEach((input) => {
    const renderFiles = () => {
        const list = input.closest('section')?.querySelector('[data-file-list]');
        if (!list) {
            return;
        }

        list.replaceChildren();
        const files = [...(input.files ?? [])];
        if (files.length === 0) {
            return;
        }

        const summary = document.createElement('p');
        summary.className = 'font-medium';
        summary.textContent = `${files.length} berkas dipilih`;
        const names = document.createElement('ul');
        names.className = 'mt-2 grid gap-2 sm:grid-cols-2';
        files.forEach((file, index) => {
            const item = document.createElement('li');
            item.className = 'flex min-w-0 items-center gap-3 rounded-xl bg-slate-50 p-2';
            if (file.type.startsWith('image/')) {
                const preview = document.createElement('img');
                preview.src = URL.createObjectURL(file);
                preview.alt = `Pratinjau ${file.name}`;
                preview.className = 'size-12 shrink-0 rounded-lg object-cover';
                item.append(preview);
            }
            const name = document.createElement('span');
            name.className = 'min-w-0 flex-1 truncate';
            name.textContent = `${file.name} · ${Math.max(1, Math.round(file.size / 1024))} KB`;
            const remove = document.createElement('button');
            remove.type = 'button';
            remove.className = 'rounded-lg px-2 py-1 text-xs font-semibold text-red-700 hover:bg-white';
            remove.textContent = 'Hapus';
            remove.setAttribute('aria-label', `Hapus ${file.name}`);
            remove.addEventListener('click', () => {
                const transfer = new DataTransfer();
                files.forEach((selected, selectedIndex) => { if (selectedIndex !== index) transfer.items.add(selected); });
                input.files = transfer.files;
                renderFiles();
            });
            item.append(name, remove);
            names.append(item);
        });
        list.append(summary, names);
    };
    input.addEventListener('change', renderFiles);
});
