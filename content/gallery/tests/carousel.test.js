'use strict';

const test = require('node:test');
const assert = require('node:assert/strict');
const carousel = require('../js/carousel.js');

/** Just enough DOM for the carousel: a track of equal slides in a scrolling box. */
function fixture(options = {}) {
    const {slides = 6, visible = 3, slideWidth = 100, gap = 0, autoplay = true, nav = true, dots = true,
        reducedMotion = false, rtl = false, resizeObserver = true} = options;
    const timers = new Map();
    let timerId = 0;
    const listeners = (target) => {
        target.listeners = {};
        target.addEventListener = (type, fn) => { (target.listeners[type] = target.listeners[type] || []).push(fn); };
        target.removeEventListener = (type, fn) => {
            target.listeners[type] = (target.listeners[type] || []).filter((item) => item !== fn);
        };
        target.emit = (type, event = {}) => (target.listeners[type] || []).slice().forEach((fn) => fn(event));
        return target;
    };
    const classList = () => {
        const names = new Set();
        return {
            toggle: (name, on) => (on ? names.add(name) : names.delete(name)),
            contains: (name) => names.has(name)
        };
    };
    const element = (extra = {}) => listeners(Object.assign({
        attributes: {},
        hidden: false,
        classList: classList(),
        children: [],
        getAttribute(name) { return name in this.attributes ? this.attributes[name] : null; },
        setAttribute(name, value) { this.attributes[name] = String(value); },
        removeAttribute(name) { delete this.attributes[name]; },
        appendChild(child) { this.children.push(child); child.parent = this; return child; },
        removeChild(child) { this.children.splice(this.children.indexOf(child), 1); },
        get firstChild() { return this.children[0] || null; }
    }, extra));

    const doc = listeners({hidden: false, createElement: () => element()});
    const state = {visible, slideWidth};
    const direction = rtl ? -1 : 1;
    const track = element({
        scrollLeft: 0,
        scrolls: [],
        scrollTo(target) { this.scrolls.push(target); this.scrollLeft = target.left; }
    });
    // Defined here: Object.assign in element() would copy a getter's value once
    Object.defineProperty(track, 'clientWidth', {get: () => state.visible * state.slideWidth + (state.visible - 1) * gap});
    for (let i = 0; i < slides; i++) {
        track.children.push({
            get offsetLeft() { return direction * i * (state.slideWidth + gap) + (rtl ? 1000 : 0); },
            getBoundingClientRect: () => ({width: state.slideWidth})
        });
    }
    const previous = nav ? element() : null;
    const next = nav ? element() : null;
    const dotList = dots ? element({attributes: {'data-label': 'Go to slide'}}) : null;
    const root = element({
        ownerDocument: doc,
        isConnected: true,
        attributes: {'data-autoplay': autoplay ? 'true' : 'false', 'data-interval': '3000'},
        querySelector(selector) {
            return {
                '.tz-gallery-track': track,
                '[data-tz-gallery-prev]': previous,
                '[data-tz-gallery-next]': next,
                '[data-tz-gallery-dots]': dotList
            }[selector] || null;
        }
    });
    const observers = [];
    const win = listeners({
        getComputedStyle: () => ({paddingLeft: '0px', paddingRight: '0px', columnGap: gap + 'px', direction: rtl ? 'rtl' : 'ltr'}),
        matchMedia: () => ({matches: reducedMotion}),
        setInterval(fn, delay) { timers.set(++timerId, {fn, delay}); return timerId; },
        clearInterval(id) { timers.delete(id); },
        requestAnimationFrame(fn) { fn(); return 1; }
    });
    if (resizeObserver) {
        win.ResizeObserver = class {
            constructor(callback) { this.callback = callback; this.connected = true; observers.push(this); }
            observe() {}
            disconnect() { this.connected = false; }
        };
    }
    const tick = () => Array.from(timers.values()).forEach((timer) => timer.fn());
    const instance = carousel.create(root, win);

    return {instance, root, track, previous, next, dotList, doc, win, timers, tick, state, observers};
}

test('counts the slides that fit and the stops they leave', () => {
    assert.equal(carousel.perView(300, 100, 0), 3);
    assert.equal(carousel.perView(332, 100, 16), 3);
    assert.equal(carousel.perView(0, 100, 0), 1);
    assert.equal(carousel.perView(300, 0, 0), 1);
    assert.equal(carousel.stopCount(6, 3), 4);
    assert.equal(carousel.stopCount(2, 3), 1);
    assert.equal(carousel.step(3, 4, 1), 0);
    assert.equal(carousel.step(0, 4, -1), 3);
    assert.equal(carousel.step(0, 1, 1), 0);
});

test('builds one labelled dot per stop and marks the current one', () => {
    const f = fixture();
    assert.equal(f.dotList.children.length, 4);
    assert.equal(f.dotList.children[1].getAttribute('aria-label'), 'Go to slide 2');
    assert.equal(f.dotList.children[0].getAttribute('aria-current'), 'true');
    f.instance.goTo(2);
    assert.equal(f.dotList.children[2].classList.contains('active'), true);
    assert.equal(f.dotList.children[0].getAttribute('aria-current'), null);
});

test('arrows move one slide and wrap round at either end', () => {
    const f = fixture();
    f.next.emit('click');
    assert.deepEqual(f.track.scrolls.pop(), {left: 100, behavior: 'smooth'});
    f.instance.goTo(3);
    f.next.emit('click');
    assert.equal(f.track.scrollLeft, 0);
    f.previous.emit('click');
    assert.equal(f.track.scrollLeft, 300);
});

test('dots jump to their stop', () => {
    const f = fixture();
    f.dotList.emit('click', {target: {closest: () => f.dotList.children[3]}});
    assert.equal(f.track.scrollLeft, 300);
    assert.equal(f.instance.state.index, 3);
});

test('follows the position when the visitor swipes the track', () => {
    const f = fixture();
    f.track.scrollLeft = 190;
    f.track.emit('scroll');
    assert.equal(f.instance.state.index, 2);
    assert.equal(f.dotList.children[2].classList.contains('active'), true);
});

test('arrow keys follow the reading direction', () => {
    let prevented = 0;
    const key = (name) => ({key: name, preventDefault: () => prevented++});
    const ltr = fixture();
    ltr.track.emit('keydown', key('ArrowRight'));
    assert.equal(ltr.track.scrollLeft, 100);
    ltr.track.emit('keydown', key('Tab'));
    assert.equal(prevented, 1);

    const rtl = fixture({rtl: true});
    rtl.track.emit('keydown', key('ArrowLeft'));
    assert.equal(rtl.track.scrollLeft, -100);
    rtl.track.emit('keydown', key('ArrowRight'));
    assert.equal(rtl.track.scrollLeft, 0);
});

test('autoplay advances on the interval and wraps', () => {
    const f = fixture();
    assert.equal(f.timers.size, 1);
    assert.equal(Array.from(f.timers.values())[0].delay, 3000);
    f.tick(); f.tick(); f.tick();
    assert.equal(f.track.scrollLeft, 300);
    f.tick();
    assert.equal(f.track.scrollLeft, 0);
});

test('autoplay waits while hovered, focused or in a hidden tab', () => {
    const f = fixture();
    f.root.emit('mouseenter');
    assert.equal(f.timers.size, 0);
    f.root.emit('mouseleave');
    assert.equal(f.timers.size, 1);
    f.root.emit('focusin');
    assert.equal(f.timers.size, 0);
    f.root.emit('focusout');
    assert.equal(f.timers.size, 1);
    f.root.emit('focusin', {target: {matches: () => false}});
    assert.equal(f.timers.size, 1, 'a mouse click on an arrow keeps autoplay running');
    f.root.emit('focusin', {target: {matches: () => true}});
    assert.equal(f.timers.size, 0);
    f.root.emit('focusout');
    f.doc.hidden = true;
    f.doc.emit('visibilitychange');
    assert.equal(f.timers.size, 0);
    f.doc.hidden = false;
    f.doc.emit('visibilitychange');
    assert.equal(f.timers.size, 1);
});

test('autoplay stays off when disabled or when the visitor prefers reduced motion', () => {
    assert.equal(fixture({autoplay: false}).timers.size, 0);
    const reduced = fixture({reducedMotion: true});
    assert.equal(reduced.timers.size, 0);
    reduced.next.emit('click');
    assert.equal(reduced.track.scrolls.pop().behavior, 'auto');
});

test('a gallery that fits is static: no arrows, dots or timer', () => {
    const f = fixture({slides: 3});
    assert.equal(f.root.classList.contains('tz-gallery-static'), true);
    assert.equal(f.previous.hidden, true);
    assert.equal(f.next.hidden, true);
    assert.equal(f.dotList.children.length, 0);
    assert.equal(f.timers.size, 0);
});

test('resizing recounts the stops and restarts or stops autoplay', () => {
    const f = fixture({slides: 4, visible: 4});
    assert.equal(f.timers.size, 0);
    f.state.visible = 2;
    f.observers[0].callback();
    assert.equal(f.dotList.children.length, 3);
    assert.equal(f.previous.hidden, false);
    assert.equal(f.timers.size, 1);
    f.state.visible = 4;
    f.observers[0].callback();
    assert.equal(f.timers.size, 0);
    assert.equal(f.root.classList.contains('tz-gallery-static'), true);
});

test('cleans up when the carousel is removed from the page', () => {
    const f = fixture();
    f.root.isConnected = false;
    f.observers[0].callback();
    assert.equal(f.timers.size, 0);
    assert.equal(f.observers[0].connected, false);
    assert.equal((f.doc.listeners.visibilitychange || []).length, 0);
});

test('falls back to the window resize event without ResizeObserver', () => {
    const f = fixture({resizeObserver: false, slides: 4, visible: 4});
    f.state.visible = 1;
    f.win.emit('resize');
    assert.equal(f.dotList.children.length, 4);
    f.instance.destroy();
    assert.equal(f.win.listeners.resize.length, 0);
});

test('works without arrows and dots', () => {
    const f = fixture({nav: false, dots: false});
    f.instance.next();
    assert.equal(f.track.scrollLeft, 100);
});
