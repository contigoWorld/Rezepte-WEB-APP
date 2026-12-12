<?php
/*
  Synchronisierung der persönlichen Daten (Favoriten, Listen, Wochenplan …) zwischen den Geräten.
  POST ?e=winter {items: {schlüssel: {v: Wert oder null, t: Zeitstempel in ms}}}
  Jede Edition hat eigene Schlüssel (Vorsilbe storage_prefix, für Winter „atelier-book:“).
  Je Schlüssel gewinnt der neuere Zeitstempel. Antwort: alle gespeicherten Einträge.
*/
declare(strict_types=1);
require __DIR__ . '/lib/bootstrap.php';

const SYNC_MAX_KEYS = 1500;
const SYNC_MAX_VALUE = 50000;
const SYNC_MAX_TOTAL = 1500000;
const SYNC_SKIP = '/:(theme|fs|installhint|timer)/'; // bleibt pro Gerät

$s = require_session();
$cid = (int) $s['customer_id'];
$ed = edition_key($_GET['e'] ?? '');
if (!$ed) { json_out(['error' => 'edition'], 422); }
if (!has_edition($cid, $ed)) { json_out(['error' => 'edition'], 403); }
$prefix = edition($ed)['storage_prefix'];
$pdo = db();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    require_same_origin();
    $items = json_in()['items'] ?? [];
    if (!is_array($items) || count($items) > SYNC_MAX_KEYS) { json_out(['error' => 'items'], 413); }

    $sqlite = $pdo->getAttribute(PDO::ATTR_DRIVER_NAME) === 'sqlite';
    $upsert = $pdo->prepare($sqlite
        ? 'INSERT INTO sync_items (customer_id, k, v, t) VALUES (?, ?, ?, ?)
           ON CONFLICT (customer_id, k) DO UPDATE SET v = excluded.v, t = excluded.t WHERE excluded.t > sync_items.t'
        : 'INSERT INTO sync_items (customer_id, k, v, t) VALUES (?, ?, ?, ?)
           ON DUPLICATE KEY UPDATE v = IF(VALUES(t) > t, VALUES(v), v), t = GREATEST(t, VALUES(t))');

    $pdo->beginTransaction();
    foreach ($items as $k => $it) {
        $k = (string) $k;
        if (strpos($k, $prefix) !== 0 || preg_match(SYNC_SKIP, $k) || strlen($k) > 190 || !is_array($it)) { continue; }
        $v = array_key_exists('v', $it) && $it['v'] !== null ? (string) $it['v'] : null;
        $t = (int) ($it['t'] ?? 0);
        if ($v !== null && strlen($v) > SYNC_MAX_VALUE) { continue; }
        if ($t <= 0 || $t > (now() + 86400) * 1000) { continue; }
        $upsert->execute([$cid, $k, $v, $t]);
    }
    $q = $pdo->prepare('SELECT COUNT(*) AS n, COALESCE(SUM(LENGTH(v)), 0) AS total FROM sync_items WHERE customer_id = ? AND SUBSTR(k, 1, ?) = ?');
    $q->execute([$cid, strlen($prefix), $prefix]);
    $sz = $q->fetch();
    if ((int) $sz['n'] > SYNC_MAX_KEYS || (int) $sz['total'] > SYNC_MAX_TOTAL) {
        $pdo->rollBack();
        json_out(['error' => 'quota'], 413);
    }
    $pdo->commit();
}

$q = $pdo->prepare('SELECT k, v, t FROM sync_items WHERE customer_id = ? AND SUBSTR(k, 1, ?) = ?');
$q->execute([$cid, strlen($prefix), $prefix]);
$out = [];
foreach ($q->fetchAll() as $r) { $out[$r['k']] = ['v' => $r['v'], 't' => (int) $r['t']]; }
json_out(['items' => (object) $out]);
