<?php
/**
 * HOLY CROSS GIRLS SCHOOL CMS - audit logger (Stage 8)
 * Records who did what, when, from where. NEVER log passwords, hashes,
 * tokens or session ids - callers pass safe descriptions only.
 */
declare(strict_types=1);
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/functions.php';

function audit_log(string $action, string $module, string $description = '', string $status = 'success', ?int $userId = null, ?int $refId = null): void {
    if ($userId === null && isset($_SESSION['user_id'])) $userId = (int) $_SESSION['user_id'];
    try {
        $st = db()->prepare('INSERT INTO audit_logs (user_id, action, module, ref_id, description, ip_address, user_agent, status, created_at)
                             VALUES (?,?,?,?,?,?,?,?,?)');
        $st->execute([
            $userId,
            mb_substr($action, 0, 60),
            mb_substr($module, 0, 40),
            $refId,
            mb_substr($description, 0, 500),
            client_ip(),
            client_ua(),
            mb_substr($status, 0, 20),
            now_mysql(),
        ]);
    } catch (Throwable $e) {
        error_log('audit_log failed: ' . $e->getMessage());   // auditing must never break the app
    }
}
