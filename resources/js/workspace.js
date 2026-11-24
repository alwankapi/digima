let pending = false;
let timer;
let failures = 0;
const dirtyForms = new WeakSet();
const heldRegions = new Set();

function announce(message) {
    let status = document.getElementById('workspace-status');
    if (!status) {
        status = document.createElement('p');
        status.id = 'workspace-status';
        status.className = 'fixed bottom-4 right-4 rounded-lg bg-blue-600 px-4 py-3 text-sm text-white shadow-lg z-50';
        status.setAttribute('role', 'status');
        document.body.append(status);
    }
    status.textContent = message;
}

function isProtected(region) {
    return region.contains(document.activeElement)
        || [...region.querySelectorAll('form')].some(form => dirtyForms.has(form))
        || region.querySelector('dialog[open], [popover]:popover-open');
}

function applyRegions(page) {
    const scroll = [window.scrollX, window.scrollY];
    document.querySelectorAll('[data-workspace-region]').forEach(region => {
        const key = region.dataset.workspaceRegion;
        const next = page.querySelector(`[data-workspace-region="${key}"]`);
        if (!region.isConnected || !next || region.isEqualNode(next)) return;
        if (isProtected(region)) {
            region.querySelectorAll('form').forEach(form => {
                if (![...next.querySelectorAll('form')].some(candidate => candidate.action === form.action)) {
                    form.querySelectorAll('button[type="submit"], button:not([type]), input[type="submit"]').forEach(button => { button.disabled = true; });
                }
            });
            heldRegions.add(key);
            return;
        }
        heldRegions.delete(key);
        const scrollers = [region, ...region.querySelectorAll('*')].filter(node => node.scrollTop || node.scrollLeft)
            .map(node => ({ index: [...region.querySelectorAll('*')].indexOf(node), top: node.scrollTop, left: node.scrollLeft }));
        region.replaceWith(next);
        const children = [...next.querySelectorAll('*')];
        scrollers.forEach(({ index, top, left }) => {
            const node = index === -1 ? next : children[index];
            if (node) { node.scrollTop = top; node.scrollLeft = left; }
        });
    });
    window.scrollTo(...scroll);
    document.dispatchEvent(new CustomEvent('workspace:rendered'));
    if (heldRegions.size) announce('Data terbaru tersedia. Isian tetap aman; selesaikan atau reset form untuk memperbarui bagian ini.');
}

export function scheduleSync() {
    pending = true;
    clearTimeout(timer);
    timer = setTimeout(sync, 200);
}

async function sync() {
    if (!pending || sync.running) return;
    pending = false;
    sync.running = true;
    try {
        const response = await fetch(window.location.href, {
            credentials: 'same-origin', cache: 'no-store', headers: { Accept: 'text/html' },
        });
        if ([401, 403, 404, 419].includes(response.status) || response.redirected) {
            document.querySelectorAll('[data-workspace-content] form').forEach(form => {
                form.querySelectorAll('button[type="submit"], button:not([type]), input[type="submit"]').forEach(button => { button.disabled = true; });
            });
            announce('Akses atau status tugas berubah. Pengiriman dinonaktifkan; salin isian sebelum meninggalkan halaman.');
            return;
        }
        if (!response.ok) throw new Error('Sync failed');
        const page = new DOMParser().parseFromString(await response.text(), 'text/html');
        if (pending) return;
        applyRegions(page);
        document.dispatchEvent(new CustomEvent('workspace:snapshot', { detail: page }));
        failures = 0;
        if (!heldRegions.size) document.getElementById('workspace-status')?.remove();
    } catch {
        announce('Sinkronisasi tertunda. Mencoba kembali otomatis; isian tetap aman.');
        pending = true;
        clearTimeout(timer);
        timer = setTimeout(sync, Math.min(30000, 1000 * 2 ** failures++));
    } finally {
        sync.running = false;
        if (pending && failures === 0) scheduleSync();
    }
}

for (const type of ['input', 'change']) document.addEventListener(type, event => {
    if (event.target.form && event.target.form.method.toLowerCase() !== 'get') dirtyForms.add(event.target.form);
});
document.addEventListener('reset', event => {
    dirtyForms.delete(event.target);
    scheduleSync();
});
document.addEventListener('focusout', () => { if (heldRegions.size) scheduleSync(); });
document.addEventListener('visibilitychange', () => { if (!document.hidden) scheduleSync(); });
window.addEventListener('online', scheduleSync);

if (window.Echo && window.authUserId) {
    window.Echo.private(`user.${window.authUserId}`).listen('WorkspaceUpdated', scheduleSync);
    let connected = false;
    window.Echo.connector.pusher.connection.bind('connected', () => {
        if (connected) scheduleSync();
        connected = true;
    });
    // ponytail: polling repairs missed database notifications; use notification broadcasts when traffic warrants it.
    setInterval(() => { if (!document.hidden) scheduleSync(); }, 15000);
}

