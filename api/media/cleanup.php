<?php
/**
 * POST /api/media/cleanup.php — delete EVERY orphaned file (uploaded
 * but referenced by no record, soft-deleted rows included) in one pass.
 * Requires media.delete. Referenced files are never touched. Audited
 * as a single batch entry with the removed file names.
 */
declare(strict_types=1);
require_once __DIR__ . '/../../includes/auth.php';
require_once __DIR__ . '/../../includes/csrf.php';
require_once __DIR__ . '/../../includes/media.php';
require_once __DIR__ . '/../../includes/security_headers.php';

send_security_headers();
session_bootstrap();
if (!is_post()) json_out(false, 'Method not allowed.', [], [], 405);
csrf_require();
$me = require_permission('media.delete');

$r = media_cleanup_orphans($me);
if ($r['deleted'] === 0 && $r['errors'] === []) json_out(true, 'No orphaned files to clean up.');
if ($r['errors'] !== []) {
    json_out(false, 'Removed ' . $r['deleted'] . ' file(s); ' . count($r['errors']) . ' could not be deleted.', [], [], 422);
}
json_out(true, 'Deleted ' . $r['deleted'] . ' orphaned file' . ($r['deleted'] === 1 ? '' : 's') . '.');
