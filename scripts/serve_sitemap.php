<?php
/**
 * HOLY CROSS GIRLS SCHOOL — dynamic sitemap (Stage 12 · Step 2)
 * Served at /sitemap.xml (root .htaccess rewrite + dev router).
 *
 * Contents, always in sync with what the public site actually shows:
 *   1. static editorial pages (lastmod = file mtime);
 *   2. published DB detail URLs for news, events, notices, circulars,
 *      gallery albums and achievements — same visibility rules as the
 *      public site (published, not future, not soft-deleted; notices
 *      additionally not expired). Drafts/archived/deleted never appear.
 *
 * Base URL comes from APP_URL in .env — no domains are invented.
 * Output is disk-cached in var/cache/sitemap.xml for 15 minutes
 * (var/ is denied to the web by its .htaccess and the dev router).
 */
declare(strict_types=1);
require_once __DIR__ . '/../config/app.php';
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../includes/functions.php';

$cacheFile = VAR_DIR . '/cache/sitemap.xml';
$ttl       = 900;

header('Content-Type: application/xml; charset=UTF-8');
header('Cache-Control: public, max-age=' . $ttl);

if (is_file($cacheFile) && (time() - filemtime($cacheFile)) < $ttl) {
    readfile($cacheFile);
    exit;
}

$base = APP_URL !== '' ? APP_URL : 'http://' . ($_SERVER['HTTP_HOST'] ?? 'localhost');
$base = rtrim($base, '/');
$docroot = dirname(__DIR__);

/* ---------------- 1 · static pages ---------------- */
/* path => [changefreq, priority] */
$static = [
    '/'                          => ['daily',  '1.0'],
    '/about/index.html'          => ['yearly', '0.7'],
    '/about/vision-mission.html' => ['yearly', '0.5'],
    '/about/history.html'        => ['yearly', '0.5'],
    '/about/principal.html'      => ['yearly', '0.5'],
    '/about/infrastructure.html' => ['yearly', '0.5'],
    '/academics/index.html'      => ['yearly', '0.7'],
    '/academics/senior-secondary.html'   => ['yearly', '0.5'],
    '/academics/cbse-curriculum.html'    => ['yearly', '0.5'],
    '/academics/departments.html'        => ['yearly', '0.5'],
    '/academics/faculty.html'            => ['yearly', '0.5'],
    '/academics/departments/english.html'              => ['yearly', '0.4'],
    '/academics/departments/mathematics.html'          => ['yearly', '0.4'],
    '/academics/departments/science.html'              => ['yearly', '0.4'],
    '/academics/departments/social-science.html'       => ['yearly', '0.4'],
    '/academics/departments/languages.html'            => ['yearly', '0.4'],
    '/academics/departments/computer-technology.html'  => ['yearly', '0.4'],
    '/academics/departments/arts-activities.html'      => ['yearly', '0.4'],
    '/academics/departments/physical-education.html'   => ['yearly', '0.4'],
    '/academics/faculty/profile.html'    => ['yearly', '0.4'],
    '/admissions/index.html'     => ['monthly', '0.8'],
    '/admissions/process.html'   => ['monthly', '0.6'],
    '/admissions/eligibility.html' => ['monthly', '0.6'],
    '/admissions/fees.html'      => ['monthly', '0.6'],
    '/admissions/dates.html'     => ['weekly', '0.7'],
    '/admissions/documents.html' => ['monthly', '0.6'],
    '/admissions/disclosure.html' => ['yearly', '0.5'],
    '/admissions/faqs.html'      => ['monthly', '0.5'],
    '/admissions/enquiry.html'   => ['monthly', '0.6'],
    '/contact/index.html'        => ['yearly', '0.6'],
    '/policies/index.html'       => ['yearly', '0.4'],
    '/news/'                     => ['weekly', '0.8'],
    '/events/'                   => ['weekly', '0.8'],
    '/notices/'                  => ['weekly', '0.8'],
    '/circulars/'                => ['weekly', '0.8'],
    '/gallery/'                  => ['weekly', '0.8'],
    '/downloads/'                => ['weekly', '0.8'],
    '/achievements/'             => ['weekly', '0.8'],
];

$urls = [];
foreach ($static as $path => [$freq, $prio]) {
    $file = $docroot . ($path === '/' ? '/index.html' : $path);
    $lm   = is_file($file) ? date('Y-m-d', filemtime($file)) : date('Y-m-d');
    $urls[] = [$base . $path, $lm, $freq, $prio];
}

/* ---------------- 2 · published DB content ---------------- */
/* module => [table, url prefix, extra WHERE] */
$modules = [
    'news'         => ['news',         '/news/',         ''],
    'events'       => ['events',       '/events/',       ''],
    'notices'      => ['notices',      '/notices/',      ' AND (expiry_date IS NULL OR expiry_date >= CURDATE())'],
    'circulars'    => ['circulars',    '/circulars/',    ''],
    'gallery'      => ['gallery_albums', '/gallery/',    ''],
    'achievements' => ['achievements', '/achievements/', ''],
];

foreach ($modules as [$table, $prefix, $extra]) {
    $sql = "SELECT slug, updated_at FROM {$table}
            WHERE status = 'published'
              AND deleted_at IS NULL
              AND (published_at IS NULL OR published_at <= NOW())
              {$extra}
            ORDER BY updated_at DESC
            LIMIT 49000";
    try {
        foreach (db()->query($sql) as $row) {
            $urls[] = [$base . $prefix . rawurlencode((string) $row['slug']) . '/',
                       date('Y-m-d', strtotime((string) $row['updated_at'])),
                       'monthly', '0.6'];
        }
    } catch (Throwable $e) {
        error_log('serve_sitemap: ' . $e->getMessage());
    }
}

/* ---------------- 3 · emit ---------------- */
$xml = '<?xml version="1.0" encoding="UTF-8"?>' . "\n"
     . '<urlset xmlns="http://www.sitemaps.org/schemas/sitemap/0.9">' . "\n";
foreach ($urls as [$loc, $lm, $freq, $prio]) {
    $xml .= "  <url>\n"
          . '    <loc>' . htmlspecialchars($loc, ENT_XML1 | ENT_QUOTES, 'UTF-8') . "</loc>\n"
          . "    <lastmod>{$lm}</lastmod>\n"
          . "    <changefreq>{$freq}</changefreq>\n"
          . "    <priority>{$prio}</priority>\n"
          . "  </url>\n";
}
$xml .= "</urlset>\n";

if (!is_dir(dirname($cacheFile))) @mkdir(dirname($cacheFile), 0775, true);
@file_put_contents($cacheFile, $xml);
echo $xml;
