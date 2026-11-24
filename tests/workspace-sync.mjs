import assert from 'node:assert/strict';
import { readFile } from 'node:fs/promises';
import vm from 'node:vm';

const listeners = new Map();
const jobs = [];
const form = { method: 'post', querySelectorAll: () => [] };
let replaced = false;
const next = { querySelectorAll: () => [] };
const region = {
    dataset: { workspaceRegion: 'detail' }, isConnected: true,
    contains: () => false,
    querySelectorAll: selector => selector === 'form' ? [form] : [],
    querySelector: () => null,
    isEqualNode: () => false,
    replaceWith: () => { replaced = true; },
};
const page = { querySelector: () => next };
const status = { textContent: '', remove() {} };
const context = {
    console, WeakSet, Set, Map,
    document: {
        activeElement: null,
        addEventListener: (type, callback) => listeners.set(type, callback),
        querySelectorAll: () => [region],
        getElementById: () => status,
        dispatchEvent() {},
    },
    window: { location: { href: 'http://localhost/my-tasks?status=revision&page=2' }, scrollX: 0, scrollY: 250, scrollTo() {}, addEventListener() {} },
    setTimeout: callback => { jobs.push(callback); return jobs.length; }, clearTimeout() {},
    CustomEvent: class {},
    DOMParser: class { parseFromString() { return page; } },
    fetch: async url => {
        assert.equal(url, 'http://localhost/my-tasks?status=revision&page=2');
        return { ok: true, status: 200, text: async () => '' };
    },
};
vm.createContext(context);
const source = (await readFile(new URL('../resources/js/workspace.js', import.meta.url), 'utf8')).replace('export function', 'function');
assert.equal(source.includes('location.reload'), false);
vm.runInContext(source, context);
listeners.get('input')({ target: { form } });
listeners.get('focusout')();
vm.runInContext('scheduleSync()', context);
await jobs.pop()();
assert.equal(replaced, false, 'Dirty form must survive blur and sync');
listeners.get('reset')({ target: form });
await jobs.pop()();
assert.equal(replaced, true, 'Reset form allows deferred region refresh');
console.log('workspace-sync: passed');
