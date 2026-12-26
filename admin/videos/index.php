<?php
/** Video library list: filter, approve, unpublish, archive, delete. */
declare(strict_types=1);
require_once __DIR__ . '/../includes/layout.php';
require_once __DIR__ . '/_shared.php';

admin_page_start('Videos', ['Videos'], 'Videos');
require_permission('gallery.view');
$user = current_user();

if (is_post()) videos_handle_list_action($user);

$status = input_str($_GET, 'status', 12);
$q = input_str($_GET, 'q', 80);
$rows = videos_admin_list($status, $q);
$canCreate = can('gallery.create');
$canPublish = can('gallery.publish');
$canEdit = can('gallery.edit');
$canDelete = can('gallery.delete');

echo admin_page_header([
    'title' => 'Videos',
    'description' => 'Upload school videos. New uploads stay as drafts until someone approves them.',
    'primary_action' => $canCreate ? ['label' => 'Upload video', 'href' => '/admin/videos/create'] : null,
]);

echo '<style>.vid-admin{display:grid;gap:16px}.vid-admin .adm-card{padding:16px}.vid-admin form.vid-filter{display:flex;gap:12px;flex-wrap:wrap;align-items:flex-end}.vid-admin label{display:grid;gap:6px;font-size:13px;font-weight:600;color:#1f3b38}.vid-admin input,.vid-admin select{padding:9px 12px;border:1px solid #cdd6d3;border-radius:6px;font:inherit;background:#fff}.vid-admin table{width:100%;border-collapse:collapse;font-size:14px}.vid-admin th{text-align:left;padding:12px 14px;background:#f3f6f5;color:#1f3b38;font-size:12px;letter-spacing:.06em;text-transform:uppercase}.vid-admin td{padding:14px;border-top:1px solid #e6ecea;vertical-align:top}.vid-admin .vid-actions{display:flex;gap:8px;flex-wrap:wrap;align-items:center}.vid-admin .vid-actions form{margin:0}.vid-admin button.btn,.vid-admin a.btn{cursor:pointer}</style>';
echo '<div class="vid-admin">';
$msg = videos_flash_text(input_str($_GET, 'msg', 20));
if ($msg !== '') echo '<p role="status" class="adm-card" style="padding:12px 16px">' . e($msg) . '</p>';

echo '<div class="adm-card"><form class="vid-filter" method="get" action="/admin/videos/">';
echo '<label>Search<input name="q" value="' . e($q) . '" maxlength="80"></label>';
echo '<label>Status<select name="status">';
foreach (['' => 'All', 'draft' => 'Drafts (awaiting approval)', 'published' => 'Published', 'archived' => 'Archived'] as $k => $l) {
    echo '<option value="' . e($k) . '"' . ($status === $k ? ' selected' : '') . '>' . e($l) . '</option>';
}
echo '</select></label><button class="btn btn--secondary btn--sm" type="submit">Filter</button></form></div>';

echo '<div class="adm-card" style="padding:0;overflow-x:auto"><table>';
echo '<thead><tr>';
foreach (['Title', 'Category', 'Event date', 'Size', 'Status', 'Actions'] as $h) echo '<th>' . $h . '</th>';
echo '</tr></thead><tbody>';
if (!$rows) {
    echo '<tr><td colspan="6" style="padding:24px 14px;color:#5b6664">No videos yet.</td></tr>';
}
foreach ($rows as $r) {
    $id = (int) $r['id'];
    $st = (string) $r['status'];
    echo '<tr>';
    echo '<td>'.'<strong>' . e($r['title']) . '</strong><br><span style="color:#5b6664;font-size:12px">' . e($r['original_filename']) . '</span></td>';
    echo '<td>'.'' . e($r['category']) . '</td>';
    echo '<td>'.'' . ($r['event_date'] ? e(date('d M Y', strtotime((string) $r['event_date']))) : '—') . '</td>';
    echo '<td>'.'' . e(videos_fmt_size((int) $r['size_bytes'])) . '</td>';
    echo '<td>'.'' . videos_status_badge($st) . '</td>';
    echo '<td>'.'<div style="display:flex;gap:8px;flex-wrap:wrap">';
    if ($canEdit) echo '<a class="btn btn--secondary btn--sm" href="/admin/videos/edit?id=' . $id . '">Edit</a>';
    $op = fn(string $op, string $label, string $cls = 'btn--secondary') => '<form method="post" action="/admin/videos/" style="margin:0">' . csrf_field()
        . '<input type="hidden" name="id" value="' . $id . '"><input type="hidden" name="op" value="' . $op . '">'
        . '<button class="btn ' . $cls . ' btn--sm" type="submit">' . $label . '</button></form>';
    if ($canPublish && $st !== 'published') echo $op('publish', 'Approve & publish', 'btn--primary');
    if ($canPublish && $st === 'published') echo $op('unpublish', 'Unpublish');
    if ($canEdit && $st !== 'archived') echo $op('archive', 'Archive');
    if ($canDelete) echo $op('delete', 'Delete');
    echo '</div></td></tr>';
}
echo '</tbody></table></div>';
echo '</div>';
admin_page_end();
