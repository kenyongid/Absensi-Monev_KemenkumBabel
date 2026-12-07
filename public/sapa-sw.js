// Retire service workers already registered by the previous SAPA release.
self.addEventListener('install', event => {
    event.waitUntil(self.skipWaiting());
});

self.addEventListener('activate', event => {
    event.waitUntil(self.registration.unregister());
});
