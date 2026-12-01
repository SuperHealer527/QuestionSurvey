const CACHE = 'question-survey-v2';
const ASSETS = ['/assets/css/styles.css', '/assets/js/survey.js', '/manifest.webmanifest'];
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
