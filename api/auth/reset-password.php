<?php
/**
 * POST /api/auth/reset-password.php  {token, password, password_confirm, csrf_token}
 * Token is single-use, hashed at rest, expires, and is invalidated on use.
 * Responses never reveal whether the token belonged to a real account
 * beyond "this link is no longer valid".
 */
declare(strict_types=1);
require_once __DIR__ . '/../../includes/session.php';
require_once __DIR__ . '/../../includes/csrf.php';
require_once __DIR__ . '/../../includes/validation.php';
require_once __DIR__ . '/../../includes/security_headers.php';

send_security_headers();
session_bootstrap();
if (!is_post()) json_out(false, 'Method not allowed.', [], [], 405);
csrf_require();

$in    = request_input();
$token = input_str($in, 'token', 128);
$pw    = (string) ($in['password'] ?? '');
$pw2   = (string) ($in['password_confirm'] ?? '');
$invalid = 'This reset link is invalid or has expired. Please request a new one.';

if ($token === '' || !preg_match('/^[a-f0-9]{64}$/', $token)) json_out(false, $invalid, [], [], 422);
if ($pw !== $pw2) json_out(false, 'The new passwords do not match.', [], ['password_confirm' => 'Mismatch.'], 422);

$errs = password_policy_errors($pw);
if ($errs) json_out(false, 'The new password does not meet the policy: it needs ' . implode(', ', $errs) . '.',
                    [], ['password' => 'Too weak.'], 422);

$hash = hash('sha256', $token);
$st = db()->prepare('SELECT r.id, r.user_id, r.used_at, r.expires_at, u.status
                     FROM password_resets r JOIN users u ON u.id = r.user_id
                     WHERE r.token_hash = ? LIMIT 1');
$st->execute([$hash]);
$row = $st->fetch();
if (!$row || $row['used_at'] !== null || strtotime($row['expires_at']) < time() || $row['status'] !== 'active') {
    audit_log('PASSWORD_RESET_FAILED', 'auth', 'Reset attempted with an invalid, used or expired link.', 'failure', $row ? (int) $row['user_id'] : null);
    json_out(false, $invalid, [], [], 422);
}

$uid = (int) $row['user_id'];
/* Same password as before? Disallow reuse of the current hash. */
$st = db()->prepare('SELECT password_hash FROM users WHERE id = ?');
$st->execute([$uid]);
if (password_verify($pw, (string) $st->fetchColumn())) {
    json_out(false, 'The new password must be different from the current one.', [], ['password' => 'Reused.'], 422);
}

$st = db()->prepare('UPDATE users SET password_hash = ?, must_change_password = 0, updated_at = ? WHERE id = ?');
$st->execute([password_hash($pw, PASSWORD_DEFAULT), now_mysql(), $uid]);
$st = db()->prepare('UPDATE password_resets SET used_at = ? WHERE id = ?');
$st->execute([now_mysql(), (int) $row['id']]);
session_revoke_user($uid);                       // every existing session must re-authenticate
audit_log('PASSWORD_RESET', 'auth', 'Password reset completed via e-mail link.', 'success', $uid);
json_out(true, 'Your password has been reset. You can sign in now.', ['redirect' => '/admin/login.php']);
