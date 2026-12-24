<?php
/**
 * GET /api/public/page-data.php   (public, no auth, no CSRF)
 * Emits window.HCGS_PAGE = { faculty, policies, links, departments,
 *                            facilities, admissions, cbse } —
 * ONLY published, non-deleted rows, ordered by sort_order.
 * Consumers (script tag on every public page, before main.js):
 *   main.js  → replaces the footer "Important Links" list when links exist
 *   inner.js → replaces the placeholder faculty directory and renders the
 *              "Policy Documents" section on /policies
 * Missing tables (migration not yet run) degrade to empty arrays, so the
 * static placeholder content stays — the page never breaks. Cached 5 min.
 */
declare(strict_types=1);
require_once __DIR__ . '/../../includes/cms.php';
require_once __DIR__ . '/../../includes/security_headers.php';
require_once __DIR__ . '/../../includes/school.php';

header('Content-Type: application/javascript; charset=utf-8');
header('Cache-Control: public, max-age=300');
header('X-Content-Type-Options: nosniff');

$payload = [];
foreach (['faculty', 'policies', 'links', 'departments', 'facilities', 'admissions', 'cbse'] as $m) {
    $payload[$m] = school_public_rows($m);
}

echo "(function(){\n";
echo "  window.HCGS_PAGE = " . json_encode($payload, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_HEX_TAG | JSON_HEX_AMP) . ";\n";
echo "})();\n";
