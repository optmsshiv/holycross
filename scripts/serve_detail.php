<?php
/**
 * Pretty public detail URLs:  /news/{slug}  /events/{slug}
 *                            /notices/{slug}  /circulars/{slug}
 * Serves the EXISTING static detail template (design unchanged) with:
 *  - a 404 (styled) when the slug is not publicly visible — drafts,
 *    scheduled-future, archived, expired notices and deleted rows are
 *    never exposed;
 *  - server-rendered SEO: title, meta description, canonical, OG and
 *    Twitter tags built from the real DB record.
 * Invoked from public_router.php (dev) or .htaccess rewrite (Apache).
 */
declare(strict_types=1);
require_once __DIR__ . '/../config/app.php';
require_once __DIR__ . '/../includes/cms.php';

$TEMPLATES = [
    'news'         => '/news/article.html',
    'events'       => '/events/event.html',
    'notices'      => '/notices/notice.html',
    'circulars'    => '/circulars/circular.html',
    'gallery'      => '/gallery/album.html',
    'achievements' => '/achievements/achievement.html',
];

$path = rawurldecode(parse_url($_SERVER['REQUEST_URI'] ?? '', PHP_URL_PATH) ?: '');
if (!preg_match('#^/(news|events|notices|circulars|gallery|achievements)/([a-z0-9](?:[a-z0-9-]*[a-z0-9])?)/?$#', $path, $m)) {
    http_response_code(404);
    echo "Not found.\n";
    exit;
}
[, $module, $slug] = $m;

/** Emit the styled 404 page with root-absolute asset URLs. */
function serve_public_404(): never {
    $file = APP_ROOT . '/404.html';
    http_response_code(404);
    if (is_file($file)) {
        $html = (string) file_get_contents($file);
        // 404.html is written for the docroot; we may be one level deep
        $html = preg_replace('#(href|src)="(?!https?:|/|\#|data:|mailto:|tel:)#', '$1="/', $html);
        echo $html;
    } else {
        echo "Not found.\n";
    }
    exit;
}

try {
    $row = cms_public_find($module, $slug);
} catch (Throwable $e) {
    error_log('serve_detail: ' . $e->getMessage());
    $row = null;
}
if (!$row) serve_public_404();

$mod = cms_module($module);
$tpl = APP_ROOT . $TEMPLATES[$module];
if (!is_file($tpl)) serve_public_404();
$html = (string) file_get_contents($tpl);

/* The template lives at /{module}/{page}.html (path depth 1) but this
   pretty URL is /{module}/{slug}/ (depth 2). Rebase every relative
   reference and the JS ROOT hint so assets, links and images resolve. */
$html = str_replace(['="../', "='../"], ['="../../', "='../../"], $html);
$html = preg_replace('/data-depth="1"/', 'data-depth="2"', $html, 1);

/* ---- build real SEO values from the record ---- */
$siteName = 'Holy Cross Girls School Madhepura, Bihar';
$fallbackDesc = match ($module) {
    'news'         => $row['excerpt'] !== '' ? $row['excerpt'] : sanitize_text(strip_tags((string) $row['content']), 155),
    'events'       => $row['short_description'] !== '' ? $row['short_description'] : 'An event at Holy Cross Girls School.',
    'notices'      => sanitize_text(strip_tags((string) $row['content']), 155),
    'circulars'    => $row['description'] !== '' ? $row['description'] : 'An official circular from Holy Cross Girls School.',
    'gallery'      => $row['description'] !== '' ? $row['description'] : 'A photo album from Holy Cross Girls School.',
    'achievements' => $row['description'] !== '' ? $row['description'] : 'An achievement from Holy Cross Girls School.',
};
$seoTitle = (string) ($row['seo_title'] ?? '');
$seoDesc  = (string) ($row['seo_description'] ?? '');
$title = ($seoTitle !== '' ? $seoTitle : $row['title']) . ' | ' . $siteName;
$desc  = $seoDesc !== '' ? $seoDesc : $fallbackDesc;
$desc  = sanitize_text($desc, 160);
$canon = app_url('/' . $module . '/' . $row['slug'] . '/');
$img   = ($mod['image_field'] && !empty($row[$mod['image_field']])) ? app_url($row[$mod['image_field']]) : app_url('/assets/images/og-cover.svg');
$E = fn(string $s): string => htmlspecialchars($s, ENT_QUOTES, 'UTF-8');

/* ---- surgical head replacements (design/markup otherwise untouched) ---- */
$html = preg_replace('#<title>.*?</title>#s', '<title>' . $E($title) . '</title>', $html, 1);
$html = preg_replace('#<meta name="description" content="[^"]*">#', '<meta name="description" content="' . $E($desc) . '">', $html, 1);
$html = preg_replace('#<link rel="canonical" href="[^"]*">#', '<link rel="canonical" href="' . $E($canon) . '">', $html, 1);
foreach ([
    'og:title' => $seoTitle !== '' ? $seoTitle : $row['title'],
    'og:description' => $desc,
    'og:url' => $canon,
    'og:image' => $img,
    'og:type' => in_array($module, ['news', 'achievements'], true) ? 'article' : 'website',
    'twitter:title' => $seoTitle !== '' ? $seoTitle : $row['title'],
    'twitter:description' => $desc,
] as $prop => $val) {
    $attr = str_starts_with($prop, 'og:') ? 'property' : 'name';
    $html = preg_replace('#<meta ' . $attr . '="' . preg_quote($prop, '#') . '" content="[^"]*">#',
                         '<meta ' . $attr . '="' . $prop . '" content="' . $E((string) $val) . '">', $html, 1);
}

/* ---- the item must be in the JS pool even if lists are trimmed ---- */
$payload = cms_public_payload($module, [$row], $module === 'gallery');
// author name for news comes from a join in the list query; fetch it here
if ($module === 'news' && !empty($row['author_id'])) {
    $st = db()->prepare('SELECT name FROM users WHERE id = ?');
    $st->execute([(int) $row['author_id']]);
    $payload[0]['author'] = (string) ($st->fetchColumn() ?: 'School Staff');
}
$inject = '<script>window.HCGS_UPD_SINGLE = ' . json_encode(['module' => $module, 'item' => $payload[0] ?? null],
            JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_HEX_TAG | JSON_HEX_AMP) . ";</script>\n";
$html = str_replace('</head>', $inject . '</head>', $html);

echo $html;
exit;
