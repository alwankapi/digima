import assert from 'node:assert/strict';
import { readFile } from 'node:fs/promises';
import vm from 'node:vm';

class Element {
    children = [];
    dataset = {};
    listeners = {};
    attributes = {};
    innerHTML = '';
    scrollTop = 0;
    style = {};
    classList = { add() {}, remove() {} };
    get firstElementChild() { return this.children[0]; }
    getBoundingClientRect() { return { bottom: 50, right: 900 }; }
    addEventListener(type, callback) { this.listeners[type] = callback; }
    setAttribute(name, value) { this.attributes[name] = value; }
    append(...nodes) { nodes.forEach(node => { node.parent = this; this.children.push(node); }); }
    replaceChildren(...nodes) { this.children = nodes; }
    remove() { this.parent.children = this.parent.children.filter(node => node !== this); }
    contains(node) { return this === node || this.children.some(child => child.contains(node)); }
    matches() { return false; }
    focus() { document.activeElement = this; }
    querySelectorAll() { return []; }
}
const body = new Element();
const fallback = new Element();
const list = new Element();
const summary = new Element();
const soundOn = new Element();
soundOn.dataset.soundIcon = 'on';
const soundOff = new Element();
soundOff.dataset.soundIcon = 'off';
fallback.querySelectorAll = selector => selector === '[data-sound-icon]' ? [soundOn, soundOff] : [];
const dropdown = new Element();
dropdown.querySelector = selector => selector === '#notificationList' ? list : selector === 'summary' ? summary : fallback;
const listeners = {};
const timers = new Map();
let timerId = 0;
const document = {
    body, activeElement: null,
    createElement: () => new Element(),
    getElementById: id => body.children.find(node => node.id === id),
    querySelectorAll: () => [dropdown],
    addEventListener: (type, callback) => { listeners[type] = callback; },
};
const container = new Element();
container.id = 'notification-toasts';
body.append(container);
let sounds = 0;
let storedSound = null;
let audio;
let rejectPlayback = false;
class Audio {
    constructor() { audio = this; }
    muted = false;
    currentTime = 0;
    pause() {}
    async play() {
        if (rejectPlayback) throw new Error('Audio blocked');
        if (!this.muted) sounds++;
    }
}
const context = { document, console, window: { Audio, localStorage: { getItem: () => storedSound, setItem: (key, value) => { storedSound = value; } }, innerWidth: 1000, addEventListener() {} }, requestAnimationFrame: callback => callback(), setTimeout: callback => { timers.set(++timerId, callback); return timerId; }, clearTimeout: id => timers.delete(id) };
const flushTimers = () => { const callbacks = [...timers.values()]; timers.clear(); callbacks.forEach(callback => callback()); };
vm.createContext(context);
vm.runInContext(await readFile(new URL('../resources/js/notifications.js', import.meta.url), 'utf8'), context);
const item = (id, read = 'unread') => ({
    dataset: { readUrl: `/notifications/${id}`, read },
    querySelector: selector => ({ textContent: selector === '.notification-item-title' ? '<script>unsafe</script>' : 'Konten diperbarui' }),
});
const snapshot = async items => {
    listeners['workspace:snapshot']({ detail: { querySelector: () => ({ querySelectorAll: () => items, innerHTML: '', childNodes: [] }) } });
    await new Promise(resolve => setImmediate(resolve));
};
await snapshot([item(1)]);
assert.equal(container.children.length, 1);
const toast = container.children[0];
assert.equal(toast.children[1].children[0].children[0].textContent, '<script>unsafe</script>');
assert.equal(toast.children[1].children[0].children[1].textContent, 'sekarang');
assert.equal(document.activeElement, null, 'Toast must not steal focus');
await snapshot([item(1)]);
await snapshot([item(2, 'read')]);
assert.equal(container.children.length, 1, 'Repeated or read notifications must not toast');
toast.listeners.mouseenter();
assert.equal(timers.size, 0, 'Hover pauses dismissal');
toast.listeners.mouseleave();
assert.equal(timers.size, 1);
let stopped = false;
toast.children[1].children[0].children[0].listeners.click({ preventDefault() {}, stopPropagation() { stopped = true; } });
assert.equal(stopped, true);
assert.equal(dropdown.open, true);
assert.equal(document.activeElement, summary);
flushTimers();
assert.equal(container.children.length, 0);
await snapshot([item(3), item(4)]);
assert.equal(container.children.length, 2, 'Each notification gets its own card');
await snapshot([item(5), item(6), item(7), item(8), item(9)]);
assert.equal(container.children.length, 4, 'At most four cards, including during exit');
container.children[0].children[2].listeners.click();
flushTimers();
flushTimers();
assert.equal(container.children.length, 0, 'Close and timeout remove cards after exit animation');
assert.equal(sounds, 3, 'Fresh batches attempt playback after reload without internal unlock flag');
sounds = 0;
document.activeElement = null;
await listeners.pointerup();
await snapshot([item(10), item(11)]);
assert.equal(sounds, 1, 'One sound per fresh notification batch');
await snapshot([item(10), item(11), item(12, 'read')]);
assert.equal(sounds, 1, 'Repeated and read notifications stay silent');
await fallback.listeners.click();
assert.equal(storedSound, 'off');
assert.equal(fallback.attributes['aria-pressed'], 'false');
assert.equal(fallback.attributes['aria-label'], 'Aktifkan suara notifikasi');
assert.equal(soundOn.hidden, true);
assert.equal(soundOff.hidden, false);
await snapshot([item(13)]);
assert.equal(sounds, 1, 'Muted notifications stay silent');
await fallback.listeners.click();
await snapshot([item(14)]);
assert.equal(sounds, 3, 'Enabling previews sound, then fresh notifications chime');
assert.equal(soundOn.hidden, false);
assert.equal(soundOff.hidden, true);
assert.equal(audio.volume, 0.7);
assert.equal(audio.muted, false);
rejectPlayback = true;
await snapshot([item(17)]);
assert.equal(sounds, 3, 'Rejected playback does not produce sound');
assert.equal(fallback.hidden, false);
assert.match(fallback.textContent, /Suara gagal diputar/);
await fallback.listeners.click();
await fallback.listeners.click();
assert.match(fallback.textContent, /Suara gagal diputar/);
assert.equal(container.children.length, 4, 'Blocked audio must not break toasts');
rejectPlayback = false;
await snapshot([item(18)]);
assert.equal(sounds, 4, 'Playback recovers on next fresh notification');
dropdown.append(summary);
summary.focus();
await snapshot([item(19)]);
assert.equal(sounds, 5, 'Focused dropdown still announces fresh notifications');
assert.equal(document.activeElement, summary, 'Notification arrival preserves focus');
await snapshot([item(19)]);
assert.equal(sounds, 5, 'Focused snapshots are deduplicated');
const wav = await readFile(new URL('../public/notification.wav', import.meta.url));
assert.equal(wav.toString('ascii', 0, 4), 'RIFF');
assert.equal(wav.toString('ascii', 8, 12), 'WAVE');
assert.ok(wav.length > 44, 'Notification audio contains PCM samples');
console.log('notification-toast: passed');
