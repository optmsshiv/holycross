<?php
/**
 * HOLY CROSS GIRLS SCHOOL CMS - secure session layer (Stage 8)
 *  - hardened cookie flags (HttpOnly, SameSite=Lax, Secure on HTTPS)
 *  - strict mode (unknown session ids rejected)
 *  - idle timeout from the central security policy
 *  - DB-backed session registry so logout / password change /
 *    deactivation can revoke sessions server-side
 * Session ids never appear in URLs (cookies only, use_only_cookies).
 */
declare(strict_types=1);
require_once __DIR__ . '/../config/app.php';
require_once __DIR__ . '/../config/security.php';
require_once __DIR__ . '/functions.php';

function session_bootstrap(): void {
    static $done = false;
    if ($done || session_status() === PHP_SESSION_ACTIVE) { $done = true; return; }

    $host = strtolower((string) ($_SERVER['HTTP_HOST'] ?? ''))
          . ' ' . strtolower((string) ($_SERVER['HTTP_X_FORWARDED_HOST'] ?? ''))
          . ' ' . strtolower((string) ($_SERVER['HTTP_X_FORWARDED_SERVER'] ?? ''));
    /* The sandbox preview serves this app inside a cross-site iframe on
       *.e2b.app, always over HTTPS at the browser edge. Browsers refuse
       SameSite=Lax cookies in that third-party context, which breaks
       sign-in. Treat the preview host as secure (the proxy terminates TLS
       even when X-Forwarded-Proto is absent). */
    $previewHost = str_contains($host, '.e2b.app') || env('HCG_FRAME_SESSION', '') === '1';

    $secure = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off')
           || (($_SERVER['HTTP_X_FORWARDED_PROTO'] ?? '') === 'https')
           || $previewHost;

    /* SameSite=None is only acceptable over HTTPS and only for the framed
       preview; everywhere else the hardened Lax default stands. The
       per-session CSRF token remains the primary state-changing defense. */
    $sameSite = ($secure && $previewHost) ? 'None' : 'Lax';

    session_name('HCGSID');
    ini_set('session.use_strict_mode', '1');
    ini_set('session.use_only_cookies', '1');
    ini_set('session.use_trans_sid', '0');
    ini_set('session.cookie_httponly', '1');
    ini_set('session.cookie_samesite', $sameSite);
    if ($secure) ini_set('session.cookie_secure', '1');
    /* Cookie lifetime = policy timeout; idle check enforced below. */
    $ttl = sec_policy()['session_timeout_minutes'] * 60;
    session_set_cookie_params([
        'lifetime' => $ttl,
        'path'     => '/',
        'domain'   => '',
        'secure'   => $secure,
        'httponly' => true,
        'samesite' => $sameSite,
    ]);
    session_start();
    /* Chrome ignores unpartitioned third-party cookies inside cross-site
       iframes (the sandbox preview). Emit an additional CHIPS-partitioned
       copy so the embedded frame can keep the session; harmless elsewhere
       because Partitioned cookies are only stored by supporting browsers. */
    $GLOBALS['hcg_session_partitioned'] = ($sameSite === 'None');
    if ($sameSite === 'None') session_partitioned_cookie();
    $done = true;

    /* Idle timeout */
    if (isset($_SESSION['last_activity'])) {
        $idle = time() - (int) $_SESSION['last_activity'];
        if ($idle > $ttl) {
            $wasAuth = !empty($_SESSION['user_id']);
            session_abandon();
            if ($wasAuth) session_expired_response();
        }
    }
    $_SESSION['last_activity'] = time();
}

/** Queue a Partitioned (CHIPS) copy of the current session cookie. */
function session_partitioned_cookie(): void {
    if (!empty($GLOBALS['hcg_session_partitioned'])
        && !headers_sent() && session_status() === PHP_SESSION_ACTIVE && session_id() !== '') {
        $p = session_get_cookie_params();
        header('Set-Cookie: ' . session_name() . '=' . session_id()
             . '; Path=' . ($p['path'] ?: '/')
             . '; Max-Age=' . (int) $p['lifetime']
             . '; Secure; HttpOnly; SameSite=None; Partitioned', false);
    }
}

/** Wipe everything session-side. */
function session_abandon(): void {
    $_SESSION = [];
    if (ini_get('session.use_cookies')) {
        $p = session_get_cookie_params();
        setcookie(session_name(), '', time() - 42000, $p['path'], $p['domain'], $p['secure'], $p['httponly']);
        if (!empty($GLOBALS['hcg_session_partitioned']) && !headers_sent()) {
            header('Set-Cookie: ' . session_name() . '=deleted; Path=' . ($p['path'] ?: '/')
                 . '; Max-Age=0; Secure; HttpOnly; SameSite=None; Partitioned', false);
        }
    }
    if (session_status() === PHP_SESSION_ACTIVE) session_destroy();
}

/** 401/redirect response when a session dies mid-use. */
function session_expired_response(): never {
    if (is_ajax()) json_out(false, 'Your session has expired. Please sign in again.', [], [], 401);
    redirect('/admin/session-expired.php');
}

/* ---------------- DB session registry ---------------- */
function session_row_id(): string { return hash('sha256', session_id()); }

function session_track_login(int $userId): void {
    $ttl = sec_policy()['session_timeout_minutes'] * 60;
    $st = db()->prepare('INSERT INTO sessions (id, user_id, ip_address, user_agent, created_at, last_activity, expires_at)
                         VALUES (?,?,?,?,?,?,?)');
    $st->execute([session_row_id(), $userId, client_ip(), client_ua(), now_mysql(), now_mysql(),
                  date('Y-m-d H:i:s', time() + $ttl)]);
}

/** True when the current PHP session is still registered server-side. */
function session_is_valid(int $userId): bool {
    $st = db()->prepare('SELECT id FROM sessions WHERE id = ? AND user_id = ? AND expires_at > ? LIMIT 1');
    $st->execute([session_row_id(), $userId, now_mysql()]);
    return (bool) $st->fetch();
}

function session_touch(int $userId): void {
    $ttl = sec_policy()['session_timeout_minutes'] * 60;
    $st = db()->prepare('UPDATE sessions SET last_activity = ?, expires_at = ? WHERE id = ? AND user_id = ?');
    $st->execute([now_mysql(), date('Y-m-d H:i:s', time() + $ttl), session_row_id(), $userId]);
}

function session_revoke_current(): void {
    try {
        $st = db()->prepare('DELETE FROM sessions WHERE id = ?');
        $st->execute([session_row_id()]);
    } catch (Throwable $e) { error_log('session_revoke_current: ' . $e->getMessage()); }
}

/** Revoke every session of a user, optionally keeping the current one. */
function session_revoke_user(int $userId, bool $keepCurrent = false): void {
    try {
        if ($keepCurrent) {
            $st = db()->prepare('DELETE FROM sessions WHERE user_id = ? AND id <> ?');
            $st->execute([$userId, session_row_id()]);
        } else {
            $st = db()->prepare('DELETE FROM sessions WHERE user_id = ?');
            $st->execute([$userId]);
        }
    } catch (Throwable $e) { error_log('session_revoke_user: ' . $e->getMessage()); }
}
