const PH_MOBILE_REGEX = /^(09\d{9}|\+639\d{9})$/;
const PH_MOBILE_ERROR = 'Contact number must be an 11-digit Philippine mobile number starting with 09 (or +639).';

/**
 * Strip spaces/dashes, restrict to digits (with optional leading +), and enforce max length (11 or 13 with +).
 */
export function sanitizePhilippineMobile(rawValue) {
    const withoutSeparators = String(rawValue ?? '').replace(/[\s-]+/g, '');
    const hasLeadingPlus = withoutSeparators.startsWith('+');
    const digits = withoutSeparators.replace(/\D/g, '');
    const normalized = hasLeadingPlus ? `+${digits}` : digits;
    const maxLength = hasLeadingPlus ? 13 : 11;

    return normalized.slice(0, maxLength);
}

/**
 * Count normalized digits (converting leading +63 to 0 so +639... counts as 11 digits).
 */
export function countNormalizedPhilippineDigits(value) {
    return String(value ?? '').replace(/^\+63/, '0').replace(/\D/g, '').length;
}

/**
 * Attach live sanitization, digit counter, and inline validation to a single Philippine mobile input.
 */
function bindPhilippineMobileInput(input) {
    if (input.dataset.phMobileBound === 'true') {
        return;
    }
    input.dataset.phMobileBound = 'true';

    const wrapper = input.closest('[data-ph-mobile-field]') || input.parentElement;
    const counterEl = wrapper ? wrapper.querySelector('[data-ph-mobile-counter]') : null;
    const errorEl = wrapper ? wrapper.querySelector('[data-ph-mobile-error]') : null;
    const serverErrorEl = wrapper ? wrapper.querySelector('[data-ph-mobile-server-error]') : null;

    const updateCounter = () => {
        if (!counterEl) {
            return;
        }

        const digitCount = countNormalizedPhilippineDigits(input.value);
        const isComplete = PH_MOBILE_REGEX.test(input.value);
        counterEl.textContent = `${digitCount}/11`;
        counterEl.classList.toggle('text-emerald-600', isComplete);
        counterEl.classList.toggle('text-gray-500', !isComplete);
    };

    const updateValidity = ({ showError = true } = {}) => {
        const value = input.value;
        const isEmpty = value.length === 0;
        const matches = PH_MOBILE_REGEX.test(value);
        const isValid = isEmpty ? !input.required : matches;
        const showInline = !isEmpty && !matches;

        input.setCustomValidity(showInline ? PH_MOBILE_ERROR : '');
        input.setAttribute('aria-invalid', showInline ? 'true' : 'false');

        if (errorEl) {
            errorEl.classList.toggle('hidden', !(showError && showInline));
        }

        updateCounter();

        return isValid;
    };

    const syncValue = ({ showError = true, hideServerError = false } = {}) => {
        if (hideServerError && serverErrorEl) {
            serverErrorEl.classList.add('hidden');
        }

        const sanitized = sanitizePhilippineMobile(input.value);
        if (input.value !== sanitized) {
            input.value = sanitized;
        }

        return updateValidity({ showError });
    };

    // Clean up legacy formatted defaults (e.g. 0917-889-4521) and sync counter on load.
    syncValue({ showError: false });

    input.addEventListener('input', () => {
        syncValue({ showError: true, hideServerError: true });
    });

    input.addEventListener('paste', (event) => {
        if (input.readOnly || input.disabled) {
            return;
        }

        const pasted = event.clipboardData?.getData('text');
        if (typeof pasted !== 'string') {
            return;
        }

        event.preventDefault();
        const start = input.selectionStart ?? input.value.length;
        const end = input.selectionEnd ?? input.value.length;
        input.value = input.value.slice(0, start) + pasted + input.value.slice(end);
        syncValue({ showError: true, hideServerError: true });
    });

    input.addEventListener('invalid', () => {
        if (input.value.length > 0 && !PH_MOBILE_REGEX.test(input.value)) {
            updateValidity({ showError: true });
        }
    });

    if (input.form) {
        input.form.addEventListener('submit', (event) => {
            if (!syncValue({ showError: true })) {
                event.preventDefault();
                input.focus();
            }
        });
    }
}

/**
 * Initialize all Philippine mobile number inputs on the current page.
 */
export function initPhilippineMobileInputs() {
    document.querySelectorAll('[data-ph-mobile-input]').forEach(bindPhilippineMobileInput);
}
