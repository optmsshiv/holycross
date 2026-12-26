<?php
/**
 * HOLY CROSS GIRLS SCHOOL CMS - security headers (Stage 8)
 * Applied to admin + api responses only, so the public Stage 1-7 site
 * (served as static files) is never affected by the CSP.
 * Admin UI ships no inline scripts/styles, so a strict CSP is safe.
 */
declare(strict_types=1);

function send_security_headers(bool $frameDeny = true): void {
    header('X-Content-Type-Options: nosniff');
    header('Referrer-Policy: strict-origin-when-cross-origin');
    header('Permissions-Policy: geolocation=(), microphone=(), camera=(), payment=()');
    header('X-Permitted-Cross-Domain-Policies: none');
    if ($frameDeny) header('X-Frame-Options: DENY');
    /* blob: in img-src ONLY serves the admin dropzone's local file preview
       (URL.createObjectURL) — same-origin object URLs, never fetched from
       or sent to any server. Public site headers are untouched. */
    header("Content-Security-Policy: default-src 'self'; script-src 'self'; style-src 'self'; "
         . "img-src 'self' data: blob:; media-src 'self' blob:; font-src 'self'; connect-src 'self'; form-action 'self'; "
         . "base-uri 'self'; frame-ancestors 'none'; object-src 'none'");
    if (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off') {
        header('Strict-Transport-Security: max-age=31536000; includeSubDomains');
    }
    header('Cache-Control: no-store, no-cache, must-revalidate');
    header('Pragma: no-cache');
}
