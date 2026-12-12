<?php
/*
  Vorlage für die Konfiguration.
  Server (IONOS): als private/config.php ablegen, also NEBEN public/, nicht darin.
  Lokal: als api/config.php (liegt nicht in Git). Zugangsdaten nie ins Repo.
*/
return [
    // Öffentliche Adresse der Edition, ohne Schrägstrich am Ende.
    // Ohne Edition-Ordner. Lokal: http://localhost:8766 · Vorschau: https://vorschau.atelierforfood.de · Live: https://edition.atelierforfood.de
    'base_url' => 'http://localhost:8766',

    // Editionen: Kürzel = Ordnername unter public/ (https://…/winter/). Ein Konto gilt für alle,
    // freigeschaltet wird je Edition. storage_prefix: Vorsilbe der gespeicherten Daten im Browser
    // (jede Edition braucht eine eigene; Winter behält „atelier-book:“).
    'editions' => [
        'winter' => [
            'title'          => 'Winter-Edition',
            'label'          => 'Winter · Edition 01',
            'code_prefix'    => 'WINTER',
            'storage_prefix' => 'atelier-book:',
        ],
    ],
    // Datenbank. Lokal SQLite (Datei außerhalb des Webordners empfohlen), auf IONOS MySQL.
    'db' => [
        'dsn'  => 'sqlite:' . __DIR__ . '/_data/edition.sqlite',
        // 'dsn' => 'mysql:host=DBHOST;dbname=DBNAME;charset=utf8mb4',
        'user' => null,
        'pass' => null,
    ],

    // Mailversand. 'file' schreibt Mails nur nach api/_data/mails/ (zum Testen), 'smtp' verschickt echt.
    'mail' => [
        'mode'      => 'file',
        'host'      => 'smtp.ionos.de',
        'port'      => 587,            // 587 = STARTTLS, 465 = SSL
        'user'      => 'info@atelierforfood.de',
        'pass'      => '',
        'from'      => 'info@atelierforfood.de',
        'from_name' => 'Atelier for Food',
    ],

    // Langer Zufallswert, z. B. bin2hex(random_bytes(32)). Schützt Tokens und Codes.
    'secret' => 'BITTE-ERSETZEN',

    // Schlüssel für die Verwaltung (Käufer anlegen, Geschenk erzeugen, sperren), bis alfima angebunden ist.
    'admin_key' => 'BITTE-ERSETZEN',

    'link_minutes'  => 30,     // Gültigkeit des Anmelde-Links (selbst angefordert)
    'welcome_link_days' => 7,  // Gültigkeit des Links in Willkommens- und Geschenk-Mail
    'session_days'  => 400,    // Wie lange ein Gerät angemeldet bleibt
    'max_devices'   => 2,

    // Verkaufsseite (derzeit nicht verlinkt).
    'shop_url' => 'https://www.atelierforfood.de',

    // Cookies nur über HTTPS senden. Lokal false, auf IONOS true.
    'secure_cookies' => false,
];
