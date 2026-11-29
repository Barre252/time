/*
 * HourTrack service worker: lets the home-screen app open without a network.
 *
 * - App shell (CSS, JS, icons, offline page) is cached on install.
 * - Static files: served from the cache, refreshed in the background.
 * - Pages: network first. Each page that loads is saved, so the last copy of
 *   every page you viewed opens offline. A page never viewed shows offline.html.
 * - Saved pages are cleared on log out, and nothing but GET pages and static
 *   files is ever stored. Forms (POST) always go to the network.
 *
 * Bump VERSION to drop old caches after changing this file or offline.html.
 */
const VERSION = 'v1';
const SHELL = `hourtrack-shell-${VERSION}`;
const PAGES = `hourtrack-pages-${VERSION}`;
const MAX_PAGES = 40;

const SHELL_URLS = [
    '/offline.html',
    '/css/app.css',
    '/js/app.js',
    '/js/alpine-3.14.9.min.js',
    '/manifest.webmanifest',
    '/icons/icon.svg',
    '/icons/icon-192.png',
    '/icons/apple-touch-icon.png',
];

const STATIC = /^\/(css|js|icons)\/|^\/(favicon\.ico|manifest\.webmanifest)$/;

self.addEventListener('install', (event) => {
    event.waitUntil(
        caches.open(SHELL)
            .then((cache) => cache.addAll(SHELL_URLS.map((url) => new Request(url, { cache: 'reload' }))))
            .then(() => self.skipWaiting())
    );
});

self.addEventListener('activate', (event) => {
    event.waitUntil(
        caches.keys()
            .then((keys) => Promise.all(keys
                .filter((key) => key.startsWith('hourtrack-') && key !== SHELL && key !== PAGES)
                .map((key) => caches.delete(key))))
            .then(() => self.clients.claim())
    );
});

self.addEventListener('message', (event) => {
    if (event.data === 'clear-pages') {
        event.waitUntil(caches.delete(PAGES));
    }
});

self.addEventListener('fetch', (event) => {
    const request = event.request;
    const url = new URL(request.url);
    if (url.origin !== self.location.origin) return;

    if (request.method !== 'GET') {
        // Logging out: forget saved pages so nobody can read them offline.
        if (request.method === 'POST' && url.pathname === '/logout') {
            event.waitUntil(caches.delete(PAGES));
        }
        return;
    }

    if (request.mode === 'navigate') {
        event.respondWith(page(request, event));
    } else if (STATIC.test(url.pathname)) {
        event.respondWith(staticFile(request, event));
    }
});

async function page(request, event) {
    try {
        const response = await fetch(request);
        if (cacheablePage(request, response)) {
            const copy = response.clone();
            event.waitUntil(savePage(request, copy));
        }
        return response;
    } catch (err) {
        const cached = await caches.match(request, { cacheName: PAGES });
        if (cached) return cached;
        // The app's start page is "/", which is the Day page.
        return (await caches.match('/offline.html', { cacheName: SHELL })) || Response.error();
    }
}

function cacheablePage(request, response) {
    if (!response.ok || response.redirected || response.type !== 'basic') return false;
    if (!(response.headers.get('Content-Type') || '').includes('text/html')) return false;
    const path = new URL(request.url).pathname;
    // Sign-in pages carry a one-time form token; never keep them.
    return path !== '/login' && path !== '/register';
}

async function savePage(request, response) {
    const cache = await caches.open(PAGES);
    await cache.delete(request);
    await cache.put(request, response);
    const keys = await cache.keys();
    // Cache keys come back oldest first; trim the oldest.
    for (let i = 0; i < keys.length - MAX_PAGES; i++) {
        await cache.delete(keys[i]);
    }
}

async function staticFile(request, event) {
    const cache = await caches.open(SHELL);
    // CSS/JS URLs carry ?v=<mtime>; an exact match is current, a match
    // without the query is an older copy that still beats nothing offline.
    const exact = await cache.match(request);
    const network = () => fetch(request)
        .then(async (response) => {
            if (response.ok && response.type === 'basic') {
                const url = new URL(request.url);
                // Keep one copy per file: drop older ?v= versions.
                for (const old of await cache.keys()) {
                    const oldUrl = new URL(old.url);
                    if (oldUrl.pathname === url.pathname && oldUrl.search !== url.search) await cache.delete(old);
                }
                await cache.put(request, response.clone());
            }
            return response;
        });

    if (exact) {
        // Versioned URLs never change; refresh only unversioned ones (icons, manifest).
        if (!new URL(request.url).search) event.waitUntil(network().catch(() => {}));
        return exact;
    }

    try {
        return await network();
    } catch (err) {
        return (await cache.match(request, { ignoreSearch: true })) || Response.error();
    }
}
