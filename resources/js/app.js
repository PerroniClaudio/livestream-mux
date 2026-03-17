import './bootstrap';

document.addEventListener('click', async (event) => {
    const trigger = event.target.closest('[data-copy-target]');

    if (!(trigger instanceof HTMLButtonElement)) {
        return;
    }

    const targetId = trigger.dataset.copyTarget;

    if (!targetId) {
        return;
    }

    const input = document.getElementById(targetId);

    if (!(input instanceof HTMLInputElement)) {
        return;
    }

    await navigator.clipboard.writeText(input.value);

    const originalLabel = trigger.textContent;

    trigger.textContent = 'Copiato';

    window.setTimeout(() => {
        trigger.textContent = originalLabel;
    }, 1200);
});
