// importScripts('https://js.pusher.com/beams/service-worker.js');

import {
    precacheAndRoute,
    cleanupOutdatedCaches,
    matchPrecache,
} from 'workbox-precaching';

import { clientsClaim } from 'workbox-core';

// Precache static assets
precacheAndRoute(self.__WB_MANIFEST);

// Clean old Workbox caches
cleanupOutdatedCaches();

// Activate new version
self.skipWaiting();
clientsClaim();

// Offline navigation fallback
self.addEventListener('fetch', (event) => {
    const request = event.request;

    if (request.method !== 'GET') return;

    const url = new URL(request.url);

    if (url.origin !== self.location.origin) return;

    // Do not intercept API requests
    if (
        url.pathname.startsWith('/api/') ||
        url.pathname.startsWith('/sanctum/')
    ) {
        return;
    }

    // Network-first navigation
    if (request.mode === 'navigate') {
        event.respondWith(
            (async () => {
                try {
                    return await fetch(request);
                } catch (error) {
                    const offlinePage = await matchPrecache('/offline.html');

                    return offlinePage || new Response(
                        'اتصال اینترنت برقرار نیست',
                        {
                            status: 503,
                            headers: {
                                'Content-Type': 'text/plain; charset=utf-8',
                            },
                        }
                    );
                }
            })()
        );
    }
});