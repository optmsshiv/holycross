<?php
/**
 * Topbar component (Stage 9): burger (drawer), page title + breadcrumb,
 * global-search launcher (Stage 12: live permission-aware backend), notifications bell (real DB-backed panel), user menu with
 * the authenticated user's real name + role.
 */
declare(strict_types=1);
require_once __DIR__ . '/breadcrumb.php';

function admin_topbar(string $title, array $crumbs, array $user): void {
    echo '<header class="adm-top">';
    echo '<button class="adm-burger" type="button" data-side-toggle aria-expanded="false" aria-controls="admSide">'
       . '<span class="sr-only">Open menu</span></button>';
    echo '<div class="adm-top__titles"><h1>' . e($title) . '</h1>' . admin_breadcrumb($crumbs) . '</div>';

    echo '<div class="adm-top__right">';
    // Live clock: date and time with seconds, AM/PM (kept in sync by admin.js)
    echo '<time class="adm-clock" data-live-clock datetime="' . e(date('c')) . '">' . e(date('d M Y · h:i:s A')) . '</time>';
    // Global search — Stage 12 backend: /api/admin/search
    echo '<button class="adm-topbtn" type="button" data-gsearch-open aria-haspopup="dialog" title="Search website content">'
       . '<svg aria-hidden="true"><use href="#i-search"/></svg><span class="adm-topbtn__text">Search…</span>'
       . '<span class="sr-only">Global search</span></button>';

    // Notifications (real table; empty until modules create events).
    echo '<div class="adm-notifwrap" data-notif>';
    echo '<button class="adm-topbtn adm-topbtn--icon" type="button" data-notif-toggle aria-expanded="false" aria-haspopup="true" title="Notifications">'
       . '<svg aria-hidden="true"><use href="#i-bell"/></svg>'
       . '<span class="adm-notif__count" data-notif-count hidden>0</span>'
       . '<span class="sr-only">Notifications</span></button>';
    echo '<div class="adm-notif__panel" data-notif-panel role="dialog" aria-label="Notifications" hidden></div>';
    echo '</div>';

    // User menu
    echo '<div class="adm-user"><button class="adm-user__btn" type="button" data-user-menu aria-expanded="false" aria-haspopup="true">'
       . '<span class="adm-user__av" aria-hidden="true">' . e(mb_strtoupper(mb_substr((string) $user['name'], 0, 1))) . '</span>'
       . '<span class="adm-user__meta">' . e((string) $user['name']) . '<small>' . e((string) ($user['role_name'] ?? '')) . '</small></span></button>';
    echo '<div class="adm-user__menu" data-user-menu-panel hidden>'
       . '<a href="/admin/profile">My Profile</a>'
       . '<a href="/admin/change-password">Change Password</a>'
       . (can('settings.manage') ? '<a href="/admin/settings/security">Security</a>' : '')
       . '<button type="button" data-logout>Logout</button></div></div>';

    echo '</div></header>';
}
