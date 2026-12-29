<?php
/** User detail: identity, role, sessions, recent audit trail. users.view. */
declare(strict_types=1);
require_once __DIR__ . '/../includes/layout.php';
require_once __DIR__ . '/../../includes/cms.php';
require_once __DIR__ . '/../../includes/validation.php';
require_once __DIR__ . '/../../includes/user_guard.php';

admin_page_start('User Details', ['Users', 'Details']);
require_permission('users.view');

$id = $_GET['id'] ?? '';
if (!v_int_id($id)) redirect('/admin/users/');
$st = db()->prepare('SELECT u.*, r.name AS role_name FROM users u JOIN roles r ON r.id = u.role_id WHERE u.id = ?');
$st->execute([(int) $id]);
$u = $st->fetch();
if (!$u) redirect('/admin/users/');
$uid = (int) $u['id'];
if ($u['role_name'] === 'Super Admin' && !is_super_admin_user()) redirect('/admin/users/');

echo '<div class="adm-grid adm-grid--2">';
echo '<div class="adm-card"><h2>' . e($u['name']) . '</h2><dl class="adm-kv">'
   . '<dt>Email</dt><dd>' . e($u['email']) . '</dd>'
   . '<dt>Username</dt><dd>' . e($u['username']) . '</dd>'
   . '<dt>Role</dt><dd><span class="adm-badge adm-badge--role">' . e($u['role_name']) . '</span></dd>'
   . '<dt>Status</dt><dd><span class="adm-badge adm-badge--' . e($u['status']) . '">' . e($u['status']) . '</span></dd>'
   . '<dt>Last sign-in</dt><dd>' . e($u['last_login_at'] ? cms_fmt_date((string) $u['last_login_at'], 'd M Y · h:i:s A') : 'never') . '</dd>'
   . '<dt>Created</dt><dd>' . e(cms_fmt_date((string) $u['created_at'], 'd M Y · h:i:s A')) . '</dd>'
   . '<dt>Password change due</dt><dd>' . ((int) $u['must_change_password'] === 1 ? 'yes - at next sign-in' : 'no') . '</dd>'
   . '</dl><div class="adm-actions">';
if (can('users.edit')) echo '<a class="adm-btn adm-btn--ghost" href="/admin/users/edit?id=' . $uid . '">Edit</a>';
$locked = $u['role_name'] === 'Administrator' && !is_super_admin_user();
if (can('users.edit') && $u['status'] === 'active' && $locked) {
    echo '<button class="adm-btn adm-btn--danger" type="button" disabled title="Only a Super Admin can deactivate an Administrator account">Deactivate</button>';
}
if (can('users.edit') && $u['status'] === 'active' && !$locked) {
    echo '<button class="adm-btn adm-btn--danger" type="button" data-confirm="Deactivate this account? The user will be signed out everywhere." data-confirm-title="Deactivate account" data-confirm-danger data-api="/api/users/status.php" data-payload="id=' . $uid . ';status=inactive" data-reload>Deactivate</button>';
}
echo '</div></div>';

/* live sessions for this account */
$st = db()->prepare('SELECT COUNT(*) FROM sessions WHERE user_id = ? AND expires_at > ?');
$st->execute([$uid, now_mysql()]);
$live = (int) $st->fetchColumn();
echo '<div class="adm-card"><h2>Sessions</h2>'
   . '<p class="adm-hint">' . $live . ' live session(s). Sessions end on logout, timeout, password change or deactivation.</p>';

if (can('audit.view')) {
    /* Own actions, plus admin actions taken on this account (ref_id = this user). */
    $st = db()->prepare("SELECT a.created_at, a.action, a.module, a.description, a.status, a.ip_address,
                                a.user_id, u.name AS who
                         FROM audit_logs a LEFT JOIN users u ON u.id = a.user_id
                         WHERE (a.user_id = ? OR (a.module = 'users' AND a.ref_id = ?))" . audit_hide_super_sql('a') . "
                         ORDER BY a.id DESC LIMIT 15");
    $st->execute([$uid, $uid]);
    $rows = $st->fetchAll();
    echo '<h3>Recent audit trail</h3>';
    if ($rows) {
        echo '<div class="adm-table-wrap"><table class="adm-table"><thead><tr><th scope="col">When</th><th scope="col">By</th><th scope="col">Action</th><th scope="col">Details</th><th scope="col">Status</th><th scope="col">IP</th></tr></thead><tbody>';
        foreach ($rows as $r) {
            $by = $r['user_id'] === null ? 'system' : ((int) $r['user_id'] === $uid ? 'this user' : ($r['who'] ?? 'deleted user'));
            echo '<tr><td>' . e(cms_fmt_date((string) $r['created_at'], 'd M Y · h:i:s A')) . '</td><td>' . e($by) . '</td><td><code class="adm-action">' . e($r['action']) . '</code></td><td>'
               . e(mb_substr((string) $r['description'], 0, 120)) . '</td><td>' . e($r['status']) . '</td><td>' . e($r['ip_address']) . '</td></tr>';
        }
        echo '</tbody></table></div>';
    } else {
        echo '<div class="adm-empty">No audit entries for this account yet.</div>';
    }
} else {
    echo '<div class="adm-empty">Audit details require the audit permission.</div>';
}
echo '</div></div>';

admin_page_end();
