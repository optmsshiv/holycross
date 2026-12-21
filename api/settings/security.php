<?php
/**
 * POST /api/settings/security.php  (settings.manage only)
 * Updates the centralized security policy stored in `settings`.
 * Values are whitelisted keys with integer ranges - nothing free-form.
 */
declare(strict_types=1);
require_once __DIR__ . '/../../includes/auth.php';
require_once __DIR__ . '/../../includes/csrf.php';
require_once __DIR__ . '/../../includes/validation.php';
require_once __DIR__ . '/../../includes/security_headers.php';

send_security_headers();
session_bootstrap();
if (!is_post()) json_out(false, 'Method not allowed.', [], [], 405);
csrf_require();
require_permission('settings.manage');

$in = request_input();
$ranges = [
    'session_timeout_minutes'      => [5, 480],
    'max_login_attempts'           => [3, 20],
    'login_attempt_window_minutes' => [5, 1440],
    'lockout_minutes'              => [1, 1440],
    'password_min_length'          => [8, 64],
    'password_require_upper'       => [0, 1],
    'password_require_lower'       => [0, 1],
    'password_require_number'      => [0, 1],
    'password_require_special'     => [0, 1],
    'reset_token_ttl_minutes'      => [10, 1440],
];
$errors = [];
$values = [];
foreach ($ranges as $key => [$min, $max]) {
    if (!array_key_exists($key, $in)) continue;
    $v = $in[$key];
    if (!is_numeric($v) || (int) $v != $v || (int) $v < $min || (int) $v > $max) {
        $errors[$key] = "Must be a whole number between {$min} and {$max}.";
        continue;
    }
    $values[$key] = (string) (int) $v;
}
if ($errors) json_out(false, 'Please review the highlighted fields.', [], $errors, 422);
if (!$values) json_out(false, 'Nothing to save.', [], [], 422);

foreach ($values as $k => $v) sec_set_setting($k, $v);
audit_log('SETTINGS_CHANGED', 'settings', 'Security policy updated: ' . implode(', ', array_keys($values)) . '.');
json_out(true, 'Security settings saved.', $values);
