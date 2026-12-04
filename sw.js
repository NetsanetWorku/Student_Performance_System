'use strict';

const CACHE_NAME = 'student-performance-static-v1';
const STATIC_ASSETS = [
    'assets/css/style.css',
    'assets/images/app-icon.svg',
    'assets/images/app-icon-192.png',
    'assets/images/app-icon-512.png',
    'manifest.json'
];

self.addEventListener('install', (event) => {
    event.waitUntil(
        caches.open(CACHE_NAME).then((cache) => cache.addAll(STATIC_ASSETS))
    );
    self.skipWaiting();
});

self.addEventListener('activate', (event) => {
    event.waitUntil(
        caches.keys().then((keys) => Promise.all(
            keys.filter((key) => key !== CACHE_NAME).map((key) => caches.delete(key))
        ))
    );
    self.clients.claim();
});

self.addEventListener('fetch', (event) => {
    const request = event.request;
    if (request.method !== 'GET') return;

    const url = new URL(request.url);
    if (url.origin !== self.location.origin) return;

    // Never cache PHP pages or authenticated academic data.
    if (url.pathname.endsWith('.php') || request.mode === 'navigate') return;

    event.respondWith(
        caches.match(request).then((cached) => cached || fetch(request))
    );
});
