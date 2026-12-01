const CACHE = 'question-survey-v1';
const ASSETS = ['/assets/css/styles.css', '/assets/js/survey.js', '/manifest.webmanifest'];
self.addEventListener('install', event => event.waitUntil(caches.open(CACHE).then(cache => cache.addAll(ASSETS)).then(() => self.skipWaiting())));
self.addEventListener('activate', event => event.waitUntil(caches.keys().then(keys => Promise.all(keys.filter(key => key !== CACHE).map(key => caches.delete(key)))).then(() => self.clients.claim())));
self.addEventListener('fetch', event => {
  if (event.request.method !== 'GET') return;
  event.respondWith(fetch(event.request).then(response => { const copy = response.clone(); caches.open(CACHE).then(cache => cache.put(event.request, copy)); return response; }).catch(() => caches.match(event.request).then(hit => hit || caches.match('/assets/css/styles.css'))));
});
self.addEventListener('sync', event => { if (event.tag === 'survey-sync') event.waitUntil(self.clients.matchAll().then(clients => clients.forEach(client => client.postMessage({type:'flush-surveys'})))); });
