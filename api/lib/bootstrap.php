<?php
/*
  EAT SMART. AGE SLOW. – Winter-Edition (Atelier for Food)
  Technische Konzeption und Entwicklung: Stefan Schlegel, contigo World (www.contigo.world)
  © 2026 Stefan Schlegel. Alle Rechte vorbehalten.

  Grundlage für alle Endpunkte: Konfiguration, Datenbank, Sitzung, Antworten.
*/
declare(strict_types=1);

date_default_timezone_set('Europe/Berlin');
const SESSION_COOKIE = 'afs';
const SCHEMA_VERSION = 2; // erhöhen, wenn sich die Tabellen ändern

function cfg(?string $key = null)
{
    static $c = null;
    if ($c === null) {
        $file = config_file();
        if ($file === null) {
            http_response_code(500);
            exit('Konfiguration fehlt (private/config.php)');
        }
        $c = require $file;
    }
    return $key === null ? $c : ($c[$key] ?? null);
}

/* Lokal liegt die Konfiguration in api/config.php, auf IONOS in private/config.php neben public/. */
function config_file(): ?string
{
    foreach ([__DIR__ . '/../config.php', dirname(__DIR__, 3) . '/private/config.php'] as $f) {
        if (is_file($f)) { return $f; }
    }
    return null;
}

/* Ordner für Daten, die nicht öffentlich sein dürfen (Test-Mails, ggf. SQLite). */
function data_dir(): string
{
    $d = cfg('data_dir') ?: dirname((string) config_file()) . '/data';
    if (!is_dir($d)) { mkdir($d, 0700, true); }
    return $d;
}

/* ---------- Editionen ---------- */

/* Alle Editionen aus der Konfiguration: Kürzel => Angaben. */
function editions(): array
{
    return (array) (cfg('editions') ?: []);
}

/* Prüft ein Edition-Kürzel (z. B. „winter“) und gibt es zurück, sonst null. */
function edition_key($e): ?string
{
    $e = is_string($e) ? strtolower(trim($e)) : '';
    return ($e !== '' && preg_match('/^[a-z]{2,20}$/', $e) && isset(editions()[$e])) ? $e : null;
}

function edition(string $e): array
{
    $d = editions()[$e] ?? [];
    return $d + [
        'title'          => ucfirst($e) . '-Edition',
        'label'          => ucfirst($e) . ' · Edition 01',
        'code_prefix'    => strtoupper($e),
        'storage_prefix' => 'atelier-' . $e . ':',
        'dir'            => dirname(__DIR__, 2) . '/' . $e,
    ];
}

/* Öffentliche Adresse einer Edition, z. B. https://vorschau.atelierforfood.de/winter */
function edition_url(string $e): string
{
    return rtrim((string) cfg('base_url'), '/') . '/' . $e;
}

function first_edition(): string
{
    $k = array_keys(editions());
    return $k[0] ?? 'winter';
}

function db(): PDO
{
    static $pdo = null;
    if ($pdo) { return $pdo; }
    $d = cfg('db');
    if (strpos($d['dsn'], 'sqlite:') === 0) {
        $dir = dirname(substr($d['dsn'], 7));
        if (!is_dir($dir)) { mkdir($dir, 0700, true); }
    }
    $pdo = new PDO($d['dsn'], $d['user'], $d['pass'], [
        PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
        PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
    ]);
    if ($pdo->getAttribute(PDO::ATTR_DRIVER_NAME) === 'sqlite') {
        $pdo->exec('PRAGMA foreign_keys = ON');
    }
    // Tabellen legt der Server beim ersten Aufruf selbst an; danach merkt er sich das in data/.
    $mark = data_dir() . '/schema-' . SCHEMA_VERSION . '-' . substr(hash('sha256', $d['dsn']), 0, 8) . '.ok';
    if (!is_file($mark)) {
        migrate($pdo);
        @file_put_contents($mark, date('c'));
    }
    return $pdo;
}

function migrate(PDO $pdo): void
{
    $sqlite = $pdo->getAttribute(PDO::ATTR_DRIVER_NAME) === 'sqlite';
    $id = $sqlite ? 'INTEGER PRIMARY KEY AUTOINCREMENT' : 'INT UNSIGNED AUTO_INCREMENT PRIMARY KEY';
    $ref = $sqlite ? 'INTEGER' : 'INT UNSIGNED';
    $txt = $sqlite ? 'TEXT' : 'MEDIUMTEXT';
    $tail = $sqlite ? '' : ' ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci';
    $stmts = [
        "CREATE TABLE IF NOT EXISTS customers (
            id $id,
            email VARCHAR(190) NOT NULL UNIQUE,
            firstname VARCHAR(100) NULL,
            status VARCHAR(20) NOT NULL DEFAULT 'active',
            created_at BIGINT NOT NULL,
            revoked_at BIGINT NULL
        )$tail",
        "CREATE TABLE IF NOT EXISTS entitlements (
            id $id,
            customer_id $ref NOT NULL,
            edition VARCHAR(20) NOT NULL,
            source VARCHAR(20) NOT NULL DEFAULT 'purchase',
            order_ref VARCHAR(100) NULL,
            amount_cents INT NULL,
            created_at BIGINT NOT NULL,
            revoked_at BIGINT NULL,
            UNIQUE (customer_id, edition),
            FOREIGN KEY (customer_id) REFERENCES customers(id) ON DELETE CASCADE
        )$tail",
        "CREATE TABLE IF NOT EXISTS login_tokens (
            id $id,
            customer_id $ref NOT NULL,
            edition VARCHAR(20) NOT NULL,
            token_hash CHAR(64) NOT NULL UNIQUE,
            created_at BIGINT NOT NULL,
            expires_at BIGINT NOT NULL,
            used_at BIGINT NULL,
            FOREIGN KEY (customer_id) REFERENCES customers(id) ON DELETE CASCADE
        )$tail",
        "CREATE TABLE IF NOT EXISTS devices (
            id $id,
            customer_id $ref NOT NULL,
            session_hash CHAR(64) NOT NULL UNIQUE,
            label VARCHAR(100) NOT NULL,
            created_at BIGINT NOT NULL,
            last_seen_at BIGINT NOT NULL,
            revoked_at BIGINT NULL,
            FOREIGN KEY (customer_id) REFERENCES customers(id) ON DELETE CASCADE
        )$tail",
        "CREATE TABLE IF NOT EXISTS gifts (
            id $id,
            code VARCHAR(40) NOT NULL UNIQUE,
            edition VARCHAR(20) NOT NULL,
            buyer_email VARCHAR(190) NOT NULL,
            buyer_name VARCHAR(100) NULL,
            order_ref VARCHAR(100) NULL,
            amount_cents INT NULL,
            status VARCHAR(20) NOT NULL DEFAULT 'open',
            created_at BIGINT NOT NULL,
            redeemed_at BIGINT NULL,
            redeemed_customer_id $ref NULL
        )$tail",
        "CREATE TABLE IF NOT EXISTS sync_items (
            customer_id $ref NOT NULL,
            k VARCHAR(190) NOT NULL,
            v $txt NULL,
            t BIGINT NOT NULL,
            PRIMARY KEY (customer_id, k),
            FOREIGN KEY (customer_id) REFERENCES customers(id) ON DELETE CASCADE
        )$tail",
        "CREATE TABLE IF NOT EXISTS attempts (
            id $id,
            bucket VARCHAR(100) NOT NULL,
            created_at BIGINT NOT NULL
        )$tail",
    ];
    foreach ($stmts as $s) { $pdo->exec($s); }
}

function now(): int { return time(); }

function token_hash(string $raw): string
{
    return hash_hmac('sha256', $raw, (string) cfg('secret'));
}

function random_token(): string
{
    return rtrim(strtr(base64_encode(random_bytes(32)), '+/', '-_'), '=');
}

function norm_email(string $e): string
{
    return mb_strtolower(trim($e));
}

function valid_email(string $e): bool
{
    return (bool) filter_var($e, FILTER_VALIDATE_EMAIL) && strlen($e) <= 190;
}

function e(string $s): string
{
    return htmlspecialchars($s, ENT_QUOTES, 'UTF-8');
}

function json_out($data, int $code = 200): void
{
    http_response_code($code);
    header('Content-Type: application/json; charset=utf-8');
    header('Cache-Control: no-store');
    echo json_encode($data, JSON_UNESCAPED_UNICODE);
    exit;
}

function json_in(): array
{
    $raw = file_get_contents('php://input');
    $d = json_decode($raw ?: '[]', true);
    return is_array($d) ? $d : [];
}

/* Schreibende Anfragen nur von der eigenen Seite (Schutz gegen fremde Formulare). */
function require_same_origin(): void
{
    $origin = $_SERVER['HTTP_ORIGIN'] ?? '';
    if ($origin === '') { return; } // ältere Browser senden bei gleicher Herkunft keinen Origin
    $base = parse_url((string) cfg('base_url'));
    $want = $base['scheme'] . '://' . $base['host'] . (isset($base['port']) ? ':' . $base['port'] : '');
    if (strcasecmp($origin, $want) !== 0) {
        json_out(['error' => 'origin'], 403);
    }
}

/* Einfache Bremse gegen Missbrauch: höchstens $max Versuche je Bucket in $seconds. */
function rate_limit(string $bucket, int $max, int $seconds): bool
{
    $pdo = db();
    $since = now() - $seconds;
    $pdo->prepare('DELETE FROM attempts WHERE created_at < ?')->execute([now() - 86400]);
    $q = $pdo->prepare('SELECT COUNT(*) FROM attempts WHERE bucket = ? AND created_at >= ?');
    $q->execute([$bucket, $since]);
    if ((int) $q->fetchColumn() >= $max) { return false; }
    $pdo->prepare('INSERT INTO attempts (bucket, created_at) VALUES (?, ?)')->execute([$bucket, now()]);
    return true;
}

function client_ip_bucket(string $prefix): string
{
    return $prefix . ':' . substr(hash('sha256', ($_SERVER['REMOTE_ADDR'] ?? '') . cfg('secret')), 0, 24);
}

/* ---------- Sitzung (Gerät) ---------- */

function set_session_cookie(string $raw): void
{
    setcookie(SESSION_COOKIE, $raw, [
        'expires'  => now() + 86400 * (int) cfg('session_days'),
        'path'     => cookie_path(),
        'secure'   => (bool) cfg('secure_cookies'),
        'httponly' => true,
        'samesite' => 'Lax',
    ]);
}

function clear_session_cookie(): void
{
    setcookie(SESSION_COOKIE, '', [
        'expires' => 1, 'path' => cookie_path(),
        'secure' => (bool) cfg('secure_cookies'), 'httponly' => true, 'samesite' => 'Lax',
    ]);
}

function cookie_path(): string
{
    $p = parse_url((string) cfg('base_url'), PHP_URL_PATH);
    return ($p === null || $p === '') ? '/' : rtrim($p, '/') . '/';
}

/* Liefert ['device' => ..., 'customer' => ...] oder null. */
function current_session(): ?array
{
    static $cache = false;
    if ($cache !== false) { return $cache; }
    $raw = $_COOKIE[SESSION_COOKIE] ?? '';
    if ($raw === '' || strlen($raw) > 100) { return $cache = null; }
    $q = db()->prepare(
        'SELECT d.id AS device_id, d.label, d.created_at AS device_created, d.last_seen_at,
                c.id AS customer_id, c.email, c.firstname, c.status
         FROM devices d JOIN customers c ON c.id = d.customer_id
         WHERE d.session_hash = ? AND d.revoked_at IS NULL'
    );
    $q->execute([token_hash($raw)]);
    $row = $q->fetch();
    if (!$row || $row['status'] !== 'active') { return $cache = null; }
    if ((int) $row['last_seen_at'] < now() - 3600) {
        db()->prepare('UPDATE devices SET last_seen_at = ? WHERE id = ?')->execute([now(), $row['device_id']]);
    }
    return $cache = $row;
}

function require_session(): array
{
    $s = current_session();
    if (!$s) { json_out(['error' => 'auth'], 401); }
    return $s;
}

function active_devices(int $customerId): array
{
    $q = db()->prepare('SELECT id, label, created_at, last_seen_at FROM devices
                        WHERE customer_id = ? AND revoked_at IS NULL ORDER BY last_seen_at DESC');
    $q->execute([$customerId]);
    return $q->fetchAll();
}

/* Kurzer, lesbarer Gerätename aus dem User-Agent, z. B. „iPhone · Safari". */
function device_label(string $ua): string
{
    $os = 'Gerät';
    if (stripos($ua, 'iPhone') !== false) { $os = 'iPhone'; }
    elseif (stripos($ua, 'iPad') !== false) { $os = 'iPad'; }
    elseif (stripos($ua, 'Android') !== false) { $os = stripos($ua, 'Mobile') !== false ? 'Android-Handy' : 'Android-Tablet'; }
    elseif (stripos($ua, 'Macintosh') !== false) { $os = 'Mac'; }
    elseif (stripos($ua, 'Windows') !== false) { $os = 'Windows-PC'; }
    elseif (stripos($ua, 'Linux') !== false) { $os = 'Linux-PC'; }
    $br = '';
    if (stripos($ua, 'Edg/') !== false) { $br = 'Edge'; }
    elseif (stripos($ua, 'Firefox') !== false || stripos($ua, 'FxiOS') !== false) { $br = 'Firefox'; }
    elseif (stripos($ua, 'CriOS') !== false || stripos($ua, 'Chrome') !== false) { $br = 'Chrome'; }
    elseif (stripos($ua, 'Safari') !== false) { $br = 'Safari'; }
    return $br ? "$os · $br" : $os;
}

function create_device_session(int $customerId): void
{
    $raw = random_token();
    db()->prepare('INSERT INTO devices (customer_id, session_hash, label, created_at, last_seen_at)
                   VALUES (?, ?, ?, ?, ?)')
        ->execute([$customerId, token_hash($raw), device_label($_SERVER['HTTP_USER_AGENT'] ?? ''), now(), now()]);
    set_session_cookie($raw);
}

/* ---------- Käufer, Freischaltungen und Anmelde-Links ---------- */
/*
  Ein Konto (E-Mail-Adresse) gilt für alle Editionen. Welche Edition jemand lesen darf,
  steht in entitlements: eine Zeile je Konto und Edition (Kauf, Geschenk oder manuell).
*/

function find_customer(string $email): ?array
{
    $q = db()->prepare('SELECT * FROM customers WHERE email = ?');
    $q->execute([norm_email($email)]);
    return $q->fetch() ?: null;
}

function customer_by_id(int $id): ?array
{
    $q = db()->prepare('SELECT * FROM customers WHERE id = ?');
    $q->execute([$id]);
    return $q->fetch() ?: null;
}

/* Legt ein Konto an (oder findet es) und gibt die ID zurück. */
function upsert_customer(string $email, ?string $firstname = null): int
{
    $email = norm_email($email);
    $c = find_customer($email);
    if ($c) {
        if ($firstname !== null) {
            db()->prepare('UPDATE customers SET firstname = ? WHERE id = ?')->execute([$firstname, $c['id']]);
        }
        return (int) $c['id'];
    }
    db()->prepare('INSERT INTO customers (email, firstname, status, created_at) VALUES (?, ?, \'active\', ?)')
        ->execute([$email, $firstname, now()]);
    return (int) db()->lastInsertId();
}

function has_edition(int $customerId, string $edition): bool
{
    $q = db()->prepare('SELECT 1 FROM entitlements WHERE customer_id = ? AND edition = ? AND revoked_at IS NULL');
    $q->execute([$customerId, $edition]);
    return (bool) $q->fetchColumn();
}

/* Schaltet eine Edition frei (oder wieder frei, z. B. nach versehentlicher Sperre). */
function grant_edition(int $customerId, string $edition, array $data = []): void
{
    $q = db()->prepare('SELECT id FROM entitlements WHERE customer_id = ? AND edition = ?');
    $q->execute([$customerId, $edition]);
    $id = $q->fetchColumn();
    if ($id) {
        db()->prepare('UPDATE entitlements SET revoked_at = NULL, source = ?, order_ref = COALESCE(?, order_ref),
                         amount_cents = COALESCE(?, amount_cents) WHERE id = ?')
            ->execute([$data['source'] ?? 'purchase', $data['order_ref'] ?? null, $data['amount_cents'] ?? null, $id]);
        return;
    }
    db()->prepare('INSERT INTO entitlements (customer_id, edition, source, order_ref, amount_cents, created_at)
                   VALUES (?, ?, ?, ?, ?, ?)')
        ->execute([$customerId, $edition, $data['source'] ?? 'purchase', $data['order_ref'] ?? null,
                   $data['amount_cents'] ?? null, now()]);
}

/*
  Sperrt eine Edition (z. B. nach Erstattung). Hat das Konto danach keine Edition mehr,
  werden auch alle Geräte abgemeldet.
*/
function revoke_edition(int $customerId, string $edition): bool
{
    $u = db()->prepare('UPDATE entitlements SET revoked_at = ? WHERE customer_id = ? AND edition = ? AND revoked_at IS NULL');
    $u->execute([now(), $customerId, $edition]);
    $q = db()->prepare('SELECT COUNT(*) FROM entitlements WHERE customer_id = ? AND revoked_at IS NULL');
    $q->execute([$customerId]);
    if ((int) $q->fetchColumn() === 0) {
        db()->prepare('UPDATE devices SET revoked_at = ? WHERE customer_id = ? AND revoked_at IS NULL')->execute([now(), $customerId]);
    }
    return $u->rowCount() > 0;
}

function send_login_link(array $customer, string $edition, string $kind = 'login'): void
{
    require_once __DIR__ . '/mailer.php';
    $ed = edition($edition);
    $raw = random_token();
    // Willkommens- und Geschenk-Mails werden oft erst später geöffnet: Link länger gültig.
    $days = (int) (cfg('welcome_link_days') ?: 7);
    $lifetime = $kind === 'login' ? 60 * (int) cfg('link_minutes') : 86400 * $days;
    db()->prepare('INSERT INTO login_tokens (customer_id, edition, token_hash, created_at, expires_at) VALUES (?, ?, ?, ?, ?)')
        ->execute([$customer['id'], $edition, token_hash($raw), now(), now() + $lifetime]);
    $link = rtrim((string) cfg('base_url'), '/') . '/api/anmelden.php?e=' . $edition . '&t=' . rawurlencode($raw);
    $start = preg_replace('#^https?://#', '', edition_url($edition));
    $hi = $customer['firstname'] ? 'Hallo ' . $customer['firstname'] . ',' : 'Hallo,';
    $valid = $kind === 'login' ? ((int) cfg('link_minutes')) . ' Minuten' : $days . ' Tage';
    $book = '„Eat smart. Age slow.“ (' . $ed['title'] . ')';
    if ($kind === 'welcome') {
        $subject = 'Deine ' . $ed['title'] . ' ist bereit';
        $lead = "schön, dass du dabei bist. Deine Edition $book ist freigeschaltet. Mit einem Tipp auf den Knopf öffnest du sie auf diesem Gerät.";
        $note = '';
    } elseif ($kind === 'gift') {
        $subject = 'Dein Geschenk ist eingelöst';
        $lead = "dein Geschenk ist eingelöst. Die Edition $book gehört jetzt dir. Mit einem Tipp auf den Knopf öffnest du sie auf diesem Gerät.";
        $note = '';
    } else {
        $subject = 'Deine Anmeldung zur Edition';
        $lead = "mit einem Tipp auf den Knopf öffnest du die Edition $book auf diesem Gerät.";
        $note = 'Wenn du dich nicht anmelden wolltest, kannst du diese Mail einfach ignorieren.';
    }
    $info = "Der Knopf funktioniert einmal und ist $valid gültig. Danach bleibt das Gerät angemeldet. "
          . 'Du kannst die Edition auf zwei Geräten nutzen, zum Beispiel auf Handy und Tablet. '
          . "Für ein weiteres Gerät gibst du unter $start einfach deine E-Mail-Adresse ein.";
    $text = "$hi\n\n$lead\n\nEdition öffnen:\n$link\n\n$info\n\n" . ($note ? "$note\n\n" : '')
          . "Herzlich\nMartina Caldi · Atelier for Food\n";
    $html = mail_html($hi, $lead, $link, 'Edition öffnen', e($info) . ($note ? '<br><br>' . e($note) : ''));
    send_mail($customer['email'], $subject, $text, $html);
}

/* Prüft einen Anmelde-Link. Gibt die Token-Zeile (mit edition) und die Kontodaten zurück oder null. */
function check_login_token(string $raw): ?array
{
    if ($raw === '' || strlen($raw) > 100) { return null; }
    $q = db()->prepare('SELECT t.id AS token_id, t.edition, t.expires_at, t.used_at, c.id, c.email, c.firstname, c.status
                        FROM login_tokens t JOIN customers c ON c.id = t.customer_id
                        WHERE t.token_hash = ?');
    $q->execute([token_hash($raw)]);
    $r = $q->fetch();
    if (!$r || $r['used_at'] !== null || (int) $r['expires_at'] < now() || $r['status'] !== 'active'
        || !edition_key($r['edition']) || !has_edition((int) $r['id'], $r['edition'])) { return null; }
    return $r;
}

/* ---------- Geschenke ---------- */

function gift_code(string $edition): string
{
    $alphabet = 'ABCDEFGHJKLMNPQRSTUVWXYZ23456789'; // ohne 0/O und 1/I
    $s = '';
    for ($i = 0; $i < 8; $i++) { $s .= $alphabet[random_int(0, strlen($alphabet) - 1)]; }
    return edition($edition)['code_prefix'] . '-' . substr($s, 0, 4) . '-' . substr($s, 4, 4);
}

/* Bringt einen eingetippten Code in die gespeicherte Form; ohne Vorsilbe gilt die Edition der Seite. */
function norm_code(string $c, string $edition): string
{
    $c = strtoupper(preg_replace('/[^A-Za-z0-9]/', '', $c));
    $prefix = edition($edition)['code_prefix'];
    foreach (editions() as $k => $_) {
        $p = edition($k)['code_prefix'];
        if (strlen($c) === strlen($p) + 8 && strpos($c, $p) === 0) { $prefix = $p; $c = substr($c, strlen($p)); break; }
    }
    return strlen($c) === 8 ? $prefix . '-' . substr($c, 0, 4) . '-' . substr($c, 4, 4) : '';
}

function create_gift(string $edition, string $buyerEmail, array $data = []): array
{
    do {
        $code = gift_code($edition);
        $q = db()->prepare('SELECT 1 FROM gifts WHERE code = ?');
        $q->execute([$code]);
    } while ($q->fetchColumn());
    db()->prepare('INSERT INTO gifts (code, edition, buyer_email, buyer_name, order_ref, amount_cents, status, created_at)
                   VALUES (?, ?, ?, ?, ?, ?, \'open\', ?)')
        ->execute([$code, $edition, norm_email($buyerEmail), $data['buyer_name'] ?? null, $data['order_ref'] ?? null,
                   $data['amount_cents'] ?? null, now()]);
    return ['id' => (int) db()->lastInsertId(), 'code' => $code];
}

function send_gift_mail(string $edition, string $buyerEmail, ?string $buyerName, string $code): void
{
    require_once __DIR__ . '/mailer.php';
    require_once __DIR__ . '/giftcard.php';
    $ed = edition($edition);
    $pdf = giftcard_pdf($code, $edition);
    $redeem = edition_url($edition) . '/einloesen.html';
    $hi = $buyerName ? "Hallo $buyerName," : 'Hallo,';
    $lead = 'wie schön, dass du die ' . $ed['title'] . ' „Eat smart. Age slow.“ verschenkst. Im Anhang findest du die Geschenkkarte als PDF, zum Ausdrucken oder Weiterschicken.';
    $text = "$hi\n\n$lead\n\nGeschenkcode: $code\nEinlösen unter: $redeem\n\n"
          . "Die beschenkte Person gibt dort den Code und ihre E-Mail-Adresse ein und bekommt sofort ihren Zugang.\n\n"
          . "Herzlich\nMartina Caldi · Atelier for Food\n";
    $html = mail_html($hi, $lead, $redeem, 'Zur Einlöse-Seite',
        'Geschenkcode: <strong style="letter-spacing:.12em">' . e($code) . '</strong><br><br>'
        . 'Die beschenkte Person gibt dort den Code und ihre E-Mail-Adresse ein und bekommt sofort ihren Zugang.');
    send_mail($buyerEmail, 'Deine Geschenkkarte für die ' . $ed['title'], $text, $html,
              ['name' => 'Geschenkkarte-' . str_replace(' ', '-', $ed['title']) . '.pdf', 'type' => 'application/pdf', 'data' => $pdf]);
}

/* ---------- Seiten des Servers (Anmelden, Geräte) ---------- */

function page(string $title, string $body, ?string $edition = null): void
{
    $a = '/' . ($edition ?: first_edition()) . '/';
    header('Content-Type: text/html; charset=utf-8');
    header('Cache-Control: no-store');
    header('X-Robots-Tag: noindex');
    echo '<!DOCTYPE html><html lang="de"><head><meta charset="UTF-8">'
       . '<meta name="viewport" content="width=device-width, initial-scale=1">'
       . '<meta name="robots" content="noindex">'
       . '<title>' . e($title) . ' – EAT SMART. AGE SLOW.</title>'
       . '<link rel="stylesheet" href="' . $a . 'fonts/fonts.css?v=106">'
       . '<link rel="stylesheet" href="' . $a . 'css/design-system.css?v=106">'
       . '<link rel="icon" type="image/svg+xml" href="' . $a . 'icons/favicon.svg">'
       . '<script src="' . $a . 'js/theme.js?v=106"></script>'
       . '</head><body class="is-cover"><script src="' . $a . 'js/theme-body.js?v=106"></script>'
       . '<main class="cover gate">'
       . '<img class="cover__bg" src="' . $a . 'images/cover.jpg" alt="" style="object-position:50% 35%">'
       . '<div class="cover__content gate__panel">' . $body . '</div></main></body></html>';
    exit;
}
