import './bootstrap';
import { initCharts } from './charts';

document.addEventListener('DOMContentLoaded', () => {
    initCharts();

    const focusableSelector = 'a[href], button:not([disabled]), input:not([disabled]):not([type="hidden"]), select:not([disabled]), textarea:not([disabled]), [tabindex]:not([tabindex="-1"])';

    // Mobile menu toggle
    const closeAllMobileMenus = () => {
        document.querySelectorAll('[data-mobile-menu-toggle]').forEach((btn) => {
            const targetId = btn.getAttribute('data-mobile-menu-toggle');
            const target = targetId ? document.getElementById(targetId) : null;
            if (!target || target.classList.contains('hidden')) return;
            target.classList.add('hidden');
            btn.setAttribute('aria-expanded', 'false');
        });
    };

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
    const closeAllDropdowns = (except = null, restoreFocus = false) => {
        document.querySelectorAll('[data-dropdown]').forEach((wrapper) => {
            if (wrapper === except) return;
            const panel = wrapper.querySelector('[data-dropdown-panel]');
            const toggle = wrapper.querySelector('[data-dropdown-toggle]');
            const wasOpen = panel && !panel.classList.contains('hidden');
            if (panel) panel.classList.add('hidden');
            if (toggle) {
                toggle.setAttribute('aria-expanded', 'false');
                if (restoreFocus && wasOpen) {
                    toggle.focus();
                }
            }
        });
    };

    document.querySelectorAll('[data-dropdown]').forEach((wrapper) => {
        const toggle = wrapper.querySelector('[data-dropdown-toggle]');
        const panel = wrapper.querySelector('[data-dropdown-panel]');
        if (!toggle || !panel) return;

        const getItems = () => Array.from(panel.querySelectorAll('a[href], button:not([disabled])'));

        toggle.addEventListener('click', (event) => {
            event.stopPropagation();
            const isHidden = panel.classList.contains('hidden');
            closeAllDropdowns(wrapper);
            panel.classList.toggle('hidden', !isHidden);
            toggle.setAttribute('aria-expanded', String(isHidden));
        });

        toggle.addEventListener('keydown', (event) => {
            if (event.key === 'ArrowDown' || event.key === 'ArrowUp') {
                event.preventDefault();
                closeAllDropdowns(wrapper);
                panel.classList.remove('hidden');
                toggle.setAttribute('aria-expanded', 'true');
                const items = getItems();
                if (items.length > 0) {
                    (event.key === 'ArrowDown' ? items[0] : items[items.length - 1]).focus();
                }
            }
        });

        panel.addEventListener('keydown', (event) => {
            const items = getItems();
            if (items.length === 0) return;
            const currentIndex = items.indexOf(document.activeElement);
            if (event.key === 'ArrowDown') {
                event.preventDefault();
                items[(currentIndex + 1) % items.length].focus();
            } else if (event.key === 'ArrowUp') {
                event.preventDefault();
                items[(currentIndex - 1 + items.length) % items.length].focus();
            } else if (event.key === 'Home') {
                event.preventDefault();
                items[0].focus();
            } else if (event.key === 'End') {
                event.preventDefault();
                items[items.length - 1].focus();
            }
        });
    });

    document.addEventListener('click', () => closeAllDropdowns());

    // Confirm modals
    let activeModal = null;
    let lastModalTrigger = null;

    const closeAllModals = (restoreFocus = true) => {
        document.querySelectorAll('[data-modal]').forEach((modal) => {
            modal.classList.add('hidden');
            modal.setAttribute('aria-hidden', 'true');
        });
        document.body.classList.remove('overflow-hidden');
        activeModal = null;
        if (restoreFocus && lastModalTrigger && typeof lastModalTrigger.focus === 'function') {
            lastModalTrigger.focus();
        }
        lastModalTrigger = null;
    };

    document.querySelectorAll('[data-modal-open]').forEach((trigger) => {
        trigger.addEventListener('click', () => {
            const id = trigger.getAttribute('data-modal-open');
            const modal = document.getElementById(id);
            if (!modal) return;
            closeAllModals(false);
            lastModalTrigger = trigger;
            activeModal = modal;
            modal.classList.remove('hidden');
            modal.setAttribute('aria-hidden', 'false');
            document.body.classList.add('overflow-hidden');
            const dialog = modal.querySelector('[data-modal-dialog]') ?? modal;
            const focusables = dialog.querySelectorAll(focusableSelector);
            if (focusables.length > 0) {
                focusables[0].focus();
            }
        });
    });

    document.querySelectorAll('[data-modal]').forEach((modal) => {
        modal.addEventListener('click', (event) => {
            if (event.target === modal || event.target.hasAttribute('data-modal-backdrop')) {
                closeAllModals();
            }
        });
    });

    document.querySelectorAll('[data-modal-close]').forEach((btn) => {
        btn.addEventListener('click', () => closeAllModals());
    });

    document.addEventListener('keydown', (event) => {
        if (event.key === 'Escape') {
            closeAllDropdowns(null, true);
            closeAllMobileMenus();
            if (activeModal) {
                closeAllModals();
            }
            return;
        }

        if (event.key === 'Tab' && activeModal) {
            const dialog = activeModal.querySelector('[data-modal-dialog]') ?? activeModal;
            const focusables = Array.from(dialog.querySelectorAll(focusableSelector));
            if (focusables.length === 0) return;
            const first = focusables[0];
            const last = focusables[focusables.length - 1];
            if (event.shiftKey && document.activeElement === first) {
                event.preventDefault();
                last.focus();
            } else if (!event.shiftKey && document.activeElement === last) {
                event.preventDefault();
                first.focus();
            }
        }
    });

    // Dismissible alerts
    document.querySelectorAll('[data-dismiss-alert]').forEach((btn) => {
        btn.addEventListener('click', () => {
            btn.closest('[data-alert]')?.remove();
        });
    });

    // Back-to-top button
    const backToTopButtons = Array.from(document.querySelectorAll('[data-back-to-top]'));
    if (backToTopButtons.length > 0) {
        const updateBackToTop = () => {
            const show = window.scrollY > 300;
            backToTopButtons.forEach((btn) => btn.classList.toggle('hidden', !show));
        };

        updateBackToTop();
        window.addEventListener('scroll', updateBackToTop, { passive: true });

        backToTopButtons.forEach((btn) => {
            btn.addEventListener('click', () => {
                const reducedMotion = window.matchMedia('(prefers-reduced-motion: reduce)').matches;
                window.scrollTo({ top: 0, behavior: reducedMotion ? 'auto' : 'smooth' });
            });
        });
    }

    // Instant client-side tabs (e.g. Admin Dashboard)
    document.querySelectorAll('[data-tab-group]').forEach((group) => {
        const triggers = Array.from(group.querySelectorAll('[data-tab-trigger]'));
        const panels = Array.from(group.querySelectorAll('[data-tab-panel]'));

        const activate = (tabName, updateUrl = false, focusTrigger = false) => {
            triggers.forEach((btn) => {
                const isActive = btn.getAttribute('data-tab-trigger') === tabName;
                btn.setAttribute('aria-selected', String(isActive));
                btn.setAttribute('tabindex', isActive ? '0' : '-1');
                btn.classList.toggle('border-brand-500', isActive);
                btn.classList.toggle('bg-secondary', isActive);
                btn.classList.toggle('text-white', isActive);
                btn.classList.toggle('border-stone-300', !isActive);
                btn.classList.toggle('bg-surface', !isActive);
                btn.classList.toggle('text-ink', !isActive);
                if (isActive && focusTrigger) {
                    btn.focus();
                }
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
            requestAnimationFrame(() => window.dispatchEvent(new Event('resize')));
        };

        triggers.forEach((btn, index) => {
            btn.addEventListener('click', (event) => {
                event.preventDefault();
                const tabName = btn.getAttribute('data-tab-trigger');
                if (tabName) {
                    activate(tabName, true);
                }
            });

            btn.addEventListener('keydown', (event) => {
                if (!['ArrowLeft', 'ArrowRight', 'Home', 'End'].includes(event.key)) return;
                event.preventDefault();
                let nextIndex = index;
                if (event.key === 'ArrowRight') nextIndex = (index + 1) % triggers.length;
                if (event.key === 'ArrowLeft') nextIndex = (index - 1 + triggers.length) % triggers.length;
                if (event.key === 'Home') nextIndex = 0;
                if (event.key === 'End') nextIndex = triggers.length - 1;
                const nextTab = triggers[nextIndex]?.getAttribute('data-tab-trigger');
                if (nextTab) {
                    activate(nextTab, true, true);
                }
            });
        });
    });

    // Auto-submit select/input controls
    document.querySelectorAll('[data-auto-submit]').forEach((control) => {
        control.addEventListener('change', () => {
            control.closest('form')?.submit();
        });
    });

    // Prevent double-submission on payment/checkout/extension forms
    document.querySelectorAll('form[data-submit-once]').forEach((form) => {
        form.addEventListener('submit', () => {
            if (form.dataset.submitting === 'true') {
                return;
            }
            form.dataset.submitting = 'true';
            form.querySelectorAll('button[type="submit"], input[type="submit"]').forEach((btn) => {
                btn.disabled = true;
            });
        });
    });

    // Sync date inputs across paired forms and manage min constraints / stale quote warnings
    document.querySelectorAll('[data-sync-target], [data-min-target]').forEach((input) => {
        const handleUpdate = () => {
            const syncSelector = input.getAttribute('data-sync-target');
            if (syncSelector) {
                document.querySelectorAll(syncSelector).forEach((target) => {
                    target.value = input.value;
                });
            }

            const minSelector = input.getAttribute('data-min-target');
            if (minSelector && input.value) {
                document.querySelectorAll(minSelector).forEach((target) => {
                    target.min = input.value;
                    if (target.value && target.value < input.value) {
                        target.value = input.value;
                        target.dispatchEvent(new Event('change', { bubbles: true }));
                    }
                });
            }

            const initialValue = input.getAttribute('data-initial-value');
            if (initialValue !== null) {
                const isStale = input.value !== initialValue;
                const noticeSelector = input.getAttribute('data-stale-notice');
                if (noticeSelector) {
                    document.querySelectorAll(noticeSelector).forEach((el) => {
                        el.classList.toggle('hidden', !isStale);
                    });
                }
                const disableSelector = input.getAttribute('data-stale-disable');
                if (disableSelector) {
                    document.querySelectorAll(disableSelector).forEach((btn) => {
                        btn.disabled = isStale;
                    });
                }
            }
        };

        input.addEventListener('input', handleUpdate);
        input.addEventListener('change', handleUpdate);
    });

    // Checkout quote preview via GET without leaking CSRF token
    document.querySelectorAll('[data-checkout-preview]').forEach((btn) => {
        btn.addEventListener('click', () => {
            const form = btn.closest('form');
            const baseUrl = btn.getAttribute('data-checkout-preview');
            if (!form || !baseUrl) return;

            const params = new URLSearchParams();
            const formData = new FormData(form);
            for (const [key, value] of formData.entries()) {
                if (key === '_token' || key === '_method') continue;
                if (typeof value === 'string' && value.trim() !== '') {
                    params.append(key, value);
                }
            }

            const query = params.toString();
            window.location.assign(baseUrl + (query ? `?${query}` : '') + '#orcamento-resumo');
        });
    });

    // Auto-select parent radio option when interacting with its nested fields
    document.querySelectorAll('[data-select-radio]').forEach((field) => {
        const selectRadio = () => {
            const selector = field.getAttribute('data-select-radio');
            const radio = selector ? document.querySelector(selector) : null;
            if (radio && !radio.checked) {
                radio.checked = true;
            }
        };
        field.addEventListener('focus', selectRadio);
        field.addEventListener('input', selectRadio);
        field.addEventListener('change', selectRadio);
    });
});
