<?php
/**
 * COMPONENT REFERENCE (Stage 9). A real page listing every reusable
 * admin component with live demos. It writes NOTHING to the database —
 * demo forms are intercepted (data-noop) and sample table rows are
 * clearly labelled as samples (brief §42: demo data is separated from
 * production data, never passed off as real). Gated by dashboard.view.
 */
declare(strict_types=1);
require_once __DIR__ . '/includes/layout.php';
require_once __DIR__ . '/components/content-form.php';

admin_page_start('Component reference', ['Component reference']);
require_permission('dashboard.view');

echo admin_page_header([
    'title'       => 'Component reference',
    'description' => 'The reusable CMS building blocks every future module will use. This page saves nothing — demo forms show a notice instead of submitting.',
    'primary_action'   => ['label' => 'Back to dashboard', 'href' => '/admin/dashboard'],
    'secondary_action' => ['label' => 'Demo modal', 'attrs' => 'data-demo-modal'],
]);

$noop = ' data-noop';

/* ---------- statuses ---------- */
echo '<div class="adm-card"><h2>Content statuses</h2>'
   . '<p class="adm-hint">Canonical set for every future module (draft → published → scheduled → archived):</p>'
   . '<div class="adm-actions">'
   . adm_status_badge('draft') . adm_status_badge('published') . adm_status_badge('scheduled') . adm_status_badge('archived')
   . adm_status_badge('active') . adm_status_badge('inactive') . adm_status_badge('suspended')
   . '</div></div>';

/* ---------- buttons ---------- */
echo '<div class="adm-card"><h2>Buttons</h2><div class="adm-actions">'
   . '<button class="adm-btn" type="button" data-noop-btn>Primary</button>'
   . '<button class="adm-btn adm-btn--ghost" type="button" data-noop-btn>Ghost</button>'
   . '<button class="adm-btn adm-btn--danger" type="button" data-noop-btn>Danger</button>'
   . '<button class="adm-btn adm-btn--sm" type="button" data-noop-btn>Small</button>'
   . '<button class="adm-btn" type="button" disabled>Disabled</button>'
   . '<button class="adm-btn adm-btn--ghost adm-btn--soon" type="button" disabled>Create News<span class="adm-btn__soon">Available in upcoming CMS module</span></button>'
   . '</div></div>';

/* ---------- toasts & modal ---------- */
echo '<div class="adm-card"><h2>Toasts &amp; confirmation modal</h2>'
   . '<p class="adm-hint">Toasts appear only after real server responses in production flows; here they are fired locally so you can inspect the four variants.</p>'
   . '<div class="adm-actions">'
   . '<button class="adm-btn adm-btn--ghost" type="button" data-demo-toast="success">Success toast</button>'
   . '<button class="adm-btn adm-btn--ghost" type="button" data-demo-toast="info">Info toast</button>'
   . '<button class="adm-btn adm-btn--ghost" type="button" data-demo-toast="warning">Warning toast</button>'
   . '<button class="adm-btn adm-btn--ghost" type="button" data-demo-toast="error">Error toast</button>'
   . '<button class="adm-btn adm-btn--danger" type="button" data-demo-modal-danger>Danger modal</button>'
   . '</div></div>';

/* ---------- form controls ---------- */
echo '<div class="adm-card"><h2>Form controls</h2>'
   . '<form' . $noop . ' novalidate><div class="adm-grid adm-grid--2">'
   . adm_field('demo_text', 'Text input', 'text', '', true, 'Help text under the field.')
   . adm_field('demo_email', 'Email', 'email', '', false, 'Backend re-validates with v_email().')
   . adm_field('demo_date', 'Date', 'date', '')
   . adm_field('demo_time', 'Time', 'time', '')
   . adm_select_field('demo_select', 'Select', ['' => 'Choose…', 'a' => 'Option A', 'b' => 'Option B'])
   . adm_textarea_field('demo_textarea', 'Textarea', '', false, 'Multi-line input.', 3)
   . '</div>'
   . adm_checkbox_field('demo_check', 'Checkbox option', false, 'Used for single opt-ins.')
   . adm_radio_group('demo_radio', 'Radio group', ['one' => 'One', 'two' => 'Two'], 'one')
   . adm_toggle_field('demo_toggle', 'Toggle switch', true, 'Role="switch" for assistive tech.')
   . adm_upload_field('demo_file', 'File upload (foundation)', 'Demo only — this reference form never uploads anything.', 'image/*')
   . '<div class="adm-actions"><button class="adm-btn" type="submit">Submit (demo — goes nowhere)</button></div>'
   . '</form></div>';

/* ---------- search + filters ---------- */
echo '<div class="adm-card"><h2>Search &amp; filters</h2>'
   . adm_search_bar(['action' => '/admin/components-preview', 'q' => input_str($_GET, 'q', 80), 'placeholder' => 'Search demo…'])
   . adm_filter_bar([
        ['name' => 'status', 'label' => 'Status', 'options' => ['' => 'All statuses', 'draft' => 'Draft', 'published' => 'Published', 'scheduled' => 'Scheduled', 'archived' => 'Archived'], 'value' => input_str($_GET, 'status', 20)],
        ['name' => 'category', 'label' => 'Category', 'options' => ['' => 'All categories', 'school' => 'School', 'exam' => 'Examinations'], 'value' => input_str($_GET, 'category', 20)],
        ['name' => 'created', 'label' => 'Created between', 'type' => 'daterange', 'from' => input_str($_GET, 'created_from', 10), 'to' => input_str($_GET, 'created_to', 10)],
    ], '/admin/components-preview')
   . '</div>';

/* ---------- data table (SAMPLE rows) ---------- */
$sample = [];
for ($i = 1; $i <= 4; $i++) {
    $sample[] = ['id' => $i, 'cells' => [
        'Sample item ' . $i,
        content_statuses()[$i - 1],
        adm_status_badge(content_statuses()[$i - 1]),
        '<a class="adm-rowlink" href="#" data-noop-link>View</a>',
    ]];
}
echo '<div class="adm-card"><h2>Data table</h2>'
   . '<p class="adm-hint">SAMPLE ROWS — display-only, stored nowhere. Real modules pass DB rows; queries stay outside the component.</p>'
   . adm_table([
        'columns' => [['label' => 'Title'], ['label' => 'Status key'], ['label' => 'Badge'], ['label' => 'Actions']],
        'rows' => $sample,
        'bulk' => true,
        'bulk_actions' => '<button class="adm-btn adm-btn--sm adm-btn--ghost" type="button" data-noop-btn>Bulk action (demo)</button>',
        'caption' => 'Sample component table',
    ])
   . adm_pager(2, 5, '/admin/components-preview?demo=1')
   . '</div>';

/* ---------- states ---------- */
echo '<div class="adm-grid adm-grid--2">';
echo '<div class="adm-card"><h2>Empty states</h2>'
   . adm_empty_state('No records found', 'Nothing matches the current filters.', 'search')
   . adm_empty_state('No enquiries', 'Submissions from the public site will appear here.', 'mail',
        '<a class="adm-btn adm-btn--ghost adm-btn--sm" href="/admin/module-pending?m=contact-enquiries">About this module</a>')
   . '</div>';
echo '<div class="adm-card"><h2>Error states</h2>'
   . adm_error_state('server', '', '<button class="adm-btn adm-btn--ghost adm-btn--sm" type="button" data-noop-btn>Try again</button>')
   . adm_error_state('network')
   . adm_error_state('permission')
   . adm_error_state('session')
   . '</div>';
echo '</div>';

/* ---------- skeletons ---------- */
echo '<div class="adm-card"><h2>Loading skeletons</h2>'
   . '<p class="adm-hint">Shown by JS while a region fetches (e.g. the notifications panel). Decorative; hidden from screen readers.</p>'
   . '<div class="adm-grid adm-grid--4"><div class="adm-card adm-stat">' . adm_skeleton('stat') . '</div>'
   . '<div class="adm-card adm-stat">' . adm_skeleton('stat') . '</div>'
   . '<div class="adm-card adm-stat">' . adm_skeleton('stat') . '</div>'
   . '<div class="adm-card adm-stat">' . adm_skeleton('stat') . '</div></div>'
   . adm_skeleton('table', 4)
   . adm_skeleton('activity', 4)
   . '</div>';

/* ---------- content editor foundation ---------- */
echo '<div class="adm-card"><h2>Content editor foundation</h2>'
   . '<p class="adm-hint">Reusable field set for every future content module (News, Events, Notices…). Shown with sample categories; the module backend supplies real ones.</p>'
   . '<form' . $noop . '>'
   . content_editor_fields(
        ['title' => 'Sample title', 'status' => 'scheduled', 'publish_date' => '2026-09-20T09:00'],
        ['categories' => ['school' => 'School', 'exam' => 'Examinations'], 'prefix' => 'demo_'])
   . '<div class="adm-actions"><button class="adm-btn" type="submit">Save (demo — goes nowhere)</button></div>'
   . '</form></div>';

admin_page_end();
