<?php
/**
 * POST /api/achievements/delete.php  {id} — soft delete (deleted_at/deleted_by).
 * Requires achievements.delete. Deleted records never appear publicly.
 */
declare(strict_types=1);
require_once __DIR__ . '/../../includes/auth.php';
require_once __DIR__ . '/../../includes/csrf.php';
require_once __DIR__ . '/../../includes/cms.php';
require_once __DIR__ . '/../../includes/security_headers.php';

send_security_headers();
session_bootstrap();
if (!is_post()) json_out(false, 'Method not allowed.', [], [], 405);
csrf_require();
$me = require_permission('achievements.delete');

$in = request_input();
$id = input_str($in, 'id');
if (!v_int_id($id)) json_out(false, 'Invalid record.', [], ['id' => 'Invalid.'], 422);

if (!cms_soft_delete('achievements', (int) $id, $me)) json_out(false, 'Record not found (or already deleted).', [], [], 404);
json_out(true, 'Achievement deleted.');
