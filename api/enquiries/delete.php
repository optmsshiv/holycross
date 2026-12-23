<?php
/**
 * POST /api/enquiries/delete.php  {type, id}
 * Soft delete (deleted_at/deleted_by) — rows never vanish silently.
 * Requires {admissions|contact}.manage. Audited.
 */
declare(strict_types=1);
require_once __DIR__ . '/../../includes/auth.php';
require_once __DIR__ . '/../../includes/csrf.php';
require_once __DIR__ . '/../../includes/validation.php';
require_once __DIR__ . '/../../includes/security_headers.php';
require_once __DIR__ . '/../../includes/audit.php';
require_once __DIR__ . '/../../includes/enquiries.php';

send_security_headers();
session_bootstrap();
if (!is_post()) json_out(false, 'Method not allowed.', [], [], 405);
csrf_require();

$in   = request_input();
$type = input_str($in, 'type', 12);
$mod  = enq_module($type);
if (!$mod) json_out(false, 'Unknown enquiry type.', [], ['type' => 'Invalid.'], 422);
$me = require_permission($mod['perm'] . '.manage');

$id = input_str($in, 'id');
if (!v_int_id($id)) json_out(false, 'Invalid record.', [], ['id' => 'Invalid.'], 422);

$st = db()->prepare('UPDATE ' . $mod['table'] . '
                     SET deleted_at = NOW(), deleted_by = ?
                     WHERE id = ? AND deleted_at IS NULL');
$st->execute([(int) $me['id'], (int) $id]);
if ($st->rowCount() === 0) json_out(false, 'Enquiry not found (or already deleted).', [], [], 404);

audit_log('enquiry.deleted', $mod['perm'], ucfirst($mod['one']) . ' #' . $id . ' deleted',
          'success', (int) $me['id'], (int) $id);
json_out(true, 'Enquiry deleted.');
