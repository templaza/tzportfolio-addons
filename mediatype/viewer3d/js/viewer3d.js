/* 3D / 360 viewer: loads the library and the file of a project when a visitor starts it. */

const vendor = new URL('../vendor/', import.meta.url);
const text = (key, ...values) => values.reduce(
    (string, value, index) => string.replace(`%${index + 1}$s`, () => value).replace('%s', () => value),
    Joomla.Text._(`PLG_MEDIATYPE_VIEWER3D_JS_${key}`),
);
const still = () => window.matchMedia('(prefers-reduced-motion: reduce)').matches;

let pannellum;

function loadPannellum() {
    pannellum = pannellum || new Promise((resolve, reject) => {
        const style = document.createElement('link');
        const script = document.createElement('script');

        style.rel = 'stylesheet';
        style.href = new URL('pannellum/pannellum.css', vendor);
        script.src = new URL('pannellum/pannellum.js', vendor);
        script.onload = () => resolve(window.pannellum);
        script.onerror = () => {
            pannellum = null;
            reject(new Error(text('FAILED')));
        };
        document.head.append(style, script);
    });

    return pannellum;
}

function loadImage(url) {
    return new Promise((resolve, reject) => {
        const image = new Image();

        image.onload = () => resolve(image);
        image.onerror = () => reject(new Error(text('FAILED')));
        image.src = url;
    });
}

function toCanvas(image, width, height, background = '') {
    const canvas = document.createElement('canvas');
    const context = canvas.getContext('2d');

    canvas.width = Math.round(width);
    canvas.height = Math.round(height);

    if (background) {
        context.fillStyle = background;
        context.fillRect(0, 0, canvas.width, canvas.height);
    }

    return { canvas, context, draw: (...args) => context.drawImage(image, ...args) };
}

/** Largest texture of this device, 0 without WebGL. */
function textureSize() {
    const gl = document.createElement('canvas').getContext('webgl');
    const size = gl ? gl.getParameter(gl.MAX_TEXTURE_SIZE) : 0;

    if (gl && gl.getExtension('WEBGL_lose_context')) {
        gl.getExtension('WEBGL_lose_context').loseContext();
    }

    return size;
}

/*
 * Each viewer returns capture(width), which draws the current view, and destroy().
 */

async function showModel(stage, config, progress) {
    if (!textureSize()) {
        throw new Error(text('NO_WEBGL'));
    }

    await import(new URL('model-viewer/model-viewer.min.js', vendor));

    const ModelViewer = customElements.get('model-viewer');
    const viewer = document.createElement('model-viewer');

    // The library would take these from another server
    ModelViewer.dracoDecoderLocation = new URL('model-viewer/draco/', vendor).href;
    ModelViewer.ktx2TranscoderLocation = new URL('model-viewer/basis/', vendor).href;
    ModelViewer.meshoptDecoderLocation = new URL('model-viewer/meshopt.js', vendor).href;

    viewer.setAttribute('alt', config.title);
    viewer.setAttribute('camera-controls', '');
    viewer.setAttribute('touch-action', 'pan-y');
    viewer.setAttribute('environment-image', 'neutral');
    viewer.setAttribute('shadow-intensity', '1');
    viewer.setAttribute('interaction-prompt', 'none');
    viewer.setAttribute('camera-orbit', config.view || '25deg 75deg 105%');
    viewer.setAttribute('loading', 'eager');
    viewer.toggleAttribute('disable-zoom', !config.zoom);
    viewer.toggleAttribute('auto-rotate', config.rotate && !still());

    if (config.ar) {
        viewer.setAttribute('ar', '');
        viewer.setAttribute('ar-modes', 'webxr scene-viewer quick-look');
    }

    // Until somebody touches it
    viewer.addEventListener('camera-change', (event) => {
        if (event.detail.source === 'user-interaction') {
            viewer.removeAttribute('auto-rotate');
        }
    });

    await new Promise((resolve, reject) => {
        viewer.addEventListener('load', resolve, { once: true });
        viewer.addEventListener('error', () => reject(new Error(text('FAILED'))), { once: true });
        viewer.addEventListener('progress', (event) => progress(event.detail.totalProgress));
        viewer.src = config.files[0];
        stage.replaceChildren(viewer);
    });

    return {
        focus: viewer.shadowRoot.querySelector('.userInput') || viewer,
        view: () => {
            const { theta, phi, radius } = viewer.getCameraOrbit();

            return `${theta.toFixed(3)}rad ${phi.toFixed(3)}rad ${radius.toFixed(3)}m`;
        },
        capture: async (width, background) => {
            await viewer.updateComplete;
            const image = await loadImage(viewer.toDataURL('image/png'));
            const scale = Math.min(1, width / image.naturalWidth);
            const target = toCanvas(image, image.naturalWidth * scale, image.naturalHeight * scale, background);

            target.draw(0, 0, target.canvas.width, target.canvas.height);

            return target.canvas;
        },
        destroy: () => viewer.remove(),
    };
}

async function showPanorama(stage, config) {
    const [library, image] = await Promise.all([loadPannellum(), loadImage(config.files[0])]);
    const limit = textureSize();

    if (!limit) {
        throw new Error(text('NO_WEBGL'));
    }

    // One texture holds half of the width. A photo that is too large for the device is made smaller.
    const scale = Math.min(1, (limit * 2) / image.naturalWidth, limit / image.naturalHeight);
    const small = scale < 1 ? toCanvas(image, Math.floor(image.naturalWidth * scale), Math.floor(image.naturalHeight * scale)) : null;
    const holder = document.createElement('div');
    const view = config.view ? config.view.split(' ').map(Number) : [0, 0, 100];

    if (small) {
        small.draw(0, 0, small.canvas.width, small.canvas.height);
    }

    stage.replaceChildren(holder);

    const viewer = await new Promise((resolve, reject) => {
        const panorama = library.viewer(holder, {
            type: 'equirectangular',
            panorama: small ? small.canvas : config.files[0],
            dynamic: Boolean(small),
            autoLoad: true,
            autoRotate: config.rotate && !still() ? -3 : false,
            showControls: config.controls !== false,
            mouseZoom: config.zoom,
            keyboardZoom: config.zoom,
            showZoomCtrl: config.zoom,
            pitch: view[0],
            yaw: view[1],
            hfov: view[2],
            strings: { loadingLabel: text('LOADING'), genericWebGLError: text('NO_WEBGL'), fileAccessError: text('FAILED'), unknownError: text('FAILED') },
        });

        panorama.on('load', () => resolve(panorama));
        panorama.on('error', () => reject(new Error(text('FAILED'))));
    });

    // The library turns again after a pause
    const stop = () => viewer.stopAutoRotate();

    ['pointerdown', 'wheel', 'keydown'].forEach((name) => holder.addEventListener(name, stop, { passive: true }));

    const surface = holder.querySelector('.pnlm-ui') ? holder : stage;

    surface.setAttribute('role', 'application');
    surface.setAttribute('aria-label', text('PANORAMA', config.title));
    [['.pnlm-zoom-in', 'ZOOM_IN', 1], ['.pnlm-zoom-out', 'ZOOM_OUT', -1], ['.pnlm-fullscreen-toggle-button', 'FULLSCREEN', 0]].forEach(([selector, key]) => {
        const button = holder.querySelector(selector);

        if (button) {
            button.setAttribute('role', 'button');
            button.setAttribute('aria-label', text(key));
            button.title = text(key);
        }
    });

    return {
        focus: holder,
        view: () => [viewer.getPitch(), viewer.getYaw(), viewer.getHfov()].map((value) => value.toFixed(2)).join(' '),
        capture: async (width) => {
            viewer.resize();

            const picture = await loadImage(viewer.getRenderer().render(
                (viewer.getPitch() * Math.PI) / 180,
                (viewer.getYaw() * Math.PI) / 180,
                (viewer.getHfov() * Math.PI) / 180,
                { returnImage: true },
            ));
            const ratio = Math.min(1, width / picture.naturalWidth);
            const target = toCanvas(picture, picture.naturalWidth * ratio, picture.naturalHeight * ratio);

            target.draw(0, 0, target.canvas.width, target.canvas.height);

            return target.canvas;
        },
        destroy: () => {
            viewer.destroy();
            holder.remove();
        },
    };
}

async function showSpin(stage, config, progress) {
    let loaded = 0;
    const frames = await Promise.all(config.files.map((url) => loadImage(url).then((image) => {
        loaded += 1;
        progress(loaded / config.files.length);

        return image;
    })));

    const total = frames.length;
    const box = document.createElement('div');
    let current = config.start || 0;
    let timer = 0;
    let drag = null;

    const show = (index) => {
        current = ((Math.round(index) % total) + total) % total;
        box.replaceChildren(frames[current]);
        box.setAttribute('aria-valuenow', current + 1);
        box.setAttribute('aria-valuetext', text('FRAME', current + 1, total));
    };
    const stop = () => window.clearInterval(timer);

    box.className = 'tp-3d-spin';
    box.tabIndex = 0;
    box.setAttribute('role', 'slider');
    box.setAttribute('aria-label', text('TURN', config.title));
    box.setAttribute('aria-valuemin', 1);
    box.setAttribute('aria-valuemax', total);
    frames.forEach((image) => {
        image.alt = '';
        image.draggable = false;
    });

    box.addEventListener('pointerdown', (event) => {
        stop();
        drag = { x: event.clientX, from: current };
        box.setPointerCapture(event.pointerId);
    });
    box.addEventListener('pointermove', (event) => {
        if (drag) {
            // One turn for the width of the viewer
            show(drag.from - ((event.clientX - drag.x) / box.clientWidth) * total);
        }
    });
    ['pointerup', 'pointercancel'].forEach((name) => box.addEventListener(name, () => { drag = null; }));
    box.addEventListener('keydown', (event) => {
        const step = { ArrowLeft: -1, ArrowDown: -1, ArrowRight: 1, ArrowUp: 1 }[event.key];

        if (step) {
            event.preventDefault();
            stop();
            show(current + step);
        }
    });

    show(current);
    stage.replaceChildren(box);

    if (config.rotate && !still()) {
        // A turn takes six seconds
        timer = window.setInterval(() => show(current + 1), Math.max(40, 6000 / total));
    }

    return {
        focus: box,
        capture: async (width, background) => {
            const image = frames[current];
            const ratio = box.clientWidth / box.clientHeight;
            const high = Math.min(image.naturalHeight, width / ratio);
            const target = toCanvas(image, high * ratio, high, background);
            const scale = Math.min(target.canvas.width / image.naturalWidth, target.canvas.height / image.naturalHeight);
            const size = [image.naturalWidth * scale, image.naturalHeight * scale];

            target.draw((target.canvas.width - size[0]) / 2, (target.canvas.height - size[1]) / 2, ...size);

            return target.canvas;
        },
        destroy: () => {
            stop();
            box.remove();
        },
    };
}

/**
 * Shows the files of config in the element.
 *
 * @param {HTMLElement} root   An element with .tp-3d-stage and .tp-3d-message
 * @param {Object}      config type, files, start, view, title, rotate, zoom, ar
 */
export async function mount(root, config) {
    const stage = root.querySelector('.tp-3d-stage');
    const message = root.querySelector('.tp-3d-message');
    const say = (words) => {
        message.textContent = words;
        message.hidden = !words;
    };
    const progress = (part) => {
        if (root.classList.contains('is-loading')) {
            say(`${text('LOADING')} ${Math.round(part * 100)}%`);
        }
    };

    root.classList.remove('is-running');
    root.classList.add('is-loading');
    say(text('LOADING'));

    try {
        const poster = root.querySelector('.tp-3d-poster');
        const viewer = await { model: showModel, panorama: showPanorama, spin: showSpin }[config.type](stage, config, progress);

        root.classList.add('is-running');
        say('');

        if (poster) {
            poster.setAttribute('aria-hidden', 'true');
        }

        return viewer;
    } catch (error) {
        stage.replaceChildren();
        say(error.message || text('FAILED'));

        throw error;
    } finally {
        root.classList.remove('is-loading');
    }
}

function init(root) {
    const config = JSON.parse(root.getAttribute('data-tp-3d'));
    const button = root.querySelector('.tp-3d-start');

    const start = async (focus) => {
        button.hidden = true;

        try {
            const viewer = await mount(root, config);

            if (focus) {
                viewer.focus.focus({ preventScroll: true });
            }
        } catch (error) {
            // The message stays, with the main image behind it
        }
    };

    if (!config.auto) {
        button.addEventListener('click', () => start(true));
        return;
    }

    const observer = new IntersectionObserver((entries) => {
        if (entries.some((entry) => entry.isIntersecting)) {
            observer.disconnect();
            start(false);
        }
    }, { rootMargin: '200px' });

    observer.observe(root);
}

document.querySelectorAll('[data-tp-3d]').forEach(init);
