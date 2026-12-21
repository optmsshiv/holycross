<?php
/**
 * HOLY CROSS GIRLS SCHOOL CMS - validation helpers (Stage 8)
 * Server-side validation is mandatory; client checks are UX only.
 */
declare(strict_types=1);
require_once __DIR__ . '/../config/security.php';

function v_required(string $v): bool  { return trim($v) !== ''; }
function v_email(string $v): bool     { return filter_var($v, FILTER_VALIDATE_EMAIL) !== false && mb_strlen($v) <= 190; }
function v_username(string $v): bool  { return (bool) preg_match('/^[a-zA-Z0-9._-]{3,60}$/', $v); }
function v_name(string $v): bool      { return mb_strlen($v) >= 2 && mb_strlen($v) <= 120; }
function v_int_id($v): bool           { return is_numeric($v) && (int) $v > 0 && (string) (int) $v === (string) $v; }
function v_in($v, array $allowed): bool { return in_array($v, $allowed, true); }
function v_len(string $v, int $min, int $max): bool { $l = mb_strlen($v); return $l >= $min && $l <= $max; }

/**
 * Configurable password policy - identical rules on create / change / reset.
 * Returns a list of human-readable failures (empty = acceptable).
 */
function password_policy_errors(string $pw): array {
    $p = sec_policy();
    $errs = [];
    if (mb_strlen($pw) < (int) $p['password_min_length']) {
        $errs[] = 'at least ' . (int) $p['password_min_length'] . ' characters';
    }
    if ($p['password_require_upper']   && !preg_match('/[A-Z]/', $pw)) $errs[] = 'an uppercase letter';
    if ($p['password_require_lower']   && !preg_match('/[a-z]/', $pw)) $errs[] = 'a lowercase letter';
    if ($p['password_require_number']  && !preg_match('/[0-9]/', $pw)) $errs[] = 'a number';
    if ($p['password_require_special'] && !preg_match('/[^A-Za-z0-9]/', $pw)) $errs[] = 'a special character';
    if (mb_strlen($pw) > 200) $errs[] = 'fewer than 200 characters';
    return $errs;
}

function password_policy_hint(): string {
    $p = sec_policy();
    $parts = ['at least ' . (int) $p['password_min_length'] . ' characters'];
    if ($p['password_require_upper'])   $parts[] = 'an uppercase letter';
    if ($p['password_require_lower'])   $parts[] = 'a lowercase letter';
    if ($p['password_require_number'])  $parts[] = 'a number';
    if ($p['password_require_special']) $parts[] = 'a special character';
    return 'Use ' . implode(', ', $parts) . '.';
}

/**
 * Brute-force guard. Locked when the failures inside the attempt window
 * ending at the latest failure reached the threshold, and the lockout
 * period measured from that latest failure has not elapsed yet.
 */
function login_locked(string $identifier): bool {
    $p = sec_policy();
    $ident = mb_substr($identifier, 0, 190);
    $lockSince = date('Y-m-d H:i:s', time() - (int) $p['lockout_minutes'] * 60);
    $win = (int) $p['login_attempt_window_minutes'] * 60;

    /* (a) targeted brute force: failures against THIS identifier */
    $st = db()->prepare('SELECT MAX(attempted_at) FROM login_attempts
                         WHERE success = 0 AND attempted_at >= ? AND identifier = ?');
    $st->execute([$lockSince, $ident]);
    $last = $st->fetchColumn();
    if ($last) {
        $st = db()->prepare('SELECT COUNT(*) FROM login_attempts
                             WHERE success = 0 AND attempted_at BETWEEN ? AND ? AND identifier = ?');
        $st->execute([date('Y-m-d H:i:s', strtotime($last) - $win), $last, $ident]);
        if ((int) $st->fetchColumn() >= (int) $p['max_login_attempts']) return true;
    }

    /* (b) credential spray: one IP failing against several distinct identifiers */
    $st = db()->prepare('SELECT COUNT(DISTINCT identifier) AS ids, COUNT(*) AS cnt FROM login_attempts
                         WHERE success = 0 AND attempted_at >= ? AND ip_address = ?');
    $st->execute([$lockSince, client_ip()]);
    $row = $st->fetch() ?: ['ids' => 0, 'cnt' => 0];
    $ids = (int) $row['ids']; $cnt = (int) $row['cnt'];
    return $ids >= 2 && $cnt >= (int) $p['max_login_attempts'];
}

function login_lock_remaining_minutes(string $identifier): int {
    $p = sec_policy();
    $since = date('Y-m-d H:i:s', time() - (int) $p['login_attempt_window_minutes'] * 60);
    $st = db()->prepare('SELECT MAX(attempted_at) FROM login_attempts
                         WHERE success = 0 AND attempted_at >= ? AND (identifier = ? OR ip_address = ?)');
    $st->execute([$since, mb_substr($identifier, 0, 190), client_ip()]);
    $last = $st->fetchColumn();
    if (!$last) return (int) $p['lockout_minutes'];
    $unlock = strtotime($last) + (int) $p['lockout_minutes'] * 60;
    return max(1, (int) ceil(($unlock - time()) / 60));
}

function login_record(string $identifier, bool $success): void {
    $st = db()->prepare('INSERT INTO login_attempts (identifier, ip_address, success, attempted_at) VALUES (?,?,?,?)');
    $st->execute([mb_substr($identifier, 0, 190), client_ip(), $success ? 1 : 0, now_mysql()]);
}
