<?php
/*
  Das Tor: liefert die Seiten der Edition nur an angemeldete Geräte aus.
  Ohne Anmeldung geht es zur Startseite tor.html.
  Aufruf über .htaccess (IONOS) bzw. api/dev-router.php (lokal): gate.php?f=seite.html
*/
declare(strict_types=1);
require __DIR__ . '/lib/bootstrap.php';

$f = (string) ($_GET['f'] ?? 'index.html');
if ($f === '' || $f === '/') { $f = 'index.html'; }
// Nur einfache Dateinamen im Hauptordner, keine Pfade.
if (!preg_match('/^[a-z0-9][a-z0-9\-]*\.html$/', $f)) { http_response_code(404); exit('Nicht gefunden'); }
$file = dirname(__DIR__) . '/' . $f;
if (!is_file($file)) { http_response_code(404); exit('Nicht gefunden'); }

$base = rtrim((string) cfg('base_url'), '/');
if (!current_session()) {
    header('Cache-Control: no-store');
    header('Location: ' . $base . '/tor.html', true, 302);
    exit;
}

header('Content-Type: text/html; charset=utf-8');
header('Cache-Control: private, no-cache');
header('X-Robots-Tag: noindex');
readfile($file);
