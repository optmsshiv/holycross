<?php
/**
 * POST /api/achievements/save.php  — create/update one achievement.
 * Permissions: achievements.create (new) / achievements.edit (existing); publishing,
 * scheduling and archiving additionally require achievements.publish (enforced
 * inside cms_save). CSRF + validation + audit handled by the engine.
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
if ($id !== '' && !v_int_id($id)) json_out(false, 'Invalid record.', [], ['id' => 'Invalid.'], 422);
$id = $id !== '' ? (int) $id : null;

require_permission($id === null ? 'achievements.create' : 'achievements.edit');

$res = cms_save('achievements', $in, $me, $id);
if ($res['errors']) json_out(false, 'Please review the highlighted fields.', [], $res['errors'], 422);
json_out(true, $id === null ? 'Achievement created successfully.' : 'Achievement saved successfully.',
    ['id' => $res['id'], 'slug' => $res['slug'], 'status' => $res['status'], 'redirect' => '/admin/achievements/index.php']);
