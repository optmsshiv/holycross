<?php
/**
 * CONTENT EDITOR FOUNDATION (Stage 9, brief §25-§26).
 * A reusable fieldset for ANY future content module (News, Events,
 * Notices, …). It renders fields only — it saves nothing. Modules wrap
 * it in <form data-api="/api/<module>/save.php"> and the Stage 8 JS
 * bridge handles CSRF + validation errors.
 *
 * Fields: Title, Slug (auto from title), Summary, Content, Featured
 * Image (upload foundation), Category, Status (draft/published/
 * scheduled/archived), Publish Date, SEO Title/Description/Keywords.
 *
 * Usage:
 *   require_once __DIR__ . '/../components/content-form.php';
 *   echo content_editor_fields(['title' => $row['title'], …],
 *                              ['categories' => ['news'=>'News'], 'prefix' => 'news_']);
 */
declare(strict_types=1);
require_once __DIR__ . '/../../includes/components.php';

function content_editor_fields(array $v = [], array $opts = []): string {
    $p = (string) ($opts['prefix'] ?? '');                 // field-name prefix for multi-form pages
    $cats = (array) ($opts['categories'] ?? []);            // value => label; empty = module supplies later
    $status = (string) ($v['status'] ?? 'draft');
    if (!in_array($status, content_statuses(), true)) $status = 'draft';

    $h = '<div class="adm-editor">';

    /* ---- main column ---- */
    $h .= '<div class="adm-editor__main">';
    $h .= adm_field($p . 'title', 'Title', 'text', (string) ($v['title'] ?? ''), true,
                    'Shown to visitors. The slug is generated from this unless you edit it.', );
    $h .= '<div class="adm-field" data-field="' . e($p) . 'slug"><label for="' . e($p) . 'slug">Slug</label>'
        . '<span class="adm-slugrow"><span class="adm-slugrow__pre" aria-hidden="true">/…/</span>'
        . '<input class="adm-control" type="text" id="' . e($p) . 'slug" name="' . e($p) . 'slug" '
        . 'value="' . e((string) ($v['slug'] ?? '')) . '" data-slug '
        . 'data-slug-source="' . e($p) . 'title" pattern="[a-z0-9]+(?:-[a-z0-9]+)*" '
        . 'title="Lowercase letters, numbers and hyphens only"></span>'
        . adm_field_tail('Lowercase letters, numbers and hyphens. Auto-generated from the title.');
    $h .= adm_field($p . 'summary', 'Summary', 'text', (string) ($v['summary'] ?? ''), false,
                    'One or two sentences for listing cards and search results.');
    $h .= adm_textarea_field($p . 'content', 'Content', (string) ($v['content'] ?? ''), false,
                    'Plain text / HTML from the module editor. A rich-text editor can be attached in a later stage.', 12);
    $h .= adm_upload_field($p . 'featured_image', 'Featured image', '', 'image/jpeg,image/png,image/webp', (string) ($v['featured_image'] ?? ''));
    $h .= '</div>';

    /* ---- side column ---- */
    $h .= '<aside class="adm-editor__side" aria-label="Publishing settings">';
    $h .= '<div class="adm-card adm-editor__panel"><h3>Status</h3>';
    $statusOpts = $opts['status_opts'] ?? [
        'draft' => 'Draft', 'published' => 'Published', 'scheduled' => 'Scheduled', 'archived' => 'Archived',
    ];
    $h .= adm_select_field($p . 'status', 'Publication status', $statusOpts, $status, true,
        'Scheduled items go live at their publish date (enforced by the module backend).');
    $h .= adm_field($p . 'publish_date', 'Publish date', 'datetime-local', (string) ($v['publish_date'] ?? ''), false,
                    'Required for scheduled status.');
    $h .= '<p class="adm-hint">Current status: ' . adm_status_badge($status) . '</p>';
    $h .= '</div>';

    $h .= '<div class="adm-card adm-editor__panel"><h3>Category</h3>';
    if ($cats) {
        $h .= adm_select_field($p . 'category', 'Category', $cats, (string) ($v['category'] ?? ''));
    } else {
        $h .= adm_empty_state('No categories yet', 'The module supplies its category list when it is built.');
    }
    $h .= '</div>';

    $h .= '<div class="adm-card adm-editor__panel"><h3>SEO</h3>';
    $h .= adm_field($p . 'seo_title', 'SEO title', 'text', (string) ($v['seo_title'] ?? ''), false, 'Defaults to the title when empty. Max ~60 characters.');
    $h .= adm_textarea_field($p . 'seo_description', 'SEO description', (string) ($v['seo_description'] ?? ''), false, 'Defaults to the summary when empty. Max ~160 characters.', 3);
    $h .= adm_field($p . 'seo_keywords', 'SEO keywords', 'text', (string) ($v['seo_keywords'] ?? ''), false, 'Comma-separated.');
    $h .= '</div>';
    $h .= '</aside>';

    return $h . '</div>';
}
