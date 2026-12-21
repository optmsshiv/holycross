<?php
/**
 * POST /api/notifications/read.php  (any signed-in admin; CSRF)
 * Marks the caller's own/broadcast notifications read: {ids:[…]} or {all:1}.
 * Touches only rows visible to the caller — no cross-user writes.
 */
declare(strict_types=1);
require_once __DIR__ . '/../../includes/auth.php';
require_once __DIR__ . '/../../includes/csrf.php';
require_once __DIR__ . '/../../includes/notifications.php';
require_once __DIR__ . '/../../includes/security_headers.php';

send_security_headers();
session_bootstrap();
if (!is_post()) json_out(false, 'Method not allowed.', [], [], 405);
csrf_require();
$me = require_login();

$in = request_input();
$all = !empty($in['all']);
$ids = isset($in['ids']) && is_array($in['ids']) ? $in['ids'] : [];
if (!$all && !$ids) json_out(false, 'Nothing to mark as read.', [], [], 422);

$updated = notifications_mark_read((int) $me['id'], $ids, $all);
json_out(true, $updated > 0 ? 'Marked as read.' : 'Already read.', ['updated' => $updated]);
