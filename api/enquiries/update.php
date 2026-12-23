<?php
/**
 * POST /api/enquiries/update.php  {type, id, status, admin_notes}
 * Status workflow + internal reply/handling notes for one enquiry.
 * Requires {admissions|contact}.manage. Every change is audited.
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

$status = input_str($in, 'status', 12);
if (!in_array($status, enq_statuses(), true)) {
    json_out(false, 'Invalid status.', [], ['status' => 'Invalid.'], 422);
}
$notes = input_str($in, 'admin_notes', 4000);

$st = db()->prepare('UPDATE ' . $mod['table'] . '
                     SET status = ?, admin_notes = ?
                     WHERE id = ? AND deleted_at IS NULL');
$st->execute([$status, $notes !== '' ? $notes : null, (int) $id]);
if ($st->rowCount() === 0) {
    // either missing/deleted, or an identical no-op update
    $chk = db()->prepare('SELECT id FROM ' . $mod['table'] . ' WHERE id = ? AND deleted_at IS NULL');
    $chk->execute([(int) $id]);
    if (!$chk->fetchColumn()) json_out(false, 'Enquiry not found (or already deleted).', [], [], 404);
}

audit_log('enquiry.status', $mod['perm'], ucfirst($mod['one']) . ' #' . $id . ' → ' . $status,
          'success', (int) $me['id'], (int) $id);
json_out(true, 'Enquiry updated.');
