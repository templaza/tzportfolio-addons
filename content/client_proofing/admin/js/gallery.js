/**
 * TZ Portfolio - Client Proofing: makes the photos smaller in the browser and sends them one by one.
 * The original files stay on this computer.
 */
(() => {
    'use strict';

    const root = document.getElementById('proofing-photos');
    const options = Joomla.getOptions('tz-client-proofing');
    const text = (key) => Joomla.Text._(`PLG_CONTENT_CLIENT_PROOFING_${key}`);

    document.querySelectorAll('[data-copy]').forEach((button) => button.addEventListener('click', async () => {
        const input = document.getElementById(button.dataset.copy);

        input.select();

        try {
            await navigator.clipboard.writeText(input.value);
        } catch (error) {
            // A site without HTTPS has no clipboard
            document.execCommand('copy');
        }

        button.textContent = text('COPIED');
    }));

    if (!root || !options) {
        return;
    }

    const input = root.querySelector('[type="file"]');
    const list = root.querySelector('[data-list]');
    const state = root.querySelector('[data-state]');
    const problems = root.querySelector('[data-problems]');
    const progress = root.querySelector('[data-progress]');
    const number = root.querySelector('[data-count]');
    let busy = false;

    const post = async (task, fields) => {
        const body = new FormData();

        body.append(options.token, '1');
        Object.entries(fields).forEach(([name, value]) => body.append(name, value));

        let answer;

        try {
            answer = await (await fetch(root.dataset.tasks + task, {method: 'POST', body, headers: {'X-Requested-With': 'XMLHttpRequest'}})).json();
        } catch (error) {
            throw new Error(text('ERROR_UPLOAD'));
        }

        if (!answer.success) {
            throw new Error(answer.message || text('ERROR_UPLOAD'));
        }

        return answer;
    };

    const shrink = async (file) => {
        const url = URL.createObjectURL(file);

        try {
            const image = new Image();

            image.src = url;
            await image.decode();

            const scale = Math.min(1, options.edge / Math.max(image.naturalWidth, image.naturalHeight));
            const canvas = document.createElement('canvas');

            canvas.width = Math.max(1, Math.round(image.naturalWidth * scale));
            canvas.height = Math.max(1, Math.round(image.naturalHeight * scale));

            const context = canvas.getContext('2d');

            context.fillStyle = '#fff';
            context.fillRect(0, 0, canvas.width, canvas.height);
            context.imageSmoothingQuality = 'high';
            context.drawImage(image, 0, 0, canvas.width, canvas.height);

            const blob = await new Promise((resolve) => {
                canvas.toBlob(resolve, 'image/jpeg', 0.9);
            });

            if (!blob) {
                throw new Error();
            }

            return blob;
        } catch (error) {
            throw new Error(text('ERROR_IMAGE'));
        } finally {
            URL.revokeObjectURL(url);
        }
    };

    const add = (photo) => {
        const item = document.createElement('li');
        const image = document.createElement('img');
        const name = document.createElement('div');

        item.dataset.photo = photo.id;
        item.style.width = '160px';
        image.src = `${root.dataset.tasks}photo&photo=${photo.id}`;
        image.alt = '';
        image.width = 160;
        image.height = 120;
        image.className = 'rounded';
        image.style.objectFit = 'cover';
        name.className = 'small text-break';
        name.textContent = photo.name;
        item.append(image, name);
        list.append(item);
        number.textContent = list.children.length;
    };

    input.addEventListener('change', async () => {
        const files = [...input.files].sort((a, b) => a.name.localeCompare(b.name, undefined, {numeric: true}));
        let done = 0;

        busy = true;
        input.disabled = true;
        problems.replaceChildren();
        progress.hidden = false;

        for (const [i, file] of files.entries()) {
            state.textContent = text('UPLOADING').replace('%1$s', i + 1).replace('%2$s', files.length);
            progress.firstElementChild.style.width = `${(i / files.length) * 100}%`;

            try {
                add(await post('upload', {photo: await shrink(file), name: file.name}));
                done += 1;
            } catch (error) {
                const line = document.createElement('li');

                line.textContent = `${file.name}: ${error.message}`;
                problems.append(line);
            }
        }

        busy = false;
        input.disabled = false;
        input.value = '';
        progress.hidden = true;
        state.textContent = text('UPLOADED').replace('%s', done);
    });

    list.addEventListener('click', async (event) => {
        const button = event.target.closest('[data-remove]');

        if (!button || !window.confirm(text('CONFIRM_REMOVE'))) {
            return;
        }

        const item = button.closest('li');

        button.disabled = true;

        try {
            await post('remove', {photo: item.dataset.photo});
            item.remove();
            number.textContent = list.children.length;
        } catch (error) {
            button.disabled = false;
            state.textContent = error.message;
        }
    });

    window.addEventListener('beforeunload', (event) => {
        if (busy) {
            event.preventDefault();
        }
    });
})();
