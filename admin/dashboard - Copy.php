<?php
/**
 * Dashboard (Stage 9). Protected by require_login (via admin_page_start)
 * + require_permission('dashboard.view').
 * Data honesty rules (brief §8/§42):
 *  - counters exist ONLY for tables that really exist (users, roles,
 *    audit_logs, sessions);
 *  - content modules show "Module not yet configured" — never fake
 *    numbers, never invented records;
 *  - quick actions for unbuilt modules are disabled and labelled.
 */
declare(strict_types=1);
require_once __DIR__ . '/includes/layout.php';

admin_page_start('Dashboard', [], 'Dashboard');
require_permission('dashboard.view');
$u = current_user();

echo admin_page_header([
    'title'       => 'Welcome back, ' . $u['name'],
    'description' => 'Signed in as ' . $u['role_name'] . '. Last sign-in: ' . ($u['last_login_at'] ?? 'first session') . '.',
]);

/* ---------- real, DB-backed statistics (Stage 8 tables) ---------- */
$st = db()->query('SELECT COUNT(*) FROM users WHERE status = "active"');
$activeUsers = (int) $st->fetchColumn();
$st = db()->query('SELECT COUNT(*) FROM roles');
$roleCount = (int) $st->fetchColumn();
$st = db()->prepare('SELECT COUNT(*) FROM audit_logs WHERE created_at >= CURDATE()');
$st->execute();
$todayEvents = (int) $st->fetchColumn();
$st = db()->prepare('SELECT COUNT(*) FROM sessions WHERE expires_at > ?');
$st->execute([now_mysql()]);
$liveSessions = (int) $st->fetchColumn();

echo '<div class="adm-grid adm-grid--4">';
foreach ([
    [$activeUsers,  'Active accounts',   ''],
    [$roleCount,    'Roles configured',  ''],
    [$todayEvents,  'Audit events today', ''],
    [$liveSessions, 'Live sessions',     ''],
] as [$n, $label, $note]) {
    echo '<div class="adm-card adm-stat"><span class="adm-stat__n">' . $n . '</span>'
       . '<span class="adm-stat__l">' . e($label) . '</span>'
       . ($note !== '' ? '<span class="adm-stat__note">' . e($note) . '</span>' : '')
       . '</div>';
}
echo '</div>';

/* ---------- content modules: real Stage-10 counts (public-visibility rules) ---------- */
require_once __DIR__ . '/../includes/cms.php';
$publicCount = function (string $module, string $extra = ''): int {
    $table = cms_module($module)['table'];
    $sql = 'SELECT COUNT(*) FROM ' . $table . ' t WHERE ' . cms_public_where($module) . $extra;
    $st = db()->prepare($sql);
    $st->execute([now_mysql()]);   // cms_public_where binds published_at <= ?
    return (int) $st->fetchColumn();
};
$moduleCards = [
    ['news',     'Published News',   $publicCount('news'),                                    'news.view',      '/admin/news/index.php',     'Live on the public site'],
    ['events',   'Upcoming Events',  $publicCount('events', ' AND t.event_date >= CURDATE()'), 'events.view',    '/admin/events/index.php?when=upcoming', 'From today onward'],
    ['notices',  'Active Notices',   $publicCount('notices'),                                 'notices.view',   '/admin/notices/index.php',  'Published and not expired'],
    ['circulars','Recent Circulars', $publicCount('circulars', ' AND t.published_at >= DATE_SUB(NOW(), INTERVAL 30 DAY)'), 'circulars.view', '/admin/circulars/index.php', 'Published in the last 30 days'],
    ['gallery',  'Published Gallery Albums',  $publicCount('gallery'),      'gallery.view',      '/admin/gallery/index.php',      'Live on the public site'],
    ['downloads','Published Downloads',       $publicCount('downloads'),    'downloads.view',    '/admin/downloads/index.php',    'Live on the public site'],
    ['achievements','Published Achievements', $publicCount('achievements'), 'achievements.view', '/admin/achievements/index.php', 'Live on the public site'],
];
echo '<div class="adm-card" id="content-modules"><h2>Website content</h2>'
   . '<div class="adm-grid adm-grid--4">';
foreach ($moduleCards as [$m, $label, $n, $perm, $link, $note]) {
    echo '<div class="adm-card adm-stat" id="' . e($m) . '">'
       . '<span class="adm-stat__n">' . (int) $n . '</span>'
       . '<span class="adm-stat__l">' . e($label) . '</span>'
       . '<span class="adm-stat__note">' . e($note) . '</span>'
       . (can($perm) ? '<a class="adm-stat__link" href="' . e_url($link) . '">Manage</a>' : '')
       . '</div>';
}
echo '</div></div>';

echo '<div class="adm-grid adm-grid--2">';

/* ---------- recent activity from the Stage 8 audit log (brief §9) ---------- */
echo '<div class="adm-card adm-activity" id="recent-activity">';
echo adm_page_header([
    'title' => 'Recent activity',
    'primary_action' => can('audit.view')
        ? ['label' => 'View all activity', 'href' => '/admin/audit/index.php']
        : null,
]);
if (can('audit.view')) {
    $st = db()->prepare('SELECT a.created_at, a.action, a.module, a.description, a.status, u.name AS who
                         FROM audit_logs a LEFT JOIN users u ON u.id = a.user_id
                         ORDER BY a.id DESC LIMIT 8');
    $st->execute();
    $rows = $st->fetchAll();
    if ($rows) {
        $tblRows = [];
        foreach ($rows as $r) {
            $tblRows[] = ['cells' => [
                e($r['who'] ?? 'system'),
                '<code class="adm-action">' . e($r['action']) . '</code>',
                e($r['module']),
                e(mb_substr((string) $r['description'], 0, 70)) . (mb_strlen((string) $r['description']) > 70 ? '…' : ''),
                '<time datetime="' . e(str_replace(' ', 'T', (string) $r['created_at'])) . '">' . e($r['created_at']) . '</time>',
                adm_status_badge((string) $r['status']),
            ]];
        }
        echo adm_table([
            'columns' => [
                ['label' => 'User'], ['label' => 'Action'], ['label' => 'Module'],
                ['label' => 'Description'], ['label' => 'Time'], ['label' => 'Status'],
            ],
            'rows' => $tblRows,
            'caption' => 'Most recent audit events',
            'empty' => adm_empty_state('No activity', 'Nothing has been recorded yet.', 'audit'),
        ]);
    } else {
        echo adm_empty_state('No activity', 'Nothing has been recorded yet.', 'audit');
    }
} else {
    echo adm_empty_state('Activity restricted', 'Audit details are limited to roles holding the audit.view permission.');
}
echo '</div>';

/* ---------- enquiries: nothing exists yet, say so ---------- */
echo '<div class="adm-card" id="contact-enquiries"><h2>Recent enquiries</h2>'
   . adm_empty_state(
        'Module not yet configured',
        'Admission and contact enquiries will appear here once the enquiry tables are connected in a later stage. Nothing is shown until real data exists.',
        'mail')
   . '</div>';
echo '</div>';

/* ---------- quick actions (brief §10): no fake CRUD ---------- */
echo '<div class="adm-card"><h2>Quick actions</h2><div class="adm-actions adm-quick">';
$soon = fn(string $label) => '<button class="adm-btn adm-btn--ghost adm-btn--soon" type="button" disabled>'
    . $label . '<span class="adm-btn__soon">Available in upcoming CMS module</span></button>';
if (can('news.create'))     echo '<a class="adm-btn" href="/admin/news/create.php">Create News</a>';
if (can('events.create'))   echo '<a class="adm-btn" href="/admin/events/create.php">Create Event</a>';
if (can('notices.create'))  echo '<a class="adm-btn" href="/admin/notices/create.php">Create Notice</a>';
if (can('circulars.create')) echo '<a class="adm-btn" href="/admin/circulars/create.php">Create Circular</a>';
if (can('downloads.create')) echo '<a class="adm-btn" href="/admin/downloads/create.php">Upload Document</a>';
if (can('admissions.view')) echo $soon('View Enquiries');
if (can('users.create'))    echo '<a class="adm-btn" href="/admin/users/create.php">Add user</a>';
if (can('settings.manage')) echo '<a class="adm-btn adm-btn--ghost" href="/admin/settings/index.php">Site settings</a>';
echo '<a class="adm-btn adm-btn--ghost" href="/admin/profile.php">My profile</a>';
echo '</div></div>';

admin_page_end();
