<?php
/**
 * Front router for the PHP built-in development server:
 *   php -S 0.0.0.0:8410 -t website website/public_router.php
 * Blocks direct web access to non-public directories and files, then
 * defers everything else to the server's normal handling (static files
 * execute .php as usual). On Apache/nginx the same protection is provided
 * by the .htaccess files shipped next to each sensitive directory.
 */
$path = parse_url($_SERVER['REQUEST_URI'] ?? '/', PHP_URL_PATH) ?: '/';
$path = rawurldecode($path);

$blocked = ['/config/', '/includes/', '/admin/includes/', '/admin/components/', '/database/', '/scripts/', '/var/', '/.env', '/public_router.php'];
foreach ($blocked as $b) {
    if ($b === '/.env' ? str_starts_with($path, '/.env') : str_starts_with($path, $b)) {
        http_response_code(404);
        header('Content-Type: text/plain; charset=utf-8');
        echo "Not found.\n";
        return;
    }
}
/* Stage 10: uploaded media served from var/uploads via a hardened script */
if (str_starts_with($path, '/media/')) {
    require __DIR__ . '/scripts/serve_media.php';
    return;
}

/* Stage 11: secure document downloads /download/{slug}/ */
if (preg_match('#^/download/[a-z0-9](?:[a-z0-9-]*[a-z0-9])?/?$#', $path)) {
    require __DIR__ . '/scripts/serve_download.php';
    exit;
}
/* Stage 10: pretty public detail URLs /news/{slug} etc. (files take priority) */
if (preg_match('#^/(news|events|notices|circulars|gallery|achievements)/[a-z0-9](?:[a-z0-9-]*[a-z0-9])?/?$#', $path)
    && !is_file(__DIR__ . $path) && !is_dir(__DIR__ . $path)) {
    require __DIR__ . '/scripts/serve_detail.php';
    return;
}
/* never serve raw SQL/markdown/env backups from anywhere */
if (preg_match('/\.(sql|env|md|log|ini|sh)$/i', $path)) {
    http_response_code(404);
    echo "Not found.\n";
    return;
}
return false;   // hand back to the built-in server (static + PHP execution)
