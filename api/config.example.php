<?php
/*
  Vorlage für die Konfiguration. Kopieren nach api/config.php und ausfüllen.
  api/config.php liegt NICHT in Git (siehe .gitignore). Zugangsdaten nie ins Repo.
*/
return [
    // Öffentliche Adresse der Edition, ohne Schrägstrich am Ende.
    // Lokal: http://localhost:8766 · Vorschau: https://vorschau.atelierforfood.de/winter
    'base_url' => 'http://localhost:8766',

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

    // Wohin der Hinweis „Edition erhalten" auf dem Tor führt (Verkaufsseite, noch offen).
    'shop_url' => 'https://www.atelierforfood.de',

    // Cookies nur über HTTPS senden. Lokal false, auf IONOS true.
    'secure_cookies' => false,
];
