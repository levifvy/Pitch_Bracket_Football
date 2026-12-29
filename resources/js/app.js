import './bootstrap';

import Alpine from 'alpinejs';

window.Alpine = Alpine;

Alpine.start();

// Forms with data-confirm ask for confirmation in the shared dialog before being sent
const dialog = document.getElementById('confirm-dialog');
let pendingForm = null;

document.addEventListener('submit', (event) => {
    const form = event.target;

    if (!dialog || !form.dataset.confirm || form === dialog.querySelector('form')) {
        return;
    }

    event.preventDefault();
    pendingForm = form;
    dialog.querySelector('[data-confirm-message]').textContent = form.dataset.confirm;
    const accept = dialog.querySelector('[data-confirm-accept]');
    accept.textContent = form.dataset.confirmLabel ?? 'Delete';
    accept.classList.toggle('btn-danger', !form.dataset.confirmLabel);
    accept.classList.toggle('btn-primary', !!form.dataset.confirmLabel);
    dialog.showModal();
});

// Sent on the click itself: browsers may delay the dialog's close event while the page isn't being drawn
dialog?.querySelector('[data-confirm-accept]').addEventListener('click', () => {
    // submit() skips the submit event, so it doesn't ask again
    pendingForm?.submit();
    pendingForm = null;
});

// The saved theme is applied in the page head, before anything is drawn
document.querySelectorAll('[data-theme-toggle]').forEach((button) => {
    button.addEventListener('click', () => {
        const dark = document.documentElement.classList.toggle('dark');
        localStorage.setItem('theme', dark ? 'dark' : 'light');
    });
});
