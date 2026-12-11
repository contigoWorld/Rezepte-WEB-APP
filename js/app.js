/*
  EAT SMART. AGE SLOW. – Winter-Edition (Atelier for Food)
  Technische Konzeption und Entwicklung: Stefan Schlegel, contigo World (www.contigo.world)
  © 2026 Stefan Schlegel. Alle Rechte vorbehalten. Weitergabe oder Nutzung nur mit schriftlicher Zustimmung.
*/
/* Atelier for Food: Web-App-Funktionen.
   Favoriten, Portionsrechner, Timer, Abhaken, Suche und Filter, Dark Mode, Offline. */
(function () {
  'use strict';
  var L = window.BookLib;
  var PAGE = location.pathname.split('/').pop() || 'index.html';
  var IS_COVER = PAGE === 'index.html' || PAGE.indexOf('cover-variante') === 0;

  function $(s, r) { return (r || document).querySelector(s); }
  function $$(s, r) { return Array.prototype.slice.call((r || document).querySelectorAll(s)); }
  function get(k) { try { return localStorage.getItem('atelier-book:' + k); } catch (e) { return null; } }
  function set(k, v) { try { localStorage.setItem('atelier-book:' + k, v); } catch (e) { /* ignorieren */ } }
  function del(k) { try { localStorage.removeItem('atelier-book:' + k); } catch (e) { /* ignorieren */ } }

  var ICON = {
    heart: '<svg viewBox="0 0 24 24" width="16" height="16" aria-hidden="true"><path d="M12 20.5s-7.3-4.5-9.2-9C1.5 8.300 3.300 5 6.500 5c1.900 0 3.500 1 4.500 2.600C12 6 13.600 5 15.500 5c3.200 0 5 3.300 3.700 6.500-1.900 4.500-7.200 9-7.200 9z" fill="none" stroke="currentColor" stroke-width="1.3" stroke-linejoin="round"/></svg>',
    heartFill: '<svg viewBox="0 0 24 24" width="16" height="16" aria-hidden="true"><path d="M12 20.5s-7.3-4.5-9.2-9C1.5 8.300 3.300 5 6.500 5c1.900 0 3.500 1 4.500 2.600C12 6 13.600 5 15.500 5c3.200 0 5 3.300 3.700 6.500-1.900 4.500-7.200 9-7.200 9z" fill="currentColor" stroke="currentColor" stroke-width="1.3" stroke-linejoin="round"/></svg>',
    cart: '<svg viewBox="0 0 24 24" width="16" height="16" aria-hidden="true"><path d="M5 8h14l-1.200 11H6.200z M9 8V6.500a3 3 0 0 1 6 0V8" fill="none" stroke="currentColor" stroke-width="1.3" stroke-linejoin="round" stroke-linecap="round"/></svg>',
    clock: '<svg viewBox="0 0 24 24" width="14" height="14" aria-hidden="true"><circle cx="12" cy="13" r="8" fill="none" stroke="currentColor" stroke-width="1.3"/><path d="M12 9v4.500l3 1.500M9.500 3h5" fill="none" stroke="currentColor" stroke-width="1.3" stroke-linecap="round"/></svg>',
  };

  /* ---------------------------------------------------------- Hell / Dunkel */
  function effectiveDark() {
    var st = get('theme');
    if (st === 'dark') { return true; }
    return st !== 'light';
  }
  function applyTheme(dark) {
    var de = document.documentElement;
    de.setAttribute('data-theme', dark ? 'dark' : 'light');
    if (document.body.getAttribute('data-dark-default') === '1') { document.body.classList.toggle('is-dark', dark); }
  }
  function initTheme() {
    if (IS_COVER) { return; }
    var btn = document.createElement('button');
    btn.type = 'button';
    btn.className = 'theme-toggle';
    function paint() {
      var dark = effectiveDark();
      btn.textContent = dark ? 'Hell' : 'Dunkel';
      btn.setAttribute('aria-pressed', dark ? 'true' : 'false');
      btn.setAttribute('aria-label', dark ? 'Zur hellen Ansicht wechseln' : 'Zur dunklen Ansicht wechseln');
    }
    btn.addEventListener('click', function () {
      var dark = !effectiveDark();
      set('theme', dark ? 'dark' : 'light');
      applyTheme(dark);
      paint();
    });
    paint();
    document.body.appendChild(btn);
  }

  /* ---------------------------------------------------------- Mobil: Buttons beim Scrollen aus-/einblenden */
  /* Ganz oben immer sichtbar; nach unten scrollen blendet aus, nach oben scrollen wieder ein. */
  function initScrollButtons() {
    var mq = window.matchMedia ? window.matchMedia('(max-width: 768px)') : null;
    var last = 0, ticking = false;
    function setAway(away) {
      $$('.book-close, .theme-toggle, .fs-toggle').forEach(function (b) { b.classList.toggle('is-away', away); });
    }
    function update() {
      ticking = false;
      var y = Math.max(0, window.pageYOffset || document.documentElement.scrollTop || 0);
      if (!mq || !mq.matches || y <= 0) { setAway(false); }
      else if (y > last + 4) { setAway(true); }
      else if (y < last - 4) { setAway(false); }
      else { return; }   /* kleine Zuckungen ignorieren */
      last = y;
    }
    window.addEventListener('scroll', function () {
      if (!ticking) { ticking = true; window.requestAnimationFrame(update); }
    }, { passive: true });
    if (mq && mq.addEventListener) { mq.addEventListener('change', update); }
  }

  /* ---------------------------------------------------------- Blättern: Pfeiltasten, Wischen, Cover */
  function link(sel) { var el = $(sel); return el && el.getAttribute('href') ? el.href : null; }
  function neighbours() {
    return {
      prev: link('.page-nav .prev') || link('.cover-compare a[rel="prev"]'),
      next: link('.page-nav .next') || link('.cover-compare a[rel="next"]') || link('.cover__enter')
    };
  }
  function go(url) { if (url) { location.href = url; } }

  function initPaging() {
    document.addEventListener('keydown', function (e) {
      if (e.defaultPrevented || e.metaKey || e.ctrlKey || e.altKey || e.shiftKey || document.body.classList.contains('is-cooking') || $('.wp')) { return; }
      var t = e.target, tag = t && t.tagName;
      if (tag === 'INPUT' || tag === 'TEXTAREA' || tag === 'SELECT' || (t && t.isContentEditable)) { return; }
      var n = neighbours();
      if (e.key === 'ArrowRight') { go(n.next); }
      else if (e.key === 'ArrowLeft') { go(n.prev); }
      else if (e.key === 'Home' && !IS_COVER) { go('index.html'); }
    });
    var sx = 0, sy = 0, st = 0, ok = false;
    document.addEventListener('touchstart', function (e) {
      var t = e.target;
      ok = e.touches.length === 1 && !document.body.classList.contains('is-cooking') && !$('.wp') && !(t.closest && t.closest('input, textarea, select, button, .timer, .theme-toggle, .fs-toggle, .install-hint'));
      if (ok) { sx = e.touches[0].clientX; sy = e.touches[0].clientY; st = Date.now(); }
    }, { passive: true });
    document.addEventListener('touchend', function (e) {
      if (!ok || !e.changedTouches.length) { return; }
      var dx = e.changedTouches[0].clientX - sx, dy = e.changedTouches[0].clientY - sy;
      if (Date.now() - st > 700 || Math.abs(dx) < 70 || Math.abs(dy) > 60 || Math.abs(dx) < Math.abs(dy) * 2) { return; }
      var n = neighbours();
      go(dx < 0 ? n.next : n.prev);
    }, { passive: true });
  }

  function initClose() {
    if (IS_COVER || document.body.classList.contains('is-cover')) { return; }
    var a = document.createElement('a');
    a.className = 'book-close';
    a.href = 'index.html';
    a.textContent = 'Edition schließen';
    a.setAttribute('title', 'Zurück zum Cover');
    document.body.appendChild(a);
  }

  /* ---------------------------------------------------------- Favoriten */
  function favs() { try { return JSON.parse(get('favs') || '[]'); } catch (e) { return []; } }
  function saveFavs(a) { set('favs', JSON.stringify(a)); }

  function initFav(rec) {
    var slug = rec.getAttribute('data-recipe');
    var btn = $('[data-action="fav"]', rec);
    var flnk = $('[data-fav-link]', rec);
    if (!btn) { return; }
    function paint() {
      var on = favs().indexOf(slug) > -1;
      if (flnk) { flnk.hidden = !on; }
      btn.setAttribute('aria-pressed', on ? 'true' : 'false');
      btn.innerHTML = (on ? ICON.heartFill : ICON.heart) + '<span>' + (on ? 'Favorit' : 'Merken') + '</span>';
    }
    btn.addEventListener('click', function () {
      var a = favs(), i = a.indexOf(slug);
      if (i > -1) { a.splice(i, 1); } else { a.push(slug); }
      saveFavs(a);
      paint();
    });
    paint();
  }

  /* ---------------------------------------------------------- Einkaufsliste */
  var CATS = ['Obst & Gemüse', 'Frische & Kühlregal', 'Tiefkühl', 'Vorrat & Gewürze'];
  function shopSlugs() { try { return JSON.parse(get('shop') || '[]'); } catch (e) { return []; } }
  function saveShop(a) { set('shop', JSON.stringify(a)); }
  /* Einzelne Zutaten aus der Vorratsküche: [{n: Name, c: Kategorie}] */
  function shopExtras() { try { return JSON.parse(get('shopextra') || '[]'); } catch (e) { return []; } }
  function saveExtras(a) { set('shopextra', JSON.stringify(a)); }

  function initShopButton(rec) {
    var slug = rec.getAttribute('data-recipe');
    var btn = $('[data-action="shop"]', rec);
    var lnk = $('[data-shop-link]', rec);
    if (!btn) { return; }
    function paint() {
      var on = shopSlugs().indexOf(slug) > -1;
      btn.setAttribute('aria-pressed', on ? 'true' : 'false');
      btn.innerHTML = ICON.cart + '<span>' + (on ? 'Auf der Liste' : 'Einkaufsliste') + '</span>';
      if (lnk) { lnk.hidden = !on; }
    }
    btn.addEventListener('click', function () {
      var a = shopSlugs(), i = a.indexOf(slug);
      if (i > -1) { a.splice(i, 1); } else { a.push(slug); }
      saveShop(a);
      paint();
    });
    paint();
  }

  function initShopList() {
    var root = $('[data-shoplist]');
    var data = window.BOOK_RECIPES;
    if (!root || !data) { return; }
    var rlist = $('[data-rlist]', root), groups = $('[data-groups]', root), empty = $('[data-empty]', root), count = $('[data-count]', root);
    var current = [];
    var share = document.createElement('div');
    share.className = 'shoplist__share';
    share.innerHTML = '<button type="button" class="tool" data-share="link">Liste teilen</button><button type="button" class="tool" data-share="text">Als Text kopieren</button><p class="shoplist__msg" aria-live="polite"></p>';
    groups.parentNode.insertBefore(share, groups);
    var smsg = $('.shoplist__msg', share);
    share.addEventListener('click', function (e) {
      var k = e.target.closest && e.target.closest('[data-share]');
      if (!k || !current.length) { return; }
      if (k.getAttribute('data-share') === 'text') {
        copyText(listText(current)).then(function () { smsg.textContent = 'Die Liste ist kopiert und kann z. B. in WhatsApp eingefügt werden.'; }, function () { smsg.textContent = 'Kopieren hat nicht geklappt.'; });
        return;
      }
      var url = listUrl(current);
      if (navigator.share && (window.matchMedia && window.matchMedia('(pointer: coarse)').matches)) {
        navigator.share({ title: 'Einkaufsliste', text: 'Unsere Einkaufsliste zum Abhaken:', url: url }).catch(function () { /* abgebrochen */ });
      } else {
        copyText(url).then(function () { smsg.textContent = 'Link kopiert. Wer ihn öffnet, sieht nur diese Liste und kann abhaken.'; }, function () { smsg.textContent = 'Kopieren hat nicht geklappt.'; });
      }
    });

    function factor(slug) {
      var r = data[slug];
      if (!r || !r.base) { return 1; }
      var n = parseInt(get('portions:' + slug), 10);
      return n > 0 ? n / r.base : 1;
    }

    function renderItems() {
      var slugs = shopSlugs().filter(function (s) { return data[s]; });
      var entries = [];
      slugs.forEach(function (s) {
        data[s].items.forEach(function (it) { entries.push({ name: it.n, cat: it.c, qty: it.q, f: factor(s), noqty: !!it.x }); });
      });
      var ex = shopExtras();
      ex.forEach(function (x) { entries.push({ name: x.n, cat: x.c, qty: '', f: 1, noqty: true }); });
      var exNames = ex.map(function (x) { return x.n; });
      var agg = L.aggregate(entries);
      current = agg;
      groups.innerHTML = '';
      empty.hidden = slugs.length > 0 || ex.length > 0;
      if (share) { share.hidden = !agg.length; }
      CATS.forEach(function (cat) {
        var list = agg.filter(function (x) { return x.cat === cat; });
        if (!list.length) { return; }
        list.sort(function (a, b) { return a.name.localeCompare(b.name, 'de'); });
        var sec = document.createElement('section');
        sec.className = 'shoplist__group';
        var h = document.createElement('h2');
        h.className = 'shoplist__h';
        h.textContent = cat;
        var ul = document.createElement('ul');
        list.forEach(function (x) {
          var li = document.createElement('li');
          var lab = document.createElement('label');
          lab.className = 'check';
          var cb = document.createElement('input');
          cb.type = 'checkbox';
          var key = 'shopchk:' + x.name;
          cb.checked = get(key) === '1';
          cb.addEventListener('change', function () { set(key, cb.checked ? '1' : '0'); });
          var sp = document.createElement('span');
          sp.appendChild(document.createTextNode(x.name));
          if (x.text) {
            var em = document.createElement('em');
            em.textContent = x.text;
            sp.appendChild(document.createTextNode(' '));
            sp.appendChild(em);
          }
          lab.appendChild(cb); lab.appendChild(sp); li.appendChild(lab);
          if (exNames.indexOf(x.name) > -1) {
            var rmx = document.createElement('button');
            rmx.type = 'button'; rmx.className = 'chip chip--small'; rmx.textContent = 'Entfernen';
            rmx.setAttribute('aria-label', x.name + ' von der Liste entfernen');
            rmx.addEventListener('click', function () { saveExtras(shopExtras().filter(function (e) { return e.n !== x.name; })); renderItems(); });
            li.appendChild(rmx);
          }
          ul.appendChild(li);
        });
        sec.appendChild(h); sec.appendChild(ul); groups.appendChild(sec);
      });
    }

    function renderRecipes() {
      var slugs = shopSlugs().filter(function (s) { return data[s]; });
      count.textContent = '(' + slugs.length + ')';
      rlist.innerHTML = '';
      slugs.forEach(function (s) {
        var r = data[s];
        var li = document.createElement('li');
        var name = document.createElement('a');
        name.href = 'rezept-' + s + '.html';
        name.textContent = r.t;
        li.appendChild(name);
        if (r.base) {
          var wrap = document.createElement('span');
          wrap.className = 'portions';
          var lab = document.createElement('label');
          lab.textContent = r.label;
          lab.setAttribute('for', 'sp-' + s);
          var rng = document.createElement('input');
          rng.type = 'range'; rng.id = 'sp-' + s; rng.min = 1; rng.max = Math.max(8, r.base * 2); rng.step = 1;
          var cur = parseInt(get('portions:' + s), 10);
          rng.value = cur > 0 ? cur : r.base;
          var out = document.createElement('output');
          out.textContent = rng.value;
          rng.addEventListener('input', function () { out.textContent = rng.value; set('portions:' + s, rng.value); renderItems(); });
          wrap.appendChild(lab); wrap.appendChild(rng); wrap.appendChild(out);
          li.appendChild(wrap);
        }
        var rm = document.createElement('button');
        rm.type = 'button'; rm.className = 'chip'; rm.textContent = 'Entfernen';
        rm.addEventListener('click', function () {
          saveShop(shopSlugs().filter(function (x) { return x !== s; }));
          renderRecipes(); renderItems();
        });
        li.appendChild(rm);
        rlist.appendChild(li);
      });
    }

    $('[data-action="clear"]', root).addEventListener('click', function () {
      saveShop([]); saveExtras([]); renderRecipes(); renderItems();
    });
    $('[data-action="uncheck"]', root).addEventListener('click', function () {
      try {
        Object.keys(localStorage).forEach(function (k) { if (k.indexOf('atelier-book:shopchk:') === 0) { localStorage.removeItem(k); } });
      } catch (e) { /* ignorieren */ }
      renderItems();
    });
    window.addEventListener('storage', function () { renderRecipes(); renderItems(); });
    renderRecipes();
    renderItems();
  }

  /* ---------------------------------------------------------- Reiter (Philosophie) */
  function initTabs() {
    var tl = $('[role="tablist"]');
    if (!tl) { return; }
    var tabs = $$('[role="tab"]', tl);
    var panels = tabs.map(function (t) { return document.getElementById(t.getAttribute('aria-controls')); });
    function select(i, focus) {
      tabs.forEach(function (t, j) {
        t.setAttribute('aria-selected', j === i ? 'true' : 'false');
        t.tabIndex = j === i ? 0 : -1;
        panels[j].hidden = j !== i;
      });
      if (focus) { tabs[i].focus(); }
      try { history.replaceState(null, '', '#' + tabs[i].id.replace('tab-', '')); } catch (e) { /* ignorieren */ }
    }
    tabs.forEach(function (t, i) { t.addEventListener('click', function () { select(i, false); }); });
    tl.addEventListener('keydown', function (e) {
      var i = tabs.indexOf(document.activeElement);
      if (i < 0) { return; }
      var n = null;
      if (e.key === 'ArrowRight') { n = (i + 1) % tabs.length; }
      else if (e.key === 'ArrowLeft') { n = (i + tabs.length - 1) % tabs.length; }
      else if (e.key === 'Home') { n = 0; }
      else if (e.key === 'End') { n = tabs.length - 1; }
      if (n !== null) { e.preventDefault(); select(n, true); }
    });
    var start = 0, h = (location.hash || '').replace('#', '');
    tabs.forEach(function (t, i) { if (t.id === 'tab-' + h) { start = i; } });
    select(start, false);
  }

  /* ---------------------------------------------------------- Portionsrechner */
  function initPortions(rec) {
    var rng = $('.portions input[type="range"]', rec);
    if (!rng) { return; }
    var slug = rec.getAttribute('data-recipe');
    var base = parseFloat(rec.getAttribute('data-base'));
    var label = rec.getAttribute('data-label') || 'Portionen';
    var out = $('.portions output', rec);
    var cells = [];
    $$('.elements li', rec).forEach(function (li) {
      var sp = li.querySelectorAll(':scope > span');
      if (sp.length < 2) { return; }
      var q = sp[sp.length - 1];
      q.setAttribute('data-orig', q.textContent);
      cells.push(q);
    });
    $$('.check em', rec).forEach(function (q) {   /* Einkaufslisten */
      q.setAttribute('data-orig', q.textContent);
      cells.push(q);
    });
    function apply(n) {
      out.textContent = n;
      rng.setAttribute('aria-valuetext', n + ' ' + label);
      cells.forEach(function (q) { q.textContent = L.scaleQty(q.getAttribute('data-orig'), n / base); });
    }
    rng.addEventListener('input', function () { apply(parseInt(rng.value, 10)); set('portions:' + slug, rng.value); });
    var saved = parseInt(get('portions:' + slug), 10);
    if (saved >= parseInt(rng.min, 10) && saved <= parseInt(rng.max, 10)) { rng.value = saved; }
    apply(parseInt(rng.value, 10));
  }

  /* ---------------------------------------------------------- Zutaten abhaken */
  function initChecks(rec) {
    $$('.elements li', rec).forEach(function (li, i) {
      if (li.classList.contains('elements__sub') || li.querySelectorAll(':scope > span').length < 2) { return; }
      var key = 'check:' + PAGE + ':' + i;
      li.classList.add('is-tick');
      li.setAttribute('role', 'checkbox');
      li.setAttribute('tabindex', '0');
      function paint(on) { li.classList.toggle('is-checked', on); li.setAttribute('aria-checked', on ? 'true' : 'false'); }
      function toggle() { var on = !li.classList.contains('is-checked'); paint(on); set(key, on ? '1' : '0'); }
      li.addEventListener('click', toggle);
      li.addEventListener('keydown', function (e) { if (e.key === ' ' || e.key === 'Enter') { e.preventDefault(); toggle(); } });
      paint(get(key) === '1');
    });
  }

  /* ---------------------------------------------------------- Timer */
  var timer = { end: 0, label: '', iv: null, el: null, done: false };

  function beep() {
    try {
      var Ctx = window.AudioContext || window.webkitAudioContext;
      if (!Ctx) { return; }
      var ctx = new Ctx(), t = ctx.currentTime;
      [0, 0.45, 0.9].forEach(function (d) {
        var o = ctx.createOscillator(), g = ctx.createGain();
        o.type = 'sine'; o.frequency.value = 880;
        o.connect(g); g.connect(ctx.destination);
        g.gain.setValueAtTime(0.0001, t + d);
        g.gain.exponentialRampToValueAtTime(0.25, t + d + 0.02);
        g.gain.exponentialRampToValueAtTime(0.0001, t + d + 0.35);
        o.start(t + d); o.stop(t + d + 0.4);
      });
    } catch (e) { /* kein Ton möglich */ }
    try { if (navigator.vibrate) { navigator.vibrate([300, 150, 300]); } } catch (e) { /* ignorieren */ }
  }

  function ensureTimerEl() {
    if (timer.el) { return timer.el; }
    var el = document.createElement('div');
    el.className = 'timer';
    el.setAttribute('role', 'timer');
    el.innerHTML = '<span class="timer__label"></span><span class="timer__time" aria-live="off"></span>' +
      '<button type="button" class="timer__btn" data-act="plus">+1 Min.</button>' +
      '<button type="button" class="timer__btn" data-act="stop">Beenden</button>' +
      '<span class="timer__status" role="status" aria-live="assertive"></span>';
    el.addEventListener('click', function (e) {
      var act = e.target && e.target.getAttribute && e.target.getAttribute('data-act');
      if (act === 'stop') { stopTimer(); }
      if (act === 'plus') { timer.end += 60000; timer.done = false; persistTimer(); tick(); }
    });
    document.body.appendChild(el);
    timer.el = el;
    return el;
  }

  function persistTimer() { set('timer', JSON.stringify({ end: timer.end, label: timer.label })); }

  function tick() {
    var el = ensureTimerEl();
    var left = (timer.end - Date.now()) / 1000;
    $('.timer__label', el).textContent = timer.label;
    if (left <= 0) {
      $('.timer__time', el).textContent = 'Fertig';
      el.classList.add('is-done');
      if (!timer.done) {
        timer.done = true;
        $('.timer__status', el).textContent = 'Timer abgelaufen: ' + timer.label;
        beep();
      }
    } else {
      el.classList.remove('is-done');
      $('.timer__status', el).textContent = '';
      $('.timer__time', el).textContent = L.fmtTime(left);
    }
  }

  function startTimer(label, seconds) {
    timer.label = label; timer.end = Date.now() + seconds * 1000; timer.done = false;
    persistTimer();
    ensureTimerEl();
    if (timer.iv) { clearInterval(timer.iv); }
    timer.iv = setInterval(tick, 500);
    tick();
  }

  function stopTimer() {
    if (timer.iv) { clearInterval(timer.iv); timer.iv = null; }
    if (timer.el) { timer.el.parentNode.removeChild(timer.el); timer.el = null; }
    timer.end = 0; del('timer');
  }

  function restoreTimer() {
    try {
      var t = JSON.parse(get('timer') || 'null');
      if (t && t.end && t.end > Date.now() - 600000) {
        timer.label = t.label; timer.end = t.end; timer.done = t.end <= Date.now();
        ensureTimerEl();
        timer.iv = setInterval(tick, 500);
        tick();
      } else if (t) { del('timer'); }
    } catch (e) { /* ignorieren */ }
  }

  function initTimers(rec) {
    $$('.ritual li', rec).forEach(function (li) {
      var body = li.querySelector('span:last-child');
      if (!body) { return; }
      var found = L.findDurations(body.textContent);
      if (!found.length) { return; }
      var wrap = document.createElement('span');
      wrap.className = 'timer-row';
      found.forEach(function (d) {
        var b = document.createElement('button');
        b.type = 'button';
        b.className = 'timer-btn';
        b.innerHTML = ICON.clock + '<span>Timer ' + d.label + '</span>';
        b.setAttribute('aria-label', 'Timer für ' + d.label + ' starten');
        b.addEventListener('click', function () {
          var step = (li.querySelector('strong') || {}).textContent || 'Rezept';
          startTimer(step.replace(/:$/, '') + ' · ' + d.label, d.seconds);
        });
        wrap.appendChild(b);
      });
      body.appendChild(wrap);
    });
  }

  /* ---------------------------------------------------------- Suche und Filter */
  function initFilter() {
    var box = $('.filter');
    if (!box) { return; }
    var input = $('input[type="search"]', box);
    var chips = $$('.chip', box);
    var count = $('.filter__count', box);
    var items = $$('.recipe-list li');
    var active = 'alle';
    var fav = favs();
    items.forEach(function (li) {
      var slug = li.getAttribute('data-slug');
      if (slug && fav.indexOf(slug) > -1) {
        var m = document.createElement('span');
        m.className = 'fav-mark'; m.innerHTML = ICON.heartFill; m.setAttribute('aria-label', 'Favorit');
        li.querySelector('a').appendChild(m);
        var rm = document.createElement('button');
        rm.type = 'button'; rm.className = 'chip chip--small fav-remove'; rm.textContent = 'Entfernen'; rm.hidden = true;
        rm.setAttribute('aria-label', (li.querySelector('.recipe-list__name') ? li.querySelector('.recipe-list__name').textContent : 'Rezept') + ' aus den Favoriten entfernen');
        rm.addEventListener('click', function () {
          saveFavs(favs().filter(function (x) { return x !== slug; }));
          fav = favs();
          var mk = li.querySelector('.fav-mark'); if (mk) { mk.remove(); }
          rm.remove();
          run();
        });
        li.appendChild(rm);
      }
    });
    function run() {
      /* Suche: Umlaute/Akzente werden ignoriert, mehrere Wörter müssen alle vorkommen, Endungen (Suppen, Salate) werden toleriert */
      var fold = function (t) { return t.toLowerCase().replace(/ß/g, 'ss').normalize('NFD').replace(/[\u0300-\u036f]/g, '').replace(/ae/g, 'a').replace(/oe/g, 'o').replace(/ue/g, 'u'); };
      var tokens = fold(input.value || '').split(/\s+/).filter(Boolean);
      var shown = 0;
      items.forEach(function (li) {
        var slug = li.getAttribute('data-slug');
        var tags = (li.getAttribute('data-tags') || '').split(' ');
        var hay = fold(li.getAttribute('data-search') || li.textContent);
        var ok = true;
        if (active === 'favoriten') { ok = !!slug && fav.indexOf(slug) > -1; }
        else if (active !== 'alle') { ok = tags.indexOf(active) > -1; }
        if (ok && tokens.length) {
          ok = tokens.every(function (t) { return hay.indexOf(t) > -1 || (t.length > 4 && hay.indexOf(t.replace(/(en|n|e|s)$/, '')) > -1); });
        }
        li.hidden = !ok;
        if (ok && slug && !li.hasAttribute('data-editorial')) { shown += 1; }
      });
      var firstSec = null;
      $$('.kn-section').forEach(function (sec) {
        var any = $$('li', sec).some(function (li) { return !li.hidden; });
        sec.hidden = !any;
        sec.classList.remove('is-first');
        if (any && !firstSec) { firstSec = sec; }
      });
      if (firstSec) { firstSec.classList.add('is-first'); }
      document.body.classList.toggle('is-favview', active === 'favoriten');
      $$('.fav-remove').forEach(function (b) { b.hidden = active !== 'favoriten'; });
      if (count) {
        count.textContent = shown + (shown === 1 ? ' Rezept' : ' Rezepte');
        if (active === 'favoriten' && shown === 0) { count.textContent = 'Noch keine Favoriten. Tippe auf einer Rezeptseite auf „Merken“.'; }
      }
    }
    chips.forEach(function (c) {
      c.addEventListener('click', function () {
        active = c.getAttribute('data-filter');
        chips.forEach(function (x) { x.setAttribute('aria-pressed', x === c ? 'true' : 'false'); x.classList.toggle('is-active', x === c); });
        run();
      });
    });
    input.addEventListener('input', run);
    var favChip = chips.filter(function (c) { return c.getAttribute('data-filter') === 'favoriten'; })[0];
    if (location.hash === '#favoriten' && favChip) { favChip.click(); return; }
    run();
  }


  /* ---------------------------------------------------------- Vorratsküche (Akkordeon + Einkaufsliste) */
  function initPantry() {
    var root = $('[data-pantry]');
    if (!root) { return; }
    var rows = $$('.pitems li', root), groups = $$('.acc__item', root);
    function paint() {
      var names = shopExtras().map(function (x) { return x.n; });
      rows.forEach(function (li) {
        var on = names.indexOf(li.getAttribute('data-name')) > -1, b = $('[data-add]', li);
        b.setAttribute('aria-pressed', on ? 'true' : 'false');
        b.classList.toggle('is-on', on);
        $('.pbtn__plus', b).textContent = on ? '✓' : '+';
        $('.pbtn__txt', b).textContent = on ? 'Auf der Liste' : 'Liste';
      });
      groups.forEach(function (g) {
        var ab = $('[data-addall]', g), lis2 = $$('.pitems li', g);
        var allOn2 = lis2.every(function (li) { return names.indexOf(li.getAttribute('data-name')) > -1; });
        ab.textContent = allOn2 ? 'Alle von der Einkaufsliste nehmen' : 'Alle ' + ab.getAttribute('data-gname') + ' auf die Einkaufsliste';
        ab.setAttribute('aria-pressed', allOn2 ? 'true' : 'false');
        var boxes = $$('input[type="checkbox"]', g), have = boxes.filter(function (c) { return c.checked; }).length;
        $('[data-count]', g).textContent = have + ' von ' + boxes.length;
      });
      var sc = $('[data-shopcount]'), total = shopSlugs().length + shopExtras().length;
      if (sc) { sc.textContent = total ? '(' + total + ')' : ''; }
    }
    function add(li, a) {
      var n = li.getAttribute('data-name');
      if (!a.some(function (x) { return x.n === n; })) { a.push({ n: n, c: li.getAttribute('data-cat') }); }
      return a;
    }
    root.addEventListener('click', function (e) {
      var b = e.target.closest('[data-add]'), all = e.target.closest('[data-addall]');
      if (b) {
        var li = b.closest('li'), n = li.getAttribute('data-name'), a = shopExtras();
        if (a.some(function (x) { return x.n === n; })) { a = a.filter(function (x) { return x.n !== n; }); } else { a = add(li, a); }
        saveExtras(a); paint();
      } else if (all) {
        var lis = $$('.pitems li', all.closest('.acc__item')), a2 = shopExtras();
        var names2 = a2.map(function (x) { return x.n; });
        var allOn = lis.every(function (li) { return names2.indexOf(li.getAttribute('data-name')) > -1; });
        if (allOn) {
          var gone = lis.map(function (li) { return li.getAttribute('data-name'); });
          a2 = a2.filter(function (x) { return gone.indexOf(x.n) < 0; });
        } else { lis.forEach(function (li) { a2 = add(li, a2); }); }
        saveExtras(a2); paint();
      }
    });
    root.addEventListener('change', paint);
    /* nur eine Gruppe gleichzeitig offen */
    root.addEventListener('toggle', function (e) {
      if (e.target.open) { groups.forEach(function (g) { if (g !== e.target) { g.open = false; } }); }
    }, true);
    window.addEventListener('storage', paint);
    paint();
  }

  /* ---------------------------------------------------------- Lexikon (Suche) */
  function initLexi() {
    var root = $('[data-lexi]'), q = $('[data-lexq]');
    if (!root || !q) { return; }
    var none = $('[data-lexnone]'), items = $$('.lexi', root), letters = $$('[data-letter]', root);
    var fold = function (t) { return t.toLowerCase().replace(/ß/g, 'ss').normalize('NFD').replace(/[̀-ͯ]/g, '').replace(/ae/g, 'a').replace(/oe/g, 'o').replace(/ue/g, 'u'); };
    var hay = items.map(function (i) { return fold(i.textContent); });
    function run() {
      var toks = fold(q.value).split(/\s+/).filter(Boolean), shown = 0;
      items.forEach(function (it, i) {
        var ok = toks.every(function (t) { return hay[i].indexOf(t) > -1 || (t.length > 4 && hay[i].indexOf(t.replace(/(en|n|e|s)$/, '')) > -1); });
        it.hidden = !ok;
        if (ok) { shown++; }
      });
      letters.forEach(function (l) {
        var el = l.nextElementSibling, any = false;
        while (el && !el.hasAttribute('data-letter')) { if (!el.hidden) { any = true; } el = el.nextElementSibling; }
        l.hidden = !any;
      });
      none.hidden = shown > 0;
    }
    q.addEventListener('input', run);
  }

  /* ---------------------------------------------------------- Schriftgröße (3 Stufen, gilt im ganzen Buch) */
  function initFontSize() {
    if (IS_COVER) { return; }
    var btn = document.createElement('button');
    btn.type = 'button';
    btn.className = 'fs-toggle';
    btn.innerHTML = 'A<span aria-hidden="true">a</span>';
    function paint() {
      var v = get('fs') || '1';
      document.documentElement.setAttribute('data-fs', v);
      btn.setAttribute('data-level', v);
      btn.setAttribute('aria-label', 'Schriftgröße ändern, Stufe ' + v + ' von 3');
      btn.title = 'Schriftgröße: Stufe ' + v + ' von 3';
    }
    btn.addEventListener('click', function () {
      set('fs', String((parseInt(get('fs') || '1', 10) % 3) + 1));
      paint();
    });
    paint();
    document.body.appendChild(btn);
  }

  /* ---------------------------------------------------------- Rezept-Werkzeuge: Kochmodus, Wochenplan, Drucken */
  function mkTool(label) {
    var b = document.createElement('button');
    b.type = 'button';
    b.className = 'tool';
    b.textContent = label;
    return b;
  }

  function initRecipeTools(rec) {
    var tools = $('.tools', rec);
    if (!tools) { return; }
    var more = document.createElement('div');
    more.className = 'tools tools--more';
    more.setAttribute('role', 'group');
    more.setAttribute('aria-label', 'Weitere Werkzeuge');
    tools.parentNode.insertBefore(more, tools.nextSibling);
    initCookMode(rec, more);
    initPlanAdd(rec, more);
    var pr = mkTool('Drucken');
    pr.setAttribute('aria-label', 'Rezept drucken oder als PDF speichern');
    pr.addEventListener('click', function () { window.print(); });
    more.appendChild(pr);
    /* Abschlussgruß, nur im Ausdruck sichtbar */
    var sign = document.createElement('div');
    sign.className = 'print-sign';
    sign.setAttribute('aria-hidden', 'true');
    sign.innerHTML = '<p class="print-sign__hi">Lass es dir schmecken</p><p class="print-sign__name">Deine Martina</p>';
    var tip = $('aside.tip', rec);
    if (tip) { tip.parentNode.insertBefore(sign, tip.nextSibling); } else { rec.appendChild(sign); }
  }

  function stepParts(li) {
    var body = li.querySelector('span:last-child');
    var c = body.cloneNode(true);
    var st = c.querySelector('strong');
    var title = st ? st.textContent.replace(/:\s*$/, '') : '';
    if (st) { st.parentNode.removeChild(st); }
    $$('.timer-row', c).forEach(function (t) { t.parentNode.removeChild(t); });
    return { title: title, text: c.textContent.replace(/\s+/g, ' ').trim() };
  }

  function initCookMode(rec, bar) {
    var steps = $$('.ritual > li', rec);
    if (!steps.length) { return; }
    var btn = mkTool('Kochmodus');
    btn.setAttribute('aria-label', 'Kochmodus starten: Schritt für Schritt, Bildschirm bleibt an');
    bar.appendChild(btn);
    var recipeTitle = ($('h1', rec) || {}).textContent || '';
    var ov = null, idx = 0, lock = null, sx = 0, sy = 0;

    function wake() {
      if (!ov || !navigator.wakeLock || document.visibilityState !== 'visible') { return; }
      navigator.wakeLock.request('screen').then(function (l) { lock = l; }).catch(function () { /* nicht unterstützt */ });
    }
    function onVis() { if (ov && document.visibilityState === 'visible') { wake(); } }
    function onKey(e) {
      if (!ov) { return; }
      if (e.key === 'Escape') { close(); }
      else if (e.key === 'ArrowRight') { e.preventDefault(); move(1); }
      else if (e.key === 'ArrowLeft') { e.preventDefault(); move(-1); }
    }
    function render() {
      var p = stepParts(steps[idx]);
      $('.cook__progress', ov).textContent = 'Schritt ' + (idx + 1) + ' von ' + steps.length;
      $('.cook__step', ov).textContent = p.title;
      $('.cook__step', ov).hidden = !p.title;
      $('.cook__text', ov).textContent = p.text;
      var tw = $('.cook__timers', ov);
      tw.innerHTML = '';
      L.findDurations(p.text).forEach(function (d) {
        var b = document.createElement('button');
        b.type = 'button';
        b.className = 'timer-btn';
        b.innerHTML = ICON.clock + '<span>Timer ' + d.label + '</span>';
        b.addEventListener('click', function () { startTimer((p.title || 'Schritt ' + (idx + 1)) + ' · ' + d.label, d.seconds); });
        tw.appendChild(b);
      });
      $('[data-cook="prev"]', ov).disabled = idx === 0;
      $('[data-cook="next"]', ov).textContent = idx === steps.length - 1 ? 'Fertig' : 'Weiter';
      $('.cook__body', ov).scrollTop = 0;
    }
    function move(d) {
      if (idx + d >= steps.length) { close(); return; }
      idx = Math.max(0, idx + d);
      render();
    }
    function open() {
      ov = document.createElement('div');
      ov.className = 'cook';
      ov.setAttribute('role', 'dialog');
      ov.setAttribute('aria-modal', 'true');
      ov.setAttribute('aria-label', 'Kochmodus: ' + recipeTitle);
      var out = $('.portions output', rec), lbl = rec.getAttribute('data-label') || 'Portionen';
      var ing = $('.elements', rec) ? $('.elements', rec).cloneNode(true) : null;
      if (ing) {
        $$('li', ing).forEach(function (li) { li.removeAttribute('role'); li.removeAttribute('tabindex'); li.removeAttribute('aria-checked'); li.classList.remove('is-tick'); });
      }
      ov.innerHTML =
        '<div class="cook__head"><span class="cook__title"></span><button type="button" class="cook__close" data-cook="close">Schließen</button></div>' +
        '<div class="cook__body"><p class="cook__progress" aria-live="polite"></p><h2 class="cook__step"></h2><p class="cook__text"></p><div class="cook__timers"></div>' +
        '<details class="cook__ing"><summary></summary></details></div>' +
        '<div class="cook__nav"><button type="button" class="cook__btn" data-cook="prev">Zurück</button><button type="button" class="cook__btn cook__btn--main" data-cook="next">Weiter</button></div>';
      $('.cook__title', ov).textContent = recipeTitle;
      $('.cook__ing summary', ov).textContent = 'Zutaten' + (out ? ' für ' + out.textContent + ' ' + lbl : '');
      if (ing) { $('.cook__ing', ov).appendChild(ing); } else { $('.cook__ing', ov).hidden = true; }
      ov.addEventListener('click', function (e) {
        var a = e.target.closest && e.target.closest('[data-cook]');
        if (!a) { return; }
        var k = a.getAttribute('data-cook');
        if (k === 'close') { close(); } else { move(k === 'next' ? 1 : -1); }
      });
      ov.addEventListener('touchstart', function (e) { if (e.touches.length === 1) { sx = e.touches[0].clientX; sy = e.touches[0].clientY; } }, { passive: true });
      ov.addEventListener('touchend', function (e) {
        if (!e.changedTouches.length || (e.target.closest && e.target.closest('.cook__ing'))) { return; }
        var dx = e.changedTouches[0].clientX - sx, dy = e.changedTouches[0].clientY - sy;
        if (Math.abs(dx) > 70 && Math.abs(dx) > Math.abs(dy) * 2) { move(dx < 0 ? 1 : -1); }
      }, { passive: true });
      document.body.appendChild(ov);
      document.body.classList.add('is-cooking');
      document.addEventListener('keydown', onKey);
      document.addEventListener('visibilitychange', onVis);
      idx = 0;
      render();
      wake();
      $('[data-cook="next"]', ov).focus();
    }
    function close() {
      if (!ov) { return; }
      document.removeEventListener('keydown', onKey);
      document.removeEventListener('visibilitychange', onVis);
      if (lock) { lock.release().catch(function () {}); lock = null; }
      ov.parentNode.removeChild(ov);
      ov = null;
      document.body.classList.remove('is-cooking');
      btn.focus();
    }
    btn.addEventListener('click', open);
  }

  /* ---------------------------------------------------------- Rezept in den Wochenplan */
  var PLAN_PAGE = 'bonus-wochenplan.html';
  var DAYS = [['mo', 'Montag'], ['di', 'Dienstag'], ['mi', 'Mittwoch'], ['do', 'Donnerstag'], ['fr', 'Freitag'], ['sa', 'Samstag'], ['so', 'Sonntag']];
  var MEALS = [['fruehstueck', 'Frühstück'], ['mittag', 'Mittag'], ['abend', 'Abend']];
  function planGet(field) { try { return localStorage.getItem('atelier-book:' + PLAN_PAGE + ':' + field) || ''; } catch (e) { return ''; } }
  function planSet(field, v) { try { localStorage.setItem('atelier-book:' + PLAN_PAGE + ':' + field, v); } catch (e) { /* ignorieren */ } }
  function planLink(field) { try { return JSON.parse(get('wplan:' + field) || 'null'); } catch (e) { return null; } }

  function initPlanAdd(rec, bar) {
    var slug = rec.getAttribute('data-recipe');
    var title = ($('h1', rec) || {}).textContent || '';
    var btn = mkTool('In den Wochenplan');
    bar.appendChild(btn);
    var dlg = null;
    function slotLabel(f) { var v = planGet(f); return v ? ' (belegt: ' + v + ')' : ''; }
    function open() {
      dlg = document.createElement('div');
      dlg.className = 'wp';
      dlg.setAttribute('role', 'dialog');
      dlg.setAttribute('aria-modal', 'true');
      dlg.setAttribute('aria-labelledby', 'wp-h');
      var dayOpts = DAYS.map(function (d) { return '<option value="' + d[0] + '">' + d[1] + '</option>'; }).join('');
      dlg.innerHTML =
        '<div class="wp__box"><p class="meta" id="wp-h">In den Wochenplan</p><p class="wp__title"></p>' +
        '<label class="wp__field"><span>Tag</span><select data-wp="day">' + dayOpts + '</select></label>' +
        '<label class="wp__field"><span>Mahlzeit</span><select data-wp="meal"></select></label>' +
        '<p class="wp__note" aria-live="polite"></p>' +
        '<div class="wp__actions"><button type="button" class="tool" data-wp="cancel">Abbrechen</button><button type="button" class="tool tool--main" data-wp="ok">Eintragen</button></div></div>';
      $('.wp__title', dlg).textContent = title;
      var day = $('[data-wp="day"]', dlg), meal = $('[data-wp="meal"]', dlg), note = $('.wp__note', dlg);
      function fillMeals() {
        var keep = meal.value || 'abend';
        meal.innerHTML = MEALS.map(function (m) { return '<option value="' + m[0] + '">' + m[1] + '</option>'; }).join('');
        $$('option', meal).forEach(function (o) { o.textContent += slotLabel(day.value + '-' + o.value); });
        meal.value = keep;
        var cur = planGet(day.value + '-' + meal.value);
        note.textContent = cur ? '„' + cur + '“ wird ersetzt.' : '';
      }
      day.addEventListener('change', fillMeals);
      meal.addEventListener('change', fillMeals);
      fillMeals();
      dlg.addEventListener('click', function (e) {
        var k = e.target.getAttribute && e.target.getAttribute('data-wp');
        if (e.target === dlg || k === 'cancel') { close(); return; }
        if (k === 'ok') {
          var f = day.value + '-' + meal.value;
          planSet(f, title);
          set('wplan:' + f, JSON.stringify({ s: slug, t: title }));
          $('.wp__box', dlg).innerHTML = '<p class="meta">Eingetragen</p><p class="wp__title"></p><p class="wp__note"></p>' +
            '<div class="wp__actions"><button type="button" class="tool" data-wp="cancel">Schließen</button><a class="tool tool--main" href="' + PLAN_PAGE + '">Wochenplan ansehen</a></div>';
          $('.wp__title', dlg).textContent = title;
          $('.wp__note', dlg).textContent = DAYS.filter(function (d) { return d[0] === day.value; })[0][1] + ', ' + MEALS.filter(function (m) { return m[0] === meal.value; })[0][1];
          $('[data-wp="cancel"]', dlg).focus();
        }
      });
      dlg.addEventListener('keydown', function (e) { if (e.key === 'Escape') { close(); } });
      document.body.appendChild(dlg);
      day.focus();
    }
    function close() { if (dlg) { dlg.parentNode.removeChild(dlg); dlg = null; btn.focus(); } }
    btn.addEventListener('click', open);
  }

  /* Auf der Wochenplan-Seite: eingetragene Rezepte als Link, alle auf die Einkaufsliste */
  function initPlanPage() {
    var plan = $('.plan');
    if (PAGE !== PLAN_PAGE || !plan) { return; }
    var cells = [];
    $$('.plan__row input[data-persist]', plan).forEach(function (inp) {
      var f = inp.getAttribute('data-persist');
      var cell = document.createElement('span');
      cell.className = 'plan__cell';
      inp.parentNode.insertBefore(cell, inp);
      cell.appendChild(inp);
      var a = document.createElement('a');
      a.className = 'plan__go';
      a.textContent = 'Rezept';
      cell.appendChild(a);
      function paint() {
        var l = planLink(f);
        var ok = !!(l && l.s && inp.value === l.t);
        a.hidden = !ok;
        cell.classList.toggle('has-recipe', ok);
        if (ok) { a.href = 'rezept-' + l.s + '.html'; a.setAttribute('aria-label', l.t + ' öffnen'); }
      }
      inp.addEventListener('input', paint);
      paint();
      cells.push({ f: f, inp: inp });
    });
    var box = document.createElement('div');
    box.className = 'plan__shop';
    box.innerHTML = '<button type="button" class="tool">Alle Rezepte dieser Woche auf die Einkaufsliste</button><p class="plan__msg" aria-live="polite"></p>';
    plan.parentNode.insertBefore(box, plan.nextSibling);
    var msg = $('.plan__msg', box);
    $('button', box).addEventListener('click', function () {
      var slugs = [];
      cells.forEach(function (c) { var l = planLink(c.f); if (l && l.s && c.inp.value === l.t && slugs.indexOf(l.s) < 0) { slugs.push(l.s); } });
      if (!slugs.length) {
        msg.textContent = 'Im Plan steht noch kein Rezept aus dem Buch. Trage Rezepte über „In den Wochenplan“ auf der Rezeptseite ein.';
        return;
      }
      var a = shopSlugs();
      slugs.forEach(function (s) { if (a.indexOf(s) < 0) { a.push(s); } });
      saveShop(a);
      msg.innerHTML = '';
      msg.appendChild(document.createTextNode(slugs.length + (slugs.length === 1 ? ' Rezept ist' : ' Rezepte sind') + ' auf der Einkaufsliste. '));
      var go = document.createElement('a');
      go.href = 'bonus-einkaufsliste.html';
      go.textContent = 'Einkaufsliste ansehen';
      msg.appendChild(go);
    });
  }

  /* ---------------------------------------------------------- Einkaufsliste teilen */
  function listText(items) {
    var lines = ['Einkaufsliste', ''];
    CATS.forEach(function (cat) {
      var l = items.filter(function (x) { return x.cat === cat; });
      if (!l.length) { return; }
      lines.push(cat);
      l.forEach(function (x) { lines.push('- ' + x.name + (x.text ? ' (' + x.text + ')' : '')); });
      lines.push('');
    });
    return lines.join('\n').trim();
  }
  function listUrl(items) {
    var g = [];
    CATS.forEach(function (cat) {
      var l = items.filter(function (x) { return x.cat === cat; }).map(function (x) { return x.text ? [x.name, x.text] : [x.name]; });
      if (l.length) { g.push([cat, l]); }
    });
    var b64 = btoa(unescape(encodeURIComponent(JSON.stringify({ v: 1, g: g })))).replace(/\+/g, '-').replace(/\//g, '_').replace(/=+$/, '');
    return new URL('liste.html', location.href).href.split('#')[0] + '#' + b64;
  }
  function copyText(t) {
    if (navigator.clipboard && navigator.clipboard.writeText) { return navigator.clipboard.writeText(t); }
    return new Promise(function (ok, fail) {
      var ta = document.createElement('textarea');
      ta.value = t; ta.setAttribute('readonly', ''); ta.style.position = 'fixed'; ta.style.opacity = '0';
      document.body.appendChild(ta); ta.select();
      try { if (document.execCommand('copy')) { ok(); } else { fail(); } } catch (e) { fail(); }
      document.body.removeChild(ta);
    });
  }

  /* ---------------------------------------------------------- Startbildschirm-Hinweis (einmalig, nur Handy/Tablet, im Inhalt) */
  var installEvt = null;
  window.addEventListener('beforeinstallprompt', function (e) { e.preventDefault(); installEvt = e; });
  function initInstallHint() {
    if (PAGE !== 'inhalt.html' || get('installhint') === '1') { return; }
    var standalone = (window.matchMedia && window.matchMedia('(display-mode: standalone)').matches) || window.navigator.standalone === true;
    var touch = (window.matchMedia && window.matchMedia('(pointer: coarse)').matches) || navigator.maxTouchPoints > 1;
    if (standalone || !touch) { return; }
    var ios = /iP(hone|ad|od)/.test(navigator.userAgent) || (/Macintosh/.test(navigator.userAgent) && navigator.maxTouchPoints > 1);
    var bar = document.createElement('div');
    bar.className = 'install-hint';
    bar.setAttribute('role', 'note');
    var txt = ios
      ? 'Tipp: Lege die Edition auf deinen Startbildschirm. In Safari auf das Teilen-Symbol tippen, dann auf „Zum Home-Bildschirm“. So öffnet sie sich wie eine App, auch ohne Internet.'
      : 'Tipp: Lege die Edition auf deinen Startbildschirm. Im Browser-Menü auf „App installieren“ oder „Zum Startbildschirm hinzufügen“ tippen. So öffnet sie sich wie eine App, auch ohne Internet.';
    bar.innerHTML = '<p class="install-hint__txt"></p><div class="install-hint__actions"></div>';
    $('.install-hint__txt', bar).textContent = txt;
    var acts = $('.install-hint__actions', bar);
    function done() { set('installhint', '1'); if (bar.parentNode) { bar.parentNode.removeChild(bar); } }
    if (!ios) {
      var ins = document.createElement('button');
      ins.type = 'button'; ins.className = 'install-hint__btn'; ins.textContent = 'Installieren'; ins.hidden = !installEvt;
      ins.addEventListener('click', function () { if (installEvt) { installEvt.prompt(); installEvt.userChoice.then(done, done); } });
      window.addEventListener('beforeinstallprompt', function () { ins.hidden = false; });
      acts.appendChild(ins);
    }
    var ok = document.createElement('button');
    ok.type = 'button'; ok.className = 'install-hint__btn'; ok.textContent = 'Verstanden';
    ok.addEventListener('click', done);
    acts.appendChild(ok);
    document.body.appendChild(bar);
  }

  /* ---------------------------------------------------------- Start */
  function init() {
    initTheme();
    initClose();
    initScrollButtons();
    initPaging();
    var rec = $('[data-recipe]');
    initFontSize();
    if (rec && rec.classList.contains('split__body')) { initFav(rec); initShopButton(rec); initChecks(rec); initTimers(rec); initRecipeTools(rec); }
    initPlanPage();
    initInstallHint();
    initShopList();
    initPantry();
    initLexi();
    initTabs();
    $$('[data-recipe]').forEach(function (r) { initPortions(r); });
    initFilter();
    restoreTimer();
    if ('serviceWorker' in navigator && /^https?:$/.test(location.protocol)) {
      navigator.serviceWorker.register('sw.js').catch(function () { /* Offline-Modus nicht verfügbar */ });
    }
  }
  if (document.readyState === 'loading') { document.addEventListener('DOMContentLoaded', init); } else { init(); }
})();
