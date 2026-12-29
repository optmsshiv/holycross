<?php
/**
 * Super Admin protections for user accounts.
 *  - The Super Admin role and Super Admin accounts: Super Admin only
 *    (create/assign, view, edit, status, password).
 *  - Administrator accounts: deactivate / reactivate is Super Admin only.
 * Enforced on the server (api/users/*, api/admin/search.php). The admin UI
 * mirrors these rules by hiding or disabling the matching controls.
 */
declare(strict_types=1);
require_once __DIR__ . '/auth.php';

/** True when the signed-in user holds the Super Admin role. */
function is_super_admin_user(): bool {
    $u = current_user();
    return $u !== null && (($u['role_name'] ?? '') === 'Super Admin');
}

/** Role name of a user account, or '' when the account does not exist. */
function user_account_role_name(int $userId): string {
    $st = db()->prepare('SELECT r.name FROM users u JOIN roles r ON r.id = u.role_id WHERE u.id = ? LIMIT 1');
    $st->execute([$userId]);
    return (string) ($st->fetchColumn() ?: '');
}

/**
 * SQL fragment that hides Super Admin actions from non-Super Admin viewers
 * (audit activity). Empty for Super Admin viewers. $alias = audit_logs alias.
 */
function audit_hide_super_sql(string $alias = 'a'): string {
    if (is_super_admin_user()) return '';
    $sa = "SELECT su.id FROM users su JOIN roles sr ON sr.id = su.role_id WHERE sr.name = 'Super Admin'";
    /* hidden: actions BY a Super Admin, and user-module actions whose target (ref_id) is a Super Admin */
    return " AND ({$alias}.user_id IS NULL OR {$alias}.user_id NOT IN ({$sa}))"
         . " AND ({$alias}.module <> 'users' OR {$alias}.ref_id IS NULL OR {$alias}.ref_id NOT IN ({$sa}))";
}

/** Only a Super Admin may change the role of an existing user account. */
function can_change_user_role(): bool {
    return is_super_admin_user();
}

/** Role name for a role id, or '' when unknown. */
function role_name_by_id(int $roleId): string {
    $st = db()->prepare('SELECT name FROM roles WHERE id = ? LIMIT 1');
    $st->execute([$roleId]);
    return (string) ($st->fetchColumn() ?: '');
}

/**
 * May the signed-in user change the permission matrix of this role?
 *  - never for the Super Admin role (always full grants, read-only);
 *  - never for the viewer's own role (no self-service escalation);
 *  - Super Admin (roles.manage) and any role with roles.view may do it for other roles.
 * Granting is further limited server-side to permissions the viewer already holds
 * (see api/roles/permissions.php).
 */
function can_edit_role_matrix(int $roleId): bool {
    $me = current_user();
    if ($me === null || $roleId <= 0) return false;
    $name = role_name_by_id($roleId);
    if ($name === '' || $name === 'Super Admin') return false;
    if ((int) $me['role_id'] === $roleId) return false;
    /* only Super Admin and Administrator may edit other roles' matrices */
    if (!in_array(role_name_by_id((int) $me['role_id']), ['Super Admin', 'Administrator'], true)) return false;
    return has_permission((int) $me['id'], 'roles.view');
}
