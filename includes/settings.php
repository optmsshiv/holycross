<?php
/**
 * HOLY CROSS GIRLS SCHOOL CMS - generic settings access (Stage 9)
 * The `settings` table is the single key/value store (Stage 8 policy +
 * Stage 9 groups). Security policy keeps its dedicated sec_policy()
 * reader in config/security.php; this file serves the other groups.
 * Secrets are never stored here — sensitive material belongs in .env.
 */
declare(strict_types=1);
require_once __DIR__ . '/../config/security.php';   // db() + sec_set_setting()

/** All settings of a group, keyed. Cached per request. */
function settings_group(string $group): array {
    static $cache = [];
    if (isset($cache[$group])) return $cache[$group];
    $st = db()->prepare('SELECT setting_key, setting_value FROM settings WHERE setting_group = ?');
    $st->execute([$group]);
    $out = [];
    foreach ($st->fetchAll() as $r) $out[$r['setting_key']] = $r['setting_value'];
    $cache[$group] = $out;
    return $out;
}

function setting(string $key, string $default = ''): string {
    foreach (settings_group('general') as $k => $v) if ($k === $key) return $v;
    return $default;
}

/**
 * Whitelist for the Settings → General screen. key => [max_len, validator].
 * Adding a key here is the ONLY way to make it writable through the API.
 */
function general_editable_keys(): array {
    return [
        'school_name'         => [120, 'required'],
        'website_title'       => [160, 'required'],
        'website_description' => [255, 'string'],
        'contact_email'       => [160, 'string'],   // may hold a bracketed placeholder
        'contact_phone'       => [60,  'string'],
        'address'             => [255, 'string'],
        'timezone'            => [60,  'timezone'],
    ];
}

/**
 * Persist a general setting. Returns true when the value actually changed.
 * Records who changed it; auditing is done by the calling endpoint.
 */
function setting_set_general(string $key, string $value, int $userId): bool {
    $current = settings_group('general')[$key] ?? null;
    if ($current === $value) return false;
    $st = db()->prepare('INSERT INTO settings (setting_key, setting_value, setting_group, updated_by)
                         VALUES (?, ?, "general", ?)
                         ON DUPLICATE KEY UPDATE setting_value = VALUES(setting_value),
                                                 setting_group = "general",
                                                 updated_by    = VALUES(updated_by)');
    $st->execute([$key, $value, $userId]);
    return true;
}
