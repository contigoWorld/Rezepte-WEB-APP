<?php
/*
  Anmelde-Link aus der Mail. GET zeigt nur einen Knopf (Mail-Programme rufen Links manchmal
  vorab auf; so wird der Link dabei nicht verbraucht). POST meldet dieses Gerät an.
  Sind schon zwei Geräte angemeldet, wählt der Käufer eines zum Abmelden aus.
*/
declare(strict_types=1);
require __DIR__ . '/lib/bootstrap.php';

$raw = (string) ($_POST['t'] ?? $_GET['t'] ?? '');
$tok = check_login_token($raw);
// Edition: aus dem Link, sonst aus der Adresse (nur für die Gestaltung der Fehlerseite)
$ed = $tok ? $tok['edition'] : (edition_key($_POST['e'] ?? $_GET['e'] ?? '') ?: first_edition());
$label = e(edition($ed)['label']);

if (!$tok) {
    page('Link abgelaufen',
        '<h1 class="cover__title gate__title">Dieser Link<br>ist abgelaufen</h1>'
        . '<p class="gate__text">Der Link ist abgelaufen oder wurde schon benutzt. Fordere einfach einen neuen an.</p>'
        . '<a class="cover__btn gate__btn" href="/' . $ed . '/tor.html">Neuen Link anfordern</a>', $ed);
}

$form = function (string $inner, string $button) use ($raw, $ed): string {
    return '<form method="post" action="anmelden.php" class="gate__form">'
        . '<input type="hidden" name="t" value="' . e($raw) . '"><input type="hidden" name="e" value="' . e($ed) . '">' . $inner
        . '<button type="submit" class="cover__btn gate__btn">' . e($button) . '</button></form>';
};

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    page('Anmelden',
        '<h1 class="cover__title gate__title">EAT SMART.<br>AGE SLOW.</h1>'
        . '<p class="cover__edition">' . $label . '</p>'
        . '<p class="gate__text">Melde dich auf diesem Gerät an.</p>'
        . $form('', 'Jetzt anmelden'), $ed);
}

$cid = (int) $tok['id'];
$max = (int) cfg('max_devices');
$devices = active_devices($cid);

// Gerät zum Abmelden gewählt?
$remove = (int) ($_POST['remove'] ?? 0);
if ($remove > 0) {
    db()->prepare('UPDATE devices SET revoked_at = ? WHERE id = ? AND customer_id = ? AND revoked_at IS NULL')
        ->execute([now(), $remove, $cid]);
    $devices = active_devices($cid);
}

if (count($devices) >= $max) {
    $list = '';
    foreach ($devices as $i => $d) {
        $list .= '<label class="gate__device"><input type="radio" name="remove" value="' . (int) $d['id'] . '"'
            . ($i === count($devices) - 1 ? ' checked' : '') . '>'
            . '<span><strong>' . e($d['label']) . '</strong>'
            . '<small>zuletzt genutzt ' . e(date('d.m.Y', (int) $d['last_seen_at'])) . '</small></span></label>';
    }
    page('Zwei Geräte angemeldet',
        '<h1 class="cover__title gate__title">Zwei Geräte<br>sind angemeldet</h1>'
        . '<p class="gate__text">Die Edition lässt sich auf zwei Geräten nutzen. '
        . 'Wähle eines aus, das abgemeldet wird; dieses Gerät tritt an seine Stelle.</p>'
        . $form('<div class="gate__devices">' . $list . '</div>', 'Abmelden und hier anmelden'), $ed);
}

db()->prepare('UPDATE login_tokens SET used_at = ? WHERE id = ? AND used_at IS NULL')->execute([now(), $tok['token_id']]);
create_device_session($cid);
header('Location: ' . edition_url($ed) . '/index.html', true, 303);
exit;
