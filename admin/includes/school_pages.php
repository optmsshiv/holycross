<?php
/**
 * Step 10 — school-info module renderers (list + form), shared by
 *   /admin/school/faculty/  /admin/school/policies/  /admin/school/links/
 * Step 10b — also serves the four content modules:
 *   /admin/academics/  /admin/infrastructure/  /admin/admissions/  /admin/cbse/
 * Lean sibling of cms_pages.php: no slugs, scheduling or pretty URLs —
 * these rows hydrate existing public pages via /api/public/page-data.php.
 * {perm}.view gates the pages; {perm}.manage gates create/edit/delete.
 */
declare(strict_types=1);
require_once __DIR__ . '/../../includes/school.php';

function school_list_page(string $module): void {
    $mod = school_module($module);
    if (!$mod) redirect('/admin/dashboard');
    admin_page_start($mod['label'], [$mod['label']], $mod['list']);
    require_permission($mod['perm_view']);
    $canManage = can($mod['perm_manage']);

    $status = input_str($_GET, 'status', 12);
    if (!in_array($status, ['draft', 'published'], true)) $status = '';
    $q    = input_str($_GET, 'q', 80);
    $page = max(1, (int) ($_GET['page'] ?? 1));
    $perPage = 20;

    /* typed modules (admissions: type · cbse: section) get a second filter */
    $typeField = $mod['type_field'] ?? null;
    $typeOpts  = $typeField ? ($mod['fields'][$typeField][4]['options'] ?? []) : [];
    $typeVal   = $typeField ? input_str($_GET, 'type', 20) : '';
    if ($typeField && !in_array($typeVal, $typeOpts, true)) $typeVal = '';

    $where = ['deleted_at IS NULL']; $args = [];
    if ($status !== '') { $where[] = 'status = ?'; $args[] = $status; }
    if ($typeVal !== '') { $where[] = "$typeField = ?"; $args[] = $typeVal; }
    if ($q !== '') {
        $like = '%' . $q . '%';
        $cols = $mod['search'];
        $where[] = '(' . implode(' OR ', array_map(fn($c) => "$c LIKE ?", $cols)) . ')';
        foreach ($cols as $ignored) $args[] = $like;
    }
    $whereSql = 'WHERE ' . implode(' AND ', $where);

    $st = db()->prepare('SELECT COUNT(*) FROM ' . $mod['table'] . " $whereSql");
    $st->execute($args);
    $total = (int) $st->fetchColumn();
    $pages = max(1, (int) ceil($total / $perPage));
    $page  = min($page, $pages);
    $st = db()->prepare('SELECT * FROM ' . $mod['table'] . " $whereSql
                         ORDER BY sort_order, id DESC LIMIT $perPage OFFSET " . (($page - 1) * $perPage));
    $st->execute($args);
    $rows = $st->fetchAll();

    echo adm_page_header([
        'title' => $mod['label'],
        'description' => match ($module) {
            'faculty'     => 'Published members replace the placeholder directory on the public Faculty page (profiles included).',
            'policies'    => 'Published policies appear in the “Policy Documents” section of the public Policies page.',
            'links'       => 'Published links replace the “Important Links” list in the site-wide footer.',
            'departments' => 'Published departments replace the placeholder grid on /academics/departments. Each entry maps to one of the eight department pages.',
            'facilities'  => 'Published facilities replace the placeholder cards on the public Infrastructure page.',
            'admissions'  => 'Published entries replace the matching placeholder blocks on the public Admissions pages (steps, classes, documents, dates, fees, FAQs). Blocks with no published entries keep their placeholders.',
            'cbse'        => 'Published rows replace the matching table on the public Mandatory Disclosure page. Values are published exactly as supplied — never estimated.',
            default       => '',
        },
        'primary_action' => $canManage ? ['label' => 'Add ' . $mod['one'], 'href' => $mod['form']] : null,
    ]);

    echo '<form method="get" action="' . e_url($mod['list']) . '" class="adm-toolbar">';
    if ($typeField) {
        echo '<div class="adm-field"><label for="type">' . ucfirst($typeField) . '</label><select class="adm-control" id="type" name="type">'
           . '<option value="">All ' . e($typeField) . 's</option>';
        foreach ($typeOpts as $o) {
            echo '<option value="' . e($o) . '"' . ($typeVal === $o ? ' selected' : '') . '>' . e(ucfirst($o)) . '</option>';
        }
        echo '</select></div>';
    }
    echo '<div class="adm-field"><label for="status">Status</label><select class="adm-control" id="status" name="status">'
       . '<option value="">All statuses</option>'
       . '<option value="draft"' . ($status === 'draft' ? ' selected' : '') . '>Draft</option>'
       . '<option value="published"' . ($status === 'published' ? ' selected' : '') . '>Published</option>'
       . '</select></div>';
    echo '<div class="adm-field"><label for="q">Search</label>'
       . '<input class="adm-control" type="search" id="q" name="q" value="' . e($q) . '" placeholder="Search…"></div>';
    echo '<button class="adm-btn" type="submit">Filter</button></form>';

    echo '<div class="adm-card"><p class="adm-hint">' . $total . ' ' . e($total === 1 ? $mod['one'] : $mod['one'] . 's')
       . '. Order on the public site follows “Sort order” (lower first).</p>';
    echo '<div class="adm-table-wrap"><table class="adm-table"><thead><tr>';
    $head = match ($module) {
        'faculty'     => ['Photo', 'Name', 'Designation', 'Department', 'Sort', 'Status', ''],
        'policies'    => ['Title', 'Category', 'Document', 'Sort', 'Status', ''],
        'departments' => ['Name', 'Page', 'Head / Coordinator', 'Sort', 'Status', ''],
        'facilities'  => ['Photo', 'Title', 'Category', 'Sort', 'Status', ''],
        'admissions'  => ['Type', 'Title', 'Details', 'Sort', 'Status', ''],
        'cbse'        => ['Section', 'Item', 'Information', 'Sort', 'Status', ''],
        default       => ['Title', 'URL', 'Sort', 'Status', ''],
    };
    foreach ($head as $h) echo '<th scope="col">' . ($h === '' ? '<span class="sr-only">Actions</span>' : e($h)) . '</th>';
    echo '</tr></thead><tbody>';
    $colspan = count($head);
    if (!$rows) {
        echo '<tr><td colspan="' . $colspan . '"><div class="adm-empty">Nothing here yet — add the first '
           . e($mod['one']) . ' to see it on the public site.</div></td></tr>';
    }
    foreach ($rows as $r) {
        $editUrl = $mod['form'] . '?id=' . (int) $r['id'];
        $badge = adm_status_badge((string) $r['status']);
        $actions = ($canManage ? '<a class="adm-btn adm-btn--ghost adm-btn--sm" href="' . e_url($editUrl) . '">Edit</a> '
                    . '<button class="adm-btn adm-btn--danger adm-btn--sm" type="button"'
                    . ' data-confirm="Delete this ' . e($mod['one']) . '? It will disappear from the public site. This can only be undone by an administrator with database access."'
                    . ' data-confirm-title="Delete?" data-confirm-danger data-confirm-ok="Delete"'
                    . ' data-api="/api/school/delete.php" data-payload="module=' . e($module) . ';id=' . (int) $r['id'] . '"'
                    . ' data-reload>Delete</button>'
                  : '<a class="adm-btn adm-btn--ghost adm-btn--sm" href="' . e_url($editUrl) . '">View</a>');
        echo '<tr>';
        if ($module === 'faculty') {
            $img = $r['photo'] !== ''
                ? '<img src="' . e_url((string) $r['photo']) . '" alt="" width="40" height="40" style="border-radius:8px;object-fit:cover">'
                : '<span class="adm-muted">—</span>';
            echo '<td>' . $img . '</td><td><strong>' . e($r['name']) . '</strong></td><td>' . e($r['designation'])
               . '</td><td>' . e($r['department']) . '</td><td>' . (int) $r['sort_order'] . '</td><td>' . $badge . '</td><td>' . $actions . '</td>';
        } elseif ($module === 'policies') {
            $doc = $r['file_path'] !== ''
                ? '<a href="' . e_url((string) $r['file_path']) . '" target="_blank" rel="noopener">' . e($r['original_filename'] ?: basename((string) $r['file_path'])) . '</a>'
                : ($r['body'] !== '' && $r['body'] !== null ? '<span class="adm-muted">text only</span>' : '<span class="adm-muted">—</span>');
            echo '<td><strong>' . e($r['title']) . '</strong></td><td>' . e($r['category']) . '</td><td>' . $doc
               . '</td><td>' . (int) $r['sort_order'] . '</td><td>' . $badge . '</td><td>' . $actions . '</td>';
        } elseif ($module === 'departments') {
            echo '<td><strong>' . e($r['name']) . '</strong></td><td class="adm-muted">/academics/departments/' . e($r['slug'])
               . '</td><td>' . e($r['head'] !== '' ? $r['head'] : '—') . '</td><td>' . (int) $r['sort_order']
               . '</td><td>' . $badge . '</td><td>' . $actions . '</td>';
        } elseif ($module === 'facilities') {
            $img = $r['photo'] !== ''
                ? '<img src="' . e_url((string) $r['photo']) . '" alt="" width="40" height="27" style="border-radius:8px;object-fit:cover">'
                : '<span class="adm-muted">—</span>';
            echo '<td>' . $img . '</td><td><strong>' . e($r['title']) . '</strong></td><td>' . e($r['category'])
               . '</td><td>' . (int) $r['sort_order'] . '</td><td>' . $badge . '</td><td>' . $actions . '</td>';
        } elseif ($module === 'admissions') {
            $excerpt = mb_strimwidth((string) ($r['body'] ?? ''), 0, 90, '…');
            echo '<td><span class="adm-badge adm-badge--role">' . e((string) $r['type']) . '</span></td><td><strong>' . e($r['title'])
               . '</strong></td><td class="adm-muted">' . e($excerpt) . '</td><td>' . (int) $r['sort_order']
               . '</td><td>' . $badge . '</td><td>' . $actions . '</td>';
        } elseif ($module === 'cbse') {
            $val = $r['file_path'] !== ''
                ? '<a href="' . e_url((string) $r['file_path']) . '" target="_blank" rel="noopener">' . e($r['original_filename'] ?: basename((string) $r['file_path'])) . '</a>'
                : e(mb_strimwidth((string) ($r['value'] ?? ''), 0, 90, '…'));
            echo '<td><span class="adm-badge adm-badge--role">' . e((string) $r['section']) . '</span></td><td><strong>' . e($r['label'])
               . '</strong></td><td class="adm-muted">' . $val . '</td><td>' . (int) $r['sort_order']
               . '</td><td>' . $badge . '</td><td>' . $actions . '</td>';
        } else {
            echo '<td><strong>' . e($r['title']) . '</strong></td><td class="adm-muted">' . e($r['url'])
               . '</td><td>' . (int) $r['sort_order'] . '</td><td>' . $badge . '</td><td>' . $actions . '</td>';
        }
        echo '</tr>';
    }
    echo '</tbody></table></div>';
    echo adm_pager($page, $pages, $mod['list'] . '?status=' . rawurlencode($status) . '&q=' . rawurlencode($q)
                   . ($typeVal !== '' ? '&type=' . rawurlencode($typeVal) : ''));
    echo '</div>';
    admin_page_end();
}

function school_form_page(string $module): void {
    $mod = school_module($module);
    if (!$mod) redirect('/admin/dashboard');
    $id = input_str($_GET, 'id');
    $isEdit = $id !== '';
    if ($isEdit && !v_int_id($id)) redirect($mod['list']);
    $title = ($isEdit ? 'Edit ' : 'Add ') . $mod['one'];
    admin_page_start(ucfirst($title), [['label' => $mod['label'], 'href' => $mod['list']], $isEdit ? 'Edit' : 'Add'], $mod['list']);
    require_permission($mod['perm_manage']);

    $row = null;
    if ($isEdit) {
        $st = db()->prepare('SELECT * FROM ' . $mod['table'] . ' WHERE id = ? AND deleted_at IS NULL');
        $st->execute([(int) $id]);
        $row = $st->fetch();
        if (!$row) redirect($mod['list']);
    }
    $v = fn(string $k) => (string) ($row[$k] ?? '');

    echo adm_page_header(['title' => ucfirst($title), 'description' => $mod['label'] . ' — ' . $mod['one']]);
    echo '<div class="adm-card">';
    $typeAttrs = '';
    if (!empty($mod['type_labels']) && !empty($mod['type_field'])) {
        $typeAttrs = ' data-type-field="' . e($mod['type_field']) . '"'
                   . " data-type-labels='" . e(json_encode($mod['type_labels'], JSON_UNESCAPED_UNICODE)) . "'";
    }
    echo '<form class="adm-form" data-api="/api/school/save.php" data-upload-module="school" data-redirect="' . e_url($mod['list']) . '"' . $typeAttrs . '>';
    echo '<input type="hidden" name="module" value="' . e($module) . '">';
    if ($isEdit) echo '<input type="hidden" name="id" value="' . (int) $id . '">';

    foreach ($mod['fields'] as $name => $def) {
        [$label, $type, $required, $hint, $extra] = $def;
        $value = $v($name);
        if (str_starts_with($type, 'upload')) {
            $kind = $type === 'upload:image' ? 'image' : 'document';
            $accept = $kind === 'image' ? 'image/jpeg,image/png,image/webp' : '.pdf,.doc,.docx,application/pdf';
            $curName = !empty($extra['name_field']) ? (string) ($row[$extra['name_field']] ?? '') : '';
            if ($isEdit && $value !== '') {
                echo '<input type="hidden" name="' . e($name) . '" value="' . e_url($value) . '">';
                if (!empty($extra['name_field'])) echo '<input type="hidden" name="' . e($name) . '_name" value="' . e($curName) . '">';
            }
            echo adm_upload_field($name, $label, $hint, $accept, $value, $curName);
            continue;
        }
        if ($type === 'textarea') {
            echo adm_textarea_field($name, $label, $value, $required, $hint, (int) ($extra['rows'] ?? 4));
        } elseif ($type === 'select') {
            $opts = array_combine($extra['options'], $extra['options']);
            echo adm_select_field($name, $label, $opts, $value, $required, $hint);
        } else {
            echo adm_field($name, $label, $type === 'url' ? 'url' : $type, $value, $required, $hint);
        }
    }

    echo adm_select_field('status', 'Visibility', ['draft' => 'Draft (hidden publicly)', 'published' => 'Published (live on the public site)'],
                          $isEdit ? $v('status') : 'draft', true);
    echo adm_field('sort_order', 'Sort order', 'number', $isEdit ? $v('sort_order') : '0', false,
                   'Lower numbers appear first on the public site.');
    echo '<p class="adm-form-msg" data-form-msg hidden></p>';
    echo '<div class="adm-form__actions"><button class="adm-btn" type="submit">' . ($isEdit ? 'Save changes' : 'Create') . '</button> '
       . '<a class="adm-btn adm-btn--ghost" href="' . e_url($mod['list']) . '">Cancel</a></div>';
    echo '</form></div>';
    admin_page_end();
}
