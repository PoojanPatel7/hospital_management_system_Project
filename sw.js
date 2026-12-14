/* ==========================================================================
   BHOOMA MEDICARE HOSPITAL SYSTEM - SERVICE WORKER
   Version: 1.0.2
   Strategy: Network-First for real-time medical data & PHP views.
   ========================================================================== */

const CACHE_NAME = 'bhooma-hms-v1.0.2';

// Essential precache assets for instant install & offline capability
const PRECACHE_ASSETS = [
  'offline.html',
  'manifest.json',
  'images/Logo.png',
  'images/icons/icon-192x192.png',
  'images/icons/maskable-icon-192x192.png',
  'images/icons/icon-512x512.png',
  'images/icons/maskable-icon-512x512.png',
  'images/icons/apple-touch-icon.png',
  'images/icons/favicon-32x32.png',
  'images/icons/favicon-16x16.png',
  'favicon.ico'
];

// Install Event: Cache essential shell
self.addEventListener('install', (event) => {
  event.waitUntil(
    caches.open(CACHE_NAME).then((cache) => {
      return Promise.allSettled(
        PRECACHE_ASSETS.map((asset) => {
          return cache.add(asset).catch((err) => {
            console.warn('[SW] Failed to precache:', asset, err);
          });
        })
      );
    }).then(() => self.skipWaiting())
  );
});

// Activate Event: Clean up old caches and claim clients immediately
self.addEventListener('activate', (event) => {
  event.waitUntil(
    caches.keys().then((keys) => {
      return Promise.all(
        keys.map((key) => {
          if (key !== CACHE_NAME) {
            return caches.delete(key);
          }
        })
      );
    }).then(() => self.clients.claim())
  );
});

// Fetch Event: Network-First for real-time operations
self.addEventListener('fetch', (event) => {
  const request = event.request;
  const url = new URL(request.url);

  // 1. Only process GET requests; pass POST/PUT/DELETE untouched to server
  if (request.method !== 'GET') {
    return;
  }

  // 2. Ignore non-http protocols (e.g. chrome-extension://)
  if (!url.protocol.startsWith('http')) {
    return;
  }

  // 2b. Never intercept or cache API endpoints - direct live network always
  if (url.pathname.includes('/api/')) {
    return;
  }

  const isNavigation = request.mode === 'navigate';
  const isPhpPage = url.pathname.endsWith('.php');

  // 3. Navigation & PHP Pages -> NETWORK-FIRST ALWAYS
  if (isNavigation || isPhpPage) {
    event.respondWith(
      fetch(request)
        .then((response) => {
          return response;
        })
        .catch(async () => {
          // Fallback to cached offline page
          const cachedOffline = await caches.match('offline.html');
          if (cachedOffline) {
            return cachedOffline;
          }
          return new Response(
            '<!DOCTYPE html><html><head><meta charset="UTF-8"><title>Offline</title></head><body style="font-family:sans-serif;text-align:center;padding:40px;"><h2>Bhooma Medicare Hospital</h2><p>You are currently offline. Please reconnect to the hospital network.</p><button onclick="location.reload()" style="padding:10px 20px;border-radius:8px;background:#0f172a;color:#fff;border:none;">Retry</button></body></html>',
            {
              status: 200,
              headers: { 'Content-Type': 'text/html; charset=utf-8' }
            }
          );
        })
    );
    return;
  }

  // 4. Static icons & manifest -> Cache-First with Network Fallback
  const isStatic = url.pathname.includes('/images/icons/') || 
                   url.pathname.endsWith('manifest.json') || 
                   url.pathname.endsWith('favicon.ico') || 
                   url.pathname.endsWith('offline.html');

  if (isStatic) {
    event.respondWith(
      caches.match(request).then((cached) => {
        return cached || fetch(request).then((networkRes) => {
          if (networkRes && networkRes.status === 200) {
            const clone = networkRes.clone();
            caches.open(CACHE_NAME).then((cache) => cache.put(request, clone));
          }
          return networkRes;
        }).catch(() => cached);
      })
    );
    return;
  }

  // 5. All other assets -> Network-First with Cache Fallback
  event.respondWith(
    fetch(request)
      .then((networkRes) => {
        if (networkRes && networkRes.status === 200 && networkRes.type === 'basic') {
          const clone = networkRes.clone();
          caches.open(CACHE_NAME).then((cache) => cache.put(request, clone));
        }
        return networkRes;
      })
      .catch(() => caches.match(request))
  );
});
