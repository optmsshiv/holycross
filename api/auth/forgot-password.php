<?php
/**
 * POST /api/auth/forgot-password.php  {email, csrf_token}
 * Always answers identically so account existence is never disclosed.
 * Reset tokens: random_bytes() raw value e-mailed (dev: written to
 * var/logs/reset-links.log), ONLY its SHA-256 hash stored in DB.
 */
declare(strict_types=1);
require_once __DIR__ . '/../../includes/session.php';
require_once __DIR__ . '/../../includes/csrf.php';
require_once __DIR__ . '/../../includes/validation.php';
require_once __DIR__ . '/../../includes/security_headers.php';
require_once __DIR__ . '/../../includes/mail.php';

send_security_headers();
session_bootstrap();
if (!is_post()) json_out(false, 'Method not allowed.', [], [], 405);
csrf_require();

$in    = request_input();
$email = mb_strtolower(input_str($in, 'email', 190));
$generic = 'If an account matches that address, a reset link has been sent. It expires in one hour.';

if (!v_email($email)) {
    json_out(false, 'Please enter a valid email address.', [], ['email' => 'Invalid format.'], 422);
}

/* Throttle reset requests per IP to slow enumeration/spam. */
$st = db()->prepare('SELECT COUNT(*) FROM password_resets WHERE ip_address = ? AND created_at >= ?');
$st->execute([client_ip(), date('Y-m-d H:i:s', time() - 900)]);
if ((int) $st->fetchColumn() >= 3) {
    audit_log('PASSWORD_RESET_REQUESTED', 'auth', 'Reset requests throttled for this IP.', 'failure');
    json_out(true, $generic);
}

$st = db()->prepare("SELECT id FROM users WHERE email = ? AND status = 'active' LIMIT 1");
$st->execute([$email]);
$user = $st->fetch();

if ($user) {
    $raw  = bin2hex(random_bytes(32));
    $hash = hash('sha256', $raw);
    $ttl  = (int) sec_policy()['reset_token_ttl_minutes'];
    $st = db()->prepare('INSERT INTO password_resets (user_id, token_hash, expires_at, ip_address, created_at)
                         VALUES (?,?,?,?,?)');
    $st->execute([(int) $user['id'], $hash, date('Y-m-d H:i:s', time() + $ttl * 60), client_ip(), now_mysql()]);

    $link = app_url('/admin/reset-password.php?token=' . $raw);
    if (mail_is_configured()) {
        /* Step 5: real delivery through the SMTP layer. */
        $tpl = mail_render(
            'Password reset requested',
            'We received a request to reset the password for this account. Use the button below within '
                . sec_policy()['reset_token_ttl_minutes'] . ' minutes. If you did not ask for this, ignore this message.',
            '', $link, 'Choose a new password'
        );
        $m = mail_send($email, 'Password reset for the Holy Cross Girls School CMS', $tpl['text'], $tpl['html']);
        audit_log('PASSWORD_RESET_REQUESTED', 'auth', $m['ok']
            ? 'A password reset link was issued and e-mailed via ' . $m['transport'] . '.'
            : 'A password reset link was issued but e-mail delivery failed: ' . $m['error'],
            $m['ok'] ? 'success' : 'failure', (int) $user['id']);
    } elseif (APP_ENV !== 'production') {
        /* DEV-ONLY mail substitute while SMTP is unconfigured. */
        @file_put_contents(VAR_DIR . '/logs/reset-links.log',
            date('c') . ' reset-link for ' . $email . ' : ' . $link . PHP_EOL, FILE_APPEND | LOCK_EX);
        audit_log('PASSWORD_RESET_REQUESTED', 'auth', 'A password reset link was issued.', 'success', (int) $user['id']);
    } else {
        audit_log('PASSWORD_RESET_REQUESTED', 'auth', 'A password reset link was issued (no mail transport configured).', 'success', (int) $user['id']);
    }
} else {
    audit_log('PASSWORD_RESET_REQUESTED', 'auth', 'Reset requested for an unknown or inactive address (no action).', 'failure');
}
json_out(true, $generic);
