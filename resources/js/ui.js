/**
 * Shared interface behaviour. Everything here is progressive enhancement:
 * pages and forms keep working if this script does not run.
 */

const reducedMotion = window.matchMedia('(prefers-reduced-motion: reduce)').matches;

// ---------- Toasts ----------

function armToast(toast) {
    const close = () => {
        toast.classList.add('is-leaving');
        setTimeout(() => toast.remove(), 250);
    };
    toast.querySelector('button')?.addEventListener('click', close);
    if (toast.classList.contains('is-error')) {
        return;
    }
    let timer = setTimeout(close, 6000);
    toast.addEventListener('mouseenter', () => clearTimeout(timer));
    toast.addEventListener('mouseleave', () => (timer = setTimeout(close, 3000)));
}

window.salonToast = (message, type = 'success') => {
    let stack = document.querySelector('.toast-stack');
    if (!stack) {
        stack = document.body.appendChild(Object.assign(document.createElement('div'), { className: 'toast-stack' }));
    }
    const toast = document.createElement('div');
    toast.className = 'salon-toast' + (type === 'error' ? ' is-error' : '');
    toast.setAttribute('role', type === 'error' ? 'alert' : 'status');
    toast.innerHTML = `<i class="bi ${type === 'error' ? 'bi-exclamation-circle-fill' : 'bi-check-circle-fill'}"></i><span></span><button type="button" aria-label="Dismiss"><i class="bi bi-x-lg"></i></button>`;
    toast.querySelector('span').textContent = message;
    stack.appendChild(toast);
    armToast(toast);
};

// ---------- Confirmation dialog ----------

window.salonConfirm = (message, confirmLabel = 'Yes, continue') => {
    const element = document.getElementById('confirmModal');
    if (!element) {
        return Promise.resolve(window.confirm(message));
    }

    return new Promise((resolve) => {
        const modal = window.bootstrap.Modal.getOrCreateInstance(element);
        const accept = element.querySelector('[data-confirm-accept]');
        let accepted = false;
        const onAccept = () => {
            accepted = true;
            modal.hide();
        };
        // Bootstrap ignores hide() while the dialog is still opening, so close it once it has
        const onShown = () => accepted && modal.hide();
        element.addEventListener('shown.bs.modal', onShown);
        element.querySelector('[data-confirm-message]').textContent = message;
        accept.textContent = confirmLabel;
        accept.addEventListener('click', onAccept);
        element.addEventListener('hidden.bs.modal', () => {
            accept.removeEventListener('click', onAccept);
            element.removeEventListener('shown.bs.modal', onShown);
            resolve(accepted);
        }, { once: true });
        modal.show();
    });
};

// data-confirm may sit on a form or on one of its submit buttons
function handleConfirm(event) {
    const form = event.target;
    const source = event.submitter?.dataset.confirm ? event.submitter : form;
    if (!source.dataset.confirm || form.dataset.confirmed) {
        delete form.dataset.confirmed;
        return;
    }
    event.preventDefault();
    const submitter = event.submitter;
    window.salonConfirm(source.dataset.confirm, source.dataset.confirmLabel).then((accepted) => {
        if (accepted) {
            form.dataset.confirmed = 'true';
            form.requestSubmit(submitter ?? undefined);
        }
    });
}

// ---------- Submit loading state ----------

function handleLoading(event) {
    const form = event.target;
    if (event.defaultPrevented || form.method === 'dialog' || form.target === '_blank') {
        return;
    }
    if (form.dataset.submitting) {
        event.preventDefault();
        return;
    }
    form.dataset.submitting = 'true';
    // A class rather than "disabled", so the button's name and value are still sent
    event.submitter?.classList.add('is-loading');
}

function resetLoading() {
    document.querySelectorAll('form[data-submitting]').forEach((form) => delete form.dataset.submitting);
    document.querySelectorAll('.btn.is-loading').forEach((button) => button.classList.remove('is-loading'));
}

// ---------- Statistics count-up ----------

function countUp(element) {
    const text = element.textContent.trim();
    const match = text.match(/^(\D*)([\d,]+(?:\.\d+)?)$/);
    if (!match || reducedMotion) {
        return;
    }
    const [, prefix, number] = match;
    const target = Number(number.replace(/,/g, ''));
    const decimals = number.split('.')[1]?.length ?? 0;
    const format = (value) => prefix + value.toLocaleString('en-US', { minimumFractionDigits: decimals, maximumFractionDigits: decimals });
    const start = performance.now();
    const step = (now) => {
        const progress = Math.min((now - start) / 700, 1);
        element.textContent = progress === 1 ? text : format(target * (1 - (1 - progress) ** 3));
        if (progress < 1) {
            requestAnimationFrame(step);
        }
    };
    requestAnimationFrame(step);
}

// ---------- Tables ----------

// Copies each column heading onto its cells for the stacked phone layout
function labelTable(table) {
    const headings = [...table.querySelectorAll('thead th')].map((cell) => cell.textContent.trim().toLowerCase());
    if (!headings.length) {
        return;
    }
    table.querySelectorAll('tbody tr').forEach((row) => {
        [...row.cells].forEach((cell, index) => cell.setAttribute('data-label', headings[index] ?? ''));
    });
    table.classList.add('is-stackable');
}

/**
 * Search and status filter for the rows on the current page.
 */
function addTableTools(container) {
    const table = container.querySelector('.salon-table');
    const rows = table ? [...table.tBodies[0].rows].filter((row) => !row.querySelector('td[colspan]')) : [];
    if (rows.length < 2) {
        return;
    }
    const paged = Boolean(container.querySelector('.pagination'));
    const statuses = [...new Set(rows.map((row) => row.querySelector('td > .status-badge:only-child')?.textContent.trim()).filter(Boolean))];

    const tools = document.createElement('div');
    tools.className = 'table-tools';
    tools.innerHTML = `<div class="table-search"><i class="bi bi-search"></i><input type="search" class="form-control"></div>
        <div class="choice-filters" role="group" aria-label="Filter by status"></div>
        <span class="table-count" aria-live="polite"></span>`;
    const search = tools.querySelector('input');
    search.placeholder = paged ? 'Search this page' : 'Search';
    search.setAttribute('aria-label', search.placeholder);

    const filters = tools.querySelector('.choice-filters');
    let status = '';
    if (statuses.length > 1) {
        ['', ...statuses].forEach((name) => {
            const button = document.createElement('button');
            button.type = 'button';
            button.className = 'choice-filter';
            button.textContent = name || 'All';
            button.dataset.status = name;
            button.setAttribute('aria-pressed', String(name === ''));
            filters.appendChild(button);
        });
    }

    const none = document.createElement('p');
    none.className = 'table-none';
    none.hidden = true;
    none.textContent = paged ? 'Nothing on this page matches. Try another word, or check the other pages.' : 'Nothing matches your search.';

    const apply = () => {
        const term = search.value.trim().toLowerCase();
        let visible = 0;
        rows.forEach((row) => {
            const matchesStatus = !status || row.querySelector('td > .status-badge:only-child')?.textContent.trim() === status;
            row.hidden = !(matchesStatus && row.textContent.toLowerCase().includes(term));
            visible += row.hidden ? 0 : 1;
        });
        none.hidden = visible !== 0;
        tools.querySelector('.table-count').textContent = `${visible} of ${rows.length}${paged ? ' on this page' : ''}`;
    };

    search.addEventListener('input', apply);
    filters.addEventListener('click', (event) => {
        const button = event.target.closest('button');
        if (!button) {
            return;
        }
        status = button.dataset.status;
        filters.querySelectorAll('button').forEach((other) => other.setAttribute('aria-pressed', String(other === button)));
        apply();
    });

    const wrapper = table.closest('.table-responsive');
    wrapper.before(tools);
    wrapper.after(none);
    apply();
}

// ---------- Card grid filter (services) ----------

function armCardFilter(tools) {
    const grid = document.querySelector(tools.dataset.cardFilter);
    const cards = [...grid.querySelectorAll('[data-category]')];
    const search = tools.querySelector('input');
    const none = grid.querySelector('.grid-none');
    let category = '';
    const apply = () => {
        const term = search.value.trim().toLowerCase();
        cards.forEach((card) => {
            card.hidden = !((!category || card.dataset.category === category) && card.textContent.toLowerCase().includes(term));
        });
        none.hidden = cards.some((card) => !card.hidden);
    };
    search.addEventListener('input', apply);
    tools.querySelectorAll('button[data-filter]').forEach((button) => {
        button.addEventListener('click', () => {
            category = button.dataset.filter;
            tools.querySelectorAll('button[data-filter]').forEach((other) => other.setAttribute('aria-pressed', String(other === button)));
            apply();
        });
    });
}

// ---------- Sidebar ----------

function armSidebar() {
    const toggle = document.querySelector('[data-sidebar-collapse]');
    if (!toggle) {
        return;
    }
    const root = document.documentElement;
    const links = [...document.querySelectorAll('.sidebar-link')];
    const sync = () => {
        const collapsed = root.classList.contains('sidebar-collapsed');
        toggle.setAttribute('aria-expanded', String(!collapsed));
        toggle.querySelector('i').className = collapsed ? 'bi bi-layout-sidebar' : 'bi bi-layout-sidebar-inset';
        // Tooltips name the icons while the labels are hidden
        links.forEach((link) => {
            window.bootstrap.Tooltip.getInstance(link)?.dispose();
            if (collapsed) {
                new window.bootstrap.Tooltip(link, { title: link.textContent.trim(), placement: 'right', trigger: 'hover focus' });
            }
        });
    };
    toggle.addEventListener('click', () => {
        const collapsed = root.classList.toggle('sidebar-collapsed');
        localStorage.setItem('salon_sidebar', collapsed ? 'collapsed' : 'open');
        sync();
    });
    sync();
}

document.addEventListener('DOMContentLoaded', () => {
    // Capture phase would run before page scripts can cancel, so both use bubbling
    document.addEventListener('submit', handleConfirm);
    document.addEventListener('submit', handleLoading);
    window.addEventListener('pageshow', resetLoading);

    // Mark the field the browser refused, and clear the mark once it is fixed
    document.addEventListener('invalid', (event) => event.target.classList.add('is-invalid'), true);
    document.addEventListener('input', (event) => {
        if (event.target.validity?.valid) {
            event.target.classList.remove('is-invalid');
        }
    });

    document.addEventListener('keydown', (event) => {
        if (event.key === 'Escape') {
            document.querySelector('.app-shell')?.classList.remove('sidebar-open');
        }
    });

    document.querySelectorAll('.salon-toast').forEach(armToast);
    document.querySelectorAll('.stat-value').forEach(countUp);
    document.querySelectorAll('[data-filterable]').forEach(addTableTools);
    document.querySelectorAll('.salon-table').forEach(labelTable);
    document.querySelectorAll('[data-card-filter]').forEach(armCardFilter);
    document.querySelectorAll('[title]:not(option):not(.shift-chip)').forEach((element) => new window.bootstrap.Tooltip(element, { trigger: 'hover focus' }));
    armSidebar();
});
