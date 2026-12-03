/* Service worker: guarda o site e a app no dispositivo para abrirem rápido e funcionarem sem internet. */
const CACHE = 'chapa-quente-v8';
const FILES = ['./', './index.html', './app/', './app/index.html', './manifest.webmanifest',
  './icons/icon-192.png', './icons/icon-512.png', './icons/apple-touch-icon.png', './icons/favicon-32.png', './icons/icon-96.png'];

self.addEventListener('install', e => {
  e.waitUntil(caches.open(CACHE).then(c => c.addAll(FILES)).then(() => self.skipWaiting()));
});

self.addEventListener('activate', e => {
  e.waitUntil(caches.keys().then(keys => Promise.all(keys.filter(k => k !== CACHE).map(k => caches.delete(k)))).then(() => self.clients.claim()));
});

self.addEventListener('fetch', e => {
  const req = e.request;
  if (req.method !== 'GET') return;
  // the API is never stored: orders and sessions must always come fresh from the server
  if (new URL(req.url).pathname.includes('/api/')) return;
  // páginas: tenta a rede primeiro (para receber atualizações), senão usa a cópia guardada
  if (req.mode === 'navigate') {
    const page = new URL(req.url).pathname.includes('/app/') ? './app/index.html' : './index.html';
    e.respondWith(fetch(req).then(r => { if (r.ok) { const c = r.clone(); caches.open(CACHE).then(x => x.put(page, c)); } return r; })
      .catch(() => caches.match(page)));
    return;
  }
  // resto (ícones, tipos de letra): usa a cópia guardada e vai buscar à rede se não houver
  e.respondWith(caches.match(req).then(hit => hit || fetch(req).then(r => {
    if (r.ok || r.type === 'opaque') { const c = r.clone(); caches.open(CACHE).then(x => x.put(req, c)); }
    return r;
  })));
});
