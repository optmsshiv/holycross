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
    return [
        '' => [
            ['/admin/dashboard', 'Dashboard', 'dashboard.view', 'grid', false],
        ],
        'Website Content' => [
            ['/admin/news/',      'News',      'news.view',      'news',     false],
            ['/admin/events/',    'Events',    'events.view',    'calendar', false],
            ['/admin/notices/',   'Notices',   'notices.view',   'bell',     false],
            ['/admin/circulars/', 'Circulars', 'circulars.view', 'doc',      false],
            ['/admin/gallery/',      'Gallery',      'gallery.view',      'image',    false],
            ['/admin/downloads/',    'Downloads',    'downloads.view',    'download', false],
            ['/admin/videos/',       'Videos',       'gallery.view',      'image',    false],
            ['/admin/achievements/', 'Achievements', 'achievements.view', 'trophy',   false],
            ['/admin/media/',          'Media Library', 'media.view',       'media',    false],
        ],
        'School' => [
            ['/admin/academics/',        'Academics',      'academics.view',      'book',    false],
            ['/admin/school/faculty/',   'Faculty',        'faculty.view',        'faculty', false],
            ['/admin/infrastructure/',   'Infrastructure', 'infrastructure.view', 'building',false],
            ['/admin/admissions/',       'Admissions',     'admissions.view',     'cap',     false],
        ],
        'Official Information' => [
            ['/admin/cbse/',        'CBSE Disclosure',  'cbse.view',      'shield', false],
            ['/admin/school/policies/', 'Policies',        'settings.view',  'doc',    false],
            ['/admin/school/links/',    'Important Links',  'settings.view',  'link',   false],
        ],
        'Communication' => [
            ['/admin/enquiries/admission',    'Admission Enquiries', 'admissions.view', 'mail',  false],
            ['/admin/enquiries/contact',      'Contact Enquiries',   'contact.view',    'mail',  false],
        ],
        'Administration' => [
            ['/admin/users/',       'Users',               'users.view',    'users',   false],
            ['/admin/roles/',       'Roles &amp; Permissions', 'roles.view',    'roles',   false],
            ['/admin/audit/',       'Audit Logs',          'audit.view',    'audit',   false],
            ['/admin/settings/',    'Settings',            'settings.view', 'gear',    false],
        ],
    ];
}

function admin_sidebar(string $active = ''): void {
    $here = parse_url($_SERVER['REQUEST_URI'] ?? '', PHP_URL_PATH) ?: '';
    $query = $_GET['m'] ?? '';
    echo '<aside class="adm-side" id="admSide" aria-label="Administration menu">';
    echo '<div class="adm-side__brand"><img class="adm-side__crest" src="/assets/img/school-logo.png" alt="" width="38" height="42">'
       . '<span class="adm-side__name">Holy Cross<small>Girls School · CMS</small></span></div>';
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
    /* floating toggle: sits on the sidebar edge, outside the scrolling menu */
    echo '<button class="adm-side__collapse" type="button" data-side-collapse aria-pressed="false" aria-controls="admSide" title="Collapse menu">'
       . '<svg aria-hidden="true"><use href="#i-chevron"/></svg><span class="sr-only">Collapse sidebar</span></button>';
    echo '<div class="adm-flyout" data-flyout hidden aria-hidden="true"></div>';
    echo '<div class="adm-backdrop" data-side-backdrop hidden></div>';
}
