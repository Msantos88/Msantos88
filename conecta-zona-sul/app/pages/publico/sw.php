<?php
// Service worker: guarda os arquivos visuais e a carteirinha para abrir mesmo com internet fraca.
header('Content-Type: application/javascript; charset=utf-8');
header('Cache-Control: no-cache');
$b = json_encode(base_path());
$v = json_encode('czs-' . substr((string)filemtime(ROOT . '/assets/css/app.css'), -6) . '-' . substr((string)filemtime(ROOT . '/assets/js/app.js'), -6));
echo <<<JS
const BASE = $b, CACHE = $v;
const STATIC = [BASE + '/assets/css/app.css', BASE + '/assets/js/app.js', BASE + '/assets/js/vendor/qrcode.js', BASE + '/assets/icons/icon.svg', BASE + '/assets/icons/icon-192.png'];
self.addEventListener('install', e => { e.waitUntil(caches.open(CACHE).then(c => c.addAll(STATIC)).then(() => self.skipWaiting())); });
self.addEventListener('activate', e => { e.waitUntil(caches.keys().then(ks => Promise.all(ks.filter(k => k !== CACHE).map(k => caches.delete(k)))).then(() => self.clients.claim())); });
self.addEventListener('fetch', e => {
  const r = e.request;
  if (r.method !== 'GET') return;
  const u = new URL(r.url);
  if (u.origin !== location.origin) return;
  if (u.pathname.startsWith(BASE + '/assets/')) {
    e.respondWith(caches.match(r, { ignoreSearch: true }).then(hit => hit || fetch(r)));
    return;
  }
  if (r.mode === 'navigate' && u.pathname === BASE + '/carteirinha') {
    e.respondWith(fetch(r).then(res => { if (res.ok && !res.redirected) { const cp = res.clone(); caches.open(CACHE).then(c => c.put(r, cp)); } return res; })
      .catch(() => caches.match(r)));
  }
});
JS;
