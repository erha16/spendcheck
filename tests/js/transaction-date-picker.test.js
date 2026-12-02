import assert from 'node:assert/strict';
import test from 'node:test';
import {
    getDatePickerKeyboardTarget,
    handleDatePickerEscape,
    isCalendarDateSelected,
} from '../../resources/js/transaction-date-picker.js';

test('does not present today as selected when an optional date field is empty', () => {
    const selected = { year: 2026, month: 10, day: 30 };

    assert.equal(isCalendarDateSelected({
        preserveEmptyDate: true,
        displayedYear: 2026,
        displayedMonth: 10,
        day: 30,
        selected,
    }), false);
});

test('marks only the selected day when a date field has a value', () => {
    const selected = { year: 2026, month: 10, day: 30 };

    assert.equal(isCalendarDateSelected({
        preserveEmptyDate: false,
        displayedYear: 2026,
        displayedMonth: 10,
        day: 30,
        selected,
    }), true);
    assert.equal(isCalendarDateSelected({
        preserveEmptyDate: false,
        displayedYear: 2026,
        displayedMonth: 10,
        day: 29,
        selected,
    }), false);
});

test('moves focus by day, week, and within the current week', () => {
    const date = { year: 2026, month: 10, day: 30 };

    assert.deepEqual(getDatePickerKeyboardTarget(date, 'ArrowLeft'), { year: 2026, month: 10, day: 29 });
    assert.deepEqual(getDatePickerKeyboardTarget(date, 'ArrowDown'), { year: 2026, month: 11, day: 7 });
    assert.deepEqual(getDatePickerKeyboardTarget(date, 'Home'), { year: 2026, month: 10, day: 29 });
    assert.deepEqual(getDatePickerKeyboardTarget(date, 'End'), { year: 2026, month: 11, day: 5 });
});

test('moves between months and years while keeping the day valid', () => {
    const date = { year: 2026, month: 0, day: 31 };

    assert.deepEqual(getDatePickerKeyboardTarget(date, 'PageDown'), { year: 2026, month: 1, day: 28 });
    assert.deepEqual(getDatePickerKeyboardTarget(date, 'PageUp', true), { year: 2025, month: 0, day: 31 });
    assert.equal(getDatePickerKeyboardTarget(date, 'Enter'), null);
});

test('consumes Escape within the date picker and returns focus locally', () => {
    const calls = [];
    const event = {
        preventDefault: () => calls.push('preventDefault'),
        stopPropagation: () => calls.push('stopPropagation'),
    };

    handleDatePickerEscape(event, (returnFocus) => calls.push(`close:${returnFocus}`));

    assert.deepEqual(calls, ['preventDefault', 'stopPropagation', 'close:true']);
});
