/**
 * Copyright © 2026 Blue Fairy Development. All rights reserved.
 *
 * The Alpine components of the three Hyvä templates, run from the inline scripts of cart/components.phtml
 * and widget/countdown-component.phtml. At the end: the same components with the HTML of version 1.3.1, which a theme can
 * have as its own copy (Test/_files/1.3.1 has that version's files, unchanged).
 * Under Hyvä's strict CSP a template may only name properties and methods, so the logic its
 * attributes used to hold lives in these methods, and per-element settings arrive through
 * data-* attributes. Run: node --test Test/Js/*.test.cjs
 */
'use strict';

const { test } = require('node:test');
const assert = require('node:assert/strict');
const fs = require('node:fs');
const path = require('node:path');
const vm = require('node:vm');

const TEMPLATES = path.join(__dirname, '../../view/frontend/templates');
const OLD_TEMPLATES = path.join(__dirname, '../_files/1.3.1');

const LABELS = {
    loading: 'Loading gifts...',
    loadFailed: 'The gifts could not be loaded. Please try again.',
    unavailable: '%1 (not available)',
    chooseOption: 'Please choose an option for "%1".',
    noGifts: 'No gifts available right now.',
    addFailed: 'Unable to add the gift. Please try again.',
    giftsLeft: 'You can choose %1 more free gifts.',
    oneGiftLeft: 'You can choose 1 more free gift.'
};

/** Run the registered inline script that has this component and return what it gave Alpine.data(). */
function load(template, component, extra = {}) {
    const html = fs.readFileSync(path.join(TEMPLATES, template), 'utf8');
    const scripts = html.matchAll(
        /\n<script>\n([\s\S]*?)\n<\/script>\n<\?php \$hyvaCsp->registerInlineScript\(\) \?>/g
    );
    const script = Array.from(scripts, (match) => match[1]).find((text) => text.includes(`'${component}'`));
    assert.ok(script, `${template}: no registered inline script with ${component}`);
    const source = script.replace(/<\?=\s*\/\* @noEscape \*\/\s*\$popupLabels\s*\?>/, JSON.stringify(LABELS));
    assert.ok(!/<\?/.test(source), `${template}: PHP left in the script the test runs`);
    const registered = {};
    let onInit = null;
    const sandbox = {
        window: {
            addEventListener() {},
            dispatchEvent() {},
            ...extra.window
        },
        // The test's own object and not a copy: a test moves its activeElement later, and the script has to see that.
        document: Object.assign(extra.document || {}, {
            addEventListener() {},
            removeEventListener() {},
            querySelector: () => null,
            getElementById: () => null,
            body: { style: {} },
            activeElement: null,
            ...extra.document
        }),
        Alpine: {
            data: (name, fn) => {
                assert.ok(!registered[name], `${name} is registered twice`);
                registered[name] = fn;
            }
        },
        fetch: extra.fetch || (() => new Promise(() => {})),
        setInterval: extra.setInterval || (() => 1),
        clearInterval: extra.clearInterval || (() => {}),
        setTimeout: extra.setTimeout || (() => 1),
        clearTimeout: extra.clearTimeout || (() => {}),
        FormData: class {
            constructor() {
                this.entries = [];
            }
            append(k, v) {
                this.entries.push([k, v]);
            }
        },
        CustomEvent: class {
            constructor(n, d) {
                this.type = n;
                this.detail = d;
            }
        },
        Date: extra.Date || Date,
        Math,
        JSON,
        console
    };
    const listen = sandbox.window.addEventListener;
    sandbox.window.addEventListener = (name, fn, options) => {
        if (name === 'alpine:init') {
            onInit = fn;
            // Before the listener of a theme's own copy of the template, which is on document.
            assert.equal(options.capture, true, `${template}: the listener does not capture`);
        } else {
            listen(name, fn, options);
        }
    };
    vm.runInNewContext(source, sandbox);
    assert.equal(typeof onInit, 'function', `${template}: nothing listens for alpine:init`);
    onInit();
    if (extra.scriptIsThereTwice) {
        vm.runInNewContext(source, sandbox);
        onInit();
    }
    return registered;
}

/** A component as Alpine builds it: its data, $el's dataset, and Alpine's helpers. */
function make(factory, dataset) {
    const c = factory();
    c.$el = { dataset };
    c.$watch = () => {};
    c.$nextTick = () => {};
    c.$refs = {};
    return c;
}

/** The x-for scope, as Alpine merges it: the loop variables, and the component for every other read and write. */
function scope(component, vars) {
    return new Proxy(component, {
        get: (target, name) => (name in vars ? vars[name] : target[name]),
        set: (target, name, value) => {
            (name in vars ? vars : target)[name] = value;
            return true;
        }
    });
}

// ---------------------------------------------------------------- countdown

const SECOND = 1000;
const MINUTE = 60 * SECOND;
const HOUR = 60 * MINUTE;
const DAY = 24 * HOUR;
const WORDS = {
    day: '1 day',
    days: '%1 days',
    hour: '1 hour',
    hours: '%1 hours',
    minute: '1 minute',
    minutes: '%1 minutes',
    last: 'less than 1 minute',
    ended: 'Promotion has ended'
};

/** A page with one countdown and a clock that moves only when the test says so. */
function countdownPage(left, words = WORDS) {
    const page = { now: 1800000000000, timers: new Map(), listeners: [], started: 0 };
    const target = (name) => ({
        addEventListener: (type, listener) => page.listeners.push({ name: `${name} ${type}`, listener }),
        removeEventListener: (type, listener) => {
            page.listeners = page.listeners.filter((l) => l.name !== `${name} ${type}` || l.listener !== listener);
        }
    });
    const { freeGiftTimeLeft } = load('widget/countdown-component.phtml', 'freeGiftTimeLeft', {
        window: target('window'),
        document: target('document'),
        Date: { now: () => page.now },
        setTimeout: (task, pause) => {
            page.started += 1;
            page.timers.set(page.started, { task, at: page.now + pause });
            return page.started;
        },
        clearTimeout: (id) => page.timers.delete(id)
    });
    page.tell = (name) => page.listeners.filter((l) => l.name === name).forEach((l) => l.listener());
    /** Time goes by, and every timer that is due runs at its time. */
    page.pass = (time) => {
        const until = page.now + time;
        for (;;) {
            const [next] = [...page.timers].filter(([, { at }]) => at <= until).sort(([, a], [, b]) => a.at - b.at);
            if (!next) break;
            page.timers.delete(next[0]);
            page.now = next[1].at;
            next[1].task();
        }
        page.now = until;
    };
    /** Time goes by while the computer sleeps: no timer runs. */
    page.sleep = (time) => (page.now += time);
    page.countdown = make(freeGiftTimeLeft, {
        endTimestamp: left === null ? undefined : String((page.now + left) / SECOND),
        words: JSON.stringify(words)
    });
    page.countdown.init();
    return page;
}

test('countdown: the time is in words, without zeros in front, and 1 has a word of its own', () => {
    for (const [left, text] of [
        [3 * DAY + 7 * HOUR + 59 * MINUTE + 59 * SECOND, '3 days 7 hours 59 minutes'],
        [DAY + HOUR + MINUTE, '1 day 1 hour 1 minute'],
        [2 * DAY + 5 * MINUTE, '2 days 0 hours 5 minutes'],
        [2 * DAY, '2 days 0 hours 0 minutes'],
        [DAY - SECOND, '23 hours 59 minutes'],
        [HOUR, '1 hour 0 minutes'],
        [HOUR - SECOND, '59 minutes'],
        [MINUTE, '1 minute'],
        [MINUTE - SECOND, 'less than 1 minute'],
        [SECOND, 'less than 1 minute']
    ]) {
        const { countdown } = countdownPage(left);
        assert.equal(countdown.timeLeft, text);
        assert.equal(countdown.isRunning, true, text);
        assert.equal(countdown.endedText, '', text);
    }
});

test('countdown: every word comes from the page', () => {
    const words = Object.fromEntries(Object.keys(WORDS).map((key) => [key, key.endsWith('s') ? `<${key}> %1` : key]));
    assert.equal(countdownPage(DAY + 2 * HOUR + MINUTE, words).countdown.timeLeft, 'day <hours> 2 minute');
    const page = countdownPage(30 * SECOND, words);
    assert.equal(page.countdown.timeLeft, 'last');
    page.pass(MINUTE);
    assert.equal(page.countdown.endedText, 'ended');
});

test('countdown: the text changes when the minute does, and nothing runs in between', () => {
    const page = countdownPage(5 * MINUTE + 20 * SECOND);
    assert.equal(page.countdown.timeLeft, '5 minutes');
    page.pass(20 * SECOND);
    assert.equal(page.countdown.timeLeft, '5 minutes');
    page.pass(1);
    assert.equal(page.countdown.timeLeft, '4 minutes');
    assert.equal(page.started, 2, 'one timer for the first 20 seconds, and one for the next minute');
    page.pass(3 * MINUTE);
    assert.equal(page.countdown.timeLeft, '1 minute');
    assert.equal(page.started, 5, 'one timer a minute');
    assert.equal(page.timers.size, 1);
});

test('countdown: at the end the text takes the place of the time, and nothing is left running', () => {
    const page = countdownPage(MINUTE + 30 * SECOND);
    page.pass(MINUTE);
    assert.equal(page.countdown.timeLeft, 'less than 1 minute');
    page.pass(29 * SECOND);
    assert.equal(page.countdown.isRunning, true);
    assert.equal(page.countdown.endedText, '');
    page.pass(2 * SECOND);
    assert.equal(page.countdown.isRunning, false);
    assert.equal(page.countdown.endedText, 'Promotion has ended');
    assert.equal(page.timers.size, 0);
    assert.deepEqual(page.listeners, []);
});

test('countdown: the time is right at once when the shopper comes back to the page', () => {
    for (const event of ['document visibilitychange', 'window pageshow']) {
        const page = countdownPage(3 * HOUR);
        page.sleep(2 * HOUR);
        assert.equal(page.countdown.timeLeft, '3 hours 0 minutes', 'CONTROL: no timer ran');
        page.tell(event);
        assert.equal(page.countdown.timeLeft, '1 hour 0 minutes', event);
        assert.equal(page.timers.size, 1, `${event}: still one timer`);
        page.sleep(2 * HOUR);
        page.tell(event);
        assert.equal(page.countdown.endedText, 'Promotion has ended', event);
    }
});

test('countdown: when Hyvä replaces the cart, no timer and no listener is left', () => {
    const page = countdownPage(HOUR);
    assert.equal(page.timers.size, 1);
    assert.equal(page.listeners.length, 2);
    page.countdown.destroy();
    assert.equal(page.timers.size, 0);
    assert.deepEqual(page.listeners, []);
});

test('countdown: a missing or past end shows the ended state', () => {
    for (const left of [null, 0, -DAY]) {
        const { countdown, timers } = countdownPage(left);
        assert.equal(countdown.isRunning, false);
        assert.equal(countdown.endedText, 'Promotion has ended');
        assert.equal(timers.size, 0);
    }
});

test('countdown: two countdowns on a page register the component once', () => {
    const { freeGiftTimeLeft } = load('widget/countdown-component.phtml', 'freeGiftTimeLeft', {
        scriptIsThereTwice: true
    });
    assert.equal(typeof freeGiftTimeLeft, 'function');
});

/** What the script gives back, without the prototypes of its own context. */
function plain(value) {
    return JSON.parse(JSON.stringify(value));
}

/** Let the answers of fetch come in. */
function settle() {
    return new Promise((resolve) => setImmediate(resolve));
}

// ---------------------------------------------------------------- progress bar

/** A cart page with the announcer, and a function that builds the bar component on it. */
function barPage() {
    const announcer = { said: [] };
    Object.defineProperty(announcer, 'textContent', { set: (text) => announcer.said.push(text) });
    const requests = [];
    const page = { hasBars: true };
    const { freeGiftProgressBar } = load('cart/components.phtml', 'freeGiftProgressBar', {
        document: {
            getElementById: (id) => (id === 'freegift-announcements' ? announcer : null),
            querySelector: (selector) => (page.hasBars && selector === '.freegift-progress-bars' ? {} : null)
        },
        fetch: (url) => {
            requests.push(url);
            return new Promise(() => {});
        }
    });
    const component = (bars, renderedAt) => {
        const rendered = { isThere: true, remove: () => (rendered.isThere = false) };
        const c = make(freeGiftProgressBar, {
            bars: bars === null ? undefined : JSON.stringify(bars),
            renderedAt: String(renderedAt),
            sectionKey: 'bluefairy_freegift_bars'
        });
        c.$el.querySelector = (selector) => (selector === '[data-freegift-rendered]' ? rendered : null);
        c.init();
        c.rendered = rendered;
        return c;
    };
    return Object.assign(page, { announcer, requests, component });
}

function bar(message, ruleId = 4) {
    return { rule_id: ruleId, is_met: false, message, message_met: 'You got it', percentage: 40 };
}

function sections(section) {
    return { detail: { data: { cart: {}, bluefairy_freegift_bars: section } } };
}

test('progress bar: starts with the bars of the page and takes over from the copy the server drew', () => {
    const { component, requests } = barPage();
    const c = component([bar('Spend $10 more')], 1000);
    assert.deepEqual(plain(c.bars), [bar('Spend $10 more')]);
    assert.equal(c.rendered.isThere, false);
    assert.deepEqual(requests, []);
});

test('progress bar: a section from before the page was made does not change the bar', () => {
    const { component } = barPage();
    const c = component([bar('Spend $10 more')], 1000);
    c.onPrivateContent(sections({ bars: [bar('Spend $30 more')], data_id: 999 }));
    assert.equal(c.bars[0].message, 'Spend $10 more');
    c.onPrivateContent(sections({ bars: [bar('Spend $5 more')], data_id: 1000 }));
    assert.equal(c.bars[0].message, 'Spend $5 more');
    c.onPrivateContent(sections({ bars: [], data_id: 1001 }));
    assert.deepEqual(plain(c.bars), []);
});

test('progress bar: data without its section changes nothing and sends no request', () => {
    const { component, requests } = barPage();
    const c = component([bar('Spend $10 more')], 1000);
    [{}, { detail: {} }, { detail: { data: { cart: {} } } }, sections({ data_id: 2000 })].forEach((event) =>
        c.onPrivateContent(event)
    );
    assert.equal(c.bars.length, 1);
    assert.deepEqual(requests, []);
});

test('progress bar: a change is announced once, and the start of the page is not', () => {
    const { announcer, component } = barPage();
    const c = component([bar('Spend $10 more'), bar('Spend $90 more', 5)], 1000);
    c.onPrivateContent(sections({ bars: [bar('Spend $10 more'), bar('Spend $90 more', 5)], data_id: 1001 }));
    assert.deepEqual(announcer.said, []);

    // Hyvä puts a new cart in the page, and then gives its sections to the listeners.
    const next = component([bar('Spend $5 more'), bar('Spend $90 more', 5)], 1010);
    next.onPrivateContent(sections({ bars: [bar('Spend $5 more'), bar('Spend $90 more', 5)], data_id: 1011 }));
    assert.deepEqual(announcer.said, ['Spend $5 more']);
});

test('progress bar: per-bar methods read the x-for bar', () => {
    const c = barPage().component([], 1000);
    const met = scope(c, {
        bar: { is_met: true, state: 'added', message: 'Spend $10 more', message_met: 'You got it', percentage: 140 }
    });
    const open = scope(c, {
        bar: { is_met: false, state: 'below', message: 'Spend $10 more', message_met: 'You got it', percentage: 40 }
    });
    assert.equal(met.barClass(), 'bg-green-50 border-green-200');
    assert.equal(open.barClass(), 'bg-gray-50 border-gray-200');
    assert.equal(met.barIsMet(), '1');
    assert.equal(open.barIsMet(), '0');
    assert.equal(met.messageClass(), 'text-green-700');
    assert.equal(open.messageClass(), 'text-gray-800');
    assert.equal(met.barMessage(), 'You got it');
    assert.equal(open.barMessage(), 'Spend $10 more');
    assert.equal(met.fillClass(), 'bg-green-600');
    assert.equal(open.fillClass(), 'bg-blue-600');
    assert.equal(met.fillStyle(), 'width: 100%;');
    assert.equal(open.fillStyle(), 'width: 40%;');
    assert.equal(scope(c, { bar: { percentage: 'x' } }).fillStyle(), 'width: 0%;');
});

test('progress bar: green is for a gift, and a reached threshold can be without one', () => {
    const c = barPage().component([], 1000);
    const look = (state) => {
        const drawn = scope(c, { bar: { is_met: state !== 'below', state, percentage: 100 } });
        return [drawn.barClass(), drawn.messageClass(), drawn.fillClass()].join(' ');
    };
    const green = 'bg-green-50 border-green-200 text-green-700 bg-green-600';
    const plainLook = 'bg-gray-50 border-gray-200 text-gray-800 bg-blue-600';
    assert.equal(look('added'), green);
    assert.equal(look('choose'), green);
    assert.equal(look('choose_more'), green);
    assert.equal(look('below'), plainLook);
    assert.equal(look('needs_product'), plainLook);
    assert.equal(look('unavailable'), plainLook);
});

test('progress bar: each new state of the gift is announced once, for its own bar only', () => {
    const { announcer, component } = barPage();
    const met = (text) => ({ ...bar('', 4), is_met: true, message: text, message_met: text });
    const other = bar('Spend $90 more', 5);
    component([bar('Spend $10 more'), other], 1000);
    ['Choose it', 'Added', 'Added', 'Choose it', 'Not available'].forEach((text, step) => {
        const next = component([met(text), other], 1010 + step);
        next.onPrivateContent(sections({ bars: [met(text), other], data_id: 1010 + step }));
    });
    assert.deepEqual(announcer.said, ['Choose it', 'Added', 'Choose it', 'Not available']);
});

test('progress bar: a sentence that no bar says any more leaves the hidden text for screen readers', () => {
    const { announcer, component } = barPage();
    const c = component([bar('Spend $10 more'), bar('Spend $90 more', 5)], 1000);
    c.onPrivateContent(sections({ bars: [bar('Spend $5 more'), bar('Spend $90 more', 5)], data_id: 1001 }));
    c.onPrivateContent(sections({ bars: [bar('Spend $5 more')], data_id: 1002 }));
    assert.deepEqual(announcer.said, ['Spend $5 more'], 'the other bar went, and this one still says it');
    c.onPrivateContent(sections({ bars: [], data_id: 1003 }));
    c.onPrivateContent(sections({ bars: [], data_id: 1004 }));
    assert.deepEqual(announcer.said, ['Spend $5 more', '']);
});

test('progress bar: the hidden text goes when the new cart has no bars, and stays when it has', () => {
    const page = barPage();
    const c = page.component([bar('Spend $10 more')], 1000);
    c.onPrivateContent(sections({ bars: [bar('Spend $5 more')], data_id: 1001 }));
    c.destroy();
    assert.deepEqual(page.announcer.said, ['Spend $5 more']);
    page.hasBars = false;
    c.destroy();
    assert.deepEqual(page.announcer.said, ['Spend $5 more', '']);
});

// ---------------------------------------------------------------- gift popup

const CART_URL = 'https://store.invalid/checkout/cart/';
const MUG = { sku: 'MUG', name: 'Mug', in_stock: true, product_type: 'simple', options: [], combinations: [] };
const TEE = {
    sku: 'TEE',
    name: 'Tee',
    in_stock: true,
    product_type: 'configurable',
    options: [
        {
            id: 93,
            label: 'Color',
            values: [
                { id: 50, label: 'Red' },
                { id: 51, label: 'Blue' }
            ]
        },
        {
            id: 141,
            label: 'Size',
            values: [
                { id: 7, label: 'S' },
                { id: 8, label: 'M' }
            ]
        }
    ],
    combinations: [
        { 93: 50, 141: 7 },
        { 93: 51, 141: 8 }
    ]
};

/** A cart page: what has the focus, where the browser went, what was sent, and popups by rule id. */
function popupPage(options = {}) {
    const page = { focus: null, went: [], reloads: 0, sent: [], messages: [], storage: options.storage || {}, on: {} };
    const component = options.component || 'freeGiftChooser';
    page.frames = [];
    const element = (name) => ({
        hasAttribute: () => true,
        setAttribute() {},
        focus: () => (page.focus = name)
    });
    // Each request waits in page.sent until the test answers it.
    const answer = (status, body) => ({
        status,
        json: () => (body === 'HTML' ? Promise.reject(new Error('no JSON')) : Promise.resolve(body))
    });
    page.document = {
        body: { style: {} },
        activeElement: null,
        querySelector: (selector) => (options.without === selector ? null : element(selector)),
        getElementById: (id) => (options.hasNoFieldIds && !id.includes('title') ? null : element(id)),
        createElement: () => ({
            set textContent(text) {
                this.innerHTML = text.replace(/&/g, '&amp;').replace(/</g, '&lt;');
            }
        }),
        addEventListener: (name, fn) => (page.keydown = fn),
        removeEventListener: (name, fn) => {
            if (page.keydown === fn) page.keydown = null;
        }
    };
    const { [component]: factory } = load('cart/components.phtml', component, {
        document: page.document,
        window: {
            addEventListener: (name, fn) => (page.on[name] = fn),
            sessionStorage: {
                getItem: (key) => page.storage[key] ?? null,
                setItem: (key, value) => (page.storage[key] = value),
                removeItem: (key) => delete page.storage[key]
            },
            location: { href: CART_URL, assign: (url) => page.went.push(url), reload: () => page.reloads++ },
            dispatchMessages: (messages) => page.messages.push(...plain(messages)),
            requestAnimationFrame: (fn) => page.frames.push(fn),
            ...options.window
        },
        fetch: (url, init) =>
            new Promise((resolve, reject) => {
                page.sent.push({
                    url,
                    fields: Object.fromEntries(init.body.entries),
                    answer: async (status, body) => {
                        resolve(answer(status, body));
                        await settle();
                    },
                    fail: async () => {
                        reject(new Error('offline'));
                        await settle();
                    }
                });
            })
    });
    page.popup = (ruleId, data = {}) => {
        const c = make(factory, {
            ruleId: String(ruleId),
            popupUrl: 'https://store.invalid/popup',
            addUrl: 'https://store.invalid/add',
            cartUrl: CART_URL,
            formKey: 'fk123',
            ...data
        });
        page.status = { scrolled: [], scrollIntoView: (how) => page.status.scrolled.push(plain(how)) };
        page.trigger = { marks: [], setAttribute: (name) => page.trigger.marks.push(name) };
        c.$el.querySelector = (selector) =>
            ({
                '[data-freegift-trigger]': element(`trigger ${ruleId}`),
                '[role="status"]': page.status,
                button: page.trigger
            })[selector] ||
            page.dialog ||
            null;
        c.$nextTick = (fn) => fn();
        c.init();
        return c;
    };
    page.opened = async (ruleId, gifts, data) => {
        const c = page.popup(ruleId, data);
        c.openDialog();
        await page.sent.at(-1).answer(200, gifts);
        return c;
    };
    return page;
}

/** Press "Add to Cart" of a gift, as the template does. */
function add(c, index = 0) {
    scope(c, { gift: c.gifts[index] }).addThisGift();
}

function choose(c, option, value) {
    scope(c, { gift: c.gifts[0], option: c.gifts[0].options[option] }).onOptionChange({ target: { value } });
}

test('popup: the gifts are asked for when it is opened and not before', async () => {
    const page = popupPage();
    const c = page.popup(12);
    assert.deepEqual(page.sent, []);
    assert.equal(c.isDialogOpen, false);
    let afterRender = null;
    c.$nextTick = (fn) => (afterRender = fn);

    c.openDialog();
    assert.equal(c.isDialogOpen, true);
    assert.equal(c.statusMessage, '', 'a text that is there from the start is not read out');
    afterRender();
    assert.equal(c.statusMessage, LABELS.loading);
    assert.equal(page.focus, 'freegift-dialog-title-12');
    assert.equal(page.document.body.style.overflow, 'hidden');
    assert.equal(page.sent.length, 1);
    assert.equal(page.sent[0].url, 'https://store.invalid/popup');
    assert.deepEqual(page.sent[0].fields, { form_key: 'fk123', rule_id: 12 });

    await page.sent[0].answer(200, [MUG]);
    assert.equal(c.statusMessage, '');
    c.closeDialog();
    assert.equal(page.focus, 'trigger 12');
    assert.equal(page.document.body.style.overflow, '');
    c.$nextTick = (fn) => fn();
    c.openDialog();
    assert.equal(page.sent.length, 1, 'the second time the gifts are there');
    assert.deepEqual(plain(c.gifts.map((gift) => gift.name)), ['Mug']);
});

test('popup: each request has the form key of that moment, not the one the page was made with', async () => {
    let key = 'cookie1';
    const page = popupPage({ window: { hyva: { getFormKey: () => key } } });
    const c = await page.opened(12, [MUG]);
    assert.equal(page.sent[0].fields.form_key, 'cookie1');
    key = 'cookie2';
    add(c);
    assert.equal(page.sent.length, 2);
    assert.equal(page.sent[1].fields.form_key, 'cookie2');
});

test('popup: "No gifts" is said for an empty list only, and every other answer is a failure', async () => {
    const answers = [
        [200, [], LABELS.noGifts, 'info', false],
        [200, 'HTML', LABELS.loadFailed, 'error', true],
        [200, null, LABELS.loadFailed, 'error', true],
        [200, { some: 'thing' }, LABELS.loadFailed, 'error', true],
        [500, [], LABELS.loadFailed, 'error', true],
        [500, { error: 'Internal' }, LABELS.loadFailed, 'error', true],
        [403, 'HTML', LABELS.loadFailed, 'error', true],
        [404, { error: 'This offer has ended.' }, 'This offer has ended.', 'error', false]
    ];
    for (const [status, body, text, kind, canRetry] of answers) {
        const page = popupPage();
        const c = page.popup(12);
        c.openDialog();
        await page.sent[0].answer(status, body);
        const name = `${status} ${JSON.stringify(body)}`;
        assert.equal(c.statusMessage, text, name);
        assert.equal(c.statusKind, kind, name);
        assert.equal(c.canRetry, canRetry, name);
        assert.equal(c.isDialogOpen, true, name);
    }
});

test('popup: Try again asks once more and moves the focus off its own button', async () => {
    const page = popupPage();
    const c = page.popup(12);
    c.openDialog();
    await page.sent[0].fail();
    assert.equal(c.statusMessage, LABELS.loadFailed);
    page.focus = 'Try again';
    c.retry();
    assert.equal(page.focus, 'freegift-dialog-title-12');
    assert.equal(c.canRetry, false);
    await page.sent[1].answer(200, [MUG]);
    assert.equal(c.gifts.length, 1);
    assert.equal(c.statusMessage, '');
});

test('popup: a gift is shown by its SKU without a name, and only with a picture from the web', async () => {
    const page = popupPage();
    const c = await page.opened(12, [
        { sku: 'A', name: '', image_url: 'javascript:alert(1)', in_stock: false },
        { ...MUG, image_url: 'https://x.invalid/a.jpg' }
    ]);
    assert.equal(c.gifts[0].name, 'A');
    assert.equal(c.gifts[0].imageUrl, '');
    assert.equal(c.gifts[0].isSoldOut, true);
    assert.equal(c.gifts[0].inStock, false);
    assert.equal(c.gifts[1].imageUrl, 'https://x.invalid/a.jpg');
    add(c, 0);
    assert.equal(page.sent.length, 1, 'a gift that is sold out is not sent');
});

test('popup: only values that can be bought together can be chosen', async () => {
    const c = await popupPage().opened(12, [{ ...TEE, combinations: [...TEE.combinations, { 93: 51, 141: 7 }] }]);
    const texts = (option) => plain(c.gifts[0].options[option].values.map((value) => value.text));
    assert.deepEqual(texts(1), ['S', 'M']);
    choose(c, 0, '51');
    choose(c, 1, '8');
    choose(c, 0, '50');
    assert.deepEqual(texts(1), ['S', 'M (not available)']);
    assert.equal(c.gifts[0].options[1].values[1].isUnavailable, true);
    assert.equal(c.gifts[0].options[1].value, '', 'the size that does not come in this colour is taken back');
    assert.deepEqual(texts(0), ['Red', 'Blue']);
});

test('popup: a missing option is named at its field, in the message, and gets the focus', async () => {
    const page = popupPage();
    const c = await page.opened(12, [TEE]);
    choose(c, 0, '50');
    add(c);
    const [colour, size] = c.gifts[0].options;
    assert.equal(page.sent.length, 1, 'nothing is added');
    assert.equal(colour.isMissing, false);
    assert.equal(size.isMissing, true);
    assert.equal(size.error, 'Please choose an option for "Size".');
    assert.equal(c.statusMessage, 'Please choose an option for "Size".');
    assert.equal(c.statusKind, 'error');
    assert.equal(page.focus, size.fieldId);
    choose(c, 1, '7');
    assert.equal(size.isMissing, false);
    assert.equal(c.statusMessage, '', 'the message at the top goes with the one at the field');
    add(c);
    assert.deepEqual(page.sent[1].fields, {
        form_key: 'fk123',
        rule_id: 12,
        sku: 'TEE',
        qty: '1',
        cart_page: '1',
        'selected_options[93]': '50',
        'selected_options[141]': '7'
    });
});

test('popup: the message at the top names only what is still missing', async () => {
    const page = popupPage();
    const c = await page.opened(12, [TEE, MUG, { ...TEE, sku: 'OTHER' }]);
    const both = 'Please choose an option for "Color". Please choose an option for "Size".';
    add(c);
    assert.equal(c.statusMessage, both);
    const other = c.gifts[2];
    scope(c, { gift: other, option: other.options[0] }).onOptionChange({ target: { value: '50' } });
    assert.equal(c.statusMessage, both, 'a choice for another gift');
    choose(c, 0, '');
    assert.equal(c.statusMessage, both, 'nothing chosen');
    choose(c, 0, '50');
    assert.equal(c.statusMessage, 'Please choose an option for "Size".');
    assert.equal(c.statusKind, 'error');
    choose(c, 1, '7');
    assert.equal(c.statusMessage, '');

    // A message about something else stays.
    add(c);
    await page.sent[1].answer(400, { error: 'This offer has ended.' });
    choose(c, 1, '');
    choose(c, 1, '7');
    assert.equal(c.statusMessage, 'This offer has ended.');
});

test('popup: each gift has a name of its own to point at', async () => {
    const page = popupPage();
    const ids = [...(await page.opened(12, [MUG, TEE])).gifts, ...(await page.opened(13, [MUG])).gifts].map(
        (gift) => gift.nameId
    );
    assert.deepEqual(ids, ['freegift-12-0-name', 'freegift-12-1-name', 'freegift-13-0-name']);
});

test('popup: after an add the cart page loads, and has the focus on its heading', async () => {
    const page = popupPage();
    const c = await page.opened(12, [MUG]);
    add(c);
    add(c);
    assert.equal(page.sent.length, 2, 'two clicks are one add');
    assert.equal(page.sent[1].url, 'https://store.invalid/add');
    await page.sent[1].answer(200, { success: true, added: 1, message: 'Gift added to your cart.' });
    assert.equal(c.statusMessage, 'Gift added to your cart.');
    assert.equal(c.statusKind, 'success');
    assert.deepEqual(page.went, [CART_URL]);

    assert.equal(popupPage({ storage: page.storage }).focus, 'h1');
    assert.deepEqual(page.storage, {}, 'only for the next page');
    assert.equal(popupPage({ storage: page.storage }).focus, null);
    assert.equal(popupPage({ storage: { 'bluefairy-freegift-added': String(Date.now() - 61000) } }).focus, null);
    assert.equal(
        popupPage({ storage: { 'bluefairy-freegift-added': String(Date.now()) }, without: 'h1' }).focus,
        '#maincontent, main'
    );
});

test('popup: a refused add says why in the words of the server, on every status', async () => {
    const answers = [
        [200, { success: false, added: 0, error: 'Nothing was added.' }, 'Nothing was added.'],
        [200, { success: true, added: 0 }, LABELS.addFailed],
        [
            400,
            { error: 'You already have all the free gifts of this offer.' },
            'You already have all the free gifts of this offer.'
        ],
        [429, { error: 'Please wait a minute.' }, 'Please wait a minute.'],
        [500, { error: 'It did not work.' }, 'It did not work.'],
        [500, { added: 1 }, LABELS.addFailed],
        [403, 'HTML', LABELS.addFailed],
        [200, 'HTML', LABELS.addFailed]
    ];
    for (const [status, body, text] of answers) {
        const page = popupPage();
        const c = await page.opened(12, [MUG]);
        page.focus = 'Add to Cart';
        add(c);
        await page.sent[1].answer(status, body);
        const name = `${status} ${JSON.stringify(body)}`;
        assert.equal(c.statusMessage, text, name);
        assert.equal(c.statusKind, 'error', name);
        assert.equal(c.isDialogOpen, true, name);
        assert.equal(page.focus, 'Add to Cart', name);
        assert.deepEqual(page.status.scrolled, [{ block: 'nearest' }], `${name}: the reason is in sight`);
        assert.deepEqual(page.went, [], name);
        add(c);
        assert.equal(page.sent.length, 3, `${name}: it can be tried again`);
    }
});

test('popup: a BOGO rule says how many gifts can still be chosen, and no other rule does', () => {
    for (const [giftsLeft, text] of [
        ['3', 'You can choose 3 more free gifts.'],
        ['2', 'You can choose 2 more free gifts.'],
        ['1', 'You can choose 1 more free gift.'],
        ['0', ''],
        [undefined, '']
    ]) {
        const c = popupPage().popup(12, { giftsLeft });
        assert.equal(shown(c, 'giftsLeftText'), text, `gifts left: ${giftsLeft}`);
        assert.equal(shown(c, 'giftsLeftId'), 'freegift-dialog-left-12');
    }
});

test('popup: the number of gifts left follows the answers of the store', async () => {
    const added = { success: true, added: 1, message: 'Gift added to your cart.' };
    const refused = { success: false, added: 0, error: 'Nothing was added.' };
    const answers = [
        [200, { ...added, gifts_left: 2 }, 'You can choose 2 more free gifts.'],
        [200, { ...added, gifts_left: 0 }, ''],
        [200, { ...refused, gifts_left: 1 }, 'You can choose 1 more free gift.'],
        [400, { error: 'You already have all the free gifts of this offer.' }, ''],
        [429, { error: 'Please wait a minute.' }, 'You can choose 3 more free gifts.'],
        [500, 'HTML', 'You can choose 3 more free gifts.']
    ];
    for (const [status, body, text] of answers) {
        const page = popupPage();
        const c = await page.opened(12, [MUG], { giftsLeft: '3' });
        assert.equal(c.giftsLeftText, 'You can choose 3 more free gifts.');
        add(c);
        await page.sent[1].answer(status, body);
        assert.equal(c.giftsLeftText, text, `${status} ${JSON.stringify(body)}`);
    }
});

test('popup: after a refused add the gifts are asked for again when the popup is opened, and not before', async () => {
    const page = popupPage();
    const c = await page.opened(12, [TEE]);
    add(c);
    assert.equal(c.statusMessage, 'Please choose an option for "Color". Please choose an option for "Size".');
    c.closeDialog();
    c.openDialog();
    assert.equal(page.sent.length, 1, 'a missing choice costs no request');

    choose(c, 0, '50');
    choose(c, 1, '7');
    add(c);
    await page.sent[1].answer(400, { error: 'This gift is out of stock.' });
    assert.equal(c.statusMessage, 'This gift is out of stock.', 'the reason stays');
    assert.equal(c.gifts.length, 1, 'and so does what the shopper sees');
    assert.equal(page.sent.length, 2);

    c.closeDialog();
    c.openDialog();
    assert.equal(page.sent.length, 3);
    assert.equal(page.sent[2].url, 'https://store.invalid/popup');
    await page.sent[2].answer(200, [MUG]);
    assert.deepEqual(plain(c.gifts.map((gift) => gift.name)), ['Mug'], 'the gifts of now');
});

test('popup: the answer of one rule does not close or change the popup of another', async () => {
    const page = popupPage();
    const first = await page.opened(12, [MUG]);
    add(first);
    const answerOfFirst = page.sent.at(-1);
    first.closeDialog();
    const second = await page.opened(13, [MUG]);

    await answerOfFirst.answer(200, { success: true, added: 1, message: 'Gift added to your cart.' });
    assert.equal(second.isDialogOpen, true);
    assert.equal(second.statusMessage, '');
    assert.deepEqual(page.went, [], 'the page waits');
    second.closeDialog();
    assert.deepEqual(page.went, [CART_URL]);
});

test('popup: a refusal after the shopper closed the popup is shown on the page, as text', async () => {
    const page = popupPage();
    const c = await page.opened(12, [MUG]);
    add(c);
    c.closeDialog();
    await page.sent[1].answer(400, { error: 'No <b>mug</b>' });
    assert.deepEqual(page.messages, [{ type: 'error', text: 'No &lt;b>mug&lt;/b>' }]);
    assert.equal(c.statusMessage, '');
    assert.deepEqual(page.went, []);
});

test('popup: Escape closes the dialog, and Tab stays in it', async () => {
    const page = popupPage();
    const c = await page.opened(12, [MUG]);
    const [close, last] = ['Close', 'Add to Cart'].map((name, position) => ({
        name,
        position,
        focus: () => (page.focus = name),
        // As in a browser: 4 when the other element comes after this one, 2 when it comes before.
        compareDocumentPosition: (other) => (other.position > position ? 4 : other.position < position ? 2 : 0)
    }));
    page.dialog = { querySelectorAll: () => [close, last], contains: (node) => node === close || node === last };
    const tab = (from, shiftKey) => {
        let stopped = false;
        page.focus = null;
        page.document.activeElement = from;
        c.keepFocusInside({ shiftKey, preventDefault: () => (stopped = true) });
        return stopped ? page.focus : 'the browser moves it';
    };
    assert.equal(tab(close, false), 'the browser moves it');
    assert.equal(tab(last, false), 'Close');
    assert.equal(tab(close, true), 'Add to Cart');
    assert.equal(tab({ name: 'body' }, false), 'Close');

    page.keydown({ key: 'Escape' });
    assert.equal(c.isDialogOpen, false);
    assert.equal(page.keydown, null, 'no listener is left');
    assert.equal(page.focus, 'trigger 12');
});

test('popup: when Hyvä replaces the cart under an open dialog, the page is free and the focus goes on', async () => {
    const page = popupPage();
    const closed = page.popup(13);
    closed.destroy();
    assert.equal(page.focus, null, 'a popup that is closed moves nothing');

    const c = await page.opened(12, [MUG]);
    c.destroy();
    assert.equal(page.document.body.style.overflow, '');
    assert.equal(page.keydown, null);
    const trigger = '.freegift-popup-root[data-rule-id="12"] [data-freegift-trigger]';
    assert.equal(page.focus, trigger);

    const gone = popupPage({ without: trigger });
    (await gone.opened(12, [MUG])).destroy();
    assert.equal(gone.focus, 'h1', 'the new cart no longer earns the gift');
});

test('popup: the Back button after an add does not bring the old cart back', async () => {
    const page = popupPage();
    page.on.pageshow({ persisted: true });
    assert.equal(page.reloads, 0);
    const c = await page.opened(12, [MUG]);
    add(c);
    await page.sent[1].answer(200, { success: true, added: 1, message: 'Gift added to your cart.' });
    page.on.pageshow({ persisted: false });
    assert.equal(page.reloads, 0);
    page.on.pageshow({ persisted: true });
    assert.equal(page.reloads, 1);
});

test('popup: each kind of message has its style, and no message has none', () => {
    const c = popupPage().popup(12);
    assert.equal(c.statusClass(), '');
    c.showStatus('No', 'error');
    assert.match(c.statusClass(), /bg-red-50 border border-red-200 text-red-700/);
    c.showStatus('Yes', 'success');
    assert.match(c.statusClass(), /bg-green-50 border border-green-200 text-green-700/);
    c.showStatus('Wait', 'info');
    assert.equal(c.statusClass(), 'text-gray-500 text-sm py-4 text-center');
});

// ---------------------------------------------------------------- a theme's own copy of the HTML of version 1.3.1

/** The names that the Alpine attributes of a 1.3.1 template read, for example `openDialog` and `gift.sku`. */
function namesIn(template) {
    const html = fs
        .readFileSync(path.join(OLD_TEMPLATES, template), 'utf8')
        .replace(/<script>[\s\S]*?<\/script>/g, '')
        .replace(/<\?[\s\S]*?\?>|<!--[\s\S]*?-->/g, '');
    const values = html.matchAll(/\s(?:x-(?:show|if|text|for)|[:@][\w.:-]+)="([^"]+)"/g);
    const names = Array.from(values, ([, value]) => value.trim().replace(/^\w+ in /, ''));
    assert.ok(names.length >= 3, `CONTROL: no names found in ${template}`);
    for (const name of names) assert.match(name, /^[\w.]+$/, `${template}: not a name`);
    return new Set(names);
}

/** Every name is in the component, or in the loop variable it starts with. */
function assertAllThere(template, component, loops) {
    for (const name of namesIn(template)) {
        const [first, field] = name.split('.');
        const isThere = first in loops ? field in loops[first] : first in component;
        assert.ok(isThere, `${template} reads ${name}`);
    }
}

/** What an attribute shows: Alpine calls a method and takes a value as it is. */
function shown(component, name, vars = {}) {
    const scoped = scope(component, vars);
    return typeof scoped[name] === 'function' ? scoped[name]() : scoped[name];
}

/** The frames that the page waits for. */
function draw(page) {
    page.frames.splice(0).forEach((frame) => frame());
}

test('1.3.1: every name in the HTML of the popup, the bar and the countdown is there', async () => {
    const page = popupPage({ component: 'freeGiftPopup' });
    const c = page.popup(12);
    c.openDialog();
    draw(page);
    await page.sent[0].answer(200, [{ ...TEE, image_url: 'https://x.invalid/a.jpg', description: 'Soft' }]);
    const [gift] = c.gifts;
    const [option] = gift.options;
    assertAllThere('cart/gift-popup.phtml', c, { gift, option, val: option.values[0] });
    assertAllThere('cart/progress-bar.phtml', barPage().component(null, 0), { bar: bar('Spend $10 more') });
    assertAllThere('widget/countdown.phtml', oldCountdownPage(HOUR).countdown, {});
});

test('1.3.1: the popup opens, takes a gift with its options, and closes', async () => {
    const page = popupPage({ component: 'freeGiftPopup', hasNoFieldIds: true });
    const c = page.popup(12);
    assert.equal(shown(c, 'open'), false);
    assert.equal(shown(c, 'triggerVisible'), true);
    assert.deepEqual(page.trigger.marks, ['data-freegift-trigger'], 'the focus can go back to the button');

    c.openDialog();
    assert.equal(shown(c, 'open'), true);
    assert.equal(page.focus, null, 'the dialog is not drawn yet');
    draw(page);
    assert.equal(page.focus, 'freegift-dialog-title-12');
    assert.equal(c.loading, true);
    assert.equal(shown(c, 'showList'), false);
    assert.equal(c.statusMessage, '', 'the HTML has this text itself');
    await page.sent[0].answer(200, [
        { ...TEE, image_url: 'https://x.invalid/a.jpg' },
        { ...MUG, in_stock: false }
    ]);
    assert.equal(shown(c, 'showList'), true);

    const [tee, mug] = c.gifts;
    assert.equal(shown(c, 'giftName', { gift: tee }), 'Tee');
    assert.equal(shown(c, 'giftImageUrl', { gift: tee }), 'https://x.invalid/a.jpg');
    assert.deepEqual([tee.image_url, tee.in_stock], ['https://x.invalid/a.jpg', true]);
    assert.deepEqual([mug.image_url, mug.in_stock], ['', false]);
    for (const [name, ofTee, ofMug] of [
        ['hasOptions', true, false],
        ['outOfStock', false, true],
        ['addDisabled', false, true]
    ]) {
        assert.equal(shown(c, name, { gift: tee }), ofTee, `${name}, the tee`);
        assert.equal(shown(c, name, { gift: mug }), ofMug, `${name}, the mug`);
    }

    choose(c, 0, '50');
    page.focus = 'Add to Cart';
    add(c);
    draw(page);
    assert.equal(c.statusMessage, 'Please choose an option for "Size".');
    assert.deepEqual(page.status.scrolled, [{ block: 'nearest' }], 'no field to go to, so the message is in sight');
    assert.equal(page.focus, 'Add to Cart');
    // This size does not come in red. The old select shows it as chosen, so it is sent, and the store refuses it.
    choose(c, 1, '8');
    assert.equal(c.statusMessage, '');
    add(c);
    assert.equal(shown(c, 'addDisabled', { gift: tee }), true, 'while it is added');
    assert.equal(page.sent[1].fields['selected_options[141]'], '8');
    await page.sent[1].answer(400, { error: 'This gift is out of stock.' });
    assert.equal(c.statusMessage, 'This gift is out of stock.');
    draw(page);
    assert.equal(page.status.scrolled.length, 2);

    shown(c, 'close');
    assert.equal(shown(c, 'open'), false);
    assert.equal(page.focus, 'trigger 12');
    assert.equal(page.document.body.style.overflow, '');

    c.openDialog();
    draw(page);
    await page.sent[2].answer(200, [{ ...TEE, image_url: 'https://x.invalid/b.jpg' }]);
    assert.equal(c.gifts[0].image_url, 'https://x.invalid/b.jpg', 'the second time too');
    choose(c, 0, '50');
    choose(c, 1, '7');
    add(c);
    await page.sent[3].answer(200, { success: true, added: 1, message: 'Gift added to your cart.' });
    assert.deepEqual(page.went, [CART_URL]);
});

test('1.3.1: without gifts the popup says so once', async () => {
    const page = popupPage({ component: 'freeGiftPopup' });
    const c = page.popup(12);
    c.openDialog();
    draw(page);
    await page.sent[0].answer(200, []);
    assert.equal(c.statusMessage, LABELS.noGifts);
    assert.equal(shown(c, 'showEmpty'), false);
    assert.equal(shown(c, 'noGiftsLabel'), '');
});

test('1.3.1: where the script of the copy has run, its own popup is used', () => {
    const own = { isOwn: true };
    const page = popupPage({ component: 'freeGiftPopup', window: { freeGiftPopup: () => ({ ...own, init() {} }) } });
    assert.equal(page.popup(12).isOwn, true);
});

test('1.3.1: the bar waits for the section data and then follows it', () => {
    const { announcer, component } = barPage();
    const c = component(null, 0);
    assert.deepEqual(plain(c.bars), []);
    c.onPrivateContent(sections({ bars: [bar('Spend $10 more')], data_id: 1000 }));
    assert.equal(c.bars[0].message, 'Spend $10 more');
    assert.deepEqual(announcer.said, []);
    c.onPrivateContent(sections({ bars: [bar('Spend $5 more')], data_id: 1001 }));
    assert.deepEqual(announcer.said, ['Spend $5 more']);
});

/** A page with a countdown in the HTML of version 1.3.1, and a clock that moves only when the test says so. */
function oldCountdownPage(left) {
    const page = { now: 1800000000000, tick: null };
    const { freeGiftCountdown } = load('widget/countdown-component.phtml', 'freeGiftCountdown', {
        Date: { now: () => page.now },
        setInterval: (task, pause) => {
            assert.equal(pause, SECOND);
            page.tick = task;
            return 7;
        },
        clearInterval: (id) => {
            if (id === 7) page.tick = null;
        }
    });
    page.countdown = make(freeGiftCountdown, {
        endTimestamp: left === null ? undefined : String((page.now + left) / SECOND)
    });
    page.countdown.init();
    page.numbers = () => ['days', 'hours', 'minutes', 'seconds'].map((name) => page.countdown[name]).join(' ');
    return page;
}

test('1.3.1: the countdown shows its four numbers, and changes them each second until the end', () => {
    const page = oldCountdownPage(12 * DAY + 3 * HOUR + 4 * MINUTE + 5 * SECOND);
    assert.equal(page.numbers(), '12 03 04 05');
    assert.equal(shown(page.countdown, 'isRunning'), true);
    page.now += 6 * SECOND;
    page.tick();
    assert.equal(page.numbers(), '12 03 03 59');
    page.now += 13 * DAY;
    page.tick();
    assert.equal(page.numbers(), '0 00 00 00');
    assert.equal(page.countdown.expired, true);
    assert.equal(shown(page.countdown, 'isRunning'), false);
    assert.equal(page.tick, null, 'nothing is left running');
});

test('1.3.1: a countdown without an end has ended, and one that Hyvä takes away stops', () => {
    const ended = oldCountdownPage(null);
    assert.equal(ended.countdown.expired, true);
    assert.equal(ended.tick, null);
    const page = oldCountdownPage(HOUR);
    assert.notEqual(page.tick, null);
    page.countdown.destroy();
    assert.equal(page.tick, null);
});
