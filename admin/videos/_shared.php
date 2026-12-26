<?php
/** Shared admin UI for the video library (list, create, edit). */
declare(strict_types=1);
require_once __DIR__ . '/../../includes/videos.php';
require_once __DIR__ . '/../../includes/csrf.php';

function videos_flash_text(string $code): string {
    return match ($code) {
        'created'   => 'Video uploaded and saved as a draft.',
        'publish'   => 'Video approved and published.',
        'published' => 'Video approved and published.',
        'saved'     => 'Video saved.',
        'unpublish' => 'Video moved back to draft.',
        'archive'   => 'Video archived.',
        'delete'    => 'Video deleted.',
        'denied'    => 'You do not have permission for that action.',
        'failed'    => 'That action could not be completed.',
        default     => '',
    };
}

function videos_status_badge(string $s): string {
    $label = match ($s) { 'published' => 'Published', 'archived' => 'Archived', default => 'Draft' };
    $style = match ($s) {
        'published' => 'background:#e6f0ee;color:#0f4a45',
        'archived'  => 'background:#eee;color:#555',
        default     => 'background:#f6eedb;color:#8a652c',
    };
    return '<span style="' . $style . ';padding:3px 10px;border-radius:999px;font-size:12px;font-weight:600">' . $label . '</span>';
}

/** Render the create / edit form. $row is null on create. */
function videos_render_form(?array $row, array $errors, array $old, bool $canPublish, string $action): void {
    $isEdit = $row !== null;
    $v = fn(string $k): string => e((string) ($old[$k] ?? ($row[$k] ?? '')));
    $err = fn(string $k): string => isset($errors[$k])
        ? '<p role="alert" style="color:#a12b2b;margin:6px 0 0;font-size:13px">' . e($errors[$k]) . '</p>' : '';
    $inp = 'style="width:100%;max-width:560px;padding:10px 12px;border:1px solid #cdd6d3;border-radius:6px;font:inherit"';
    $lbl = 'style="display:block;font-weight:600;margin:18px 0 6px"';

    echo '<div class="adm-card" style="padding:24px;max-width:760px">';
    if (!empty($errors['form'])) echo '<p role="alert" style="color:#a12b2b">' . e($errors['form']) . '</p>';
    echo '<form method="post" action="' . ($isEdit ? '/admin/videos/edit?id=' . (int) $row['id'] : '/admin/videos/create') . '" enctype="multipart/form-data" novalidate>';
    echo csrf_field();
    echo '<label ' . $lbl . ' for="vt">Title</label><input id="vt" name="title" maxlength="190" required value="' . $v('title') . '" ' . $inp . '>' . $err('title');
    echo '<label ' . $lbl . ' for="vc">Category</label><select id="vc" name="category" ' . $inp . '>';
    foreach (videos_categories() as $c) {
        $sel = ($old['category'] ?? $row['category'] ?? 'Other') === $c ? ' selected' : '';
        echo '<option value="' . e($c) . '"' . $sel . '>' . e($c) . '</option>';
    }
    echo '</select>' . $err('category');
    echo '<label ' . $lbl . ' for="ve">Event date (optional)</label><input id="ve" type="date" name="event_date" value="' . $v('event_date') . '" ' . $inp . '>' . $err('event_date');
    echo '<label ' . $lbl . ' for="vd">Description (optional)</label><textarea id="vd" name="description" rows="3" maxlength="500" ' . $inp . '>' . $v('description') . '</textarea>';
    echo '<label ' . $lbl . ' for="vf">' . ($isEdit ? 'Replace video file (optional)' : 'Video file') . '</label>';
    echo '<input id="vf" type="file" name="video" accept="video/mp4,video/webm,.mp4,.webm" ' . ($isEdit ? '' : 'required ') . '>';
    echo '<p style="color:#5b6664;font-size:13px;margin:6px 0 0">MP4 or WebM, up to 100 MB.' . ($isEdit ? ' Current file: ' . e((string) $row['original_filename']) . '.' : '') . '</p>' . $err('video');
    echo '<div style="display:flex;gap:12px;flex-wrap:wrap;margin-top:28px">';
    // First submit button is the default for Enter key: on edit it keeps the current status.
    if ($isEdit) echo '<button class="btn btn--primary" type="submit" name="action" value="keep">Save changes</button>';
    echo '<button class="btn btn--secondary" type="submit" name="action" value="draft">Save as draft</button>';
    if ($canPublish) echo '<button class="btn ' . ($isEdit ? 'btn--secondary' : 'btn--primary') . '" type="submit" name="action" value="publish">' . ($isEdit ? 'Save and publish' : 'Save and publish') . '</button>';
    echo '<a class="btn btn--secondary" href="/admin/videos/">Cancel</a>';
    echo '</div></form></div>';
}

/** Run the list-page POST actions (publish, unpublish, archive, delete). */
function videos_handle_list_action(array $user): void {
    csrf_require();
    $id = (int) ($_POST['id'] ?? 0);
    $act = (string) ($_POST['op'] ?? '');
    $perm = match ($act) {
        'publish', 'unpublish' => 'gallery.publish',
        'archive' => 'gallery.edit',
        'delete'  => 'gallery.delete',
        default   => null,
    };
    if ($perm === null || $id <= 0) redirect('/admin/videos/?msg=failed');
    if (!can($perm)) redirect('/admin/videos/?msg=denied');
    $uid = (int) $user['id'];
    $ok = match ($act) {
        'publish'   => videos_set_status($id, 'published', $uid),
        'unpublish' => videos_set_status($id, 'draft', $uid),
        'archive'   => videos_set_status($id, 'archived', $uid),
        'delete'    => videos_soft_delete($id, $uid),
    };
    redirect('/admin/videos/?msg=' . ($ok ? $act : 'failed'));
}

/** Detect a POST that PHP discarded for exceeding post_max_size. */
function videos_post_too_large(): bool {
    return is_post() && empty($_POST) && empty($_FILES)
        && (int) ($_SERVER['CONTENT_LENGTH'] ?? 0) > 0;
}
