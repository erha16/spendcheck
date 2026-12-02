const formatInteger = (value) => value.replace(/\B(?=(\d{3})+(?!\d))/g, '.');

const decimalSeparatorIndex = (value) => {
    const commaIndex = value.indexOf(',');
    if (commaIndex !== -1) {
        return commaIndex;
    }

    const dotIndex = value.lastIndexOf('.');
    if (dotIndex === -1) {
        return -1;
    }

    const fractionalDigits = value.slice(dotIndex + 1).replace(/\D/g, '').length;
    const groupedInteger = /^\d{1,3}(\.\d{3})+$/.test(value);

    return !groupedInteger && fractionalDigits <= 2 ? dotIndex : -1;
};

const formatTypedValue = (value) => {
    const text = String(value ?? '').replace(/[^\d,.]/g, '');
    const decimalIndex = decimalSeparatorIndex(text);
    const integerText = decimalIndex === -1 ? text : text.slice(0, decimalIndex);
    const decimalText = decimalIndex === -1 ? '' : text.slice(decimalIndex + 1).replace(/[,\.]/g, '').slice(0, 2);
    const integerDigits = integerText.replace(/\D/g, '');
    const integer = formatInteger(integerDigits || (decimalIndex === -1 ? '' : '0'));

    return decimalIndex === -1 ? integer : `${integer},${decimalText}`;
};

const initialDisplayValue = (value) => {
    return formatTypedValue(String(value ?? '').trim());
};

export const normalizeMoneyValue = (value) => {
    const text = String(value ?? '').trim();
    if (text.includes(',')) {
        const [integer, ...decimals] = text.split(',');
        const whole = integer.replace(/\D/g, '');
        const fraction = decimals.join('').replace(/\D/g, '').slice(0, 2);

        return fraction === '' ? whole : `${whole}.${fraction}`;
    }

    const groupedInteger = text.match(/^\d{1,3}(\.\d{3})+$/);

    return groupedInteger ? text.replace(/\./g, '') : text.replace(/[^\d.]/g, '');
};

export const readMoneyValue = (value) => {
    const parsed = Number(normalizeMoneyValue(value));

    return Number.isFinite(parsed) ? parsed : 0;
};

export const formatMoneyField = (input) => {
    if (!(input instanceof HTMLInputElement)) {
        return;
    }

    input.value = initialDisplayValue(input.value);
};

const updateFormattedValue = (input) => {
    const previousValue = input.value;
    const caret = input.selectionStart ?? previousValue.length;
    const digitsBeforeCaret = previousValue.slice(0, caret).replace(/\D/g, '').length;
    const decimalIndex = decimalSeparatorIndex(previousValue);
    const decimalBeforeCaret = decimalIndex !== -1 && caret > decimalIndex;
    const formattedValue = formatTypedValue(previousValue);
    input.value = formattedValue;

    let nextCaret = 0;
    let seenDigits = 0;
    while (nextCaret < formattedValue.length && seenDigits < digitsBeforeCaret) {
        if (/\d/.test(formattedValue[nextCaret])) {
            seenDigits++;
        }
        nextCaret++;
    }

    const formattedDecimalIndex = formattedValue.indexOf(',');
    if (decimalBeforeCaret && formattedDecimalIndex !== -1) {
        nextCaret = Math.max(nextCaret, formattedDecimalIndex + 1);
    }

    input.setSelectionRange(nextCaret, nextCaret);
};

export const initializeMoneyInputs = () => {
    document.querySelectorAll('[data-money-input]').forEach((input) => {
        input.value = initialDisplayValue(input.value);
    });

    document.addEventListener('input', (event) => {
        if (event.target instanceof HTMLInputElement && event.target.matches('[data-money-input]')) {
            updateFormattedValue(event.target);
        }
    });

    document.addEventListener('submit', (event) => {
        if (!(event.target instanceof HTMLFormElement)) {
            return;
        }

        event.target.querySelectorAll('[data-money-input]').forEach((input) => {
            input.value = normalizeMoneyValue(input.value);
        });
    }, true);
};
