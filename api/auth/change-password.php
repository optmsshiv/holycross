<?php
/**
 * POST /api/auth/change-password.php  {current_password, password, password_confirm, csrf_token}
 * Authenticated + CSRF. Verifies the current password first, applies the
 * shared policy, revokes OTHER sessions, audits.
 */
declare(strict_types=1);
require_once __DIR__ . '/../../includes/auth.php';
require_once __DIR__ . '/../../includes/csrf.php';
require_once __DIR__ . '/../../includes/validation.php';
require_once __DIR__ . '/../../includes/security_headers.php';

send_security_headers();
session_bootstrap();
if (!is_post()) json_out(false, 'Method not allowed.', [], [], 405);
$u = require_login();
csrf_require();

$in   = request_input();
$cur  = (string) ($in['current_password'] ?? '');
$pw   = (string) ($in['password'] ?? '');
$pw2  = (string) ($in['password_confirm'] ?? '');
$uid  = (int) $u['id'];

$st = db()->prepare('SELECT password_hash FROM users WHERE id = ?');
$st->execute([$uid]);
$hash = (string) $st->fetchColumn();
if ($cur === '' || !password_verify($cur, $hash)) {
    audit_log('PASSWORD_CHANGE_FAILED', 'auth', 'Current password did not verify.', 'failure', $uid);
    json_out(false, 'The current password is incorrect.', [], ['current_password' => 'Incorrect.'], 422);
}
if ($pw !== $pw2) json_out(false, 'The new passwords do not match.', [], ['password_confirm' => 'Mismatch.'], 422);
$errs = password_policy_errors($pw);
if ($errs) json_out(false, 'The new password does not meet the policy: it needs ' . implode(', ', $errs) . '.',
                    [], ['password' => 'Too weak.'], 422);
if (password_verify($pw, $hash)) {
    json_out(false, 'The new password must be different from the current one.', [], ['password' => 'Reused.'], 422);
}

$st = db()->prepare('UPDATE users SET password_hash = ?, must_change_password = 0, updated_at = ? WHERE id = ?');
$st->execute([password_hash($pw, PASSWORD_DEFAULT), now_mysql(), $uid]);
session_revoke_user($uid, true);                 // keep this session, drop the rest
audit_log('PASSWORD_CHANGED', 'auth', 'Password changed from the account screen.', 'success', $uid);
json_out(true, 'Your password has been changed.', ['redirect' => '/admin/profile.php']);
