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
/* Step 7: extensionless public URLs (mirrors the docroot .htaccess) */
$qs = (($_SERVER['QUERY_STRING'] ?? '') !== '') ? '?' . $_SERVER['QUERY_STRING'] : '';

/* 1) 301 any direct *.html request to its extensionless URL */
if (preg_match('#^(.*)\.html$#', $path, $m) && $path !== '/404.html') {
    $target = $m[1];
    if ($target === '/index')                 $target = '/';
    elseif (str_ends_with($target, '/index')) $target = substr($target, 0, -5);
    header('Location: ' . $target . $qs, true, 301);
    return;
}

/* 1b) name-collision pages (academics/departments, academics/faculty exist as
      both a directory and a .html file). Serve the .html for either form,
      mirroring .htaccess rule 1b. Apache's mod_dir sends the no-slash form to
      the slash form; this dev router has no mod_dir, so neither form redirects. */
if (preg_match('#^/academics/(departments|faculty)/?$#', $path, $mm)
    && is_file(__DIR__ . '/academics/' . $mm[1] . '.html')) {
    header('Content-Type: text/html; charset=utf-8');
    readfile(__DIR__ . '/academics/' . $mm[1] . '.html');
    return;
}

/* 2) trailing-slash canonicalisation when a .html file backs the URL
      (/academics/departments/ -> /academics/departments) */
if ($path !== '/' && str_ends_with($path, '/')) {
    $trim = rtrim($path, '/');
    if (is_file(__DIR__ . $trim . '.html') && !is_file(__DIR__ . $path . 'index.html')) {
        header('Location: ' . $trim . $qs, true, 301);
        return;
    }
}

/* 3) serve the extensionless URL from its .html file (static templates
      such as /news/article or /academics/faculty/profile win over the
      pretty-detail lookup below, exactly like the Apache rule order) */
$probe = rtrim($path, '/');
if ($probe !== '' && $probe !== '/404'
    && !is_file(__DIR__ . $path) && is_file(__DIR__ . $probe . '.html')) {
    header('Content-Type: text/html; charset=utf-8');
    readfile(__DIR__ . $probe . '.html');
    return;
}

/* Step 8: extensionless admin URLs (mirrors .htaccess; /admin/includes/
   and /admin/components/ never reach here — blocked above) */
if (str_starts_with($path, '/admin/') && $path !== '/admin/') {
    if (($_SERVER['REQUEST_METHOD'] ?? 'GET') === 'GET'
        && preg_match('#^/admin/(.+)\.php$#', $path, $m)) {
        $t = $m[1];
        if ($t === 'index')                  $target = '/admin/';
        elseif (str_ends_with($t, '/index')) $target = '/admin/' . substr($t, 0, -5);
        else                                 $target = '/admin/' . $t;
        header('Location: ' . $target . $qs, true, 301);
        return;
    }
    $aphp = rtrim($path, '/');
    if (!is_file(__DIR__ . $path) && !is_dir(__DIR__ . $path)
        && is_file(__DIR__ . $aphp . '.php')) {
        $_SERVER['SCRIPT_NAME']     = $aphp . '.php';
        $_SERVER['SCRIPT_FILENAME'] = __DIR__ . $aphp . '.php';
        $_SERVER['PHP_SELF']        = $aphp . '.php';
        chdir(dirname(__DIR__ . $aphp . '.php'));
        require __DIR__ . $aphp . '.php';
        return;
    }
}

/* Stage 12: server-rendered list pagination /news/page/N/ /notices/page/N/ */
if (preg_match('#^/(news|notices)/page/[0-9]{1,4}/?$#', $path)) {
    require __DIR__ . '/scripts/serve_list_page.php';
    return;
}

/* Stage 12: dynamic sitemap at /sitemap.xml */
if ($path === '/sitemap.xml') {
    require __DIR__ . '/scripts/serve_sitemap.php';
    return;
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
/* Unknown path. PHP 8.4's built-in server oddly falls back to index.html
   for missing files after `return false`, so answer 404 here instead —
   styled like the Apache ErrorDocument in production. Existing
   directories still fall through so /about/ serves about/index.html. */
if (!is_file(__DIR__ . $path) && !is_dir(__DIR__ . $path)) {
    http_response_code(404);
    if (str_contains(basename($path), '.')) {
        header('Content-Type: text/plain; charset=utf-8');
        echo "Not found.\n";
    } else {
        header('Content-Type: text/html; charset=utf-8');
        $html = (string) file_get_contents(__DIR__ . '/404.html');
        echo preg_replace('#(href|src)="(?!https?:|/|\#|data:|mailto:|tel:)#', '$1="/', $html);
    }
    return;
}
return false;   // hand back to the built-in server (static + PHP execution)
