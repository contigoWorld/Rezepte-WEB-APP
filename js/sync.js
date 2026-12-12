/*
  EAT SMART. AGE SLOW. – Winter-Edition (Atelier for Food)
  Technische Konzeption und Entwicklung: Stefan Schlegel, contigo World (www.contigo.world)
  © 2026 Stefan Schlegel. Alle Rechte vorbehalten. Weitergabe oder Nutzung nur mit schriftlicher Zustimmung.
*/
/* Synchronisierung zwischen den zwei Geräten eines Käufers.
   Alles, was die Edition unter „atelier-book:…“ speichert (Favoriten, Einkaufsliste, Vorratsküche,
   Wochenplan, Wochenritual, Abhaken, Portionen), wird mit dem Server abgeglichen. Pro Gerät bleiben:
   Hell/Dunkel, Schriftgröße, Startbildschirm-Hinweis und laufende Timer.
   Je Eintrag gewinnt die jüngere Änderung. Muss vor app.js geladen werden (nicht „defer“). */
(function () {
  'use strict';
  if (!/^https?:$/.test(location.protocol) || !window.fetch || !window.Storage) { return; }
  var S;
  try { S = window.localStorage; S.getItem('x'); } catch (e) { return; }

  var PREFIX = 'atelier-book:';
  var SKIP = /^atelier-book:(theme|fs|installhint|timer)/;
  // Edition aus der Adresse (/winter/…); Verwaltungsdaten des Abgleichs je Edition getrennt.
  var ED = location.pathname.split('/')[1] || 'winter';
  var M = 'atelier-sync:' + ED + ':';
  var META = M + 't', DIRTY = M + 'dirty', INIT = M + 'init', RELOADED = M + 'reloaded';
  var API = '/api/sync.php?e=' + encodeURIComponent(ED);

  var proto = Storage.prototype, oSet = proto.setItem, oRem = proto.removeItem, oGet = proto.getItem;
  var applying = false;

  function readJ(k) { try { return JSON.parse(oGet.call(S, k) || '{}') || {}; } catch (e) { return {}; } }
  function writeJ(k, o) { try { oSet.call(S, k, JSON.stringify(o)); } catch (e) { /* voll */ } }
  function tracked(k) { return typeof k === 'string' && k.indexOf(PREFIX) === 0 && !SKIP.test(k); }

  var meta = readJ(META), dirty = readJ(DIRTY);

  // Erster Start auf diesem Gerät: vorhandene Einträge gelten als alt (Server gewinnt, wenn er sie kennt).
  if (oGet.call(S, INIT) !== '1') {
    for (var i = 0; i < S.length; i++) {
      var key = S.key(i);
      if (tracked(key) && !meta[key]) { meta[key] = 1; dirty[key] = 1; }
    }
    writeJ(META, meta); writeJ(DIRTY, dirty);
    oSet.call(S, INIT, '1');
  }

  function mark(k) {
    var t = Date.now();
    if (meta[k] && meta[k] >= t) { t = meta[k] + 1; }
    meta[k] = t; dirty[k] = 1;
    writeJ(META, meta); writeJ(DIRTY, dirty);
    schedule();
  }

  proto.setItem = function (k, v) {
    var r = oSet.apply(this, arguments);
    if (this === S && !applying && tracked(k)) { mark(k); }
    return r;
  };
  proto.removeItem = function (k) {
    var had = this === S && oGet.call(this, k) !== null;
    var r = oRem.apply(this, arguments);
    if (had && !applying && tracked(k)) { mark(k); }
    return r;
  };

  var timer = null, busy = false, again = false, listeners = [], last = { state: 'idle', at: 0 };
  function status(state) { last = { state: state, at: Date.now() }; listeners.forEach(function (f) { f(last); }); }
  function schedule() { clearTimeout(timer); timer = setTimeout(function () { sync(); }, 1500); }

  function apply(items) {
    var changed = false;
    applying = true;
    try {
      Object.keys(items).forEach(function (k) {
        if (!tracked(k)) { return; }
        var s = items[k];
        if (!s || typeof s.t !== 'number' || s.t <= (meta[k] || 0)) { return; }
        var cur = oGet.call(S, k);
        if (s.v === null) { if (cur !== null) { oRem.call(S, k); changed = true; } }
        else if (cur !== s.v) { oSet.call(S, k, s.v); changed = true; }
        meta[k] = s.t;
        delete dirty[k];
      });
    } finally { applying = false; }
    writeJ(META, meta); writeJ(DIRTY, dirty);
    return changed;
  }

  function sync(opts) {
    if (busy) { again = true; return Promise.resolve(false); }
    busy = true;
    var items = {}, sent = {};
    Object.keys(dirty).forEach(function (k) {
      sent[k] = meta[k] || 1;
      items[k] = { v: oGet.call(S, k), t: sent[k] };
    });
    status('busy');
    return fetch(API, {
      method: 'POST', credentials: 'same-origin', cache: 'no-store',
      headers: { 'Content-Type': 'application/json' },
      body: JSON.stringify({ items: items }),
      keepalive: !!(opts && opts.keepalive)
    }).then(function (r) {
      if (r.status === 401 || r.status === 403) { throw new Error('auth'); }
      if (!r.ok) { throw new Error(String(r.status)); }
      return r.json();
    }).then(function (d) {
      // Nur bestätigen, was seit dem Senden nicht erneut geändert wurde.
      Object.keys(sent).forEach(function (k) { if ((meta[k] || 1) === sent[k]) { delete dirty[k]; } });
      writeJ(DIRTY, dirty);
      var changed = apply(d.items || {});
      status('ok');
      return changed;
    }).catch(function (e) {
      status(e && e.message === 'auth' ? 'auth' : 'error');
      return false;
    }).then(function (changed) {
      busy = false;
      if (again) { again = false; schedule(); }
      return changed;
    });
  }

  // Beim Öffnen abgleichen. Kam etwas vom anderen Gerät, die Seite einmal neu laden.
  function pullAndRefresh() {
    return sync().then(function (changed) {
      var ae = document.activeElement;
      var typing = ae && /^(INPUT|TEXTAREA|SELECT)$/.test(ae.tagName);
      if (changed && !typing) {
        try {
          if (sessionStorage.getItem(RELOADED) === location.pathname) { sessionStorage.removeItem(RELOADED); return; }
          sessionStorage.setItem(RELOADED, location.pathname);
        } catch (e) { return; }
        location.reload();
      } else {
        try { sessionStorage.removeItem(RELOADED); } catch (e) { /* egal */ }
      }
    });
  }
  pullAndRefresh();

  document.addEventListener('visibilitychange', function () {
    if (document.visibilityState === 'hidden') { if (Object.keys(dirty).length) { sync({ keepalive: true }); } }
    else { pullAndRefresh(); }
  });
  window.addEventListener('pagehide', function () { if (Object.keys(dirty).length) { sync({ keepalive: true }); } });

  window.AtelierSync = {
    sync: sync,
    pending: function () { return Object.keys(dirty).length; },
    onStatus: function (f) { listeners.push(f); f(last); },
    // Beim Abmelden: persönliche Daten vom Gerät entfernen (sie liegen gesichert auf dem Server).
    reset: function () {
      [META, DIRTY, INIT].forEach(function (k) { oRem.call(S, k); });
      var drop = [];
      for (var i = 0; i < S.length; i++) { if (tracked(S.key(i))) { drop.push(S.key(i)); } }
      drop.forEach(function (k) { oRem.call(S, k); });
    }
  };
})();
