import { calculateViewportPopoverPosition } from './viewport-popover.js';

let selectMenuSequence = 0;

export function getSelectAccessibleLabel(select) {
    const explicitLabel = select.getAttribute('aria-label')?.trim();
    if (explicitLabel) {
        return explicitLabel;
    }

    const previousLabel = select.previousElementSibling?.textContent?.trim();
    if (previousLabel) {
        return previousLabel;
    }

    const label = select.labels?.[0];
    const precedingText = [];
    for (const node of label?.childNodes ?? []) {
        if (node === select) {
            break;
        }
        if (node.nodeType === 3) {
            precedingText.push(node.textContent ?? '');
        }
    }

    return precedingText.join(' ').replace(/\s+/g, ' ').trim();
}

export function syncSelectValidationAttributes(select, trigger) {
    ['aria-invalid', 'aria-describedby'].forEach((attribute) => {
        const value = select.getAttribute(attribute);

        if (value) {
            trigger.setAttribute(attribute, value);
        } else {
            trigger.removeAttribute(attribute);
        }
    });
}

function enhanceSelect(select) {
    if (select.dataset.customSelectEnhanced === 'true') {
        return;
    }

    select.dataset.customSelectEnhanced = 'true';
    select.classList.add('sr-only', 'app-form-select-native');
    select.setAttribute('aria-hidden', 'true');
    select.tabIndex = -1;

    const trigger = document.createElement('button');
    trigger.type = 'button';
    trigger.className = select.hasAttribute('data-align-end')
        ? 'app-form-select-trigger app-form-select-trigger-end'
        : 'app-form-select-trigger';
    trigger.dataset.customSelectTrigger = '';
    trigger.disabled = select.disabled;
    trigger.setAttribute('aria-haspopup', 'listbox');
    trigger.setAttribute('aria-expanded', 'false');
    trigger.setAttribute('aria-controls', `transaction-select-menu-${++selectMenuSequence}`);

    const label = getSelectAccessibleLabel(select);
    const value = document.createElement('span');
    value.className = 'app-form-select-value';
    trigger.append(value, document.createElement('span'));
    trigger.lastElementChild.className = 'app-form-select-chevron';
    trigger.lastElementChild.setAttribute('aria-hidden', 'true');

    const menu = document.createElement('div');
    menu.id = trigger.getAttribute('aria-controls');
    menu.className = 'app-form-select-menu';
    menu.setAttribute('role', 'listbox');
    menu.setAttribute('aria-label', label || 'Pilih opsi');
    menu.hidden = true;
    document.body.append(menu);

    const optionButtons = [];
    [...select.options].forEach((option, index) => {
        const item = document.createElement('button');
        item.type = 'button';
        item.className = 'app-form-select-option';
        item.setAttribute('role', 'option');
        item.setAttribute('aria-selected', option.selected ? 'true' : 'false');
        item.tabIndex = -1;
        item.disabled = option.disabled;
        item.textContent = option.textContent.trim();
        item.dataset.optionIndex = String(index);
        item.addEventListener('click', () => {
            if (option.disabled) {
                return;
            }

            select.value = option.value;
            select.dispatchEvent(new Event('input', { bubbles: true }));
            select.dispatchEvent(new Event('change', { bubbles: true }));
            closeMenu(true);
        });
        menu.append(item);
        optionButtons.push(item);
    });

    select.insertAdjacentElement('afterend', trigger);

    const syncValue = () => {
        const selectedOption = select.options[select.selectedIndex];
        value.textContent = selectedOption?.textContent?.trim() || 'Pilih opsi';
        trigger.setAttribute('aria-label', label ? `${label}: ${value.textContent}` : value.textContent);
        syncSelectValidationAttributes(select, trigger);
        optionButtons.forEach((item, index) => {
            const option = select.options[index];
            const selected = option?.selected ?? false;
            item.hidden = option?.hidden ?? false;
            item.disabled = option?.disabled ?? false;
            item.setAttribute('aria-disabled', item.disabled ? 'true' : 'false');
            item.setAttribute('aria-selected', selected ? 'true' : 'false');
        });
        trigger.disabled = select.disabled;
    };

    const positionMenu = () => {
        if (menu.hidden) {
            return;
        }

        const triggerRect = trigger.getBoundingClientRect();
        const visualViewport = window.visualViewport;
        const viewport = {
            width: visualViewport?.width ?? window.innerWidth,
            height: visualViewport?.height ?? window.innerHeight,
        };
        const width = Math.min(triggerRect.width, Math.max(0, viewport.width - 24));
        menu.style.width = `${width}px`;
        const menuRect = menu.getBoundingClientRect();
        const position = calculateViewportPopoverPosition(
            triggerRect,
            menuRect,
            viewport,
            'start',
        );
        menu.style.left = `${position.left}px`;
        menu.style.top = `${position.top}px`;
        menu.style.maxHeight = `${position.maxHeight}px`;
    };

    function closeMenu(returnFocus = false) {
        menu.hidden = true;
        menu.style.removeProperty('left');
        menu.style.removeProperty('top');
        menu.style.removeProperty('width');
        menu.style.removeProperty('max-height');
        trigger.setAttribute('aria-expanded', 'false');
        if (returnFocus) {
            trigger.focus();
        }
    }

    const openMenu = (focusSelected = true) => {
        if (trigger.disabled) {
            return;
        }

        menu.hidden = false;
        trigger.setAttribute('aria-expanded', 'true');
        positionMenu();
        requestAnimationFrame(positionMenu);
        const selected = optionButtons.find((item) => item.getAttribute('aria-selected') === 'true' && ! item.disabled);
        const firstEnabled = optionButtons.find((item) => ! item.disabled);
        (focusSelected ? selected ?? firstEnabled : firstEnabled)?.focus({ preventScroll: true });
    };

    trigger.addEventListener('click', () => {
        if (menu.hidden) {
            openMenu();
        } else {
            closeMenu();
        }
    });

    trigger.addEventListener('keydown', (event) => {
        if (event.key === 'ArrowDown' || event.key === 'ArrowUp') {
            event.preventDefault();
            openMenu();
        }
    });

    menu.addEventListener('keydown', (event) => {
        const enabledOptions = optionButtons.filter((item) => ! item.disabled);
        const activeIndex = enabledOptions.indexOf(document.activeElement);
        let nextIndex = activeIndex;

        if (event.key === 'ArrowDown') {
            nextIndex = Math.min(enabledOptions.length - 1, activeIndex + 1);
        } else if (event.key === 'ArrowUp') {
            nextIndex = Math.max(0, activeIndex - 1);
        } else if (event.key === 'Home') {
            nextIndex = 0;
        } else if (event.key === 'End') {
            nextIndex = enabledOptions.length - 1;
        } else if (event.key === 'Escape') {
            event.preventDefault();
            event.stopPropagation();
            closeMenu(true);
            return;
        } else if (event.key === 'Tab') {
            closeMenu(true);
            return;
        } else {
            return;
        }

        event.preventDefault();
        enabledOptions[nextIndex]?.focus();
    });

    document.addEventListener('pointerdown', (event) => {
        if (! menu.hidden && ! menu.contains(event.target) && event.target !== trigger) {
            closeMenu();
        }
    });
    document.addEventListener('keydown', (event) => {
        if (! menu.hidden && event.key === 'Escape') {
            event.preventDefault();
            closeMenu(true);
        }
    });
    window.addEventListener('resize', positionMenu, { passive: true });
    window.addEventListener('scroll', positionMenu, { capture: true, passive: true });
    window.visualViewport?.addEventListener('resize', positionMenu, { passive: true });
    window.visualViewport?.addEventListener('scroll', positionMenu, { passive: true });

    select.addEventListener('change', syncValue);
    const optionObserver = new MutationObserver(syncValue);
    optionObserver.observe(select, { subtree: true, attributes: true, attributeFilter: ['disabled', 'hidden'] });
    select.addEventListener('invalid', (event) => {
        event.preventDefault();
        trigger.focus();
        trigger.setAttribute('aria-invalid', 'true');
        openMenu();
    });
    select.form?.addEventListener('reset', () => requestAnimationFrame(syncValue));
    syncValue();
}

export function initializeTransactionSelects(form = document.querySelector('[data-transaction-form]')) {
    const enhanceAvailableSelects = () => {
        form?.querySelectorAll('select:not(.sr-only)').forEach(enhanceSelect);
        document.querySelectorAll('[data-popover-panel] select:not(.sr-only)').forEach(enhanceSelect);
    };

    enhanceAvailableSelects();
    if (form) {
        new MutationObserver(enhanceAvailableSelects).observe(form, { childList: true, subtree: true });
    }
}
