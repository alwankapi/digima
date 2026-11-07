import './notifications.js';
document.querySelectorAll('[data-filter-popover]').forEach(filterForm => {
    const container = filterForm.querySelector('[data-filter-container]');
    const toggle = filterForm.querySelector('[data-filter-toggle]');
    const panel = filterForm.querySelector('[data-filter-panel]');
    const badge = filterForm.querySelector('[data-filter-count]');
    const chips = filterForm.querySelector('[data-filter-chips]');
    const fields = [...filterForm.querySelectorAll('[data-filter-label]')];
    const setOpen = (open, restoreFocus = false) => {
        panel.hidden = !open;
        toggle.setAttribute('aria-expanded', String(open));
        if (restoreFocus) toggle.focus();
    };
    const clearFilters = () => {
        fields.forEach(field => { field.value = ''; });
        filterForm.requestSubmit();
    };
    const renderFilters = () => {
        const activeFields = fields.filter(field => field.value !== '');
        badge.textContent = String(activeFields.length);
        badge.hidden = activeFields.length === 0;
        chips.hidden = activeFields.length === 0;
        chips.replaceChildren();
        activeFields.forEach(field => {
            const chip = document.createElement('button');
            chip.type = 'button';
            chip.className = 'inline-flex items-center gap-2 rounded-full border border-blue-100 bg-blue-50 px-3 py-1 text-xs font-medium text-blue-700 hover:bg-blue-100';
            const label = `${field.dataset.filterLabel}: ${field.selectedOptions[0].textContent}`;
            chip.textContent = `${label} ×`;
            chip.setAttribute('aria-label', `Hapus filter ${label}`);
            chip.addEventListener('click', () => {
                field.value = '';
                filterForm.requestSubmit();
            });
            chips.append(chip);
        });
        if (activeFields.length) {
            const clear = document.createElement('button');
            clear.type = 'button';
            clear.className = 'rounded-lg px-2 py-1 text-xs font-medium text-slate-500 hover:text-slate-900';
            clear.textContent = 'Hapus semua';
            clear.addEventListener('click', clearFilters);
            chips.append(clear);
        }
    };
    toggle.addEventListener('click', () => setOpen(panel.hidden));
    filterForm.querySelector('[data-filter-done]').addEventListener('click', () => setOpen(false, true));
    filterForm.querySelector('[data-filter-reset]').addEventListener('click', clearFilters);
    document.addEventListener('click', event => {
        if (!container.contains(event.target)) setOpen(false);
    });
    document.addEventListener('keydown', event => {
        if (event.key === 'Escape' && !panel.hidden) {
            event.preventDefault();
            setOpen(false, true);
        }
    });
    filterForm.addEventListener('change', renderFilters);
    window.addEventListener('pageshow', renderFilters);
    renderFilters();
});



document.querySelectorAll('form[data-auto-filter]').forEach(filterForm => {
    let timer;
    const submitFilters = () => {
        clearTimeout(timer);
        filterForm.requestSubmit();
    };
    filterForm.querySelectorAll('select, input[type="date"]').forEach(input => input.addEventListener('change', submitFilters));
    filterForm.querySelectorAll('input[name="search"]').forEach(input => input.addEventListener('input', event => {
        clearTimeout(timer);
        if (!event.isComposing) timer = setTimeout(submitFilters, 500);
    }));
    filterForm.addEventListener('submit', () => clearTimeout(timer));
});

document.querySelectorAll('[data-action-menu]').forEach(actionMenu => {
    const trigger = document.querySelector(`[popovertarget="${actionMenu.id}"]`);
    const positionMenu = () => {
        if (!actionMenu.matches(':popover-open')) return;
        const bounds = trigger.getBoundingClientRect();
        const gap = 8;
        const left = Math.max(gap, Math.min(bounds.right - actionMenu.offsetWidth, window.innerWidth - actionMenu.offsetWidth - gap));
        const top = bounds.bottom + actionMenu.offsetHeight + gap <= window.innerHeight
            ? bounds.bottom + gap
            : Math.max(gap, bounds.top - actionMenu.offsetHeight - gap);
        actionMenu.style.left = `${left}px`;
        actionMenu.style.top = `${top}px`;
    };
    actionMenu.addEventListener('toggle', positionMenu);
    window.addEventListener('resize', positionMenu);
    document.addEventListener('scroll', positionMenu, true);
});

document.querySelectorAll('[data-campus-select]').forEach(container => {
    const select = container.querySelector('select');
    const updateCampusPreview = () => {
        const selectedIds = Array.from(select.selectedOptions, option => option.value).filter(Boolean);
        container.querySelectorAll('[data-campus-id]').forEach(label => {
            label.hidden = selectedIds.length > 0 && !selectedIds.includes(label.dataset.campusId);
        });
    };
    select.classList.add('w-full');
    select.addEventListener('change', updateCampusPreview);
    updateCampusPreview();
});

const form = document.getElementById('loginForm');
const password = document.getElementById('password');
const toggle = document.getElementById('togglePassword');
toggle?.addEventListener('click', () => { const visible = password.type === 'password'; password.type = visible ? 'text' : 'password'; toggle.setAttribute('aria-pressed', String(visible)); toggle.setAttribute('aria-label', visible ? 'Sembunyikan kata sandi' : 'Tampilkan kata sandi'); });
form?.addEventListener('submit', () => { const button = document.getElementById('submitButton'); button.disabled = true; button.classList.add('is-loading'); document.getElementById('buttonText').textContent = 'Memeriksa akun…'; });
window.addEventListener('pageshow', () => { const b = document.getElementById('submitButton'); if (b) { b.disabled = false; b.classList.remove('is-loading'); document.getElementById('buttonText').textContent = 'Masuk'; } });
const sidebar = document.getElementById('sidebar'); const shade = document.getElementById('sidebarShade'); const menu = document.getElementById('mobileMenu');
function setSidebar(open) { 
    if(sidebar) {
        if(open) {
            sidebar.classList.remove('-translate-x-full');
        } else {
            sidebar.classList.add('-translate-x-full');
        }
    }
    if(shade) shade.hidden = !open; 
    menu?.setAttribute('aria-expanded', String(open)); 
}
menu?.addEventListener('click', () => {
    const isOpen = !sidebar.classList.contains('-translate-x-full');
    setSidebar(!isOpen);
}); 
shade?.addEventListener('click', () => setSidebar(false));
const dialog = document.getElementById('logoutDialog');
document.querySelectorAll('[data-open-logout]').forEach(b => b.addEventListener('click', () => { b.closest('details').open = false; dialog.showModal(); }));
document.querySelectorAll('[data-close-dialog]').forEach(button => button.addEventListener('click', () => button.closest('dialog')?.close()));
document.addEventListener('click', event => { document.querySelectorAll('details.dropdown[open]').forEach(d => { if(!d.contains(event.target)) d.open=false; }); });
document.addEventListener('keydown', event => { if(event.key === 'Escape') {setSidebar(false); document.querySelectorAll('details.dropdown').forEach(d=>d.open=false);} });
document.querySelectorAll('[data-saving]').forEach(button=>button.form.addEventListener('submit',()=>{button.disabled=true;button.textContent='Menyimpan…';}));
const roleSelect=document.querySelector('[data-role-select]');const campusField=document.querySelector('[data-campus-field]');const affiliationField=document.querySelector('[data-affiliation-field]');const syncRoleFields=()=>{if(!roleSelect)return;const eligible=['content-planner','editor'].includes(roleSelect.value);campusField.hidden=roleSelect.value!=='admin-social-media';affiliationField.closest('.field').hidden=!eligible;if(!eligible)affiliationField.value='';};roleSelect?.addEventListener('change',syncRoleFields);syncRoleFields();const deleteDialog=document.querySelector('#deleteDialog');let deleteForm;document.querySelectorAll('[data-confirm-delete]').forEach(form=>form.addEventListener('submit',event=>{event.preventDefault();deleteForm=form;deleteDialog?.showModal();}));document.querySelector('#confirmDelete')?.addEventListener('click',()=>deleteForm?.submit());
const pdfDialog=document.getElementById('pdfPreviewDialog');document.querySelectorAll('[data-open-pdf-preview]').forEach(b=>b.addEventListener('click',()=>pdfDialog?.showModal()));
window.addEventListener('resize', () => { if (window.innerWidth <= 820) { setSidebar(false); } });
