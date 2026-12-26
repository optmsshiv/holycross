<?php
/**
 * Step 9 — enquiry inbox renderers (list + detail), shared by
 *   /admin/enquiries/admission  and  /admin/enquiries/contact.
 * Read-only for {perm}.view; status/notes/delete need {perm}.manage.
 * List: status + unread + text filters, paginated 20/page, prepared SQL.
 */
declare(strict_types=1);
require_once __DIR__ . '/../../includes/enquiries.php';
require_once __DIR__ . '/../../includes/cms.php';

function enq_badge(string $status): string {
    $labels = enq_status_labels();
    return '<span class="adm-badge adm-badge--' . e($status) . '">' . e($labels[$status] ?? $status) . '</span>';
}

/** Inbox list for one module. */
function enquiries_list_page(string $type): void {
    $mod = enq_module($type);
    if (!$mod) redirect('/admin/dashboard');
    admin_page_start($mod['label'], [$mod['label']], $mod['list']);
    require_permission($mod['perm'] . '.view');
    $canManage = can($mod['perm'] . '.manage');

    $status = input_str($_GET, 'status', 12);
    if (!in_array($status, enq_statuses(), true)) $status = '';
    $unread = input_str($_GET, 'unread', 1) === '1';
    $q      = input_str($_GET, 'q', 80);
    $page   = max(1, (int) ($_GET['page'] ?? 1));
    $perPage = 20;

    $where = ['deleted_at IS NULL']; $args = [];
    if ($status !== '') { $where[] = 'status = ?';  $args[] = $status; }
    if ($unread)        { $where[] = 'is_read = 0'; }
    if ($q !== '') {
        $like = '%' . $q . '%';
        if ($type === 'admission') {
            $where[] = '(student_name LIKE ? OR parent_name LIKE ? OR parent_email LIKE ? OR parent_phone LIKE ? OR applying_for LIKE ?)';
            $args = array_merge($args, [$like, $like, $like, $like, $like]);
        } else {
            $where[] = '(name LIKE ? OR email LIKE ? OR phone LIKE ? OR subject LIKE ? OR message LIKE ?)';
            $args = array_merge($args, [$like, $like, $like, $like, $like]);
        }
    }
    $whereSql = 'WHERE ' . implode(' AND ', $where);

    $st = db()->prepare('SELECT COUNT(*) FROM ' . $mod['table'] . " $whereSql");
    $st->execute($args);
    $total = (int) $st->fetchColumn();
    $pages = max(1, (int) ceil($total / $perPage));
    $page  = min($page, $pages);

    $st = db()->prepare('SELECT * FROM ' . $mod['table'] . " $whereSql
                         ORDER BY id DESC LIMIT $perPage OFFSET " . (($page - 1) * $perPage));
    $st->execute($args);
    $rows = $st->fetchAll();

    /* ---- filters toolbar ---- */
    echo '<form method="get" action="' . e_url($mod['list']) . '" class="adm-toolbar">';
    echo '<div class="adm-field"><label for="status">Status</label><select class="adm-control" id="status" name="status">'
       . '<option value="">All statuses</option>';
    foreach (enq_status_labels() as $val => $lbl) {
        echo '<option value="' . e($val) . '"' . ($status === $val ? ' selected' : '') . '>' . e($lbl) . '</option>';
    }
    echo '</select></div>';
    echo '<div class="adm-field"><label for="q">Search</label>'
       . '<input class="adm-control" type="search" id="q" name="q" value="' . e($q) . '" placeholder="Name, e-mail, phone…"></div>';
    echo '<div class="adm-field adm-field--check"><label for="unread">'
       . '<input type="checkbox" id="unread" name="unread" value="1"' . ($unread ? ' checked' : '') . '> Unread only</label></div>';
    echo '<button class="adm-btn" type="submit">Filter</button></form>';

    echo '<div class="adm-card">';
    echo '<p class="adm-hint">' . $total . ' ' . e($total === 1 ? $mod['one'] : $mod['one'] . 's')
       . ' submitted through the public website. Opening an entry marks it as read.</p>';
    echo '<div class="adm-table-wrap"><table class="adm-table"><thead><tr>'
       . '<th scope="col">Received</th><th scope="col">From</th><th scope="col">'
       . ($type === 'admission' ? 'Applying for' : 'Subject') . '</th>'
       . '<th scope="col">Status</th><th scope="col"><span class="sr-only">Actions</span></th>'
       . '</tr></thead><tbody>';
    if (!$rows) {
        echo '<tr><td colspan="5"><div class="adm-empty">No ' . e($mod['one']) . 's match these filters yet. '
           . 'Submissions from the public website appear here.</div></td></tr>';
    }
    foreach ($rows as $r) {
        $viewUrl = '/admin/enquiries/view?type=' . $type . '&id=' . (int) $r['id'];
        /* strip_tags: older rows may contain markup; names are always shown as plain text */
        $from = $type === 'admission'
            ? [e(strip_tags((string) $r['parent_name'])) . ' <span class="adm-muted">(for ' . e(strip_tags((string) $r['student_name'])) . ')</span>', $r['parent_email'], $r['parent_phone']]
            : [e($r['name']), $r['email'], $r['phone'] ?: ''];
        $detail = $type === 'admission'
            ? e($r['applying_for']) . ($r['student_dob'] ? ' <span class="adm-muted">· DOB ' . e((string) $r['student_dob']) . '</span>' : '')
            : e($r['subject']);
        $unreadDot = ((int) $r['is_read'] === 0)
            ? ' <span class="adm-dot adm-dot--new" title="Unread" aria-label="Unread"></span>' : '';
        echo '<tr' . ((int) $r['is_read'] === 0 ? ' class="is-unread"' : '') . '>'
           . '<td>' . e(cms_fmt_date((string) $r['created_at'], 'd M Y · h:i:s A')) . $unreadDot . '</td>'
           . '<td><strong>' . $from[0] . '</strong><br><span class="adm-muted">' . e((string) $from[1])
           . ($from[2] !== '' && $from[2] !== null ? ' · ' . e((string) $from[2]) : '') . '</span></td>'
           . '<td>' . $detail . '</td>'
           . '<td>' . enq_badge((string) $r['status']) . '</td>'
           . '<td><a class="adm-btn adm-btn--ghost adm-btn--sm" href="' . e_url($viewUrl) . '">View</a></td>'
           . '</tr>';
    }
    echo '</tbody></table></div>';
    $base = $mod['list'] . '?status=' . rawurlencode($status) . '&unread=' . ($unread ? '1' : '') . '&q=' . rawurlencode($q);
    echo adm_pager($page, $pages, $base);
    echo '</div>';
    admin_page_end();
}

/** Detail view for one enquiry (marks it read). */
function enquiries_view_page(): void {
    $type = input_str($_GET, 'type', 12);
    $mod  = enq_module($type);
    if (!$mod) redirect('/admin/dashboard');
    $id = input_str($_GET, 'id');
    if (!v_int_id($id)) redirect($mod['list']);
    admin_page_start($mod['label'] . ' #' . (int) $id,
        [['label' => $mod['label'], 'href' => $mod['list']], 'View'], $mod['list']);
    require_permission($mod['perm'] . '.view');
    $canManage = can($mod['perm'] . '.manage');

    $st = db()->prepare('SELECT * FROM ' . $mod['table'] . ' WHERE id = ? AND deleted_at IS NULL');
    $st->execute([(int) $id]);
    $r = $st->fetch();
    if (!$r) {
        echo '<div class="adm-card"><div class="adm-empty">This ' . e($mod['one']) . ' no longer exists.</div>'
           . '<p><a class="adm-btn" href="' . e_url($mod['list']) . '">Back to ' . e($mod['label']) . '</a></p></div>';
        admin_page_end();
        return;
    }

    /* opening marks it read */
    if ((int) $r['is_read'] === 0) {
        db()->prepare('UPDATE ' . $mod['table'] . ' SET is_read = 1 WHERE id = ?')->execute([(int) $id]);
        $r['is_read'] = 1;
    }

    $fields = $type === 'admission'
        ? ['Student name' => $r['student_name'], 'Date of birth' => $r['student_dob'] ?: '—',
           'Applying for' => $r['applying_for'], 'Current school' => $r['current_school'] ?: '—',
           'Parent / guardian' => $r['parent_name'], 'E-mail' => $r['parent_email'],
           'Phone' => $r['parent_phone'], 'Preferred contact' => $r['contact_method'] ?: '—',
           'Heard about us via' => $r['source'] ?: '—']
        : ['Name' => $r['name'], 'E-mail' => $r['email'], 'Phone' => $r['phone'] ?: '—',
           'Subject' => $r['subject']];

    echo '<div class="adm-grid adm-grid--2">';
    echo '<div class="adm-card"><h2 class="adm-card__title">Submission</h2><dl class="adm-deflist">';
    foreach ($fields as $label => $value) {
        echo '<dt>' . e($label) . '</dt><dd>' . e((string) $value) . '</dd>';
    }
    echo '<dt>Received</dt><dd>' . e(cms_fmt_date((string) $r['created_at'], 'd M Y · h:i:s A')) . '</dd>';
    echo '<dt>Status</dt><dd>' . enq_badge((string) $r['status']) . '</dd>';
    if ($canManage && !empty($r['ip_address'])) {
        echo '<dt>Submitted from IP</dt><dd>' . e((string) $r['ip_address']) . '</dd>';
    }
    echo '</dl>';
    echo '<h3 class="adm-card__subtitle">Message</h3>';
    echo '<p class="adm-prose">' . nl2br(e((string) ($r['message'] ?: '—'))) . '</p>';
    echo '<p class="adm-hint">Consent to be contacted: ' . ((int) $r['consent'] === 1 ? 'given' : 'NOT given') . '.</p>';
    echo '</div>';

    echo '<div class="adm-card"><h2 class="adm-card__title">Handling</h2>';
    if ($canManage) {
        echo '<form data-api="/api/enquiries/update.php" class="adm-form">'
           . '<input type="hidden" name="type" value="' . e($type) . '">'
           . '<input type="hidden" name="id" value="' . (int) $id . '">'
           . '<div class="adm-field" data-field="status"><label for="status">Status</label>'
           . '<select class="adm-control" id="status" name="status">';
        foreach (enq_status_labels() as $val => $lbl) {
            echo '<option value="' . e($val) . '"' . ($r['status'] === $val ? ' selected' : '') . '>' . e($lbl) . '</option>';
        }
        echo '</select></div>'
           . '<div class="adm-field" data-field="admin_notes"><label for="admin_notes">Internal notes (not public)</label>'
           . '<textarea class="adm-control" id="admin_notes" name="admin_notes" rows="6" maxlength="4000">'
           . e((string) ($r['admin_notes'] ?? '')) . '</textarea></div>'
           . '<p class="adm-form-msg" data-form-msg hidden></p>'
           . '<button class="adm-btn" type="submit">Save</button>'
           . '</form>';
        echo '<hr class="adm-rule">';
        echo '<button class="adm-btn adm-btn--danger" type="button"'
           . ' data-confirm="Delete this ' . e($mod['one']) . '? It will disappear from the inbox. This can only be undone by an administrator with database access."'
           . ' data-confirm-title="Delete ' . e($mod['one']) . '?" data-confirm-danger data-confirm-ok="Delete"'
           . ' data-api="/api/enquiries/delete.php" data-payload="type=' . e($type) . ';id=' . (int) $id . '"'
           . ' data-redirect="' . e_url($mod['list']) . '">Delete</button>';
    } else {
        echo '<p class="adm-hint">You can view enquiries; updating status, adding notes and deleting '
           . 'requires the manage permission for this module.</p>';
    }
    echo '<p><a class="adm-btn adm-btn--ghost" href="' . e_url($mod['list']) . '">Back to ' . e($mod['label']) . '</a></p>';
    echo '</div>';
    echo '</div>';
    admin_page_end();
}
