<?php
/** Rename / describe a role. roles.manage. */
declare(strict_types=1);
require_once __DIR__ . '/../includes/layout.php';
require_once __DIR__ . '/../../includes/validation.php';

admin_page_start('Edit Role', ['Roles', 'Edit']);
require_permission('roles.manage');

$id = $_GET['id'] ?? '';
if (!v_int_id($id)) redirect('/admin/roles/index.php');
$st = db()->prepare('SELECT * FROM roles WHERE id = ?');
$st->execute([(int) $id]);
$role = $st->fetch();
if (!$role) redirect('/admin/roles/index.php');

echo '<div class="adm-card"><div class="adm-form-msg" data-form-msg hidden></div>'
   . '<form data-api="/api/roles/save.php" data-redirect="/admin/roles/index.php" novalidate>'
   . csrf_field()
   . '<input type="hidden" name="id" value="' . (int) $role['id'] . '">'
   . adm_field('name', 'Role name', 'text', $role['name'], true)
   . adm_field('description', 'Description', 'text', $role['description'])
   . '<button class="adm-btn" type="submit">Save role</button> '
   . '<a class="adm-btn adm-btn--ghost" href="/admin/roles/index.php">Cancel</a>'
   . '</form></div>';

admin_page_end();
