<?php
/** Create a user account. users.create. */
declare(strict_types=1);
require_once __DIR__ . '/../includes/layout.php';
require_once __DIR__ . '/form_partial.php';

admin_page_start('Add User', ['Users', 'Add']);
require_permission('users.create');
echo '<p class="adm-hint">New accounts receive a temporary password and are forced to change it at first sign-in.</p>';
echo user_form(null);
admin_page_end();
