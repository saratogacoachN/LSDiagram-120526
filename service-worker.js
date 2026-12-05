// Service Worker for the licensed Our Stories Across Generations app.
// Cache cleanup is restricted to this app's own versioned production caches.

const CACHE_NAME = 'OSAG-final-test-v33';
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

// Always check the online Guide.pdf when possible, but keep a complete copy
// in Cache Storage so the guide remains available without an internet connection.
// PDF viewers may request byte ranges; cache the complete 200 response and
// synthesize a 206 response from it when the browser sends a Range header.
async function guideResponse(request) {
  const cache = await caches.open(CACHE_NAME);
  const url = new URL(request.url);
  const cacheKey = new Request(url.href, { method: 'GET' });
  const rangeHeader = request.headers.get('range');

  async function respondWithRange(fullResponse) {
    if (!rangeHeader) return fullResponse;

    const match = /^bytes=(\\d*)-(\\d*)$/i.exec(rangeHeader.trim());
    if (!match) return fullResponse;

    const data = await fullResponse.arrayBuffer();
    const total = data.byteLength;
    let start;
    let end;

    if (match[1] === '') {
      const suffixLength = Number(match[2]);
      if (!Number.isFinite(suffixLength) || suffixLength <= 0) {
        return new Response(null, {
          status: 416,
          headers: { 'Content-Range': `bytes */${total}` }
        });
      }
      start = Math.max(total - suffixLength, 0);
      end = total - 1;
    } else {
      start = Number(match[1]);
      end = match[2] === '' ? total - 1 : Math.min(Number(match[2]), total - 1);
    }

    if (!Number.isFinite(start) || !Number.isFinite(end) ||
        start < 0 || start >= total || end < start) {
      return new Response(null, {
        status: 416,
        headers: { 'Content-Range': `bytes */${total}` }
      });
    }

    const headers = new Headers(fullResponse.headers);
    headers.set('Accept-Ranges', 'bytes');
    headers.set('Content-Range', `bytes ${start}-${end}/${total}`);
    headers.set('Content-Length', String(end - start + 1));
    return new Response(data.slice(start, end + 1), {
      status: 206,
      statusText: 'Partial Content',
      headers
    });
  }

  try {
    // Do not forward the browser's Range header: first retrieve the entire PDF.
    const freshRequest = new Request(url.href, {
      method: 'GET',
      cache: 'no-store',
      credentials: request.credentials,
      redirect: 'follow'
    });
    const networkResponse = await fetch(freshRequest);

    if (networkResponse.ok && networkResponse.status === 200 &&
        networkResponse.type === 'basic') {
      const data = await networkResponse.arrayBuffer();
      const headers = new Headers(networkResponse.headers);
      headers.set('Accept-Ranges', 'bytes');
      headers.set('Content-Length', String(data.byteLength));
      const completeResponse = new Response(data, {
        status: 200,
        statusText: networkResponse.statusText,
        headers
      });
      await cache.put(cacheKey, completeResponse.clone());
      return await respondWithRange(completeResponse);
    }
  } catch (error) {
    console.info('[OSAG SW] Guide update unavailable; using the offline copy.', error);
  }

  const cachedGuide = await cache.match(cacheKey);
  if (cachedGuide) return await respondWithRange(cachedGuide);

  return new Response('The Help Guide is not available. Connect to the internet and try again.', {
    status: 503,
    headers: { 'Content-Type': 'text/plain; charset=utf-8' }
  });
}

self.addEventListener('fetch', (event) => {
  if (event.request.method !== 'GET') return;

  const url = new URL(event.request.url);
  if (url.pathname.includes('/api/')) return;
  if (url.origin !== self.location.origin) return;

  // Do not serve a cached service-worker script. The browser and page
  // must be able to check the current online script for new versions.
  if (url.pathname.endsWith('/service-worker.js')) return;

  // Guide.pdf is network-first: refresh the complete cached PDF whenever
  // online, and fall back to that complete copy when offline.
  if (url.pathname.endsWith('/Guide.pdf') || url.pathname.endsWith('Guide.pdf')) {
    event.respondWith(guideResponse(event.request));
    return;
  }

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
