<?php
/** Security policy editor. settings.manage only. */
declare(strict_types=1);
require_once __DIR__ . '/../includes/layout.php';

admin_page_start('Security Settings', ['Settings', 'Security']);
require_permission('settings.manage');
$p = sec_policy();

echo '<div class="adm-card"><h2>Session &amp; sign-in policy</h2>'
   . '<p class="adm-hint">Values apply immediately to new requests. Shorter session timeouts sign idle users out at their next action.</p>'
   . '<div class="adm-form-msg" data-form-msg hidden></div>'
   . '<form data-api="/api/settings/security.php" novalidate><div class="adm-grid adm-grid--2">';
echo csrf_field();
echo adm_field('session_timeout_minutes', 'Session timeout (minutes, 5-480)', 'number', (string) $p['session_timeout_minutes'], true);
echo adm_field('reset_token_ttl_minutes', 'Reset link lifetime (minutes, 10-1440)', 'number', (string) $p['reset_token_ttl_minutes'], true);
echo adm_field('max_login_attempts', 'Max failed attempts (3-20)', 'number', (string) $p['max_login_attempts'], true);
echo adm_field('login_attempt_window_minutes', 'Attempt window (minutes, 5-1440)', 'number', (string) $p['login_attempt_window_minutes'], true);
echo adm_field('lockout_minutes', 'Lockout duration (minutes, 1-1440)', 'number', (string) $p['lockout_minutes'], true);
echo adm_field('password_min_length', 'Minimum password length (8-64)', 'number', (string) $p['password_min_length'], true);
echo '</div><h2>Password complexity</h2><div class="adm-grid adm-grid--4">';
foreach (['upper' => 'Require uppercase', 'lower' => 'Require lowercase', 'number' => 'Require number', 'special' => 'Require special character'] as $k => $label) {
    $key = 'password_require_' . $k;
    echo '<div class="adm-field" data-field="' . e($key) . '"><label for="' . e($key) . '">' . e($label) . '</label>'
       . '<select class="adm-control" id="' . e($key) . '" name="' . e($key) . '">'
       . '<option value="1"' . ((int) $p[$key] === 1 ? ' selected' : '') . '>Yes</option>'
       . '<option value="0"' . ((int) $p[$key] === 0 ? ' selected' : '') . '>No</option></select>'
       . '<p class="adm-err" data-err hidden></p></div>';
}
echo '</div><button class="adm-btn" type="submit">Save security settings</button></form></div>';
echo '<p class="adm-hint">These settings are the single source of truth; code defaults only apply if the database is unreachable. '
   . 'Passwords are never rotated forcibly &mdash; only on reset, change or administrator action.</p>';

admin_page_end();
