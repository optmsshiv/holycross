<?php
/**
 * HOLY CROSS GIRLS SCHOOL CMS - authentication & authorization (Stage 8)
 * Authentication (who) is separate from authorization (may they).
 * Every protected page/endpoint calls require_login() and then
 * require_permission()/require_role(); hidden menus are UX only.
 */
declare(strict_types=1);
require_once __DIR__ . '/session.php';
require_once __DIR__ . '/permissions.php';
require_once __DIR__ . '/audit.php';

/** TEST-ONLY demo mode: the server process must be started with
 *  HCG_DEMO_MODE=1 AND APP_ENV must be development. Never activate this in
 *  production; it grants the read-mostly Content Manager role so the admin
 *  UI can be browsed without a session (e.g. inside the sandbox preview
 *  frame, which blocks cookies). CSRF/session logic is untouched, so
 *  state-changing requests still require a real authenticated session. */
function demo_mode_user(): ?array {
    if (getenv('HCG_DEMO_MODE') !== '1' || APP_ENV !== 'development') return null;
    static $row = null;
    if ($row !== null) return $row ?: null;
    $st = db()->prepare('SELECT u.id, u.name, u.email, u.username, u.role_id, u.status,
                                u.profile_image, u.must_change_password, u.last_login_at, u.created_at,
                                r.name AS role_name
                         FROM users u JOIN roles r ON r.id = u.role_id
                         WHERE u.email = ? AND u.status = "active" LIMIT 1');
    $st->execute(['demo@holycross.example']);
    $row = $st->fetch() ?: false;
    return $row ?: null;
}

/** Current authenticated user array (no password_hash ever included). */
function current_user(bool $refresh = false): ?array {
    static $user = null;
    if ($user !== null && !$refresh) return $user;
    session_bootstrap();
    if (empty($_SESSION['user_id'])) { $user = demo_mode_user(); return $user; }
    $uid = (int) $_SESSION['user_id'];
    if (!session_is_valid($uid)) {          // revoked server-side?
        session_abandon();
        return null;
    }
    $st = db()->prepare('SELECT u.id, u.name, u.email, u.username, u.role_id, u.status,
                                u.profile_image, u.must_change_password, u.last_login_at, u.created_at,
                                r.name AS role_name
                         FROM users u JOIN roles r ON r.id = u.role_id WHERE u.id = ? LIMIT 1');
    $st->execute([$uid]);
    $row = $st->fetch();
    if (!$row || $row['status'] !== 'active') {   // deactivated mid-session
        session_revoke_current();
        session_abandon();
        return null;
    }
    session_touch($uid);
    $user = $row;
    return $user;
}

function is_logged_in(): bool { return current_user() !== null; }

/** Gate: authenticated + active + session still registered. */
function require_login(): array {
    $u = current_user();
    if ($u === null) {
        if (is_ajax()) json_out(false, 'Authentication required.', [], [], 401);
        redirect('/admin/login.php');
    }
    if ((int) $u['must_change_password'] === 1
        && !str_ends_with($_SERVER['SCRIPT_NAME'] ?? '', 'change-password.php')
        && !str_ends_with($_SERVER['SCRIPT_NAME'] ?? '', 'logout.php')) {
        if (is_ajax()) json_out(false, 'You must change your password before continuing.', [], [], 403);
        redirect('/admin/change-password.php?force=1');
    }
    return $u;
}

/** Gate: specific permission slug, e.g. require_permission('news.create'). */
function require_permission(string $slug): array {
    $u = require_login();
    if (!has_permission((int) $u['id'], $slug)) {
        audit_log('ACCESS_DENIED', 'security', 'Blocked access to a resource requiring ' . $slug, 'failure');
        if (is_ajax()) json_out(false, 'You do not have permission to perform this action.', [], [], 403);
        redirect('/admin/unauthorized.php');
    }
    return $u;
}

/** Gate: role name (used for a few role-scoped screens). */
function require_role(string $roleName): array {
    $u = require_login();
    if (($u['role_name'] ?? '') !== $roleName) {
        audit_log('ACCESS_DENIED', 'security', 'Blocked access requiring role ' . $roleName, 'failure');
        if (is_ajax()) json_out(false, 'You do not have permission to perform this action.', [], [], 403);
        redirect('/admin/unauthorized.php');
    }
    return $u;
}

/** Convenience for templates: may the current user do X? (menu hints only) */
function can(string $slug): bool {
    $u = current_user();
    return $u !== null && has_permission((int) $u['id'], $slug);
}
