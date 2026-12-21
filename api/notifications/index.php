<?php
/**
 * GET /api/notifications/index.php  (any signed-in admin)
 * Returns the caller's notifications (own + broadcasts) and unread count.
 * Read-only; marking read is POST /api/notifications/read.php.
 */
declare(strict_types=1);
require_once __DIR__ . '/../../includes/auth.php';
require_once __DIR__ . '/../../includes/notifications.php';
require_once __DIR__ . '/../../includes/security_headers.php';

send_security_headers();
session_bootstrap();
if (($_SERVER['REQUEST_METHOD'] ?? '') !== 'GET') json_out(false, 'Method not allowed.', [], [], 405);
$me = require_login();

$data = notifications_for((int) $me['id'], 10);
json_out(true, 'Notifications loaded.', $data);
