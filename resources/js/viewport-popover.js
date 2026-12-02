const VIEWPORT_GUTTER = 12;
const ANCHOR_GAP = 8;
const MOBILE_BREAKPOINT = '(max-width: 639px)';
const scrollLockOwners = new Set();
const openPopoverStack = [];
let previousOverflow = null;
let previousOverscrollBehavior = null;
let previousRootOverflow = null;
let previousBodyPosition = null;
let previousBodyTop = null;
let previousBodyLeft = null;
let previousBodyRight = null;
let previousBodyWidth = null;
let previousBodyPaddingRight = null;
let lockedScrollY = 0;

export function calculateViewportPopoverPosition(triggerRect, panelRect, viewport, alignment = 'end') {
    const availableWidth = Math.max(0, viewport.width - VIEWPORT_GUTTER * 2);
    const width = Math.min(panelRect.width, availableWidth);
    const preferredLeft = alignment === 'start' ? triggerRect.left : triggerRect.right - width;
    const left = Math.min(
        Math.max(preferredLeft, VIEWPORT_GUTTER),
        Math.max(VIEWPORT_GUTTER, viewport.width - VIEWPORT_GUTTER - width),
    );
    const spaceAbove = Math.max(0, triggerRect.top - VIEWPORT_GUTTER - ANCHOR_GAP);
    const spaceBelow = Math.max(0, viewport.height - VIEWPORT_GUTTER - triggerRect.bottom - ANCHOR_GAP);
    const fitsBelow = spaceBelow >= panelRect.height;
    const fitsAbove = spaceAbove >= panelRect.height;
    const placement = fitsBelow || (! fitsAbove && spaceBelow >= spaceAbove) ? 'bottom' : 'top';
    const availableHeight = placement === 'bottom' ? spaceBelow : spaceAbove;
    const maxHeight = Math.min(panelRect.height, availableHeight);
    const top = placement === 'bottom'
        ? triggerRect.bottom + ANCHOR_GAP
        : triggerRect.top - ANCHOR_GAP - maxHeight;

    return {
        left,
        top: Math.max(VIEWPORT_GUTTER, top),
        width,
        maxHeight,
        placement,
    };
}

function isMobile(popover) {
    return window.matchMedia(MOBILE_BREAKPOINT).matches;
}

function mobileOverlayMode(popover) {
    return isMobile(popover) ? popover.dataset.popoverMobile : null;
}

function isDesktopModal(popover) {
    return ! isMobile(popover) && popover.dataset.popoverDesktop === 'modal';
}

function needsScrollLock(popover) {
    const mobileMode = mobileOverlayMode(popover);

    return mobileMode === 'sheet' || mobileMode === 'fullscreen' || isDesktopModal(popover);
}

function setScrollLock(owner, locked) {
    if (! document.body || ! document.documentElement) {
        return;
    }

    if (locked) {
        if (scrollLockOwners.has(owner)) {
            return;
        }

        if (scrollLockOwners.size === 0) {
            previousOverflow = document.body.style.overflow;
            previousOverscrollBehavior = document.body.style.overscrollBehavior;
            previousRootOverflow = document.documentElement.style.overflow;
            previousBodyPosition = document.body.style.position;
            previousBodyTop = document.body.style.top;
            previousBodyLeft = document.body.style.left;
            previousBodyRight = document.body.style.right;
            previousBodyWidth = document.body.style.width;
            previousBodyPaddingRight = document.body.style.paddingRight;
            lockedScrollY = window.scrollY;
            const scrollbarWidth = Math.max(0, window.innerWidth - document.documentElement.clientWidth);
            document.body.style.overflow = 'hidden';
            document.body.style.overscrollBehavior = 'none';
            document.body.style.position = 'fixed';
            document.body.style.top = `-${lockedScrollY}px`;
            document.body.style.left = '0';
            document.body.style.right = '0';
            document.body.style.width = '100%';
            if (scrollbarWidth > 0) {
                document.body.style.paddingRight = `${scrollbarWidth}px`;
            }
            document.documentElement.style.overflow = 'hidden';
            document.body.dataset.overlayOpen = 'true';
        }
        scrollLockOwners.add(owner);

        return;
    }

    if (! scrollLockOwners.delete(owner) || scrollLockOwners.size > 0) {
        return;
    }

    document.body.style.overflow = previousOverflow ?? '';
    document.body.style.overscrollBehavior = previousOverscrollBehavior ?? '';
    document.documentElement.style.overflow = previousRootOverflow ?? '';
    document.body.style.position = previousBodyPosition ?? '';
    document.body.style.top = previousBodyTop ?? '';
    document.body.style.left = previousBodyLeft ?? '';
    document.body.style.right = previousBodyRight ?? '';
    document.body.style.width = previousBodyWidth ?? '';
    document.body.style.paddingRight = previousBodyPaddingRight ?? '';
    delete document.body.dataset.overlayOpen;
    window.scrollTo(0, lockedScrollY);
    previousOverflow = null;
    previousOverscrollBehavior = null;
    previousRootOverflow = null;
    previousBodyPosition = null;
    previousBodyTop = null;
    previousBodyLeft = null;
    previousBodyRight = null;
    previousBodyWidth = null;
    previousBodyPaddingRight = null;
    lockedScrollY = 0;
}

function focusableElements(element) {
    return [...element.querySelectorAll('a[href], button:not([disabled]), input:not([disabled]), select:not([disabled]), textarea:not([disabled]), [tabindex]:not([tabindex="-1"])')]
        .filter((item) => ! item.hidden && item.getAttribute('aria-hidden') !== 'true');
}

export function pushViewportPopover(stack, popover) {
    const existingIndex = stack.indexOf(popover);

    if (existingIndex !== -1) {
        stack.splice(existingIndex, 1);
    }

    stack.push(popover);
}

export function removeViewportPopover(stack, popover) {
    const existingIndex = stack.indexOf(popover);

    if (existingIndex !== -1) {
        stack.splice(existingIndex, 1);
    }
}

export function isTopViewportPopover(stack, popover) {
    return stack.at(-1) === popover;
}

function initializeViewportPopover(popover) {
    const trigger = popover.querySelector('[data-popover-trigger]');
    const panel = popover.querySelector('[data-popover-panel]');
    const backdrop = popover.querySelector('[data-popover-backdrop]');
    const nestedPopovers = [...popover.querySelectorAll('[data-viewport-popover]')].map((nestedPopover) => ({
        trigger: nestedPopover.querySelector('[data-popover-trigger]'),
        panel: nestedPopover.querySelector('[data-popover-panel]'),
    }));
    let activeAnchor = trigger;
    let activeReturnFocus = null;

    if (! trigger || ! panel) {
        return;
    }
    popover.activeViewportAnchor = trigger;

    const returnFocusTarget = () => {
        const selector = popover.dataset.popoverReturnFocus;

        return activeReturnFocus ?? (selector ? document.querySelector(selector) ?? trigger : trigger);
    };

    const isMobileSheet = () => mobileOverlayMode(popover) === 'sheet' || mobileOverlayMode(popover) === 'fullscreen';
    const isModal = () => isMobileSheet() || isDesktopModal(popover);

    const updatePosition = () => {
        if (! popover.open || isMobile(popover) || isDesktopModal(popover)) {
            return;
        }

        if (! activeAnchor?.isConnected) {
            activeAnchor = trigger;
        }

        panel.style.removeProperty('width');
        panel.style.removeProperty('max-height');

        const triggerRect = activeAnchor.getBoundingClientRect();
        const panelRect = panel.getBoundingClientRect();
        const visualViewport = window.visualViewport;
        const viewport = {
            width: visualViewport?.width ?? window.innerWidth,
            height: visualViewport?.height ?? window.innerHeight,
        };
        const position = calculateViewportPopoverPosition(
            triggerRect,
            panelRect,
            viewport,
            popover.dataset.popoverAlign ?? 'end',
        );

        panel.style.left = `${position.left}px`;
        panel.style.top = `${position.top}px`;
        panel.style.width = `${position.width}px`;
        panel.style.maxHeight = `${position.maxHeight}px`;
        panel.dataset.placement = position.placement;
    };

    const applyMode = (open) => {
        const mobileMode = open ? mobileOverlayMode(popover) : null;
        const desktopModal = open && isDesktopModal(popover);
        const mobileSheet = mobileMode === 'sheet';
        const mobileFullscreen = mobileMode === 'fullscreen';
        const modal = mobileSheet || mobileFullscreen || desktopModal;

        panel.toggleAttribute('data-mobile-sheet', mobileSheet);
        panel.toggleAttribute('data-mobile-fullscreen', mobileFullscreen);
        panel.toggleAttribute('data-desktop-modal', desktopModal);
        panel.toggleAttribute('aria-modal', modal);
        if (backdrop) {
            backdrop.hidden = ! modal;
        }
        setScrollLock(popover, modal);

        if (mobileSheet || mobileFullscreen) {
            panel.style.removeProperty('left');
            panel.style.removeProperty('top');
            panel.style.removeProperty('width');
            panel.style.removeProperty('max-height');
            delete panel.dataset.placement;
        } else if (desktopModal) {
            panel.style.removeProperty('left');
            panel.style.removeProperty('top');
            panel.style.removeProperty('width');
            panel.style.removeProperty('max-height');
            delete panel.dataset.placement;
        } else if (open) {
            updatePosition();
        }
    };

    const syncOpenState = () => {
        const open = popover.open;
        const returnTarget = returnFocusTarget();

        if (open) {
            pushViewportPopover(openPopoverStack, popover);
        } else {
            removeViewportPopover(openPopoverStack, popover);
        }

        trigger.setAttribute('aria-expanded', open ? 'true' : 'false');
        returnTarget?.setAttribute('aria-expanded', open ? 'true' : 'false');
        panel.hidden = ! open;
        applyMode(open);

        if (! open) {
            panel.style.removeProperty('left');
            panel.style.removeProperty('top');
            panel.style.removeProperty('width');
            panel.style.removeProperty('max-height');
            delete panel.dataset.placement;

            return;
        }

        updatePosition();
        requestAnimationFrame(() => {
            updatePosition();
            focusableElements(panel)[0]?.focus({ preventScroll: true });
        });
    };

    popover.setViewportPopoverAnchor = (anchor, returnFocus = anchor) => {
        activeAnchor = anchor ?? trigger;
        activeReturnFocus = returnFocus;
        popover.activeViewportAnchor = activeAnchor;
        updatePosition();
    };

    const placeholder = document.createComment('viewport-popover-panel');
    panel.before(placeholder);
    document.body.append(panel);
    if (backdrop) {
        document.body.append(backdrop);
    }

    popover.addEventListener('toggle', syncOpenState);
    window.addEventListener('resize', () => {
        if (popover.open) {
            applyMode(true);
            updatePosition();
        }
    });
    window.addEventListener('scroll', updatePosition, { capture: true, passive: true });
    window.visualViewport?.addEventListener('resize', updatePosition, { passive: true });
    window.visualViewport?.addEventListener('scroll', updatePosition, { passive: true });

    document.addEventListener('pointerdown', (event) => {
        const isCustomSelectMenu = event.target instanceof Element && event.target.closest('.app-form-select-menu');
        const isInsideNestedPopover = nestedPopovers.some(({ trigger: nestedTrigger, panel: nestedPanel }) => (
            nestedTrigger?.contains(event.target) || nestedPanel?.contains(event.target)
        ));

        if (popover.open && isTopViewportPopover(openPopoverStack, popover) && ! isInsideNestedPopover && ! isCustomSelectMenu && ! trigger.contains(event.target) && ! activeAnchor?.contains(event.target) && ! panel.contains(event.target)) {
            popover.open = false;
        }
    });

    document.addEventListener('keydown', (event) => {
        if (! popover.open || ! isTopViewportPopover(openPopoverStack, popover)) {
            return;
        }

        if (event.key === 'Escape') {
            if (document.activeElement?.closest('.app-form-select-menu')) {
                return;
            }

            event.preventDefault();
            popover.open = false;
            returnFocusTarget()?.focus();

            return;
        }

        if (event.key === 'Tab' && isModal()) {
            if (document.activeElement?.closest('.app-form-select-menu')) {
                return;
            }

            const focusables = focusableElements(panel);
            const first = focusables[0];
            const last = focusables.at(-1);

            if (event.shiftKey && (document.activeElement === first || ! panel.contains(document.activeElement))) {
                event.preventDefault();
                last?.focus();
            } else if (! event.shiftKey && (document.activeElement === last || ! panel.contains(document.activeElement))) {
                event.preventDefault();
                first?.focus();
            }
        }
    });

    panel.querySelectorAll('[data-popover-close]').forEach((button) => {
        button.addEventListener('click', () => {
            popover.open = false;
            returnFocusTarget()?.focus();
        });
    });

    backdrop?.addEventListener('click', () => {
        popover.open = false;
        returnFocusTarget()?.focus();
    });

    syncOpenState();
}

if (typeof document !== 'undefined') {
    document.querySelectorAll('[data-viewport-popover]').forEach(initializeViewportPopover);
}
