<?php
/**
 * Sidebar component (Stage 9). Full grouped navigation per the brief.
 * - Real pages link to their routes; modules that do not exist yet link
 *   to module-pending.php and are marked with a "soon" dot — honest
 *   placeholders, never fake CRUD.
 * - Menu visibility uses Stage 8 can() as a HINT only; every target
 *   page/API re-checks with require_permission() (enforcement).
 * - Desktop: expanded/collapsed (persisted). Tablet/mobile: off-canvas
 *   drawer with backdrop; closes on navigation/Escape.
 */
declare(strict_types=1);
require_once __DIR__ . '/../../includes/functions.php';

/**
 * Menu model: group => items. Item: [url, label, permission, icon, pending?]
 * `pending` items are visible to roles holding the view permission but
 * lead to the "module not yet configured" page.
 */
function admin_menu(): array {
    $pending = fn(string $m) => '/admin/module-pending.php?m=' . $m;
    return [
        '' => [
            ['/admin/dashboard.php', 'Dashboard', 'dashboard.view', 'grid', false],
        ],
        'Website Content' => [
            ['/admin/news/index.php',      'News',      'news.view',      'news',     false],
            ['/admin/events/index.php',    'Events',    'events.view',    'calendar', false],
            ['/admin/notices/index.php',   'Notices',   'notices.view',   'bell',     false],
            ['/admin/circulars/index.php', 'Circulars', 'circulars.view', 'doc',      false],
            ['/admin/gallery/index.php',      'Gallery',      'gallery.view',      'image',    false],
            ['/admin/downloads/index.php',    'Downloads',    'downloads.view',    'download', false],
            ['/admin/achievements/index.php', 'Achievements', 'achievements.view', 'trophy',   false],
            ['/admin/media/index.php',          'Media Library', 'media.view',       'media',    false],
        ],
        'School' => [
            [$pending('academics'),      'Academics',      'academics.view',      'book',    true],
            [$pending('faculty'),        'Faculty',        'faculty.view',        'faculty', true],
            [$pending('infrastructure'), 'Infrastructure', 'infrastructure.view', 'building',true],
            [$pending('admissions'),     'Admissions',     'admissions.view',     'cap',     true],
        ],
        'Official Information' => [
            [$pending('cbse'),      'CBSE Disclosure',  'cbse.view',      'shield', true],
            [$pending('policies'),  'Policies',         'settings.view',  'doc',    true],
            [$pending('links'),     'Important Links',  'settings.view',  'link',   true],
        ],
        'Communication' => [
            [$pending('admission-enquiries'), 'Admission Enquiries', 'admissions.view', 'mail',  true],
            [$pending('contact-enquiries'),   'Contact Enquiries',   'contact.view',    'mail',  true],
        ],
        'Administration' => [
            ['/admin/users/index.php',       'Users',               'users.view',    'users',   false],
            ['/admin/roles/index.php',       'Roles &amp; Permissions', 'roles.view',    'roles',   false],
            ['/admin/audit/index.php',       'Audit Logs',          'audit.view',    'audit',   false],
            ['/admin/settings/index.php',    'Settings',            'settings.view', 'gear',    false],
        ],
    ];
}

function admin_sidebar(string $active = ''): void {
    $here = parse_url($_SERVER['REQUEST_URI'] ?? '', PHP_URL_PATH) ?: '';
    $query = $_GET['m'] ?? '';
    echo '<aside class="adm-side" id="admSide" aria-label="Administration menu">';
    echo '<div class="adm-side__brand"><span class="adm-side__crest" aria-hidden="true"></span>'
       . '<span class="adm-side__name">Holy Cross<small>Girls School · CMS</small></span></div>';
    echo '<button class="adm-side__collapse" type="button" data-side-collapse aria-pressed="false" title="Collapse menu">'
       . '<svg aria-hidden="true"><use href="#i-chevron"/></svg><span class="sr-only">Collapse sidebar</span></button>';
    echo '<nav class="adm-nav"><ul class="adm-nav__root">';
    foreach (admin_menu() as $group => $items) {
        $visible = array_values(array_filter($items, fn($it) => can($it[2])));
        if (!$visible) continue;
        if ($group !== '') {
            echo '<li class="adm-nav__group-wrap"><p class="adm-nav__group" id="grp-' . e(preg_replace('/\W+/', '-', strtolower($group))) . '">' . $group . '</p><ul aria-labelledby="grp-' . e(preg_replace('/\W+/', '-', strtolower($group))) . '">';
        }
        foreach ($visible as $it) {
            [$url, $label, , $icon, $pending] = $it;
            // Active detection: same path AND same ?m= (for pending modules).
            $isCur = false;
            $uPath = parse_url($url, PHP_URL_PATH);
            $uQ = []; parse_str((string) parse_url($url, PHP_URL_QUERY), $uQ);
            if ($uPath === $here) {
                $isCur = ($uQ === [] && $query === '') || (($uQ['m'] ?? '') !== '' && ($uQ['m'] ?? '') === $query);
            }
            $cls = 'adm-nav__link' . ($isCur ? ' is-active' : '') . ($pending ? ' is-pending' : '');
            echo '<li><a class="' . $cls . '" href="' . e_url($url) . '"' . ($isCur ? ' aria-current="page"' : '') . '>'
               . '<svg class="adm-nav__icon" aria-hidden="true"><use href="#i-' . e($icon) . '"/></svg>'
               . '<span class="adm-nav__label">' . $label . '</span>'
               . ($pending ? '<span class="adm-nav__soon" title="Module not yet configured" aria-label="Module not yet configured"></span>' : '')
               . '</a></li>';
        }
        if ($group !== '') echo '</ul></li>';
    }
    echo '</ul></nav></aside>';
    echo '<div class="adm-backdrop" data-side-backdrop hidden></div>';
}
