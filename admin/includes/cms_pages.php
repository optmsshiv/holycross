<?php
/**
 * HOLY CROSS GIRLS SCHOOL CMS - shared module pages (Stage 10)
 * Config-driven index / create / edit / view renderers for news,
 * events, notices and circulars. Presentation only — queries live in
 * includes/cms.php, enforcement in the API endpoints. Built entirely
 * from Stage 9 components (tables, filters, search, states, forms).
 */
declare(strict_types=1);
require_once __DIR__ . '/../../includes/cms.php';
require_once __DIR__ . '/../components/content-form.php';

/* ------------------------------------------------------------------ */
function cms_dt_local(?string $mysqlDt): string {
    return $mysqlDt ? substr(str_replace(' ', 'T', $mysqlDt), 0, 16) : '';
}
function cms_date_short(?string $d): string {
    return $d ? cms_fmt_date($d) : '—';
}

/* ------------------------------------------------------------------ *
 * INDEX (list) pages
 * ------------------------------------------------------------------ */
function cms_render_index(string $module): void {
    $mod = cms_module($module);
    admin_page_start($mod['label'], [$mod['label']], $mod['label']);
    require_permission($mod['perm'] . '.view');

    $f = [
        'q'        => input_str($_GET, 'q', 80),
        'status'   => input_str($_GET, 'status', 12),
        'category' => input_str($_GET, 'category', 60),
        'type'     => input_str($_GET, 'type', 30),
        'when'     => input_str($_GET, 'when', 10),
        'ftype'    => input_str($_GET, 'ftype', 8),
        'from'     => input_str($_GET, 'from', 10),
        'to'       => input_str($_GET, 'to', 10),
        'page'     => (int) ($_GET['page'] ?? 1),
        'per_page' => 12,
    ];
    $res = cms_admin_list($module, $f);
    $rows = $res['rows']; $pg = $res['pagination'];

    $canCreate  = can($mod['perm'] . '.create');
    $canEdit    = can($mod['perm'] . '.edit');
    $canDelete  = can($mod['perm'] . '.delete');
    $canPublish = can($mod['perm'] . '.publish');
    $canImages  = $module === 'gallery' && can('gallery_images.view');

    echo admin_page_header([
        'title' => $mod['label'],
        'description' => $pg['total'] . ' record' . ($pg['total'] === 1 ? '' : 's') . ' (excluding deleted).',
        'primary_action' => $canCreate ? ['label' => 'Create ' . rtrim($mod['label'], 's'), 'href' => "/admin/$module/create.php"] : null,
    ]);

    /* toolbar: search + filters (server-side) */
    echo '<div class="adm-card cms-toolbar-card">';
    echo adm_search_bar(['action' => "/admin/$module/index.php", 'q' => $f['q'],
        'placeholder' => match ($module) {
            'circulars'   => 'Search title or circular number…',
            'downloads'   => 'Search title or description…',
            'achievements' => 'Search title, student or team…',
            default       => 'Search ' . strtolower($mod['label']) . '…',
        },
        'hidden' => array_filter(['status' => $f['status'], 'category' => $f['category'], 'type' => $f['type'],
            'when' => $f['when'], 'ftype' => $f['ftype'], 'from' => $f['from'], 'to' => $f['to']])]);

    $statusOptions = ['' => 'All statuses', 'draft' => 'Draft', 'published' => 'Published', 'archived' => 'Archived'];
    if ($mod['allow_scheduled'] ?? true) {
        $statusOptions = ['' => 'All statuses', 'draft' => 'Draft', 'published' => 'Published',
            'scheduled' => 'Scheduled', 'archived' => 'Archived'];
    }
    $filters = [
        ['name' => 'status', 'label' => 'Status', 'value' => $f['status'], 'options' => $statusOptions],
    ];
    if ($mod['has_category'] ?? true) {
        $filters[] = ['name' => 'category', 'label' => 'Category', 'value' => $f['category'],
            'options' => ['' => 'All categories'] + array_combine($mod['categories'], $mod['categories'])];
    }
    if (!empty($mod['type_field'])) {
        $typeOpts = $mod['type_field'] === 'notice_type' ? notice_types() : achievement_types();
        $filters[] = ['name' => 'type', 'label' => $module === 'notices' ? 'Type' : 'Achievement type',
            'value' => $f['type'], 'options' => ['' => 'All types'] + array_combine($typeOpts, $typeOpts)];
    }
    if ($module === 'notices') {
        $filters[] = ['name' => 'when', 'label' => 'Validity', 'value' => $f['when'],
            'options' => ['' => 'Active + expired', 'active' => 'Active only', 'expired' => 'Expired only']];
    }
    if ($module === 'events') {
        $filters[] = ['name' => 'when', 'label' => 'When', 'value' => $f['when'],
            'options' => ['' => 'All dates', 'upcoming' => 'Upcoming', 'past' => 'Past']];
    }
    if ($module === 'downloads') {
        $filters[] = ['name' => 'ftype', 'label' => 'File type', 'value' => $f['ftype'],
            'options' => ['' => 'All file types', 'pdf' => 'PDF', 'doc' => 'DOC', 'docx' => 'DOCX', 'xls' => 'XLS', 'xlsx' => 'XLSX']];
    }
    $filters[] = ['name' => 'date', 'label' => match ($module) {
        'events', 'gallery' => 'Event date',
        'circulars'         => 'Issued date',
        'achievements'      => 'Achievement date',
        default             => 'Published',
    }, 'type' => 'daterange', 'from' => $f['from'], 'to' => $f['to']];
    // daterange uses names date_from/date_to → map back
    echo '<form class="adm-filters" method="get" action="/admin/' . $module . '/index.php">';
    if ($f['q'] !== '') echo '<input type="hidden" name="q" value="' . e($f['q']) . '">';
    foreach ($filters as $fl) {
        if (($fl['type'] ?? 'select') === 'daterange') {
            echo '<div class="adm-field adm-filters__field"><label for="from">' . e($fl['label']) . '</label>'
               . '<span class="adm-filters__range">'
               . '<input class="adm-control" type="date" id="from" name="from" value="' . e($f['from']) . '">'
               . '<input class="adm-control" type="date" id="to" name="to" value="' . e($f['to']) . '" aria-label="' . e($fl['label']) . ' (end)">'
               . '</span></div>';
            continue;
        }
        echo '<div class="adm-field adm-filters__field"><label for="' . e($fl['name']) . '">' . e($fl['label']) . '</label>'
           . '<select class="adm-control" id="' . e($fl['name']) . '" name="' . e($fl['name']) . '" data-autosubmit>';
        foreach ($fl['options'] as $val => $label) {
            echo '<option value="' . e((string) $val) . '"' . ((string) $fl['value'] === (string) $val ? ' selected' : '') . '>' . e((string) $label) . '</option>';
        }
        echo '</select></div>';
    }
    echo '<noscript><button class="adm-btn" type="submit">Apply</button></noscript>';
    echo '</form></div>';

    /* table */
    echo '<div class="adm-card">';
    /* Step 4 fix: every list row shows its media — image thumbnail for
       image/attachment modules, doc icon for documents, dashed slot when
       the record has none. Presentation only; sources = module config. */
    $mediaCell = function (array $r) use ($mod): string {
        $url = '';
        if (!empty($mod['image_field'])) $url = (string) ($r[$mod['image_field']] ?? '');
        if ($url === '' && !empty($mod['attachment_field'])) $url = (string) ($r[$mod['attachment_field']] ?? '');
        if ($url !== '' && preg_match('/\.(jpe?g|png|webp)$/i', $url)) {
            return '<span class="adm-thumb"><img src="' . e_url($url) . '" alt="" loading="lazy"></span>';
        }
        if ($url !== '') {
            return '<span class="adm-thumb adm-thumb--doc" title="' . e(strtoupper((string) pathinfo($url, PATHINFO_EXTENSION))) . ' document"><svg aria-hidden="true"><use href="#i-doc"/></svg></span>';
        }
        return '<span class="adm-thumb adm-thumb--none" aria-hidden="true"></span>';
    };
    $columns = match ($module) {
        'news'      => [['label' => 'Media', 'class' => 'adm-col-media'], ['label' => 'Title'], ['label' => 'Category'], ['label' => 'Status'], ['label' => 'Author'], ['label' => 'Published'], ['label' => 'Updated'], ['label' => 'Actions']],
        'events'    => [['label' => 'Media', 'class' => 'adm-col-media'], ['label' => 'Event'], ['label' => 'Date'], ['label' => 'Location'], ['label' => 'Category'], ['label' => 'Status'], ['label' => 'Updated'], ['label' => 'Actions']],
        'notices'   => [['label' => 'Media', 'class' => 'adm-col-media'], ['label' => 'Notice'], ['label' => 'Type'], ['label' => 'Published'], ['label' => 'Expiry'], ['label' => 'Attachment'], ['label' => 'Status'], ['label' => 'Actions']],
        'circulars' => [['label' => 'Media', 'class' => 'adm-col-media'], ['label' => 'Circular Number'], ['label' => 'Title'], ['label' => 'Category'], ['label' => 'Issued Date'], ['label' => 'Attachment'], ['label' => 'Status'], ['label' => 'Actions']],
        'gallery'   => [['label' => 'Media', 'class' => 'adm-col-media'], ['label' => 'Album'], ['label' => 'Category'], ['label' => 'Event Date'], ['label' => 'Images'], ['label' => 'Status'], ['label' => 'Updated'], ['label' => 'Actions']],
        'downloads' => [['label' => 'Media', 'class' => 'adm-col-media'], ['label' => 'Title'], ['label' => 'Category'], ['label' => 'File Type'], ['label' => 'Size'], ['label' => 'Downloads'], ['label' => 'Status'], ['label' => 'Updated'], ['label' => 'Actions']],
        'achievements' => [['label' => 'Media', 'class' => 'adm-col-media'], ['label' => 'Achievement'], ['label' => 'Type'], ['label' => 'Date'], ['label' => 'Category'], ['label' => 'Status'], ['label' => 'Updated'], ['label' => 'Actions']],
    };
    $tbl = [];
    foreach ($rows as $r) {
        $id = (int) $r['id'];
        $titleCell = '<a class="adm-rowlink" href="/admin/' . $module . '/view.php?id=' . $id . '">' . e($r['title']) . '</a>'
                   . '<br><small>' . e($r['slug']) . '</small>';
        $statusCell = adm_status_badge((string) $r['status'])
            . ($r['status'] === 'scheduled' && $r['published_at'] ? '<br><small>goes live ' . e(cms_fmt_date($r['published_at'], 'd M Y, g:i a')) . '</small>' : '');
        $quickStatus = function (string $label, string $to, string $confirm) use ($module, $id, $mod): string {
            return '<button class="adm-btn adm-btn--ghost adm-btn--sm" type="button" data-confirm="' . e($confirm)
                . '" data-confirm-title="' . e($label) . ' ' . e($mod['one']) . '?" data-confirm-ok="' . e($label)
                . '" data-api="/api/' . $module . '/status.php" data-payload="id=' . $id
                . ';status=' . $to . '" data-reload>' . e($label) . '</button>';
        };
        $actions = '<div class="adm-actions">'
            . '<a class="adm-btn adm-btn--ghost adm-btn--sm" href="/admin/' . $module . '/view.php?id=' . $id . '">View</a>'
            . ($canEdit ? '<a class="adm-btn adm-btn--ghost adm-btn--sm" href="/admin/' . $module . '/edit.php?id=' . $id . '">Edit</a>' : '')
            . ($canImages ? '<a class="adm-btn adm-btn--ghost adm-btn--sm" href="/admin/gallery/images.php?id=' . $id . '">Manage Images</a>' : '')
            . ($canPublish && $r['status'] !== 'published' && $r['status'] !== 'archived'
                ? $quickStatus('Publish', 'published', 'Publish this ' . $mod['one'] . ' now? It becomes publicly visible immediately.') : '')
            . ($canPublish && $r['status'] !== 'archived'
                ? $quickStatus('Archive', 'archived', 'Archive this ' . $mod['one'] . '? It will be removed from public listings.') : '')
            . ($canDelete ? '<button class="adm-btn adm-btn--danger adm-btn--sm" type="button" data-confirm="Delete this ' . e($mod['one']) . '? It will no longer appear publicly. This can only be undone by an administrator with database access." data-confirm-title="Delete ' . e($mod['one']) . '?" data-confirm-danger data-confirm-ok="Delete" data-api="/api/' . $module . '/delete.php" data-payload="id=' . $id . '" data-redirect="/admin/' . $module . '/index.php">Delete</button>' : '')
            . '</div>';
        $att = fn(?string $path, ?string $name) => $path
            ? '<a class="adm-rowlink" href="' . e_url($path) . '" target="_blank" rel="noopener">' . e($name ?: 'Document') . '</a>'
            : '<span class="adm-muted">—</span>';
        $cells = match ($module) {
            'news' => [$mediaCell($r), $titleCell, e($r['category']), $statusCell, e($r['author_name'] ?? $r['created_by_name'] ?? '—'),
                       cms_date_short($r['published_at']), cms_date_short($r['updated_at']), $actions],
            'events' => [$mediaCell($r), $titleCell, e(cms_fmt_date($r['event_date'])) . ($r['start_time'] ? '<br><small>' . e(date('g:i a', strtotime((string) $r['start_time']))) . '</small>' : ''),
                         e($r['location'] ?: '—'), e($r['category']), $statusCell, cms_date_short($r['updated_at']), $actions],
            'notices' => [$mediaCell($r), $titleCell, e($r['notice_type']), cms_date_short($r['published_at']),
                          $r['expiry_date'] ? e(cms_fmt_date($r['expiry_date'])) . (strtotime((string) $r['expiry_date']) < strtotime('today') ? ' <span class="adm-badge adm-badge--failed">Expired</span>' : '') : '<span class="adm-muted">No expiry</span>',
                          $att($r['attachment'], $r['attachment_name']), $statusCell, $actions],
            'circulars' => [$mediaCell($r), e($r['circular_number'] ?: '—'), $titleCell, e($r['category']), e(cms_fmt_date($r['issued_date'])),
                            $att($r['attachment'], $r['attachment_name']), $statusCell, $actions],
            'gallery' => [$mediaCell($r), $titleCell, e((string) ($r['category'] ?: '—')), cms_date_short($r['event_date']),
                          '<span class="adm-badge adm-badge--neutral">' . (int) ($r['image_count'] ?? 0) . ' image' . ((int) ($r['image_count'] ?? 0) === 1 ? '' : 's') . '</span>',
                          $statusCell, cms_date_short($r['updated_at']), $actions],
            'downloads' => [$mediaCell($r), $titleCell, e((string) ($r['category'] ?: '—')),
                            ($r['file_type'] ? '<span class="adm-badge adm-badge--neutral">' . e(strtoupper((string) $r['file_type'])) . '</span>' : '<span class="adm-muted">—</span>'),
                            e($r['file_size'] ? cms_fmt_bytes((int) $r['file_size']) : '—'),
                            (int) $r['download_count'], $statusCell, cms_date_short($r['updated_at']), $actions],
            'achievements' => [$mediaCell($r), $titleCell, e((string) $r['achievement_type']), cms_date_short($r['achievement_date']),
                               e((string) ($r['category'] ?: '—')), $statusCell, cms_date_short($r['updated_at']), $actions],
        };
        $tbl[] = ['id' => $id, 'cells' => $cells];
    }
    echo adm_table([
        'columns' => $columns,
        'rows' => $tbl,
        'caption' => $mod['label'] . ' list',
        'empty' => $f['q'] !== '' || $f['status'] !== '' || $f['category'] !== '' || $f['type'] !== '' || $f['when'] !== '' || $f['ftype'] !== '' || $f['from'] !== '' || $f['to'] !== ''
            ? adm_empty_state('No search results', 'Nothing matches the current search or filters.', 'search',
                '<a class="adm-btn adm-btn--ghost adm-btn--sm" href="/admin/' . $module . '/index.php">Clear filters</a>')
            : adm_empty_state('No ' . strtolower($mod['label']) . ' yet', 'Create the first ' . $mod['one'] . ' to get started.', 'news',
                $canCreate ? '<a class="adm-btn adm-btn--sm" href="/admin/' . $module . '/create.php">Create ' . rtrim($mod['label'], 's') . '</a>' : ''),
    ]);
    echo adm_pager($pg['page'], $pg['total_pages']);
    echo '</div>';

    admin_page_end();
}

/* ------------------------------------------------------------------ *
 * CREATE / EDIT forms
 * ------------------------------------------------------------------ */
function cms_render_form(string $module, ?int $id): void {
    $mod = cms_module($module);
    $isEdit = $id !== null;
    $row = null;
    if ($isEdit) {
        $row = cms_get($module, $id);
        if (!$row) {
            admin_page_start('Not found', [$mod['label'], 'Not found']);
            echo adm_error_state('server', 'This ' . $mod['one'] . ' does not exist (or was deleted).',
                '<a class="adm-btn adm-btn--sm" href="/admin/' . $module . '/index.php">Back to ' . e($mod['label']) . '</a>');
            admin_page_end();
            return;
        }
    }
    admin_page_start($isEdit ? 'Edit ' . rtrim($mod['label'], 's') : 'Create ' . rtrim($mod['label'], 's'),
        [['label' => $mod['label'], 'href' => "/admin/$module/index.php"], $isEdit ? 'Edit' : 'Create']);
    require_permission($isEdit ? $mod['perm'] . '.edit' : $mod['perm'] . '.create');
    $canPublish = can($mod['perm'] . '.publish');

    $v = fn(string $k) => $row[$k] ?? '';
    $status = (string) ($row['status'] ?? 'draft');

    echo admin_page_header([
        'title' => ($isEdit ? 'Edit: ' . $row['title'] : 'Create ' . rtrim($mod['label'], 's')),
        'description' => $isEdit ? 'Changes take effect immediately once saved.' : 'New records start as drafts unless you publish them.',
    ]);

    echo '<form data-api="/api/' . $module . '/save.php" data-upload-module="' . $module . '" novalidate>';
    echo '<p class="adm-form-msg" data-form-msg hidden></p>';
    if ($isEdit) echo '<input type="hidden" name="id" value="' . (int) $id . '">';

    $statusOpts = ($mod['allow_scheduled'] ?? true)
        ? ['draft' => 'Draft', 'published' => 'Published', 'scheduled' => 'Scheduled', 'archived' => 'Archived']
        : ['draft' => 'Draft', 'published' => 'Published', 'archived' => 'Archived'];
    if (!$canPublish) {
        // roles without {mod}.publish keep the current status untouched
        $statusOpts = [$status => ucfirst($status)];
    }

    if ($module === 'news') {
        echo content_editor_fields([
            'title' => (string) $v('title'), 'slug' => (string) $v('slug'),
            'summary' => (string) $v('excerpt'), 'content' => (string) $v('content'),
            'status' => $status, 'publish_date' => cms_dt_local($row['published_at'] ?? null),
            'category' => (string) $v('category'),
            'seo_title' => (string) $v('seo_title'), 'seo_description' => (string) $v('seo_description'),
            'featured_image' => (string) $v('featured_image'),
        ], ['categories' => array_combine($mod['categories'], $mod['categories']), 'status_opts' => $statusOpts]);
        cms_image_hidden($module, $row);
    } elseif ($module === 'events') {
        echo '<div class="adm-editor"><div class="adm-editor__main">'
           . adm_field('title', 'Event title', 'text', (string) $v('title'), true)
           . cms_slug_field((string) $v('slug'))
           . adm_textarea_field('short_description', 'Short description', (string) $v('short_description'), false, 'One line for listing cards.', 2)
           . adm_textarea_field('content', 'Content', (string) $v('content'), false, 'Full event details. Basic formatting (bold, italic, links, lists) is allowed and sanitized.', 10)
           . adm_upload_field('featured_image', 'Featured image', '', 'image/jpeg,image/png,image/webp', (string) $v('featured_image'))
           . '</div><aside class="adm-editor__side" aria-label="Event settings">'
           . '<div class="adm-card adm-editor__panel"><h3>Schedule</h3>'
           . adm_field('event_date', 'Event date', 'date', (string) $v('event_date'), true)
           . adm_field('start_time', 'Start time', 'time', $row && $row['start_time'] ? substr((string) $row['start_time'], 0, 5) : '')
           . adm_field('end_time', 'End time', 'time', $row && $row['end_time'] ? substr((string) $row['end_time'], 0, 5) : '', false, 'Must be after the start time.')
           . adm_field('location', 'Location', 'text', (string) $v('location'), true, 'Venue name, or "Online".')
           . '</div>'
           . '<div class="adm-card adm-editor__panel"><h3>Publishing</h3>'
           . adm_select_field('status', 'Status', $statusOpts, $status, true)
           . adm_field('publish_date', 'Publish date', 'datetime-local', cms_dt_local($row['published_at'] ?? null), false, 'Required for scheduled; publishing without one releases immediately.')
           . adm_select_field('category', 'Category', ['' => 'Choose…'] + array_combine($mod['categories'], $mod['categories']), (string) $v('category'))
           . '<p class="adm-hint">Current status: ' . adm_status_badge($status) . '</p>'
           . '</div></aside></div>';
        cms_image_hidden($module, $row);
    } elseif ($module === 'notices') {
        echo '<div class="adm-editor"><div class="adm-editor__main">'
           . adm_field('title', 'Title', 'text', (string) $v('title'), true)
           . adm_textarea_field('content', 'Content', (string) $v('content'), true, 'The notice text. Basic formatting is allowed and sanitized.', 10)
           . adm_upload_field('attachment', 'Attachment', 'PDF, DOC, DOCX, JPG, JPEG or PNG — max 10 MB.',
                '.pdf,.doc,.docx,image/jpeg,image/png', (string) $v('attachment'), (string) $v('attachment_name'))
           . '</div><aside class="adm-editor__side" aria-label="Notice settings">'
           . '<div class="adm-card adm-editor__panel"><h3>Classification</h3>'
           . adm_select_field('notice_type', 'Notice type', array_combine(notice_types(), notice_types()), (string) ($v('notice_type') ?: 'General'), true, 'Important notices are pinned on the public board.')
           . '</div>'
           . '<div class="adm-card adm-editor__panel"><h3>Publishing</h3>'
           . adm_select_field('status', 'Status', $statusOpts, $status, true)
           . adm_field('publish_date', 'Publish date', 'datetime-local', cms_dt_local($row['published_at'] ?? null))
           . adm_field('expiry_date', 'Expiry date', 'date', (string) $v('expiry_date'), false, 'After this date the notice leaves the public board. Cannot be earlier than the publish date.')
           . '<p class="adm-hint">Current status: ' . adm_status_badge($status) . '</p>'
           . '</div></aside></div>';
        cms_attachment_hidden($row);
    } elseif ($module === 'circulars') {
        echo '<div class="adm-editor"><div class="adm-editor__main">'
           . adm_field('title', 'Circular title', 'text', (string) $v('title'), true)
           . adm_field('circular_number', 'Circular number', 'text', (string) $v('circular_number'), false, 'Optional — e.g. the school\'s official reference number.')
           . adm_field('description', 'Description', 'text', (string) $v('description'), false, 'One line shown in the public circular list.')
           . adm_textarea_field('content', 'Content', (string) $v('content'), false, 'Full circular text. Basic formatting is allowed and sanitized.', 10)
           . adm_upload_field('attachment', 'Attachment', 'PDF, DOC, DOCX, JPG, JPEG or PNG — max 10 MB.',
                '.pdf,.doc,.docx,image/jpeg,image/png', (string) $v('attachment'), (string) $v('attachment_name'))
           . '</div><aside class="adm-editor__side" aria-label="Circular settings">'
           . '<div class="adm-card adm-editor__panel"><h3>Issuing</h3>'
           . adm_field('issued_date', 'Issued date', 'date', (string) $v('issued_date'), true)
           . adm_select_field('category', 'Category', ['' => 'Choose…'] + array_combine($mod['categories'], $mod['categories']), (string) $v('category'))
           . '</div>'
           . '<div class="adm-card adm-editor__panel"><h3>Publishing</h3>'
           . adm_select_field('status', 'Status', $statusOpts, $status, true)
           . adm_field('publish_date', 'Publish date', 'datetime-local', cms_dt_local($row['published_at'] ?? null))
           . '<p class="adm-hint">Current status: ' . adm_status_badge($status) . '</p>'
           . '</div></aside></div>';
        cms_attachment_hidden($row);
    } elseif ($module === 'gallery') {
        echo '<div class="adm-editor"><div class="adm-editor__main">'
           . adm_field('title', 'Album title', 'text', (string) $v('title'), true)
           . cms_slug_field((string) $v('slug'))
           . adm_textarea_field('description', 'Description', (string) $v('description'), false, 'Shown on the album page and in the public grid.', 3)
           . adm_upload_field('cover_image', 'Cover image', 'JPG, PNG or WebP — max 5 MB. Shown in the public album grid.', 'image/jpeg,image/png,image/webp', (string) $v('cover_image'))
           . '</div><aside class="adm-editor__side" aria-label="Album settings">'
           . '<div class="adm-card adm-editor__panel"><h3>Classification</h3>'
           . adm_select_field('category', 'Category', ['' => 'Choose…'] + array_combine($mod['categories'], $mod['categories']), (string) $v('category'))
           . adm_field('event_date', 'Event date', 'date', (string) $v('event_date'), false, 'When the photographed event took place.')
           . '</div>'
           . '<div class="adm-card adm-editor__panel"><h3>Publishing</h3>'
           . adm_select_field('status', 'Status', $statusOpts, $status, true)
           . '<p class="adm-hint">Current status: ' . adm_status_badge($status) . '</p>'
           . ($isEdit ? '<p class="adm-hint">Album photos are managed on the <a href="/admin/gallery/images.php?id=' . (int) $id . '">Manage Images</a> page after saving.</p>' : '<p class="adm-hint">After saving you can upload and order the album\'s photos.</p>')
           . '</div></aside></div>';
        cms_image_hidden($module, $row);
    } elseif ($module === 'downloads') {
        echo '<div class="adm-editor"><div class="adm-editor__main">'
           . adm_field('title', 'Document title', 'text', (string) $v('title'), true)
           . cms_slug_field((string) $v('slug'))
           . adm_textarea_field('description', 'Description', (string) $v('description'), false, 'One or two lines shown in the public download list.', 3)
           . adm_upload_field('file_path', 'Document file', 'PDF, DOC, DOCX, XLS or XLSX — max 10 MB. The file type and size are detected automatically.',
                '.pdf,.doc,.docx,.xls,.xlsx,application/pdf,application/msword,application/vnd.openxmlformats-officedocument.wordprocessingml.document,application/vnd.ms-excel,application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
                (string) $v('file_path'), (string) $v('original_filename'))
           . '</div><aside class="adm-editor__side" aria-label="Document settings">'
           . '<div class="adm-card adm-editor__panel"><h3>Classification</h3>'
           . adm_select_field('category', 'Category', ['' => 'Choose…'] + array_combine($mod['categories'], $mod['categories']), (string) $v('category'))
           . '</div>'
           . '<div class="adm-card adm-editor__panel"><h3>Publishing</h3>'
           . adm_select_field('status', 'Status', $statusOpts, $status, true)
           . adm_field('publish_date', 'Publish date', 'datetime-local', cms_dt_local($row['published_at'] ?? null), false, 'Publishing without one releases the document immediately.')
           . '<p class="adm-hint">Current status: ' . adm_status_badge($status) . '</p>'
           . '</div></aside></div>';
        cms_attachment_hidden($row, 'file_path', 'original_filename');
    } elseif ($module === 'achievements') {
        echo '<div class="adm-editor"><div class="adm-editor__main">'
           . adm_field('title', 'Achievement title', 'text', (string) $v('title'), true)
           . cms_slug_field((string) $v('slug'))
           . adm_textarea_field('description', 'Short description', (string) $v('description'), false, 'One line for the public cards.', 2)
           . adm_textarea_field('content', 'Content', (string) $v('content'), false, 'Full story. Basic formatting (bold, italic, links, lists) is allowed and sanitized.', 10)
           . adm_upload_field('featured_image', 'Featured image', 'JPG, PNG or WebP — max 5 MB.', 'image/jpeg,image/png,image/webp', (string) $v('featured_image'))
           . '</div><aside class="adm-editor__side" aria-label="Achievement settings">'
           . '<div class="adm-card adm-editor__panel"><h3>Achievement</h3>'
           . adm_select_field('achievement_type', 'Achievement type', array_combine(achievement_types(), achievement_types()), (string) ($v('achievement_type') ?: 'Academic'), true)
           . adm_field('achievement_date', 'Achievement date', 'date', (string) $v('achievement_date'), true)
           . adm_select_field('category', 'Category', ['' => 'Choose…'] + array_combine($mod['categories'], $mod['categories']), (string) $v('category'))
           . '</div>'
           . '<div class="adm-card adm-editor__panel"><h3>Student details (optional)</h3>'
           . adm_field('student_name', 'Student name', 'text', (string) $v('student_name'), false, 'Only publish names the school has consent to share.')
           . adm_field('student_class', 'Class', 'text', (string) $v('student_class'), false, 'E.g. X, XII.')
           . adm_field('team_name', 'Team name', 'text', (string) $v('team_name'), false, 'For team achievements.')
           . '</div>'
           . '<div class="adm-card adm-editor__panel"><h3>Publishing</h3>'
           . adm_select_field('status', 'Status', $statusOpts, $status, true)
           . adm_field('publish_date', 'Publish date', 'datetime-local', cms_dt_local($row['published_at'] ?? null))
           . '<p class="adm-hint">Current status: ' . adm_status_badge($status) . '</p>'
           . '</div></aside></div>';
        cms_image_hidden($module, $row);
    } else {
        http_response_code(404);
        echo adm_error_state('server', 'Unknown content module.');
        admin_page_end();
        return;
    }

    /* actions: Cancel · Save Draft · Archive (edit) · Publish */
    echo '<div class="adm-actions cms-form-actions">';
    echo '<a class="adm-btn adm-btn--ghost" href="/admin/' . $module . '/index.php">Cancel</a>';
    echo '<button class="adm-btn adm-btn--ghost" type="submit" data-intent="draft">Save Draft</button>';
    if ($isEdit && $canPublish && $status !== 'archived') {
        echo '<button class="adm-btn adm-btn--ghost" type="submit" data-intent="archive">Archive</button>';
    }
    if ($canPublish) {
        echo '<button class="adm-btn" type="submit" data-intent="publish">' . ($status === 'scheduled' ? 'Save as Scheduled' : 'Publish') . '</button>';
    }
    echo '</div></form>';

    admin_page_end();
}

/** Slug field (shared markup with the content editor). */
function cms_slug_field(string $value): string {
    return '<div class="adm-field" data-field="slug"><label for="slug">Slug</label>'
        . '<span class="adm-slugrow"><span class="adm-slugrow__pre" aria-hidden="true">/…/</span>'
        . '<input class="adm-control" type="text" id="slug" name="slug" value="' . e($value) . '" data-slug data-slug-source="title" '
        . 'pattern="[a-z0-9]+(?:-[a-z0-9]+)*" title="Lowercase letters, numbers and hyphens only"></span>'
        . adm_field_tail('Auto-generated from the title; editable. Published items keep their slug unless you change it.');
}

/** Hidden inputs preserving an existing image/attachment unless replaced. */
function cms_image_hidden(string $module, ?array $row): void {
    $mod = cms_module($module);
    if (!$mod['image_field'] || !$row || empty($row[$mod['image_field']])) return;
    $url = (string) $row[$mod['image_field']];
    echo '<input type="hidden" name="' . e($mod['image_field']) . '" value="' . e($url) . '">';
    echo '<p class="adm-hint">Current image: <a href="' . e_url($url) . '" target="_blank" rel="noopener">' . e(basename($url)) . '</a> — selecting a new file above replaces it.</p>';
}
function cms_attachment_hidden(?array $row, string $field = 'attachment', string $nameField = 'attachment_name'): void {
    if (!$row || empty($row[$field])) return;
    echo '<input type="hidden" name="' . e($field) . '" value="' . e((string) $row[$field]) . '">';
    echo '<input type="hidden" name="' . e($nameField) . '" value="' . e((string) ($row[$nameField] ?? '')) . '">';
    echo '<p class="adm-hint">Current file: <a href="' . e_url((string) $row[$field]) . '" target="_blank" rel="noopener">'
       . e((string) ($row[$nameField] ?: basename((string) $row[$field]))) . '</a> — selecting a new file replaces it.</p>'
;
}

/* ------------------------------------------------------------------ *
 * VIEW page
 * ------------------------------------------------------------------ */
function cms_render_view(string $module): void {
    $mod = cms_module($module);
    $id = (int) ($_GET['id'] ?? 0);
    admin_page_start(rtrim($mod['label'], 's') . ' detail', [['label' => $mod['label'], 'href' => "/admin/$module/index.php"], 'View']);
    require_permission($mod['perm'] . '.view');

    $row = $id > 0 ? cms_get($module, $id) : null;
    if (!$row) {
        echo adm_error_state('server', 'This ' . $mod['one'] . ' does not exist (or was deleted).',
            '<a class="adm-btn adm-btn--sm" href="/admin/' . $module . '/index.php">Back to ' . e($mod['label']) . '</a>');
        admin_page_end();
        return;
    }
    $status = (string) $row['status'];
    $canEdit = can($mod['perm'] . '.edit');
    $canPublish = can($mod['perm'] . '.publish');
    $canDelete = can($mod['perm'] . '.delete');
    $public = in_array($status, ['published', 'scheduled'], true)
        && $row['published_at'] && $row['published_at'] <= now_mysql()
        && ($module !== 'notices' || empty($row['expiry_date']) || $row['expiry_date'] >= date('Y-m-d'));

    echo admin_page_header([
        'title' => (string) $row['title'],
        'description' => 'Slug: ' . $row['slug'] . ' · ' . ucfirst($status),
        'primary_action' => $canEdit ? ['label' => 'Edit', 'href' => "/admin/$module/edit.php?id=$id"] : null,
        'secondary_action' => $module === 'gallery' && can('gallery_images.view')
            ? ['label' => 'Manage Images', 'href' => "/admin/gallery/images.php?id=$id"]
            : ['label' => 'Back to list', 'href' => "/admin/$module/index.php"],
    ]);

    echo '<div class="adm-grid adm-grid--2">';
    /* left: content + media */
    echo '<div class="adm-card"><h2>Content</h2>';
    if ($mod['image_field'] && !empty($row[$mod['image_field']])) {
        echo '<p><img class="cms-view-img" src="' . e_url((string) $row[$mod['image_field']]) . '" alt="Featured image for ' . e((string) $row['title']) . '"></p>';
    }
    $body = (string) ($row['content'] ?? '');
    if ($module === 'downloads') {
        $fname = (string) ($row['original_filename'] ?: basename((string) $row['file_path']));
        echo '<p class="adm-hint">Stored file: <code>' . e($fname) . '</code>'
           . ($row['file_type'] ? ' · ' . e(strtoupper((string) $row['file_type'])) : '')
           . ($row['file_size'] ? ' · ' . e(cms_fmt_bytes((int) $row['file_size'])) : '') . '</p>';
        if ($public) {
            echo '<p class="adm-hint"><a class="adm-btn adm-btn--ghost adm-btn--sm" href="/download/' . e((string) $row['slug']) . '/" target="_blank" rel="noopener">Download via public link</a></p>';
        }
    } elseif ($body !== '') {
        echo '<div class="adm-prose">' . $body . '</div>';   // stored sanitized
    } else {
        echo adm_empty_state('No content body', 'This record has no written content yet.');
    }
    $attField = $mod['attachment_field'] ?? null;
    if ($attField && $attField !== 'file_path' && !empty($row[$attField])) {
        $attName = $mod['attachment_name_field'] ?? 'attachment_name';
        echo '<p class="adm-hint">Attachment: <a class="adm-btn adm-btn--ghost adm-btn--sm" href="' . e_url((string) $row[$attField])
           . '?name=' . urlencode((string) ($row[$attName] ?? '')) . '" target="_blank" rel="noopener">'
           . e((string) ($row[$attName] ?: 'Download')) . '</a></p>';
    }
    echo '</div>';

    /* right: metadata + workflow */
    echo '<div class="adm-card"><h2>Details</h2><dl class="adm-kv">';
    $kv = fn(string $k, string $vv) => print('<dt>' . e($k) . '</dt><dd>' . $vv . '</dd>');
    $kv('Status', adm_status_badge($status));
    if ($mod['has_category'] ?? true) $kv('Category', e((string) ($row['category'] ?: '—')));
    if ($module === 'notices') $kv('Type', e((string) $row['notice_type']));
    if ($module === 'achievements') $kv('Type', e((string) $row['achievement_type']));
    if ($module === 'gallery') {
        $kv('Event date', $row['event_date'] ? e(cms_fmt_date($row['event_date'])) : '<span class="adm-muted">—</span>');
        $cnt = db()->prepare('SELECT COUNT(*) FROM gallery_images WHERE album_id = ? AND deleted_at IS NULL');
        $cnt->execute([(int) $row['id']]);
        $pub = db()->prepare("SELECT COUNT(*) FROM gallery_images WHERE album_id = ? AND deleted_at IS NULL AND status = 'published'");
        $pub->execute([(int) $row['id']]);
        $kv('Images', (string) ((int) $pub->fetchColumn()) . ' published / ' . (string) ((int) $cnt->fetchColumn()) . ' total'
            . (can('gallery_images.view') ? ' · <a href="/admin/gallery/images.php?id=' . (int) $row['id'] . '">Manage</a>' : ''));
    }
    if ($module === 'downloads') {
        $kv('File type', e(strtoupper((string) ($row['file_type'] ?: '—'))));
        $kv('File size', e($row['file_size'] ? cms_fmt_bytes((int) $row['file_size']) : '—'));
        $kv('Downloads', (string) (int) $row['download_count']);
    }
    if ($module === 'achievements') {
        $kv('Achievement date', e(cms_fmt_date($row['achievement_date'])));
        $who = trim(($row['student_name'] ?: '') . ($row['student_class'] ? ' (Class ' . $row['student_class'] . ')' : ''));
        $kv('Student', $who !== '' ? e($who) : '<span class="adm-muted">Not published</span>');
        $kv('Team', $row['team_name'] ? e((string) $row['team_name']) : '<span class="adm-muted">—</span>');
    }
    if ($module === 'events') {
        $kv('Event date', e(cms_fmt_date($row['event_date'])));
        $kv('Time', e(trim(($row['start_time'] ? date('g:i a', strtotime((string) $row['start_time'])) : '') . ($row['end_time'] ? ' – ' . date('g:i a', strtotime((string) $row['end_time'])) : '')) ) ?: '—');
        $kv('Location', e((string) ($row['location'] ?: '—')));
    }
    if ($module === 'circulars') {
        $kv('Circular number', e((string) ($row['circular_number'] ?: '—')));
        $kv('Issued date', e(cms_fmt_date($row['issued_date'])));
    }
    if ($module === 'notices') $kv('Expiry', $row['expiry_date'] ? e(cms_fmt_date($row['expiry_date'])) : 'No expiry');
    $kv('Published at', $row['published_at'] ? e(cms_fmt_date($row['published_at'], 'd M Y, g:i a')) : '—');
    if ($module === 'news') $kv('Author', e((string) ($row['author_name'] ?? $row['created_by_name'] ?? '—')));
    $kv('Created', e(cms_fmt_date($row['created_at'], 'd M Y, g:i a')) . ' by ' . e((string) ($row['created_by_name'] ?? 'system')));
    $kv('Updated', e(cms_fmt_date($row['updated_at'], 'd M Y, g:i a')));
    if ($public && $module === 'downloads') $kv('Public link', '<a href="/download/' . e((string) $row['slug']) . '/" target="_blank" rel="noopener">/download/' . e((string) $row['slug']) . '/ ↗</a>');
    elseif ($public) $kv('Public page', '<a href="/' . $module . '/' . e((string) $row['slug']) . '/" target="_blank" rel="noopener">/' . e($module) . '/' . e((string) $row['slug']) . '/ ↗</a>');
    elseif ($status === 'scheduled') $kv('Public page', 'Goes live ' . e(cms_fmt_date($row['published_at'], 'd M Y, g:i a')));
    else $kv('Public page', '<span class="adm-muted">Not publicly visible (' . e($status) . ')</span>');
    echo '</dl>';

    if ($canPublish || $canDelete) {
        echo '<h2 class="cms-view-h2">Workflow</h2><div class="adm-actions">';
        $btn = function (string $label, string $to, string $confirm, bool $danger = false) use ($module, $id) {
            echo '<button class="adm-btn ' . ($danger ? 'adm-btn--danger' : 'adm-btn--ghost') . '" type="button"'
               . ' data-confirm="' . e($confirm) . '" data-confirm-title="' . e($label) . '"' . ($danger ? ' data-confirm-danger data-confirm-ok="' . e($label) . '"' : '')
               . ' data-api="/api/' . $module . '/status.php" data-payload="id=' . $id . ';status=' . $to . '" data-reload>' . e($label) . '</button>';
        };
        if ($canPublish) {
            if (!in_array($status, ['published', 'scheduled'], true)) $btn('Publish', 'published', 'Publish this ' . $mod['one'] . ' now? It becomes publicly visible immediately.');
            if ($status === 'published') $btn('Unpublish', 'draft', 'Move this ' . $mod['one'] . ' back to draft? It will disappear from the public site.');
            if ($status !== 'archived') $btn('Archive', 'archived', 'Archive this ' . $mod['one'] . '? It will be removed from public listings.');
            if ($status === 'archived') $btn('Restore to draft', 'draft', 'Restore this ' . $mod['one'] . ' to draft?');
        }
        if ($canDelete) {
            echo '<button class="adm-btn adm-btn--danger" type="button" data-confirm="Delete this ' . e($mod['one']) . '? It will no longer appear publicly." data-confirm-title="Delete" data-confirm-danger data-confirm-ok="Delete" data-api="/api/' . $module . '/delete.php" data-payload="id=' . $id . '" data-redirect="/admin/' . $module . '/index.php">Delete</button>';
        }
        echo '</div>';
    }
    echo '</div></div>';

    admin_page_end();
}
