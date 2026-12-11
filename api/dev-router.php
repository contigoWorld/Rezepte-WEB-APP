<?php
/*
  Nur für die lokale Vorschau mit dem PHP-Server (bildet die .htaccess-Regeln nach):
    php -S localhost:8766 api/dev-router.php
  Auf IONOS übernimmt das die .htaccess. Diese Datei nicht hochladen.
*/
$path = rawurldecode(parse_url($_SERVER['REQUEST_URI'], PHP_URL_PATH));
$root = dirname(__DIR__);

// Interne Ordner und Dateien sperren.
if (preg_match('#^/(api/(lib|_data|assets)/|api/config|api/dev-router|_tools/|_archive_unused/|_fuer-martina/|_uebergabe/|\.git|CLAUDE\.md)#', $path)) {
    http_response_code(404);
    echo 'Nicht gefunden';
    return true;
}

$public = ['tor.html', 'einloesen.html', 'impressum.html', 'datenschutz.html', 'liste.html', 'konto.html'];
if ($path === '/' || preg_match('#^/([a-z0-9][a-z0-9\-]*\.html)$#', $path, $m)) {
    $f = $path === '/' ? 'index.html' : $m[1];
    if (!in_array($f, $public, true)) {
        $_GET['f'] = $f;
        chdir(__DIR__);
        require __DIR__ . '/gate.php';
        return true;
    }
}

if (preg_match('#^/api/[a-z\-]+\.php$#', $path) && is_file($root . $path)) {
    chdir(__DIR__);
    require $root . $path;
    return true;
}
return false; // statische Datei ausliefern
