<?php
/**
 * "Module not yet configured" placeholder (Stage 9).
 * Kept for honesty + deep links: as of Step 10b every module is built,
 * so the whitelist below is empty and any ?m=… lands back on the
 * dashboard instead of pretending a module is still missing.
 */
declare(strict_types=1);
require_once __DIR__ . '/includes/layout.php';

/* Whitelist of pending modules: key => [label, permission, what-it-will-do] */
$MODULES = [];   // Step 10b: every module is now built — nothing is pending.

$m = input_str($_GET, 'm', 40);
if (!isset($MODULES[$m])) redirect('/admin/dashboard');
[$label, $perm, $blurb] = $MODULES[$m];

admin_page_start($label, [$label]);

echo admin_page_header([
    'title' => $label,
    'description' => 'This CMS module has not been built yet. Nothing is faked here — no sample records, no disabled forms pretending to work.',
]);

echo '<div class="adm-card adm-pending">';
echo adm_empty_state(
    'Module not yet configured',
    $blurb . ' It will appear here in a later stage, gated by the ' . $perm . ' permission.',
    'info'
);
echo '<div class="adm-pending__facts"><h3>What is already in place for it</h3><ul>'
   . '<li>Permission slugs are seeded (' . e($perm) . ' and its create/edit/delete/publish siblings where applicable).</li>'
   . '<li>The shared content editor, status system (draft / published / scheduled / archived), table, filter and upload components are ready.</li>'
   . '<li>Audit logging, CSRF and validation infrastructure will record and protect its actions automatically.</li>'
   . '</ul></div>';
echo '<div class="adm-actions adm-pending__actions">'
   . '<a class="adm-btn adm-btn--ghost" href="/admin/dashboard">Back to dashboard</a>'
   . '<a class="adm-btn adm-btn--ghost" href="/admin/components-preview">See the component foundation</a>'
   . '</div>';
echo '</div>';

admin_page_end();
