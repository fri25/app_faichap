/*
 * Service worker FaiChap (PWA, section 2.2).
 * - Les fichiers statiques (build Vite, icônes, logo) sont mis en cache.
 * - Les pages restent toujours servies par le réseau (prix et disponibilités à jour) ;
 *   sans connexion, une page hors ligne s'affiche.
 * - Les notifications push (nouvelle commande, nouvelle course…) sont reçues et affichées ici.
 */
const VERSION = 'faichap-v3';
const OFFLINE_URL = '/hors-ligne.html';
const PRECACHE = [OFFLINE_URL, '/icons/icon-192.png', '/images/logo-blanc.png', '/images/entetes/route-nuit.webp'];

self.addEventListener('install', (event) => {
    event.waitUntil(caches.open(VERSION).then((cache) => cache.addAll(PRECACHE)).then(() => self.skipWaiting()));
});

self.addEventListener('activate', (event) => {
    event.waitUntil(
        caches.keys()
            .then((keys) => Promise.all(keys.filter((k) => k !== VERSION).map((k) => caches.delete(k))))
            .then(() => self.clients.claim()),
    );
});

self.addEventListener('fetch', (event) => {
    const { request } = event;
    if (request.method !== 'GET') return;

    const url = new URL(request.url);
    if (url.origin !== self.location.origin) return;

    // Pages : réseau d'abord, page hors ligne en secours.
    if (request.mode === 'navigate') {
        event.respondWith(fetch(request).catch(() => caches.match(OFFLINE_URL)));
        return;
    }

    // Fichiers statiques versionnés : cache d'abord.
    if (url.pathname.startsWith('/build/') || url.pathname.startsWith('/icons/') || url.pathname.startsWith('/images/')) {
        event.respondWith(
            caches.match(request).then((cached) => cached || fetch(request).then((response) => {
                const copy = response.clone();
                caches.open(VERSION).then((cache) => cache.put(request, copy));
                return response;
            })),
        );
    }
});

// Notifications push (Web Push VAPID) : nouvelle commande, nouvelle course, annulation…
self.addEventListener('push', (event) => {
    let payload = {};
    try {
        payload = event.data ? event.data.json() : {};
    } catch (e) {
        payload = { title: 'FaiChap', body: event.data?.text() };
    }

    const { title = 'FaiChap', ...options } = payload;
    event.waitUntil(self.registration.showNotification(title, {
        icon: '/icons/icon-192.png',
        badge: '/icons/icon-192.png',
        ...options,
    }));
});

// Clic sur la notification : ouvre (ou ramène au premier plan) la page concernée.
self.addEventListener('notificationclick', (event) => {
    event.notification.close();
    const target = new URL(event.notification.data?.url || '/', self.location.origin).href;

    event.waitUntil(
        self.clients.matchAll({ type: 'window', includeUncontrolled: true }).then((windows) => {
            const existing = windows.find((w) => w.url === target);
            return existing ? existing.focus() : self.clients.openWindow(target);
        }),
    );
});
