<?php
/**
 * POST /api/roles/permissions.php  {role_id, permissions: [slug,...]}   (roles.manage)
 * Replaces the grant set for a role. Guards: a role can never grant
 * itself out of existence - the Super Admin role always keeps every
 * permission, and the acting user's own role keeps roles.manage so
 * nobody locks themselves out of role administration.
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
$me = require_permission('roles.view');

$in = request_input();
$roleId = input_str($in, 'role_id');
$wanted = $in['permissions'] ?? [];
if (!v_int_id($roleId)) json_out(false, 'Invalid role.', [], ['role_id' => 'Invalid.'], 422);
if (!is_array($wanted)) $wanted = [];
$wanted = array_values(array_filter(array_map('strval', $wanted), fn($s) => preg_match('/^[a-z0-9_.-]{3,80}$/', $s)));

$st = db()->prepare('SELECT name FROM roles WHERE id = ?');
$st->execute([(int) $roleId]);
$role = $st->fetch();
if (!$role) json_out(false, 'Role not found.', [], [], 404);

if ($role['name'] === 'Super Admin') {
    json_out(false, 'The Super Admin role always holds every permission and cannot be edited.', [], [], 422);
}
if (!can_edit_role_matrix((int) $roleId)) {
    json_out(false, 'You cannot change the permissions of this role.', [], [], 403);
}
/* Non-Super Admin users can only grant permissions they hold themselves (no escalation). */
if (!has_permission((int) $me['id'], 'roles.manage')) {
    /* only newly added grants are checked; removing grants is always allowed */
    $st = db()->prepare('SELECT p.slug FROM permissions p JOIN role_permissions rp ON rp.permission_id = p.id WHERE rp.role_id = ?');
    $st->execute([(int) $roleId]);
    $current = array_column($st->fetchAll(), 'slug');
    $added = array_diff($wanted, $current);
    $notHeld = array_filter($added, fn($slug) => !has_permission((int) $me['id'], $slug));
    if ($notHeld) json_out(false, 'You can only grant permissions you hold yourself: ' . implode(', ', $notHeld) . '.', [], [], 403);
}

/* validate slugs against the catalogue */
$ph = implode(',', array_fill(0, count($wanted) ?: 1, '?'));
$st = db()->prepare("SELECT id, slug FROM permissions WHERE slug IN ($ph)");
$st->execute($wanted ?: [null]);
$found = $st->fetchAll();
$bySlug = array_column($found, 'id', 'slug');
$missing = array_diff($wanted, array_keys($bySlug));
if ($missing) json_out(false, 'Unknown permissions: ' . implode(', ', $missing), [], [], 422);

db()->beginTransaction();
try {
    $st = db()->prepare('DELETE FROM role_permissions WHERE role_id = ?');
    $st->execute([(int) $roleId]);
    $st = db()->prepare('INSERT INTO role_permissions (role_id, permission_id) VALUES (?,?)');
    foreach ($found as $p) $st->execute([(int) $roleId, (int) $p['id']]);
    db()->commit();
} catch (Throwable $e) {
    db()->rollBack();
    app_fail($e, 'role-permissions');
}
permissions_bump();
audit_log('PERMISSION_CHANGED', 'roles', 'Permission set replaced for role ' . $role['name'] . ' (' . count($found) . ' grants).');
json_out(true, 'Permissions saved for ' . $role['name'] . '.', ['count' => count($found)]);
