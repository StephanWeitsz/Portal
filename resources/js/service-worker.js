import { clientsClaim } from 'workbox-core';
import { cleanupOutdatedCaches, precacheAndRoute } from 'workbox-precaching';
import { registerRoute } from 'workbox-routing';
import { CacheFirst, NetworkFirst, NetworkOnly, StaleWhileRevalidate } from 'workbox-strategies';
import { BackgroundSyncPlugin } from 'workbox-background-sync';
import { CacheableResponsePlugin } from 'workbox-cacheable-response';
import { ExpirationPlugin } from 'workbox-expiration';

self.skipWaiting();
clientsClaim();
cleanupOutdatedCaches();

precacheAndRoute(self.__WB_MANIFEST);

const pageStrategy = new NetworkFirst({
    cacheName: 'vrp-offline-shell',
    networkTimeoutSeconds: 4,
    plugins: [
        new CacheableResponsePlugin({ statuses: [0, 200] }),
        new ExpirationPlugin({ maxEntries: 60, maxAgeSeconds: 7 * 24 * 60 * 60 }),
    ],
});

registerRoute(
    ({ request, url }) => request.mode === 'navigate' && url.origin === self.location.origin,
    async ({ event }) => {
        try {
            return await pageStrategy.handle({ event, request: event.request });
        } catch (error) {
            return caches.match('/offline.html', { ignoreSearch: true });
        }
    },
);

registerRoute(
    ({ request }) => request.destination === 'style' || request.destination === 'script' || request.destination === 'worker',
    new StaleWhileRevalidate({
        cacheName: 'vrp-build-assets',
        plugins: [
            new CacheableResponsePlugin({ statuses: [0, 200] }),
            new ExpirationPlugin({ maxEntries: 80, maxAgeSeconds: 30 * 24 * 60 * 60 }),
        ],
    }),
);

registerRoute(
    ({ request }) => ['image', 'font'].includes(request.destination),
    new CacheFirst({
        cacheName: 'vrp-static-assets',
        plugins: [
            new CacheableResponsePlugin({ statuses: [0, 200] }),
            new ExpirationPlugin({ maxEntries: 120, maxAgeSeconds: 60 * 24 * 60 * 60 }),
        ],
    }),
);

registerRoute(
    ({ url, request }) => request.method === 'GET' && url.origin === self.location.origin,
    new NetworkFirst({
        cacheName: 'vrp-runtime-pages',
        networkTimeoutSeconds: 4,
        plugins: [
            new CacheableResponsePlugin({ statuses: [0, 200] }),
            new ExpirationPlugin({ maxEntries: 80, maxAgeSeconds: 7 * 24 * 60 * 60 }),
        ],
    }),
);

const backgroundSyncPlugin = new BackgroundSyncPlugin('vrp-background-sync', {
    maxRetentionTime: 24 * 60,
});

const syncStrategy = new NetworkOnly({
    plugins: [backgroundSyncPlugin],
});

for (const method of ['POST', 'PUT', 'PATCH', 'DELETE']) {
    registerRoute(
        ({ url, request }) => request.method === method && url.origin === self.location.origin,
        syncStrategy,
        method,
    );
}

self.addEventListener('push', (event) => {
    const fallback = {
        title: 'VRP HOA Portal',
        body: 'You have a new portal notification.',
        url: '/dashboard',
    };

    let data = fallback;

    if (event.data) {
        try {
            data = event.data.json();
        } catch (error) {
            data = { ...fallback, body: event.data.text() };
        }
    }

    const title = data.title || fallback.title;
    const options = {
        body: data.body || fallback.body,
        icon: data.icon || '/images/pwa/icon-192.png',
        badge: data.badge || '/images/pwa/icon-maskable-192.png',
        data: {
            url: data.url || fallback.url,
        },
    };

    event.waitUntil(self.registration.showNotification(title, options));
});

self.addEventListener('notificationclick', (event) => {
    event.notification.close();

    const targetUrl = new URL(event.notification.data?.url || '/dashboard', self.location.origin).href;

    event.waitUntil(
        self.clients.matchAll({ type: 'window', includeUncontrolled: true }).then((clientList) => {
            for (const client of clientList) {
                if (client.url === targetUrl && 'focus' in client) {
                    return client.focus();
                }
            }

            return self.clients.openWindow(targetUrl);
        }),
    );
});
