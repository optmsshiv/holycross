<?php
/**
 * HOLY CROSS GIRLS SCHOOL CMS — admin global search (Stage 12)
 * GET /api/admin/search?q=<2..60 chars>[&group=<module>]
 *
 * Permission-aware cross-module search for the topbar search overlay.
 *  - every module group is included only if the caller holds its .view
 *    permission (users group requires users.view);
 *  - soft-deleted rows are never returned;
 *  - LIKE wildcards (%, _, \) in the query are escaped, so the query is
 *    treated as literal text; all SQL is prepared;
 *  - max 6 rows per group, newest first; nothing is invented server-side.
 *
 * Response: {success, message, data:{q, groups:[{module,label,items:
 *   [{id,title,status,sub,updated,url}]}], total}}
 */
declare(strict_types=1);
require_once __DIR__ . '/../../includes/auth.php';

$user = require_login();

$q = trim((string) ($_GET['q'] ?? ''));
if (mb_strlen($q) < 2) {
    json_out(false, 'Please enter at least 2 characters to search.', [], [], 422);
}
if (mb_strlen($q) > 60) $q = mb_substr($q, 0, 60);
$groupWanted = preg_match('/^[a-z]+$/', (string) ($_GET['group'] ?? '')) ? (string) $_GET['group'] : '';

/* module → permission, table, searchable columns, sub-line column, admin URL */
$modules = [
    'news'         => ['label' => 'News',         'perm' => 'news.view',         'table' => 'news',
                       'cols' => ['title', 'excerpt'],                 'sub' => 'category',        'url' => '/admin/news/edit?id='],
    'events'       => ['label' => 'Events',       'perm' => 'events.view',       'table' => 'events',
                       'cols' => ['title', 'short_description'],       'sub' => 'category',        'url' => '/admin/events/edit?id='],
    'notices'      => ['label' => 'Notices',      'perm' => 'notices.view',      'table' => 'notices',
                       'cols' => ['title'],                            'sub' => 'notice_type',     'url' => '/admin/notices/edit?id='],
    'circulars'    => ['label' => 'Circulars',    'perm' => 'circulars.view',    'table' => 'circulars',
                       'cols' => ['title', 'description', 'circular_number'], 'sub' => 'circular_number', 'url' => '/admin/circulars/edit?id='],
    'gallery'      => ['label' => 'Gallery',      'perm' => 'gallery.view',      'table' => 'gallery_albums',
                       'cols' => ['title', 'description'],             'sub' => 'category',        'url' => '/admin/gallery/edit?id='],
    'downloads'    => ['label' => 'Downloads',    'perm' => 'downloads.view',    'table' => 'downloads',
                       'cols' => ['title', 'description', 'original_filename'], 'sub' => 'category', 'url' => '/admin/downloads/edit?id='],
    'achievements' => ['label' => 'Achievements', 'perm' => 'achievements.view', 'table' => 'achievements',
                       'cols' => ['title', 'description', 'student_name', 'team_name'], 'sub' => 'achievement_type', 'url' => '/admin/achievements/edit?id='],
    'users'        => ['label' => 'Users',        'perm' => 'users.view',        'table' => 'users',
                       'cols' => ['name', 'email', 'username'],        'sub' => 'email',           'url' => '/admin/users/view?id='],
];

$like = '%' . addcslashes($q, '\\%_') . '%';
require_once __DIR__ . '/../../includes/user_guard.php';
$uid  = (int) $user['id'];
$groups = [];
$total  = 0;

foreach ($modules as $key => $m) {
    if ($groupWanted !== '' && $groupWanted !== $key) continue;
    if (!has_permission($uid, $m['perm'])) continue;

    $where = implode(' OR ', array_map(fn($c) => "$c LIKE ? ESCAPE '\\\\'", $m['cols']));
    $soft  = $m['table'] === 'users' ? '' : 'deleted_at IS NULL AND ';
    $guard = ($m['table'] === 'users' && !is_super_admin_user())
        ? " AND role_id <> (SELECT id FROM roles WHERE name = 'Super Admin' LIMIT 1)" : '';
    $sql   = "SELECT id, " . ($m['table'] === 'users' ? 'name AS title' : 'title')
           . ", status, updated_at, {$m['sub']} AS sub
              FROM {$m['table']}
              WHERE $soft($where)$guard
              ORDER BY updated_at DESC
              LIMIT 6";
    $st = db()->prepare($sql);
    $st->execute(array_fill(0, count($m['cols']), $like));
    $rows = $st->fetchAll();
    if (!$rows) continue;

    $items = [];
    foreach ($rows as $r) {
        $items[] = [
            'id'     => (int) $r['id'],
            'title'  => (string) $r['title'],
            'status' => (string) $r['status'],
            'sub'    => (string) ($r['sub'] ?? ''),
            'updated'=> (string) $r['updated_at'],
            'url'    => $m['url'] . (int) $r['id'],
        ];
    }
    $groups[] = ['module' => $key, 'label' => $m['label'], 'items' => $items];
    $total   += count($items);
}

json_out(true, '', ['q' => $q, 'groups' => $groups, 'total' => $total]);
