document.querySelectorAll('[data-notifications]').forEach(dropdown => {
    const summary = dropdown.querySelector('summary');
    const tabs = [...dropdown.querySelectorAll('[data-notification-filter]')];
    const items = [...dropdown.querySelectorAll('[data-notification-item]')];
    const feedback = dropdown.querySelector('[data-notification-feedback]');
    const bulkButtons = [...dropdown.querySelectorAll('[data-notification-bulk]')];
    let mode = 'all';
    let pending = false;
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
    items.forEach(item => {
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
