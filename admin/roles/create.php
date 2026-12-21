<?php
/** Create a role. roles.manage. */
declare(strict_types=1);
require_once __DIR__ . '/../includes/layout.php';

admin_page_start('Add Role', ['Roles', 'Add']);
require_permission('roles.manage');

echo '<div class="adm-card"><div class="adm-form-msg" data-form-msg hidden></div>'
   . '<form data-api="/api/roles/save.php" data-redirect="/admin/roles/index.php" novalidate>'
   . csrf_field()
   . adm_field('name', 'Role name', 'text', '', true)
   . adm_field('description', 'Description', 'text', '', false, 'One line about what this role is for.')
   . '<button class="adm-btn" type="submit">Create role</button> '
   . '<a class="adm-btn adm-btn--ghost" href="/admin/roles/index.php">Cancel</a>'
   . '</form></div>';
echo '<p class="adm-hint">After creating the role, assign its permissions from the matrix.</p>';

admin_page_end();
