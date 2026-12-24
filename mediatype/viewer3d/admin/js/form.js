/* 3D / 360 viewer in the form of a project: a preview, and a picture of it as the main image. */
import { mount } from '../../js/viewer3d.js';

const options = Joomla.getOptions('tz_portfolio.viewer3d', {});
const row = document.getElementById('tp-3d-form');
const field = (name) => document.getElementById(`jform_media_viewer3d_${name}`);
const text = (key, value) => Joomla.Text._(`PLG_MEDIATYPE_VIEWER3D_JS_${key}`).replace('%s', () => value);
const MAIN_WIDTH = 1600;

let viewer = null;
let shown = '';
let objectUrl = '';
let queue = Promise.resolve();
let saved = {};

function clean(path) {
    const file = path.split('#')[0].trim();

    return file ? options.root + file.replace(/^\/+/, '').split('/').map((part) => encodeURIComponent(decodeURIComponent(part))).join('/') : '';
}

function source() {
    const type = field('type').value;

    if (type === 'model') {
        const [file] = field('model_file').files;

        if (file) {
            objectUrl = objectUrl || URL.createObjectURL(file);
            return { type, url: objectUrl };
        }

        return { type, url: /\.glb$/i.test(field('model').value.trim()) ? clean(field('model').value) : '' };
    }

    return { type, url: clean(field('image').value) };
}

/* The other photos of a turntable are found on the server after saving. The first one is enough for the preview. */
function preview(url) {
    const image = document.createElement('img');

    return new Promise((resolve, reject) => {
        image.onload = () => {
            row.querySelector('.tp-3d-stage').replaceChildren(image);
            resolve({
                capture: async (width) => {
                    const canvas = document.createElement('canvas');
                    const scale = Math.min(1, width / image.naturalWidth);

                    canvas.width = Math.round(image.naturalWidth * scale);
                    canvas.height = Math.round(image.naturalHeight * scale);
                    canvas.getContext('2d').drawImage(image, 0, 0, canvas.width, canvas.height);

                    return canvas;
                },
                view: () => '',
                destroy: () => image.remove(),
            });
        };
        image.onerror = reject;
        image.alt = '';
        image.src = url;
    });
}

async function update() {
    const { type, url } = source();
    const button = row.querySelector('button');

    if (`${type} ${url}` === shown) {
        return;
    }

    shown = `${type} ${url}`;

    if (viewer) {
        viewer.destroy();
        viewer = null;
    }

    row.querySelector('.tp-3d-stage').replaceChildren();
    row.querySelector('.tp-3d-message').hidden = true;
    row.hidden = !url;
    button.hidden = type === 'spin';
    button.disabled = true;

    // The viewers measure their box, so it has to be visible
    if (!url || !row.offsetParent) {
        shown = url ? '' : shown;
        return;
    }

    // The view that was saved belongs to one file
    const view = type === saved.type && url === saved.url ? saved.view : '';

    field('view').value = view;

    try {
        viewer = type === 'spin' ? await preview(url) : await mount(row.querySelector('.tp-3d'), {
            type, files: [url], view, title: '', rotate: false, zoom: true, ar: false, controls: false,
        });

        button.disabled = false;

        if (!hasMainImage()) {
            await capture();
        }
    } catch (error) {
        // The box says what is wrong
    }
}

/* One after the other: a file that loads slowly must not cover the next one. */
function refresh() {
    queue = queue.then(update);
}

function mainImage() {
    return {
        upload: document.getElementById('jform_media_image_url_client'),
        server: document.getElementById('jform_media_image_url_server'),
        stored: document.getElementById('jform_media_image_url'),
    };
}

function hasMainImage() {
    const { upload, server, stored } = mainImage();

    return !upload || upload.files.length > 0 || Boolean(server && server.value) || Boolean(stored && stored.value);
}

async function capture() {
    const { upload, server } = mainImage();
    const root = row.querySelector('.tp-3d');

    if (!viewer || !upload) {
        return;
    }

    // Drawn larger than the preview for a moment, so the image is sharp in the page. A model is only drawn
    // inside the window, and the preview can be further down.
    const stage = root.querySelector('.tp-3d-stage');
    const width = MAIN_WIDTH / window.devicePixelRatio;

    stage.classList.add('is-captured');
    stage.style.width = `${width}px`;
    stage.style.height = `${(width * root.clientHeight) / root.clientWidth}px`;
    await new Promise((resolve) => { window.setTimeout(resolve, 600); });

    try {
        const canvas = await viewer.capture(MAIN_WIDTH, '#f4f4f5');
        const view = viewer.view();
        const blob = await new Promise((resolve) => { canvas.toBlob(resolve, 'image/jpeg', 0.88); });
        const files = new DataTransfer();

        files.items.add(new File([blob], 'view.jpg', { type: 'image/jpeg' }));
        upload.files = files.files;
        upload.dispatchEvent(new Event('change', { bubbles: true }));

        if (server) {
            server.value = '';
        }

        // Visitors start with the view of the image
        field('view').value = view;
        row.querySelector('.tp-3d-done').textContent = text('CAPTURED');
    } finally {
        stage.classList.remove('is-captured');
        stage.removeAttribute('style');
    }
}

if (row && field('type')) {
    saved = { ...source(), view: field('view').value };

    field('model_file').addEventListener('change', () => {
        const [file] = field('model_file').files;

        if (objectUrl) {
            URL.revokeObjectURL(objectUrl);
            objectUrl = '';
        }

        if (file && options.limit && file.size > options.limit) {
            field('model_file').value = '';
            Joomla.renderMessages({ warning: [text('TOO_LARGE', options.size)] });
        }

        refresh();
    });

    ['type', 'model', 'image'].forEach((name) => field(name).addEventListener('change', refresh));
    row.querySelector('button').addEventListener('click', capture);

    // The tab may open later
    new IntersectionObserver(refresh).observe(field('type').closest('.control-group'));
}
