import './bootstrap';

import Alpine from 'alpinejs';

window.Alpine = Alpine;

const plain = (text) => text.normalize('NFD').replace(/\p{M}/gu, '').toLowerCase();

// Chooses among the teams listed once in the page. In the forms of the championships there is also a
// box with the names of new teams, some of them suggested
Alpine.data('teamPicker', ({ selected = [], names = '', replace = false, exclude = [], max = Infinity }) => {
    const options = JSON.parse(document.getElementById('team-options').textContent);
    const lines = (text) => text.split('\n').map((line) => line.trim()).filter(Boolean);
    const suggested = replace ? lines(names) : [];

    return {
        names,
        query: '',
        open: false,
        chosen: options.filter((team) => selected.includes(team.id)),
        get matches() {
            if (this.chosen.length >= max) return [];
            const words = plain(this.query).split(/\s+/).filter(Boolean);
            const taken = [...exclude, ...this.chosen.map((team) => team.id)];

            return options.filter((team) => !taken.includes(team.id) && words.every((word) => plain(`${team.name} ${team.detail}`).includes(word))).slice(0, 30);
        },
        get total() {
            return this.chosen.length + lines(this.names).length;
        },
        add(team) {
            this.chosen.push(team);
            this.query = '';
            // Each team that is chosen takes the place of one that was only a suggestion
            const list = lines(this.names);
            const last = list.findLastIndex((line) => suggested.includes(line));
            if (last >= 0) {
                list.splice(last, 1);
                this.names = list.join('\n');
            }
        },
        remove(team) {
            this.chosen = this.chosen.filter((other) => other.id !== team.id);
        },
    };
});

// Counts the time played since the page was loaded, unless the match is stopped
Alpine.data('matchClock', (seconds, running) => ({
    seconds,
    timer: null,
    get clock() {
        return [Math.floor(this.seconds / 3600), Math.floor(this.seconds / 60) % 60, this.seconds % 60].map((n) => String(n).padStart(2, '0')).join(':');
    },
    get minute() {
        return Math.floor(this.seconds / 60) + 1;
    },
    init() {
        if (running) {
            const from = Date.now() - seconds * 1000;
            this.timer = setInterval(() => (this.seconds = Math.floor((Date.now() - from) / 1000)), 1000);
        }
    },
    destroy() {
        clearInterval(this.timer);
    },
}));

// The championships of a new event can be added and removed before it's created
Alpine.data('championshipList', (count) => {
    let next = count;

    return {
        count,
        add() {
            this.$refs.list.insertAdjacentHTML('beforeend', this.$refs.blank.innerHTML.replaceAll('NEW', next++));
            this.count++;
            this.$nextTick(() => this.$refs.list.lastElementChild.querySelector('input').focus());
        },
        remove(button) {
            button.closest('fieldset').remove();
            this.count--;
        },
    };
});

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

// Adding to the match log or moving the clock loads the page again, so it warns before losing a result
// that is being written
document.querySelector('[data-result-form]')?.addEventListener('input', () => {
    document.querySelectorAll('[data-leaves-result]').forEach((form) => {
        form.dataset.confirm = "The changes you've made to the players below aren't saved and will be lost.";
        form.dataset.confirmLabel = 'Continue';
    });
}, { once: true });

// While a match is being played, whoever has its page open sees what others write down
const match = document.querySelector('#match[data-follow]');
if (match) {
    const update = async () => {
        if (document.hidden || dialog?.open) return;
        const response = await fetch(location.pathname).catch(() => null);
        if (!response?.ok) return;
        const fresh = new DOMParser().parseFromString(await response.text(), 'text/html').getElementById('match');
        if (!fresh || fresh.dataset.version === match.dataset.version || dialog?.open) return;
        if (fresh.dataset.status !== match.dataset.status) {
            location.reload();
            return;
        }
        match.dataset.version = fresh.dataset.version;
        match.querySelectorAll('[data-live]').forEach((part) => part.replaceWith(fresh.querySelector(`[data-live="${part.dataset.live}"]`)));
    };
    setInterval(update, 10000);
}

// The saved theme is applied in the page head, before anything is drawn
document.querySelectorAll('[data-theme-toggle]').forEach((button) => {
    button.addEventListener('click', () => {
        const dark = document.documentElement.classList.toggle('dark');
        localStorage.setItem('theme', dark ? 'dark' : 'light');
    });
});

// Pictures are shrunk here before they are sent: phone photos are too big for the server, and drawing
// them again also leaves out the place where they were taken
const MAX_SIDE = 800;

async function shrink(file) {
    const bitmap = await createImageBitmap(file);
    const scale = Math.min(1, MAX_SIDE / Math.max(bitmap.width, bitmap.height));
    const canvas = document.createElement('canvas');
    canvas.width = Math.max(1, Math.round(bitmap.width * scale));
    canvas.height = Math.max(1, Math.round(bitmap.height * scale));
    canvas.getContext('2d').drawImage(bitmap, 0, 0, canvas.width, canvas.height);

    // WebP keeps the transparent background of the crests. Browsers that can't write it send a PNG
    const blob = await new Promise((resolve) => canvas.toBlob(resolve, 'image/webp', 0.85));

    return new File([blob], blob.type === 'image/webp' ? 'image.webp' : 'image.png', { type: blob.type });
}

document.querySelectorAll('[data-image-field]').forEach((field) => {
    const input = field.querySelector('input[type=file]');
    const preview = field.querySelector('[data-image-preview]');
    const error = field.querySelector('[data-image-error]');
    const remove = field.querySelector('[name=remove_image]');
    const current = preview.getAttribute('src');

    const show = (url) => {
        preview.src = url ?? '';
        preview.classList.toggle('hidden', !url);
    };

    input.addEventListener('change', async () => {
        error.classList.add('hidden');
        const [file] = input.files;
        if (!file) {
            show(current);
            return;
        }

        // The form waits until the picture is ready
        const buttons = input.form.querySelectorAll('[type=submit]');
        buttons.forEach((button) => (button.disabled = true));
        try {
            const small = await shrink(file);
            const files = new DataTransfer();
            files.items.add(small);
            input.files = files.files;
            show(URL.createObjectURL(small));
            if (remove) remove.checked = false;
        } catch {
            input.value = '';
            show(current);
            error.textContent = "This file can't be read as a picture. Choose a JPG, PNG or WebP.";
            error.classList.remove('hidden');
        } finally {
            buttons.forEach((button) => (button.disabled = false));
        }
    });
});
