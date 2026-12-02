document.querySelectorAll('[data-password-toggle]').forEach((button) => {
    const input = document.getElementById(button.getAttribute('aria-controls'));

    if (!(input instanceof HTMLInputElement)) {
        return;
    }

    button.addEventListener('click', () => {
        const visible = input.type === 'password';
        input.type = visible ? 'text' : 'password';
        button.setAttribute('aria-label', visible ? 'Sembunyikan kata sandi' : 'Tampilkan kata sandi');
        button.setAttribute('aria-pressed', String(visible));
        const openEye = button.querySelector('[data-eye-open]');
        const closedEye = button.querySelector('[data-eye-closed]');

        if (visible) {
            openEye.setAttribute('hidden', '');
            closedEye.removeAttribute('hidden');
        } else {
            openEye.removeAttribute('hidden');
            closedEye.setAttribute('hidden', '');
        }
    });
});
