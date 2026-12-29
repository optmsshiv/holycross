<?php
/**
 * POST /api/users/save.php  (create or update a user account)
 * create: users.create · update: users.edit  · CSRF + validation + prepared SQL.
 * Fields: id?, name, email, username, role_id, status?, password (create only
 * or optional reset-on-edit), must_change_password?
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

$in  = request_input();
$id  = input_str($in, 'id');
$isCreate = ($id === '');
require_permission($isCreate ? 'users.create' : 'users.edit');
$me = current_user();

$name  = input_str($in, 'name', 120);
$email = mb_strtolower(input_str($in, 'email', 190));
$username = mb_strtolower(input_str($in, 'username', 60));
$roleId = input_str($in, 'role_id');
$status = input_str($in, 'status') ?: 'active';
$pw  = (string) ($in['password'] ?? '');
$pw2 = (string) ($in['password_confirm'] ?? '');
$mustChange = !empty($in['must_change_password']) ? 1 : 0;

$errors = [];
if (!v_name($name))                $errors['name'] = 'Enter the full name (2-120 characters).';
if (!v_email($email))              $errors['email'] = 'Enter a valid email address.';
if (!v_username($username))        $errors['username'] = '3-60 characters: letters, numbers, dot, dash, underscore.';
if (!v_int_id($roleId))            $errors['role_id'] = 'Choose a role.';
if (!v_in($status, ['active', 'inactive', 'suspended'])) $errors['status'] = 'Invalid status.';
if ($isCreate && $pw === '')       $errors['password'] = 'Set an initial password.';
if ($pw !== '' && $pw !== $pw2)    $errors['password_confirm'] = 'The passwords do not match.';
if ($pw !== '') {
    $pe = password_policy_errors($pw);
    if ($pe) $errors['password'] = 'Needs ' . implode(', ', $pe) . '.';
}
/* uniqueness */
if (!$errors) {
    $st = db()->prepare('SELECT id FROM users WHERE (email = ? OR username = ?) AND (? = 0 OR id <> ?) LIMIT 1');
    $st->execute([$email, $username, $isCreate ? 0 : 1, $isCreate ? 0 : (int) $id]);
    if ($st->fetch()) $errors['email'] = 'That email or username is already registered.';
    $st = db()->prepare('SELECT id, name FROM roles WHERE id = ? LIMIT 1');
    $st->execute([(int) $roleId]);
    $roleRow = $st->fetch();
    if (!$roleRow) $errors['role_id'] = 'Unknown role.';
    elseif ($roleRow['name'] === 'Super Admin' && !is_super_admin_user()) {
        $errors['role_id'] = 'Only a Super Admin can assign the Super Admin role.';
    }
}
/* guards: last active super admin must survive; role changes audited */
if (!$errors && !$isCreate) {
    $st = db()->prepare('SELECT u.role_id, u.status, r.name FROM users u JOIN roles r ON r.id = u.role_id WHERE u.id = ?');
    $st->execute([(int) $id]);
    $old = $st->fetch();
    if (!$old) json_out(false, 'User not found.', [], [], 404);
    $oldRoleId = (int) $old['role_id'];
    if (!can_change_user_role() && (int) $old['role_id'] !== (int) $roleId) {
        $errors['role_id'] = 'Only a Super Admin can change the role of an account.';
    }
    if (!is_super_admin_user()) {
        if ($old['name'] === 'Super Admin') {
            $errors['name'] = 'Only a Super Admin can change this account.';
        } elseif ($old['name'] === 'Administrator' && $old['status'] !== $status) {
            $errors['status'] = 'Only a Super Admin can deactivate or reactivate an Administrator account.';
        }
    }
    if ($old['name'] === 'Super Admin' && ($status !== 'active' || (int) $old['role_id'] !== (int) $roleId)) {
        $st = db()->prepare("SELECT COUNT(*) FROM users u JOIN roles r ON r.id = u.role_id
                             WHERE r.name = 'Super Admin' AND u.status = 'active' AND u.id <> ?");
        $st->execute([(int) $id]);
        if ((int) $st->fetchColumn() === 0) {
            $errors['status'] = 'The last active Super Admin cannot be demoted or deactivated.';
        }
    }
    if ((int) $id === (int) $me['id'] && $status !== 'active') {
        $errors['status'] = 'You cannot deactivate your own account.';
    }
}
if ($errors) json_out(false, 'Please review the highlighted fields.', [], $errors, 422);

if ($isCreate) {
    $st = db()->prepare('INSERT INTO users (name, email, username, password_hash, role_id, status, must_change_password, created_at, updated_at)
                         VALUES (?,?,?,?,?,?,?,?,?)');
    $st->execute([$name, $email, $username, password_hash($pw, PASSWORD_DEFAULT), (int) $roleId, $status, 1, now_mysql(), now_mysql()]);
    $newId = (int) db()->lastInsertId();
    audit_log('USER_CREATED', 'users', 'Account created for ' . $email . ' (role id ' . (int) $roleId . '). New sign-in must change password.', 'success', null, $newId);
    json_out(true, 'User created. They must change the temporary password at first sign-in.', ['id' => $newId]);
}

if ($pw !== '') {
    $st = db()->prepare('UPDATE users SET name=?, email=?, username=?, role_id=?, status=?, password_hash=?, must_change_password=?, updated_at=? WHERE id=?');
    $st->execute([$name, $email, $username, (int) $roleId, $status, password_hash($pw, PASSWORD_DEFAULT), 1, now_mysql(), (int) $id]);
    session_revoke_user((int) $id, (int) $id === (int) $me['id']);
    audit_log('USER_UPDATED', 'users', 'Account ' . $email . ' updated; password reset by administrator; other sessions revoked.', 'success', null, (int) $id);
} else {
    $st = db()->prepare('UPDATE users SET name=?, email=?, username=?, role_id=?, status=?, must_change_password=?, updated_at=? WHERE id=?');
    $st->execute([$name, $email, $username, (int) $roleId, $status, $mustChange, now_mysql(), (int) $id]);
    if ($status !== 'active') {
        session_revoke_user((int) $id);
        audit_log('USER_DEACTIVATED', 'users', 'Account ' . $email . ' set to ' . $status . '; sessions revoked.', 'success', null, (int) $id);
    } else {
        audit_log('USER_UPDATED', 'users', 'Account ' . $email . ' updated.', 'success', null, (int) $id);
    }
}
if (!$isCreate && (int) ($oldRoleId ?? 0) !== (int) $roleId) {
    audit_log('ROLE_CHANGED', 'users', 'Role of ' . $email . ' set to role id ' . (int) $roleId . '.', 'success', null, (int) $id);
}
permissions_bump();
json_out(true, 'User updated.', ['id' => (int) $id]);
