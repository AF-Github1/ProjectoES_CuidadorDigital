import './bootstrap';
import { initCharts } from './charts';
import { initOfflineCache } from './offline-cache';
import { initLiveNotifications } from './live-notifications';

function showAppToast(message, tone = 'brand') {
    const container = document.getElementById('live-toast-container');
    if (!container || !message) return;

    const toneClasses = tone === 'danger'
        ? 'border-danger-border bg-danger-bg text-danger'
        : tone === 'warning'
            ? 'border-warning-border bg-warning-bg text-warning'
            : 'border-brand/30 bg-surface text-ink';

    const toast = document.createElement('div');
    toast.setAttribute('role', 'status');
    toast.className = `pointer-events-auto flex items-start justify-between gap-3 rounded-2xl border px-4 py-3 text-sm font-medium shadow-lg transition-opacity ${toneClasses}`;

    const text = document.createElement('span');
    text.textContent = message;

    const closeBtn = document.createElement('button');
    closeBtn.type = 'button';
    closeBtn.className = 'shrink-0 text-xs font-bold opacity-70 hover:opacity-100';
    closeBtn.setAttribute('aria-label', 'Fechar');
    closeBtn.textContent = '✕';
    closeBtn.addEventListener('click', () => toast.remove());

    toast.append(text, closeBtn);
    container.prepend(toast);

    window.setTimeout(() => {
        toast.classList.add('opacity-0');
        window.setTimeout(() => toast.remove(), 250);
    }, 4000);
}

window.showAppToast = showAppToast;

function getCsrfToken() {
    return document.querySelector('meta[name="csrf-token"]')?.getAttribute('content') || '';
}

function syncUnreadBadges(unreadCount) {
    if (typeof unreadCount !== 'number') return;
    document.querySelectorAll('[data-unread-badge]').forEach((badge) => {
        badge.textContent = String(unreadCount);
        badge.classList.toggle('hidden', unreadCount <= 0);
    });
}

function escapeHtml(value) {
    const div = document.createElement('div');
    div.textContent = value ?? '';
    return div.innerHTML;
}

document.addEventListener('DOMContentLoaded', () => {
    initCharts();
    initOfflineCache();
    initLiveNotifications();

    const focusableSelector = 'a[href], button:not([disabled]), input:not([disabled]):not([type="hidden"]), select:not([disabled]), textarea:not([disabled]), [tabindex]:not([tabindex="-1"])';

    let activeModal = null;
    let lastModalTrigger = null;

    const closeAllModals = (restoreFocus = true) => {
        document.querySelectorAll('[data-modal]').forEach((modal) => {
            modal.classList.add('hidden');
            modal.setAttribute('aria-hidden', 'true');
        });
        document.body.classList.remove('overflow-hidden');
        activeModal = null;
        if (restoreFocus && lastModalTrigger && typeof lastModalTrigger.focus === 'function' && document.contains(lastModalTrigger)) {
            lastModalTrigger.focus();
        }
        lastModalTrigger = null;
    };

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

    const refreshPartialRegion = async (regionName, preferredTab = null) => {
        const currentRegion = document.querySelector(`[data-partial-region="${regionName}"]`);
        if (!currentRegion) return false;

        const url = new URL(window.location.href);
        if (preferredTab) {
            url.searchParams.set('tab', preferredTab);
            if (window.history && window.history.replaceState) {
                window.history.replaceState({}, '', url.toString());
            }
        }

        const response = await fetch(url.toString(), {
            headers: {
                'X-Requested-With': 'XMLHttpRequest',
                Accept: 'text/html',
            },
            credentials: 'same-origin',
        });

        if (!response.ok) return false;

        const html = await response.text();
        const parser = new DOMParser();
        const doc = parser.parseFromString(html, 'text/html');
        const nextRegion = doc.querySelector(`[data-partial-region="${regionName}"]`);

        if (!nextRegion) return false;

        currentRegion.replaceWith(nextRegion);
        bindScopedHandlers(nextRegion);
        return true;
    };

    const extractErrorMessage = (payload, fallback = 'Não foi possível concluir a operação.') => {
        if (!payload || typeof payload !== 'object') return fallback;
        if (payload.errors && typeof payload.errors === 'object') {
            const messages = Object.values(payload.errors).flat().filter(Boolean);
            if (messages.length > 0) return messages.join(' ');
        }
        return payload.message || fallback;
    };

    const appendMedicationCheckbox = (container, medication) => {
        const grid = container.querySelector('[data-schedule-meds-grid]');
        if (!grid || !medication) return;

        const emptyNote = container.querySelector('[data-schedule-meds-empty]');
        if (emptyNote) emptyNote.classList.add('hidden');

        const label = document.createElement('label');
        label.className = 'flex cursor-pointer items-center gap-3 rounded-xl border border-brand bg-brand-soft/40 p-3 hover:bg-canvas';
        label.innerHTML = `
            <input type="checkbox" name="medication_ids[]" value="${escapeHtml(String(medication.id))}" checked class="h-4 w-4 rounded border-border text-brand focus:ring-brand">
            <span class="min-w-0 flex-1">
                <span class="block truncate text-sm font-semibold text-ink">${escapeHtml(medication.name)}</span>
                <span class="block text-xs text-ink-muted">Dose padrão: ${escapeHtml(String(medication.dosage_quantity))} ${escapeHtml(medication.unit_type)}</span>
            </span>
        `;
        grid.prepend(label);
    };

    const bindScopedHandlers = (root) => {
        // Dropdowns
        root.querySelectorAll('[data-dropdown]').forEach((wrapper) => {
            if (wrapper.dataset.cdBound) return;
            wrapper.dataset.cdBound = '1';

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

        // Modals
        root.querySelectorAll('[data-modal-open]').forEach((trigger) => {
            if (trigger.dataset.cdBound) return;
            trigger.dataset.cdBound = '1';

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

        root.querySelectorAll('[data-modal]').forEach((modal) => {
            if (modal.dataset.cdBound) return;
            modal.dataset.cdBound = '1';

            modal.addEventListener('click', (event) => {
                if (event.target === modal || event.target.hasAttribute('data-modal-backdrop')) {
                    closeAllModals();
                }
            });
        });

        root.querySelectorAll('[data-modal-close]').forEach((btn) => {
            if (btn.dataset.cdBound) return;
            btn.dataset.cdBound = '1';

            btn.addEventListener('click', () => closeAllModals());
        });

        // Dismissible alerts
        root.querySelectorAll('[data-dismiss-alert]').forEach((btn) => {
            if (btn.dataset.cdBound) return;
            btn.dataset.cdBound = '1';
            btn.addEventListener('click', () => btn.closest('[data-alert]')?.remove());
        });

        // Client-side tabs
        root.querySelectorAll('[data-tab-group]').forEach((group) => {
            if (group.dataset.cdTabsBound) return;
            group.dataset.cdTabsBound = '1';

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
                    if (tabName) activate(tabName, true);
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
                    if (nextTab) activate(nextTab, true, true);
                });
            });

            const initialTab = new URLSearchParams(window.location.search).get('tab');
            if (initialTab && triggers.some((btn) => btn.getAttribute('data-tab-trigger') === initialTab)) {
                activate(initialTab, false);
            }
        });

        // Auto-submit controls (respects data-ajax-form!)
        root.querySelectorAll('[data-auto-submit]').forEach((control) => {
            if (control.dataset.cdBound) return;
            control.dataset.cdBound = '1';

            control.addEventListener('change', () => {
                const form = control.closest('form');
                if (!form) return;
                if (typeof form.requestSubmit === 'function') {
                    form.requestSubmit();
                } else {
                    form.submit();
                }
            });
        });

        // Conditional "Data de abertura" (opened_at) for liquid/sensitive formulations only
        root.querySelectorAll('[data-medication-form]').forEach((form) => {
            if (form.dataset.cdMedFormBound) return;
            form.dataset.cdMedFormBound = '1';

            const unitSelect = form.querySelector('[data-unit-type-select]');
            const wrapper = form.querySelector('[data-opened-at-wrapper]');
            const toggle = form.querySelector('[data-opened-at-toggle]');
            const field = form.querySelector('[data-opened-at-field]');
            const input = form.querySelector('[data-opened-at-input]');

            if (!wrapper) return;

            const syncOpenedVisibility = () => {
                if (unitSelect) {
                    const sensitive = (unitSelect.getAttribute('data-sensitive-units') || '')
                        .split(',')
                        .map((s) => s.trim().toLowerCase())
                        .filter(Boolean);
                    const current = (unitSelect.value || '').trim().toLowerCase();
                    const isSensitive = sensitive.includes(current);
                    const hasValue = Boolean(input?.value);

                    wrapper.classList.toggle('hidden', !isSensitive && !hasValue);
                    if (!isSensitive && !hasValue && toggle && field) {
                        toggle.checked = false;
                        field.classList.add('hidden');
                    }
                }

                if (toggle && field) {
                    field.classList.toggle('hidden', !toggle.checked);
                    if (!toggle.checked && input) {
                        input.value = '';
                    }
                }
            };

            unitSelect?.addEventListener('change', syncOpenedVisibility);
            toggle?.addEventListener('change', syncOpenedVisibility);
            syncOpenedVisibility();
        });

        // Instant "+ Novo medicamento" modal on /regimes/novo (preserves all schedule inputs!)
        root.querySelectorAll('form[data-schedule-quick-med-form]').forEach((form) => {
            if (form.dataset.cdQuickMedBound) return;
            form.dataset.cdQuickMedBound = '1';

            form.addEventListener('submit', async (event) => {
                event.preventDefault();
                const errorBox = form.querySelector('[data-form-error]');
                const submitBtn = form.querySelector('button[type="submit"]');
                if (errorBox) errorBox.classList.add('hidden');
                if (submitBtn) submitBtn.disabled = true;

                try {
                    const response = await fetch(form.action, {
                        method: 'POST',
                        credentials: 'same-origin',
                        headers: {
                            'X-CSRF-TOKEN': getCsrfToken(),
                            Accept: 'application/json',
                        },
                        body: new FormData(form),
                    });

                    const payload = await response.json().catch(() => ({}));
                    if (!response.ok) {
                        if (errorBox) {
                            errorBox.textContent = extractErrorMessage(payload);
                            errorBox.classList.remove('hidden');
                        }
                        return;
                    }

                    appendMedicationCheckbox(document, payload.medication);
                    form.reset();
                    closeAllModals();
                    showAppToast(payload.message || 'Medicamento adicionado à lista.');
                } catch {
                    if (errorBox) {
                        errorBox.textContent = 'Erro de ligação ao adicionar o medicamento.';
                        errorBox.classList.remove('hidden');
                    }
                } finally {
                    if (submitBtn) submitBtn.disabled = false;
                }
            });
        });

        // Collapsible inline quick-add medication inside Inventory's Create Schedule modal
        root.querySelectorAll('[data-inline-med-box]').forEach((box) => {
            if (box.dataset.cdInlineMedBound) return;
            box.dataset.cdInlineMedBound = '1';

            const modal = box.closest('[data-modal]') || document;
            modal.querySelectorAll('[data-toggle-inline-med]').forEach((btn) => {
                btn.addEventListener('click', () => {
                    box.classList.toggle('hidden');
                });
            });

            const submitBtn = box.querySelector('[data-submit-inline-med]');
            const errorEl = box.querySelector('[data-inline-med-error]');

            submitBtn?.addEventListener('click', async () => {
                const url = box.getAttribute('data-inline-med-url');
                if (!url) return;
                if (errorEl) errorEl.classList.add('hidden');
                submitBtn.disabled = true;

                const data = new FormData();
                box.querySelectorAll('[data-inline-field]').forEach((field) => {
                    const key = field.getAttribute('data-inline-field');
                    if (key) data.append(key, field.value);
                });

                try {
                    const response = await fetch(url, {
                        method: 'POST',
                        credentials: 'same-origin',
                        headers: {
                            'X-CSRF-TOKEN': getCsrfToken(),
                            Accept: 'application/json',
                        },
                        body: data,
                    });
                    const payload = await response.json().catch(() => ({}));
                    if (!response.ok) {
                        if (errorEl) {
                            errorEl.textContent = extractErrorMessage(payload);
                            errorEl.classList.remove('hidden');
                        }
                        return;
                    }

                    appendMedicationCheckbox(modal, payload.medication);
                    const nameInput = box.querySelector('[data-inline-field="name"]');
                    if (nameInput) nameInput.value = '';
                    box.classList.add('hidden');
                    showAppToast(payload.message || 'Medicamento adicionado à lista.');
                } catch {
                    if (errorEl) {
                        errorEl.textContent = 'Erro de ligação ao adicionar o medicamento.';
                        errorEl.classList.remove('hidden');
                    }
                } finally {
                    submitBtn.disabled = false;
                }
            });
        });

        // Single notification AJAX resolve (no page reload!)
        root.querySelectorAll('form[data-ajax-resolve-notification]').forEach((form) => {
            if (form.dataset.cdResolveBound) return;
            form.dataset.cdResolveBound = '1';

            form.addEventListener('submit', async (event) => {
                event.preventDefault();
                const notifId = form.getAttribute('data-ajax-resolve-notification');
                const submitBtn = form.querySelector('button[type="submit"]');
                if (submitBtn) submitBtn.disabled = true;

                try {
                    const response = await fetch(form.action, {
                        method: 'POST',
                        credentials: 'same-origin',
                        headers: {
                            'X-CSRF-TOKEN': getCsrfToken(),
                            Accept: 'application/json',
                        },
                        body: new FormData(form),
                    });

                    const payload = await response.json().catch(() => ({}));
                    if (!response.ok) {
                        showAppToast(extractErrorMessage(payload), 'danger');
                        if (submitBtn) submitBtn.disabled = false;
                        return;
                    }

                    // Update all matching notification cards on the page (e.g. both Alertas & Recentes tabs)
                    document.querySelectorAll(`[data-notification-card="${notifId}"]`).forEach((card) => {
                        card.setAttribute('data-notification-status', payload.status || 'resolved');
                        const label = card.querySelector('[data-notification-status-label]');
                        if (label) label.textContent = payload.status_label || 'Resolvida';
                        card.querySelector('form[data-ajax-resolve-notification]')?.remove();
                        card.classList.add('opacity-75');
                    });

                    syncUnreadBadges(payload.unread_count);
                    updateUrgentPillCount();
                    showAppToast(payload.message || 'Notificação marcada como resolvida.');
                } catch {
                    showAppToast('Erro de ligação ao atualizar a notificação.', 'danger');
                    if (submitBtn) submitBtn.disabled = false;
                }
            });
        });

        // Bulk multi-select notifications (resolve or clear without page reload!)
        root.querySelectorAll('[data-bulk-notifications]').forEach((section) => {
            if (section.dataset.cdBulkBound) return;
            section.dataset.cdBulkBound = '1';

            const bulkUrl = section.getAttribute('data-bulk-url');
            const selectAll = section.querySelector('[data-bulk-select-all]');
            const countLabel = section.querySelector('[data-bulk-count]');
            const actionButtons = Array.from(section.querySelectorAll('[data-bulk-action]'));

            const getVisibleCheckboxes = () => Array.from(section.querySelectorAll('[data-bulk-checkbox]'))
                .filter((cb) => !cb.closest('[data-tab-panel]')?.classList.contains('hidden'));

            const getSelectedIds = () => {
                const seen = new Set();
                getVisibleCheckboxes().forEach((cb) => {
                    if (cb.checked) seen.add(Number(cb.value));
                });
                return Array.from(seen);
            };

            const syncBulkUi = () => {
                const visible = getVisibleCheckboxes();
                const selected = getSelectedIds();
                if (countLabel) {
                    countLabel.textContent = selected.length === 1
                        ? '1 selecionado'
                        : `${selected.length} selecionados`;
                }
                actionButtons.forEach((btn) => {
                    btn.disabled = selected.length === 0;
                });
                if (selectAll) {
                    selectAll.checked = visible.length > 0 && visible.every((cb) => cb.checked);
                    selectAll.indeterminate = selected.length > 0 && !selectAll.checked;
                }
            };

            selectAll?.addEventListener('change', () => {
                const checked = selectAll.checked;
                getVisibleCheckboxes().forEach((cb) => {
                    cb.checked = checked;
                });
                syncBulkUi();
            });

            section.addEventListener('change', (event) => {
                if (event.target?.matches('[data-bulk-checkbox]')) {
                    syncBulkUi();
                }
            });

            section.querySelectorAll('[data-tab-trigger]').forEach((tabBtn) => {
                tabBtn.addEventListener('click', () => {
                    requestAnimationFrame(syncBulkUi);
                });
            });

            actionButtons.forEach((btn) => {
                btn.addEventListener('click', async () => {
                    const action = btn.getAttribute('data-bulk-action');
                    const ids = getSelectedIds();
                    if (!bulkUrl || !action || ids.length === 0) return;

                    actionButtons.forEach((b) => { b.disabled = true; });

                    try {
                        const response = await fetch(bulkUrl, {
                            method: 'PATCH',
                            credentials: 'same-origin',
                            headers: {
                                'X-CSRF-TOKEN': getCsrfToken(),
                                'Content-Type': 'application/json',
                                Accept: 'application/json',
                            },
                            body: JSON.stringify({
                                action,
                                notification_ids: ids,
                            }),
                        });

                        const payload = await response.json().catch(() => ({}));
                        if (!response.ok) {
                            showAppToast(extractErrorMessage(payload), 'danger');
                            syncBulkUi();
                            return;
                        }

                        const affected = Array.isArray(payload.affected_ids) ? payload.affected_ids : ids;
                        affected.forEach((id) => {
                            document.querySelectorAll(`[data-notification-card="${id}"]`).forEach((card) => {
                                if (action === 'clear') {
                                    card.remove();
                                } else {
                                    card.setAttribute('data-notification-status', payload.status || 'resolved');
                                    const label = card.querySelector('[data-notification-status-label]');
                                    if (label) label.textContent = payload.status_label || 'Resolvida';
                                    card.querySelector('form[data-ajax-resolve-notification]')?.remove();
                                    const cb = card.querySelector('[data-bulk-checkbox]');
                                    if (cb) cb.checked = false;
                                    card.classList.add('opacity-75');
                                }
                            });
                        });

                        syncUnreadBadges(payload.unread_count);
                        updateUrgentPillCount();
                        syncBulkUi();
                        showAppToast(payload.message || 'Notificações atualizadas.');
                    } catch {
                        showAppToast('Erro de ligação ao atualizar notificações.', 'danger');
                        syncBulkUi();
                    }
                });
            });

            syncBulkUi();
        });

        // Lightweight AJAX form submit (e.g. member permission select — no reload!)
        root.querySelectorAll('form[data-ajax-form]').forEach((form) => {
            if (form.dataset.cdAjaxFormBound) return;
            form.dataset.cdAjaxFormBound = '1';

            form.addEventListener('submit', async (event) => {
                event.preventDefault();
                try {
                    const response = await fetch(form.action, {
                        method: 'POST',
                        credentials: 'same-origin',
                        headers: {
                            'X-CSRF-TOKEN': getCsrfToken(),
                            Accept: 'application/json',
                        },
                        body: new FormData(form),
                    });
                    const payload = await response.json().catch(() => ({}));
                    if (!response.ok) {
                        showAppToast(extractErrorMessage(payload), 'danger');
                        return;
                    }
                    showAppToast(payload.message || 'Alteração guardada.');
                } catch {
                    showAppToast('Erro de ligação ao guardar alteração.', 'danger');
                }
            });
        });

        // Partial-region AJAX forms (inventory, schedules, metrics, modals — no full page reload!)
        root.querySelectorAll('form[data-ajax-partial]').forEach((form) => {
            if (form.dataset.cdPartialBound) return;
            form.dataset.cdPartialBound = '1';

            form.addEventListener('submit', async (event) => {
                event.preventDefault();
                const regionName = form.getAttribute('data-ajax-partial');
                const preferredTab = form.getAttribute('data-ajax-tab');
                const errorBox = form.querySelector('[data-form-error]');
                const submitBtns = Array.from(form.querySelectorAll('button[type="submit"]'));

                if (errorBox) errorBox.classList.add('hidden');
                submitBtns.forEach((b) => { b.disabled = true; });

                try {
                    const response = await fetch(form.action, {
                        method: 'POST',
                        credentials: 'same-origin',
                        headers: {
                            'X-CSRF-TOKEN': getCsrfToken(),
                            Accept: 'application/json',
                        },
                        body: new FormData(form),
                    });

                    const payload = await response.json().catch(() => ({}));
                    if (!response.ok) {
                        const msg = extractErrorMessage(payload);
                        if (errorBox) {
                            errorBox.textContent = msg;
                            errorBox.classList.remove('hidden');
                        } else {
                            showAppToast(msg, 'danger');
                        }
                        submitBtns.forEach((b) => { b.disabled = false; });
                        return;
                    }

                    closeAllModals(false);
                    const swapped = await refreshPartialRegion(regionName, preferredTab);
                    if (!swapped) {
                        window.location.reload();
                        return;
                    }
                    showAppToast(payload.message || 'Operação concluída com sucesso.');
                } catch {
                    showAppToast('Erro de ligação ao comunicar com o servidor.', 'danger');
                    submitBtns.forEach((b) => { b.disabled = false; });
                }
            });
        });

        // Online AJAX dose confirmation (updates Home region in place without full reload!)
        root.querySelectorAll('form[data-offline-confirm]').forEach((form) => {
            if (form.dataset.cdOnlineConfirmBound) return;
            form.dataset.cdOnlineConfirmBound = '1';

            form.addEventListener('submit', async (event) => {
                if (!navigator.onLine) return; // Offline cache handler takes over

                event.preventDefault();
                const submitBtn = form.querySelector('button[type="submit"]');
                if (submitBtn) submitBtn.disabled = true;

                try {
                    const response = await fetch(form.action, {
                        method: 'POST',
                        credentials: 'same-origin',
                        headers: {
                            'X-CSRF-TOKEN': getCsrfToken(),
                            Accept: 'application/json',
                        },
                        body: new FormData(form),
                    });

                    const payload = await response.json().catch(() => ({}));
                    if (!response.ok) {
                        showAppToast(extractErrorMessage(payload), 'danger');
                        if (submitBtn) submitBtn.disabled = false;
                        return;
                    }

                    const swapped = await refreshPartialRegion('home');
                    if (!swapped) {
                        window.location.reload();
                        return;
                    }
                    showAppToast(payload.message || 'Toma confirmada com sucesso.');
                } catch {
                    showAppToast('Erro de ligação ao confirmar toma.', 'danger');
                    if (submitBtn) submitBtn.disabled = false;
                }
            });
        });

        // Prevent double-submission on remaining standard forms
        root.querySelectorAll('form[data-submit-once]:not([data-ajax-partial]):not([data-offline-confirm])').forEach((form) => {
            if (form.dataset.cdSubmitOnceBound) return;
            form.dataset.cdSubmitOnceBound = '1';

            form.addEventListener('submit', (event) => {
                if (event.defaultPrevented) return;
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
    };

    const updateUrgentPillCount = () => {
        const pill = document.querySelector('[data-urgent-alerts-pill]');
        if (!pill) return;
        const alertPanel = document.querySelector('[data-tab-panel="alertas"]');
        if (!alertPanel) return;
        const unresolved = alertPanel.querySelectorAll('[data-notification-card]:not([data-notification-status="resolved"])').length;
        if (unresolved <= 0) {
            pill.classList.add('hidden');
        } else {
            pill.textContent = `${unresolved} por resolver`;
            pill.classList.remove('hidden');
        }
    };

    bindScopedHandlers(document);

    document.addEventListener('click', () => closeAllDropdowns());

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

    // Role selector card interactivity (Utente vs Cuidador) + optional invite code box toggle
    const roleCards = Array.from(document.querySelectorAll('[data-role-card]'));
    const caregiverInviteBox = document.querySelector('[data-caregiver-invite-box]');
    if (roleCards.length > 0) {
        const syncRoleCards = () => {
            let selectedValue = 'patient';
            roleCards.forEach((card) => {
                const radio = card.querySelector('input[type="radio"]');
                const badge = card.querySelector('[data-role-check]');
                const selected = Boolean(radio?.checked);
                if (selected && radio?.value) {
                    selectedValue = radio.value;
                }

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

            if (caregiverInviteBox) {
                const inviteInput = caregiverInviteBox.querySelector('input[name="invite_token"]');
                const hasInviteVal = Boolean(inviteInput?.value?.trim());
                caregiverInviteBox.classList.toggle('hidden', selectedValue !== 'caregiver' && !hasInviteVal);
            }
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
