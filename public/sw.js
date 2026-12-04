const CACHE = 'question-survey-v4';
const ASSETS = ['/assets/css/styles.css', '/assets/js/survey.js', '/manifest.webmanifest'];
self.addEventListener('message', event => {
  if (event.data?.type !== 'prepare-offline') return;

  const preparation = (async () => {
    const cache = await caches.open(CACHE);
    const urls = [...new Set(event.data.urls || [])].filter(value => {
      try {
        return new URL(value, self.location.origin).origin === self.location.origin;
      } catch {
        return false;
      }
    });

    await Promise.all(urls.map(async value => {
      const request = new Request(new URL(value, self.location.origin), { credentials: 'same-origin' });
      try {
        const response = await fetch(request);
        if (!response.ok) throw new Error(`Unable to cache ${request.url}`);
        await cache.put(request, response);
      } catch (error) {
        if (!await cache.match(request)) throw error;
      }
    }));

    event.ports[0]?.postMessage({ ok: true });
  })().catch(() => event.ports[0]?.postMessage({ ok: false }));

  event.waitUntil(preparation);
});
self.addEventListener('install', event => event.waitUntil(caches.open(CACHE).then(cache => cache.addAll(ASSETS)).then(() => self.skipWaiting())));
self.addEventListener('activate', event => event.waitUntil(caches.keys().then(keys => Promise.all(keys.filter(key => key !== CACHE).map(key => caches.delete(key)))).then(() => self.clients.claim())));
self.addEventListener('fetch', event => {
  if (event.request.method !== 'GET') return;
  event.respondWith(fetch(event.request).then(response => {
    const copy = response.clone();
    caches.open(CACHE).then(cache => cache.put(event.request, copy));
    return response;
  }).catch(async () => {
    const cached = await caches.match(event.request);
    if (cached) return cached;
    if (event.request.mode === 'navigate') {
      return new Response('<!doctype html><html lang="ja"><meta charset="utf-8"><meta name="viewport" content="width=device-width"><title>オフライン</title><p>この画面はまだ端末に保存されていません。通信を確認して、もう一度お試しください。</p>', { headers: { 'Content-Type': 'text/html; charset=UTF-8' } });
    }
    return new Response('', { status: 503, statusText: 'Offline' });
  }));
});
self.addEventListener('sync', event => { if (event.tag === 'survey-sync') event.waitUntil(self.clients.matchAll().then(clients => clients.forEach(client => client.postMessage({type:'flush-surveys'})))); });
