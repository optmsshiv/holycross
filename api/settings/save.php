<?php
/**
 * POST /api/settings/save.php  (settings.manage only)
 * Saves Settings → General. Only whitelisted keys with per-key validation
 * are accepted. Values are non-secret site metadata; secrets belong in
 * .env, never in this table. Audits SETTINGS_CHANGED with changed keys.
 */
declare(strict_types=1);
require_once __DIR__ . '/../../includes/auth.php';
require_once __DIR__ . '/../../includes/csrf.php';
require_once __DIR__ . '/../../includes/validation.php';
require_once __DIR__ . '/../../includes/settings.php';
require_once __DIR__ . '/../../includes/security_headers.php';

send_security_headers();
session_bootstrap();
if (!is_post()) json_out(false, 'Method not allowed.', [], [], 405);
csrf_require();
$me = require_permission('settings.manage');

$in = request_input();
$whitelist = general_editable_keys();
$errors = [];
$values = [];
foreach ($whitelist as $key => [$maxLen, $rule]) {
    if (!array_key_exists($key, $in)) continue;
    $v = input_str($in, $key, $maxLen);
    if ($rule === 'required' && $v === '') {
        $errors[$key] = 'This field is required.';
        continue;
    }
    if ($rule === 'timezone' && $v !== '' && !in_array($v, timezone_identifiers_list(), true)) {
        $errors[$key] = 'Choose a valid timezone.';
        continue;
    }
    // contact_email may hold a bracketed placeholder until verified;
    // anything else must parse as an address.
    if ($key === 'contact_email' && $v !== '' && !str_starts_with($v, '[') && !v_email($v)) {
        $errors[$key] = 'Enter a valid e-mail address (or keep the bracketed placeholder).';
        continue;
    }
    $values[$key] = $v;
}
if ($errors) json_out(false, 'Please review the highlighted fields.', [], $errors, 422);
if (!$values) json_out(false, 'Nothing to save.', [], [], 422);

$changed = [];
foreach ($values as $k => $v) {
    if (setting_set_general($k, $v, (int) $me['id'])) $changed[] = $k;
}
if ($changed) {
    audit_log('SETTINGS_CHANGED', 'settings', 'General settings updated: ' . implode(', ', $changed) . '.');
    json_out(true, 'Settings saved.', ['changed' => $changed]);
}
json_out(true, 'No changes were needed — settings already up to date.', ['changed' => []]);
