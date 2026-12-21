<?php
/**
 * HOLY CROSS GIRLS SCHOOL CMS - CSRF protection (Stage 8)
 * Per-session token from random_bytes(); verified with hash_equals on
 * every state-changing verb. AJAX clients send X-CSRF-Token; forms use
 * a hidden field produced by csrf_field().
 */
declare(strict_types=1);
require_once __DIR__ . '/session.php';
require_once __DIR__ . '/audit.php';

function csrf_token(): string {
    session_bootstrap();
    if (empty($_SESSION['csrf_token'])) {
        $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
    }
    return $_SESSION['csrf_token'];
}

function csrf_field(): string {
    return '<input type="hidden" name="csrf_token" value="' . e(csrf_token()) . '">';
}

/** Meta tag for admin layout head; admin.js reads it for fetch() calls. */
function csrf_meta(): string {
    return '<meta name="csrf-token" content="' . e(csrf_token()) . '">';
}

function csrf_validate(): bool {
    $method = $_SERVER['REQUEST_METHOD'] ?? 'GET';
    if (in_array($method, ['GET', 'HEAD', 'OPTIONS'], true)) return true;
    $sent = $_SERVER['HTTP_X_CSRF_TOKEN'] ?? (request_input()['csrf_token'] ?? '');
    if (!is_string($sent) || $sent === '') return false;
    return hash_equals(csrf_token(), $sent);
}

/** Enforce or fail with 419. Call at the top of every mutating endpoint. */
function csrf_require(): void {
    if (!csrf_validate()) {
        audit_log('CSRF_FAILURE', 'security', 'State-changing request rejected: invalid or missing CSRF token.', 'failure');
        if (is_ajax()) json_out(false, 'Your session token was invalid. Reload the page and try again.', [], [], 419);
        http_response_code(419);
        echo '<!DOCTYPE html><html lang="en"><head><meta charset="utf-8"><title>Request expired</title></head>'
           . '<body style="font-family:system-ui;background:#F7F4ED;color:#17252A;display:grid;place-items:center;min-height:100vh;margin:0">'
           . '<div style="text-align:center;max-width:34rem;padding:1rem"><h1>Request expired</h1>'
           . '<p>This page&rsquo;s security token was missing or stale. Go back, reload, and try again.</p>'
           . '<p><a href="/admin/dashboard.php">Return to the dashboard</a></p></div></body></html>';
        exit;
    }
}
