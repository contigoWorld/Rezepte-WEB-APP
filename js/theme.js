/*
  EAT SMART. AGE SLOW. – Winter-Edition (Atelier for Food)
  Technische Konzeption und Entwicklung: Stefan Schlegel, contigo World (www.contigo.world)
  © 2026 Stefan Schlegel. Alle Rechte vorbehalten. Weitergabe oder Nutzung nur mit schriftlicher Zustimmung.
*/
/* Wird im <head> geladen: merkt sich die Wahl (hell/dunkel). Das Cover bleibt immer dunkel gestaltet. */
(function () {
  try {
    var name = location.pathname.split('/').pop();
    if (name === '' || name === 'index.html' || name.indexOf('cover-variante') === 0) { document.documentElement.style.backgroundColor = '#121212'; return; }
    document.documentElement.setAttribute('data-fs', localStorage.getItem('atelier-book:fs') || '1');
    var t = localStorage.getItem('atelier-book:theme');
    document.documentElement.setAttribute('data-theme', t === 'light' ? 'light' : 'dark');
  } catch (e) { /* ohne Speicher: Seitendesign */ }
})();
