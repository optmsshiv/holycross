<?php
/**
 * POST /api/achievements/status.php  {id, status} — publish/unpublish/archive
 * transition. Requires achievements.publish (enforced in cms_set_status) + CSRF.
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
$me = require_login();

$in = request_input();
$id = input_str($in, 'id');
$status = input_str($in, 'status');
require_permission('achievements.publish');
if (!v_int_id($id)) json_out(false, 'Invalid record.', [], ['id' => 'Invalid.'], 422);

$res = cms_set_status('achievements', (int) $id, $status, $me);
if (!$res['ok']) json_out(false, $res['error'], [], [], 422);
json_out(true, $res['message'] ?? 'Status updated.');
