<?php
/**
 * HOLY CROSS GIRLS SCHOOL CMS - Media Library (Step 4)
 * Browse every file in the upload store, see which records use it and
 * clean up orphans (uploaded files no content references anymore).
 * Presentation only — scanning/reference logic in includes/media.php,
 * enforcement (CSRF + media.delete) in api/media/delete.php and
 * api/media/cleanup.php. Built from Stage 9 components (search bar,
 * filters, states, pager) + the Stage 12 paginate() helper.
 */
declare(strict_types=1);
require_once __DIR__ . '/../includes/layout.php';
require_once __DIR__ . '/../components/page-header.php';
require_once __DIR__ . '/../../includes/media.php';
require_once __DIR__ . '/../../includes/components.php';

admin_page_start('Media Library', ['Media Library'], 'Media Library');
$me = require_permission('media.view');
$canDelete = can('media.delete');

/* ---- filters (server-side, like every other module list) ---- */
$q     = input_str($_GET, 'q', 80);
$kind  = input_str($_GET, 'kind', 12);
$usage = input_str($_GET, 'usage', 10);
if (!in_array($kind, ['', 'images', 'documents'], true)) $kind = '';
if (!in_array($usage, ['', 'used', 'orphan'], true)) $usage = '';
$page  = max(1, (int) ($_GET['page'] ?? 1));

$all   = media_items();
$stats = media_stats($all);

$rows = array_values(array_filter($all, function (array $i) use ($q, $kind, $usage): bool {
    if ($kind !== '' && $i['kind'] !== $kind) return false;
    if ($usage === 'used' && $i['orphan']) return false;
    if ($usage === 'orphan' && !$i['orphan']) return false;
    if ($q !== '' && stripos(basename($i['rel']), $q) === false) return false;
    return true;
}));
$pg = paginate($page, 24, count($rows));
$slice = array_slice($rows, $pg['offset'], $pg['per_page']);

echo admin_page_header([
    'title' => 'Media Library',
    'description' => $stats['total'] . ' file' . ($stats['total'] === 1 ? '' : 's') . ' in the upload store · '
        . cms_fmt_bytes($stats['bytes']) . ' stored outside the web root.',
]);

/* ---- stat chips (same component as the dashboard) ---- */
echo '<div class="adm-grid adm-grid--4 med-stats">';
$chip = fn(string $n, string $l, string $icon, string $note = ''): string =>
    '<div class="adm-card adm-stat"><span class="adm-stat__ic" aria-hidden="true"><svg><use href="#i-' . $icon . '"/></svg></span>'
  . '<span class="adm-stat__body"><span class="adm-stat__n">' . e($n) . '</span><span class="adm-stat__l">' . e($l) . '</span>'
  . ($note !== '' ? '<span class="adm-stat__note">' . e($note) . '</span>' : '') . '</span></div>';
echo $chip((string) $stats['total'], 'Files in library', 'image');
echo $chip((string) $stats['used'], 'Used by content', 'check');
echo $chip((string) $stats['orphans'], 'Orphaned files', 'alert', $stats['orphans'] > 0 ? cms_fmt_bytes($stats['orphan_bytes']) . ' reclaimable' : '');
echo $chip(cms_fmt_bytes($stats['bytes']), 'Storage used', 'upload');
echo '</div>';

/* ---- toolbar: search + filters + orphan cleanup ---- */
echo '<div class="adm-card cms-toolbar-card med-toolbar">';
echo adm_search_bar(['action' => '/admin/media/index.php', 'q' => $q,
    'placeholder' => 'Search stored file name…',
    'hidden' => array_filter(['kind' => $kind, 'usage' => $usage])]);
echo '<form class="adm-filters" method="get" action="/admin/media/index.php">';
if ($q !== '') echo '<input type="hidden" name="q" value="' . e($q) . '">';
foreach ([
    ['name' => 'kind', 'label' => 'Type', 'value' => $kind,
     'options' => ['' => 'All types', 'images' => 'Images', 'documents' => 'Documents']],
    ['name' => 'usage', 'label' => 'Usage', 'value' => $usage,
     'options' => ['' => 'All files', 'used' => 'Used by content', 'orphan' => 'Orphaned only']],
] as $fl) {
    echo '<div class="adm-field adm-filters__field"><label for="' . $fl['name'] . '">' . e($fl['label']) . '</label>'
       . '<select class="adm-control" id="' . $fl['name'] . '" name="' . $fl['name'] . '" data-autosubmit>';
    foreach ($fl['options'] as $val => $label) {
        echo '<option value="' . e((string) $val) . '"' . ((string) $fl['value'] === (string) $val ? ' selected' : '') . '>' . e($label) . '</option>';
    }
    echo '</select></div>';
}
echo '</form>';
if ($stats['orphans'] > 0 && $canDelete) {
    echo '<div class="med-cleanwrap"><button class="adm-btn adm-btn--danger" type="button" data-api="/api/media/cleanup.php"'
       . ' data-confirm="Delete ' . $stats['orphans'] . ' orphaned file' . ($stats['orphans'] === 1 ? '' : 's') . ' permanently? Files still used by content are never touched." '
       . ' data-confirm-title="Clean up orphaned files" data-confirm-danger data-confirm-ok="Delete orphans" data-reload>'
       . '<svg aria-hidden="true"><use href="#i-alert"/></svg> Clean up ' . $stats['orphans'] . ' orphan' . ($stats['orphans'] === 1 ? '' : 's') . '</button></div>';
}
echo '</div>';

/* ---- grid ---- */
if ($stats['total'] === 0) {
    echo adm_empty_state('No media files yet.', 'Images and documents uploaded through the CMS modules will appear here.', 'image');
} elseif ($rows === []) {
    if ($usage === 'orphan') {
        echo adm_empty_state('No orphaned files.', 'Every uploaded file is currently used by at least one record.', 'check');
    } else {
        echo adm_empty_state('No files match your filters.', 'Try clearing the search or choosing a different filter.', 'search');
    }
} else {
    echo '<ul class="med-grid" role="list">';
    foreach ($slice as $i) {
        $name = basename($i['rel']);
        echo '<li class="med-card' . ($i['orphan'] ? ' med-card--orphan' : '') . '">';
        echo '<div class="med-card__thumb">';
        if ($i['kind'] === 'images') {
            echo '<img src="' . e_url($i['url']) . '" alt="" loading="lazy">';
        } else {
            echo '<span class="med-card__doc" aria-hidden="true"><svg><use href="#i-doc"/></svg><em>' . e(strtoupper($i['ext'])) . '</em></span>';
        }
        echo '</div>';
        echo '<div class="med-card__body">';
        echo '<p class="med-card__name" title="' . e($name) . '">' . e($name) . '</p>';
        echo '<p class="med-card__meta">' . e($i['kind'] === 'images' ? 'Image' : 'Document') . ' · ' . e(cms_fmt_bytes($i['bytes']))
           . ' · ' . e(date('j M Y', $i['mtime'])) . '</p>';
        if ($i['orphan']) {
            echo '<p class="med-card__usage med-card__usage--none"><svg aria-hidden="true"><use href="#i-alert"/></svg> Not used by any record</p>';
        } else {
            echo '<p class="med-card__usage">Used by:</p><ul class="med-refs">';
            foreach (array_slice($i['refs'], 0, 3) as $r) {
                echo '<li><a href="' . e_url($r['url']) . '" title="' . e($r['title']) . '">' . e($r['module']) . '</a></li>';
            }
            if (count($i['refs']) > 3) echo '<li class="med-refs__more">+' . (count($i['refs']) - 3) . ' more</li>';
            echo '</ul>';
        }
        echo '</div>';
        echo '<div class="med-card__actions">';
        echo '<a class="adm-btn adm-btn--ghost adm-btn--sm" href="' . e_url($i['url']) . '" target="_blank" rel="noopener">Open</a>';
        if ($canDelete && $i['orphan']) {
            echo '<button class="adm-btn adm-btn--ghost adm-btn--sm med-del" type="button" data-api="/api/media/delete.php"'
               . ' data-payload="rel=' . e($i['rel']) . '" data-confirm="Permanently delete this file? It is not used by any record." '
               . ' data-confirm-title="Delete file" data-confirm-danger data-confirm-ok="Delete file" data-reload>Delete</button>';
        }
        echo '</div></li>';
    }
    echo '</ul>';
    echo adm_pager($pg['page'], $pg['total_pages']);
}

admin_page_end();
