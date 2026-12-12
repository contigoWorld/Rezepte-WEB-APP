<?php
/*
  Löst einen Geschenkcode ein: POST {code, email, edition}. Die Edition der Seite gilt,
  wenn der Code ohne Vorsilbe eingegeben wird; maßgeblich ist die Edition des Codes.
  Schaltet die Edition für das Konto frei (legt es bei Bedarf an) und schickt den Anmelde-Link.
*/
declare(strict_types=1);
require __DIR__ . '/lib/bootstrap.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') { json_out(['error' => 'method'], 405); }
require_same_origin();
if (!rate_limit(client_ip_bucket('redeem'), 10, 3600)) { json_out(['error' => 'rate'], 429); }

$in = json_in();
$pageEd = edition_key($in['edition'] ?? '') ?: first_edition();
$code = norm_code((string) ($in['code'] ?? ''), $pageEd);
$email = norm_email((string) ($in['email'] ?? ''));
if ($code === '') { json_out(['error' => 'code'], 422); }
if (!valid_email($email)) { json_out(['error' => 'email'], 422); }

$pdo = db();
$pdo->beginTransaction();
$q = $pdo->prepare('SELECT * FROM gifts WHERE code = ?');
$q->execute([$code]);
$g = $q->fetch();
if (!$g || $g['status'] === 'revoked' || !edition_key($g['edition'])) { $pdo->rollBack(); json_out(['error' => 'code'], 404); }
if ($g['status'] === 'redeemed') { $pdo->rollBack(); json_out(['error' => 'used'], 409); }
$ed = $g['edition'];

$existing = find_customer($email);
if ($existing && $existing['status'] === 'active' && has_edition((int) $existing['id'], $ed)) {
    // Hat diese Edition schon: Code bleibt unberührt, damit er weitergegeben werden kann.
    $pdo->rollBack();
    json_out(['error' => 'has_access'], 409);
}

$cid = upsert_customer($email);
grant_edition($cid, $ed, ['source' => 'gift', 'order_ref' => $g['order_ref']]);
$u = $pdo->prepare('UPDATE gifts SET status = \'redeemed\', redeemed_at = ?, redeemed_customer_id = ? WHERE id = ? AND status = \'open\'');
$u->execute([now(), $cid, $g['id']]);
if ($u->rowCount() !== 1) { $pdo->rollBack(); json_out(['error' => 'used'], 409); }
$pdo->commit();

try { send_login_link(customer_by_id($cid), $ed, 'gift'); } catch (Throwable $e) {
    error_log('gift mail: ' . $e->getMessage());
    json_out(['error' => 'mail'], 500);
}
json_out(['ok' => true, 'edition' => $ed]);
