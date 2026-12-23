<?php
/**
 * HOLY CROSS GIRLS SCHOOL CMS - outgoing mail layer (Step 5)
 * Dependency-free SMTP client + PHP mail() fallback + branded templates.
 *
 * Configuration lives in .env (NEVER in the settings table — house rule:
 * secrets belong in .env). All keys ship as bracketed PLACEHOLDERS and
 * mail stays DISABLED until the school/host provides real values:
 *   HCG_MAIL_ENABLED=0|1
 *   HCG_MAIL_TRANSPORT=smtp|phpmail
 *   HCG_MAIL_SMTP_HOST / HCG_MAIL_SMTP_PORT / HCG_MAIL_SMTP_ENC(none|starttls|ssl)
 *   HCG_MAIL_SMTP_USER / HCG_MAIL_SMTP_PASS
 *   HCG_MAIL_FROM_NAME / HCG_MAIL_FROM_ADDRESS
 *
 * Honesty rules: nothing is ever "sent" silently — callers get ok/error;
 * failures never leak credentials (audit + errors carry host/port only);
 * when disabled, mail_send() reports 'not configured' and callers keep
 * their existing non-mail behaviour (e.g. dev reset-link log).
 */
declare(strict_types=1);
require_once __DIR__ . '/../config/app.php';
require_once __DIR__ . '/audit.php';

/** Effective mail configuration from .env with safe defaults. */
function mail_config(): array {
    return [
        'enabled'   => env('HCG_MAIL_ENABLED', '0') === '1',
        'transport' => in_array(env('HCG_MAIL_TRANSPORT', 'smtp'), ['smtp', 'phpmail'], true) ? env('HCG_MAIL_TRANSPORT', 'smtp') : 'smtp',
        'host'      => trim(env('HCG_MAIL_SMTP_HOST', '')),
        'port'      => (int) (env('HCG_MAIL_SMTP_PORT', '587') ?: 587),
        'enc'       => in_array(env('HCG_MAIL_SMTP_ENC', 'starttls'), ['none', 'starttls', 'ssl'], true) ? env('HCG_MAIL_SMTP_ENC', 'starttls') : 'starttls',
        'user'      => trim(env('HCG_MAIL_SMTP_USER', '')),
        'pass'      => env('HCG_MAIL_SMTP_PASS', ''),
        'from_name' => trim(env('HCG_MAIL_FROM_NAME', '')) ?: 'Holy Cross Girls School',
        'from_addr' => trim(env('HCG_MAIL_FROM_ADDRESS', '')),
    ];
}

/**
 * Mail is usable only when enabled AND the placeholders were replaced:
 * a bracketed host/address or an empty sender means "not set up yet".
 */
function mail_is_configured(): bool {
    $c = mail_config();
    if (!$c['enabled']) return false;
    if ($c['from_addr'] === '' || str_starts_with($c['from_addr'], '[') || !filter_var($c['from_addr'], FILTER_VALIDATE_EMAIL)) return false;
    if ($c['transport'] === 'smtp' && ($c['host'] === '' || str_starts_with($c['host'], '['))) return false;
    return true;
}

/** Human summary for the Settings → E-mail panel (never the password). */
function mail_status_summary(): array {
    $c = mail_config();
    return [
        'enabled'   => $c['enabled'],
        'configured'=> mail_is_configured(),
        'transport' => $c['transport'],
        'host'      => $c['host'] !== '' && !str_starts_with($c['host'], '[') ? $c['host'] . ':' . $c['port'] . ' (' . $c['enc'] . ')' : ($c['host'] !== '' ? 'placeholder' : '—'),
        'auth'      => $c['user'] !== '' && !str_starts_with($c['user'], '[') ? 'username set' : 'no auth',
        'from'      => $c['from_addr'] !== '' ? ($c['from_name'] !== '' ? $c['from_name'] . ' <' . $c['from_addr'] . '>' : $c['from_addr']) : '—',
    ];
}

/* ------------------------------------------------------------------ *
 * TEMPLATES
 * ------------------------------------------------------------------ */
/**
 * Branded multipart content (design system: deep teal header, warm
 * ivory body, gold rule). Returns ['html'=>…, 'text'=>…].
 */
function mail_render(string $title, string $intro, string $contentHtml = '', string $actionUrl = '', string $actionLabel = ''): array {
    $school = e(mail_config()['from_name']);
    $action = '';
    if ($actionUrl !== '') {
        $action = '<p style="margin:22px 0"><a href="' . e_url($actionUrl) . '" style="background:#0F4C4C;color:#ffffff;text-decoration:none;'
                . 'padding:11px 22px;border-radius:6px;font-weight:600;display:inline-block">' . e($actionLabel !== '' ? $actionLabel : 'Open') . '</a></p>';
    }
    $html = '<div style="background:#F7F4ED;padding:26px 14px;font-family:Inter,Segoe UI,Arial,sans-serif;color:#17252A">'
          . '<div style="max-width:560px;margin:0 auto;background:#ffffff;border:1px solid #DCDBD6;border-radius:8px;overflow:hidden">'
          . '<div style="background:#0F4C4C;padding:18px 24px"><span style="color:#C6A15B;font-size:11px;letter-spacing:.16em;text-transform:uppercase">' . $school . '</span>'
          . '<div style="color:#F7F4ED;font-family:Georgia,serif;font-size:20px;margin-top:4px">' . e($title) . '</div></div>'
          . '<div style="padding:22px 24px;font-size:14px;line-height:1.6">'
          . '<p style="margin:0 0 14px">' . e($intro) . '</p>'
          . ($contentHtml !== '' ? '<div style="margin:0 0 14px">' . $contentHtml . '</div>' : '')   // caller-escaped snippets only
          . $action
          . '<div style="border-top:1px solid #EFE9DC;margin-top:18px;padding-top:12px;font-size:11.5px;color:#5F6B6B">'
          . 'This message was sent automatically by the ' . $school . ' website CMS. If you did not expect it, you can safely ignore it.</div>'
          . '</div></div></div>';
    $text = $title . "\n" . str_repeat('-', max(10, mb_strlen($title))) . "\n\n" . $intro . "\n\n"
          . ($contentHtml !== '' ? trim(strip_tags($contentHtml)) . "\n\n" : '')
          . ($actionUrl !== '' ? ($actionLabel !== '' ? $actionLabel : 'Open') . ': ' . $actionUrl . "\n\n" : '')
          . '-- ' . mail_config()['from_name'] . " (automated message)\n";
    return ['html' => $html, 'text' => $text];
}

/* ------------------------------------------------------------------ *
 * MESSAGE BUILDING
 * ------------------------------------------------------------------ */
function mail_build_message(array $c, string $to, string $subject, string $text, string $html): string {
    $eol = "\r\n";
    $host = str_contains($c['from_addr'], '@') ? substr(strrchr($c['from_addr'], '@'), 1) : 'holycross-cms.local';
    $boundary = 'hcg-' . bin2hex(random_bytes(12));
    $h = [];
    $h[] = 'Date: ' . date('r');
    $h[] = 'From: ' . mail_encode_header($c['from_name']) . ' <' . $c['from_addr'] . '>';
    $h[] = 'To: ' . $to;
    $h[] = 'Subject: ' . mail_encode_header($subject);
    $h[] = 'Message-ID: <' . bin2hex(random_bytes(8)) . '@' . e($host) . '>';
    $h[] = 'MIME-Version: 1.0';
    $h[] = 'Auto-Submitted: auto-generated';
    if ($html !== '') {
        $h[] = 'Content-Type: multipart/alternative; boundary="' . $boundary . '"';
        $body = '--' . $boundary . $eol
              . 'Content-Type: text/plain; charset=UTF-8' . $eol . 'Content-Transfer-Encoding: base64' . $eol . $eol
              . chunk_split(base64_encode($text)) . $eol
              . '--' . $boundary . $eol
              . 'Content-Type: text/html; charset=UTF-8' . $eol . 'Content-Transfer-Encoding: base64' . $eol . $eol
              . chunk_split(base64_encode($html)) . $eol
              . '--' . $boundary . '--';
    } else {
        $h[] = 'Content-Type: text/plain; charset=UTF-8';
        $h[] = 'Content-Transfer-Encoding: base64';
        $body = chunk_split(base64_encode($text));
    }
    /* dot-stuffing per RFC 5321 §4.5.2 */
    $body = preg_replace('/^\./m', '..', $body);
    return implode($eol, $h) . $eol . $eol . $body;
}

function mail_encode_header(string $s): string {
    return preg_match('/[^\x20-\x7E]/', $s) ? '=?UTF-8?B?' . base64_encode($s) . '?=' : $s;
}

/* ------------------------------------------------------------------ *
 * TRANSPORTS
 * ------------------------------------------------------------------ */
/**
 * Minimal RFC 5321 client: EHLO, optional STARTTLS/SSL + AUTH LOGIN,
 * MAIL FROM / RCPT TO / DATA / QUIT in one session.
 * @return array{ok:bool,error:string}
 */
function mail_smtp_send(array $c, string $to, string $message): array {
    $proto = $c['enc'] === 'ssl' ? 'ssl' : 'tcp';
    $sock = @stream_socket_client($proto . '://' . $c['host'] . ':' . $c['port'], $errno, $errstr, 15);
    if (!$sock) return ['ok' => false, 'error' => 'Cannot reach the mail server (' . $errstr . ').'];
    stream_set_timeout($sock, 15);
    $read = function () use ($sock): string {
        $d = '';
        while (($l = fgets($sock, 512)) !== false) {
            $d .= $l;
            if (preg_match('/^\d{3} /', $l)) break;
        }
        return $d;
    };
    $code = fn(string $r): int => (int) substr($r, 0, 3);
    $talk = function (string $cmd, array $expect) use ($sock, $read, $code): array {
        fwrite($sock, $cmd . "\r\n");
        $r = $read();
        return [in_array($code($r), $expect, true), $r];
    };
    $fail = function (string $why) use ($sock): array { fclose($sock); return ['ok' => false, 'error' => $why]; };

    $r = $read();
    if ($code($r) !== 220) return $fail('The mail server refused the connection.');
    $ehlo = 'EHLO ' . (gethostname() ?: 'holycross-cms');
    [, $r] = $talk($ehlo, [250]);
    if ($code($r) !== 250) return $fail('The mail server rejected EHLO.');
    if ($c['enc'] === 'starttls') {
        [$ok] = $talk('STARTTLS', [220]);
        if (!$ok) return $fail('STARTTLS was not accepted by the mail server.');
        if (!stream_socket_enable_crypto($sock, true, STREAM_CRYPTO_METHOD_TLS_CLIENT)) return $fail('TLS negotiation failed.');
        [, $r] = $talk($ehlo, [250]);
        if ($code($r) !== 250) return $fail('The mail server rejected EHLO after TLS.');
    }
    if ($c['user'] !== '') {
        [$ok] = $talk('AUTH LOGIN', [334]);
        if (!$ok) return $fail('The mail server does not accept login authentication.');
        [$ok] = $talk(base64_encode($c['user']), [334]);
        if (!$ok) return $fail('Authentication was rejected (username step).');
        [$ok] = $talk(base64_encode($c['pass']), [235]);
        if (!$ok) return $fail('Authentication was rejected. Check the SMTP username/password in .env.');
    }
    [$ok] = $talk('MAIL FROM:<' . $c['from_addr'] . '>', [250]);
    if (!$ok) return $fail('The mail server rejected the sender address.');
    [$ok] = $talk('RCPT TO:<' . $to . '>', [250, 251]);
    if (!$ok) return $fail('The mail server rejected the recipient address.');
    [$ok] = $talk('DATA', [354]);
    if (!$ok) return $fail('The mail server refused the message data.');
    fwrite($sock, $message . "\r\n.\r\n");
    $r = $read();
    $accepted = $code($r) === 250;
    $talk('QUIT', [221]);
    fclose($sock);
    return $accepted ? ['ok' => true, 'error' => ''] : ['ok' => false, 'error' => 'The mail server did not accept the message.'];
}

/* ------------------------------------------------------------------ *
 * PUBLIC API
 * ------------------------------------------------------------------ */
/**
 * Send one message. @return array{ok:bool,error:string,transport:string}
 * Never throws; never includes credentials in errors.
 */
function mail_send(string $to, string $subject, string $text, string $html = ''): array {
    $c = mail_config();
    if (!mail_is_configured()) {
        return ['ok' => false, 'error' => 'Outgoing mail is not configured yet.', 'transport' => 'disabled'];
    }
    if (!filter_var($to, FILTER_VALIDATE_EMAIL)) {
        return ['ok' => false, 'error' => 'Invalid recipient address.', 'transport' => 'none'];
    }
    $message = mail_build_message($c, $to, $subject, $text, $html);
    if ($c['transport'] === 'phpmail') {
        $hdr = 'From: ' . mail_encode_header($c['from_name']) . ' <' . $c['from_addr'] . ">\r\n"
             . 'MIME-Version: 1.0' . "\r\n" . 'Content-Type: text/plain; charset=UTF-8';
        $ok = @mail($to, mail_encode_header($subject), $text, $hdr);
        return $ok ? ['ok' => true, 'error' => '', 'transport' => 'phpmail']
                   : ['ok' => false, 'error' => 'The server mail() function refused the message.', 'transport' => 'phpmail'];
    }
    $r = mail_smtp_send($c, $to, $message);
    return ['ok' => (bool) $r['ok'], 'error' => (string) $r['error'], 'transport' => 'smtp'];
}
