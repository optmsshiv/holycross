<?php
/**
 * POST /api/media/delete.php  {rel} — permanently delete ONE orphaned
 * file from the upload store. Requires media.delete. Files referenced
 * by any record (including soft-deleted ones) are refused with 409.
 * Path traversal is impossible: rel must match the canonical upload
 * shape and resolve inside var/uploads. Audited.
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

$in  = request_input();
$rel = input_str($in, 'rel', 190);
if ($rel === '' || !preg_match(media_rel_pattern(), $rel)) {
    json_out(false, 'Unknown file reference.', [], ['rel' => 'Invalid.'], 422);
}
if (media_find_refs($rel) !== []) {
    json_out(false, 'This file is still used by content and cannot be deleted.', [], [], 409);
}
$r = media_delete_orphan($rel, $me);
if (!$r['ok']) json_out(false, $r['error'], [], [], 422);
json_out(true, 'File deleted.');
