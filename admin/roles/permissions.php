<?php
/**
 * Permission matrix: modules × actions for one role. roles.manage.
 * Super Admin is displayed read-only (always full grants).
 */
declare(strict_types=1);
require_once __DIR__ . '/../includes/layout.php';
require_once __DIR__ . '/../../includes/validation.php';
require_once __DIR__ . '/../../includes/user_guard.php';

admin_page_start('Permission Matrix', ['Roles', 'Permissions']);
$me = require_permission('roles.view');

$roles = db()->query('SELECT id, name FROM roles ORDER BY id')->fetchAll();
/* Super Admin role is hidden from everyone except Super Admin. */
if (!is_super_admin_user()) $roles = array_values(array_filter($roles, fn($r) => $r['name'] !== 'Super Admin'));
$sel = (string) ($_GET['role'] ?? '');
if (!v_int_id($sel)) $sel = (string) ($roles[0]['id'] ?? '');
$role = null;
foreach ($roles as $r) if ((int) $r['id'] === (int) $sel) $role = $r;
if (!$role) redirect('/admin/roles/');
$readonly = !can_edit_role_matrix((int) $role['id']);

$perms = db()->query('SELECT slug, module, action FROM permissions ORDER BY module, FIELD(action,"view","create","edit","delete","publish","manage"), id')->fetchAll();
$granted = [];
$st = db()->prepare('SELECT p.slug FROM permissions p JOIN role_permissions rp ON rp.permission_id = p.id WHERE rp.role_id = ?');
$st->execute([(int) $sel]);
foreach ($st->fetchAll() as $g) $granted[$g['slug']] = true;

$actions = ['view', 'create', 'edit', 'delete', 'publish', 'manage'];
$modules = [];
foreach ($perms as $p) $modules[$p['module']][$p['action']] = $p['slug'];

echo '<div class="adm-toolbar"><form method="get" action="/admin/roles/permissions" class="adm-toolbar">'
   . '<div class="adm-field"><label for="role">Role</label><select class="adm-control" id="role" name="role" data-autosubmit>';
foreach ($roles as $r) {
    echo '<option value="' . (int) $r['id'] . '"' . ((int) $r['id'] === (int) $sel ? ' selected' : '') . '>' . e($r['name']) . '</option>';
}
echo '</select></div><noscript><button class="adm-btn" type="submit">Load</button></noscript></form></div>';

echo '<div class="adm-card"><h2>Grants for ' . e($role['name']) . '</h2>';
if ($readonly) {
    echo '<p class="adm-hint">This matrix is read-only for the selected role.</p>';
}
echo '<form data-api="/api/roles/permissions.php" data-role-form novalidate>';
echo csrf_field();
echo '<input type="hidden" name="role_id" value="' . (int) $sel . '">';
echo '<div class="adm-table-wrap"><table class="adm-matrix"><thead><tr><th scope="col">Module</th>';
foreach ($actions as $a) echo '<th scope="col">' . ucfirst($a) . '</th>';
echo '</tr></thead><tbody>';
foreach ($modules as $mod => $byAction) {
    echo '<tr><td>' . e(ucfirst($mod)) . '</td>';
    foreach ($actions as $a) {
        $slug = $byAction[$a] ?? '';
        if ($slug === '') { echo '<td>&mdash;</td>'; continue; }
        $on = isset($granted[$slug]);
        echo '<td><input type="checkbox" name="permissions[]" value="' . e($slug) . '"'
           . ($on ? ' checked' : '') . ($readonly ? ' disabled' : '')
           . ' aria-label="' . e($mod . ' ' . $a) . '"></td>';
    }
    echo '</tr>';
}
echo '</tbody></table></div>';
if (!$readonly) {
    echo '<div class="adm-actions"><button class="adm-btn" type="submit">Save permissions</button>'
       . '<a class="adm-btn adm-btn--ghost" href="/admin/roles/">Back to roles</a></div>';
}
echo '</form></div>';
echo '<p class="adm-hint">Changes apply from each user&rsquo;s next request (permission caches are versioned).</p>';

admin_page_end();
