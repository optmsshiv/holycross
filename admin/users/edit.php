<?php
/** Edit a user account. users.edit. */
declare(strict_types=1);
require_once __DIR__ . '/../includes/layout.php';
require_once __DIR__ . '/form_partial.php';
require_once __DIR__ . '/../../includes/validation.php';

admin_page_start('Edit User', ['Users', 'Edit']);
require_permission('users.edit');

$id = $_GET['id'] ?? '';
if (!v_int_id($id)) redirect('/admin/users/');
$st = db()->prepare('SELECT * FROM users WHERE id = ?');
$st->execute([(int) $id]);
$user = $st->fetch();
if (!$user) redirect('/admin/users/');
if (!is_super_admin_user() && user_account_role_name((int) $user['id']) === 'Super Admin') redirect('/admin/users/');

echo '<p class="adm-hint">Editing <strong>' . e($user['email']) . '</strong>. Setting a new password signs the user out of other sessions and forces a change at next sign-in.</p>';
echo user_form($user);
admin_page_end();
