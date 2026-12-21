<?php
/**
 * HOLY CROSS GIRLS SCHOOL CMS - centralised security policy (Stage 8)
 * Single source of truth for tunables. Defaults below; the `settings`
 * table overrides at runtime (edited only via Settings → Security with
 * the settings.manage permission). Nothing is scattered across files.
 */
declare(strict_types=1);
require_once __DIR__ . '/database.php';

/** Defaults (env may override at deploy time). */
function sec_defaults(): array {
    return [
        'session_timeout_minutes'    => (int) env('HCG_SESSION_TIMEOUT', '30'),
        'max_login_attempts'         => (int) env('HCG_MAX_LOGIN_ATTEMPTS', '5'),
        'login_attempt_window_minutes' => (int) env('HCG_ATTEMPT_WINDOW', '15'),
        'lockout_minutes'            => (int) env('HCG_LOCKOUT_MINUTES', '15'),
        'password_min_length'        => (int) env('HCG_PASSWORD_MIN_LENGTH', '12'),
        'password_require_upper'     => 1,
        'password_require_lower'     => 1,
        'password_require_number'    => 1,
        'password_require_special'   => 1,
        'reset_token_ttl_minutes'    => 60,
    ];
}

/** Runtime policy = DB settings over defaults. Cached per request. */
function sec_policy(): array {
    static $policy = null;
    if ($policy !== null) return $policy;
    $policy = sec_defaults();
    try {
        $rows = db()->query('SELECT setting_key, setting_value FROM settings')->fetchAll();
        foreach ($rows as $r) {
            if (array_key_exists($r['setting_key'], $policy)) {
                $policy[$r['setting_key']] = is_int($policy[$r['setting_key']])
                    ? (int) $r['setting_value'] : $r['setting_value'];
            }
        }
    } catch (Throwable $e) {
        error_log('sec_policy: ' . $e->getMessage());   // fall back to defaults
    }
    return $policy;
}

function sec_set_setting(string $key, string $value): void {
    $st = db()->prepare('INSERT INTO settings (setting_key, setting_value) VALUES (?,?)
                         ON DUPLICATE KEY UPDATE setting_value = VALUES(setting_value)');
    $st->execute([$key, $value]);
}

/** Whitelist of keys the Security settings screen may write. */
function sec_editable_keys(): array {
    return ['session_timeout_minutes','max_login_attempts','login_attempt_window_minutes',
            'lockout_minutes','password_min_length','password_require_upper',
            'password_require_lower','password_require_number','password_require_special',
            'reset_token_ttl_minutes'];
}
