<?php
/**
 * Dashboard (Stage 9 · Stage-12 UX refresh). Protected by require_login
 * (via admin_page_start) + require_permission('dashboard.view').
 * Data honesty rules (brief §8/§42):
 *  - counters exist ONLY for tables that really exist (users, roles,
 *    audit_logs, sessions);
 *  - content modules show "Module not yet configured" — never fake
 *    numbers, never invented records;
 *  - quick actions for unbuilt modules are disabled and labelled.
 * UX (Stage 12): quick actions lead the page (most-used first),
 * system stats and content modules follow, activity + enquiries close.
 */
declare(strict_types=1);
require_once __DIR__ . '/includes/layout.php';
require_once __DIR__ . '/../includes/user_guard.php';
require_once __DIR__ . '/../includes/cms.php';   // cms_fmt_date() for timestamps

admin_page_start('Dashboard', [], 'Dashboard');
require_permission('dashboard.view');
$u = current_user();

$ic = fn(string $id): string => '<svg aria-hidden="true"><use href="#i-' . $id . '"/></svg>';

echo '<div class="adm-stack">';

echo admin_page_header([
    'title'       => 'Welcome back, ' . $u['name'],
    'description' => 'Signed in as ' . $u['role_name'] . '. Last sign-in: ' . ($u['last_login_at'] ? cms_fmt_date((string) $u['last_login_at'], 'd M Y · h:i:s A') : 'first session') . '.',
]);

/* ---------- quick actions (brief §10): top of page, no fake CRUD ---------- */
echo '<section class="adm-card adm-quickbar" aria-labelledby="quick-actions-h"><div class="adm-quickbar__head">'
   . '<h2 id="quick-actions-h">Quick actions</h2>'
   . '<p class="adm-quickbar__hint">Jump straight into your most common tasks</p></div>'
   . '<div class="adm-actions adm-quick">';
$soon = fn(string $label, string $icon) => '<button class="adm-btn adm-btn--ghost adm-btn--soon" type="button" disabled'
    . ' title="Available in upcoming CMS module">'
    . $ic($icon) . $label . '<span class="sr-only"> — available in upcoming CMS module</span></button>';
if (can('news.create'))     echo '<a class="adm-btn" href="/admin/news/create">' . $ic('news') . 'Create News</a>';
if (can('events.create'))   echo '<a class="adm-btn" href="/admin/events/create">' . $ic('calendar') . 'Create Event</a>';
if (can('notices.create'))  echo '<a class="adm-btn" href="/admin/notices/create">' . $ic('bell') . 'Create Notice</a>';
if (can('circulars.create')) echo '<a class="adm-btn" href="/admin/circulars/create">' . $ic('doc') . 'Create Circular</a>';
if (can('downloads.create')) echo '<a class="adm-btn adm-btn--ghost" href="/admin/downloads/create">' . $ic('upload') . 'Upload Document</a>';
if (can('admissions.view')) echo '<a class="adm-btn" href="/admin/enquiries/admission">' . $ic('mail') . 'Admission enquiries</a>';
if (can('contact.view'))    echo '<a class="adm-btn adm-btn--ghost" href="/admin/enquiries/contact">' . $ic('mail') . 'Contact messages</a>';
if (can('users.create'))    echo '<a class="adm-btn adm-btn--ghost" href="/admin/users/create">' . $ic('users') . 'Add user</a>';
if (can('settings.manage')) echo '<a class="adm-btn adm-btn--ghost" href="/admin/settings/">' . $ic('gear') . 'Site settings</a>';
echo '<a class="adm-btn adm-btn--ghost" href="/admin/profile">' . $ic('faculty') . 'My profile</a>';
echo '</div></section>';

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
require_once __DIR__ . '/../includes/enquiries.php';
require_once __DIR__ . '/includes/enquiries_pages.php';   // enq_badge() for the recent-enquiries card
$enqCounts = enq_new_counts();
$newEnq = array_sum($enqCounts);
$canEnq = can('admissions.view') || can('contact.view');

echo '<div class="adm-grid adm-grid--4">';
$statCards = [
    [$activeUsers,  'Active accounts',    'users',  ''],
    [$roleCount,    'Roles configured',   'roles',  ''],
    [$todayEvents,  'Audit events today', 'audit',  ''],
    [$liveSessions, 'Live sessions',      'shield', ''],
];
if ($canEnq) $statCards[] = [$newEnq, 'New enquiries', 'mail', 'awaiting response'];
foreach ($statCards as [$n, $label, $icon, $note]) {
    echo '<div class="adm-card adm-stat">'
       . '<span class="adm-stat__ic" aria-hidden="true">' . $ic($icon) . '</span>'
       . '<span class="adm-stat__body">'
       . '<span class="adm-stat__n">' . $n . '</span>'
       . '<span class="adm-stat__l">' . e($label) . '</span>'
       . ($note !== '' ? '<span class="adm-stat__note">' . e($note) . '</span>' : '')
       . '</span></div>';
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
    ['news',     'Published News',   $publicCount('news'),                                    'news.view',      '/admin/news/',     'Live on the public site', 'news'],
    ['events',   'Upcoming Events',  $publicCount('events', ' AND t.event_date >= CURDATE()'), 'events.view',    '/admin/events/?when=upcoming', 'From today onward', 'calendar'],
    ['notices',  'Active Notices',   $publicCount('notices'),                                 'notices.view',   '/admin/notices/',  'Published and not expired', 'bell'],
    ['circulars','Recent Circulars', $publicCount('circulars', ' AND t.published_at >= DATE_SUB(NOW(), INTERVAL 30 DAY)'), 'circulars.view', '/admin/circulars/', 'Published in the last 30 days', 'doc'],
    ['gallery',  'Published Gallery Albums',  $publicCount('gallery'),      'gallery.view',      '/admin/gallery/',      'Live on the public site', 'image'],
    ['downloads','Published Downloads',       $publicCount('downloads'),    'downloads.view',    '/admin/downloads/',    'Live on the public site', 'download'],
    ['achievements','Published Achievements', $publicCount('achievements'), 'achievements.view', '/admin/achievements/', 'Live on the public site', 'trophy'],
];
echo '<section class="adm-card" id="content-modules" aria-labelledby="content-modules-h">'
   . '<div class="adm-sect__head"><h2 id="content-modules-h">Website content</h2>'
   . '<p class="adm-sect__hint">Exactly what visitors can see on the public site right now</p></div>'
   . '<div class="adm-grid adm-grid--4 adm-modgrid">';
foreach ($moduleCards as [$m, $label, $n, $perm, $link, $note, $icon]) {
    echo '<div class="adm-card adm-stat adm-mod" id="' . e($m) . '">'
       . '<span class="adm-stat__ic" aria-hidden="true">' . $ic($icon) . '</span>'
       . '<span class="adm-stat__body">'
       . '<span class="adm-stat__n">' . (int) $n . '</span>'
       . '<span class="adm-stat__l">' . e($label) . '</span>'
       . '<span class="adm-stat__note">' . e($note) . '</span>'
       . '</span>'
       . (can($perm) ? '<a class="adm-stat__link" href="' . e_url($link) . '">Manage ' . $ic('chevron') . '</a>' : '')
       . '</div>';
}
echo '</div></section>';

echo '<div class="adm-stack adm-dash-bottom">';

/* Status totals for the enquiry donut: all visible inboxes, soft-deleted excluded. */
function dash_enq_status_totals(array $sources): array {
    $t = ['new' => 0, 'in_progress' => 0, 'resolved' => 0, 'spam' => 0];
    foreach ($sources as [$type, $table]) {
        try {
            $st = db()->query('SELECT status, COUNT(*) AS c FROM ' . $table . ' WHERE deleted_at IS NULL GROUP BY status');
            foreach ($st->fetchAll() as $r) {
                if (isset($t[$r['status']])) $t[$r['status']] += (int) $r['c'];
            }
        } catch (Throwable $e) { /* table missing: count as zero */ }
    }
    return $t;
}

/* Accessible inline-SVG donut + legend (no chart library, no external assets). */
function dash_enq_donut(array $totals): string {
    $colors = ['new' => '#C6A15B', 'in_progress' => '#0F4C4C', 'resolved' => '#3F7D58', 'spam' => '#9A4A3C'];
    $labels = enq_status_labels();
    $sum = array_sum($totals);
    $circ = 2 * M_PI * 40;
    $svg = ''; $legend = ''; $offset = 0.0;
    if ($sum > 0) {
        foreach ($totals as $k => $n) {
            if ($n === 0) continue;
            $len = $circ * $n / $sum;
            $svg .= '<circle cx="50" cy="50" r="40" fill="none" stroke="' . $colors[$k] . '" stroke-width="16"'
                  . ' stroke-dasharray="' . round($len, 3) . ' ' . round($circ - $len, 3) . '"'
                  . ' stroke-dashoffset="' . round(-$offset, 3) . '"/>';
            $offset += $len;
        }
    } else {
        $svg = '<circle cx="50" cy="50" r="40" fill="none" stroke="#DCDBD6" stroke-width="16"/>';
    }
    foreach ($totals as $k => $n) {
        $legend .= '<li><span class="enq-donut__sw" style="background:' . $colors[$k] . '" aria-hidden="true"></span>'
                 . '<span>' . e($labels[$k] ?? $k) . '</span><strong>' . (int) $n . '</strong></li>';
    }
    $summary = $sum . ' enquiries: ' . implode(', ', array_map(fn($k, $n) => $n . ' ' . ($labels[$k] ?? $k), array_keys($totals), $totals));
    return '<div class="enq-donut">'
         . '<svg class="enq-donut__chart" viewBox="0 0 100 100" role="img" aria-label="' . e($summary) . '">'
         . '<g transform="rotate(-90 50 50)">' . $svg . '</g>'
         . '<text x="50" y="54" text-anchor="middle" class="enq-donut__total">' . (int) $sum . '</text></svg>'
         . '<ul class="enq-donut__legend">' . $legend . '</ul></div>';
}

/* ---------- recent enquiries (Step 9 inboxes; Step 10b replaced the
   old "not yet configured" placeholder with the real thing) ---------- */
echo '<section class="adm-card" id="contact-enquiries" aria-labelledby="contact-enquiries-h">'
   . '<div class="adm-sect__head"><h2 id="contact-enquiries-h">Recent enquiries</h2></div>';
if ($canEnq) {
    $enqRows = [];
    $enqSources = [];
    if (can('admissions.view')) {
        $enqSources[] = ['admission', 'admission_enquiries',
            "SELECT id, student_name AS who, applying_for AS what, status, is_read, created_at
             FROM admission_enquiries WHERE deleted_at IS NULL ORDER BY id DESC LIMIT 3"];
    }
    if (can('contact.view')) {
        $enqSources[] = ['contact', 'contact_enquiries',
            "SELECT id, name AS who, subject AS what, status, is_read, created_at
             FROM contact_enquiries WHERE deleted_at IS NULL ORDER BY id DESC LIMIT 3"];
    }
    foreach ($enqSources as [$type, $table, $sqlQ]) {
        try { $st = db()->query($sqlQ); } catch (Throwable $e) { continue; }
        foreach ($st->fetchAll() as $r) {
            /* adm_table() renders rows through a 'cells' key; a bare list
               produced empty <tr> rows, so the card looked blank. */
            $enqRows[] = ['cells' => [
                '<a href="/admin/enquiries/view?type=' . $type . '&id=' . (int) $r['id'] . '">'
                    . e($r['who'] ?: '(no name)') . ((int) $r['is_read'] === 0 ? ' <span class="adm-badge adm-badge--role">new</span>' : '') . '</a>',
                e($type === 'admission' ? 'Admission' : 'Contact'),
                e(mb_substr((string) ($r['what'] ?? ''), 0, 60)),
                enq_badge((string) $r['status']),
                '<time datetime="' . e(str_replace(' ', 'T', (string) $r['created_at'])) . '">' . e((string) $r['created_at']) . '</time>',
            ]];
        }
    }
    if ($enqRows) {
        $enqTotals = dash_enq_status_totals(array_map(fn($x) => [$x[0], $x[1]], $enqSources));
        echo '<div class="enq-split">' . dash_enq_donut($enqTotals) . '<div class="enq-split__table">';
        echo adm_table([
            'columns' => [
                ['label' => 'From'], ['label' => 'Type'], ['label' => 'Subject / Applying for'],
                ['label' => 'Status'], ['label' => 'Received'],
            ],
            'rows' => $enqRows,
            'caption' => 'Latest admission and contact enquiries',
        ]);
        echo '</div></div>';
        echo '<p class="adm-hint"><a href="/admin/enquiries/' . (can('admissions.view') ? 'admission' : 'contact') . '">Open the enquiry inboxes</a></p>';
    } else {
        echo adm_empty_state('No enquiries yet',
            'Submissions from the public admission and contact forms appear here the moment they arrive.',
            'mail');
    }
} else {
    echo adm_empty_state('Enquiries restricted',
        'Enquiry details are limited to roles holding the admissions.view or contact.view permission.', 'mail');
}
echo '</section>';
/* ---------- recent activity from the Stage 8 audit log (brief §9) ---------- */
echo '<section class="adm-card adm-activity" id="recent-activity" aria-labelledby="recent-activity-h">';
echo adm_page_header([
    'title' => 'Recent activity',
    'primary_action' => can('audit.view')
        ? ['label' => 'View all activity', 'href' => '/admin/audit/']
        : null,
]);
if (can('audit.view')) {
    $st = db()->prepare('SELECT a.created_at, a.action, a.module, a.description, a.status, a.user_id, u.name AS who
                         FROM audit_logs a LEFT JOIN users u ON u.id = a.user_id
                         WHERE 1 = 1' . audit_hide_super_sql('a') . '
                         ORDER BY a.id DESC LIMIT 8');
    $st->execute();
    $rows = $st->fetchAll();
    if ($rows) {
        $tblRows = [];
        foreach ($rows as $r) {
            $tblRows[] = ['cells' => [
                $r['user_id'] === null ? 'system' : ($r['who'] ?? 'deleted user'),
                '<code class="adm-action">' . e($r['action']) . '</code>',
                e($r['module']),
                e(mb_substr((string) $r['description'], 0, 70)) . (mb_strlen((string) $r['description']) > 70 ? '…' : ''),
                '<time datetime="' . e(str_replace(' ', 'T', (string) $r['created_at'])) . '">' . e(cms_fmt_date((string) $r['created_at'], 'd M Y · h:i:s A')) . '</time>',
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
echo '</section>';

echo '</div>';

echo '</div>'; /* /.adm-stack */

admin_page_end();
