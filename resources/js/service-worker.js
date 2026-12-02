/**
 * The storefront's service worker (installable app, owner, 2026-12-02), served at /sw.js by ServiceWorkerController,
 * which writes VERSION, OFFLINE_URL and PRECACHE_URLS above this file. The app keeps working without a connection
 * (owner, 2026-12-02): the pages and photos a shopper has seen open again offline.
 *
 * - Pages (full loads and wire:navigate) come from the network first and are kept for offline use, except the
 *   shopper's own ones (cart, checkout, account, sign-in, order tracking, payment), which are never stored. Offline, a
 *   kept page shows, else the offline page. Signing out empties the kept pages, which carry the account's header.
 * - Static files (the build, Livewire's and TallStackUI's scripts) come from the cache first: their addresses change
 *   with their contents.
 * - Images (photos from the CDN, icons) come from the cache first, the latest 200.
 * - Everything else (Livewire's updates, POSTs, the admin) is left to the browser.
 */
const STATIC_CACHE = 'hutana-static';
const PAGE_CACHE = 'hutana-pages';
const IMAGE_CACHE = 'hutana-images';
const CACHES = [STATIC_CACHE, PAGE_CACHE, IMAGE_CACHE];
const LIMITS = { [STATIC_CACHE]: 150, [PAGE_CACHE]: 60, [IMAGE_CACHE]: 200 };

const BYPASS = ['/admin', '/horizon', '/telescope', '/sw.js', '/up'];
const PRIVATE_PAGES = ['/cart', '/checkout', '/account', '/login', '/logout', '/track', '/pay', '/payment', '/search/open', '/pharmacist', '/dev'];
const STATIC_FILE = /^\/(build|tallstackui)\/|^\/livewire-[^/]+\/[^/]+\.(js|css)$/;

const startsWithAny = (pathname, prefixes) => prefixes.some((prefix) => pathname === prefix || pathname.startsWith(`${prefix}/`));

/** Drops the oldest entries past the cache's limit (entries keep the order they were stored in). */
const trim = async (name) => {
    const cache = await caches.open(name);
    const keys = await cache.keys();

    await Promise.all(keys.slice(0, Math.max(0, keys.length - LIMITS[name])).map((key) => cache.delete(key)));
};

const store = async (name, request, response) => {
    const cache = await caches.open(name);
    await cache.put(request, response);
    await trim(name);
};

self.addEventListener('install', (event) => {
    event.waitUntil(
        (async () => {
            const cache = await caches.open(STATIC_CACHE);

            // The offline page must be stored; a missing build file (a dev server running) only stays out.
            await cache.add(new Request(OFFLINE_URL, { cache: 'reload' }));
            await Promise.allSettled(PRECACHE_URLS.map((url) => cache.add(url)));
            await self.skipWaiting();
        })(),
    );
});

self.addEventListener('activate', (event) => {
    event.waitUntil(
        (async () => {
            const names = await caches.keys();

            await Promise.all(names.filter((name) => name.startsWith('hutana-') && ! CACHES.includes(name)).map((name) => caches.delete(name)));
            await trim(STATIC_CACHE);

            await self.clients.claim();
        })(),
    );
});

/** Network first; a kept copy, then the offline page, without a connection. Only public pages are kept. */
const page = async (event, url) => {
    const { request } = event;
    const cacheable = ! startsWithAny(url.pathname, PRIVATE_PAGES);
    // wire:navigate asks with fetch(); keep its page under the plain address, as a full load would.
    const key = new Request(url.href);

    try {
        // No navigation preload: Firefox then shows its own error page offline instead of asking the worker.
        const response = await fetch(request);

        if (cacheable && response.ok && response.type === 'basic' && ! response.redirected) {
            event.waitUntil(store(PAGE_CACHE, key, response.clone()));
        }

        return response;
    } catch {
        return (cacheable && (await caches.match(key, { cacheName: PAGE_CACHE }))) || (await caches.match(OFFLINE_URL)) || Response.error();
    }
};

/** Cache first; what comes from the network is kept for next time. */
const cacheFirst = async (event, name) => {
    const { request } = event;
    const cached = await caches.match(request, { cacheName: name });

    if (cached) {
        return cached;
    }

    const response = await fetch(request);

    // Photos from the CDN come back opaque (no CORS): kept too, as they cannot be checked.
    if (response.ok || response.type === 'opaque') {
        event.waitUntil(store(name, request, response.clone()));
    }

    return response;
};

self.addEventListener('fetch', (event) => {
    const { request } = event;
    const url = new URL(request.url);
    const sameOrigin = url.origin === self.location.origin;

    if (request.method === 'POST' && sameOrigin && url.pathname === '/logout') {
        event.waitUntil(caches.delete(PAGE_CACHE));

        return;
    }

    if (request.method !== 'GET' || (sameOrigin && startsWithAny(url.pathname, BYPASS))) {
        return;
    }

    if (request.destination === 'image' && url.protocol.startsWith('http')) {
        event.respondWith(cacheFirst(event, IMAGE_CACHE));
    } else if (! sameOrigin) {
        // Other hosts (reCAPTCHA, the payment gateway) are left to the browser.
    } else if (request.mode === 'navigate' || request.headers.get('X-Livewire-Navigate')) {
        event.respondWith(page(event, url));
    } else if (STATIC_FILE.test(url.pathname)) {
        event.respondWith(cacheFirst(event, STATIC_CACHE));
    }
});
