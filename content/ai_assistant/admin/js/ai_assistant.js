/* AI Assistant add-on: collects the project from the form, asks the server and puts chosen suggestions into the form. */
import { JoomlaEditor } from 'editor-api';

const options = Joomla.getOptions('tz_portfolio.ai_assistant', {});
const root = document.getElementById('tp-ai');
const PER_REQUEST = 8;
const IMAGE_SIZE = 1024;

const text = (key, value) => {
    const string = Joomla.Text._(`PLG_CONTENT_AI_ASSISTANT_JS_${key}`);
    return value === undefined ? string : string.replace('%s', () => value);
};
const byId = (id) => document.getElementById(id);
const status = root && root.querySelector('.tp-ai-status');
const result = (name) => root.querySelector(`[data-ai-result="${name}"]`);

let captions = [];

function say(message, type = 'info', target = null) {
    let box = status;

    // A message about a suggestion belongs next to its button
    if (target) {
        box = target.parentNode.querySelector('.tp-ai-done') || document.createElement('span');
        box.className = 'tp-ai-done';
        box.setAttribute('role', 'status');
        target.after(box);
        box.textContent = message;
        return;
    }

    box.hidden = !message;
    box.className = `tp-ai-status alert alert-${type}`;
    box.textContent = message;
}

/* The form of the project */

function readEditor(id) {
    const editor = JoomlaEditor.get(id);
    const field = byId(id);

    return editor ? editor.getValue() : (field ? field.value : '');
}

function writeEditor(id, html) {
    const editor = JoomlaEditor.get(id);
    const field = byId(id);

    if (editor) {
        editor.setValue(html);
    } else if (field) {
        field.value = html;
    }
}

function setField(field, value) {
    field.value = value;
    field.dispatchEvent(new Event('input', { bubbles: true }));
    field.dispatchEvent(new Event('change', { bubbles: true }));
}

function chosen(id) {
    const select = byId(id);

    return select && select.selectedOptions
        ? [...select.selectedOptions].map((option) => option.textContent.replace(/^[\s\-–|]+/, '').trim()).filter(Boolean).join(', ') : '';
}

function valueOf(group) {
    const values = [];

    group.querySelectorAll('input, select, textarea').forEach((field) => {
        if (!field.name || field.disabled) {
            return;
        }

        if (field.tagName === 'SELECT') {
            [...field.selectedOptions].filter((option) => option.value !== '').forEach((option) => values.push(option.textContent.trim()));
        } else if (field.type === 'checkbox' || field.type === 'radio') {
            const label = field.checked && (group.querySelector(`label[for="${CSS.escape(field.id)}"]`) || field.closest('label'));

            if (label) {
                values.push(label.textContent.trim());
            }
        } else if (['text', 'number', 'date', 'url', 'textarea'].includes(field.type) && !/\.(jpe?g|png|gif|webp|avif|svg|pdf|zip)\b/i.test(field.value)) {
            // A parsed document runs no scripts and loads no images
            const content = new DOMParser().parseFromString(readEditor(field.id) || field.value, 'text/html');

            values.push(content.body.textContent.replace(/\s+/g, ' ').trim());
        }
    });

    return [...new Set(values.filter(Boolean))].join(', ');
}

/* The extra fields and the short fields of the Case Study add-on go into the notes, where the user sees what is sent. */
function addFields() {
    const notes = byId('tp-ai-notes');
    const lines = notes.value.split('\n');

    document.querySelectorAll('#tztabsFields .control-group, #tztabsaddonsplg_content_case_study .control-group').forEach((group) => {
        // A field with several inputs is one line
        const label = !group.parentNode.closest('.control-group') && group.querySelector('.control-label');
        const value = label && valueOf(group);

        if (value) {
            lines.push(`${label.textContent.replace(/\*\s*$/, '').trim()}: ${value}`);
        }
    });

    setField(notes, [...new Set(lines)].join('\n').trim());
    notes.focus();
}

function material() {
    const data = new FormData();

    data.append('title', byId('jform_title') ? byId('jform_title').value : '');
    data.append('category', chosen('jform_catid'));
    data.append('tags', chosen('jform_tags'));
    data.append('language', byId('jform_language') ? byId('jform_language').value : '');
    data.append('text', readEditor('jform_articletext').slice(0, 100000));
    data.append('notes', byId('tp-ai-notes').value);
    data.append(Joomla.getOptions('csrf.token', ''), '1');

    return data;
}

/* Images */

function mainImage() {
    const caption = byId('jform_media_image_caption');
    const upload = byId('jform_media_image_url_client');
    const server = byId('jform_media_image_url_server');
    const remove = byId('jform_media_image_url_remove');

    if (!caption || !upload) {
        return null;
    }

    if (upload.files.length) {
        return { source: upload.files[0], field: caption };
    }

    if (server && server.value) {
        return { source: options.root + encodeURI(server.value.split('#')[0]), field: caption };
    }

    const current = upload.closest('.controls').querySelector('.tp-image-preview img');

    return current && !(remove && remove.checked) ? { source: current.src, field: caption } : null;
}

function images() {
    const list = [mainImage()];

    document.querySelectorAll('#image_gallery_files li.media').forEach((row) => {
        const image = row.querySelector('img');
        const field = row.querySelector('[name="image_gallery_image_title[]"]');

        if (image && field) {
            list.push({ source: image.src, field });
        }
    });

    return list.filter((item) => item && !(byId('tp-ai-empty').checked && item.field.value.trim()));
}

/* A small JPEG is enough to describe an image, and keeps the request cheap. */
async function shrink(source) {
    const url = source instanceof Blob ? URL.createObjectURL(source) : source;

    try {
        const image = new Image();
        image.src = url;
        await image.decode();

        const scale = Math.min(1, IMAGE_SIZE / Math.max(image.naturalWidth, image.naturalHeight));
        const canvas = document.createElement('canvas');
        canvas.width = Math.max(1, Math.round(image.naturalWidth * scale));
        canvas.height = Math.max(1, Math.round(image.naturalHeight * scale));

        const context = canvas.getContext('2d');
        context.fillStyle = '#fff';
        context.fillRect(0, 0, canvas.width, canvas.height);
        context.drawImage(image, 0, 0, canvas.width, canvas.height);

        return {
            blob: await new Promise((resolve, reject) => {
                canvas.toBlob((blob) => (blob ? resolve(blob) : reject(new Error())), 'image/jpeg', 0.82);
            }),
            preview: canvas.toDataURL('image/jpeg', 0.6),
        };
    } finally {
        if (url !== source) {
            URL.revokeObjectURL(url);
        }
    }
}

/* Requests */

async function ask(kind, data) {
    data.append('kind', kind);

    let answer;

    try {
        const response = await fetch(options.url, { method: 'POST', body: data, credentials: 'same-origin' });
        answer = await response.json();
    } catch (error) {
        throw new Error(text('FAILED'));
    }

    if (!answer.success) {
        throw new Error(answer.message || text('FAILED'));
    }

    return answer.data;
}

async function askCaptions() {
    const list = images();
    const ready = [];
    let failed = 0;

    for (const item of list) {
        try {
            ready.push({ ...item, ...await shrink(item.source) });
        } catch (error) {
            failed += 1;
        }
    }

    if (!ready.length) {
        throw new Error(failed ? text('IMAGE_FAILED', failed) : text('NO_IMAGES'));
    }

    captions = [];

    try {
        for (let i = 0; i < ready.length; i += PER_REQUEST) {
            const part = ready.slice(i, i + PER_REQUEST);
            const data = material();

            part.forEach((item, index) => data.append('images[]', item.blob, `${index}.jpg`));
            const answer = await ask('captions', data);
            part.forEach((item, index) => captions.push({ ...item, caption: answer[index] || '' }));
        }
    } finally {
        // Captions of earlier requests are paid for, so they stay when a later one fails
        captions = captions.filter((item) => item.caption);

        if (captions.length) {
            showCaptions();
        }
    }

    return failed ? text('IMAGE_FAILED', failed) : '';
}

/* Suggestions */

function show(name) {
    const box = result(name);

    root.querySelectorAll('.tp-ai-result').forEach((other) => { other.hidden = other !== box; });
    box.querySelectorAll('.tp-ai-done').forEach((done) => done.remove());
    box.querySelector('h3').focus({ preventScroll: true });
    box.scrollIntoView({ block: 'nearest', behavior: 'smooth' });
}

function showCaptions() {
    const list = root.querySelector('.tp-ai-images');

    list.replaceChildren(...captions.map((item, index) => {
        const row = document.createElement('li');
        const image = document.createElement('img');
        const body = document.createElement('div');
        const field = document.createElement('textarea');
        const label = document.createElement('label');
        const check = document.createElement('input');
        const before = item.field.value.trim();

        image.src = item.preview;
        image.alt = '';
        field.className = 'form-control';
        field.rows = 2;
        field.value = item.caption;
        field.setAttribute('aria-label', text('CAPTION_OF', index + 1));
        body.append(field);

        if (before) {
            const now = document.createElement('div');
            now.className = 'form-text';
            now.textContent = text('NOW', before);
            body.append(now);
        }

        check.type = 'checkbox';
        check.className = 'form-check-input';
        check.checked = true;
        label.append(check, ` ${text('USE')}`);
        row.append(image, body, label);

        return row;
    }));

    show('captions');
}

function count() {
    root.querySelector('[data-ai-count]').textContent = text('CHARACTERS', byId('tp-ai-meta').value.length);
}

function showDescription(answer) {
    byId('tp-ai-meta').value = answer.meta;
    byId('tp-ai-intro').value = answer.intro;
    count();
    show('description');
}

function parts() {
    return [...root.querySelectorAll('[data-ai-part]')].map((part) => ({
        name: part.dataset.aiPart,
        heading: part.querySelector('[data-ai-heading]'),
        text: part.querySelector('[data-ai-text]'),
        editor: `jform_content_case_study_${part.dataset.aiPart}`,
    }));
}

function showCaseStudy(answer) {
    parts().forEach((part) => {
        part.heading.value = answer[part.name].heading;
        part.text.value = answer[part.name].text;
    });

    // With the Case Study add-on the headings come from that add-on
    const tab = parts().every((part) => byId(part.editor));

    parts().forEach((part) => { part.heading.hidden = tab; });
    root.querySelector('[data-ai-use="case_study"]').hidden = !tab;
    root.querySelector('[data-ai-use="text"]').hidden = tab;
    show('case_study');
}

function html(plain, heading = '') {
    const holder = document.createElement('div');

    if (heading.trim()) {
        const title = document.createElement('h2');
        title.textContent = heading.trim();
        holder.append(title);
    }

    plain.split(/\n\s*\n/).map((part) => part.trim()).filter(Boolean).forEach((part) => {
        const paragraph = document.createElement('p');
        paragraph.textContent = part;
        holder.append(paragraph);
    });

    return holder.innerHTML;
}

const use = {
    captions() {
        root.querySelectorAll('.tp-ai-images li').forEach((row, index) => {
            const { field } = captions[index];

            if (row.querySelector('input').checked && field.isConnected) {
                setField(field, row.querySelector('textarea').value.replace(/\s+/g, ' ').trim());
            }
        });
    },
    meta() {
        setField(byId('jform_metadesc'), byId('tp-ai-meta').value.replace(/\s+/g, ' ').trim());
    },
    intro() {
        writeEditor('jform_articletext', html(byId('tp-ai-intro').value) + readEditor('jform_articletext'));
    },
    case_study() {
        // Text that is already there stays above the draft
        parts().forEach((part) => writeEditor(part.editor, readEditor(part.editor) + html(part.text.value)));
    },
    text() {
        writeEditor('jform_articletext', readEditor('jform_articletext')
            + parts().map((part) => (part.text.value.trim() ? html(part.text.value, part.heading.value) : '')).join(''));
    },
};

async function run(button) {
    const kind = button.dataset.aiKind;
    const buttons = root.querySelectorAll('[data-ai-kind]');

    buttons.forEach((other) => { other.disabled = true; });
    root.setAttribute('aria-busy', 'true');
    say(text('WORKING'));

    try {
        if (kind === 'captions') {
            const note = await askCaptions();
            say(note, 'warning');
        } else {
            const answer = await ask(kind, material());
            say('');
            (kind === 'description' ? showDescription : showCaseStudy)(answer);
        }
    } catch (error) {
        say(error.message, 'danger');
    } finally {
        root.removeAttribute('aria-busy');
        buttons.forEach((other) => { other.disabled = false; });
    }
}

if (root) {
    root.addEventListener('click', (event) => {
        const button = event.target.closest('button');

        if (!button) {
            return;
        }

        if (button.dataset.aiKind) {
            run(button);
        } else if (button.dataset.aiUse) {
            use[button.dataset.aiUse]();
            say(text('ADDED'), 'success', button);
        } else if ('aiFields' in button.dataset) {
            addFields();
        }
    });

    // The fields of the tab have no names, so they are not saved. Enter must not save the project either.
    root.addEventListener('keydown', (event) => {
        if (event.key === 'Enter' && event.target.matches('input')) {
            event.preventDefault();
        }
    });

    byId('tp-ai-meta').addEventListener('input', count);
}
