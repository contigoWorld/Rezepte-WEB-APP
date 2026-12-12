/*
  EAT SMART. AGE SLOW. – Winter-Edition (Atelier for Food)
  Technische Konzeption und Entwicklung: Stefan Schlegel, contigo World (www.contigo.world)
  © 2026 Stefan Schlegel. Alle Rechte vorbehalten. Weitergabe oder Nutzung nur mit schriftlicher Zustimmung.
*/
/* Service Worker: Offline-Modus. Seiten kommen online immer frisch vom Server (Tor), offline aus dem Cache. CORE = alle Seiten, CSS/JS, Icons und genutzte Bilder (Stand 19.11.2026). */
const VERSION = 'atelier-book-20261212-v113-nur-gute-antworten';
const CORE = [
 "./",
 "./index.html",
 "./abschluss.html",
 "./anleitung.html",
 "./bonus-einkaufsliste.html",
 "./bonus-lexikon.html",
 "./bonus-vorratsliste.html",
 "./bonus-wochenplan.html",
 "./bonus-wochenritual.html",
 "./impressum.html",
 "./datenschutz.html",
 "./liste.html",
 "./konto.html",
 "./inhalt.html",
 "./kapitel-1.html",
 "./kapitel-2.html",
 "./kapitel-3.html",
 "./kapitel-4.html",
 "./motto.html",
 "./philosophie.html",
 "./rezept-amber-velvet.html",
 "./rezept-auberginensalat.html",
 "./rezept-berry-glow.html",
 "./rezept-blood-orange-cake.html",
 "./rezept-brokkolisalat.html",
 "./rezept-brombeer-rote-bete-drink.html",
 "./rezept-comfort-soup.html",
 "./rezept-dinkel-kuerbis-salat.html",
 "./rezept-farinata.html",
 "./rezept-polenta.html",
 "./rezept-lauch-quiche.html",
 "./rezept-granatapfel-tart.html",
 "./rezept-green-longevity.html",
 "./rezept-kalettes-salat.html",
 "./rezept-karotten-fenchel-salat.html",
 "./rezept-kohlrabi-suesskartoffel-curry.html",
 "./rezept-linsen-dal.html",
 "./rezept-longevity-confection.html",
 "./rezept-ofen-rosenkohl.html",
 "./rezept-omega-glow.html",
 "./rezept-parmigiana-beluga.html",
 "./rezept-purpur-salat.html",
 "./rezept-quinoa-pfanne.html",
 "./rezept-radicchio-fenchel.html",
 "./rezept-rainbow-fusion.html",
 "./rezept-rainbow-salat.html",
 "./rezept-ribollita.html",
 "./rezept-rote-bete-gulasch.html",
 "./rezept-ruby-silk.html",
 "./rezept-sellerie-wintersalat.html",
 "./vorwort.html",
 "./wissen-longevity.html",
 "./css/design-system.css",
 "./fonts/cormorant-garamond-normal-300.woff2",
 "./fonts/fonts.css",
 "./fonts/great-vibes-normal-400.woff2",
 "./fonts/montserrat-italic-300.woff2",
 "./fonts/montserrat-normal-300.woff2",
 "./js/liste.js",
 "./js/sync.js",
 "./js/zugang.js",
 "./js/app.js",
 "./js/book.js",
 "./js/lib.js",
 "./js/recipes-data.js",
 "./js/theme-body.js",
 "./js/theme.js",
 "./manifest.webmanifest",
 "./icons/favicon.svg",
 "./icons/icon-180.png",
 "./icons/icon-192.png",
 "./icons/icon-512.png",
 "./images/abschluss-danke.jpg",
 "./images/cover.jpg",
 "./images/kapitel-1.jpg",
 "./images/kapitel-2.jpg",
 "./images/kapitel-3.jpg",
 "./images/kapitel-4.jpg",
 "./images/rezept-amber-velvet.jpg",
 "./images/rezept-auberginensalat.jpg",
 "./images/rezept-berry-glow.jpg",
 "./images/rezept-blood-orange-cake.jpg",
 "./images/rezept-brokkolisalat.jpg",
 "./images/rezept-brombeer-rote-bete-drink.jpg",
 "./images/rezept-comfort-soup.jpg",
 "./images/rezept-dinkel-kuerbis-salat.jpg",
 "./images/rezept-granatapfel-tart.jpg",
 "./images/rezept-green-longevity.jpg",
 "./images/rezept-kalettes-salat.jpg",
 "./images/rezept-karotten-fenchel-salat.jpg",
 "./images/rezept-kohlrabi-suesskartoffel-curry.jpg",
 "./images/rezept-farinata.jpg",
 "./images/rezept-linsen-dal.jpg",
 "./images/rezept-longevity-confection.jpg",
 "./images/rezept-ofen-rosenkohl.jpg",
 "./images/rezept-omega-glow.jpg",
 "./images/rezept-parmigiana-beluga.jpg",
 "./images/rezept-purpur-salat.jpg",
 "./images/rezept-quinoa-pfanne.jpg",
 "./images/rezept-radicchio-fenchel.jpg",
 "./images/rezept-rainbow-fusion.jpg",
 "./images/rezept-rainbow-salat.jpg",
 "./images/rezept-ribollita.jpg",
 "./images/rezept-rote-bete-gulasch.jpg",
 "./images/rezept-ruby-silk.jpg",
 "./images/rezept-sellerie-wintersalat.jpg",
 "./images/thumb-amber-velvet.jpg",
 "./images/thumb-auberginensalat.jpg",
 "./images/thumb-berry-glow.jpg",
 "./images/thumb-blood-orange-cake.jpg",
 "./images/thumb-brokkolisalat.jpg",
 "./images/thumb-brombeer-rote-bete-drink.jpg",
 "./images/thumb-comfort-soup.jpg",
 "./images/thumb-dinkel-kuerbis-salat.jpg",
 "./images/thumb-granatapfel-tart.jpg",
 "./images/thumb-green-longevity.jpg",
 "./images/thumb-kalettes-salat.jpg",
 "./images/thumb-karotten-fenchel-salat.jpg",
 "./images/thumb-kohlrabi-suesskartoffel-curry.jpg",
 "./images/thumb-farinata.jpg",
 "./images/thumb-linsen-dal.jpg",
 "./images/thumb-longevity-confection.jpg",
 "./images/thumb-ofen-rosenkohl.jpg",
 "./images/thumb-omega-glow.jpg",
 "./images/thumb-parmigiana-beluga.jpg",
 "./images/thumb-purpur-salat.jpg",
 "./images/thumb-quinoa-pfanne.jpg",
 "./images/thumb-radicchio-fenchel.jpg",
 "./images/thumb-rainbow-fusion.jpg",
 "./images/thumb-rainbow-salat.jpg",
 "./images/rezept-polenta.jpg",
 "./images/thumb-polenta.jpg",
 "./images/rezept-lauch-quiche.jpg",
 "./images/thumb-lauch-quiche.jpg",
 "./images/thumb-ribollita.jpg",
 "./images/thumb-rote-bete-gulasch.jpg",
 "./images/thumb-ruby-silk.jpg",
 "./images/thumb-sellerie-wintersalat.jpg",
 "./images/vorwort-fenster.jpg",
 "./images/vorwort-garten.jpg",
 "./images/vorwort-kueche.jpg",
 "./images/wissen-longevity-portrait.jpg"
];
self.addEventListener('install', function (e) {
  e.waitUntil(caches.open(VERSION).then(function (c) { return c.addAll(CORE); }).then(function () { return self.skipWaiting(); }));
});
self.addEventListener('activate', function (e) {
  e.waitUntil(caches.keys().then(function (keys) {
    return Promise.all(keys.filter(function (k) { return k !== VERSION; }).map(function (k) { return caches.delete(k); }));
  }).then(function () { return self.clients.claim(); }));
});
self.addEventListener('fetch', function (e) {
  var req = e.request;
  if (req.method !== 'GET') { return; }
  var url = new URL(req.url);
  if (url.origin === location.origin) {
    // Server-Endpunkte und Zugangsseiten nie aus dem Cache.
    if (url.pathname.indexOf('/api/') !== -1 || /\/(tor|einloesen)\.html$/.test(url.pathname)) { return; }
    // Seiten: zuerst das Netz (dort prüft das Tor die Anmeldung), offline aus dem Cache.
    if (req.mode === 'navigate') {
      e.respondWith(fetch(req).then(function (res) {
        if (res.ok && !res.redirected && res.type === 'basic') {
          var copy = res.clone();
          caches.open(VERSION).then(function (c) { c.put(req, copy); });
        }
        return res;
      }).catch(function () {
        return caches.match(req, { ignoreSearch: true }).then(function (hit) { return hit || caches.match('./index.html'); });
      }));
      return;
    }
    e.respondWith(caches.match(req, { ignoreSearch: true }).then(function (hit) {
      return hit || fetch(req).then(function (res) {
        // Nur erfolgreiche Antworten merken, sonst bliebe ein kurzzeitig fehlendes Bild dauerhaft leer.
        if (res.ok && res.type === 'basic') {
          var copy = res.clone();
          caches.open(VERSION).then(function (c) { c.put(req, copy); });
        }
        return res;
      }).catch(function () { return caches.match('./index.html'); });
    }));
  } else if (/fonts\.(googleapis|gstatic)\.com$/.test(url.hostname)) {
    e.respondWith(caches.open(VERSION).then(function (c) {
      return c.match(req).then(function (hit) {
        var net = fetch(req).then(function (res) { if (res.ok) { c.put(req, res.clone()); } return res; }).catch(function () { return hit; });
        return hit || net;
      });
    }));
  }
});
