<?php
/**
 * HOLY CROSS GIRLS SCHOOL CMS - shared helpers (Stage 8)
 */
declare(strict_types=1);

/** Escape for HTML output. Use on EVERY dynamic value printed into markup. */
function e(?string $value): string {
    return htmlspecialchars((string) $value, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
}

/** Escape for use inside an HTML attribute that holds a URL (blocks javascript:). */
function e_url(?string $value): string {
    $v = trim((string) $value);
    if ($v === '' || !(str_starts_with($v, '/') || str_starts_with($v, './') || str_starts_with($v, '?'))) {
        return '#';
    }
    return e($v);
}

function is_post(): bool  { return ($_SERVER['REQUEST_METHOD'] ?? 'GET') === 'POST'; }
function is_ajax(): bool  {
    return str_contains(strtolower($_SERVER['HTTP_ACCEPT'] ?? ''), 'application/json')
        || strtolower($_SERVER['HTTP_X_REQUESTED_WITH'] ?? '') === 'xmlhttprequest'
        || str_starts_with($_SERVER['SCRIPT_NAME'] ?? '', '/api/');
}

/** JSON response envelope used by every AJAX endpoint. */
function json_out(bool $success, string $message, array $data = [], array $errors = [], int $code = 200): never {
    while (ob_get_level() > 0) ob_end_clean();   // never mix HTML into JSON
    http_response_code($code);
    header('Content-Type: application/json; charset=utf-8');
    header('Cache-Control: no-store');
    $payload = ['success' => $success, 'message' => $message];
    if ($success) { $payload['data'] = $data ?: new stdClass(); }
    else          { $payload['errors'] = $errors ?: new stdClass(); }
    echo json_encode($payload, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
    exit;
}

function redirect(string $path): never {
    /* Discard any buffered shell output so the Location header can still
       be sent (pages echo their chrome before permission gates run). */
    while (ob_get_level() > 0) ob_end_clean();
    header('Location: ' . $path, true, 303);
    exit;
}

/** Client IP: REMOTE_ADDR only. Proxy headers are never trusted. */
function client_ip(): string {
    return substr($_SERVER['REMOTE_ADDR'] ?? '', 0, 45);
}
function client_ua(): string {
    return substr($_SERVER['HTTP_USER_AGENT'] ?? '', 0, 255);
}
function now_mysql(): string { return date('Y-m-d H:i:s'); }

/** Read POST body: JSON or form-encoded. */
function request_input(): array {
    $ct = strtolower($_SERVER['CONTENT_TYPE'] ?? '');
    if (str_contains($ct, 'application/json')) {
        $raw = file_get_contents('php://input') ?: '';
        $j = json_decode($raw, true);
        return is_array($j) ? $j : [];
    }
    return $_POST;
}

function input_str(array $in, string $key, int $max = 255): string {
    $v = $in[$key] ?? '';
    if (!is_string($v) && !is_numeric($v)) return '';
    return mb_substr(trim((string) $v), 0, $max);
}

/** Constant-time-ish comparison helper for tokens. */
function token_equals(string $a, string $b): bool {
    return hash_equals($a, $b);
}

/** Absolute URL helper for links generated server-side (reset e-mails etc.). */
function app_url(string $path = '/'): string {
    $base = defined('APP_URL') && APP_URL !== '' ? APP_URL : '';
    if ($base === '') {
        $scheme = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off') ? 'https' : 'http';
        $base = $scheme . '://' . ($_SERVER['HTTP_HOST'] ?? 'localhost');
    }
    return $base . '/' . ltrim($path, '/');
}
