<?php
/** Roles listing with grant + account counts. roles.view. */
declare(strict_types=1);
require_once __DIR__ . '/../includes/layout.php';
require_once __DIR__ . '/../../includes/user_guard.php';

admin_page_start('Roles & Permissions', ['Roles']);
require_permission('roles.view');

$st = db()->query('SELECT r.id, r.name, r.description, r.is_system,
                          (SELECT COUNT(*) FROM role_permissions rp WHERE rp.role_id = r.id) AS grants,
                          (SELECT COUNT(*) FROM users u WHERE u.role_id = r.id AND u.status = "active") AS members
                   FROM roles r ORDER BY r.id');
$rows = $st->fetchAll();
/* Super Admin role is hidden from everyone except Super Admin. */
if (!is_super_admin_user()) $rows = array_values(array_filter($rows, fn($r) => $r['name'] !== 'Super Admin'));

echo '<div class="adm-toolbar">';
if (can('roles.manage')) echo '<a class="adm-btn" href="/admin/roles/create">Add role</a>';
echo '<a class="adm-btn adm-btn--ghost" href="/admin/roles/permissions">Permission matrix</a></div>';

echo '<div class="adm-card"><div class="adm-table-wrap"><table class="adm-table">'
   . '<thead><tr><th scope="col">Role</th><th scope="col">Description</th><th scope="col">Permissions</th><th scope="col">Active members</th><th scope="col">Actions</th></tr></thead><tbody>';
foreach ($rows as $r) {
    echo '<tr><td><strong>' . e($r['name']) . '</strong>' . ($r['is_system'] ? ' <span class="adm-badge adm-badge--role">system</span>' : '') . '</td>'
       . '<td>' . e($r['description']) . '</td>'
       . '<td>' . (int) $r['grants'] . '</td>'
       . '<td>' . (int) $r['members'] . '</td>'
       . '<td><div class="adm-actions">';
    if (can('roles.manage')) {
        echo '<a class="adm-btn adm-btn--ghost adm-btn--sm" href="/admin/roles/edit?id=' . (int) $r['id'] . '">Edit</a>';
    }
    if (can_edit_role_matrix((int) $r['id'])) {
        echo '<a class="adm-btn adm-btn--ghost adm-btn--sm" href="/admin/roles/permissions?role=' . (int) $r['id'] . '">Permissions</a>';
    }
    echo '</div></td></tr>';
}
echo '</tbody></table></div></div>';
echo '<p class="adm-hint">The Super Admin role always holds every permission and cannot be reduced. '
   . 'Menu visibility follows permissions, but every endpoint re-checks them server-side.</p>';

admin_page_end();
