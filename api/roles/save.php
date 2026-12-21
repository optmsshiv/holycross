<?php
/**
 * POST /api/roles/save.php  {id?, name, description}   (roles.manage)
 * Creates/renames roles. Seeded system roles keep their identity.
 */
declare(strict_types=1);
require_once __DIR__ . '/../../includes/auth.php';
require_once __DIR__ . '/../../includes/csrf.php';
require_once __DIR__ . '/../../includes/validation.php';
require_once __DIR__ . '/../../includes/security_headers.php';

send_security_headers();
session_bootstrap();
if (!is_post()) json_out(false, 'Method not allowed.', [], [], 405);
csrf_require();
require_permission('roles.manage');

$in   = request_input();
$id   = input_str($in, 'id');
$name = input_str($in, 'name', 60);
$desc = input_str($in, 'description', 255);
$errors = [];
if (!v_len($name, 2, 60)) $errors['name'] = 'Role name: 2-60 characters.';
if ($id !== '' && !v_int_id($id)) $errors['id'] = 'Invalid role.';
if (!$errors) {
    $st = db()->prepare('SELECT id FROM roles WHERE name = ? AND (? = 0 OR id <> ?) LIMIT 1');
    $st->execute([$name, $id === '' ? 0 : 1, $id === '' ? 0 : (int) $id]);
    if ($st->fetch()) $errors['name'] = 'A role with this name already exists.';
}
if ($errors) json_out(false, 'Please review the highlighted fields.', [], $errors, 422);

if ($id === '') {
    $st = db()->prepare('INSERT INTO roles (name, description) VALUES (?,?)');
    $st->execute([$name, $desc]);
    audit_log('ROLE_CHANGED', 'roles', 'Role created: ' . $name);
    json_out(true, 'Role created.', ['id' => (int) db()->lastInsertId()]);
}
$st = db()->prepare('UPDATE roles SET name = ?, description = ?, updated_at = ? WHERE id = ?');
$st->execute([$name, $desc, now_mysql(), (int) $id]);
audit_log('ROLE_CHANGED', 'roles', 'Role updated: ' . $name);
permissions_bump();
json_out(true, 'Role updated.', ['id' => (int) $id]);
