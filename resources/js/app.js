import './echo.js';
import './workspace.js';
import './notifications.js';
import './datetime-picker.js';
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
        if (filterForm.hasAttribute('data-dashboard-filters')) filterForm.elements.period.value = 'monthly';
        renderFilters();
    };
    const renderFilters = () => {
        const customPeriod = filterForm.querySelector('[data-custom-period]');
        if (customPeriod) {
            const isCustom = filterForm.elements.period.value === 'custom';
            customPeriod.hidden = !isCustom;
            customPeriod.querySelectorAll('input').forEach(input => {
                input.disabled = !isCustom;
                input.required = isCustom;
            });
        }
        if (filterForm.hasAttribute('data-dashboard-filters')) {
            filterForm.elements.end_date.min = filterForm.elements.start_date.value;
            return;
        }
        const activeFields = fields.filter(field => !field.disabled && field.value !== '');
        badge.textContent = String(activeFields.length);
        badge.hidden = activeFields.length === 0;
        chips.hidden = activeFields.length === 0;
        chips.replaceChildren();
        activeFields.forEach(field => {
            const chip = document.createElement('button');
            chip.type = 'button';
            chip.className = 'inline-flex items-center gap-2 rounded-full border border-blue-100 bg-blue-50 px-3 py-1 text-xs font-medium text-blue-700 hover:bg-blue-100';
            const label = `${field.dataset.filterLabel}: ${field.selectedOptions ? field.selectedOptions[0].textContent : field.value}`;
            chip.textContent = `${label} ×`;
            chip.setAttribute('aria-label', `Hapus filter ${label}`);
            chip.addEventListener('click', () => {
                field.value = field.name === 'period' && filterForm.hasAttribute('data-dashboard-filters') ? 'monthly' : '';
                if (field.name === 'start_date' || field.name === 'end_date') {
                    filterForm.elements.period.value = filterForm.hasAttribute('data-dashboard-filters') ? 'monthly' : '';
                }
                renderFilters();
                setOpen(true);
            });
            chips.append(chip);
        });
        if (activeFields.length) {
            const clear = document.createElement('button');
            clear.type = 'button';
            clear.className = 'rounded-lg px-2 py-1 text-xs font-medium text-slate-500 hover:text-slate-900';
            clear.textContent = 'Hapus semua';
            clear.addEventListener('click', () => {
                clearFilters();
                setOpen(false);
                filterForm.requestSubmit();
            });
            chips.append(clear);
        }
    };
    toggle.addEventListener('click', () => setOpen(panel.hidden));
    filterForm.querySelector('[data-filter-reset]')?.addEventListener('click', clearFilters);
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



/* ==========================================================================
   Auto filter form
   ========================================================================== */
document.querySelectorAll('form[data-auto-filter], form[data-filter-popover]').forEach(filterForm => {
    let timer;

    const submitFilters = () => {
        clearTimeout(timer);
        if (filterForm.matches('[data-filter-popover]')) {
            const url = new URL(window.location.href);
            const search = filterForm.elements.search.value;
            if (search) {
                url.searchParams.set('search', search);
            } else {
                url.searchParams.delete('search');
            }
            url.searchParams.delete('page');
            window.location.assign(url.href);
            return;
        }
        const customPeriod = filterForm.querySelector('[data-custom-period]');
        if (customPeriod) {
            const isCustom = filterForm.elements.period.value === 'custom';
            const dates = [...customPeriod.querySelectorAll('input')];
            dates.forEach(input => { input.disabled = !isCustom; });
            if (isCustom && dates.some(input => !input.value)) return;
        }
        filterForm.requestSubmit();
    };

    if (filterForm.matches('[data-auto-filter]')) {
        filterForm
            .querySelectorAll('select, input[type="date"]')
            .forEach(input => input.addEventListener('change', submitFilters));
    }

    filterForm.querySelectorAll('input[name="search"]').forEach(input => {
        input.addEventListener('input', event => {
            clearTimeout(timer);
            if (!event.isComposing) timer = setTimeout(submitFilters, 500);
        });
    });

    filterForm.addEventListener('submit', () => clearTimeout(timer));
});

/* ==========================================================================
   Import dialog opener
   ========================================================================== */
document.querySelectorAll('[popovertarget="import-dialog"]').forEach(button => {
    button.addEventListener('click', () => {
        const dialog = document.getElementById('import-dialog');
        dialog?.showModal();
    });
});

/* ==========================================================================
   Action menu (popover)
   ========================================================================== */
const initActionMenus = () => document.querySelectorAll('[data-action-menu]').forEach(actionMenu => {
    if (actionMenu.dataset.initialized) return;
    actionMenu.dataset.initialized = 'true';
    const trigger = document.querySelector(`[popovertarget="${actionMenu.id}"]`);
    if (!trigger) return;

    const positionMenu = () => {
        if (!actionMenu.matches(':popover-open')) return;

        const bounds = trigger.getBoundingClientRect();
        const gap = 8;
        const left = Math.max(
            gap,
            Math.min(bounds.right - actionMenu.offsetWidth, window.innerWidth - actionMenu.offsetWidth - gap)
        );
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
initActionMenus();
document.addEventListener('workspace:rendered', initActionMenus);

/* ==========================================================================
   Campus multi-select preview
   ========================================================================== */
document.querySelectorAll('[data-campus-select]').forEach(container => {
    const select = container.querySelector('select');
    if (!select) return;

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

/* ==========================================================================
   Password toggle (login & forms)
   ========================================================================== */
const loginForm = document.getElementById('loginForm');
const togglePassword = document.getElementById('togglePassword');
const loginPassword = document.getElementById('password');

// Login page specific toggle
togglePassword?.addEventListener('click', () => {
    if (!loginPassword) return;

    const visible = loginPassword.type === 'password';
    loginPassword.type = visible ? 'text' : 'password';
    togglePassword.setAttribute('aria-pressed', String(visible));
    togglePassword.setAttribute('aria-label', visible ? 'Sembunyikan kata sandi' : 'Tampilkan kata sandi');
});

// Generic password toggle for forms (using data-toggle-password attribute)
document.querySelectorAll('[data-toggle-password]').forEach(button => {
    button.addEventListener('click', () => {
        const targetId = button.dataset.togglePassword;
        const input = document.getElementById(targetId);
        if (!input) return;

        const visible = input.type === 'password';
        input.type = visible ? 'text' : 'password';
        button.setAttribute('aria-pressed', String(visible));
        button.setAttribute('aria-label', visible ? 'Sembunyikan kata sandi' : 'Tampilkan kata sandi');
    });
});

loginForm?.addEventListener('submit', () => {
    const button = document.getElementById('submitButton');
    const buttonText = document.getElementById('buttonText');

    if (button) {
        button.disabled = true;
        button.classList.add('is-loading');
    }
    if (buttonText) buttonText.textContent = 'Memeriksa akun…';
});

window.addEventListener('pageshow', () => {
    const button = document.getElementById('submitButton');
    const buttonText = document.getElementById('buttonText');

    if (button) {
        button.disabled = false;
        button.classList.remove('is-loading');
    }
    if (button && buttonText) buttonText.textContent = 'Masuk';
});

/* ==========================================================================
   Sidebar
   ========================================================================== */
const sidebar = document.getElementById('sidebar');
const shade = document.getElementById('sidebarShade');
const mobileMenu = document.getElementById('mobileMenu');

function setSidebar(open) {
    if (sidebar) {
        sidebar.classList.toggle('-translate-x-full', !open);
    }
    if (shade) shade.hidden = !open;
    mobileMenu?.setAttribute('aria-expanded', String(open));
}

mobileMenu?.addEventListener('click', () => {
    if (!sidebar) return;
    const isOpen = !sidebar.classList.contains('-translate-x-full');
    setSidebar(!isOpen);
});

shade?.addEventListener('click', () => setSidebar(false));

window.addEventListener('resize', () => {
    const editorDashboard = document.body.querySelector('[class*="min-[701px]:ml-"]');
    const breakpoint = editorDashboard ? 701 : 1024;
    if (window.innerWidth < breakpoint) setSidebar(false);
});

/* ==========================================================================
   Dialogs & dropdown <details>
   ========================================================================== */
const logoutDialog = document.getElementById('logoutDialog');

document.querySelectorAll('[data-open-logout]').forEach(button => {
    button.addEventListener('click', () => {
        const details = button.closest('details');
        if (details) details.open = false;
        logoutDialog?.showModal();
    });
});

document.querySelectorAll('[data-close-dialog]').forEach(button => {
    button.addEventListener('click', () => button.closest('dialog')?.close());
});

document.addEventListener('click', event => {
    document.querySelectorAll('details.dropdown[open]').forEach(details => {
        if (!details.contains(event.target)) details.open = false;
    });
});

document.addEventListener('keydown', event => {
    if (event.key === 'Escape') {
        setSidebar(false);
        document.querySelectorAll('details.dropdown').forEach(details => (details.open = false));
    }
});

/* ==========================================================================
   Notification filter
   ========================================================================== */
// document.querySelectorAll('[data-notification-filter]').forEach(button => {
//     button.addEventListener('click', () => {
//         const mode = button.dataset.notificationFilter;

//         document.querySelectorAll('[data-notification-filter]').forEach(b => {
//             b.setAttribute('aria-selected', String(b === button));
//         });

//         let visible = 0;
//         document.querySelectorAll('[data-read]').forEach(item => {
//             item.hidden = mode !== 'all' && mode !== item.dataset.read;
//             if (!item.hidden) visible++;
//         });

//         const empty = document.getElementById('notificationEmpty');
//         if (empty) empty.hidden = visible > 0;
//     });
// });

/* ==========================================================================
   Tombol "Menyimpan…"
   ========================================================================== */
document.querySelectorAll('[data-saving]').forEach(button => {
    button.form?.addEventListener('submit', () => {
        button.disabled = true;
        button.textContent = 'Menyimpan…';
    });
});

/* ==========================================================================
   Role -> field visibility (Akses Kampus & Afiliasi)
   ========================================================================== */
const roleSelect = document.querySelector('[data-role-select]');
const campusField = document.querySelector('[data-campus-field]');
const affiliationField = document.querySelector('[data-affiliation-field]');

const syncRoleFields = () => {
    if (!roleSelect) return;

    const eligible = ['content-planner', 'editor'].includes(roleSelect.value);

    if (campusField) {
        campusField.hidden = roleSelect.value !== 'admin-social-media';
    }

    if (affiliationField) {
        const wrapper = affiliationField.closest('.field');
        if (wrapper) wrapper.hidden = !eligible;
        if (!eligible) affiliationField.value = '';
    }
};

roleSelect?.addEventListener('change', syncRoleFields);
syncRoleFields();

/* ==========================================================================
   Delete confirmation dialog
   ========================================================================== */
const deleteDialog = document.querySelector('#deleteDialog');
let deleteForm;

document.querySelectorAll('[data-confirm-delete]').forEach(formEl => {
    formEl.addEventListener('submit', event => {
        event.preventDefault();
        deleteForm = formEl;
        deleteDialog?.showModal();
    });
});

document.querySelector('#confirmDelete')?.addEventListener('click', () => deleteForm?.submit());

/* ==========================================================================
   PDF preview dialog
   ========================================================================== */
document.addEventListener('click', event => {
    if (event.target.closest('[data-open-pdf-preview]')) document.getElementById('pdfPreviewDialog')?.showModal();
});

/* ==========================================================================
   Campus custom dropdown (<x-campus-dropdown>)
   ========================================================================== */
const initCampusDropdowns = () => {
    document.querySelectorAll('[data-campus-dropdown]').forEach(dropdown => {
        const trigger = dropdown.querySelector('[data-dropdown-trigger]');
        const menu = dropdown.querySelector('[data-dropdown-menu]');
        const input = dropdown.querySelector('input[type="hidden"]');
        const display = dropdown.querySelector('[data-dropdown-display]');
        const arrow = dropdown.querySelector('[data-dropdown-arrow]');
        const options = dropdown.querySelectorAll('[data-campus-option]');

        if (!trigger || !menu || !input || !display || !arrow) {
            console.error('Campus dropdown: elemen tidak lengkap', { trigger, menu, input, display, arrow });
            return;
        }

        const closeMenu = () => {
            menu.hidden = true;
            arrow.style.transform = '';
        };

        const openMenu = () => {
            menu.hidden = false;
            arrow.style.transform = 'rotate(180deg)';
        };

        trigger.addEventListener('click', event => {
            event.preventDefault();
            event.stopPropagation();
            menu.hidden ? openMenu() : closeMenu();
        });

        options.forEach(option => {
            option.addEventListener('click', event => {
                event.preventDefault();
                event.stopPropagation();

                const value = option.dataset.value ?? '';
                input.value = value;
                display.innerHTML = option.innerHTML || '<span class="text-slate-500">Pilih kampus</span>';

                options.forEach(opt => opt.classList.remove('bg-blue-50'));
                if (value) option.classList.add('bg-blue-50');

                closeMenu();
            });
        });

        document.addEventListener('click', event => {
            if (!dropdown.contains(event.target) && !menu.hidden) closeMenu();
        });
    });
};

// Aman dipanggil baik sebelum maupun sesudah DOM siap
if (document.readyState === 'loading') {
    document.addEventListener('DOMContentLoaded', initCampusDropdowns);
} else {
    initCampusDropdowns();
}

/**
 * Echo exposes an expressive API for subscribing to channels and listening
 * for events that are broadcast by Laravel. Echo and event broadcasting
 * allow your team to quickly build robust real-time web applications.
 */

import './echo';
