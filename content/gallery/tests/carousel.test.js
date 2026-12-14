const assert = require('node:assert/strict');
const fs = require('node:fs');
const path = require('node:path');
const test = require('node:test');
const vm = require('node:vm');

const source = fs.readFileSync(path.join(__dirname, '../js/carousel.js'), 'utf8');

function createFixture(withResizeObserver = false) {
    let now = 0;
    let nextTimer = 0;
    const timers = new Map();
    const documentListeners = new Map();
    const windowListeners = new Map();

    class Element {
        constructor(type, parent = null, direction = null) {
            this.type = type;
            this.parent = parent;
            this.direction = direction;
            this.isConnected = true;
            this.hovered = false;
            this.focusWithin = false;
            this.focused = false;
            this.children = [];
            this.attributes = new Map();
            this.style = {};
            this.width = 0;
            this.textDirection = 'ltr';
        }

        matches(selector) {
            if (selector === '.gallery-listing') return this.type === 'slide';
            if (selector === ':hover') return this.hovered;
            if (selector === ':focus-within') return this.focusWithin;
            if (selector === ':focus') return this.focused;
            return false;
        }

        closest(selector) {
            let element = this;
            while (element) {
                if (selector === 'a[uk-slider-item]' && element.type === 'link') return element;
                if (selector === '.tz_portfolio_gallery.carousel-container[uk-slider]' && element.type === 'carousel') return element;
                element = element.parent;
            }
            return null;
        }

        getAttribute(name) {
            return name === 'uk-slider-item' ? this.direction : this.attributes.get(name) ?? null;
        }

        setAttribute(name, value) {
            this.attributes.set(name, value);
        }

        removeAttribute(name) {
            this.attributes.delete(name);
        }

        appendChild(child) {
            child.parent = this;
            this.children.push(child);
            return child;
        }

        remove() {
            if (this.parent) {
                this.parent.children = this.parent.children.filter(child => child !== this);
                this.parent = null;
            }
        }

        cloneNode(deep) {
            const clone = new Element(this.type);
            clone.attributes = new Map(this.attributes);
            if (deep) this.children.forEach(child => clone.appendChild(child.cloneNode(true)));
            return clone;
        }

        querySelector(selector) {
            return selector === '.gallery-inner' ? this.children.find(child => child.type === 'inner') : null;
        }

        querySelectorAll(selector) {
            return this.children.flatMap(child => [
                ...(selector === '[id]' && child.attributes.has('id') ? [child] : []),
                ...child.querySelectorAll(selector),
            ]);
        }

        getBoundingClientRect() {
            return {width: this.width};
        }
    }

    const carousel = new Element('carousel');
    const list = carousel.appendChild(new Element('list'));
    list.width = 900;
    const slides = Array.from({length: 4}, () => {
        const slide = list.appendChild(new Element('slide'));
        slide.width = 192;
        const inner = slide.appendChild(new Element('inner'));
        inner.setAttribute('id', 'original');
        return slide;
    });
    const slide = slides[0];
    const calls = [];
    const slider = {
        $el: carousel,
        list,
        slides,
        length: slides.length,
        center: false,
        autoplay: true,
        autoplayInterval: 3000,
        finite: true,
        maxIndex: 3,
        index: 3,
        stack: [],
        pauseOnHover: true,
        draggable: true,
        show(index) {
            calls.push(index);
            this.index = index;
        },
    };
    const document = {
        hidden: false,
        readyState: 'loading',
        addEventListener(name, callback) {
            documentListeners.set(name, callback);
        },
        querySelectorAll() {
            return carousel.isConnected ? [carousel] : [];
        },
        createElement(type) {
            return new Element(type);
        },
    };
    const window = {
        UIkit: {getComponent: () => slider},
        addEventListener(name, callback) {
            windowListeners.set(name, callback);
        },
    };
    let resizeObserver;
    if (withResizeObserver) {
        window.ResizeObserver = class {
            constructor(callback) {
                this.callback = callback;
                this.targets = new Set();
                resizeObserver = this;
            }
            observe(target) { this.targets.add(target); }
            unobserve(target) { this.targets.delete(target); }
            emit(...targets) { this.callback(targets.map(target => ({target}))); }
        };
    }

    function setTimer(callback, delay) {
        const id = ++nextTimer;
        timers.set(id, {callback, at: now + delay});
        return id;
    }

    function advance(ms) {
        const end = now + ms;
        while (true) {
            const next = [...timers.entries()]
                .filter(([, timer]) => timer.at <= end)
                .sort((left, right) => left[1].at - right[1].at)[0];
            if (!next) break;
            timers.delete(next[0]);
            now = next[1].at;
            next[1].callback();
        }
        now = end;
    }

    vm.runInNewContext(source, {
        document,
        window,
        Element,
        setTimeout: setTimer,
        clearTimeout: id => timers.delete(id),
        requestAnimationFrame: callback => callback(),
        getComputedStyle: element => ({direction: element.textDirection}),
    });

    function shown(target = slide) {
        documentListeners.get('itemshown')({target});
    }

    function navigate(direction, type = 'click', key) {
        const event = {
            type,
            key,
            target: new Element('link', carousel, direction),
            prevented: false,
            stopped: false,
            preventDefault() { this.prevented = true; },
            stopPropagation() { this.stopped = true; },
        };
        documentListeners.get(type)(event);
        return event;
    }

    return {advance, calls, carousel, document, navigate, resizeObserver, shown, slider, timers, window, windowListeners};
}

test('rewinds finite autoplay after the configured interval', () => {
    const fixture = createFixture();
    fixture.shown();
    fixture.advance(2999);
    assert.deepEqual(fixture.calls, []);
    fixture.advance(1);
    assert.deepEqual(fixture.calls, [0]);
});

test('does not schedule rewinds for non-finite, disabled or stationary sliders', () => {
    for (const change of [
        slider => { slider.finite = false; },
        slider => { slider.autoplay = false; },
        slider => { slider.maxIndex = 0; },
        slider => { slider.index = 2; },
    ]) {
        const fixture = createFixture();
        change(fixture.slider);
        fixture.shown();
        fixture.advance(5000);
        assert.deepEqual(fixture.calls, []);
        assert.equal(fixture.timers.size, 0);
    }
});

test('waits while hidden, hovered, focused or transitioning', () => {
    for (const [pause, resume] of [
        [fixture => { fixture.document.hidden = true; }, fixture => { fixture.document.hidden = false; }],
        [fixture => { fixture.carousel.hovered = true; }, fixture => { fixture.carousel.hovered = false; }],
        [fixture => { fixture.carousel.focusWithin = true; }, fixture => { fixture.carousel.focusWithin = false; }],
        [fixture => { fixture.slider.stack.push('next'); }, fixture => { fixture.slider.stack.pop(); }],
    ]) {
        const fixture = createFixture();
        pause(fixture);
        fixture.shown();
        fixture.advance(3500);
        assert.deepEqual(fixture.calls, []);
        resume(fixture);
        fixture.advance(250);
        assert.deepEqual(fixture.calls, [0]);
    }
});

test('clears or restarts pending rewinds when the slider changes', () => {
    const fixture = createFixture();
    fixture.shown();
    fixture.advance(1000);
    fixture.slider.index = 2;
    fixture.shown();
    fixture.advance(3000);
    assert.deepEqual(fixture.calls, []);

    fixture.slider.index = 3;
    fixture.shown();
    fixture.advance(1000);
    fixture.shown();
    fixture.advance(2000);
    assert.deepEqual(fixture.calls, []);
    fixture.advance(1000);
    assert.deepEqual(fixture.calls, [0]);
});

test('drops the pending rewind when its carousel is removed', () => {
    const fixture = createFixture();
    fixture.shown();
    fixture.carousel.isConnected = false;
    fixture.advance(3000);
    assert.deepEqual(fixture.calls, []);
    assert.equal(fixture.timers.size, 0);
});

test('drops the pending rewind when all slides fit after resizing', () => {
    const fixture = createFixture();
    fixture.shown();
    fixture.slider.maxIndex = 0;
    fixture.slider.index = 0;
    fixture.advance(3000);
    assert.deepEqual(fixture.calls, []);
    assert.equal(fixture.timers.size, 0);
});

test('fills finite centered edges with inert copies without adding slider items', () => {
    const fixture = createFixture();
    fixture.slider.center = true;
    fixture.shown();

    const first = fixture.slider.slides[0];
    const last = fixture.slider.slides[3];
    const firstCopies = first.children.filter(child => child.className === 'tz-gallery-edge-clone');
    const lastCopies = last.children.filter(child => child.className === 'tz-gallery-edge-clone');
    assert.deepEqual(firstCopies.map(copy => copy.style.left), ['-100%', '-200%']);
    assert.deepEqual(lastCopies.map(copy => copy.style.left), ['100%', '200%']);
    for (const copy of [...firstCopies, ...lastCopies]) {
        assert.equal(copy.getAttribute('aria-hidden'), 'true');
        assert.equal(copy.getAttribute('inert'), '');
        assert.equal(copy.querySelectorAll('[id]').length, 0);
    }
    assert.equal(fixture.slider.slides.length, 4);
    assert.equal(fixture.slider.list.children.length, 4);

    fixture.shown();
    assert.equal(first.children[1], firstCopies[0]);
    fixture.slider.finite = false;
    fixture.shown();
    assert.equal(first.children.length, 1);
    assert.equal(last.children.length, 1);
});

test('positions centered edge copies in the correct direction for RTL', () => {
    const fixture = createFixture();
    fixture.slider.center = true;
    fixture.slider.list.textDirection = 'rtl';
    fixture.shown();
    const firstCopies = fixture.slider.slides[0].children.filter(child => child.className === 'tz-gallery-edge-clone');
    const lastCopies = fixture.slider.slides[3].children.filter(child => child.className === 'tz-gallery-edge-clone');
    assert.deepEqual(firstCopies.map(copy => copy.style.left), ['100%', '200%']);
    assert.deepEqual(lastCopies.map(copy => copy.style.left), ['-100%', '-200%']);
});

test('updates copies after a container resize and cleans up removed sliders', () => {
    const fixture = createFixture(true);
    fixture.slider.center = true;
    fixture.shown();
    assert.equal(fixture.resizeObserver.targets.has(fixture.slider.list), true);
    assert.equal(fixture.resizeObserver.targets.has(fixture.slider.slides[0]), true);

    fixture.slider.finite = false;
    fixture.resizeObserver.emit(fixture.slider.list);
    fixture.advance(100);
    assert.equal(fixture.slider.slides[0].children.length, 1);

    fixture.slider.finite = true;
    fixture.shown();
    fixture.carousel.isConnected = false;
    fixture.slider.list.isConnected = false;
    fixture.slider.slides[0].isConnected = false;
    fixture.resizeObserver.emit(fixture.slider.list, fixture.slider.slides[0]);
    fixture.advance(5000);
    assert.equal(fixture.resizeObserver.targets.size, 0);
    assert.equal(fixture.slider.slides[0].children.length, 1);
    assert.deepEqual(fixture.calls, []);
});

test('wraps finite arrow clicks and keyboard activation at either end', () => {
    const fixture = createFixture();
    const next = fixture.navigate('next');
    assert.equal(next.prevented, true);
    assert.equal(next.stopped, true);
    assert.deepEqual(fixture.calls, [0]);

    const previous = fixture.navigate('previous', 'keydown', ' ');
    assert.equal(previous.prevented, true);
    assert.equal(previous.stopped, true);
    assert.deepEqual(fixture.calls, [0, 3]);
});

test('leaves normal navigation and non-finite sliders to UIkit', () => {
    const fixture = createFixture();
    fixture.slider.index = 1;
    assert.equal(fixture.navigate('next').prevented, false);
    assert.equal(fixture.navigate('previous', 'keydown', 'Enter').prevented, false);
    fixture.slider.index = 3;
    fixture.slider.finite = false;
    assert.equal(fixture.navigate('next').prevented, false);
    fixture.window.UIkit = null;
    assert.equal(fixture.navigate('next').prevented, false);
    assert.deepEqual(fixture.calls, []);
});

test('reschedules after resizing into finite mode', () => {
    const fixture = createFixture();
    fixture.windowListeners.get('resize')();
    fixture.advance(3100);
    assert.deepEqual(fixture.calls, [0]);
});
