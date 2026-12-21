<?php
/**
 * POST /api/circulars/delete.php  {id} — soft delete (deleted_at/deleted_by).
 * Requires circulars.delete. Deleted records never appear publicly.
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
$me = require_permission('circulars.delete');

$in = request_input();
$id = input_str($in, 'id');
if (!v_int_id($id)) json_out(false, 'Invalid record.', [], ['id' => 'Invalid.'], 422);

if (!cms_soft_delete('circulars', (int) $id, $me)) json_out(false, 'Record not found (or already deleted).', [], [], 404);
json_out(true, 'Circulars deleted.');
