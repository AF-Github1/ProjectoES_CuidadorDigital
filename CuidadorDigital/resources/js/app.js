import './bootstrap';
import { initCharts } from './charts';
import { initOfflineCache } from './offline-cache';
import { initLiveNotifications } from './live-notifications';

document.addEventListener('DOMContentLoaded', () => {
    initCharts();
    initOfflineCache();
    initLiveNotifications();

    const focusableSelector = 'a[href], button:not([disabled]), input:not([disabled]):not([type="hidden"]), select:not([disabled]), textarea:not([disabled]), [tabindex]:not([tabindex="-1"])';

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

    // Instant client-side tabs with Cuidador Digital active teal pill styles
    document.querySelectorAll('[data-tab-group]').forEach((group) => {
        const triggers = Array.from(group.querySelectorAll('[data-tab-trigger]'));
        const panels = Array.from(group.querySelectorAll('[data-tab-panel]'));

        const activate = (tabName, updateUrl = false, focusTrigger = false) => {
            triggers.forEach((btn) => {
                const isActive = btn.getAttribute('data-tab-trigger') === tabName;
                btn.setAttribute('aria-selected', String(isActive));
                btn.setAttribute('tabindex', isActive ? '0' : '-1');
                btn.classList.toggle('border-brand', isActive);
                btn.classList.toggle('bg-brand-soft', isActive);
                btn.classList.toggle('text-brand', isActive);
                btn.classList.toggle('border-border-subtle', !isActive);
                btn.classList.toggle('bg-surface', !isActive);
                btn.classList.toggle('text-ink-muted', !isActive);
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

        const initialTab = new URLSearchParams(window.location.search).get('tab');
        if (initialTab && triggers.some((btn) => btn.getAttribute('data-tab-trigger') === initialTab)) {
            activate(initialTab, false);
        }
    });

    // Auto-submit select/input controls
    document.querySelectorAll('[data-auto-submit]').forEach((control) => {
        control.addEventListener('change', () => {
            control.closest('form')?.submit();
        });
    });

    // Prevent double-submission on action forms (respecting preventDefault & bfcache restore)
    document.querySelectorAll('form[data-submit-once]').forEach((form) => {
        form.addEventListener('submit', (event) => {
            if (event.defaultPrevented) {
                return;
            }
            if (form.dataset.submitting === 'true') {
                event.preventDefault();
                return;
            }
            form.dataset.submitting = 'true';
            form.querySelectorAll('button[type="submit"], input[type="submit"]').forEach((btn) => {
                btn.disabled = true;
            });
        });
    });

    window.addEventListener('pageshow', () => {
        document.querySelectorAll('form[data-submit-once]').forEach((form) => {
            delete form.dataset.submitting;
            form.querySelectorAll('button[type="submit"], input[type="submit"]').forEach((btn) => {
                btn.disabled = false;
            });
        });
    });

    // Password visibility toggle ("Mostrar" / "Ocultar")
    document.querySelectorAll('[data-toggle-password]').forEach((btn) => {
        btn.addEventListener('click', () => {
            const targetId = btn.getAttribute('data-toggle-password');
            const input = targetId ? document.getElementById(targetId) : null;
            if (!input) return;

            const isPassword = input.type === 'password';
            input.type = isPassword ? 'text' : 'password';
            btn.textContent = isPassword ? 'Ocultar' : 'Mostrar';
            btn.setAttribute('aria-pressed', String(isPassword));
        });
    });

    // Role selector card interactivity (Utente vs Cuidador)
    const roleCards = Array.from(document.querySelectorAll('[data-role-card]'));
    if (roleCards.length > 0) {
        const syncRoleCards = () => {
            roleCards.forEach((card) => {
                const radio = card.querySelector('input[type="radio"]');
                const badge = card.querySelector('[data-role-check]');
                const selected = Boolean(radio?.checked);

                card.classList.toggle('border-brand', selected);
                card.classList.toggle('bg-brand-soft', selected);
                card.classList.toggle('ring-2', selected);
                card.classList.toggle('ring-brand/20', selected);
                card.classList.toggle('border-border', !selected);
                card.classList.toggle('bg-surface', !selected);

                if (badge) {
                    badge.classList.toggle('hidden', !selected);
                }
            });
        };

        roleCards.forEach((card) => {
            const radio = card.querySelector('input[type="radio"]');
            if (radio) {
                radio.addEventListener('change', syncRoleCards);
            }
        });

        syncRoleCards();
    }

    // One-click clipboard copy for invite links and codes (with plain-HTTP fallback)
    const fallbackCopyText = (text) => {
        const textarea = document.createElement('textarea');
        textarea.value = text;
        textarea.setAttribute('readonly', '');
        textarea.style.position = 'fixed';
        textarea.style.opacity = '0';
        document.body.appendChild(textarea);
        textarea.select();
        const copied = document.execCommand('copy');
        textarea.remove();
        return copied;
    };

    document.querySelectorAll('[data-copy-text]').forEach((btn) => {
        btn.dataset.originalLabel = btn.textContent?.trim() || 'Copiar';
        let resetTimer = null;

        btn.addEventListener('click', async () => {
            const value = btn.getAttribute('data-copy-text');
            if (!value) return;

            let copied = false;
            try {
                if (navigator.clipboard && window.isSecureContext) {
                    await navigator.clipboard.writeText(value);
                    copied = true;
                } else {
                    copied = fallbackCopyText(value);
                }
            } catch {
                try {
                    copied = fallbackCopyText(value);
                } catch {
                    copied = false;
                }
            }

            if (copied) {
                btn.textContent = 'Copiado!';
                if (resetTimer) {
                    window.clearTimeout(resetTimer);
                }
                resetTimer = window.setTimeout(() => {
                    btn.textContent = btn.dataset.originalLabel;
                    resetTimer = null;
                }, 2000);
            }
        });
    });

    // Browser Web Notifications permission trigger
    document.querySelectorAll('[data-enable-browser-notifications]').forEach((btn) => {
        btn.addEventListener('click', async () => {
            if (!('Notification' in window)) {
                btn.textContent = 'Não suportado neste navegador';
                return;
            }
            const result = await Notification.requestPermission();
            btn.textContent = result === 'granted' ? 'Notificações ativadas' : 'Permissão recusada';
        });
    });
});
