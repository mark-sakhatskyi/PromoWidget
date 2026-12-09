const assert = require('node:assert/strict');
const fs = require('node:fs');
const path = require('node:path');
const test = require('node:test');
const vm = require('node:vm');

const root = path.join(__dirname, '..');
const template = fs.readFileSync(path.join(root, 'view/frontend/templates/widget.phtml'), 'utf8');
const loader = new vm.Script(template.match(/<<<'JS'\n([\s\S]*?)\nJS;/)[1], { filename: 'widget.phtml' });
const widgetScript = new vm.Script(
    fs.readFileSync(path.join(root, 'view/frontend/web/js/widget.js'), 'utf8'),
    { filename: 'widget.js' }
);

function storefront({ autoOpen = '1', delay = '5', repeat = '15', color = '', blocked = false,
    lastLocal = null, lastSession = null, luma = false, audienceUrl = '' } = {}) {
    let time = 100;
    let nextTimer = 0;
    const epoch = 1700000000000;
    const timers = new Map();
    const scripts = [];
    const styles = new Map();
    const attributes = new Map();
    const focused = [];
    const launcher = Object.assign(new EventTarget(), {
        focus: () => focused.push('launcher'),
        setAttribute: (name, value) => attributes.set(name, value)
    });
    const close = new EventTarget();
    const panel = {
        hidden: true, querySelector: () => close, contains: () => false,
        focus: () => focused.push('panel')
    };
    const offer = { hidden: false };
    const elements = {
        '[data-promo-launcher]': launcher, '[data-promo-panel]': panel, '[data-promo-offer]': offer
    };
    const widget = Object.assign(new EventTarget(), {
        hidden: true,
        dataset: { autoOpen, delay, repeatMinutes: repeat, buttonColor: color,
            storeId: '1', widgetScript: '/widget.js', audienceUrl },
        querySelector: selector => elements[selector] || null,
        hasAttribute: name => name === 'data-defer-widget-script' && !luma,
        style: { setProperty: (name, value) => styles.set(name, value) }
    });
    const key = 'promo-widget:last-open:1';
    const local = new Map(lastLocal === null ? [] : [[key, String(epoch - lastLocal)]]);
    const session = new Map(lastSession === null ? [] : [[key, String(epoch - lastSession)]]);
    const storage = data => ({ getItem: id => data.get(id) ?? null, setItem: (id, value) => data.set(id, value) });
    const window = Object.assign(new EventTarget(), {
        setTimeout(callback, delay) {
            timers.set(++nextTimer, { callback, due: time + delay });
            return nextTimer;
        },
        clearTimeout: id => timers.delete(id)
    });
    for (const [name, data] of [['localStorage', local], ['sessionStorage', session]]) {
        Object.defineProperty(window, name, { get() {
            if (blocked) throw new Error('Storage blocked');
            return storage(data);
        } });
    }
    let respond;
    const response = new Promise(resolve => { respond = resolve; });
    const context = vm.createContext({
        window, AbortController, fetch: () => response,
        performance: { now: () => time },
        Date: class extends Date { static now() { return epoch + time; } },
        document: {
            querySelector: () => widget, querySelectorAll: () => [widget],
            createElement: () => Object.assign(new EventTarget(), { remove() {} }),
            head: { appendChild: script => scripts.push(script) }
        }
    });
    loader.runInContext(context);

    return {
        scripts, widget, panel, focused, attributes, styles, local, session, key,
        interact: () => window.dispatchEvent(new Event('mouseover')),
        click: () => launcher.dispatchEvent(new Event('click')),
        fail: () => scripts.at(-1).dispatchEvent(new Event('error')),
        load() {
            const script = scripts.at(-1);
            assert.ok(script);
            widgetScript.runInContext(context);
            script.dispatchEvent(new Event('load'));
        },
        resolveAudience: json => respond({ ok: true, json: async () => json }),
        advance(ms) {
            const end = time + ms;
            while (true) {
                const next = [...timers].sort((a, b) => a[1].due - b[1].due)[0];
                if (!next || next[1].due > end) break;
                const [id, { callback, due }] = next;
                time = due;
                timers.delete(id);
                callback();
            }
            time = end;
        }
    };
}

for (const delay of ['5', '']) {
    test('auto-opens at five seconds without interaction (delay ' + JSON.stringify(delay) + ')', () => {
        const page = storefront({ delay });
        assert.equal(page.scripts.length, 1);
        page.advance(800);
        page.load();
        page.advance(4199);
        assert.equal(page.panel.hidden, true);
        page.advance(1);
        assert.equal(page.panel.hidden, false);
        assert.equal(page.attributes.get('aria-expanded'), 'true');
        assert.deepEqual(page.focused, []);
    });
}

test('allows an explicit zero delay', () => {
    const page = storefront({ delay: '0' });
    page.load();
    page.advance(0);
    assert.equal(page.panel.hidden, false);
});

test('a recent opening prevents auto-open, but manual opening still works', () => {
    const page = storefront({ lastLocal: 2000 });
    page.load();
    page.advance(5000);
    assert.equal(page.panel.hidden, true);
    page.click();
    assert.equal(page.panel.hidden, false);
    assert.deepEqual(page.focused, ['panel']);
});

test('zero repeat interval uses session storage', () => {
    const first = storefront({ delay: '0', repeat: '0', lastLocal: 2000 });
    first.load();
    first.advance(0);
    assert.equal(first.panel.hidden, false);
    assert.ok(first.session.has(first.key));

    const next = storefront({ delay: '0', repeat: '0', lastSession: 2000 });
    next.load();
    next.advance(0);
    assert.equal(next.panel.hidden, true);
});

test('blocked storage does not prevent automatic opening', () => {
    const page = storefront({ blocked: true });
    page.load();
    page.advance(5000);
    assert.equal(page.panel.hidden, false);
});

test('auto-open retries once after a script download error', () => {
    const page = storefront();
    page.fail();
    page.advance(999);
    assert.equal(page.scripts.length, 1);
    page.advance(1);
    assert.equal(page.scripts.length, 2);
    page.load();
    page.advance(4000);
    assert.equal(page.panel.hidden, false);
});

test('repeated download errors stop automatic retries and allow a new attempt on interaction', () => {
    const page = storefront();
    page.fail();
    page.advance(1000);
    page.fail();
    page.advance(10000);
    assert.equal(page.scripts.length, 2);
    page.interact();
    assert.equal(page.scripts.length, 3);
});

test('manual mode stays lazy on Hyvä and uses the chosen color before the script download', () => {
    const page = storefront({ autoOpen: '0', color: '#ffffff' });
    assert.equal(page.scripts.length, 0);
    assert.equal(page.styles.get('--promo-widget-button-color'), '#ffffff');
    assert.equal(page.styles.get('--promo-widget-button-text'), '#000');
    page.click();
    page.load();
    assert.equal(page.panel.hidden, false);
    page.click();
    page.advance(10000);
    assert.equal(page.panel.hidden, true);
});

if (template.includes('data-defer-widget-script')) {
    test('Luma starts loading in manual mode and still waits for the launcher click', () => {
        const page = storefront({ autoOpen: '0', luma: true });
        assert.equal(page.scripts.length, 1);
        page.load();
        page.advance(10000);
        assert.equal(page.panel.hidden, true);
        page.click();
        assert.equal(page.panel.hidden, false);
    });
}

if (template.includes('data-audience-url')) {
    test('audience lookup time counts towards the delay', async () => {
        const page = storefront({ audienceUrl: '/audience' });
        page.load();
        page.advance(3000);
        assert.equal(page.widget.hidden, true);
        page.resolveAudience({});
        await new Promise(setImmediate);
        assert.equal(page.widget.hidden, false);
        page.advance(1999);
        assert.equal(page.panel.hidden, true);
        page.advance(1);
        assert.equal(page.panel.hidden, false);
    });
}
