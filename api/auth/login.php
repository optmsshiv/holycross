<?php
/**
 * POST /api/auth/login.php   {identifier, password, csrf_token}
 * -> {success, message, redirect}
 * Never returns passwords, hashes, session ids or internal details.
 */
declare(strict_types=1);
require_once __DIR__ . '/../../includes/session.php';
require_once __DIR__ . '/../../includes/csrf.php';
require_once __DIR__ . '/../../includes/permissions.php';
require_once __DIR__ . '/../../includes/validation.php';
require_once __DIR__ . '/../../includes/security_headers.php';

send_security_headers();
session_bootstrap();
if (!is_post()) json_out(false, 'Method not allowed.', [], [], 405);
csrf_require();

$in   = request_input();
$ident = input_str($in, 'identifier', 190);
$pass  = (string) ($in['password'] ?? '');

if ($ident === '' || $pass === '') {
    json_out(false, 'Unable to sign in. Please check your credentials and try again.', [], [], 422);
}

/* Brute-force guard before touching the account table. */
if (login_locked($ident)) {
    login_record($ident, false);
    audit_log('LOGIN_FAILED', 'auth', 'Sign-in refused while throttled for repeated failures.', 'failure');
    json_out(false, 'Too many attempts. Please try again in ' . login_lock_remaining_minutes($ident) . ' minute(s).', [], [], 429);
}

$st = db()->prepare('SELECT id, password_hash, status, must_change_password FROM users
                     WHERE email = ? OR username = ? LIMIT 1');
$st->execute([$ident, $ident]);
$user = $st->fetch();

/* Same message and same cost path whether the account exists or not. */
$ok = $user && password_verify($pass, $user['password_hash']);
if (!$user) password_verify($pass, password_hash('dummy-timing-equalizer', PASSWORD_DEFAULT));

if (!$ok) {
    login_record($ident, false);
    audit_log('LOGIN_FAILED', 'auth', 'Invalid credentials submitted.', 'failure');
    json_out(false, 'Unable to sign in. Please check your credentials and try again.', [], [], 401);
}
if ($user['status'] !== 'active') {
    login_record($ident, false);
    audit_log('LOGIN_FAILED', 'auth', 'Sign-in attempted on a non-active account.', 'failure');
    json_out(false, 'Unable to sign in. Please check your credentials and try again.', [], [], 401);
}

/* --- authenticated --- */
login_record($ident, true);
session_regenerate_id(true);                       // fresh id post-auth
session_partitioned_cookie();                      // keep framed-preview sessions alive
$_SESSION = [];
session_bootstrap();
$_SESSION['user_id']    = (int) $user['id'];
$_SESSION['login_at']   = time();
user_permissions((int) $user['id'], true);         // prime permission cache
session_track_login((int) $user['id']);

$st = db()->prepare('UPDATE users SET last_login_at = ? WHERE id = ?');
$st->execute([now_mysql(), (int) $user['id']]);
audit_log('LOGIN_SUCCESS', 'auth', 'Signed in to the administration area.', 'success', (int) $user['id']);

$redirect = (int) $user['must_change_password'] === 1
    ? '/admin/change-password.php?force=1'
    : '/admin/dashboard.php';
json_out(true, 'Signed in.', ['redirect' => $redirect]);
