const toast = document.querySelector('[data-toast]');

if (toast instanceof HTMLElement) {
    const messageElement = toast.querySelector('[data-toast-message]');
    const closeButton = toast.querySelector('[data-toast-close]');
    const menuAddedToastDuration = 2200;
    let dismissTimer;
    let hideTimer;

    const dismissToast = () => {
        window.clearTimeout(dismissTimer);
        window.clearTimeout(hideTimer);
        toast.classList.remove('is-visible');
        hideTimer = window.setTimeout(() => {
            toast.hidden = true;
        }, 200);
    };

    const showToast = (message, type = 'success', duration = 4500) => {
        if (!(messageElement instanceof HTMLElement) || !message) {
            return;
        }

        window.clearTimeout(dismissTimer);
        window.clearTimeout(hideTimer);
        messageElement.textContent = message;
        if (toast.classList.contains('customer-toast')) {
            toast.classList.remove('customer-toast--success', 'customer-toast--warning');
            toast.classList.add(type === 'warning' ? 'customer-toast--warning' : 'customer-toast--success');
        }
        toast.hidden = false;
        toast.classList.remove('is-visible');
        window.requestAnimationFrame(() => toast.classList.add('is-visible'));
        dismissTimer = window.setTimeout(dismissToast, duration);
    };

    const firstValidationMessage = (errors) => {
        if (!errors || typeof errors !== 'object') {
            return null;
        }

        for (const messages of Object.values(errors)) {
            if (Array.isArray(messages)) {
                const message = messages.find((item) => typeof item === 'string' && item.length > 0);
                if (message) {
                    return message;
                }
            }
        }

        return null;
    };

    document.addEventListener('staff:toast', (event) => {
        if (event.detail && typeof event.detail.message === 'string') {
            showToast(event.detail.message);
        }
    });

    document.addEventListener('staff:toast-dismiss', dismissToast);
    if (closeButton instanceof HTMLButtonElement) {
        closeButton.addEventListener('click', dismissToast);
    }

    document.addEventListener('click', (event) => {
        if (!(event.target instanceof Element)) {
            return;
        }

        const button = event.target.closest('button[data-unavailable-message]');
        if (!(button instanceof HTMLButtonElement) || !button.dataset.unavailableMessage) {
            return;
        }

        showToast(button.dataset.unavailableMessage, 'warning');
    });

    document.addEventListener('submit', async (event) => {
        if (!(event.target instanceof HTMLFormElement) || !event.target.matches('[data-menu-add-form]')) {
            return;
        }

        const form = event.target;
        const submitButton = form.querySelector('button[type="submit"]');
        if (!(submitButton instanceof HTMLButtonElement)) {
            return;
        }

        event.preventDefault();
        if (form.dataset.submitting === 'true') {
            return;
        }

        form.dataset.submitting = 'true';
        form.setAttribute('aria-busy', 'true');
        submitButton.disabled = true;

        try {
            const response = await fetch(form.action, {
                method: form.method.toUpperCase(),
                body: new FormData(form),
                headers: {
                    Accept: 'application/json',
                    'X-Requested-With': 'XMLHttpRequest',
                },
            });
            const data = await response.json();

            if (!response.ok) {
                const message = firstValidationMessage(data.errors);
                if (!message) {
                    throw new Error(`Penambahan menu gagal dengan status ${response.status}.`);
                }

                showToast(message, 'warning');
                return;
            }

            if (
                typeof data.message !== 'string'
                || !Number.isInteger(data.jumlah_item)
                || data.jumlah_item < 0
            ) {
                throw new Error('Respons penambahan menu tidak valid.');
            }

            const cartCount = document.querySelector('[data-cart-count]');
            const cartLink = document.querySelector('.customer-cart-link');
            if (!(cartCount instanceof HTMLElement) || !(cartLink instanceof HTMLAnchorElement)) {
                throw new Error('Ringkasan keranjang tidak ditemukan pada halaman menu.');
            }

            cartCount.textContent = String(data.jumlah_item);
            cartLink.setAttribute('aria-label', `Buka keranjang, ${data.jumlah_item} item`);
            showToast(data.message, 'success', menuAddedToastDuration);
        } catch (error) {
            console.error(error);
            showToast('Menu tidak dapat ditambahkan. Silakan coba lagi.', 'warning');
        } finally {
            form.dataset.submitting = 'false';
            form.removeAttribute('aria-busy');
            submitButton.disabled = false;
        }
    });

    if (!toast.hidden) {
        const configuredDuration = Number(toast.dataset.duration);
        const initialToastDuration = Number.isFinite(configuredDuration) && configuredDuration > 0
            ? configuredDuration
            : menuAddedToastDuration;

        dismissTimer = window.setTimeout(dismissToast, initialToastDuration);
    }
}
