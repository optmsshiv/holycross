<?php
/**
 * "Module not yet configured" placeholder (Stage 9).
 * Every sidebar entry whose CMS module has not been built yet points
 * here instead of a dead link or fake CRUD. Honest by design (brief
 * §42): the page states what will arrive and which permission gates it.
 */
declare(strict_types=1);
require_once __DIR__ . '/includes/layout.php';

/* Whitelist of pending modules: key => [label, permission, what-it-will-do] */
$MODULES = [
    'academics'             => ['Academics', 'academics.view', 'Classes, sections, subjects and curriculum pages driven from the database.'],
    'faculty'               => ['Faculty', 'faculty.view', 'Staff directory with profiles, subjects and photos.'],
    'infrastructure'        => ['Infrastructure', 'infrastructure.view', 'Campus facilities content blocks for the public Infrastructure page.'],
    'admissions'            => ['Admissions', 'admissions.view', 'Admission process content plus the enquiry inbox for public-site form submissions.'],
    'cbse'                  => ['CBSE Disclosure', 'cbse.view', 'Manage the mandatory CBSE public disclosure fields and documents.'],
    'policies'              => ['Policies', 'settings.view', 'School policy documents (anti-ragging, POCSO, safety…) with publish control.'],
    'links'                 => ['Important Links', 'settings.view', 'Curated external links shown on the public site.'],
    'admission-enquiries'   => ['Admission Enquiries', 'admissions.view', 'Inbox for admission enquiry submissions from the public site, with status workflow.'],
    'contact-enquiries'     => ['Contact Enquiries', 'contact.view', 'Inbox for contact-form submissions, with read/unread and reply tracking.'],
];

$m = input_str($_GET, 'm', 40);
if (!isset($MODULES[$m])) redirect('/admin/dashboard.php');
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
   . '<a class="adm-btn adm-btn--ghost" href="/admin/dashboard.php">Back to dashboard</a>'
   . '<a class="adm-btn adm-btn--ghost" href="/admin/components-preview.php">See the component foundation</a>'
   . '</div>';
echo '</div>';

admin_page_end();
