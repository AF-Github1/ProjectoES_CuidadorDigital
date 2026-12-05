const QUEUE_KEY = 'cd_offline_queue_v1';
const ALERTED_KEY = 'cd_local_alerted_v1';
const SNAPSHOT_PREFIX = 'cd_offline_snapshot_v1_n';

function readJson(key, fallback) {
    try {
        const raw = window.localStorage.getItem(key);
        return raw ? JSON.parse(raw) : fallback;
    } catch {
        return fallback;
    }
}

function writeJson(key, value) {
    try {
        window.localStorage.setItem(key, JSON.stringify(value));
    } catch {
        // Ignore storage quota errors cleanly.
    }
}

function purgeOfflineCache() {
    try {
        const keysToRemove = [];
        for (let i = 0; i < window.localStorage.length; i += 1) {
            const key = window.localStorage.key(i);
            if (key && key.startsWith('cd_offline_')) {
                keysToRemove.push(key);
            }
        }
        keysToRemove.push(ALERTED_KEY);
        keysToRemove.forEach((key) => window.localStorage.removeItem(key));
    } catch {
        // Ignore storage access restrictions.
    }
}

function updateOfflineBanner() {
    const banner = document.getElementById('offline-banner');
    if (!banner) return;
    banner.classList.toggle('hidden', navigator.onLine);
}

async function syncTodaySnapshot(root) {
    const snapshotUrl = root.getAttribute('data-snapshot-url');
    const nucleusId = root.getAttribute('data-nucleus-id');
    if (!snapshotUrl || !nucleusId || !navigator.onLine) return;

    try {
        const response = await fetch(snapshotUrl, {
            headers: { Accept: 'application/json' },
            credentials: 'same-origin',
        });
        if (!response.ok) return;
        const payload = await response.json();
        writeJson(`${SNAPSHOT_PREFIX}${nucleusId}`, payload);
    } catch {
        // Retain previous local snapshot when network fetch fails.
    }
}

async function replayOfflineQueue() {
    if (!navigator.onLine) return;

    const queue = readJson(QUEUE_KEY, []);
    if (!Array.isArray(queue) || queue.length === 0) return;

    const csrfToken = document.querySelector('meta[name="csrf-token"]')?.getAttribute('content') || '';
    const remaining = [];

    for (const item of queue) {
        try {
            const response = await fetch(item.confirm_url, {
                method: 'POST',
                credentials: 'same-origin',
                headers: {
                    'X-CSRF-TOKEN': csrfToken,
                    Accept: 'application/json',
                    'Content-Type': 'application/json',
                },
                body: JSON.stringify({}),
            });

            if (!response.ok && response.status >= 500) {
                remaining.push(item);
            }
        } catch {
            remaining.push(item);
        }
    }

    writeJson(QUEUE_KEY, remaining);
    if (remaining.length === 0) {
        window.location.reload();
    }
}

function checkLocalDoseReminders(root) {
    if (navigator.onLine) return;

    const nucleusId = root.getAttribute('data-nucleus-id');
    if (!nucleusId) return;

    const snapshot = readJson(`${SNAPSHOT_PREFIX}${nucleusId}`, null);
    if (!snapshot || !Array.isArray(snapshot.doses)) return;

    const alerted = readJson(ALERTED_KEY, {});
    const nowMs = Date.now();
    const banner = document.getElementById('offline-reminder-banner');

    snapshot.doses.forEach((dose) => {
        if (dose.status !== 'pending') return;
        const scheduledMs = Date.parse(dose.scheduled_for);
        if (Number.isNaN(scheduledMs) || scheduledMs > nowMs) return;

        const alertKey = `${dose.id}:${dose.scheduled_for}`;
        if (alerted[alertKey]) return;

        alerted[alertKey] = nowMs;
        const text = `Hora da medicação: ${dose.medication_name} (${dose.dose}) às ${dose.time}.`;

        if (banner) {
            banner.textContent = text;
            banner.classList.remove('hidden');
        }

        if ('Notification' in window && Notification.permission === 'granted') {
            new Notification('Hora da medicação', { body: text });
        }
    });

    writeJson(ALERTED_KEY, alerted);
}

export function initOfflineCache() {
    if ('serviceWorker' in navigator) {
        navigator.serviceWorker.register('/sw.js').catch(() => {});
    }

    document.querySelectorAll('[data-logout-form]').forEach((form) => {
        form.addEventListener('submit', purgeOfflineCache);
    });

    updateOfflineBanner();
    window.addEventListener('offline', updateOfflineBanner);
    window.addEventListener('online', () => {
        updateOfflineBanner();
        replayOfflineQueue();
    });

    const homeRoot = document.querySelector('[data-snapshot-url]');
    if (homeRoot) {
        syncTodaySnapshot(homeRoot);
        replayOfflineQueue();

        window.setInterval(() => checkLocalDoseReminders(homeRoot), 30000);
        checkLocalDoseReminders(homeRoot);
    }

    document.querySelectorAll('form[data-offline-confirm]').forEach((form) => {
        form.addEventListener('submit', (event) => {
            if (navigator.onLine) return;

            event.preventDefault();
            const doseId = form.getAttribute('data-dose-id');
            const confirmUrl = form.getAttribute('action');
            if (!confirmUrl) return;

            const queue = readJson(QUEUE_KEY, []);
            if (!queue.some((item) => item.dose_id === doseId)) {
                queue.push({
                    dose_id: doseId,
                    confirm_url: confirmUrl,
                    confirmed_at: new Date().toISOString(),
                });
                writeJson(QUEUE_KEY, queue);
            }

            const btn = form.querySelector('button[type="submit"]');
            if (btn) {
                btn.disabled = true;
                btn.textContent = 'Pendente de sincronização';
            }
        });
    });
}
