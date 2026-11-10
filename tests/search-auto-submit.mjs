import assert from 'node:assert/strict';
import { readFileSync } from 'node:fs';
import vm from 'node:vm';

const source = readFileSync(new URL('../resources/js/app.js', import.meta.url), 'utf8')
    .split('document.querySelectorAll(\'form[data-auto-filter], form[data-filter-popover]\')')[1]
    .split('/* ==========================================================================')[0];
let timer;
let destination;
const search = { value: 'video', addEventListener(name, listener) { this[name] = listener; } };
const form = {
    elements: { search },
    matches: selector => selector === '[data-filter-popover]',
    querySelectorAll(selector) {
        assert.equal(selector, 'input[name="search"]', 'Manual filters must not receive auto-submit listeners');
        return [search];
    },
    addEventListener(name, listener) { this[name] = listener; },
};
vm.runInNewContext(`const forms = [form]; forms${source}`, {
    form, URL,
    window: { location: {
        href: 'https://example.test/content-planning?status=Approved&scope=overdue&page=3',
        assign(url) { destination = new URL(url); },
    } },
    clearTimeout() { timer = undefined; },
    setTimeout(callback, delay) { assert.equal(delay, 500); timer = callback; },
});
search.input({ isComposing: true });
assert.equal(timer, undefined);
search.input({ isComposing: false });
assert.equal(destination, undefined);
timer();
assert.equal(destination.searchParams.get('search'), 'video');
assert.equal(destination.searchParams.get('status'), 'Approved');
assert.equal(destination.searchParams.get('scope'), 'overdue');
assert.equal(destination.searchParams.has('page'), false);
search.value = '';
search.input({ isComposing: false });
timer();
assert.equal(destination.searchParams.has('search'), false);
search.input({ isComposing: false });
form.submit();
assert.equal(timer, undefined);
console.log('PASS: debounced search, clearing search, applied filters, pagination, composition, submit cancellation.');
