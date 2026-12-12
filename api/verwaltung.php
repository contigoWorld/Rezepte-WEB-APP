<?php
/*
  Verwaltung für Stefan, bis alfima angebunden ist (und danach für Ausnahmen):
  Edition freischalten, Geschenkkarte erzeugen, Edition oder Geschenk sperren.
  Schutz: admin_key aus der Konfiguration (private/config.php).
*/
declare(strict_types=1);
require __DIR__ . '/lib/bootstrap.php';

session_name('afv');
session_set_cookie_params(['path' => '/api/', 'secure' => (bool) cfg('secure_cookies'),
                           'httponly' => true, 'samesite' => 'Strict']);
session_start();
header('X-Robots-Tag: noindex');

$msg = '';
$post = $_SERVER['REQUEST_METHOD'] === 'POST';
if ($post) { require_same_origin(); }

if ($post && isset($_POST['key'])) {
    $key = (string) cfg('admin_key');
    if (!rate_limit(client_ip_bucket('admin'), 10, 900)) { $msg = 'Zu viele Versuche, bitte später.'; }
    elseif ($key !== '' && $key !== 'BITTE-ERSETZEN' && hash_equals($key, (string) $_POST['key'])) {
        session_regenerate_id(true);
        $_SESSION['ok'] = true;
        $_SESSION['csrf'] = random_token();
    } else { $msg = 'Schlüssel falsch.'; }
}
if (isset($_GET['abmelden'])) { $_SESSION = []; session_destroy(); header('Location: verwaltung.php'); exit; }

if (empty($_SESSION['ok'])) {
    page('Verwaltung', '<h1 class="cover__title gate__title">Verwaltung</h1>'
        . ($msg ? '<p class="gate__msg">' . e($msg) . '</p>' : '')
        . '<form method="post" class="gate__form"><input class="gate__input" type="password" name="key" placeholder="Schlüssel" autocomplete="current-password" required>'
        . '<button class="cover__btn gate__btn" type="submit">Weiter</button></form>');
}

$csrf = $_SESSION['csrf'];
$ed = edition_key($_POST['edition'] ?? '') ?: first_edition();
$edTitle = edition($ed)['title'];
$act = $post ? (string) ($_POST['act'] ?? '') : '';
if ($act !== '' && !hash_equals($csrf, (string) ($_POST['csrf'] ?? ''))) { $act = ''; $msg = 'Formular abgelaufen, bitte neu laden.'; }

try {
    if ($act === 'customer') {
        $email = norm_email((string) $_POST['email']);
        if (!valid_email($email)) { throw new RuntimeException('E-Mail-Adresse ungültig.'); }
        $first = trim((string) ($_POST['firstname'] ?? '')) ?: null;
        $id = upsert_customer($email, $first);
        grant_edition($id, $ed, ['source' => 'manual']);
        if (!empty($_POST['mail'])) { send_login_link(customer_by_id($id), $ed, 'welcome'); }
        $msg = "$edTitle freigeschaltet: $email" . (!empty($_POST['mail']) ? ' (Willkommens-Mail verschickt)' : '');
    } elseif ($act === 'gift') {
        $email = norm_email((string) $_POST['email']);
        if (!valid_email($email)) { throw new RuntimeException('E-Mail-Adresse ungültig.'); }
        $name = trim((string) ($_POST['name'] ?? '')) ?: null;
        $g = create_gift($ed, $email, ['buyer_name' => $name]);
        if (!empty($_POST['mail'])) { send_gift_mail($ed, $email, $name, $g['code']); }
        if (!empty($_POST['pdf'])) {
            require_once __DIR__ . '/lib/giftcard.php';
            header('Content-Type: application/pdf');
            header('Content-Disposition: attachment; filename="Geschenkkarte-' . $g['code'] . '.pdf"');
            echo giftcard_pdf($g['code'], $ed);
            exit;
        }
        $msg = "Geschenkcode erzeugt: {$g['code']}" . (!empty($_POST['mail']) ? " (Karte an $email verschickt)" : '');
    } elseif ($act === 'revoke') {
        $c = find_customer((string) $_POST['email']);
        if (!$c) { throw new RuntimeException('Kein Zugang mit dieser Adresse.'); }
        if (!revoke_edition((int) $c['id'], $ed)) { throw new RuntimeException("Diese Adresse hat die $edTitle nicht (oder sie ist schon gesperrt)."); }
        $msg = "$edTitle gesperrt: " . $c['email'];
    } elseif ($act === 'revoke_gift') {
        $code = norm_code((string) $_POST['code'], $ed);
        $u = db()->prepare('UPDATE gifts SET status = \'revoked\' WHERE code = ? AND status = \'open\'');
        $u->execute([$code]);
        $msg = $u->rowCount() ? "Geschenk gesperrt: $code" : 'Kein offener Code gefunden (schon eingelöst? Dann die Edition sperren).';
    }
} catch (Throwable $ex) { $msg = 'Fehler: ' . $ex->getMessage(); }

$stats = '';
foreach (editions() as $k => $_) {
    $count = function (string $sql) use ($k): int { $st = db()->prepare($sql); $st->execute([$k]); return (int) $st->fetchColumn(); };
    $stats .= sprintf('<p class="gate__text">%s: %d freigeschaltet · %d gesperrt · %d Geschenke offen · %d eingelöst</p>',
        e(edition($k)['title']),
        $count("SELECT COUNT(*) FROM entitlements WHERE edition = ? AND revoked_at IS NULL"),
        $count("SELECT COUNT(*) FROM entitlements WHERE edition = ? AND revoked_at IS NOT NULL"),
        $count("SELECT COUNT(*) FROM gifts WHERE edition = ? AND status = 'open'"),
        $count("SELECT COUNT(*) FROM gifts WHERE edition = ? AND status = 'redeemed'"));
}

// Auswahl der Edition (bei nur einer Edition unsichtbar)
$opts = '';
foreach (editions() as $k => $_) { $opts .= '<option value="' . e($k) . '"' . ($k === $ed ? ' selected' : '') . '>' . e(edition($k)['title']) . '</option>'; }
$sel = count(editions()) > 1 ? '<select class="gate__input" name="edition">' . $opts . '</select>'
                              : '<input type="hidden" name="edition" value="' . e($ed) . '">';
$h = fn(string $a) => '<input type="hidden" name="act" value="' . $a . '"><input type="hidden" name="csrf" value="' . e($csrf) . '">' . $sel;
page('Verwaltung',
    '<h1 class="cover__title gate__title">Verwaltung</h1>'
    . $stats
    . ($msg ? '<p class="gate__msg">' . e($msg) . '</p>' : '')
    . '<form method="post" class="gate__form gate__box">' . $h('customer')
    . '<p class="gate__label">Edition freischalten</p>'
    . '<input class="gate__input" type="email" name="email" placeholder="E-Mail-Adresse" required>'
    . '<input class="gate__input" type="text" name="firstname" placeholder="Vorname (optional)">'
    . '<label class="gate__check"><input type="checkbox" name="mail" value="1" checked> Willkommens-Mail mit Link schicken</label>'
    . '<button class="cover__btn gate__btn" type="submit">Freischalten</button></form>'
    . '<form method="post" class="gate__form gate__box">' . $h('gift')
    . '<p class="gate__label">Geschenkkarte erzeugen</p>'
    . '<input class="gate__input" type="email" name="email" placeholder="E-Mail des Käufers" required>'
    . '<input class="gate__input" type="text" name="name" placeholder="Vorname des Käufers (optional)">'
    . '<label class="gate__check"><input type="checkbox" name="mail" value="1" checked> Karte per Mail an den Käufer</label>'
    . '<label class="gate__check"><input type="checkbox" name="pdf" value="1"> PDF hier herunterladen</label>'
    . '<button class="cover__btn gate__btn" type="submit">Erzeugen</button></form>'
    . '<form method="post" class="gate__form gate__box">' . $h('revoke')
    . '<p class="gate__label">Edition sperren (z. B. nach Erstattung)</p>'
    . '<input class="gate__input" type="email" name="email" placeholder="E-Mail-Adresse" required>'
    . '<button class="cover__btn gate__btn" type="submit">Sperren</button></form>'
    . '<form method="post" class="gate__form gate__box">' . $h('revoke_gift')
    . '<p class="gate__label">Geschenkcode sperren</p>'
    . '<input class="gate__input" type="text" name="code" placeholder="Geschenkcode" required>'
    . '<button class="cover__btn gate__btn" type="submit">Sperren</button></form>'
    . '<p class="gate__text"><a href="verwaltung.php?abmelden=1">Verwaltung verlassen</a></p>');
