/**
 * TZ Portfolio - Client Proofing: hearts and notes are saved while the client chooses.
 */
(() => {
    'use strict';

    const form = document.getElementById('tz-proof-form');
    const viewer = document.getElementById('tz-proof-viewer');
    const confirm = document.getElementById('tz-proof-confirm');

    if (!form || !viewer || !viewer.showModal) {
        return;
    }

    const texts = JSON.parse(form.dataset.texts);
    const limit = Number(form.dataset.limit);
    const open = form.dataset.open === '1';
    const photos = [...form.querySelectorAll('.tz-proof__photo')];
    const states = document.querySelectorAll('.tz-proof__state');
    const filters = form.querySelector('.tz-proof__filter');
    const none = form.querySelector('.tz-proof__none');
    const token = form.lastElementChild;
    let changes = {};
    let timer = 0;
    let saving = null;
    let filter = 'all';
    let current = null;

    document.body.classList.add('has-script');

    const fill = (text, ...values) => values.reduce((line, value, i) => line.replace(`%${i + 1}$s`, value).replace('%s', value), text);
    const heart = (photo) => photo.querySelector('[type="checkbox"]');
    const note = (photo) => photo.querySelector('textarea');
    const count = () => photos.filter((photo) => heart(photo).checked).length;
    const visible = () => photos.filter((photo) => !photo.hidden);

    const say = (text, error = false) => states.forEach((state) => {
        state.textContent = text;
        state.classList.toggle('is-error', error);
    });

    const send = async (extra = {}) => {
        const body = new FormData();
        const sent = changes;

        changes = {};
        body.append('data', JSON.stringify(sent));
        body.append(token.name, token.value);
        Object.entries(extra).forEach(([name, value]) => body.append(name, value));

        try {
            const response = await fetch(form.action, {method: 'POST', body, headers: {'X-Requested-With': 'XMLHttpRequest'}});
            const answer = await response.json();

            if (!answer.success) {
                throw new Error(answer.message);
            }

            return answer;
        } catch (error) {
            // Keep what is not stored for the next try
            Object.entries(sent).forEach(([id, change]) => {
                changes[id] = {...change, ...changes[id]};
            });

            throw error instanceof TypeError || error instanceof SyntaxError ? new Error(texts.ERROR_SAVE) : error;
        }
    };

    // One request after the other, so an old state never replaces a new one
    const save = async () => {
        clearTimeout(timer);
        timer = 0;

        while (saving) {
            await saving.catch(() => {});
        }

        if (!Object.keys(changes).length) {
            return;
        }

        say(texts.SAVING);
        saving = send();

        try {
            await saving;
            say(texts.SAVED);
        } finally {
            saving = null;
        }
    };

    const later = (wait) => {
        clearTimeout(timer);
        timer = setTimeout(() => save().catch((error) => {
            say(error.message, true);
            later(15000);
        }), wait);
    };

    const change = (photo, value, wait) => {
        const id = photo.dataset.photo;

        changes[id] = {...changes[id], ...value};
        later(wait);
    };

    const paint = () => {
        const chosen = count();

        document.querySelectorAll('.tz-proof__count').forEach((element) => {
            element.textContent = limit ? fill(texts.COUNT_LIMIT, chosen, limit) : fill(texts.COUNT, chosen);
        });
        photos.forEach((photo) => {
            const text = note(photo).value.trim();

            photo.classList.toggle('is-chosen', heart(photo).checked);
            photo.classList.toggle('has-note', text !== '');
            photo.querySelector('.tz-proof__name').dataset.note = text;
            photo.hidden = filter === 'chosen' && !heart(photo).checked && photo !== current;
        });

        if (none) {
            none.hidden = visible().length > 0;
        }

        if (current) {
            viewer.querySelector('.tz-proof__toggle').setAttribute('aria-pressed', String(heart(current).checked));
        }
    };

    const choose = (photo, chosen) => {
        if (chosen && limit && count() > limit) {
            heart(photo).checked = false;
            paint();
            say(fill(texts.ERROR_LIMIT, limit), true);

            return;
        }

        change(photo, {chosen}, 400);
        paint();
    };

    form.addEventListener('change', (event) => {
        if (event.target.matches('.tz-proof__photo [type="checkbox"]')) {
            choose(event.target.closest('.tz-proof__photo'), event.target.checked);
        }
    });

    /* All, or only the chosen photos */
    if (filters) {
        filters.hidden = false;
        filters.addEventListener('click', (event) => {
            const button = event.target.closest('button');

            if (button) {
                filter = button.dataset.filter;
                filters.querySelectorAll('button').forEach((other) => other.setAttribute('aria-pressed', String(other === button)));
                paint();
            }
        });
    }

    /* One photo */
    const image = viewer.querySelector('.tz-proof__stage img');
    const area = viewer.querySelector('textarea');
    const large = (photo) => photo.querySelector('.tz-proof__open').href;

    const show = (photo) => {
        const list = visible();
        const index = list.indexOf(photo);
        const name = photo.querySelector('.tz-proof__name span').textContent;

        current = photo;
        // The small one is already there
        image.style.background = `center / contain no-repeat url("${photo.querySelector('img').src}")`;
        image.removeAttribute('src');
        image.src = large(photo);
        image.alt = name;
        viewer.querySelector('.tz-proof__file').textContent = name;
        viewer.querySelector('.tz-proof__position').textContent = fill(texts.POSITION, index + 1, list.length);
        viewer.querySelector('.tz-proof__nav--prev').hidden = index < 1;
        viewer.querySelector('.tz-proof__nav--next').hidden = index > list.length - 2;
        area.value = note(photo).value;
        paint();

        if (list[index + 1]) {
            new Image().src = large(list[index + 1]);
        }
    };

    const step = (by) => {
        const list = visible();
        const next = list[list.indexOf(current) + by];

        if (next) {
            show(next);
        }
    };

    form.addEventListener('click', (event) => {
        const link = event.target.closest('.tz-proof__open');

        if (link && !event.ctrlKey && !event.metaKey && !event.shiftKey) {
            event.preventDefault();
            say('');
            show(link.closest('.tz-proof__photo'));
            viewer.showModal();
        }
    });

    viewer.querySelector('.tz-proof__nav--prev').addEventListener('click', () => step(-1));
    viewer.querySelector('.tz-proof__nav--next').addEventListener('click', () => step(1));
    viewer.querySelector('.tz-proof__close').addEventListener('click', () => viewer.close());
    viewer.querySelector('.tz-proof__toggle').addEventListener('click', () => {
        heart(current).checked = !heart(current).checked;
        choose(current, heart(current).checked);
    });
    viewer.addEventListener('close', () => {
        const link = current.querySelector('.tz-proof__open');

        current = null;
        paint();
        link.focus();
    });
    viewer.addEventListener('keydown', (event) => {
        if (event.target !== area && (event.key === 'ArrowLeft' || event.key === 'ArrowRight')) {
            step(event.key === 'ArrowLeft' ? -1 : 1);
        }
    });
    area.addEventListener('input', () => {
        if (open) {
            note(current).value = area.value;
            change(current, {note: area.value}, 1000);
        }
    });

    let touch = null;

    image.addEventListener('touchstart', (event) => {
        touch = event.touches.length === 1 ? event.touches[0].clientX : null;
    }, {passive: true});
    image.addEventListener('touchend', (event) => {
        const by = touch === null ? 0 : event.changedTouches[0].clientX - touch;

        if (Math.abs(by) > 50) {
            step(by > 0 ? -1 : 1);
        }
    });

    /* Send */
    if (confirm) {
        const problem = confirm.querySelector('[role="alert"]');
        const button = confirm.querySelector('[data-send]');

        form.addEventListener('submit', (event) => {
            event.preventDefault();

            if (!count()) {
                say(texts.ERROR_NONE, true);

                return;
            }

            problem.hidden = true;
            confirm.showModal();
        });
        confirm.querySelector('[data-close]').addEventListener('click', () => confirm.close());
        button.addEventListener('click', async () => {
            button.disabled = true;

            try {
                await save();
                await send({submit: 1, reply: document.getElementById('tz-proof-reply').value});
                window.location.reload();
            } catch (error) {
                problem.textContent = error.message;
                problem.hidden = false;
                button.disabled = false;
            }
        });
        window.addEventListener('beforeunload', (event) => {
            if (Object.keys(changes).length || saving) {
                event.preventDefault();
            }
        });
    }

    // Looking at photos can take longer than the session of the site
    setInterval(() => fetch(form.dataset.ping, {headers: {'X-Requested-With': 'XMLHttpRequest'}}).catch(() => {}), 240000);
    paint();
})();
