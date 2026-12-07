# Atelier for Food – „Eat smart. Age slow."

Web-E-Book (PWA, Deutsch), Edition „Wärme" / Édition 01. Exklusive Rezeptedition von **Martina Caldi**, Konzept und Design: **Stefan Schlegel**.
Anspruch: Michelin-Gefühl, ruhig, nicht überladen, ein erzählerischer roter Faden. Der Nutzer kommuniziert auf Deutsch. Bei Unklarheiten nachfragen. Keine Emojis. Keine erfundenen Fakten (Longevity-Tipps müssen belegbar sein).

Remote: https://github.com/contigoWorld/Rezepte-WEB-APP.git (Branch `main`). Pushen nur nach ausdrücklichem „Ja" des Nutzers.

## Struktur

Statisches Multi-Page-HTML, kein Build-Schritt im Projekt.

- `index.html` Cover, `motto.html`, `vorwort.html`, `philosophie.html`, `anleitung.html`, `inhalt.html` (Inhalt mit Suche/Filter), `abschluss.html`, `impressum.html`
- `kapitel-1..4.html` Kapitelöffner; `rezept-*.html` 29 Rezeptseiten; `wissen-longevity.html`; `bonus-*.html` (Einkaufsliste, Lexikon, Vorratsliste, Wochenplan, Wochenritual)
- `css/design-system.css`: nur am Ende erweitern, die letzten Regeln gewinnen
- `js/app.js` alle Verhalten (Navigation, Suche in `initFilter`, Timer, Merken, Theme); `js/lib.js` Helfer (`scaleQty`, `findDurations`); `js/recipes-data.js` Einkaufslisten-Daten (`window.BOOK_RECIPES`)
- `sw.js` Service Worker (`VERSION`, `CORE`-Liste); Cache-Busting `?v=NN` an allen CSS/JS-Includes (aktuell 72)
- `images/`, `fonts/`, `icons/`, `manifest.webmanifest`, `IMAGE-MANIFEST.md`
- `_archive_unused/` (nicht in Git): entfernte Rezepte, Originalbilder/-texte, README
- `_tools/`: Hilfsskripte

### Kapitel und Rezepte (Reihenfolge verbindlich)
1. Frische & Klarheit (`kapitel-1`): purpur-salat, green-longevity, karotten-fenchel-salat, rainbow-salat, sellerie-wintersalat, dinkel-kuerbis-salat, auberginensalat
2. Farbe & Vielfalt (`kapitel-3`): kalettes-salat, radicchio-fenchel, ofen-rosenkohl, gefuellte-zucchini, brokkolisalat, rainbow-fusion, ruby-silk
3. Wärme & Tiefe (`kapitel-2`): farinata, rote-bete-gulasch, parmigiana-beluga, kohlrabi-suesskartoffel-curry, linsen-dal, comfort-soup, quinoa-pfanne, ribollita
4. Süße Momente (`kapitel-4`): brombeer-rote-bete-drink, longevity-confection, granatapfel-tart, blood-orange-cake, omega-glow, berry-glow (Chia-Pudding), amber-velvet

Die Dateinamen `kapitel-2`/`kapitel-3` sind gegenüber der Reihenfolge vertauscht; die Navigationskette (prev/next, Folio) wird in `js/app.js` aus einer `order`-Liste gebaut.

### Rezeptseite
`data-recipe`, `data-base`, `data-label`; Werkzeuge (Merken, Einkaufsliste); `.prep-time` (optional `.prep-time__extra`), `.portions`, `ul.elements` mit `li.elements__sub`, `ol.ritual` (Timer werden automatisch aus Zeitangaben erkannt), `aside.tip` mit „Longevity-Faktor" und optional „Gut zu wissen" (`span.meta.tip__kitchen`). Layouts: `.split`, `.opener`, `.blend`/`.blend--flat`, `.bs`.

### Suche
`inhalt.html`: `<li data-slug data-tags data-search>`. `fold()` normalisiert (klein, ß→ss, ohne Akzente, ae/oe/ue→a/o/u); alle Tokens müssen treffen, Endungen (en/n/e/s) werden bei Tokens > 4 Zeichen toleriert.

## Umgesetzt

- Finale Auswahl: 4 Kapitel, 29 Rezepte, eigene Bilder und Texte zugeordnet; Kapitelreihenfolge wie oben
- Benennungen: „Chia" (nicht „Quia"), gelbe Linsen im Linsen-Dal überall (Rezept, Zutaten, Bonus-Seiten)
- Vorwort: drei neue Portraits (Küche, Fenster, Garten) ohne Übergang (`blend--flat`)
- Longevity-Faktor (1–2 belegte Tipps) und „Gut zu wissen" auf allen 29 Rezepten, einheitlicher Aufbau
- Sechs neue Rezepte (Rainbow Fusion, Ruby & Silk, Blood Orange Cake, Omega Glow, Berry Glow, Amber Velvet) mit Zeiten, Faktor, Wissen
- Suche optimiert („Suppe" → 2, „Dessert" → 6, vegan, Frühstück, thai, chia …); Einkaufsliste mit Kategorien (Obst & Gemüse, Frische & Kühlregal, Tiefkühl, Vorrat & Gewürze)
- Dunkelmodus als Standard mit Hell/Dunkel-Umschalter; PWA mit Service Worker (`atelier-book-20261207-v72-texte`)
- Alles gepusht (Stand `d397eb4`), Repo sauber

## Offen

- **Zubereitungszeiten der 23 älteren Rezepte** stehen noch auf „XX" (nur die Tarte hat 30 Min.). Der Nutzer liefert eine Liste (Rezept, Minuten, ggf. Back-/Kühlzeit); nicht raten.
- **Review durch Martina**: Longevity-Profile, Intros, Zitate und Tipps der 7 früheren Rezepte (Quinoa-Pfanne, Ribollita, Granatapfel-Tarte, Rainbow-Salat, Sellerie-Wintersalat, Dinkel-Kürbis-Salat, Auberginensalat), Schreibschrift-Zitate und Schrittüberschriften der 6 neuen Rezepte, Amber-Velvet-Faktor, Longevity-Tipps der 23 älteren Rezepte. Portionen beim Rainbow-Salat (4) sind eine Annahme.
- Nicht geprüft: alle Seiten auf echtem iPhone, echte Touch-Wischgeste.

## Arbeitshinweise

- Nach Änderungen an CSS/JS die `?v=NN`-Nummer und `VERSION` in `sw.js` erhöhen, sonst sieht man alte Caches.
- `html, body { overflow-x: clip }`: horizontaler Überlauf wird versteckt; `scrollWidth` zeigt ihn nicht, stattdessen Element-Rects prüfen.
- 13 Rezeptseiten (die 6 neuen + 7 frühere) und `inhalt.html` wurden von einem Generator außerhalb des Projekts erzeugt (`build_recipes.py` im Scratchpad, nicht versioniert). Ein erneuter Lauf überschreibt manuelle Änderungen dort; Änderungen daher direkt in den HTML-Dateien machen und Inhalt/`recipes-data.js`/Suchbegriffe konsistent halten.
- Lokale Vorschau: statischer Server auf Port 8765 (`preview_start`, Name `ebook-static`).
