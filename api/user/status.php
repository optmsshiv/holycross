<?php
/**
 * POST /api/users/status.php  {id, status}   (users.edit; deactivation preferred over deletion)
 * Revokes the target user's sessions when leaving 'active'.
 */
declare(strict_types=1);
require_once __DIR__ . '/../../includes/auth.php';
require_once __DIR__ . '/../../includes/csrf.php';
require_once __DIR__ . '/../../includes/validation.php';
require_once __DIR__ . '/../../includes/security_headers.php';
require_once __DIR__ . '/../../includes/user_guard.php';

send_security_headers();
session_bootstrap();
if (!is_post()) json_out(false, 'Method not allowed.', [], [], 405);
csrf_require();
$me = require_permission('users.edit');

$in = request_input();
$id = input_str($in, 'id');
$status = input_str($in, 'status');
if (!v_int_id($id)) json_out(false, 'Invalid user.', [], ['id' => 'Invalid.'], 422);
if (!v_in($status, ['active', 'inactive', 'suspended'])) json_out(false, 'Invalid status.', [], ['status' => 'Invalid.'], 422);
$uid = (int) $id;
if ($uid === (int) $me['id']) json_out(false, 'You cannot change your own status here.', [], [], 422);

$st = db()->prepare('SELECT u.email, u.role_id, r.name FROM users u JOIN roles r ON r.id = u.role_id WHERE u.id = ?');
$st->execute([$uid]);
$row = $st->fetch();
if (!$row) json_out(false, 'User not found.', [], [], 404);
if (in_array($row['name'], ['Super Admin', 'Administrator'], true) && !is_super_admin_user()) {
    json_out(false, 'Only a Super Admin can change the status of this account.', [], [], 403);
}

if ($row['name'] === 'Super Admin' && $status !== 'active') {
    $st = db()->prepare("SELECT COUNT(*) FROM users u JOIN roles r ON r.id = u.role_id
                         WHERE r.name = 'Super Admin' AND u.status = 'active' AND u.id <> ?");
    $st->execute([$uid]);
    if ((int) $st->fetchColumn() === 0) {
        json_out(false, 'The last active Super Admin cannot be deactivated.', [], [], 422);
    }
}

$st = db()->prepare('UPDATE users SET status = ?, updated_at = ? WHERE id = ?');
$st->execute([$status, now_mysql(), $uid]);
if ($status !== 'active') {
    session_revoke_user($uid);
    audit_log('USER_DEACTIVATED', 'users', 'Account ' . $row['email'] . ' set to ' . $status . '; sessions revoked.', 'success', null, $uid);
} else {
    audit_log('USER_UPDATED', 'users', 'Account ' . $row['email'] . ' re-activated.', 'success', null, $uid);
}
json_out(true, 'Status updated to ' . $status . '.');
