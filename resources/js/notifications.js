document.querySelectorAll('[data-notifications]').forEach(dropdown => {
    const summary = dropdown.querySelector('summary');
    const tabs = [...dropdown.querySelectorAll('[data-notification-filter]')];
    let items = [...dropdown.querySelectorAll('[data-notification-item]')];
    const feedback = dropdown.querySelector('[data-notification-feedback]');
    const bulkButtons = [...dropdown.querySelectorAll('[data-notification-bulk]')];
    let mode = 'all';
    let pending = false;
    const seen = new Set(items.map(item => item.dataset.readUrl));
    const soundButton = dropdown.querySelector('[data-notification-sound]');
    let soundEnabled = true;
    const audio = new window.Audio(dropdown.dataset.soundUrl);
    audio.preload = 'auto';
    audio.volume = 0.7;
    let audioUnlocked = false;
    let unlocking;
    const reportSoundError = error => {
        feedback.textContent = `Suara gagal diputar (${error.name || 'AudioError'}). Periksa volume tab/perangkat dan izin suara situs.`;
        feedback.hidden = false;
        console.warn('Notification audio playback failed:', error);
    };
    try { soundEnabled = window.localStorage.getItem('digima.notification-sound') !== 'off'; } catch {}
    const renderSound = () => {
        if (!soundButton) return;
        const label = soundEnabled ? 'Matikan suara notifikasi' : 'Aktifkan suara notifikasi';
        soundButton.setAttribute('aria-label', label);
        soundButton.setAttribute('title', label);
        soundButton.setAttribute('aria-pressed', String(soundEnabled));
        soundButton.querySelectorAll('[data-sound-icon]').forEach(icon => {
            icon.hidden = icon.dataset.soundIcon !== (soundEnabled ? 'on' : 'off');
        });

    };
    const unlockSound = () => {
        if (!soundEnabled || audioUnlocked) return Promise.resolve();
        if (unlocking) return unlocking;
        audio.muted = true;
        unlocking = audio.play().then(() => {
            audio.pause();
            audio.currentTime = 0;
            audioUnlocked = true;
        }).catch(reportSoundError).finally(() => {
            audio.muted = false;
            unlocking = null;
        });
        return unlocking;
    };
    const playSound = async () => {
        if (!soundEnabled) return;
        if (unlocking) await unlocking;
        if (!soundEnabled) return;
        try {
            audio.muted = false;
            audio.currentTime = 0;
            await audio.play();
            audioUnlocked = true;
        } catch (error) {
            reportSoundError(error);
        }
    };
    document.addEventListener('pointerup', unlockSound);
    document.addEventListener('touchend', unlockSound, { passive: true });
    document.addEventListener('keydown', unlockSound);
    soundButton?.addEventListener('click', async () => {
        soundEnabled = !soundEnabled;
        try { window.localStorage.setItem('digima.notification-sound', soundEnabled ? 'on' : 'off'); } catch {}
        renderSound();
        if (soundEnabled) {
            feedback.hidden = true;
            await playSound();
        } else {
            audio.pause();
        }
    });
    renderSound();
    const render = () => {
        const remaining = items.filter(item => item.dataset.deleted !== 'true');
        const unread = remaining.filter(item => item.dataset.read === 'unread').length;
        const counts = { all: remaining.length, unread, read: remaining.length - unread };
        tabs.forEach(tab => {
            const active = tab.dataset.notificationFilter === mode;
            tab.setAttribute('aria-selected', String(active));
            tab.tabIndex = active ? 0 : -1;
            tab.textContent = `${tab.dataset.label} (${counts[tab.dataset.notificationFilter]})`;
        });
        dropdown.querySelector('#notificationList').setAttribute('aria-labelledby', `notificationTab-${mode}`);
        items.forEach(item => {
            const read = item.dataset.read === 'read';
            item.hidden = item.dataset.deleted === 'true' || (mode !== 'all' && item.dataset.read !== mode);
            item.querySelector('[data-notification-action="read"]').hidden = read;
            item.querySelector('.notification-unread-dot').hidden = read;
        });
        dropdown.querySelectorAll('[data-notification-group]').forEach(group => {
            group.hidden = ![...group.querySelectorAll('[data-notification-item]')].some(item => !item.hidden);
        });
        const badge = dropdown.querySelector('[data-notification-badge]');
        badge.hidden = unread === 0;
        badge.textContent = unread > 9 ? '9+' : String(unread);
        summary.setAttribute('aria-label', `Notifikasi, ${unread} belum dibaca`);
        dropdown.querySelector('[data-notification-empty]').hidden = counts[mode] > 0;
        bulkButtons.forEach(button => { button.disabled = pending || counts[button.dataset.notificationBulk === 'read' ? 'unread' : 'read'] === 0; });
        dropdown.querySelectorAll('[data-notification-action]').forEach(button => { button.disabled = pending; });
    };
    const mutate = async (targets, action, url, method) => {
        if (pending) return false;
        const snapshot = targets.map(item => ({ item, read: item.dataset.read, deleted: item.dataset.deleted }));
        pending = true;
        feedback.hidden = true;
        targets.forEach(item => { if (action === 'read') item.dataset.read = 'read'; else item.dataset.deleted = 'true'; });
        render();
        try {
            const response = await fetch(url, {
                method,
                credentials: 'same-origin',
                headers: { Accept: 'application/json', 'X-CSRF-TOKEN': dropdown.dataset.token },
            });
            if (!response.ok || response.redirected) throw new Error('Request failed');
            feedback.textContent = action === 'read' ? 'Notifikasi ditandai sudah dibaca.' : 'Notifikasi dihapus.';
            feedback.hidden = false;
            return true;
        } catch {
            snapshot.forEach(({ item, read, deleted }) => {
                item.dataset.read = read;
                if (deleted === undefined) delete item.dataset.deleted; else item.dataset.deleted = deleted;
            });
            feedback.textContent = 'Perubahan gagal disimpan. Silakan coba lagi.';
            feedback.hidden = false;
            return false;
        } finally {
            pending = false;
            render();
        }
    };
    tabs.forEach((tab, index) => {
        tab.addEventListener('click', () => { mode = tab.dataset.notificationFilter; render(); });
        tab.addEventListener('keydown', event => {
            if (!['ArrowLeft', 'ArrowRight', 'Home', 'End'].includes(event.key)) return;
            event.preventDefault();
            const next = event.key === 'Home' ? 0 : event.key === 'End' ? tabs.length - 1 : (index + (event.key === 'ArrowRight' ? 1 : -1) + tabs.length) % tabs.length;
            tabs[next].click();
            tabs[next].focus();
        });
    });
    const bindItems = () => items.forEach(item => {
        item.querySelectorAll('[data-notification-action]').forEach(button => button.addEventListener('click', async () => {
            const action = button.dataset.notificationAction;
            const success = await mutate([item], action, action === 'read' ? item.dataset.readUrl : item.dataset.deleteUrl, action === 'read' ? 'PATCH' : 'DELETE');
            if (success && item.hidden) tabs.find(tab => tab.dataset.notificationFilter === mode).focus();
        }));
        item.querySelector('[data-notification-open]').addEventListener('click', async event => {
            event.preventDefault();
            if (pending) return;
            const link = event.currentTarget;
            const success = item.dataset.read === 'read' || await mutate([item], 'read', item.dataset.readUrl, 'PATCH');
            if (success && !link.hasAttribute('data-no-url')) window.location.assign(link.href);
        });
    });
    bindItems();
    document.addEventListener('workspace:snapshot', event => {
        if (pending) return;
        const next = event.detail.querySelector('[data-notifications] #notificationList');
        const current = dropdown.querySelector('#notificationList');
        if (!next) return;
        const incoming = [...next.querySelectorAll('[data-notification-item]')];
        const fresh = incoming.filter(item => !seen.has(item.dataset.readUrl) && item.dataset.read === 'unread');
        incoming.forEach(item => seen.add(item.dataset.readUrl));
        if (fresh.length) playSound();
        fresh.slice(0, 4).reverse().forEach(item => showNotificationToast(item, dropdown));
        if (dropdown.contains(document.activeElement) || current.innerHTML === next.innerHTML) return;
        const scroll = current.scrollTop;
        current.replaceChildren(...next.childNodes);
        current.scrollTop = scroll;
        items = [...dropdown.querySelectorAll('[data-notification-item]')];
        bindItems();
        render();
    });
    bulkButtons.forEach(button => button.addEventListener('click', async () => {
        const action = button.dataset.notificationBulk;
        const targets = items.filter(item => item.dataset.deleted !== 'true' && item.dataset.read === (action === 'read' ? 'unread' : 'read'));
        await mutate(targets, action, button.dataset.url, action === 'read' ? 'POST' : 'DELETE');
        if (button.disabled) tabs.find(tab => tab.dataset.notificationFilter === mode).focus();
    }));
    dropdown.addEventListener('toggle', () => summary.setAttribute('aria-expanded', String(dropdown.open)));
    document.addEventListener('click', event => { if (!dropdown.contains(event.target)) dropdown.open = false; });
    document.addEventListener('keydown', event => {
        if (event.key === 'Escape' && (dropdown.open || dropdown.contains(document.activeElement))) {
            dropdown.open = false;
            summary.focus();
        }
    });
    render();


});

function showNotificationToast(item, dropdown) {
    const container = document.getElementById('notification-toasts');
    if (!container) return;
    while (container.children.length >= 4) container.firstElementChild.dismiss(true);
    const toast = document.createElement('article');
    toast.className = 'pointer-events-auto relative flex items-start gap-3 rounded-xl border border-gray-200 bg-white p-3 shadow-lg hover:bg-gray-50 -translate-y-4 sm:translate-y-0 sm:translate-x-full opacity-0 transition duration-300 ease-out motion-reduce:transition-none';
    const title = item.querySelector('.notification-item-title').textContent.trim();
    const initials = document.createElement('div');
    initials.className = 'flex size-10 shrink-0 items-center justify-center rounded-full bg-blue-100 text-sm font-medium text-blue-700';
    initials.setAttribute('aria-hidden', 'true');
    initials.textContent = title.split(/\s+/).slice(0, 2).map(word => [...word][0]).join('').toUpperCase();
    const content = document.createElement('div');
    content.className = 'min-w-0 flex-1';
    const heading = document.createElement('div');
    heading.className = 'flex items-center justify-between gap-2 pr-5';
    const open = document.createElement('a');
    open.className = 'truncate text-sm font-medium text-gray-900 after:absolute after:inset-0 after:rounded-xl focus-visible:outline-2 focus-visible:outline-blue-600';
    const source = item.querySelector('[data-notification-open]');
    open.href = source.href;
    open.textContent = title;
    const time = document.createElement('span');
    time.className = 'shrink-0 text-xs text-gray-400';
    time.textContent = 'sekarang';
    const description = document.createElement('p');
    description.className = 'line-clamp-2 break-words text-sm text-gray-600';
    description.textContent = item.querySelector('.notification-description')?.textContent || 'Ada pembaruan untuk Anda.';
    const close = document.createElement('button');
    close.type = 'button';
    close.className = 'relative z-10 shrink-0 text-gray-400 hover:text-gray-600 focus-visible:outline-2 focus-visible:outline-blue-600';
    close.setAttribute('aria-label', 'Tutup notifikasi');
    close.textContent = '×';
    let timer;
    let leaving = false;
    const dismiss = (immediate = false) => {
        clearTimeout(timer);
        if (toast.contains(document.activeElement)) dropdown.querySelector('summary').focus();
        if (immediate) { toast.remove(); return; }
        if (leaving) return;
        leaving = true;
        toast.classList.add('-translate-y-4', 'sm:translate-x-full', 'opacity-0', 'duration-200', 'ease-in');
        timer = setTimeout(() => toast.remove(), 200);
    };
    toast.dismiss = dismiss;
    const startTimer = () => { if (!leaving) { clearTimeout(timer); timer = setTimeout(() => dismiss(), 5000); } };
    toast.addEventListener('mouseenter', () => { if (!leaving) clearTimeout(timer); });
    toast.addEventListener('mouseleave', () => { if (!toast.contains(document.activeElement)) startTimer(); });
    toast.addEventListener('focusin', () => { if (!leaving) clearTimeout(timer); });
    toast.addEventListener('focusout', () => { if (!toast.matches(':hover')) startTimer(); });
    close.addEventListener('click', () => dismiss());
    open.addEventListener('click', event => {
        event.preventDefault();
        event.stopPropagation();
        const current = [...dropdown.querySelectorAll('[data-notification-item]')].find(candidate => candidate.dataset.readUrl === item.dataset.readUrl);
        if (current) current.querySelector('[data-notification-open]').click();
        else { dropdown.open = true; dropdown.querySelector('summary').focus(); }
        dismiss();
    });
    heading.append(open, time);
    content.append(heading, description);
    toast.append(initials, content, close);
    container.append(toast);
    requestAnimationFrame(() => requestAnimationFrame(() => {
        if (!leaving) toast.classList.remove('-translate-y-4', 'sm:translate-x-full', 'opacity-0');
    }));
    startTimer();
}
