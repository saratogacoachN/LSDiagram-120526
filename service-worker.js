// Service Worker for the licensed Our Stories Across Generations app.
// Cache cleanup is restricted to this app's own versioned production caches.

const CACHE_NAME = 'OSAG-final-test-v35';
const CACHE_PREFIX = 'OSAG-final-test-';

const ASSETS_TO_CACHE = [
  './working-ecoMap-2.html',
  './trial-license.js',
  './eua.html',
  './voice-recorder.js',
  './teleprompter.js',
  './manifest.json',
  './icons/icon-192.png',
  './icons/icon-512.png',
  './Guide.pdf'
];

async function cacheResponse(cache, request, response) {
  if (response && response.status === 200 && response.type === 'basic') {
    await cache.put(request, response.clone());
  }
  return response;
}

async function networkFirst(request) {
  const cache = await caches.open(CACHE_NAME);
  try {
    const response = await fetch(request);
    return await cacheResponse(cache, request, response);
  } catch (error) {
    const cachedResponse = await cache.match(request);
    if (cachedResponse) return cachedResponse;
    return new Response('Offline — please check your connection.', {
      status: 503,
      headers: { 'Content-Type': 'text/plain' }
    });
  }
}

self.addEventListener('install', (event) => {
  event.waitUntil(
    caches.open(CACHE_NAME).then(async (cache) => {
      console.log('[OSAG SW] Pre-caching app assets');
      await Promise.allSettled(
        ASSETS_TO_CACHE.map(async (url) => {
          try {
            await cache.add(url);
          } catch (error) {
            console.warn('[OSAG SW] Failed to cache', url, error);
          }
        })
      );
      await self.skipWaiting();
    })
  );
});

// Do not delete any other cache. Cache Storage is shared across folders
// on this website, so cleanup here could damage the licensed installation.
self.addEventListener('activate', (event) => {
  event.waitUntil((async () => {
    // Delete only older versioned caches belonging to this licensed app.
    // Do not touch trial-app or unrelated caches on this website.
    const cacheNames = await caches.keys();
    await Promise.all(
      cacheNames
        .filter((name) => name.startsWith(CACHE_PREFIX) && name !== CACHE_NAME)
        .map((name) => caches.delete(name))
    );
    await self.clients.claim();
  })());
});

self.addEventListener('fetch', (event) => {
  if (event.request.method !== 'GET') return;

  const url = new URL(event.request.url);
  if (url.pathname.includes('/api/')) return;
  if (url.origin !== self.location.origin) return;

  // Do not serve a cached service-worker script. The browser and page
  // must be able to check the current online script for new versions.
  if (url.pathname.endsWith('/service-worker.js')) return;

  const isDocumentRequest =
    event.request.mode === 'navigate' ||
    event.request.destination === 'document' ||
    url.pathname.endsWith('.html');
  const isManifestRequest = url.pathname.endsWith('manifest.json');

  if (isDocumentRequest || isManifestRequest) {
    event.respondWith(networkFirst(event.request));
    return;
  }

  event.respondWith((async () => {
    const cache = await caches.open(CACHE_NAME);
    const cachedResponse = await cache.match(event.request);
    if (cachedResponse) return cachedResponse;

    try {
      const networkResponse = await fetch(event.request);
      return await cacheResponse(cache, event.request, networkResponse);
    } catch (error) {
      return new Response('Offline — please check your connection.', {
        status: 503,
        headers: { 'Content-Type': 'text/plain' }
      });
    }
  })());
});
