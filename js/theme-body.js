/*
  EAT SMART. AGE SLOW. – Winter-Edition (Atelier for Food)
  Technische Konzeption und Entwicklung: Stefan Schlegel, contigo World (www.contigo.world)
  © 2026 Stefan Schlegel. Alle Rechte vorbehalten. Weitergabe oder Nutzung nur mit schriftlicher Zustimmung.
*/
/* Steht direkt hinter <body>: Wer "hell" gewählt hat, sieht auch die dunklen Kapitel hell. Verhindert Aufblitzen. */
(function () {
  try {
    var b = document.body;
    if (b.classList.contains('is-dark')) { b.setAttribute('data-dark-default', '1'); }
    if (localStorage.getItem('atelier-book:theme') === 'light') { b.classList.remove('is-dark'); }
  } catch (e) { /* ohne Speicher: Seitendesign */ }
})();
