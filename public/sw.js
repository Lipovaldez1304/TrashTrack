/**
 * sw.js — TrashTrack Service Worker
 *
 * Strategy:
 *  APP_SHELL  cache (versioned) — Cache-first  for static assets (HTML, CSS, JS, icons)
 *  DATA       cache             — Network-first for /api/* with stale fallback
 *  MAP_TILES  cache             — Cache-first  for OpenStreetMap tile images
 *
 * Install → cache app shell
 * Activate → delete outdated caches
 * Fetch → route to correct strategy
 * Push → show notification
 * NotificationClick → focus / open app
 */

const APP_VERSION   = 'v1.0.0';
const SHELL_CACHE   = `trashtrack-shell-${APP_VERSION}`;
const DATA_CACHE    = 'trashtrack-data';
const TILES_CACHE   = 'trashtrack-tiles';

// ── App shell assets to pre-cache on install ──────────────────────────────────
const APP_SHELL_URLS = [
  '/',
  '/map',
  '/schedule',
  '/login',
  '/js/map-resident.js',
  '/js/geolocation.js',
  '/js/realtime.js',
  '/js/map-driver.js',
  '/js/map-admin.js',
  '/manifest.json',
  // CDN assets — pre-cached so the app works fully offline
  'https://cdnjs.cloudflare.com/ajax/libs/bootstrap/5.3.3/css/bootstrap.min.css',
  'https://cdnjs.cloudflare.com/ajax/libs/bootstrap-icons/1.11.3/font/bootstrap-icons.min.css',
  'https://cdnjs.cloudflare.com/ajax/libs/leaflet/1.9.4/leaflet.min.css',
  'https://cdnjs.cloudflare.com/ajax/libs/bootstrap/5.3.3/js/bootstrap.bundle.min.js',
  'https://cdnjs.cloudflare.com/ajax/libs/leaflet/1.9.4/leaflet.min.js',
];

// ── OFFLINE FALLBACK PAGE ─────────────────────────────────────────────────────
const OFFLINE_HTML = `<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8"/>
  <meta name="viewport" content="width=device-width,initial-scale=1"/>
  <meta name="theme-color" content="#16a34a"/>
  <title>TrashTrack — Offline</title>
  <style>
    body{margin:0;font-family:system-ui,sans-serif;background:#f8fafc;
         display:flex;align-items:center;justify-content:center;min-height:100vh;text-align:center}
    .card{background:#fff;border-radius:16px;padding:40px 32px;
          box-shadow:0 4px 24px rgba(0,0,0,.1);max-width:360px}
    h1{font-size:3rem;margin:0 0 8px}
    h2{color:#16a34a;font-size:1.4rem;margin:0 0 12px}
    p{color:#6b7280;font-size:.95rem;line-height:1.5}
    button{margin-top:20px;background:#16a34a;color:#fff;border:none;
           padding:10px 28px;border-radius:8px;font-size:1rem;cursor:pointer}
    button:hover{background:#15803d}
  </style>
</head>
<body>
  <div class="card">
    <h1>🚛</h1>
    <h2>You're offline</h2>
    <p>TrashTrack can't reach the server right now.<br>
       The last known map is still available.</p>
    <button onclick="location.href='/'">Go to Map</button>
  </div>
</body>
</html>`;

// ── INSTALL: pre-cache app shell ──────────────────────────────────────────────
self.addEventListener('install', event => {
  event.waitUntil(
    caches.open(SHELL_CACHE).then(async cache => {
      // Add each URL individually so one failure doesn't abort the whole install
      await Promise.allSettled(
        APP_SHELL_URLS.map(url => cache.add(url).catch(e => {
          console.warn('[SW] Failed to cache:', url, e.message);
        }))
      );
      // Cache the offline fallback page
      await cache.put('/_offline', new Response(OFFLINE_HTML, {
        headers: { 'Content-Type': 'text/html' },
      }));
    })
  );
  self.skipWaiting(); // activate immediately — don't wait for old tabs to close
});

// ── ACTIVATE: delete stale caches ────────────────────────────────────────────
self.addEventListener('activate', event => {
  const keepCaches = [SHELL_CACHE, DATA_CACHE, TILES_CACHE];
  event.waitUntil(
    caches.keys().then(keys =>
      Promise.all(
        keys
          .filter(k => !keepCaches.includes(k))
          .map(k => {
            console.log('[SW] Deleting old cache:', k);
            return caches.delete(k);
          })
      )
    ).then(() => self.clients.claim()) // take control of all open tabs
  );
});

// ── FETCH: route requests to the right strategy ───────────────────────────────
self.addEventListener('fetch', event => {
  const { request } = event;
  const url = new URL(request.url);

  // ── 1. OSM map tiles → Cache-first (tiles rarely change) ─────────────────
  if (url.hostname.endsWith('tile.openstreetmap.org')) {
    event.respondWith(cacheFirst(request, TILES_CACHE));
    return;
  }

  // ── 2. API calls → Network-first with stale fallback ─────────────────────
  if (url.pathname.startsWith('/api/')) {
    event.respondWith(networkFirst(request, DATA_CACHE));
    return;
  }

  // ── 3. CDN assets → Cache-first ──────────────────────────────────────────
  if (url.hostname.includes('cdnjs.cloudflare.com')) {
    event.respondWith(cacheFirst(request, SHELL_CACHE));
    return;
  }

  // ── 4. App shell (GET only) → Cache-first with network fallback ──────────
  if (request.method === 'GET') {
    event.respondWith(shellWithOfflineFallback(request));
  }
});

// ── Strategy helpers ──────────────────────────────────────────────────────────

async function cacheFirst(request, cacheName) {
  const cached = await caches.match(request);
  if (cached) return cached;
  try {
    const fresh = await fetch(request);
    if (fresh.ok) {
      const cache = await caches.open(cacheName);
      cache.put(request, fresh.clone());
    }
    return fresh;
  } catch {
    return new Response('Offline', { status: 503 });
  }
}

async function networkFirst(request, cacheName) {
  try {
    const fresh = await fetch(request);
    if (fresh.ok) {
      const cache = await caches.open(cacheName);
      cache.put(request, fresh.clone());
    }
    return fresh;
  } catch {
    const cached = await caches.match(request);
    return cached || new Response(
      JSON.stringify({ success: false, message: 'Offline' }),
      { headers: { 'Content-Type': 'application/json' }, status: 503 }
    );
  }
}

async function shellWithOfflineFallback(request) {
  try {
    const fresh = await fetch(request);
    if (fresh.ok) {
      const cache = await caches.open(SHELL_CACHE);
      cache.put(request, fresh.clone());
    }
    return fresh;
  } catch {
    const cached = await caches.match(request);
    return cached || caches.match('/_offline');
  }
}

// ── PUSH NOTIFICATIONS ────────────────────────────────────────────────────────
self.addEventListener('push', event => {
  let data = { title: '🚛 TrashTrack', body: 'Garbage truck update' };
  try {
    data = event.data?.json() ?? data;
  } catch (_) {
    data.body = event.data?.text() ?? data.body;
  }

  event.waitUntil(
    self.registration.showNotification(data.title || '🚛 TrashTrack', {
      body:    data.body   || 'The garbage truck is on its way!',
      icon:    '/images/icons/icon-192.png',
      badge:   '/images/icons/icon-192.png',
      tag:     'trashtrack-truck',       // replaces previous notification (no spam)
      renotify: true,
      vibrate: [200, 100, 200],
      data:    { url: data.url || '/' },
    })
  );
});

// ── NOTIFICATION CLICK: open/focus the app ────────────────────────────────────
self.addEventListener('notificationclick', event => {
  event.notification.close();
  const target = event.notification.data?.url || '/';

  event.waitUntil(
    clients.matchAll({ type: 'window', includeUncontrolled: true }).then(clientList => {
      // If app is already open in a tab, focus it
      for (const client of clientList) {
        if (client.url.includes(self.location.origin) && 'focus' in client) {
          client.navigate(target);
          return client.focus();
        }
      }
      // Otherwise open a new window
      if (clients.openWindow) return clients.openWindow(target);
    })
  );
});
