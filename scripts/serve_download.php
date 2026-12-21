<?php
/**
 * HOLY CROSS GIRLS SCHOOL CMS - secure document delivery (Stage 11)
 * Pretty URL:  /download/{slug}/
 * Rules:
 *  - the record must exist and be publicly visible (published, publish
 *    date reached, not deleted) — drafts/archived/deleted never download;
 *  - the file is located via the DB path only — request parameters never
 *    carry filesystem paths (no traversal surface);
 *  - real MIME is sniffed; executables are refused even if stored;
 *  - download_count increments atomically per successful delivery;
 *  - Content-Disposition: attachment with a header-safe filename built
 *    from original_filename (basename + control-char strip, RFC 5987).
 * Invoked from public_router.php (dev) or .htaccess rewrite (Apache).
 */
declare(strict_types=1);
require_once __DIR__ . '/../config/app.php';
require_once __DIR__ . '/../includes/cms.php';

$path = rawurldecode(parse_url($_SERVER['REQUEST_URI'] ?? '', PHP_URL_PATH) ?: '');
if (!preg_match('#^/download/([a-z0-9](?:[a-z0-9-]*[a-z0-9])?)/?$#', $path, $m)) {
    http_response_code(404);
    echo "Not found.\n";
    exit;
}

$fail404 = static function (): never {
    http_response_code(404);
    header('Content-Type: text/plain; charset=utf-8');
    echo "This document is not available.\n";
    exit;
};

try {
    $row = cms_public_find('downloads', $m[1]);
} catch (Throwable $e) {
    error_log('serve_download: ' . $e->getMessage());
    $row = null;
}
if (!$row || (string) $row['file_path'] === '') $fail404();

$disk = cms_media_disk_path((string) $row['file_path']);
if ($disk === null || !is_file($disk)) $fail404();

// Defence in depth: refuse anything that sniffs as executable/script.
$finfo = new finfo(FILEINFO_MIME_TYPE);
$mime  = (string) $finfo->file($disk);
if ($mime === '' || in_array($mime, [
    'application/x-httpd-php', 'text/x-php', 'application/x-shellscript', 'text/x-shellscript',
    'application/x-executable', 'application/x-sharedlib', 'text/html', 'image/svg+xml',
], true)) $fail404();

// Atomic counter — one increment per delivered document, bound by record id.
try {
    db()->prepare('UPDATE downloads SET download_count = download_count + 1 WHERE id = ?')
        ->execute([(int) $row['id']]);
} catch (Throwable $e) {
    error_log('serve_download counter: ' . $e->getMessage());   // never block the delivery
}

$ext  = strtolower(pathinfo($disk, PATHINFO_EXTENSION)) ?: 'bin';
$name = (string) ($row['original_filename'] !== '' ? $row['original_filename'] : basename($disk));
$name = basename($name);                                  // strip any client-side path
$name = (string) preg_replace('/[\x00-\x1f\x7f"\\\\]/', '_', $name);
if ($name === '') $name = 'download.' . $ext;

header('Content-Type: ' . $mime);
header('Content-Disposition: attachment; filename="download.' . $ext . '"; filename*=UTF-8\'\'' . rawurlencode($name));
header('Content-Length: ' . (string) filesize($disk));
header('X-Content-Type-Options: nosniff');
header('Cache-Control: no-store');
while (ob_get_level() > 0) ob_end_flush();
flush();
readfile($disk);
exit;
