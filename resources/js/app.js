import { createToaster, dynaura } from 'dynaura/vanilla';
import Chart from 'chart.js/auto';

window.Chart = Chart;

let toasterInstance = null;

function ensureToaster() {
    if (!toasterInstance) {
        toasterInstance = createToaster({
            position: 'top',
            theme: 'light',
        });
    }
    return toasterInstance;
}

window.dynaura = dynaura;

window.ATS = {
    updateAlertBadges(count) {
        const numeric = Math.max(0, Number(count) || 0);
        const headerBadge = document.getElementById('ats-header-alert-count');
        const sidebarBadge = document.getElementById('ats-sidebar-alert-count');
        const dropdownCount = document.getElementById('ats-header-dropdown-count');

        [headerBadge, sidebarBadge].forEach((el) => {
            if (!el) return;
            el.textContent = numeric;
            el.classList.toggle('hidden', numeric <= 0);
        });

        if (dropdownCount) {
            dropdownCount.textContent = numeric;
        }
    },
    openDrawer(id) {
        const root = document.getElementById(id);
        if (!root) return;
        const backdrop = root.querySelector('[data-drawer-backdrop]');
        const panel = root.querySelector('[data-drawer-panel]');
        root.classList.remove('pointer-events-none', 'hidden');
        root.setAttribute('aria-hidden', 'false');
        requestAnimationFrame(() => {
            if (backdrop) backdrop.classList.replace('opacity-0', 'opacity-100');
            if (panel) panel.classList.replace('translate-x-full', 'translate-x-0');
        });
    },

    closeDrawer(id) {
        const root = document.getElementById(id);
        if (!root) return;
        const backdrop = root.querySelector('[data-drawer-backdrop]');
        const panel = root.querySelector('[data-drawer-panel]');
        if (backdrop) backdrop.classList.replace('opacity-100', 'opacity-0');
        if (panel) panel.classList.replace('translate-x-0', 'translate-x-full');
        root.classList.add('pointer-events-none');
        root.setAttribute('aria-hidden', 'true');
        setTimeout(() => {
            if (root.getAttribute('aria-hidden') === 'true') {
                root.classList.add('hidden');
            }
        }, 340);
    },

    async submitAjaxForm(form, { onSuccess, drawerId } = {}) {
        ensureToaster();
        const submitBtn = form.querySelector('[type="submit"]');
        const originalText = submitBtn ? submitBtn.innerHTML : '';
        if (submitBtn) {
            submitBtn.disabled = true;
            submitBtn.classList.add('opacity-70');
        }

        // Clear previous inline validation errors
        form.querySelectorAll('[data-error-for]').forEach((el) => {
            el.textContent = '';
            el.classList.add('hidden');
        });

        try {
            const formData = new FormData(form);
            const response = await fetch(form.action, {
                method: (form.method || 'POST').toUpperCase(),
                headers: {
                    Accept: 'application/json',
                    'X-Requested-With': 'XMLHttpRequest',
                    'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]')?.content || '',
                },
                body: formData,
            });

            const payload = await response.json().catch(() => ({}));

            if (!response.ok) {
                if (response.status === 422 && payload.errors) {
                    Object.entries(payload.errors).forEach(([field, messages]) => {
                        const target = form.querySelector(`[data-error-for="${field}"]`);
                        if (target) {
                            target.textContent = messages[0];
                            target.classList.remove('hidden');
                        }
                    });
                }
                dynaura.error({
                    title: 'Action failed',
                    description: payload.message || 'Please check your input and try again.',
                });
                return;
            }

            dynaura.success({
                title: 'Success',
                description: payload.message || 'Changes saved.',
            });

            if (drawerId) {
                window.ATS.closeDrawer(drawerId);
            }

            if (typeof onSuccess === 'function') {
                onSuccess(payload);
            } else if (payload.redirect) {
                setTimeout(() => {
                    window.location.href = payload.redirect;
                }, 450);
            } else {
                setTimeout(() => window.location.reload(), 650);
            }
        } catch (err) {
            dynaura.error({
                title: 'Network error',
                description: 'Could not reach the server. Please try again.',
            });
        } finally {
            if (submitBtn) {
                submitBtn.disabled = false;
                submitBtn.innerHTML = originalText;
                submitBtn.classList.remove('opacity-70');
            }
        }
    },
};

document.addEventListener('DOMContentLoaded', () => {
    ensureToaster();

    // Global delegated AJAX form handler
    document.addEventListener('submit', (e) => {
        const form = e.target.closest('form[data-ajax-form]');
        if (!form) return;
        e.preventDefault();
        const drawerId = form.dataset.drawerId || null;
        window.ATS.submitAjaxForm(form, { drawerId });
    });

    // Escape closes open drawers
    document.addEventListener('keydown', (e) => {
        if (e.key === 'Escape') {
            document.querySelectorAll('[data-drawer-root][aria-hidden="false"]').forEach((el) => {
                window.ATS.closeDrawer(el.id);
            });
        }
    });

    // Mobile sidebar off-canvas toggle
    const sidebar = document.getElementById('ats-sidebar');
    const sidebarBackdrop = document.getElementById('ats-sidebar-backdrop');
    const openSidebarBtn = document.getElementById('ats-sidebar-open');
    const closeSidebarBtn = document.getElementById('ats-sidebar-close');

    function setSidebar(open) {
        if (!sidebar || !sidebarBackdrop) return;
        if (open) {
            sidebar.classList.remove('-translate-x-full');
            sidebarBackdrop.classList.remove('hidden', 'opacity-0', 'pointer-events-none');
            sidebarBackdrop.classList.add('opacity-100');
        } else {
            sidebar.classList.add('-translate-x-full');
            sidebarBackdrop.classList.remove('opacity-100');
            sidebarBackdrop.classList.add('opacity-0', 'pointer-events-none');
            setTimeout(() => sidebarBackdrop.classList.add('hidden'), 260);
        }
    }

    openSidebarBtn?.addEventListener('click', () => setSidebar(true));
    closeSidebarBtn?.addEventListener('click', () => setSidebar(false));
    sidebarBackdrop?.addEventListener('click', () => setSidebar(false));

    // Global live AJAX search
    const searchInput = document.getElementById('ats-global-search');
    const searchResults = document.getElementById('ats-search-results');
    let searchController = null;
    let searchTimer = null;

    if (searchInput && searchResults) {
        searchInput.addEventListener('input', () => {
            const q = searchInput.value.trim();
            clearTimeout(searchTimer);
            if (q.length < 2) {
                searchResults.classList.add('hidden');
                searchResults.innerHTML = '';
                return;
            }

            searchTimer = setTimeout(async () => {
                if (searchController) searchController.abort();
                searchController = new AbortController();
                const searchUrl = searchInput.dataset.searchUrl;

                try {
                    const res = await fetch(`${searchUrl}?q=${encodeURIComponent(q)}`, {
                        headers: { Accept: 'application/json' },
                        signal: searchController.signal,
                    });
                    const data = await res.json();
                    const items = data.results || [];
                    if (items.length === 0) {
                        searchResults.innerHTML = `<div class="px-4 py-3 text-xs text-slate-500">No vehicles, tyres, or fleets matching "${q}"</div>`;
                    } else {
                        searchResults.innerHTML = items
                            .map(
                                (item) => `
                            <a href="${item.url}" class="flex items-center justify-between gap-3 px-4 py-2.5 hover:bg-slate-50 transition-colors border-b border-slate-100 last:border-b-0">
                                <div class="min-w-0">
                                    <div class="flex items-center gap-2">
                                        <span class="text-[10px] font-semibold uppercase tracking-wider px-1.5 py-0.5 rounded bg-blue-50 text-[#074799]">${item.type}</span>
                                        <span class="text-sm font-semibold text-slate-800 truncate">${item.title}</span>
                                    </div>
                                    <p class="text-xs text-slate-500 truncate mt-0.5">${item.subtitle}</p>
                                </div>
                                <span class="text-xs font-medium text-slate-600 shrink-0">${item.badge}</span>
                            </a>`
                            )
                            .join('');
                    }
                    searchResults.classList.remove('hidden');
                } catch (err) {
                    if (err.name !== 'AbortError') {
                        searchResults.classList.add('hidden');
                    }
                }
            }, 180);
        });

        document.addEventListener('click', (e) => {
            if (!searchInput.contains(e.target) && !searchResults.contains(e.target)) {
                searchResults.classList.add('hidden');
            }
        });
    }

    // Notification bell dropdown
    const bellBtn = document.getElementById('ats-bell-btn');
    const bellDropdown = document.getElementById('ats-bell-dropdown');
    if (bellBtn && bellDropdown) {
        bellBtn.addEventListener('click', (e) => {
            e.stopPropagation();
            bellDropdown.classList.toggle('hidden');
        });
        document.addEventListener('click', (e) => {
            if (!bellDropdown.contains(e.target) && !bellBtn.contains(e.target)) {
                bellDropdown.classList.add('hidden');
            }
        });
    }

    // User profile dropdown
    const profileBtn = document.getElementById('ats-profile-btn');
    const profileDropdown = document.getElementById('ats-profile-dropdown');
    if (profileBtn && profileDropdown) {
        profileBtn.addEventListener('click', (e) => {
            e.stopPropagation();
            profileDropdown.classList.toggle('hidden');
        });
        document.addEventListener('click', (e) => {
            if (!profileDropdown.contains(e.target) && !profileBtn.contains(e.target)) {
                profileDropdown.classList.add('hidden');
            }
        });
    }
});
