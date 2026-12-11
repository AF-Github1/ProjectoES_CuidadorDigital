const SHELL_CACHE = 'cd-shell-v2';
const SHELL_ASSETS = [
    '/manifest.webmanifest',
    '/images/icon.svg',
];

const OFFLINE_HTML = `<!DOCTYPE html>
<html lang="pt">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Sem ligação — Cuidador Digital</title>
    <style>
        body { font-family: Inter, system-ui, sans-serif; background: #F8FAFB; color: #0F172A; display: flex; align-items: center; justify-content: center; min-height: 100vh; margin: 0; padding: 1.5rem; }
        .box { max-width: 26rem; background: #FFFFFF; border: 1px solid #E2E8F0; border-radius: 1rem; padding: 1.5rem; text-align: center; }
        h1 { font-size: 1.125rem; margin: 0 0 0.5rem; }
        p { font-size: 0.875rem; color: #64748B; margin: 0 0 1rem; line-height: 1.5; }
        button { background: #0F766E; color: #FFFFFF; border: 0; border-radius: 0.75rem; padding: 0.625rem 1rem; font-weight: 600; cursor: pointer; }
    </style>
</head>
<body>
    <div class="box">
        <h1>Sem ligação à internet</h1>
        <p>Não foi possível contactar o servidor do Cuidador Digital. Verifique a sua ligação e tente novamente.</p>
        <button type="button" onclick="window.location.reload()">Tentar novamente</button>
    </div>
</body>
</html>`;

self.addEventListener('install', (event) => {
    event.waitUntil(
        caches.open(SHELL_CACHE).then((cache) => cache.addAll(SHELL_ASSETS)).then(() => self.skipWaiting())
    );
});

self.addEventListener('activate', (event) => {
    event.waitUntil(
        caches.keys()
            .then((keys) => Promise.all(keys.filter((key) => key !== SHELL_CACHE).map((key) => caches.delete(key))))
            .then(() => self.clients.claim())
    );
});

self.addEventListener('fetch', (event) => { // fetch utilizado a nivel de filtrar pedidos externos
    const { request } = event;

    // Never intercept mutations or non-GET requests.
    if (request.method !== 'GET') {
        return;
    }

    const url = new URL(request.url);
    if (url.origin !== self.location.origin) {
        return;
    }

    // Cache-first ONLY for fingerprinted Vite build assets and public static icons.
    if (url.pathname.startsWith('/build/') || url.pathname === '/manifest.webmanifest' || url.pathname.startsWith('/images/')) {
        event.respondWith(
            caches.match(request).then((cached) => {
                if (cached) return cached;
                return fetch(request).then((response) => { // fetch para verificaçao se cópia já existe do recurso
                    if (response && response.ok && !response.redirected) {
                        const clone = response.clone();
                        caches.open(SHELL_CACHE).then((cache) => cache.put(request, clone));
                    }
                    return response;
                });
            })
        );
        return;
    }

    // Never cache authenticated HTML pages (protects medical PII and CSRF tokens).
    if (request.mode === 'navigate') {
        event.respondWith(
            fetch(request).catch(() => new Response(OFFLINE_HTML, { // fetch de página
                status: 503,
                headers: { 'Content-Type': 'text/html; charset=utf-8' },
            }))
        );
    }
});
