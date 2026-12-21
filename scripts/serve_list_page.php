<?php
/**
 * HOLY CROSS GIRLS SCHOOL — server-side list pagination (Stage 12 · Step 3)
 * Serves crawlable URLs  /news/page/{N}/  and  /notices/page/{N}/
 *
 * Reuses the module's static index.html as the template (design unchanged),
 * server-renders the page-N slice of PUBLIC-VISIBLE items into the list
 * container (same markup as the JS renderers, so pages are complete without
 * JavaScript), and replaces the pager with real anchor links.
 * Injects window.HCGS_LISTPAGE so updates.js hydrates the same page and
 * keeps filters working. Same visibility rules as the public API:
 * drafts / archived / future / expired / deleted rows never appear.
 *
 * Invoked from public_router.php (dev) or .htaccess rewrite (Apache).
 */
declare(strict_types=1);
require_once __DIR__ . '/../config/app.php';
require_once __DIR__ . '/../includes/cms.php';

$path = rawurldecode(parse_url($_SERVER['REQUEST_URI'] ?? '', PHP_URL_PATH) ?: '');
if (!preg_match('#^/(news|notices)/page/([0-9]{1,4})/?$#', $path, $m)) {
    http_response_code(404);
    echo "Not found.\n";
    exit;
}
$module = $m[1];
$page   = (int) $m[2];

$CFG = [
    'news'    => ['per' => 5, 'pager' => 'newsPgn',
                  'open' => '#<div id="newsArchive"[^>]*>#',
                  'end'  => '#</div>\s*<nav class="pgn" id="newsPgn"#'],
    'notices' => ['per' => 6, 'pager' => 'noPgn',
                  'open' => '#<div class="un-board__body" id="noBoard"[^>]*>#',
                  'end'  => '#</div>\s*</div>\s*<nav class="pgn" id="noPgn"#'],
];
$cfg = $CFG[$module];

/* page 1 lives at the module root — avoid duplicate content */
if ($page === 1) {
    header('Location: /' . $module . '/', true, 301);
    exit;
}

/** Styled 404 with root-absolute asset URLs (mirrors serve_detail.php). */
function serve_list_404(): never {
    $file = APP_ROOT . '/404.html';
    http_response_code(404);
    if (is_file($file)) {
        $html = (string) file_get_contents($file);
        $html = preg_replace('#(href|src)="(?!https?:|/|\#|data:|mailto:|tel:)#', '$1="/', $html);
        echo $html;
    } else {
        echo "Not found.\n";
    }
    exit;
}

try {
    $items = cms_public_payload($module, cms_public_items($module));
} catch (Throwable $e) {
    error_log('serve_list_page: ' . $e->getMessage());
    $items = [];
}
$per   = $cfg['per'];
$total = max(1, (int) ceil(count($items) / $per));
if ($page > $total) serve_list_404();
$slice = array_slice($items, ($page - 1) * $per, $per);

$tpl = APP_ROOT . '/' . $module . '/index.html';
if (!is_file($tpl)) serve_list_404();
$html = (string) file_get_contents($tpl);

/* URL depth is 3 (/news/page/2/) but the template is written for depth 1 */
$html = str_replace(['="../', "='../"], ['="../../../', "='../../../"], $html);
$html = preg_replace('/data-depth="1"/', 'data-depth="3"', $html, 1);

$E = fn($s): string => htmlspecialchars((string) ($s ?? ''), ENT_QUOTES, 'UTF-8');
$ROOT = '../../../';
$detail = fn(string $slug): string => $ROOT . $module . '/' . rawurlencode($slug) . '/';
$imgSrc = function ($p) use ($ROOT): string {
    if (!$p) return '';
    return str_starts_with((string) $p, '/') ? (string) $p : $ROOT . 'assets/images/' . $p;
};
$badge = fn(string $c): string => '<span class="badge badge--cat">' . $E($c) . '</span>';
$arrow = '<svg aria-hidden="true"><use href="#i-arrow-right"/></svg>';

/* ---- row markup mirrors assets/js/updates.js exactly ---- */
$rows = '';
foreach ($slice as $it) {
    $href = $detail((string) $it['id']);
    if ($module === 'news') {
        $rows .= '<article class="un-news-row">'
            . '<a class="un-news-row__media media-zoom" href="' . $href . '" tabindex="-1" aria-hidden="true">'
            . '<img src="' . $E($imgSrc($it['image'])) . '" alt="[Image placeholder]" loading="lazy" width="480" height="300"></a>'
            . '<div><div class="un-news-row__meta">' . $badge((string) $it['category']) . ' <span>' . $E($it['published_date']) . '</span></div>'
            . '<h3 class="un-news-row__title"><a href="' . $href . '">' . $E($it['title']) . '</a></h3>'
            . '<p class="un-news-row__excerpt">' . $E($it['excerpt']) . '</p>'
            . '<a class="card__more" href="' . $href . '">Read More ' . $arrow . '</a></div></article>' . "\n";
    } else {
        $pinned = !empty($it['pinned']) ? ' notice-row--pinned' : '';
        $pin = !empty($it['pinned']) ? ' <span class="badge badge--pinned">Important</span>' : '';
        $fresh = !empty($it['is_new']) ? ' <span class="badge badge--upcoming">New</span>' : '';
        $ext = $E($it['attachment_ext'] ?: 'PDF');
        $chip = !empty($it['download'])
            ? '<a class="file-chip" href="' . $E($it['download']) . '" target="_blank" rel="noopener">' . $ext . '</a>'
            : '<span class="file-chip">' . $ext . '</span>';
        $rows .= '<div class="notice-row' . $pinned . '"><span class="notice-row__icon">'
            . '<svg aria-hidden="true"><use href="#i-file"/></svg></span>'
            . '<span class="notice-row__body"><span class="notice-row__title"><a href="' . $href . '">'
            . $E($it['title']) . '</a>' . $pin . $fresh . '</span>'
            . '<span class="notice-row__meta" style="display:flex;align-items:center;gap:8px;margin-top:4px">'
            . $E($it['published_date']) . ' · ' . $E($it['category']) . '</span></span>'
            . $chip
            . '<a class="notice-row__dl" href="' . $href . '" aria-label="View notice: ' . $E($it['title']) . '">' . $arrow . '</a></div>' . "\n";
    }
}

/* ---- swap the list container's static fallback for the real slice ----
   Two-step: mark the container open tag + inject rows, then drop everything
   between the marker and the container's closing sequence (unique because it
   ends right before the module's pager nav). */
$open = $cfg['open'];
$end  = $cfg['end'];
$html = preg_replace_callback($open, fn($mm) => $mm[0] . "\n" . $rows . '<!--srv-->', $html, 1);
$html = preg_replace_callback('#<!--srv-->.*?(' . trim($end, '#') . ')#s', fn($mm) => $mm[1], $html, 1);

/* ---- server-rendered anchor pager (same .pgn design) ---- */
$pageHref = fn(int $n): string => $n <= 1 ? $ROOT . $module . '/' : $ROOT . $module . '/page/' . $n . '/';
$prevSvg = '<svg aria-hidden="true"><use href="#i-arrow-right" style="transform:rotate(180deg)"/></svg>';
$pgn  = '<nav class="pgn" id="' . $cfg['pager'] . '" aria-label="Pagination">';
$pgn .= $page > 1
    ? '<a class="pgn__btn" href="' . $pageHref($page - 1) . '" aria-label="Previous page">' . $prevSvg . ' Previous</a>'
    : '<button class="pgn__btn" disabled aria-label="Previous page">' . $prevSvg . ' Previous</button>';
for ($n = 1; $n <= $total; $n++) {
    $pgn .= $n === $page
        ? '<span class="pgn__btn is-current" aria-current="page">' . $n . '</span>'
        : '<a class="pgn__btn" href="' . $pageHref($n) . '" aria-label="Page ' . $n . '">' . $n . '</a>';
}
$pgn .= $page < $total
    ? '<a class="pgn__btn" href="' . $pageHref($page + 1) . '" aria-label="Next page">Next ' . $arrow . '</a>'
    : '<button class="pgn__btn" disabled aria-label="Next page">Next ' . $arrow . '</button>';
$pgn .= '</nav>';
$html = preg_replace('#<nav class="pgn" id="' . $cfg['pager'] . '".*?</nav>#s', $pgn, $html, 1);

/* ---- per-page SEO ---- */
$canon = app_url('/' . $module . '/page/' . $page . '/');
$html = preg_replace('#<title>(.*?) \| #s', '<title>$1 — Page ' . $page . ' | ', $html, 1);
$html = preg_replace_callback('#(<meta name="description" content="[^"]*?)">#',
    fn($mm) => $mm[1] . ' Page ' . $page . ' of ' . $total . '."', $html, 1);
$html = preg_replace('#<link rel="canonical" href="[^"]*">#', '<link rel="canonical" href="' . $E($canon) . '">', $html, 1);
$nav = '';
if ($page > 1)     $nav .= '<link rel="prev" href="' . $E($page === 2 ? app_url('/' . $module . '/') : app_url('/' . $module . '/page/' . ($page - 1) . '/')) . '">';
if ($page < $total) $nav .= '<link rel="next" href="' . $E(app_url('/' . $module . '/page/' . ($page + 1) . '/')) . '">';

/* ---- hydration flag: updates.js starts on this page ---- */
$inject = $nav . '<script>window.HCGS_LISTPAGE = ' . json_encode(['module' => $module, 'page' => $page, 'pages' => $total]) . ";</script>\n";
$html = str_replace('</head>', $inject . '</head>', $html);

echo $html;
exit;
