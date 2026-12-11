/* 11/12: Guía de Santa Rita funcionando como app (modo offline).
   - Páginas: tenta a internet primeiro (até 4 s); sem sinal, mostra a última versão guardada (ou a capa).
   - CSS/JS da capa (gsr-<carimbo>): guardados de vez, o nome muda quando o conteúdo muda.
   - Fotos e logos: mostra a guardada na hora e atualiza por trás.
   - Dados (lista de negócios, horários): internet primeiro (até 5 s), senão o último guardado.
   Nada da área da equipe, do painel nem das contagens passa por aqui.
   Endereço: guiadesantarita.com/sw.js (regra no .htaccess) e /revision/sw.js na prévia. */
var V = '20261211b';
var PG = 'gsr-pg-' + V, AS = 'gsr-as-' + V, IM = 'gsr-im-' + V, DT = 'gsr-dt-' + V;
var BASE = self.registration.scope; // https://guiadesantarita.com/ ou .../revision/

self.addEventListener('install', function (e) {
  e.waitUntil(caches.open(PG).then(function (c) { return c.add(new Request(BASE, { cache: 'reload' })); }).catch(function () {}).then(function () { return self.skipWaiting(); }));
});

self.addEventListener('activate', function (e) {
  e.waitUntil(caches.keys().then(function (ks) {
    return Promise.all(ks.filter(function (k) { return /^gsr-/.test(k) && [PG, AS, IM, DT].indexOf(k) < 0; }).map(function (k) { return caches.delete(k); }));
  }).then(function () { return self.clients.claim(); }));
});

function timeout(ms, p) {
  return new Promise(function (ok, no) { var t = setTimeout(function () { no(new Error('timeout')); }, ms); p.then(function (r) { clearTimeout(t); ok(r); }, function (er) { clearTimeout(t); no(er); }); });
}
function keep(cache, req, res) { if (res && res.ok && res.type !== 'opaque') { var cp = res.clone(); caches.open(cache).then(function (c) { c.put(req, cp); }); } return res; }
function trim(cache, max) { caches.open(cache).then(function (c) { c.keys().then(function (ks) { if (ks.length > max) ks.slice(0, ks.length - max).forEach(function (k) { c.delete(k); }); }); }); }

function netFirst(req, cache, ms, fallback) {
  var net = fetch(req).then(function (r) { return keep(cache, req, r); });
  net.catch(function () {});
  return timeout(ms, net).catch(function () {
    return caches.match(req, { cacheName: cache }).then(function (r) {
      if (r) return r;
      if (fallback) return caches.match(fallback, { cacheName: PG }).then(function (f) { return f || net; });
      return net;
    });
  });
}
function cacheFirst(req, cache) {
  return caches.match(req, { cacheName: cache }).then(function (r) { return r || fetch(req).then(function (x) { return keep(cache, req, x); }); });
}
function swr(req, cache, max) {
  return caches.match(req, { cacheName: cache }).then(function (r) {
    var net = fetch(req).then(function (x) { keep(cache, req, x); if (max) trim(cache, max); return x; });
    if (r) { net.catch(function () {}); return r; }
    return net;
  });
}

self.addEventListener('fetch', function (e) {
  var req = e.request;
  if (req.method !== 'GET') return;
  var u = new URL(req.url), same = u.origin === self.location.origin, p = u.pathname;
  if (same) {
    // área privada, painel, contagens e o próprio sw: sempre direto da internet
    if (/^\/(revision\/)?(equipe|divulgacao|admin|painel|loja|vitrix|demo)/.test(p) || /^\/(revision\/)?(equipe|sw)\.(php|js)/.test(p) || /guia_(hit|on|stats)\.php/.test(p)) return;
    if (req.mode === 'navigate') { e.respondWith(netFirst(req, PG, 4000, BASE)); return; }
    if (/\/a\/gsr-[0-9a-f]{10}\.(css|js)$/.test(p)) { e.respondWith(cacheFirst(req, AS)); return; }
    if (/^\/sitio\/guia\.php$/.test(p) || /^\/(sitio\/conecta\.php)$/.test(p)) { e.respondWith(netFirst(req, DT, 5000)); return; }
    if (/^\/(img\/|guia\/[^/]+\.(png|webp|jpg|svg)$|sitio\/(gimg|pimg|img|logo)\.php)/.test(p) || /\.(png|jpe?g|webp|svg)$/.test(p)) { e.respondWith(swr(req, IM, 250)); return; }
    if (/^\/(clientes\.js|guia\/(on|rodape|qr)\.js|(guia\/)?manifest[\w-]*\.webmanifest)$/.test(p)) { e.respondWith(swr(req, AS)); return; }
    return;
  }
  if (u.hostname === 'fonts.googleapis.com' || u.hostname === 'fonts.gstatic.com') { e.respondWith(cacheFirst(req, AS)); return; }
  if (u.hostname === 'firestore.googleapis.com' && /\/documents\/platform\/sitio/.test(p)) { e.respondWith(netFirst(req, DT, 5000)); return; }
  if (u.hostname === 'araujotechsistemas.com' && /^\/(img\/|sitio\/(gimg|pimg|img|logo)\.php)/.test(p)) { e.respondWith(swr(req, IM, 250)); return; }
});

// 11/12: avisos no celular. O envio chega vazio (sem dados); aqui o celular busca o último aviso e mostra.
var PUSH = 'https://araujotechsistemas.com/sitio/guia_push.php';
self.addEventListener('push', function (e) {
  e.waitUntil(fetch(PUSH + '?last=1', { cache: 'no-store' }).then(function (r) { return r.json(); }).catch(function () { return {}; }).then(function (m) {
    var es = !/^pt/i.test((self.navigator && navigator.language) || '');
    return self.registration.showNotification(m.t || 'Guía de Santa Rita', {
      body: m.b || (es ? 'Hay novedades en la Guía de Santa Rita.' : 'Tem novidade no Guia de Santa Rita.'),
      icon: 'https://araujotechsistemas.com/guia/icon-192.png?v=3', tag: 'gsr-' + (m.id || 'aviso'),
      data: { u: m.u || BASE }
    });
  }));
});
self.addEventListener('notificationclick', function (e) {
  e.notification.close();
  var u = (e.notification.data && e.notification.data.u) || BASE;
  try { var x = new URL(u); x.searchParams.set('utm_source', 'aviso'); u = x.href; } catch (er) {}
  e.waitUntil(self.clients.matchAll({ type: 'window', includeUncontrolled: true }).then(function (cs) {
    for (var i = 0; i < cs.length; i++) if (cs[i].url.split('#')[0].split('?')[0] === u.split('#')[0].split('?')[0] && 'focus' in cs[i]) return cs[i].focus();
    return self.clients.openWindow(u);
  }));
});
