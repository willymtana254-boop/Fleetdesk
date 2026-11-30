/* FleetDesk driver page: keeps the trip page available offline.
   The page is self-contained (inline CSS/JS), so caching the HTML is enough. */
const CACHE = 'fleetdesk-driver-v1';

self.addEventListener('install', () => self.skipWaiting());
self.addEventListener('activate', (event) => event.waitUntil(self.clients.claim()));

self.addEventListener('fetch', (event) => {
    const req = event.request;
    const url = new URL(req.url);
    if (req.method !== 'GET' || !url.pathname.startsWith('/d/')) return;

    // Network first (fresh status when online), cached copy when offline.
    event.respondWith(
        fetch(req)
            .then((res) => {
                if (res.ok) {
                    const copy = res.clone();
                    caches.open(CACHE).then((c) => c.put(req, copy));
                }
                return res;
            })
            .catch(() => caches.match(req)),
    );
});
