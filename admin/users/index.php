<?php
/** User listing with search, status filter and pagination. users.view. */
declare(strict_types=1);
require_once __DIR__ . '/../../includes/validation.php';
require_once __DIR__ . '/../../includes/user_guard.php';
require_once __DIR__ . '/../includes/layout.php';
require_once __DIR__ . '/../../includes/cms.php';

admin_page_start('Users', ['Users']);
require_permission('users.view');

$q      = input_str($_GET, 'q', 80);
$status = input_str($_GET, 'status', 12);
$page   = max(1, (int) ($_GET['page'] ?? 1));
$perPage = 12;
if ($status !== '' && !v_in($status, ['active', 'inactive', 'suspended'])) $status = '';

$where = []; $args = [];
if ($q !== '') {
    $where[] = '(u.name LIKE ? OR u.email LIKE ? OR u.username LIKE ?)';
    $like = '%' . addcslashes($q, '%_') . '%';
    array_push($args, $like, $like, $like);
}
if ($status !== '') { $where[] = 'u.status = ?'; $args[] = $status; }
if (!is_super_admin_user()) { $where[] = "r.name <> 'Super Admin'"; }
$whereSql = $where ? 'WHERE ' . implode(' AND ', $where) : '';

$st = db()->prepare("SELECT COUNT(*) FROM users u JOIN roles r ON r.id = u.role_id $whereSql");
$st->execute($args);
$total = (int) $st->fetchColumn();
$pages = max(1, (int) ceil($total / $perPage));
$page  = min($page, $pages);

$st = db()->prepare("SELECT u.id, u.name, u.email, u.username, u.status, u.last_login_at, u.created_at, u.role_id, r.name AS role_name
                     FROM users u JOIN roles r ON r.id = u.role_id
                     $whereSql ORDER BY u.name ASC LIMIT $perPage OFFSET " . (($page - 1) * $perPage));
$st->execute($args);
$rows = $st->fetchAll();

echo '<div class="adm-toolbar">';
echo '<form method="get" action="/admin/users/" class="adm-toolbar">';
echo '<div class="adm-field"><label for="q">Search</label><input class="adm-control" id="q" name="q" type="search" value="' . e($q) . '" placeholder="Name, email or username"></div>';
echo '<div class="adm-field"><label for="status">Status</label><select class="adm-control" id="status" name="status">'
   . '<option value="">All statuses</option>';
foreach (['active', 'inactive', 'suspended'] as $s) {
    echo '<option value="' . $s . '"' . ($status === $s ? ' selected' : '') . '>' . ucfirst($s) . '</option>';
}
echo '</select></div>';
echo '<button class="adm-btn" type="submit">Filter</button>';
if (can('users.create')) echo '<a class="adm-btn adm-btn--ghost" href="/admin/users/create">Add user</a>';
echo '</form></div>';

echo '<div class="adm-card"><div class="adm-table-wrap"><table class="adm-table">'
   . '<thead><tr><th scope="col">Name</th><th scope="col">Email</th><th scope="col">Role</th><th scope="col">Status</th><th scope="col">Last login</th><th scope="col">Created</th><th scope="col">Actions</th></tr></thead><tbody>';
if (!$rows) {
    echo '<tr><td colspan="7"><div class="adm-empty">No accounts match this filter.</div></td></tr>';
}
foreach ($rows as $r) {
    echo '<tr><td><a class="adm-rowlink" href="/admin/users/view?id=' . (int) $r['id'] . '">' . e($r['name']) . '</a>'
       . '<br><small>' . e($r['username']) . '</small></td>'
       . '<td>' . e($r['email']) . '</td>'
       . '<td><span class="adm-badge adm-badge--role">' . e($r['role_name']) . '</span></td>'
       . '<td><span class="adm-badge adm-badge--' . e($r['status']) . '">' . e($r['status']) . '</span></td>'
       . '<td>' . e($r['last_login_at'] ? cms_fmt_date((string) $r['last_login_at'], 'd M Y · h:i:s A') : 'never') . '</td>'
       . '<td>' . e(cms_fmt_date((string) $r['created_at'], 'd M Y · h:i:s A')) . '</td>'
       . '<td><div class="adm-actions">';
    echo '<a class="adm-btn adm-btn--ghost adm-btn--sm" href="/admin/users/view?id=' . (int) $r['id'] . '">View</a>';
    if (can('users.edit')) echo '<a class="adm-btn adm-btn--ghost adm-btn--sm" href="/admin/users/edit?id=' . (int) $r['id'] . '">Edit</a>';
    if (can_edit_role_matrix((int) $r['role_id'])) echo '<a class="adm-btn adm-btn--ghost adm-btn--sm" href="/admin/roles/permissions?role=' . (int) $r['role_id'] . '">Permissions</a>';
    $locked = $r['role_name'] === 'Administrator' && !is_super_admin_user();
    if (can('users.edit') && $locked && $r['status'] === 'active') {
        echo '<button class="adm-btn adm-btn--danger adm-btn--sm" type="button" disabled title="Only a Super Admin can deactivate an Administrator account">Deactivate</button>';
    }
    if (can('users.edit') && $r['status'] === 'active' && !$locked) {
        echo '<button class="adm-btn adm-btn--danger adm-btn--sm" type="button" data-confirm="Deactivate this account? The user will be signed out everywhere and unable to sign in." data-confirm-title="Deactivate account" data-confirm-danger data-api="/api/users/status.php" data-payload="id=' . (int) $r['id'] . ';status=inactive" data-reload>Deactivate</button>';
    }
    if (can('users.edit') && $r['status'] !== 'active' && $locked) {
        echo '<button class="adm-btn adm-btn--ghost adm-btn--sm" type="button" disabled title="Only a Super Admin can reactivate an Administrator account">Activate</button>';
    }
    if (can('users.edit') && $r['status'] !== 'active' && !$locked) {
        echo '<button class="adm-btn adm-btn--ghost adm-btn--sm" type="button" data-confirm="Reactivate this account?" data-confirm-title="Reactivate account" data-api="/api/users/status.php" data-payload="id=' . (int) $r['id'] . ';status=active" data-reload>Activate</button>';
    }
    echo '</div></td></tr>';
}
echo '</tbody></table></div>';
$base = '/admin/users/?q=' . rawurlencode($q) . '&status=' . rawurlencode($status);
echo adm_pager($page, $pages, $base);
echo '</div>';

admin_page_end();
