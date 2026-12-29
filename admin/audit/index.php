<?php
/**
 * Audit log browser. audit.view (IP + user agent are protected data).
 * Filters: action, user, date range - all validated, all prepared.
 */
declare(strict_types=1);
require_once __DIR__ . '/../includes/layout.php';
require_once __DIR__ . '/../../includes/validation.php';
require_once __DIR__ . '/../../includes/user_guard.php';
require_once __DIR__ . '/../../includes/cms.php';

admin_page_start('Audit Logs', ['Audit Logs']);
require_permission('audit.view');

$action = input_str($_GET, 'action', 60);
$userId = input_str($_GET, 'user');
$from   = input_str($_GET, 'from', 10);
$to     = input_str($_GET, 'to', 10);
$page   = max(1, (int) ($_GET['page'] ?? 1));
$perPage = 20;
if ($userId !== '' && !v_int_id($userId)) $userId = '';
if ($from !== '' && !preg_match('/^\d{4}-\d{2}-\d{2}$/', $from)) $from = '';
if ($to   !== '' && !preg_match('/^\d{4}-\d{2}-\d{2}$/', $to))   $to = '';

$where = []; $args = [];
if ($action !== '') { $where[] = 'a.action = ?'; $args[] = $action; }
if ($userId !== '') { $where[] = 'a.user_id = ?'; $args[] = (int) $userId; }
if ($from !== '')   { $where[] = 'a.created_at >= ?'; $args[] = $from . ' 00:00:00'; }
if ($to !== '')     { $where[] = 'a.created_at <= ?'; $args[] = $to . ' 23:59:59'; }
$whereSql = 'WHERE 1 = 1' . ($where ? ' AND ' . implode(' AND ', $where) : '') . audit_hide_super_sql('a');

$st = db()->prepare("SELECT COUNT(*) FROM audit_logs a $whereSql");
$st->execute($args);
$total = (int) $st->fetchColumn();
$pages = max(1, (int) ceil($total / $perPage));
$page  = min($page, $pages);

$st = db()->prepare("SELECT a.*, u.name AS who FROM audit_logs a LEFT JOIN users u ON u.id = a.user_id
                     $whereSql ORDER BY a.id DESC LIMIT $perPage OFFSET " . (($page - 1) * $perPage));
$st->execute($args);
$rows = $st->fetchAll();
$actions = db()->query('SELECT DISTINCT a.action FROM audit_logs a WHERE 1 = 1' . audit_hide_super_sql('a') . ' ORDER BY a.action')->fetchAll(PDO::FETCH_COLUMN);
$userSql = is_super_admin_user()
    ? 'SELECT id, name FROM users ORDER BY name'
    : 'SELECT u.id, u.name FROM users u JOIN roles r ON r.id = u.role_id WHERE r.name <> \'Super Admin\' ORDER BY u.name';
$users   = db()->query($userSql)->fetchAll();

echo '<form method="get" action="/admin/audit/" class="adm-toolbar">';
echo '<div class="adm-field"><label for="action">Action</label><select class="adm-control" id="action" name="action"><option value="">All actions</option>';
foreach ($actions as $a) echo '<option value="' . e($a) . '"' . ($action === $a ? ' selected' : '') . '>' . e($a) . '</option>';
echo '</select></div>';
echo '<div class="adm-field"><label for="user">User</label><select class="adm-control" id="user" name="user"><option value="">All users</option>';
foreach ($users as $u) echo '<option value="' . (int) $u['id'] . '"' . ($userId === (string) $u['id'] ? ' selected' : '') . '>' . e($u['name']) . '</option>';
echo '</select></div>';
echo '<div class="adm-field"><label for="from">From</label><input class="adm-control" type="date" id="from" name="from" value="' . e($from) . '"></div>';
echo '<div class="adm-field"><label for="to">To</label><input class="adm-control" type="date" id="to" name="to" value="' . e($to) . '"></div>';
echo '<button class="adm-btn" type="submit">Filter</button></form>';

echo '<div class="adm-card"><p class="adm-hint">' . $total . ' entries. IP addresses and user agents are security-sensitive: '
   . 'access is limited to roles with the audit permission.</p>';
echo '<div class="adm-table-wrap"><table class="adm-table"><thead><tr><th scope="col">When</th><th scope="col">User</th><th scope="col">Action</th><th scope="col">Module</th><th scope="col">Description</th><th scope="col">IP</th><th scope="col">Status</th></tr></thead><tbody>';
if (!$rows) echo '<tr><td colspan="7"><div class="adm-empty">No audit entries match these filters.</div></td></tr>';
foreach ($rows as $r) {
    echo '<tr><td>' . e(cms_fmt_date((string) $r['created_at'], 'd M Y · h:i:s A')) . '</td><td>' . e($r['who'] ?? 'system') . '</td><td>' . e($r['action'])
       . '</td><td>' . e($r['module']) . '</td><td>' . e($r['description']) . '</td><td>' . e($r['ip_address'])
       . '</td><td>' . e($r['status']) . '</td></tr>';
}
echo '</tbody></table></div>';
$base = '/admin/audit/?action=' . rawurlencode($action) . '&user=' . rawurlencode($userId)
      . '&from=' . rawurlencode($from) . '&to=' . rawurlencode($to);
echo adm_pager($page, $pages, $base);
echo '</div>';

admin_page_end();
