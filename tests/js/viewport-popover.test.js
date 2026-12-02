import assert from 'node:assert/strict';
import test from 'node:test';
import {
    isTopViewportPopover,
    pushViewportPopover,
    removeViewportPopover,
} from '../../resources/js/viewport-popover.js';

test('tracks the most recently opened viewport popover as the active overlay', () => {
    const stack = [];
    const filter = {};
    const datePicker = {};

    pushViewportPopover(stack, filter);
    pushViewportPopover(stack, datePicker);

    assert.equal(isTopViewportPopover(stack, datePicker), true);
    assert.equal(isTopViewportPopover(stack, filter), false);
});

test('reopening a viewport popover moves it to the top of the active overlay stack', () => {
    const stack = [];
    const filter = {};
    const datePicker = {};

    pushViewportPopover(stack, filter);
    pushViewportPopover(stack, datePicker);
    pushViewportPopover(stack, filter);

    assert.deepEqual(stack, [datePicker, filter]);
    assert.equal(isTopViewportPopover(stack, filter), true);
});

test('removing a closed nested overlay restores its parent as active', () => {
    const stack = [];
    const filter = {};
    const datePicker = {};

    pushViewportPopover(stack, filter);
    pushViewportPopover(stack, datePicker);
    removeViewportPopover(stack, datePicker);

    assert.deepEqual(stack, [filter]);
    assert.equal(isTopViewportPopover(stack, filter), true);
});
