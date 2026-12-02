const loginForm = document.querySelector('[data-login-form]');

if (loginForm instanceof HTMLFormElement) {
    const fields = [...loginForm.querySelectorAll('input[data-required-message]')];
    const submitButton = loginForm.querySelector('button[type="submit"]');
    const submitLabel = submitButton instanceof HTMLButtonElement
        ? submitButton.querySelector('[data-submit-label]')
        : null;
    const submitSpinner = submitButton instanceof HTMLButtonElement
        ? submitButton.querySelector('[data-submit-spinner]')
        : null;
    let isSubmitting = false;

    const clearError = (input) => {
        input.removeAttribute('aria-invalid');
    };

    fields.forEach((input) => {
        input.addEventListener('input', () => {
            clearError(input);
            document.dispatchEvent(new CustomEvent('staff:toast-dismiss'));
        });
    });

    loginForm.addEventListener('submit', (event) => {
        if (isSubmitting) {
            event.preventDefault();
            return;
        }

        document.dispatchEvent(new CustomEvent('staff:toast-dismiss'));

        let firstInvalidField = null;

        fields.forEach((input) => {
            if (input.value.trim() === '') {
                input.setAttribute('aria-invalid', 'true');
                firstInvalidField = firstInvalidField || input;
            } else {
                clearError(input);
            }
        });

        if (firstInvalidField) {
            event.preventDefault();
            firstInvalidField.focus();
            document.dispatchEvent(new CustomEvent('staff:toast', {
                detail: { message: firstInvalidField.dataset.requiredMessage },
            }));
            return;
        }

        isSubmitting = true;
        if (submitButton instanceof HTMLButtonElement) {
            submitButton.disabled = true;
            submitButton.setAttribute('aria-busy', 'true');
        }
        if (submitLabel instanceof HTMLElement) {
            submitLabel.textContent = 'Memproses...';
        }
        if (submitSpinner instanceof HTMLElement) {
            submitSpinner.hidden = false;
        }
    });
}
