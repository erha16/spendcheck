function setMessage(element, message, tone) {
    element.textContent = message;
    element.className = `mt-1 text-xs ${tone}`;
}

export function getPasswordFeedback(passwordValue, confirmationValue) {
    const passwordLength = Array.from(passwordValue).length;
    const confirmationLength = Array.from(confirmationValue).length;
    const hasPassword = passwordLength > 0;
    const hasConfirmation = confirmationLength > 0;
    const meetsMinimum = passwordLength >= 12;
    const passwordsMatch = passwordValue === confirmationValue;

    const length = ! hasPassword
        ? { message: 'Minimal 12 karakter.', tone: 'text-text-muted' }
        : ! meetsMinimum
            ? { message: `Masih kurang ${12 - passwordLength} karakter (${passwordLength}/12).`, tone: 'text-danger-text' }
            : { message: 'Panjang kata sandi sudah memenuhi syarat.', tone: 'text-success-text' };
    const match = ! hasConfirmation
        ? { message: 'Masukkan ulang kata sandi untuk memastikan.', tone: 'text-text-muted' }
        : ! passwordsMatch
            ? { message: 'Konfirmasi belum sama dengan kata sandi awal.', tone: 'text-danger-text' }
            : ! meetsMinimum
                ? { message: 'Sudah sama, tetapi kata sandi awal masih kurang dari 12 karakter.', tone: 'text-warning-text' }
                : { message: 'Kata sandi dan konfirmasi sudah sama.', tone: 'text-success-text' };

    return {
        length,
        match,
        passwordInvalid: hasPassword && ! meetsMinimum,
        confirmationInvalid: hasConfirmation && ! passwordsMatch,
    };
}

function initializePasswordVisibility(root) {
    root.querySelectorAll('[data-password-visibility-toggle]').forEach((toggle) => {
        const input = document.getElementById(toggle.getAttribute('aria-controls'));
        const showIcon = toggle.querySelector('[data-password-show-icon]');
        const hideIcon = toggle.querySelector('[data-password-hide-icon]');

        if (! input || ! showIcon || ! hideIcon) {
            return;
        }

        toggle.addEventListener('click', () => {
            const visible = input.type === 'text';
            input.type = visible ? 'password' : 'text';
            toggle.setAttribute('aria-pressed', visible ? 'false' : 'true');
            toggle.setAttribute('aria-label', `${visible ? 'Tampilkan' : 'Sembunyikan'} ${toggle.dataset.passwordLabel}`);
            showIcon.hidden = ! visible;
            hideIcon.hidden = visible;
        });
    });
}

function initializePasswordForm(form) {
    const password = form.querySelector('[data-password-input]');
    const confirmation = form.querySelector('[data-password-confirmation]');
    const lengthMessage = form.querySelector('[data-password-length-message]');
    const matchMessage = form.querySelector('[data-password-match-message]');

    if (! password || ! confirmation || ! lengthMessage || ! matchMessage) {
        return;
    }

    const updateFeedback = (updateValidity = false) => {
        const feedback = getPasswordFeedback(password.value, confirmation.value);
        setMessage(lengthMessage, feedback.length.message, feedback.length.tone);
        setMessage(matchMessage, feedback.match.message, feedback.match.tone);

        if (updateValidity) {
            password.setAttribute('aria-invalid', feedback.passwordInvalid ? 'true' : 'false');
            confirmation.setAttribute('aria-invalid', feedback.confirmationInvalid ? 'true' : 'false');
        }
    };

    password.addEventListener('input', () => updateFeedback(true));
    confirmation.addEventListener('input', () => updateFeedback(true));
    updateFeedback();
}

export function initializePasswordFeedback(root = document) {
    initializePasswordVisibility(root);
    root.querySelectorAll('[data-password-feedback]').forEach(initializePasswordForm);
}
