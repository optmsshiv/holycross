<?php
/**
 * HOLY CROSS GIRLS SCHOOL CMS - admin shell (Stage 8 → refactored Stage 9)
 * AdminShell = sidebar + topbar + main + footer, composed from
 * admin/components/*.php. Public API kept stable for Stage 8 pages:
 *   admin_page_start(title, crumbs, active) / admin_page_end()
 *   auth_page_start(title) / auth_page_end()
 * Security is unchanged: headers, CSRF meta, session bootstrap and
 * require_login() all still run through the Stage 8 includes.
 * No inline scripts/styles anywhere (strict CSP).
 */
declare(strict_types=1);
require_once __DIR__ . '/../../includes/auth.php';
require_once __DIR__ . '/../../includes/csrf.php';
require_once __DIR__ . '/../../includes/security_headers.php';
require_once __DIR__ . '/../../includes/validation.php';
require_once __DIR__ . '/../../includes/components.php';
require_once __DIR__ . '/../components/sidebar.php';
require_once __DIR__ . '/../components/topbar.php';
require_once __DIR__ . '/../components/page-header.php';
require_once __DIR__ . '/../components/footer.php';

function admin_head(string $title): string {
    send_security_headers();
    return '<!DOCTYPE html><html lang="en"><head><meta charset="UTF-8">'
        . '<meta name="viewport" content="width=device-width, initial-scale=1.0">'
        . '<meta name="robots" content="noindex,nofollow">'
        . csrf_meta()
        . '<title>' . e($title . ' · ' . APP_NAME) . '</title>'
        . '<link rel="icon" href="/assets/images/apple-touch-icon.png">'
        . '<link rel="stylesheet" href="/assets/css/00-fonts.css">'
        . '<link rel="stylesheet" href="/admin/assets/css/admin.css">'
        . '</head>';
}

function admin_page_start(string $title, array $crumbs, string $active = ''): void {
    /* The cli-server SAPI (and some host configs) start a 4096-byte chunked
       output buffer; once the admin shell exceeds it, headers are sent and
       permission-gate redirects die. Replace it with an unbounded buffer so
       gates/redirects stay header-able for the whole request. */
    while (ob_get_level() > 0) ob_end_clean();
    ob_start();
    send_security_headers();
    session_bootstrap();
    $u = require_login();
    echo admin_head($title);
    echo '<body class="adm"><a class="skip-link" href="#main">Skip to main content</a>';
    echo '<div class="adm-shell" data-shell>';
    admin_sidebar($active !== '' ? $active : $title);
    echo '<div class="adm-main">';
    admin_topbar($title, $crumbs, $u);
    echo '<main id="main" class="adm-content">';
}

function admin_page_end(): void {
    echo '</main>';
    echo admin_footer();
    echo '</div></div>';   // .adm-main, .adm-shell
    echo admin_search_overlay();
    echo '<div class="adm-toasts" data-toasts role="status" aria-live="polite"></div>';
    echo admin_sprite();
    echo '<script src="/admin/assets/js/admin.js"></script></body></html>';
}

/** Global search overlay — Stage 12: live, permission-aware results. */
function admin_search_overlay(): string {
    return '<div class="adm-gsearch" data-gsearch hidden>'
        . '<div class="adm-gsearch__box" role="dialog" aria-modal="true" aria-label="Search website content">'
        . '<form class="adm-gsearch__form" data-gsearch-form>'
        . '<label class="sr-only" for="gsearchInput">Search website content</label>'
        . '<input class="adm-control" id="gsearchInput" type="search" placeholder="Search website content…" autocomplete="off" data-gsearch-input>'
        . '<button class="adm-btn" type="submit">Search</button>'
        . '<button class="adm-btn adm-btn--ghost" type="button" data-gsearch-close aria-label="Close search">Close</button>'
        . '</form>'
        . '<p class="adm-gsearch__note" data-gsearch-note>Searches titles, descriptions and file names across the modules you have access to. Type at least 2 characters — results appear as you type.</p>'
        . '<div class="adm-gsearch__results" data-gsearch-results></div>'
        . '</div></div>';
}

/** Centred card shell for login / reset / errors (Stage 8, kept). */
function auth_page_start(string $title): void {
    send_security_headers();
    session_bootstrap();
    echo admin_head($title);
    echo '<body class="adm adm--auth"><main id="main" class="adm-auth">';
    echo '<div class="adm-auth__card"><div class="adm-auth__brand"><img class="adm-side__crest" src="/assets/img/school-logo.png" alt="" width="38" height="42">'
       . '<span>Holy Cross Girls School<small>Administration</small></span></div>';
}
function auth_page_end(): void {
    echo '</div></main>';
    echo '<div class="adm-toasts" data-toasts role="status" aria-live="polite"></div>';
    echo '<script src="/admin/assets/js/admin.js"></script></body></html>';
}

/** Icon sprite — stroke icons shared by sidebar/topbar/components. */
function admin_sprite(): string {
    $s = fn(string $id, string $inner) => '<symbol id="i-' . $id . '" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.6" stroke-linecap="round" stroke-linejoin="round">' . $inner . '</symbol>';
    return '<svg xmlns="http://www.w3.org/2000/svg" class="adm-sprite" aria-hidden="true" focusable="false">'
        . $s('grid', '<rect x="3" y="3" width="7" height="7" rx="1"/><rect x="14" y="3" width="7" height="7" rx="1"/><rect x="3" y="14" width="7" height="7" rx="1"/><rect x="14" y="14" width="7" height="7" rx="1"/>')
        . $s('news', '<rect x="3" y="4" width="18" height="16" rx="1"/><path d="M7 9h10M7 13h10M7 17h6"/>')
        . $s('calendar', '<rect x="3" y="5" width="18" height="16" rx="1"/><path d="M3 10h18M8 3v4M16 3v4"/>')
        . $s('bell', '<path d="M6 9a6 6 0 1 1 12 0c0 4 1.6 5.4 2 6H4c.4-.6 2-2 2-6Z"/><path d="M10 18a2 2 0 0 0 4 0"/>')
        . $s('doc', '<path d="M6 3h8l4 4v14H6z"/><path d="M14 3v4h4"/><path d="M9 12h6M9 16h6"/>')
        . $s('image', '<rect x="3" y="4" width="18" height="16" rx="1"/><circle cx="9" cy="10" r="2"/><path d="M4 18l5-4 4 3 3-2 4 4"/>')
        . $s('download', '<path d="M12 4v10M8 11l4 4 4-4M5 19h14"/>')
        . $s('media', '<rect x="3" y="7" width="14" height="13" rx="1"/><path d="M7 7V4h14v13h-3"/><circle cx="8" cy="12" r="1.7"/><path d="M4 17.5l4-3.2 3 2.4 3-2.2 3 3"/>')
        . $s('trophy', '<path d="M8 4h8v5a4 4 0 0 1-8 0z"/><path d="M8 5H5v2a3 3 0 0 0 3 3M16 5h3v2a3 3 0 0 1-3 3"/><path d="M12 13v4M9 20h6"/>')
        . $s('book', '<path d="M12 6C10 4.5 7 4 4 4v15c3 0 6 .5 8 2 2-1.5 5-2 8-2V4c-3 0-6 .5-8 2z"/><path d="M12 6v15"/>')
        . $s('faculty', '<circle cx="12" cy="8" r="3.5"/><path d="M5 20a7 7 0 0 1 14 0"/>')
        . $s('building', '<path d="M5 21V3h14v18M3 21h18"/><path d="M9 7h2M13 7h2M9 11h2M13 11h2M10 21v-4h4v4"/>')
        . $s('cap', '<path d="M2 9l10-4 10 4-10 4z"/><path d="M6 11v4c0 1.5 3 3 6 3s6-1.5 6-3v-4"/>')
        . $s('shield', '<path d="M12 3l7 3v5c0 5-3.5 8-7 10-3.5-2-7-5-7-10V6z"/><path d="M9 12l2 2 4-4"/>')
        . $s('link', '<path d="M10 14a4 4 0 0 0 5.7 0l2.3-2.3a4 4 0 1 0-5.7-5.7L11 7.3"/><path d="M14 10a4 4 0 0 0-5.7 0L6 12.3a4 4 0 1 0 5.7 5.7l1.3-1.3"/>')
        . $s('mail', '<rect x="3" y="5" width="18" height="14" rx="1"/><path d="M3 7l9 6 9-6"/>')
        . $s('users', '<circle cx="9" cy="8" r="3"/><path d="M3 19a6 6 0 0 1 12 0"/><circle cx="17" cy="9" r="2.2"/><path d="M15.8 14.4A5 5 0 0 1 21 19"/>')
        . $s('roles', '<circle cx="8" cy="15" r="4"/><path d="M11 12l8-8M16 7l2 2M19 4l2 2"/>')
        . $s('audit', '<rect x="4" y="3" width="16" height="18" rx="1"/><path d="M8 8l1.4 1.4L12 7M8 14l1.4 1.4L12 13M14 8h3M14 14h3"/>')
        . $s('gear', '<circle cx="12" cy="12" r="3"/><path d="M12 2v3M12 19v3M2 12h3M19 12h3M4.9 4.9L7 7M17 17l2.1 2.1M19.1 4.9L17 7M7 17l-2.1 2.1"/>')
        . $s('search', '<circle cx="11" cy="11" r="6"/><path d="M15.5 15.5L21 21"/>')
        . $s('chevron', '<path d="M14 6l-6 6 6 6"/>')
        . $s('upload', '<path d="M12 16V5M8 9l4-4 4 4M5 15v4h14v-4"/>')
        . $s('alert', '<path d="M12 3L2 20h20z"/><path d="M12 9v5M12 17h.01"/>')
        . $s('check', '<path d="M4 12l5 5L20 6"/>')
        . $s('info', '<circle cx="12" cy="12" r="9"/><path d="M12 11v5M12 8h.01"/>')
        . $s('x', '<path d="M6 6l12 12M18 6L6 18"/>')
        . $s('plus', '<path d="M12 5v14M5 12h14"/>')
        . '</svg>';
}
