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
    return " AND ({$alias}.user_id IS NULL OR {$alias}.user_id NOT IN (
        SELECT su.id FROM users su JOIN roles sr ON sr.id = su.role_id WHERE sr.name = 'Super Admin'))";
}
