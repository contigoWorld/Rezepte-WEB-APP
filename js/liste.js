/*
  EAT SMART. AGE SLOW. – Winter-Edition (Atelier for Food)
  Technische Konzeption und Entwicklung: Stefan Schlegel, contigo World (www.contigo.world)
  © 2026 Stefan Schlegel. Alle Rechte vorbehalten. Weitergabe oder Nutzung nur mit schriftlicher Zustimmung.
*/
/* Geteilte Einkaufsliste: liest die Liste aus dem Link (#…), zeigt sie zum Abhaken.
   Die Seite enthält keine Rezeptinhalte und braucht keinen Login. */
(function () {
  'use strict';
  window.addEventListener('hashchange', function () { location.reload(); });
  var root = document.querySelector('[data-shared]');
  var groups = document.querySelector('[data-groups]');
  var none = document.querySelector('[data-none]');
  var data = null, hash = location.hash.replace(/^#/, '');
  try {
    var b = hash.replace(/-/g, '+').replace(/_/g, '/');
    while (b.length % 4) { b += '='; }
    data = JSON.parse(decodeURIComponent(escape(atob(b))));
  } catch (e) { data = null; }
  if (!root || !data || !data.g || !data.g.length) { if (none) { none.hidden = false; } return; }
  var id = 0;
  for (var i = 0; i < hash.length; i++) { id = ((id << 5) - id + hash.charCodeAt(i)) | 0; }
  var pre = 'atelier-liste:' + id + ':';
  function key(n) { return pre + n; }
  function get(k) { try { return localStorage.getItem(k); } catch (e) { return null; } }
  function set(k, v) { try { localStorage.setItem(k, v); } catch (e) { /* ignorieren */ } }
  data.g.forEach(function (grp) {
    var sec = document.createElement('section');
    sec.className = 'shoplist__group';
    var h = document.createElement('h2');
    h.className = 'shoplist__h';
    h.textContent = String(grp[0]);
    var ul = document.createElement('ul');
    (grp[1] || []).forEach(function (it) {
      var li = document.createElement('li');
      var lab = document.createElement('label');
      lab.className = 'check';
      var cb = document.createElement('input');
      cb.type = 'checkbox';
      var k = key(grp[0] + '|' + it[0]);
      cb.checked = get(k) === '1';
      cb.addEventListener('change', function () { set(k, cb.checked ? '1' : '0'); });
      var sp = document.createElement('span');
      sp.appendChild(document.createTextNode(String(it[0])));
      if (it[1]) { var em = document.createElement('em'); em.textContent = String(it[1]); sp.appendChild(document.createTextNode(' ')); sp.appendChild(em); }
      lab.appendChild(cb); lab.appendChild(sp); li.appendChild(lab); ul.appendChild(li);
    });
    sec.appendChild(h); sec.appendChild(ul); groups.appendChild(sec);
  });
  root.hidden = false;
  document.querySelector('[data-reset]').addEventListener('click', function () {
    Array.prototype.forEach.call(groups.querySelectorAll('input[type="checkbox"]'), function (cb) { cb.checked = false; });
    try { Object.keys(localStorage).forEach(function (k) { if (k.indexOf(pre) === 0) { localStorage.removeItem(k); } }); } catch (e) { /* ignorieren */ }
  });
})();
