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

    const pollOnce = async () => {
        if (document.visibilityState !== 'visible' || !navigator.onLine) return;

        try {
            const url = new URL(liveStateUrl, window.location.origin);
            url.searchParams.set('since', lastCursor);

            const response = await fetch(url.toString(), {
                headers: { Accept: 'application/json' },
                credentials: 'same-origin',
            });

            if (!response.ok) return;
            const payload = await response.json();
            if (payload.server_time) {
                lastCursor = payload.server_time;
            }
            applyLiveState(payload, seenIds);
        } catch {
            // Keep polling silently when network temporarily drops.
        }
    };

    // Mode A: Pusher WSS primary subscription when Echo is initialized on the page.
    let subscribedViaWss = false;
    if (pusherKey && window.Echo && typeof window.Echo.private === 'function') {
        try {
            window.Echo.private(`nucleus.${nucleusId}`).listen('.nucleus.alert', (event) => {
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
        window.setInterval(pollOnce, POLL_INTERVAL_MS);
        document.addEventListener('visibilitychange', () => {
            if (document.visibilityState === 'visible') {
                pollOnce();
            }
        });
    }
}
