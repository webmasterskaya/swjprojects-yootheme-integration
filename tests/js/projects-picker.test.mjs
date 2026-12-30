import assert from 'node:assert/strict';
import { before, test } from 'node:test';
import { setImmediate } from 'node:timers/promises';
import { runInNewContext } from 'node:vm';
import { rollup } from 'rollup';
import { manifestVersion, pickerName } from '../../build/assets.js';
import config from '../../rollup.config.mjs';

const route = 'swjprojects/projects';
const name = pickerName(manifestVersion());
const scripts = new Map();

// Build both Customizer scripts without writing to the local site.
before(async () => {
    const { output, ...input } = config;
    const build = await rollup(input);
    try {
        for (const options of output) {
            const { output: [script] } = await build.generate(options);
            assert.deepEqual(script.imports, []);
            scripts.set(script.fileName, script.code);
        }
    } finally {
        await build.close();
    }
});

test('both bundles run as classic scripts without adding globals to the Customizer', () => {
    for (const suffix of ['.js', '.min.js']) {
        const code = scripts.get(name + suffix);
        assert.ok(code);
        const scope = { setInterval() {}, setTimeout() {} };
        runInNewContext(code, scope);
        assert.deepEqual(Object.keys(scope), ['setInterval', 'setTimeout']);
    }
});

function boot(locale = 'en_GB', dom = {}) {
    let tick, open, modal;
    const timers = new Set();
    const app = {
        $events: {
            on(name, callback) {
                assert.equal(name, 'openItemPicker');
                open = callback;
            },
        },
        $modal(options) {
            modal = options;
            return { show: () => Promise.resolve() };
        },
    };
    runInNewContext(scripts.get(name + '.min.js'), {
        document: { querySelector: () => ({ __vue__: app }), ...dom },
        window: { yootheme: { config: { locale } } },
        Node: { TEXT_NODE: 3 },
        MutationObserver: class { observe() {} },
        requestAnimationFrame: (fn) => fn(),
        setInterval(fn) { tick = fn; },
        clearInterval() {},
        setTimeout(fn) { timers.add(fn); return fn; },
        clearTimeout(fn) { timers.delete(fn); },
    });
    tick();

    const requests = [];
    function picker() {
        let stopped = false;
        open({ stopPropagation() { stopped = true; } }, { route });
        assert.ok(stopped);
        const vm = {
            ...modal.data(),
            ...modal.methods,
            $http: {
                get(url, { params }) {
                    assert.equal(url, route);
                    return new Promise((resolve, reject) => {
                        requests.push({ ...params, reply: (items) => resolve({ body: { items } }), reject });
                    });
                },
            },
        };
        modal.created.call(vm);
        return { vm, requests, timers, destroy: () => modal.beforeDestroy.call(vm) };
    }

    return { open, picker };
}

test('other YOOtheme selectors keep their default picker', () => {
    const { open } = boot();
    assert.equal(open({ stopPropagation: assert.fail }, { route: 'article' }), undefined);
    assert.equal(open({ stopPropagation: assert.fail }, null), undefined);
});

test('appends the next page, stops at a short page and resolves IDs as strings', async () => {
    const { vm, requests } = boot().picker();
    assert.equal(requests[0].offset, 0);
    assert.equal(requests[0].limit, 20);
    const page = Array.from({ length: 20 }, (_, id) => ({ id: id + 1 }));
    requests[0].reply(page);
    await setImmediate();
    assert.equal(vm.exhausted, false);
    vm.more();
    assert.equal(requests[1].offset, 20);
    requests[1].reply([{ id: 21 }]);
    await setImmediate();
    assert.equal(vm.items.length, 21);
    assert.equal(vm.items[0].id, 1);
    assert.equal(vm.exhausted, true);
    assert.equal(vm.loading, false);
    let result;
    vm.$emit = (...args) => { result = args; };
    vm.pick(vm.items.at(-1));
    assert.deepEqual(result, ['resolve', '21']);
});

test('a stale response cannot populate the list during debounce or overwrite newer results', async () => {
    const { vm, requests, timers } = boot().picker();
    vm.search = 'old';
    vm.onSearch();
    requests[0].reply([{ id: 1 }]);
    await setImmediate();
    assert.equal(vm.items.length, 0);
    assert.equal(vm.loading, true);
    vm.debounce();
    vm.search = 'ignored';
    vm.onSearch();
    const cancelled = vm.debounce;
    vm.search = 'com_%';
    vm.onSearch();
    assert.equal(timers.has(cancelled), false);
    const latest = vm.debounce();
    assert.equal(requests[2].search, 'com_%');
    assert.equal(requests[2].offset, 0);
    requests[2].reply([{ id: 3 }]);
    await latest;
    requests[1].reply([{ id: 2 }]);
    await setImmediate();
    assert.deepEqual(vm.items, [{ id: 3 }]);
    assert.equal(vm.loading, false);
});

test('request failure ends loading and a new search recovers', async () => {
    const { vm, requests } = boot().picker();
    requests[0].reject(new Error('offline'));
    await setImmediate();
    assert.equal(vm.loading, false);
    assert.equal(vm.exhausted, true);
    vm.onSearch();
    const retry = vm.debounce();
    requests[1].reply([{ id: 2 }]);
    await retry;
    assert.deepEqual(vm.items, [{ id: 2 }]);
});

test('closing the modal cancels the debounce and ignores in-flight results', async () => {
    const { vm, requests, destroy } = boot().picker();
    destroy();
    requests[0].reply([{ id: 1 }]);
    await setImmediate();
    assert.equal(vm.items.length, 0);

    const pending = boot().picker();
    pending.vm.onSearch();
    assert.ok(pending.timers.has(pending.vm.debounce));
    pending.destroy();
    assert.equal(pending.timers.has(pending.vm.debounce), false);
});

test('Russian editor labels revert when Vue reuses the panel for another source', () => {
    const text = { nodeType: 3, nodeValue: 'Dynamic' };
    const input = { placeholder: 'No limit.' };
    const select = { selectedOptions: [{ text: 'SWJProjects - Проект' }], querySelectorAll: () => [] };
    const tabs = {
        querySelector: () => ({ closest: () => select }),
        querySelectorAll: (selector) => selector.includes('input') ? [input] : [{ childNodes: [text] }],
    };
    let refresh;
    boot('ru_RU', {
        querySelectorAll: (selector) => selector === '.yo-sidebar-tabs-content' ? [tabs] : [],
        addEventListener(name, callback) { if (name === 'change') refresh = callback; },
    });
    assert.equal(text.nodeValue, 'Данные');
    assert.equal(input.placeholder, 'Без ограничений');
    select.selectedOptions[0].text = 'Article';
    refresh();
    assert.equal(text.nodeValue, 'Dynamic');
    assert.equal(input.placeholder, 'No limit.');
});
