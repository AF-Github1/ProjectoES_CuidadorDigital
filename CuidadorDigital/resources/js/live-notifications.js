const POLL_INTERVAL_MS = 12000;

function showToast(notification) {
    const container = document.getElementById('live-toast-container');
    if (!container || !notification?.message) return;

    const tone = notification.severity === 'critical'
        ? 'border-danger-border bg-danger-bg text-danger'
        : (notification.severity === 'warning'
            ? 'border-warning-border bg-warning-bg text-warning'
            : 'border-brand/30 bg-brand-soft text-brand');

    const toast = document.createElement('div');
    toast.setAttribute('role', 'status');
    toast.className = `pointer-events-auto flex items-start justify-between gap-3 rounded-2xl border px-4 py-3 text-sm font-medium shadow-lg transition-all ${tone}`;

    const text = document.createElement('span');
    text.textContent = notification.message;

    const closeBtn = document.createElement('button');
    closeBtn.type = 'button';
    closeBtn.setAttribute('aria-label', 'Fechar notificação');
    closeBtn.className = 'shrink-0 text-xs font-bold opacity-70 hover:opacity-100';
    closeBtn.textContent = '✕';
    closeBtn.addEventListener('click', () => toast.remove());

    toast.append(text, closeBtn);
    container.appendChild(toast);

    window.setTimeout(() => toast.remove(), 8000);

    if ('Notification' in window && Notification.permission === 'granted') {
        new Notification('Cuidador Digital', { body: notification.message });
    }
}

function updateUnreadBadges(unreadCount) {
    document.querySelectorAll('[data-unread-badge]').forEach((badge) => {
        if (unreadCount > 0) {
            badge.textContent = String(unreadCount);
            badge.classList.remove('hidden');
        } else {
            badge.classList.add('hidden');
        }
    });
}

function pillClassesForDoseStatus(status) {
    if (status === 'confirmed') return 'bg-brand-soft text-brand';
    if (status === 'missed') return 'bg-danger-bg text-danger';
    return 'bg-canvas text-ink-muted';
}

function updateHomeDom(payload) {
    const homeRoot = document.querySelector('[data-live-home]');
    if (!homeRoot || !payload) return;

    if (Array.isArray(payload.doses_today)) {
        payload.doses_today.forEach((dose) => {
            const row = homeRoot.querySelector(`[data-dose-row-id="${dose.id}"]`);
            const badge = row?.querySelector('[data-dose-badge]');
            if (!badge) return;

            badge.textContent = dose.status_label || badge.textContent;
            badge.className = `shrink-0 rounded-full px-3 py-1 text-xs font-semibold ${pillClassesForDoseStatus(dose.status)}`;
        });
    }

    if (payload.patient_status) {
        const ps = payload.patient_status;
        const metricEl = homeRoot.querySelector('[data-status-metric]');
        if (metricEl) {
            if (ps.primary_metric) {
                metricEl.textContent = `${ps.primary_metric.value} — ${ps.primary_metric.status_text}`;
                metricEl.className = `font-semibold tabular-nums ${ps.primary_metric.is_irregular ? 'text-danger' : 'text-brand'}`;
            } else {
                metricEl.textContent = 'Sem registo';
                metricEl.className = 'font-semibold tabular-nums text-ink-muted';
            }
        }

        const locationEl = homeRoot.querySelector('[data-status-location]');
        if (locationEl && ps.location) {
            locationEl.textContent = ps.location;
        }

        const deviceEl = homeRoot.querySelector('[data-status-device]');
        if (deviceEl && ps.device_label) {
            deviceEl.textContent = ps.device_label;
            const tone = ps.device_status === 'online'
                ? 'text-brand'
                : (ps.device_status === 'offline' ? 'text-danger' : 'text-ink-muted');
            deviceEl.className = `font-semibold ${tone}`;
        }
    }

    if (payload.hero) {
        const heroCard = homeRoot.querySelector('[data-hero-card]');
        if (heroCard) {
            const currentState = heroCard.getAttribute('data-hero-state') || '';
            const currentDoseId = heroCard.getAttribute('data-hero-dose-id') || '';
            const nextState = payload.hero.state || '';
            const nextDoseId = payload.hero.dose_log_id ? String(payload.hero.dose_log_id) : '';

            if (currentState !== '' && (currentState !== nextState || currentDoseId !== nextDoseId)) {
                window.location.reload();
            }
        }
    }
}

function applyLiveState(payload, seenIds) {
    if (!payload) return;

    if (typeof payload.unread_count === 'number') {
        updateUnreadBadges(payload.unread_count);
    }

    if (Array.isArray(payload.new_notifications)) {
        payload.new_notifications.forEach((item) => {
            if (item.id && !seenIds.has(item.id)) {
                seenIds.add(item.id);
                showToast(item);
            }
        });
    }

    updateHomeDom(payload);
}

export function initLiveNotifications() {
    const shell = document.querySelector('[data-live-state-url]');
    if (!shell) return;

    const liveStateUrl = shell.getAttribute('data-live-state-url');
    const nucleusId = shell.getAttribute('data-nucleus-id');
    const pusherKey = shell.getAttribute('data-pusher-key');

    if (!liveStateUrl || !nucleusId) return;

    let lastCursor = new Date().toISOString();
    const seenIds = new Set();
    let pollTimerId = null;

    const stopPolling = () => {
        if (pollTimerId !== null) {
            window.clearInterval(pollTimerId);
            pollTimerId = null;
        }
    };

    const pollOnce = async () => {
        if (document.visibilityState !== 'visible' || !navigator.onLine) return;

        try {
            const isHomePage = Boolean(document.querySelector('[data-live-home]'));
            const url = new URL(liveStateUrl, window.location.origin);
            url.searchParams.set('since', lastCursor);
            if (!isHomePage) {
                url.searchParams.set('light', '1');
            }

            const response = await fetch(url.toString(), {
                headers: { Accept: 'application/json' },
                credentials: 'same-origin',
            });

            if (response.status === 401 || response.status === 403 || response.status === 404) {
                stopPolling();
                return;
            }

            if (!response.ok) {
                window.__cdLiveDisconnected = true;
                return;
            }
            window.__cdLiveDisconnected = false;
            const payload = await response.json();
            if (payload.server_time) {
                lastCursor = payload.server_time;
            }
            applyLiveState(payload, seenIds);
        } catch {
            window.__cdLiveDisconnected = true;
        }
    };

    // Mode A: Pusher WSS primary subscription when Echo is initialized on the page.
    let subscribedViaWss = false;
    if (pusherKey && window.Echo && typeof window.Echo.private === 'function') {
        try {
            window.Echo.private(`nucleus.${nucleusId}`).listen('.nucleus.alert', (event) => {
                if (event?.notification_id) {
                    seenIds.add(event.notification_id);
                }
                showToast(event);
                pollOnce();
            });
            subscribedViaWss = true;
        } catch {
            subscribedViaWss = false;
        }
    }

    // Mode B: Smart visibility-aware polling fallback.
    if (!subscribedViaWss) {
        pollTimerId = window.setInterval(pollOnce, POLL_INTERVAL_MS);
        document.addEventListener('visibilitychange', () => {
            if (document.visibilityState === 'visible') {
                pollOnce();
            }
        });
    }
}
