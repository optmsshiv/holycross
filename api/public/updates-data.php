<?php
/**
 * GET /api/public/updates-data.php   (public, no auth, no CSRF)
 * Emits the DB-backed slice of window.HCGS_UPD as JavaScript, merged
 * over the static placeholder data file by the pages' script order:
 *   updates-data.js  →  this endpoint  →  updates.js
 * Only PUBLIC-VISIBLE records are included (published/scheduled with
 * published_at reached; notices additionally unexpired). Drafts,
 * archived, future-scheduled, expired and soft-deleted rows never
 * appear. No internal IDs, author ids or admin metadata are exposed.
 */
declare(strict_types=1);
require_once __DIR__ . '/../../includes/cms.php';
require_once __DIR__ . '/../../includes/security_headers.php';

header('Content-Type: application/javascript; charset=utf-8');
header('Cache-Control: no-store');
header('X-Content-Type-Options: nosniff');

// module => window.HCGS_UPD key expected by the Stage-5 renderers
$KEYS = [
    'news' => 'news', 'events' => 'events', 'notices' => 'notices', 'circulars' => 'circulars',
    'gallery' => 'albums', 'downloads' => 'docsGroups', 'achievements' => 'achievements',
];
$payload = [];
foreach ($KEYS as $module => $key) {
    try {
        $rows = cms_public_items($module);
        $items = cms_public_payload($module, $rows);
        $payload[$key] = $module === 'downloads' ? cms_public_docs_groups($items) : $items;
    } catch (Throwable $e) {
        error_log('updates-data ' . $module . ': ' . $e->getMessage());
        // a failing module must not poison the others; keep static data
    }
}

echo "(function(){\n";
echo "  var O = " . json_encode($payload, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_HEX_TAG | JSON_HEX_AMP) . ";\n";
echo "  if (window.HCGS_UPD) { for (var k in O) { if (Object.prototype.hasOwnProperty.call(O, k)) window.HCGS_UPD[k] = O[k]; } }\n";
echo "  else { window.HCGS_UPD = O; }\n";
echo "})();\n";
