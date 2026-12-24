<?php
/**
 * POST /api/school/save.php  {module, id?, …schema fields, status, sort_order}
 * Creates (no id) or updates (id) one faculty / policies / links row.
 * Requires {perm}.manage. Every field is validated against the schema
 * in includes/school.php; uploads arrive pre-stored as /media/… URLs
 * (admin.js uploads through /api/media/upload.php first). Audited.
 */
declare(strict_types=1);
require_once __DIR__ . '/../../includes/auth.php';
require_once __DIR__ . '/../../includes/csrf.php';
require_once __DIR__ . '/../../includes/validation.php';
require_once __DIR__ . '/../../includes/security_headers.php';
require_once __DIR__ . '/../../includes/audit.php';
require_once __DIR__ . '/../../includes/school.php';

send_security_headers();
session_bootstrap();
if (!is_post()) json_out(false, 'Method not allowed.', [], [], 405);
csrf_require();

$in     = request_input();
$module = input_str($in, 'module', 12);
$mod    = school_module($module);
if (!$mod) json_out(false, 'Unknown module.', [], ['module' => 'Unknown module.'], 422);
$me = require_permission($mod['perm_manage']);

$id     = input_str($in, 'id');
$isEdit = $id !== '';
if ($isEdit) {
    if (!v_int_id($id)) json_out(false, 'Invalid record.', [], ['id' => 'Invalid.'], 422);
    $st = db()->prepare('SELECT id FROM ' . $mod['table'] . ' WHERE id = ? AND deleted_at IS NULL');
    $st->execute([(int) $id]);
    if (!$st->fetchColumn()) json_out(false, 'Record not found (or already deleted).', [], [], 404);
}

/* ---- validate every schema field ---- */
$row = []; $errors = [];
foreach ($mod['fields'] as $name => $def) {
    [$v, $err] = school_validate_field($module, $name, $def, $in[$name] ?? '');
    if ($err !== null) { $errors[$name] = $err; continue; }
    $row[$name] = $v;   // empty strings are fine — columns are NOT NULL DEFAULT '' (body: TEXT NULL accepts '')
    if (str_starts_with($def[1], 'upload') && !empty($def[4]['name_field'])) {
        $row[$def[4]['name_field']] = input_str($in, $name . '_name', 190);
    }
}
/* cross-field: a policy needs either a document or published text */
if ($module === 'policies' && ($row['file_path'] ?? '') === '' && trim((string) ($row['body'] ?? '')) === '') {
    $errors['body'] = 'Attach a document or paste the approved policy text.';
}
if ($errors) json_out(false, 'Please correct the highlighted fields.', [], $errors, 422);

$status = input_str($in, 'status', 12);
if (!in_array($status, ['draft', 'published'], true)) $status = 'draft';
$row['status']     = $status;
$row['sort_order'] = max(0, min(9999, (int) input_str($in, 'sort_order', 6)));

$title = (string) ($row['title'] ?? $row['name'] ?? $row['label'] ?? ('#' . ($id ?: '?')));
if ($isEdit) {
    $sets = implode(', ', array_map(fn($c) => "$c = ?", array_keys($row)));
    $st = db()->prepare('UPDATE ' . $mod['table'] . " SET $sets WHERE id = ? AND deleted_at IS NULL");
    try {
        $st->execute([...array_values($row), (int) $id]);
    } catch (PDOException $e) {
        if (($e->errorInfo[1] ?? 0) === 1062) {
            json_out(false, 'That choice is already used by another record.', [], ['slug' => 'Already in use — each department page can only have one record.'], 422);
        }
        throw $e;
    }
    $newId = (int) $id;
    audit_log('school.updated', $module, $mod['one'] . ' "' . $title . '" updated', 'success', (int) $me['id'], $newId);
    json_out(true, 'Saved.', ['id' => $newId, 'redirect' => $mod['list']]);
}

$cols = array_keys($row);
$sql = 'INSERT INTO ' . $mod['table'] . ' (' . implode(', ', $cols) . ')
        VALUES (' . implode(', ', array_fill(0, count($cols), '?')) . ')';
try {
    db()->prepare($sql)->execute(array_values($row));
} catch (PDOException $e) {
    if (($e->errorInfo[1] ?? 0) === 1062) {
        json_out(false, 'That choice is already used by another record.', [], ['slug' => 'Already in use — each department page can only have one record.'], 422);
    }
    throw $e;
}
$newId = (int) db()->lastInsertId();
audit_log('school.created', $module, $mod['one'] . ' "' . $title . '" created (' . $status . ')', 'success', (int) $me['id'], $newId);
json_out(true, 'Created.', ['id' => $newId, 'redirect' => $mod['list']]);
