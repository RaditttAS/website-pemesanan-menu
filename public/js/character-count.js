document.querySelectorAll('[data-character-count]').forEach((input) => {
    const output = input.closest('form')?.querySelector('[data-character-count-value]');

    if (!output) {
        return;
    }

    const updateCount = () => {
        output.textContent = String(input.value.length);
    };

    input.addEventListener('input', updateCount);
    updateCount();
});
