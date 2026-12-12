<?php
/*
  Konto dieses Geräts.
  GET ?e=winter: E-Mail, Vorname, Editionen, angemeldete Geräte.
                 401 = nicht angemeldet, 403 = angemeldet, aber diese Edition nicht freigeschaltet.
  POST {action:"logout"}: dieses Gerät abmelden (für alle Editionen).
  POST {action:"remove", id}: ein anderes Gerät abmelden.
*/
declare(strict_types=1);
require __DIR__ . '/lib/bootstrap.php';

$s = require_session();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    require_same_origin();
    $in = json_in();
    $action = (string) ($in['action'] ?? '');
    if ($action === 'logout') {
        db()->prepare('UPDATE devices SET revoked_at = ? WHERE id = ?')->execute([now(), $s['device_id']]);
        clear_session_cookie();
        json_out(['ok' => true]);
    }
    if ($action === 'remove') {
        $id = (int) ($in['id'] ?? 0);
        if ($id === (int) $s['device_id']) { json_out(['error' => 'self'], 422); }
        db()->prepare('UPDATE devices SET revoked_at = ? WHERE id = ? AND customer_id = ? AND revoked_at IS NULL')
            ->execute([now(), $id, $s['customer_id']]);
        json_out(['ok' => true]);
    }
    json_out(['error' => 'action'], 400);
}

$cid = (int) $s['customer_id'];
$ed = edition_key($_GET['e'] ?? '');
if ($ed && !has_edition($cid, $ed)) { json_out(['error' => 'edition', 'email' => $s['email']], 403); }

$q = db()->prepare('SELECT edition FROM entitlements WHERE customer_id = ? AND revoked_at IS NULL ORDER BY created_at');
$q->execute([$cid]);
$eds = array_values(array_filter(array_map(function ($r) {
    $k = edition_key($r['edition']);
    return $k ? ['key' => $k, 'title' => edition($k)['title']] : null;
}, $q->fetchAll())));

$devices = array_map(function ($d) use ($s) {
    return [
        'id' => (int) $d['id'],
        'label' => $d['label'],
        'since' => (int) $d['created_at'],
        'last' => (int) $d['last_seen_at'],
        'current' => (int) $d['id'] === (int) $s['device_id'],
    ];
}, active_devices($cid));

json_out([
    'email' => $s['email'],
    'firstname' => $s['firstname'],
    'editions' => $eds,
    'devices' => $devices,
    'max' => (int) cfg('max_devices'),
]);
