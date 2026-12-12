<?php
/*
  EAT SMART. AGE SLOW. – Winter-Edition (Atelier for Food)
  © 2026 Stefan Schlegel. Alle Rechte vorbehalten.

  Mailversand ohne Zusatzbibliothek: SMTP mit STARTTLS (Port 587) oder SSL (Port 465) und Anmeldung.
  Im Modus 'file' werden Mails nur als .eml-Datei in private/data/mails/ (lokal api/_data/mails/) abgelegt (zum Testen).
*/
declare(strict_types=1);

function mail_html(string $hi, string $lead, string $url, string $button, string $foot): string
{
    $wrap = 'font-family:Georgia,\'Times New Roman\',serif;color:#2b1d24;';
    return '<!DOCTYPE html><html lang="de"><head><meta charset="UTF-8"></head>'
        . '<body style="margin:0;padding:0;background:#f6f1ee;">'
        . '<table role="presentation" width="100%" cellpadding="0" cellspacing="0" style="background:#f6f1ee;"><tr><td align="center" style="padding:32px 16px;">'
        . '<table role="presentation" width="100%" cellpadding="0" cellspacing="0" style="max-width:520px;background:#ffffff;' . $wrap . '">'
        . '<tr><td style="background:#28111d;color:#f3e9e4;padding:28px 32px;text-align:center;letter-spacing:.18em;font-size:18px;">EAT SMART. AGE SLOW.'
        . '<div style="font-family:Helvetica,Arial,sans-serif;font-size:10px;letter-spacing:.3em;margin-top:8px;color:#d0b8a8;">WINTER &middot; EDITION 01</div></td></tr>'
        . '<tr><td style="padding:32px;font-size:17px;line-height:1.6;">'
        . '<p style="margin:0 0 16px;">' . e($hi) . '</p>'
        . '<p style="margin:0 0 28px;">' . e($lead) . '</p>'
        . '<p style="margin:0 0 28px;text-align:center;"><a href="' . e($url) . '" style="display:inline-block;background:#28111d;color:#ffffff;text-decoration:none;'
        . 'font-family:Helvetica,Arial,sans-serif;font-size:12px;letter-spacing:.2em;text-transform:uppercase;padding:14px 28px;">' . e($button) . '</a></p>'
        . '<p style="margin:0 0 24px;font-family:Helvetica,Arial,sans-serif;font-size:13px;line-height:1.6;color:#6b5a62;">' . $foot . '</p>'
        . '<p style="margin:0;">Herzlich<br>Martina Caldi &middot; Atelier for Food</p>'
        . '</td></tr></table>'
        . '<p style="font-family:Helvetica,Arial,sans-serif;font-size:11px;color:#8a7a80;margin:16px 0 0;">Falls der Knopf nicht funktioniert: ' . e($url) . '</p>'
        . '</td></tr></table></body></html>';
}

/* $attachment: ['name' => ..., 'type' => ..., 'data' => Binärdaten] */
function send_mail(string $to, string $subject, string $text, string $html, ?array $attachment = null): void
{
    $m = cfg('mail');
    $from = $m['from'];
    $fromName = $m['from_name'];
    $domain = substr(strrchr($from, '@') ?: '@localhost', 1);
    $b1 = 'b1_' . bin2hex(random_bytes(8));
    $b2 = 'b2_' . bin2hex(random_bytes(8));

    $headers = [
        'Date: ' . date('r'),
        'From: ' . mb_encode_mimeheader($fromName, 'UTF-8', 'Q') . " <$from>",
        "To: <$to>",
        'Subject: ' . mb_encode_mimeheader($subject, 'UTF-8', 'Q'),
        'Message-ID: <' . bin2hex(random_bytes(12)) . "@$domain>",
        'MIME-Version: 1.0',
    ];
    $alt = "--$b2\r\nContent-Type: text/plain; charset=UTF-8\r\nContent-Transfer-Encoding: base64\r\n\r\n"
         . chunk_split(base64_encode($text))
         . "--$b2\r\nContent-Type: text/html; charset=UTF-8\r\nContent-Transfer-Encoding: base64\r\n\r\n"
         . chunk_split(base64_encode($html))
         . "--$b2--\r\n";
    if ($attachment) {
        $headers[] = "Content-Type: multipart/mixed; boundary=\"$b1\"";
        $body = "--$b1\r\nContent-Type: multipart/alternative; boundary=\"$b2\"\r\n\r\n" . $alt
              . "--$b1\r\nContent-Type: {$attachment['type']}; name=\"{$attachment['name']}\"\r\n"
              . "Content-Disposition: attachment; filename=\"{$attachment['name']}\"\r\n"
              . "Content-Transfer-Encoding: base64\r\n\r\n"
              . chunk_split(base64_encode($attachment['data']))
              . "--$b1--\r\n";
    } else {
        $headers[] = "Content-Type: multipart/alternative; boundary=\"$b2\"";
        $body = $alt;
    }
    $message = implode("\r\n", $headers) . "\r\n\r\n" . $body;

    if (($m['mode'] ?? 'file') !== 'smtp') {
        $dir = data_dir() . '/mails';
        if (!is_dir($dir)) { mkdir($dir, 0700, true); }
        $name = date('Ymd-His') . '-' . preg_replace('/[^a-z0-9]+/i', '_', $to) . '-' . bin2hex(random_bytes(3)) . '.eml';
        file_put_contents("$dir/$name", $message);
        return;
    }
    smtp_send($m, $from, $to, $message);
}

function smtp_send(array $m, string $from, string $to, string $message): void
{
    $port = (int) $m['port'];
    $host = ($port === 465 ? 'ssl://' : 'tcp://') . $m['host'] . ':' . $port;
    $ctx = stream_context_create(['ssl' => ['verify_peer' => true, 'verify_peer_name' => true]]);
    $fp = @stream_socket_client($host, $errno, $errstr, 20, STREAM_CLIENT_CONNECT, $ctx);
    if (!$fp) { throw new RuntimeException("SMTP: Verbindung fehlgeschlagen ($errstr)"); }
    stream_set_timeout($fp, 20);

    $read = function () use ($fp): string {
        $out = '';
        while (($line = fgets($fp, 515)) !== false) {
            $out .= $line;
            if (strlen($line) < 4 || $line[3] !== '-') { break; }
        }
        return $out;
    };
    $cmd = function (string $c, array $ok) use ($fp, $read): string {
        if ($c !== '') { fwrite($fp, $c . "\r\n"); }
        $r = $read();
        if (!in_array((int) substr($r, 0, 3), $ok, true)) {
            throw new RuntimeException('SMTP: ' . trim(preg_replace('/AUTH.*/i', 'AUTH …', $c)) . ' → ' . trim($r));
        }
        return $r;
    };

    $helo = 'edition.atelierforfood.de';
    $cmd('', [220]);
    $cmd("EHLO $helo", [250]);
    if ($port !== 465) {
        $cmd('STARTTLS', [220]);
        if (!stream_socket_enable_crypto($fp, true, STREAM_CRYPTO_METHOD_TLSv1_2_CLIENT | STREAM_CRYPTO_METHOD_TLSv1_3_CLIENT)) {
            throw new RuntimeException('SMTP: TLS fehlgeschlagen');
        }
        $cmd("EHLO $helo", [250]);
    }
    $cmd('AUTH LOGIN', [334]);
    $cmd(base64_encode($m['user']), [334]);
    $cmd(base64_encode($m['pass']), [235]);
    $cmd("MAIL FROM:<$from>", [250]);
    $cmd("RCPT TO:<$to>", [250, 251]);
    $cmd('DATA', [354]);
    // Zeilen, die mit einem Punkt beginnen, verdoppeln (SMTP-Regel).
    $data = preg_replace('/^\./m', '..', $message);
    $cmd($data . "\r\n.", [250]);
    $cmd('QUIT', [221]);
    fclose($fp);
}
