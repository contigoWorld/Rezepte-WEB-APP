<?php
/* Fordert einen Anmelde-Link an. Antwortet immer gleich, damit niemand prüfen kann, wer gekauft hat. */
declare(strict_types=1);
require __DIR__ . '/lib/bootstrap.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') { json_out(['error' => 'method'], 405); }
require_same_origin();

$email = norm_email((string) (json_in()['email'] ?? ''));
if (!valid_email($email)) { json_out(['error' => 'email'], 422); }
if (!rate_limit(client_ip_bucket('login'), 10, 3600) || !rate_limit('login:' . hash('sha256', $email), 5, 3600)) {
    json_out(['error' => 'rate'], 429);
}

$c = find_customer($email);
if ($c && $c['status'] === 'active') {
    try { send_login_link($c); } catch (Throwable $e) {
        error_log('login mail: ' . $e->getMessage());
        json_out(['error' => 'mail'], 500);
    }
}
json_out(['ok' => true]);
