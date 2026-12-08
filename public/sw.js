const CACHE_NAME = 'etugon-pwa-v2';

const PRECACHE_ASSETS = [
    '/manifest.webmanifest',
    '/offline.html',
    '/images/etugon-icon-no-bg.png',
    '/images/etugon-icon-192.png',
    '/images/etugon-icon-512.png',
];

self.addEventListener('install', (event) => {
    event.waitUntil(
        caches.open(CACHE_NAME).then((cache) => cache.addAll(PRECACHE_ASSETS))
    );
    self.skipWaiting();
});

self.addEventListener('activate', (event) => {
    event.waitUntil(
        caches.keys().then((keys) =>
            Promise.all(
                keys
                    .filter((key) => key !== CACHE_NAME)
                    .map((key) => caches.delete(key))
            )
        )
    );
    self.clients.claim();
});

self.addEventListener('fetch', (event) => {
    if (event.request.method !== 'GET') {
        return;
    }

    const url = new URL(event.request.url);
    if (url.origin !== self.location.origin) {
        return;
    }

    const acceptHeader = event.request.headers.get('Accept') || '';
    const isHtmlNavigation =
        event.request.mode === 'navigate' || acceptHeader.includes('text/html');

    // Network-first for HTML pages so Laravel dashboards, CSRF tokens, and auth redirects are never served stale.
    if (isHtmlNavigation) {
        event.respondWith(
            fetch(event.request).catch(async () => {
                const offlineFallback = await caches.match('/offline.html');

                return (
                    offlineFallback ||
                    new Response(
                        'You are offline — if you are submitting a concern, return to your saved Resident Draft or reconnect to submit.',
                        {
                            status: 503,
                            headers: { 'Content-Type': 'text/plain; charset=utf-8' },
                        }
                    )
                );
            })
        );

        return;
    }

    // Serve precached core static assets when offline while keeping them fresh in the background.
    if (PRECACHE_ASSETS.includes(url.pathname)) {
        event.respondWith(
            caches.match(event.request).then((cached) => {
                const networkUpdate = fetch(event.request)
                    .then((response) => {
                        if (response && response.ok) {
                            const copy = response.clone();
                            caches.open(CACHE_NAME).then((cache) => cache.put(event.request, copy));
                        }

                        return response;
                    })
                    .catch(() => cached);

                return cached || networkUpdate;
            })
        );
    }
});
