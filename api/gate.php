<?php
/*
  Das Tor: liefert die Seiten einer Edition nur an angemeldete Geräte mit Freischaltung aus.
  Ohne Anmeldung (oder ohne diese Edition) geht es zu /<edition>/tor.html.
  Aufruf über die .htaccess im Ordner der Edition (IONOS) bzw. api/dev-router.php (lokal):
  /api/gate.php?e=winter&f=seite.html
*/
declare(strict_types=1);
require __DIR__ . '/lib/bootstrap.php';

$ed = edition_key($_GET['e'] ?? '');
$f = (string) ($_GET['f'] ?? 'index.html');
if ($f === '' || $f === '/') { $f = 'index.html'; }
// Nur einfache Dateinamen im Ordner der Edition, keine Pfade.
if (!$ed || !preg_match('/^[a-z0-9][a-z0-9\-]*\.html$/', $f)) { http_response_code(404); exit('Nicht gefunden'); }
$file = edition($ed)['dir'] . '/' . $f;
if (!is_file($file)) { http_response_code(404); exit('Nicht gefunden'); }

$s = current_session();
if (!$s || !has_edition((int) $s['customer_id'], $ed)) {
    header('Cache-Control: no-store');
    header('Location: ' . edition_url($ed) . '/tor.html', true, 302);
    exit;
}

header('Content-Type: text/html; charset=utf-8');
header('Cache-Control: private, no-cache');
header('X-Robots-Tag: noindex');
readfile($file);
