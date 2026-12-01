import './bootstrap';
import { initCharts } from './charts';

document.addEventListener('DOMContentLoaded', () => {
    initCharts();

    // Mobile menu toggle
    document.querySelectorAll('[data-mobile-menu-toggle]').forEach((btn) => {
        btn.addEventListener('click', () => {
            const targetId = btn.getAttribute('data-mobile-menu-toggle');
            const target = document.getElementById(targetId);
            if (!target) return;
            const expanded = btn.getAttribute('aria-expanded') === 'true';
            btn.setAttribute('aria-expanded', String(!expanded));
            target.classList.toggle('hidden');
        });
    });

    // Dropdowns
    const closeAllDropdowns = (except = null) => {
        document.querySelectorAll('[data-dropdown]').forEach((wrapper) => {
            if (wrapper === except) return;
            const panel = wrapper.querySelector('[data-dropdown-panel]');
            const toggle = wrapper.querySelector('[data-dropdown-toggle]');
            if (panel) panel.classList.add('hidden');
            if (toggle) toggle.setAttribute('aria-expanded', 'false');
        });
    };

    document.querySelectorAll('[data-dropdown]').forEach((wrapper) => {
        const toggle = wrapper.querySelector('[data-dropdown-toggle]');
        const panel = wrapper.querySelector('[data-dropdown-panel]');
        if (!toggle || !panel) return;

        toggle.addEventListener('click', (event) => {
            event.stopPropagation();
            const isHidden = panel.classList.contains('hidden');
            closeAllDropdowns(wrapper);
            panel.classList.toggle('hidden', !isHidden);
            toggle.setAttribute('aria-expanded', String(isHidden));
        });
    });

    document.addEventListener('click', () => closeAllDropdowns());

    // Confirm modals
    const closeAllModals = () => {
        document.querySelectorAll('[data-modal]').forEach((modal) => {
            modal.classList.add('hidden');
            modal.setAttribute('aria-hidden', 'true');
        });
    };

    document.querySelectorAll('[data-modal-open]').forEach((trigger) => {
        trigger.addEventListener('click', () => {
            const id = trigger.getAttribute('data-modal-open');
            const modal = document.getElementById(id);
            if (!modal) return;
            modal.classList.remove('hidden');
            modal.setAttribute('aria-hidden', 'false');
        });
    });

    document.querySelectorAll('[data-modal-close]').forEach((btn) => {
        btn.addEventListener('click', () => closeAllModals());
    });

    document.addEventListener('keydown', (event) => {
        if (event.key === 'Escape') {
            closeAllDropdowns();
            closeAllModals();
        }
    });

    // Dismissible alerts
    document.querySelectorAll('[data-dismiss-alert]').forEach((btn) => {
        btn.addEventListener('click', () => {
            btn.closest('[data-alert]')?.remove();
        });
    });

    // Back-to-top button
    document.querySelectorAll('[data-back-to-top]').forEach((btn) => {
        btn.addEventListener('click', () => {
            window.scrollTo({ top: 0, behavior: 'smooth' });
        });
    });

    // Instant client-side tabs (e.g. Admin Dashboard)
    document.querySelectorAll('[data-tab-group]').forEach((group) => {
        const triggers = Array.from(group.querySelectorAll('[data-tab-trigger]'));
        const panels = Array.from(group.querySelectorAll('[data-tab-panel]'));

        const activate = (tabName, updateUrl = false) => {
            triggers.forEach((btn) => {
                const isActive = btn.getAttribute('data-tab-trigger') === tabName;
                btn.setAttribute('aria-selected', String(isActive));
                btn.classList.toggle('border-brand-500', isActive);
                btn.classList.toggle('bg-secondary', isActive);
                btn.classList.toggle('text-white', isActive);
                btn.classList.toggle('border-stone-300', !isActive);
                btn.classList.toggle('bg-surface', !isActive);
                btn.classList.toggle('text-ink', !isActive);
            });

            panels.forEach((panel) => {
                const isActive = panel.getAttribute('data-tab-panel') === tabName;
                panel.classList.toggle('hidden', !isActive);
            });

            if (updateUrl && window.history && window.history.replaceState) {
                const url = new URL(window.location.href);
                url.searchParams.set('tab', tabName);
                window.history.replaceState({}, '', url.toString());
            }

            // Ensure Chart.js canvases resize cleanly when revealed
            window.dispatchEvent(new Event('resize'));
        };

        triggers.forEach((btn) => {
            btn.addEventListener('click', (event) => {
                event.preventDefault();
                const tabName = btn.getAttribute('data-tab-trigger');
                if (tabName) {
                    activate(tabName, true);
                }
            });
        });
    });
});
