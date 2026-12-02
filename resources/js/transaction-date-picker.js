import { calculateViewportPopoverPosition } from './viewport-popover.js';

const pad = (value) => String(value).padStart(2, '0');

export function isCalendarDateSelected({ preserveEmptyDate, displayedYear, displayedMonth, day, selected }) {
    return ! preserveEmptyDate
        && displayedYear === selected.year
        && displayedMonth === selected.month
        && day === selected.day;
}

export function getDatePickerKeyboardTarget(current, key, shiftKey = false) {
    const date = new Date(current.year, current.month, current.day);

    if (key === 'ArrowLeft') date.setDate(date.getDate() - 1);
    else if (key === 'ArrowRight') date.setDate(date.getDate() + 1);
    else if (key === 'ArrowUp') date.setDate(date.getDate() - 7);
    else if (key === 'ArrowDown') date.setDate(date.getDate() + 7);
    else if (key === 'Home') date.setDate(date.getDate() - date.getDay());
    else if (key === 'End') date.setDate(date.getDate() + (6 - date.getDay()));
    else if (key === 'PageUp' || key === 'PageDown') {
        const monthOffset = (key === 'PageUp' ? -1 : 1) * (shiftKey ? 12 : 1);
        const targetMonth = new Date(date.getFullYear(), date.getMonth() + monthOffset, 1);
        const lastDay = new Date(targetMonth.getFullYear(), targetMonth.getMonth() + 1, 0).getDate();
        date.setFullYear(targetMonth.getFullYear(), targetMonth.getMonth(), Math.min(date.getDate(), lastDay));
    } else {
        return null;
    }

    return { year: date.getFullYear(), month: date.getMonth(), day: date.getDate() };
}

export function handleDatePickerEscape(event, closePanel) {
    event.preventDefault();
    event.stopPropagation();
    closePanel(true);
}

function localDateParts(value, dateOnly = false) {
    const match = dateOnly
        ? /^(\d{4})-(\d{2})-(\d{2})$/.exec(value ?? '')
        : /^(\d{4})-(\d{2})-(\d{2})T(\d{2}):(\d{2})/.exec(value ?? '');
    if (! match) {
        const now = new Date();

        return {
            year: now.getFullYear(),
            month: now.getMonth(),
            day: now.getDate(),
            hours: now.getHours(),
            minutes: now.getMinutes(),
        };
    }

    return {
        year: Number(match[1]),
        month: Number(match[2]) - 1,
        day: Number(match[3]),
            hours: dateOnly ? 0 : Number(match[4]),
            minutes: dateOnly ? 0 : Number(match[5]),
    };
}

function initializeDatePicker(form, picker) {
    const input = picker.querySelector('[data-transaction-datetime], [data-date-only-picker]');
    const dateOnly = input?.type === 'date';
    const toggle = picker.querySelector('[data-date-picker-toggle]');
    const panel = picker.querySelector('[data-date-picker-panel]');
    const monthLabel = picker.querySelector('[data-date-picker-month]');
    const daysContainer = picker.querySelector('[data-date-picker-days]');
    const timeToggle = picker.querySelector('[data-date-picker-time-toggle]');
    const timeValue = picker.querySelector('[data-date-picker-time-value]');
    const timeOptions = picker.querySelector('[data-date-picker-time-options]');
    const hoursContainer = picker.querySelector('[data-time-hours]');
    const minutesContainer = picker.querySelector('[data-time-minutes]');

    if (! input || ! toggle || ! panel || ! monthLabel || ! daysContainer || (! dateOnly && (! timeToggle || ! timeValue || ! timeOptions || ! hoursContainer || ! minutesContainer))) {
        return;
    }

    let selected = localDateParts(input.value, dateOnly);
    const maximum = input.max ? localDateParts(input.max, dateOnly) : null;
    let preserveEmptyDate = dateOnly && ! input.required && ! input.value;
    let displayedYear = selected.year;
    let displayedMonth = selected.month;

    const isAfterMaximumDate = (year, month, day) => maximum
        && new Date(year, month, day) > new Date(maximum.year, maximum.month, maximum.day);
    const isMaximumDate = (year, month, day) => maximum
        && year === maximum.year && month === maximum.month && day === maximum.day;

    const positionPanel = () => {
        if (panel.hidden) {
            return;
        }

        const triggerRect = toggle.getBoundingClientRect();
        const panelRect = panel.getBoundingClientRect();
        const visualViewport = window.visualViewport;
        const viewport = {
            width: visualViewport?.width ?? window.innerWidth,
            height: visualViewport?.height ?? window.innerHeight,
        };
        const position = calculateViewportPopoverPosition(triggerRect, panelRect, viewport, 'start');

        panel.style.left = `${position.left}px`;
        panel.style.top = `${position.top}px`;
        panel.style.width = `${position.width}px`;
        panel.style.maxHeight = `${position.maxHeight}px`;
    };

    const closePanel = (returnFocus = false) => {
        panel.hidden = true;
        toggle.setAttribute('aria-expanded', 'false');
        panel.style.removeProperty('left');
        panel.style.removeProperty('top');
        panel.style.removeProperty('width');
        panel.style.removeProperty('max-height');

        if (returnFocus) {
            toggle.focus();
        }
    };

    const formatDateTime = () => {
        const date = new Date(selected.year, selected.month, selected.day);
        const today = new Date();
        const isToday = date.getFullYear() === today.getFullYear()
            && date.getMonth() === today.getMonth()
            && date.getDate() === today.getDate();
        const dateText = isToday
            ? 'Hari ini'
            : new Intl.DateTimeFormat('id-ID', { day: 'numeric', month: 'short', year: 'numeric' }).format(date);

        return dateOnly ? dateText : `${dateText}, ${pad(selected.hours)}.${pad(selected.minutes)}`;
    };

    const updateNativeValue = () => {
        const dateValue = `${selected.year}-${pad(selected.month + 1)}-${pad(selected.day)}`;
        if (! preserveEmptyDate) {
            input.value = dateOnly ? dateValue : `${dateValue}T${pad(selected.hours)}:${pad(selected.minutes)}`;
        }
        if (! dateOnly) {
            timeValue.textContent = `${pad(selected.hours)}:${pad(selected.minutes)}`;
            timeToggle.setAttribute('aria-label', `Pilih waktu, ${pad(selected.hours)} lewat ${pad(selected.minutes)}`);
        }
        const display = preserveEmptyDate ? 'Pilih tanggal' : formatDateTime();
        toggle.querySelector('[data-date-picker-value]').textContent = display;
        toggle.setAttribute('aria-label', `${toggle.dataset.datePickerLabel}: ${display}`);
        input.dispatchEvent(new Event('input', { bubbles: true }));
        input.dispatchEvent(new Event('change', { bubbles: true }));
    };

    const renderCalendar = (focusDay = selected.day) => {
        monthLabel.textContent = new Intl.DateTimeFormat('id-ID', {
            month: 'long',
            year: 'numeric',
        }).format(new Date(displayedYear, displayedMonth, 1));
        const nextMonth = new Date(displayedYear, displayedMonth + 1, 1);
        const nextButton = picker.querySelector('[data-calendar-next]');
        if (nextButton) {
            nextButton.disabled = Boolean(maximum && nextMonth > new Date(maximum.year, maximum.month, 1));
        }
        daysContainer.replaceChildren();

        const firstWeekday = new Date(displayedYear, displayedMonth, 1).getDay();
        const daysInMonth = new Date(displayedYear, displayedMonth + 1, 0).getDate();
        const today = new Date();
        const activeDay = Math.min(focusDay, daysInMonth);

        for (let cell = 0; cell < 42; cell += 1) {
            const day = cell - firstWeekday + 1;
            if (day < 1 || day > daysInMonth) {
                const empty = document.createElement('span');
                empty.setAttribute('aria-hidden', 'true');
                daysContainer.append(empty);
                continue;
            }

            const button = document.createElement('button');
            const isSelected = isCalendarDateSelected({ preserveEmptyDate, displayedYear, displayedMonth, day, selected });
            const isToday = displayedYear === today.getFullYear() && displayedMonth === today.getMonth() && day === today.getDate();
            const isUnavailable = Boolean(isAfterMaximumDate(displayedYear, displayedMonth, day));
            button.type = 'button';
            button.className = 'app-date-picker-day';
            button.disabled = isUnavailable;
            button.textContent = String(day);
            button.dataset.calendarDay = String(day);
            button.tabIndex = day === activeDay && ! isUnavailable ? 0 : -1;
            button.setAttribute('aria-label', new Intl.DateTimeFormat('id-ID', {
                weekday: 'long', day: 'numeric', month: 'long', year: 'numeric',
            }).format(new Date(displayedYear, displayedMonth, day)));
            button.setAttribute('aria-pressed', isSelected ? 'true' : 'false');
            if (isToday) {
                button.dataset.today = 'true';
            }
            if (isSelected) {
                button.dataset.selected = 'true';
            }
            button.addEventListener('keydown', (event) => {
                const target = getDatePickerKeyboardTarget({ year: displayedYear, month: displayedMonth, day }, event.key, event.shiftKey);

                if (! target) {
                    return;
                }

                event.preventDefault();
                const targetDate = new Date(target.year, target.month, target.day);

                if (maximum && targetDate > new Date(maximum.year, maximum.month, maximum.day)) {
                    target.year = maximum.year;
                    target.month = maximum.month;
                    target.day = maximum.day;
                }

                displayedYear = target.year;
                displayedMonth = target.month;
                renderCalendar(target.day);
                daysContainer.querySelector(`[data-calendar-day="${target.day}"]`)?.focus({ preventScroll: true });
            });
            button.addEventListener('click', () => {
                selected = { ...selected, year: displayedYear, month: displayedMonth, day };
                if (! dateOnly && isMaximumDate(displayedYear, displayedMonth, day)
                    && (selected.hours > maximum.hours || (selected.hours === maximum.hours && selected.minutes > maximum.minutes))) {
                    selected = { ...selected, hours: maximum.hours, minutes: maximum.minutes };
                }
                preserveEmptyDate = false;
                updateNativeValue();
                renderCalendar();
                if (dateOnly) {
                    closePanel(true);
                } else {
                    daysContainer.querySelector('[data-selected="true"]')?.focus({ preventScroll: true });
                }
            });
            daysContainer.append(button);
        }
    };

    const renderTimeOptions = (focusTarget = null) => {
        hoursContainer.replaceChildren();
        minutesContainer.replaceChildren();

        for (let hour = 0; hour < 24; hour += 1) {
            const option = document.createElement('button');
            option.type = 'button';
            option.className = 'app-time-picker-option';
            option.textContent = pad(hour);
            option.setAttribute('role', 'option');
            option.setAttribute('aria-selected', hour === selected.hours ? 'true' : 'false');
            option.setAttribute('aria-label', `Jam ${pad(hour)}`);
            option.tabIndex = hour === selected.hours ? 0 : -1;
            option.dataset.timeHour = String(hour);
            option.disabled = Boolean(! dateOnly && isMaximumDate(selected.year, selected.month, selected.day) && hour > maximum.hours);
            if (hour === selected.hours) option.dataset.selected = 'true';
            option.addEventListener('keydown', (event) => {
                const options = [...hoursContainer.querySelectorAll('[role="option"]')];
                const index = options.indexOf(option);
                const nextIndex = event.key === 'ArrowDown' || event.key === 'ArrowRight' ? (index + 1) % options.length
                    : event.key === 'ArrowUp' || event.key === 'ArrowLeft' ? (index - 1 + options.length) % options.length
                        : event.key === 'Home' ? 0
                            : event.key === 'End' ? options.length - 1 : null;
                if (nextIndex !== null) {
                    event.preventDefault();
                    options[nextIndex].focus();
                }
            });
            option.addEventListener('click', () => {
                selected = { ...selected, hours: hour };
                if (maximum && isMaximumDate(selected.year, selected.month, selected.day)
                    && hour === maximum.hours && selected.minutes > maximum.minutes) {
                    selected = { ...selected, minutes: maximum.minutes };
                }
                updateNativeValue();
                renderTimeOptions('hour');
            });
            hoursContainer.append(option);
        }

        for (let minute = 0; minute < 60; minute += 1) {
            const option = document.createElement('button');
            option.type = 'button';
            option.className = 'app-time-picker-option';
            option.textContent = pad(minute);
            option.setAttribute('role', 'option');
            option.setAttribute('aria-selected', minute === selected.minutes ? 'true' : 'false');
            option.setAttribute('aria-label', `Menit ${pad(minute)}`);
            option.tabIndex = minute === selected.minutes ? 0 : -1;
            option.dataset.timeMinute = String(minute);
            option.disabled = Boolean(maximum && isMaximumDate(selected.year, selected.month, selected.day)
                && selected.hours === maximum.hours && minute > maximum.minutes);
            if (minute === selected.minutes) option.dataset.selected = 'true';
            option.addEventListener('keydown', (event) => {
                const options = [...minutesContainer.querySelectorAll('[role="option"]')];
                const index = options.indexOf(option);
                const nextIndex = event.key === 'ArrowDown' || event.key === 'ArrowRight' ? (index + 1) % options.length
                    : event.key === 'ArrowUp' || event.key === 'ArrowLeft' ? (index - 1 + options.length) % options.length
                        : event.key === 'Home' ? 0
                            : event.key === 'End' ? options.length - 1 : null;
                if (nextIndex !== null) {
                    event.preventDefault();
                    options[nextIndex].focus();
                }
            });
            option.addEventListener('click', () => {
                selected = { ...selected, minutes: minute };
                updateNativeValue();
                renderTimeOptions('minute');
            });
            minutesContainer.append(option);
        }

        if (focusTarget) {
            const container = focusTarget === 'hour' ? hoursContainer : minutesContainer;
            const selectedOption = container.querySelector('[data-selected="true"]');
            selectedOption?.focus({ preventScroll: true });
            selectedOption?.scrollIntoView({ block: 'nearest' });
        }
    };

    const changeMonth = (offset) => {
        const monthDate = new Date(displayedYear, displayedMonth + offset, 1);
        displayedYear = monthDate.getFullYear();
        displayedMonth = monthDate.getMonth();
        renderCalendar();
    };

    toggle.addEventListener('click', () => {
        const willOpen = panel.hidden;
        panel.hidden = ! willOpen;
        toggle.setAttribute('aria-expanded', willOpen ? 'true' : 'false');
        if (willOpen) {
            renderCalendar();
            positionPanel();
            requestAnimationFrame(positionPanel);
            daysContainer.querySelector(`[data-calendar-day="${selected.day}"]`)?.focus({ preventScroll: true });
        } else {
            closePanel();
        }
    });
    picker.querySelector('[data-calendar-previous]')?.addEventListener('click', () => changeMonth(-1));
    picker.querySelector('[data-calendar-next]')?.addEventListener('click', () => changeMonth(1));
    if (! dateOnly) {
        timeToggle.addEventListener('click', () => {
            const willOpen = timeOptions.hidden;
            timeOptions.hidden = ! willOpen;
            timeToggle.setAttribute('aria-expanded', willOpen ? 'true' : 'false');
            if (willOpen) {
                renderTimeOptions();
                hoursContainer.querySelector('[data-selected="true"]')?.scrollIntoView({ block: 'center' });
                minutesContainer.querySelector('[data-selected="true"]')?.scrollIntoView({ block: 'center' });
            }
        });
    }
    panel.addEventListener('keydown', (event) => {
        if (event.key === 'Escape') {
            handleDatePickerEscape(event, closePanel);
        }
    });
    document.addEventListener('pointerdown', (event) => {
        if (! panel.hidden && ! panel.contains(event.target) && ! toggle.contains(event.target)) {
            closePanel();
        }
    });
    window.addEventListener('resize', positionPanel, { passive: true });
    window.addEventListener('scroll', positionPanel, { capture: true, passive: true });
    window.visualViewport?.addEventListener('resize', positionPanel, { passive: true });
    window.visualViewport?.addEventListener('scroll', positionPanel, { passive: true });
    input.addEventListener('invalid', (event) => {
        event.preventDefault();
        panel.hidden = false;
        toggle.setAttribute('aria-expanded', 'true');
        positionPanel();
        toggle.focus();
    });
    input.form?.addEventListener('reset', () => requestAnimationFrame(() => {
        preserveEmptyDate = dateOnly && ! input.required && ! input.value;
        selected = localDateParts(input.value, dateOnly);
        displayedYear = selected.year;
        displayedMonth = selected.month;
        updateNativeValue();
        renderCalendar();
        positionPanel();
        if (! dateOnly) renderTimeOptions();
    }));

    updateNativeValue();
    renderCalendar();
    if (! dateOnly) renderTimeOptions();
}

export function initializeTransactionDatePicker(root = document) {
    if (! root) {
        return;
    }

    root.querySelectorAll('[data-transaction-date-picker]').forEach((picker) => initializeDatePicker(root, picker));
}
