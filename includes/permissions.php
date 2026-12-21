<?php
/**
 * HOLY CROSS GIRLS SCHOOL CMS - permission loading (Stage 8)
 * Normalized roles → permissions; cached in the session at login and
 * re-read from the DB when a role's grants change (grant_version bump).
 */
declare(strict_types=1);
require_once __DIR__ . '/../config/database.php';

function grants_version(): string {
    try {
        $st = db()->prepare("SELECT setting_value FROM settings WHERE setting_key = 'grants_version'");
        $st->execute();
        return (string) ($st->fetchColumn() ?: '0');
    } catch (Throwable $e) { return '0'; }
}

function user_permissions(int $userId, bool $refresh = false): array {
    $version = grants_version();
    if (!$refresh && isset($_SESSION['user_perms'], $_SESSION['perms_version'])
        && $_SESSION['perms_version'] === $version
        && (int) ($_SESSION['user_id'] ?? 0) === $userId) {
        return $_SESSION['user_perms'];
    }
    $st = db()->prepare('SELECT p.slug FROM permissions p
                         JOIN role_permissions rp ON rp.permission_id = p.id
                         JOIN users u ON u.role_id = rp.role_id
                         WHERE u.id = ?');
    $st->execute([$userId]);
    $perms = array_column($st->fetchAll(), 'slug');
    if (isset($_SESSION['user_id']) && (int) $_SESSION['user_id'] === $userId) {
        $_SESSION['user_perms']   = $perms;
        $_SESSION['perms_version'] = $version;
    }
    return $perms;
}

function has_permission(int $userId, string $slug): bool {
    return in_array($slug, user_permissions($userId), true);
}

/** Force every session cache to reload on next request (after grant edits). */
function permissions_bump(): void {
    unset($_SESSION['user_perms']);
    try {
        $st = db()->prepare("INSERT INTO settings (setting_key, setting_value) VALUES ('grants_version', ?)
                             ON DUPLICATE KEY UPDATE setting_value = VALUES(setting_value)");
        $st->execute([(string) time()]);
    } catch (Throwable $e) { error_log('permissions_bump: ' . $e->getMessage()); }
}
