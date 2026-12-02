import assert from 'node:assert/strict';
import test from 'node:test';
import { getSelectAccessibleLabel, syncSelectValidationAttributes } from '../../resources/js/transaction-selects.js';

test('uses the explicit accessible label when present', () => {
    const select = {
        getAttribute: () => 'Metode pembayaran',
    };

    assert.equal(getSelectAccessibleLabel(select), 'Metode pembayaran');
});

test('uses the preceding label element without including following helper text', () => {
    const select = {
        getAttribute: () => null,
        previousElementSibling: { textContent: '  Kategori  ' },
    };

    assert.equal(getSelectAccessibleLabel(select), 'Kategori');
});

test('extracts direct label text before the select and ignores trailing error text', () => {
    const select = { getAttribute: () => null };
    const label = {
        childNodes: [
            { nodeType: 3, textContent: '  Status bon ' },
            select,
            { nodeType: 3, textContent: ' Pesan kesalahan ' },
        ],
    };
    select.labels = [label];

    assert.equal(getSelectAccessibleLabel(select), 'Status bon');
});

test('copies validation state and error description to the visible select trigger', () => {
    const attributes = new Map([
        ['aria-invalid', 'true'],
        ['aria-describedby', 'transaction-item-0-activity-error'],
    ]);
    const triggerAttributes = new Map();
    const select = { getAttribute: (name) => attributes.get(name) ?? null };
    const trigger = {
        setAttribute: (name, value) => triggerAttributes.set(name, value),
        removeAttribute: (name) => triggerAttributes.delete(name),
    };

    syncSelectValidationAttributes(select, trigger);

    assert.equal(triggerAttributes.get('aria-invalid'), 'true');
    assert.equal(triggerAttributes.get('aria-describedby'), 'transaction-item-0-activity-error');
});
