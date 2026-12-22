<?php
/** Change own password. Forced when must_change_password = 1. */
declare(strict_types=1);
require_once __DIR__ . '/includes/layout.php';

admin_page_start('Change Password', ['Change Password']);
$force = isset($_GET['force']);

if ($force) {
    echo '<div class="adm-form-msg adm-form-msg--err">Your temporary password must be changed before you continue.</div>';
}
echo '<div class="adm-card"><h2>Change your password</h2>'
   . '<p class="adm-hint">' . e(password_policy_hint()) . ' Other signed-in sessions will be closed.</p>'
   . '<form data-api="/api/auth/change-password.php" novalidate">'
   . '<div class="adm-form-msg" data-form-msg hidden></div>'
   . csrf_field()
   . adm_field('current_password', 'Current password', 'password', '', true)
   . adm_field('password', 'New password', 'password', '', true, password_policy_hint())
   . adm_field('password_confirm', 'Confirm new password', 'password', '', true)
   . '<button class="adm-btn" type="submit">Change password</button>'
   . '</form></div>';

admin_page_end();
