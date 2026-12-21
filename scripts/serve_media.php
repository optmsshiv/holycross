<?php
/**
 * Serves uploaded media from var/uploads (OUTSIDE the docroot) at
 *   /media/{images|documents}/{YYYY}/{MM}/{32-hex}.{ext}
 * Invoked by public_router.php (dev server) or .htaccess rewrite (Apache).
 * Hardened: strict path pattern (no traversal possible), finfo MIME,
 * nosniff, immutable cache, attachment disposition for documents.
 */
declare(strict_types=1);
require_once __DIR__ . '/../config/app.php';

$path = parse_url($_SERVER['REQUEST_URI'] ?? '', PHP_URL_PATH) ?: '';
$path = rawurldecode($path);
if (!preg_match('#^/media/(images|documents)/(\d{4})/(\d{2})/([a-f0-9]{32})\.([a-z0-9]{1,10})$#', $path, $m)) {
    http_response_code(404);
    header('Content-Type: text/plain; charset=utf-8');
    echo "Not found.\n";
    exit;
}
[, $kind, $y, $mo, $hash, $ext] = $m;
$file = VAR_DIR . "/uploads/$kind/$y/$mo/$hash.$ext";
if (!is_file($file)) {
    http_response_code(404);
    echo "Not found.\n";
    exit;
}

$finfo = new finfo(FILEINFO_MIME_TYPE);
$mime = (string) $finfo->file($file);
// never serve anything sniffed as executable
if (str_contains($mime, 'php') || str_contains($mime, 'shellscript') || str_contains($mime, 'executable')) {
    http_response_code(403);
    echo "Forbidden.\n";
    exit;
}

// optional friendly filename for downloads (sanitized to safe chars)
$name = isset($_GET['name']) ? preg_replace('/[^A-Za-z0-9 ._()-]/', '', substr((string) $_GET['name'], 0, 120)) : '';
$inline = in_array($mime, ['image/jpeg', 'image/png', 'image/webp', 'application/pdf'], true);

header('Content-Type: ' . $mime);
header('X-Content-Type-Options: nosniff');
header('Content-Length: ' . (string) filesize($file));
header('Cache-Control: public, max-age=31536000, immutable');
if ($inline) {
    header('Content-Disposition: inline' . ($name !== '' ? '; filename="' . $name . '"' : ''));
} else {
    header('Content-Disposition: attachment; filename="' . ($name !== '' ? $name : basename($file)) . '"');
}
header('Content-Security-Policy: default-src \'none\'; sandbox');
readfile($file);
exit;
