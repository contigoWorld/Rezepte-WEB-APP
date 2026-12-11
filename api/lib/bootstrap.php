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

function cfg(?string $key = null)
{
    static $c = null;
    if ($c === null) {
        $file = __DIR__ . '/../config.php';
        if (!is_file($file)) {
            http_response_code(500);
            exit('Konfiguration fehlt: api/config.php');
        }
        $c = require $file;
    }
    return $key === null ? $c : ($c[$key] ?? null);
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
    migrate($pdo);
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
            source VARCHAR(20) NOT NULL DEFAULT 'purchase',
            order_ref VARCHAR(100) NULL,
            amount_cents INT NULL,
            created_at BIGINT NOT NULL,
            revoked_at BIGINT NULL
        )$tail",
        "CREATE TABLE IF NOT EXISTS login_tokens (
            id $id,
            customer_id $ref NOT NULL,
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
            code VARCHAR(32) NOT NULL UNIQUE,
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

/* ---------- Käufer und Anmelde-Links ---------- */

function find_customer(string $email): ?array
{
    $q = db()->prepare('SELECT * FROM customers WHERE email = ?');
    $q->execute([norm_email($email)]);
    return $q->fetch() ?: null;
}

/* Legt einen Käufer an oder schaltet ihn (wieder) frei. Gibt die ID zurück. */
function upsert_customer(string $email, array $data = []): int
{
    $email = norm_email($email);
    $c = find_customer($email);
    if ($c) {
        db()->prepare('UPDATE customers SET status = \'active\', revoked_at = NULL,
                         firstname = COALESCE(?, firstname), order_ref = COALESCE(?, order_ref),
                         amount_cents = COALESCE(?, amount_cents)
                       WHERE id = ?')
            ->execute([$data['firstname'] ?? null, $data['order_ref'] ?? null, $data['amount_cents'] ?? null, $c['id']]);
        return (int) $c['id'];
    }
    db()->prepare('INSERT INTO customers (email, firstname, status, source, order_ref, amount_cents, created_at)
                   VALUES (?, ?, \'active\', ?, ?, ?, ?)')
        ->execute([$email, $data['firstname'] ?? null, $data['source'] ?? 'purchase',
                   $data['order_ref'] ?? null, $data['amount_cents'] ?? null, now()]);
    return (int) db()->lastInsertId();
}

/* Sperrt einen Käufer (z. B. nach Erstattung) und meldet alle Geräte ab. */
function revoke_customer(int $customerId): void
{
    db()->prepare('UPDATE customers SET status = \'revoked\', revoked_at = ? WHERE id = ?')->execute([now(), $customerId]);
    db()->prepare('UPDATE devices SET revoked_at = ? WHERE customer_id = ? AND revoked_at IS NULL')->execute([now(), $customerId]);
}

function send_login_link(array $customer, string $kind = 'login'): void
{
    require_once __DIR__ . '/mailer.php';
    $raw = random_token();
    // Willkommens- und Geschenk-Mails werden oft erst später geöffnet: Link länger gültig.
    $lifetime = $kind === 'login' ? 60 * (int) cfg('link_minutes') : 86400 * (int) (cfg('welcome_link_days') ?: 7);
    db()->prepare('INSERT INTO login_tokens (customer_id, token_hash, created_at, expires_at) VALUES (?, ?, ?, ?)')
        ->execute([$customer['id'], token_hash($raw), now(), now() + $lifetime]);
    $link = cfg('base_url') . '/api/anmelden.php?t=' . rawurlencode($raw);
    $start = preg_replace('#^https?://#', '', rtrim((string) cfg('base_url'), '/'));
    $hi = $customer['firstname'] ? 'Hallo ' . $customer['firstname'] . ',' : 'Hallo,';
    $valid = $kind === 'login' ? ((int) cfg('link_minutes')) . ' Minuten' : ((int) (cfg('welcome_link_days') ?: 7)) . ' Tage';
    if ($kind === 'welcome') {
        $subject = 'Deine Winter-Edition ist bereit';
        $lead = 'schön, dass du dabei bist. Deine Edition „Eat smart. Age slow.“ ist freigeschaltet. Mit einem Tipp auf den Knopf öffnest du sie auf diesem Gerät.';
        $note = '';
    } elseif ($kind === 'gift') {
        $subject = 'Dein Geschenk ist eingelöst';
        $lead = 'dein Geschenk ist eingelöst. Die Edition „Eat smart. Age slow.“ gehört jetzt dir. Mit einem Tipp auf den Knopf öffnest du sie auf diesem Gerät.';
        $note = '';
    } else {
        $subject = 'Deine Anmeldung zur Edition';
        $lead = 'mit einem Tipp auf den Knopf öffnest du die Edition „Eat smart. Age slow.“ auf diesem Gerät.';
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

/* Prüft einen Anmelde-Link. Gibt die Token-Zeile mit Käuferdaten zurück oder null. */
function check_login_token(string $raw): ?array
{
    if ($raw === '' || strlen($raw) > 100) { return null; }
    $q = db()->prepare('SELECT t.id AS token_id, t.expires_at, t.used_at, c.*
                        FROM login_tokens t JOIN customers c ON c.id = t.customer_id
                        WHERE t.token_hash = ?');
    $q->execute([token_hash($raw)]);
    $r = $q->fetch();
    if (!$r || $r['used_at'] !== null || (int) $r['expires_at'] < now() || $r['status'] !== 'active') { return null; }
    return $r;
}

/* ---------- Geschenke ---------- */

function gift_code(): string
{
    $alphabet = 'ABCDEFGHJKLMNPQRSTUVWXYZ23456789'; // ohne 0/O und 1/I
    $s = '';
    for ($i = 0; $i < 8; $i++) { $s .= $alphabet[random_int(0, strlen($alphabet) - 1)]; }
    return 'WINTER-' . substr($s, 0, 4) . '-' . substr($s, 4, 4);
}

function norm_code(string $c): string
{
    $c = strtoupper(preg_replace('/[^A-Za-z0-9]/', '', $c));
    if (strpos($c, 'WINTER') === 0) { $c = substr($c, 6); }
    return strlen($c) === 8 ? 'WINTER-' . substr($c, 0, 4) . '-' . substr($c, 4, 4) : '';
}

function create_gift(string $buyerEmail, array $data = []): array
{
    do {
        $code = gift_code();
        $q = db()->prepare('SELECT 1 FROM gifts WHERE code = ?');
        $q->execute([$code]);
    } while ($q->fetchColumn());
    db()->prepare('INSERT INTO gifts (code, buyer_email, buyer_name, order_ref, amount_cents, status, created_at)
                   VALUES (?, ?, ?, ?, ?, \'open\', ?)')
        ->execute([$code, norm_email($buyerEmail), $data['buyer_name'] ?? null, $data['order_ref'] ?? null,
                   $data['amount_cents'] ?? null, now()]);
    return ['id' => (int) db()->lastInsertId(), 'code' => $code];
}

function send_gift_mail(string $buyerEmail, ?string $buyerName, string $code): void
{
    require_once __DIR__ . '/mailer.php';
    require_once __DIR__ . '/giftcard.php';
    $pdf = giftcard_pdf($code);
    $redeem = cfg('base_url') . '/einloesen.html';
    $hi = $buyerName ? "Hallo $buyerName," : 'Hallo,';
    $lead = 'wie schön, dass du die Winter-Edition „Eat smart. Age slow.“ verschenkst. Im Anhang findest du die Geschenkkarte als PDF, zum Ausdrucken oder Weiterschicken.';
    $text = "$hi\n\n$lead\n\nGeschenkcode: $code\nEinlösen unter: $redeem\n\n"
          . "Die beschenkte Person gibt dort den Code und ihre E-Mail-Adresse ein und bekommt sofort ihren Zugang.\n\n"
          . "Herzlich\nMartina Caldi · Atelier for Food\n";
    $html = mail_html($hi, $lead, $redeem, 'Zur Einlöse-Seite',
        'Geschenkcode: <strong style="letter-spacing:.12em">' . e($code) . '</strong><br><br>'
        . 'Die beschenkte Person gibt dort den Code und ihre E-Mail-Adresse ein und bekommt sofort ihren Zugang.');
    send_mail($buyerEmail, 'Deine Geschenkkarte für die Winter-Edition', $text, $html,
              ['name' => 'Geschenkkarte-Winter-Edition.pdf', 'type' => 'application/pdf', 'data' => $pdf]);
}

/* ---------- Seiten des Servers (Anmelden, Geräte) ---------- */

function page(string $title, string $body): void
{
    header('Content-Type: text/html; charset=utf-8');
    header('Cache-Control: no-store');
    header('X-Robots-Tag: noindex');
    echo '<!DOCTYPE html><html lang="de"><head><meta charset="UTF-8">'
       . '<meta name="viewport" content="width=device-width, initial-scale=1">'
       . '<meta name="robots" content="noindex">'
       . '<title>' . e($title) . ' – EAT SMART. AGE SLOW.</title>'
       . '<link rel="stylesheet" href="../fonts/fonts.css?v=105">'
       . '<link rel="stylesheet" href="../css/design-system.css?v=105">'
       . '<link rel="icon" type="image/svg+xml" href="../icons/favicon.svg">'
       . '<script src="../js/theme.js?v=105"></script>'
       . '</head><body class="is-cover"><script src="../js/theme-body.js?v=105"></script>'
       . '<main class="cover gate">'
       . '<img class="cover__bg" src="../images/cover.jpg" alt="" style="object-position:50% 35%">'
       . '<div class="cover__content gate__panel">' . $body . '</div></main></body></html>';
    exit;
}
