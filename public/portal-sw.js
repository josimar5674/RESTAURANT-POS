const OFFLINE_CACHE = 'tres-puntos-offline-v1';

self.addEventListener('install', event => {
    event.waitUntil(caches.open(OFFLINE_CACHE).then(cache => cache.add('/portal-offline.html')));
});

self.addEventListener('activate', event => {
    event.waitUntil(self.clients.claim());
});

// Never cache authenticated pages, forms, API responses or payment data.
self.addEventListener('fetch', event => {
    if (event.request.mode !== 'navigate' || event.request.method !== 'GET') return;
    event.respondWith(fetch(event.request).catch(async () =>
        (await caches.match('/portal-offline.html')) || Response.error()
    ));
});
