const CACHE_NAME = 'appixen-shell-v1';
const SHELL = [
  '/',
  '/css/app.css',
  '/js/alpine.min.js',
  '/manifest.webmanifest'
];

self.addEventListener('install', (event) => {
  event.waitUntil(caches.open(CACHE_NAME).then((cache) => cache.addAll(SHELL)).then(() => self.skipWaiting()));
});

self.addEventListener('activate', (event) => {
  event.waitUntil(
    caches.keys().then((keys) => Promise.all(keys.filter((k) => k !== CACHE_NAME).map((k) => caches.delete(k)))).then(() => self.clients.claim())
  );
});

self.addEventListener('fetch', (event) => {
  const req = event.request;
  if (req.method !== 'GET') return;
  const url = new URL(req.url);
  if (url.origin !== self.location.origin) return;
  // Network-first for app pages, cache-first for static assets.
  const isAsset = /\.(css|js|png|jpg|jpeg|webp|svg|ico|woff2?)$/.test(url.pathname);
  if (isAsset) {
    event.respondWith(caches.match(req).then((cached) => cached || fetch(req).then((res) => {
      const copy = res.clone();
      caches.open(CACHE_NAME).then((c) => c.put(req, copy));
      return res;
    })));
    return;
  }
  event.respondWith(fetch(req).catch(() => caches.match(req).then((r) => r || caches.match('/'))));
});
