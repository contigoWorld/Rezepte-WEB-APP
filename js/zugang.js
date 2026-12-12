/*
  EAT SMART. AGE SLOW. – Winter-Edition (Atelier for Food)
  Technische Konzeption und Entwicklung: Stefan Schlegel, contigo World (www.contigo.world)
  © 2026 Stefan Schlegel. Alle Rechte vorbehalten. Weitergabe oder Nutzung nur mit schriftlicher Zustimmung.
*/
/* Zugang: Tor (Anmelde-Link anfordern), Geschenk einlösen, Mein Zugang (Geräte, Abmelden). */
(function () {
  'use strict';
  var page = document.body.getAttribute('data-zugang');
  // Die Edition steht im ersten Teil der Adresse (/winter/…); die Endpunkte sind für alle Editionen gemeinsam unter /api/.
  var ED = location.pathname.split('/')[1] || 'winter';
  var API = '/api/';

  function post(url, data) {
    return fetch(url, {
      method: 'POST', credentials: 'same-origin', cache: 'no-store',
      headers: { 'Content-Type': 'application/json' }, body: JSON.stringify(data || {})
    }).then(function (r) { return r.json().catch(function () { return {}; }).then(function (d) { d._status = r.status; return d; }); });
  }
  function say(el, text, ok) {
    if (!el) { return; }
    el.textContent = text;
    el.hidden = !text;
    el.classList.toggle('gate__msg--ok', !!ok);
  }
  // Nach dem Absenden: Formular ausblenden, ruhige Bestätigung zeigen.
  function showDone(form, opt) {
    var box = document.querySelector('[data-done]');
    if (!box) { return; }
    var hideEls = [form].concat([].slice.call(document.querySelectorAll('.gate__script, .gate__panel > .cover__author')));
    box.querySelector('[data-done-title]').textContent = opt.title;
    var t = box.querySelector('[data-done-text]');
    t.textContent = '';
    opt.lines.forEach(function (line) {
      var p = document.createElement('p');
      line.forEach(function (part) {
        if (part === '\n') { p.appendChild(document.createElement('br')); return; }
        if (typeof part === 'object') { var s = document.createElement('strong'); s.textContent = part.b; p.appendChild(s); return; }
        p.appendChild(document.createTextNode(part));
      });
      t.appendChild(p);
    });
    var c = box.querySelector('[data-done-close]');
    c.textContent = opt.close || ''; c.hidden = !opt.close;
    hideEls.forEach(function (el) { el.hidden = true; });
    box.hidden = false;
    box.querySelector('[data-done-back]').onclick = function () {
      box.hidden = true;
      hideEls.forEach(function (el) { el.hidden = false; });
      var first = form.querySelector('input'); if (first) { first.focus(); }
    };
    window.scrollTo(0, 0);
  }
  function validEmail(v) { return /^[^\s@]+@[^\s@]+\.[^\s@]{2,}$/.test(v); }

  // Offline-Kopie und Service Worker entfernen (nach Abmelden oder wenn kein Zugang besteht).
  function forgetOffline() {
    var p = [];
    if (window.caches && caches.keys) {
      p.push(caches.keys().then(function (ks) { return Promise.all(ks.filter(function (k) { return k.indexOf('atelier-book') === 0; }).map(function (k) { return caches.delete(k); })); }));
    }
    if (navigator.serviceWorker && navigator.serviceWorker.getRegistrations) {
      p.push(navigator.serviceWorker.getRegistrations().then(function (rs) { return Promise.all(rs.filter(function (r) { return r.scope.indexOf('/' + ED + '/') !== -1; }).map(function (r) { return r.unregister(); })); }));
    }
    return Promise.all(p).catch(function () {});
  }

  function setBusy(form, busy) {
    var b = form.querySelector('button[type="submit"]');
    if (b) { b.disabled = busy; }
    form.classList.toggle('is-busy', busy);
  }

  if (page === 'tor') {
    // Schon angemeldet? Dann direkt in die Edition.
    var form = document.querySelector('[data-form="login"]');
    var msg = form.querySelector('.gate__msg');
    fetch(API + 'konto.php?e=' + ED, { credentials: 'same-origin', cache: 'no-store' }).then(function (r) {
      if (r.ok) { location.replace('index.html'); return; }
      if (r.status === 401) { forgetOffline(); return; }
      if (r.status === 403) {
        // Angemeldet, aber diese Edition gehört (noch) nicht zum Konto.
        return r.json().then(function (d) {
          if (d.email) { form.email.value = d.email; }
          say(msg, 'Du bist angemeldet, aber diese Edition ist für deine Adresse nicht freigeschaltet. Hast du sie mit einer anderen Adresse gekauft? Dann gib diese hier ein.');
        });
      }
    }).catch(function () {});
    form.addEventListener('submit', function (e) {
      e.preventDefault();
      var email = form.email.value.trim();
      if (!validEmail(email)) { say(msg, 'Bitte gib eine gültige E-Mail-Adresse ein.'); form.email.focus(); return; }
      setBusy(form, true); say(msg, '');
      post(API + 'login.php', { email: email, edition: ED }).then(function (d) {
        if (d.ok) {
          showDone(form, { title: 'Fast geschafft.', lines: [
            ['Wir haben dir eine E-Mail geschickt, an', '\n', { b: email }],
            ['Klick darin auf „Edition öffnen“,', '\n', 'und schon bist du in deiner Edition.']
          ] });
        } else if (d.error === 'rate') {
          say(msg, 'Es wurden schon mehrere E-Mails angefordert. Bitte versuche es in einer Stunde noch einmal.');
        } else {
          say(msg, 'Das hat gerade nicht geklappt. Bitte versuche es gleich noch einmal.');
        }
      }).catch(function () {
        say(msg, 'Keine Verbindung. Bitte prüfe dein Internet und versuche es noch einmal.');
      }).then(function () { setBusy(form, false); });
    });
  }

  if (page === 'einloesen') {
    var rf = document.querySelector('[data-form="redeem"]');
    var rmsg = rf.querySelector('.gate__msg');
    var codeIn = rf.code;
    var fromHash = decodeURIComponent((location.hash || '').replace(/^#/, ''));
    if (/^[A-Z]+-?[A-Z0-9]{4}-?[A-Z0-9]{4}$/i.test(fromHash)) { codeIn.value = fromHash.toUpperCase(); }
    codeIn.addEventListener('input', function () {
      var start = codeIn.selectionStart, before = codeIn.value.length;
      codeIn.value = codeIn.value.toUpperCase();
      if (start !== null && codeIn.value.length === before) { codeIn.setSelectionRange(start, start); }
    });
    rf.addEventListener('submit', function (e) {
      e.preventDefault();
      var code = codeIn.value.trim(), email = rf.email.value.trim();
      if (code.replace(/[^A-Za-z0-9]/g, '').length < 8) { say(rmsg, 'Bitte gib den Geschenkcode von der Karte ein.'); codeIn.focus(); return; }
      if (!validEmail(email)) { say(rmsg, 'Bitte gib eine gültige E-Mail-Adresse ein.'); rf.email.focus(); return; }
      setBusy(rf, true); say(rmsg, '');
      post(API + 'einloesen.php', { code: code, email: email, edition: ED }).then(function (d) {
        if (d.ok) {
          showDone(rf, { title: 'Wie schön, dass du da bist.', close: 'Viel Freude beim Kochen.\nMartina', lines: [
            ['Dein Geschenkgutschein ist registriert.', '\n', 'Wir haben dir gerade eine E-Mail geschickt, an', '\n', { b: email }],
            ['Klick darin auf „Edition öffnen“,', '\n', 'und schon gehört die Winter-Edition dir.']
          ] });
          rf.reset();
        } else if (d.error === 'code') {
          say(rmsg, 'Diesen Code finden wir leider nicht. Magst du ihn noch einmal mit der Karte vergleichen?');
        } else if (d.error === 'used') {
          say(rmsg, 'Dieser Code wurde schon eingelöst. Hast du die E-Mail vielleicht schon bekommen? Schau einmal in deinem Postfach nach.');
        } else if (d.error === 'has_access') {
          say(rmsg, 'Diese Edition gehört dir bereits. Dein Code bleibt gültig, du kannst ihn gern weiterverschenken.');
        } else if (d.error === 'rate') {
          say(rmsg, 'Zu viele Versuche. Bitte versuche es in einer Stunde noch einmal.');
        } else {
          say(rmsg, 'Das hat gerade nicht geklappt. Bitte versuche es gleich noch einmal.');
        }
      }).catch(function () {
        say(rmsg, 'Keine Verbindung. Bitte prüfe dein Internet und versuche es noch einmal.');
      }).then(function () { setBusy(rf, false); });
    });
  }

  if (page === 'konto') {
    var who = document.querySelector('[data-who]');
    var list = document.querySelector('[data-devices]');
    var kmsg = document.querySelector('.account .gate__msg');
    var syncEl = document.querySelector('[data-sync-status]');
    var fmt = function (s) { return new Date(s * 1000).toLocaleDateString('de-DE', { day: '2-digit', month: '2-digit', year: 'numeric' }); };

    function load() {
      return fetch(API + 'konto.php?e=' + ED, { credentials: 'same-origin', cache: 'no-store' }).then(function (r) {
        if (r.status === 401 || r.status === 403) { location.replace('tor.html'); throw new Error('auth'); }
        return r.json();
      }).then(function (d) {
        who.textContent = (d.firstname ? d.firstname + ', ' : '') + 'angemeldet als ' + d.email;
        list.innerHTML = '';
        d.devices.forEach(function (dev) {
          var li = document.createElement('li');
          li.className = 'account__device';
          var t = document.createElement('span');
          t.innerHTML = '<strong></strong><small></small>';
          t.querySelector('strong').textContent = dev.label + (dev.current ? ' (dieses Gerät)' : '');
          t.querySelector('small').textContent = 'angemeldet seit ' + fmt(dev.since) + ' · zuletzt genutzt ' + fmt(dev.last);
          li.appendChild(t);
          if (!dev.current) {
            var b = document.createElement('button');
            b.type = 'button'; b.className = 'tool'; b.textContent = 'Abmelden';
            b.addEventListener('click', function () {
              b.disabled = true;
              post(API + 'konto.php', { action: 'remove', id: dev.id }).then(load);
            });
            li.appendChild(b);
          }
          list.appendChild(li);
        });
      }).catch(function () {});
    }
    load();

    if (window.AtelierSync && syncEl) {
      window.AtelierSync.onStatus(function (s) {
        var txt = { busy: 'Wird abgeglichen …', ok: 'Abgeglichen', error: 'Abgleich gerade nicht möglich, wird später nachgeholt.', auth: '', idle: '' }[s.state] || '';
        if (s.state === 'ok') { txt += ' um ' + new Date(s.at).toLocaleTimeString('de-DE', { hour: '2-digit', minute: '2-digit' }) + ' Uhr'; }
        syncEl.textContent = txt;
      });
    }

    document.querySelector('[data-action="logout"]').addEventListener('click', function (e) {
      var btn = e.currentTarget;
      btn.disabled = true;
      var flush = window.AtelierSync && window.AtelierSync.pending() ? window.AtelierSync.sync() : Promise.resolve();
      flush.then(function () { return post(API + 'konto.php', { action: 'logout' }); }).then(function (d) {
        if (!d.ok) { throw new Error('logout'); }
        if (window.AtelierSync) { window.AtelierSync.reset(); }
        return forgetOffline();
      }).then(function () { location.replace('tor.html'); }).catch(function () {
        btn.disabled = false;
        say(kmsg, 'Abmelden hat gerade nicht geklappt. Bitte versuche es noch einmal.');
      });
    });
  }
})();
