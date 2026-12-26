<?php
/** Video library list: thumbnails, filter, approve, unpublish, archive, delete. */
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

echo videos_assets();
echo '<div class="vd-page">';
echo admin_page_header([
    'title' => 'Videos',
    'description' => 'Upload school videos. New uploads stay as drafts until someone approves them.',
    'primary_action' => $canCreate ? ['label' => 'Upload film', 'href' => '/admin/videos/create'] : null,
]);
if ($canCreate) {
    echo '<div class="vd-quick"><a class="vd-btn vd-btn--gold" href="/admin/videos/create?kind=short">Upload short (vertical reel)</a><span class="vd-hint">Shorts appear in the Shorts section of the public video page.</span></div>';
}

$msg = videos_flash_text(input_str($_GET, 'msg', 20));
if ($msg !== '') echo '<p class="vd-flash" role="status">' . e($msg) . '</p>';

echo '<form class="vd-card vd-toolbar" method="get" action="/admin/videos/">';
echo '<div class="vd-field"><label for="vq">Search</label><input class="vd-input vd-input--sm" id="vq" name="q" value="' . e($q) . '" maxlength="80" placeholder="Title or category"></div>';
echo '<div class="vd-field"><label for="vs">Status</label><select class="vd-input vd-input--sm" id="vs" name="status">';
foreach (['' => 'All', 'draft' => 'Drafts (awaiting approval)', 'published' => 'Published', 'archived' => 'Archived'] as $k => $l) {
    echo '<option value="' . e($k) . '"' . ($status === $k ? ' selected' : '') . '>' . e($l) . '</option>';
}
echo '</select></div>';
echo '<button class="vd-btn vd-btn--ghost" type="submit">Filter</button>';
echo '</form>';

echo '<div class="vd-card vd-table-wrap"><table class="vd-table">';
echo '<thead><tr><th scope="col">Thumbnail</th><th scope="col">Title</th><th scope="col">Type</th><th scope="col">Category</th><th scope="col">Event date</th><th scope="col">Size</th><th scope="col">Status</th><th scope="col">Actions</th></tr></thead><tbody>';
if (!$rows) {
    echo '<tr><td colspan="8" class="vd-empty">No videos yet. Upload the first one.</td></tr>';
}
foreach ($rows as $r) {
    $id = (int) $r['id'];
    $st = (string) $r['status'];
    $thumb = videos_thumb_url((string) $r['file_path']);
    echo '<tr>';
    echo '<td class="vd-cell-thumb" data-label="Thumbnail">' . videos_thumb_html($thumb, 'Thumbnail for ' . $r['title']) . '</td>';
    echo '<td class="vd-title-cell" data-label="Title"><span class="vd-title">' . e($r['title']) . '</span><span class="vd-sub">' . e($r['original_filename']) . '</span></td>';
    echo '<td data-label="Type">' . videos_kind_badge((string) $r['kind']) . '</td>';
    echo '<td data-label="Category">' . e($r['category']) . '</td>';
    echo '<td data-label="Event date">' . ($r['event_date'] ? e(date('d M Y', strtotime((string) $r['event_date']))) : '—') . '</td>';
    echo '<td class="vd-nowrap" data-label="Size">' . e(videos_fmt_size((int) $r['size_bytes'])) . '</td>';
    echo '<td data-label="Status">' . videos_status_badge($st) . '</td>';
    echo '<td class="vd-cell-actions" data-label="Actions"><div class="vd-actions">';
    if ($canEdit) echo '<a class="vd-btn vd-btn--ghost" href="/admin/videos/edit?id=' . $id . '">Edit</a>';
    $op = fn(string $op, string $label, string $cls = 'vd-btn--ghost') => '<form method="post" action="/admin/videos/">' . csrf_field()
        . '<input type="hidden" name="id" value="' . $id . '"><input type="hidden" name="op" value="' . $op . '">'
        . '<button class="vd-btn ' . $cls . '" type="submit">' . $label . '</button></form>';
    if ($canPublish && $st !== 'published') echo $op('publish', 'Approve &amp; publish', 'vd-btn--gold');
    if ($canPublish && $st === 'published') echo $op('unpublish', 'Unpublish');
    if ($canEdit && $st !== 'archived') echo $op('archive', 'Archive');
    if ($canDelete) echo $op('delete', 'Delete', 'vd-btn--danger');
    echo '</div></td></tr>';
}
echo '</tbody></table></div>';
echo '</div>';
admin_page_end();
