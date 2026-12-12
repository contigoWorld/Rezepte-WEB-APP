<?php
/*
  Nur für die lokale Vorschau mit dem PHP-Server. Bildet den Server nach:
    /winter/…  = Projektordner (Seiten durch das Tor, siehe .htaccess)
    /api/…     = api/
  Start: php -S localhost:8766 api/dev-router.php
  Auf IONOS übernehmen das die .htaccess-Dateien. Diese Datei nicht hochladen.
*/
$path = rawurldecode(parse_url($_SERVER['REQUEST_URI'], PHP_URL_PATH));
$root = dirname(__DIR__);
$ed = 'winter';

function dev_404() { http_response_code(404); echo 'Nicht gefunden'; return true; }

if ($path === '/' || $path === '/' . $ed) { header('Location: /' . $ed . '/', true, 302); return true; }

// Gemeinsame Endpunkte unter /api/
if (strpos($path, '/api/') === 0) {
    if (preg_match('#^/api/[a-z\-]+\.php$#', $path) && $path !== '/api/dev-router.php'
        && !preg_match('#^/api/config#', $path) && is_file($root . $path)) {
        chdir(__DIR__);
        require $root . $path;
        return true;
    }
    return dev_404();
}

// Die Edition unter /winter/
if (strpos($path, '/' . $ed . '/') !== 0) { return dev_404(); }
$rel = substr($path, strlen($ed) + 2);
if (preg_match('#^(api/|_tools/|_archive_unused/|_fuer-martina/|_uebergabe/|\.git|\.claude|CLAUDE\.md)#', $rel)) { return dev_404(); }

$public = ['tor.html', 'einloesen.html', 'impressum.html', 'datenschutz.html', 'liste.html', 'konto.html'];
if ($rel === '' || preg_match('#^([a-z0-9][a-z0-9\-]*\.html)$#', $rel, $m)) {
    $f = $rel === '' ? 'index.html' : $m[1];
    if (!in_array($f, $public, true)) {
        $_GET['e'] = $ed;
        $_GET['f'] = $f;
        chdir(__DIR__);
        require __DIR__ . '/gate.php';
        return true;
    }
}

// Statische Datei aus dem Projektordner
$file = $root . '/' . $rel;
if (!is_file($file)) { return dev_404(); }
$types = ['html' => 'text/html; charset=utf-8', 'css' => 'text/css', 'js' => 'application/javascript',
          'json' => 'application/json', 'webmanifest' => 'application/manifest+json', 'svg' => 'image/svg+xml',
          'jpg' => 'image/jpeg', 'png' => 'image/png', 'woff2' => 'font/woff2', 'woff' => 'font/woff', 'ttf' => 'font/ttf'];
$ext = strtolower(pathinfo($file, PATHINFO_EXTENSION));
header('Content-Type: ' . ($types[$ext] ?? 'application/octet-stream'));
header('Content-Length: ' . filesize($file));
readfile($file);
return true;
