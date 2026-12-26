<?php
/** Shared admin UI for the video library (list, create, edit).
 *  Admin CSP forbids inline styles and scripts: all styling/JS lives in external files. */
declare(strict_types=1);
require_once __DIR__ . '/../../includes/videos.php';
require_once __DIR__ . '/../../includes/csrf.php';

function videos_flash_text(string $code): string {
    return match ($code) {
        'created'   => 'Video uploaded and saved as a draft.',
        'publish', 'published' => 'Video approved and published.',
        'saved'     => 'Video saved.',
        'unpublish' => 'Video moved back to draft.',
        'archive'   => 'Video archived.',
        'delete'    => 'Video deleted.',
        'denied'    => 'You do not have permission for that action.',
        'failed'    => 'That action could not be completed.',
        default     => '',
    };
}

/** Assets for every video admin page (linked, not inlined). */
function videos_assets(): string {
    return '<link rel="stylesheet" href="/admin/assets/css/videos.css">';
}

function videos_kind_badge(string $k): string {
    return $k === 'short'
        ? '<span class="vd-badge vd-badge--short">Short</span>'
        : '<span class="vd-badge vd-badge--film">Film</span>';
}

function videos_status_badge(string $s): string {
    $label = match ($s) { 'published' => 'Published', 'archived' => 'Archived', default => 'Draft' };
    $cls = match ($s) { 'published' => 'vd-badge--published', 'archived' => 'vd-badge--archived', default => 'vd-badge--draft' };
    return '<span class="vd-badge ' . $cls . '">' . $label . '</span>';
}

function videos_thumb_html(?string $thumb, string $alt = ''): string {
    if ($thumb === null) return '<span class="vd-thumb vd-thumb--empty" aria-hidden="true">No thumb</span>';
    return '<img class="vd-thumb" src="' . e($thumb) . '" alt="' . e($alt) . '" loading="lazy" width="112" height="63">';
}

/** Render the create / edit form. $row is null on create. */
function videos_render_form(?array $row, array $errors, array $old, bool $canPublish): void {
    $isEdit = $row !== null;
    $v = fn(string $k): string => e((string) ($old[$k] ?? ($row[$k] ?? '')));
    $err = fn(string $k): string => isset($errors[$k]) ? '<p class="vd-error" role="alert">' . e($errors[$k]) . '</p>' : '';
    $currentThumb = $isEdit ? videos_thumb_url((string) $row['file_path']) : null;

    echo videos_assets();
    echo '<div class="vd-page"><div class="vd-card">';
    echo '<form class="vd-form" data-vd-form method="post" action="' . ($isEdit ? '/admin/videos/edit?id=' . (int) $row['id'] : '/admin/videos/create') . '" enctype="multipart/form-data" novalidate>';
    echo csrf_field();
    if (!empty($errors['form'])) echo '<p class="vd-error" role="alert">' . e($errors['form']) . '</p>';

    $selKind = $old['kind'] ?? $row['kind'] ?? (($_GET['kind'] ?? '') === 'short' ? 'short' : 'video');
    echo '<div class="vd-form-grid">';
    echo '<div class="vd-field vd-span-2"><span class="vd-label">Type</span><div class="vd-kind" role="radiogroup" aria-label="Video type">';
    echo '<label class="vd-kind__opt"><input type="radio" name="kind" value="video"' . ($selKind !== 'short' ? ' checked' : '') . '><span><strong>Film</strong><small>Landscape campus film (16:9)</small></span></label>';
    echo '<label class="vd-kind__opt"><input type="radio" name="kind" value="short"' . ($selKind === 'short' ? ' checked' : '') . '><span><strong>Short</strong><small>Vertical reel (9:16), shown in the Shorts section</small></span></label>';
    echo '</div></div>';
    echo '<div class="vd-field vd-span-2"><label for="vt">Title</label><input class="vd-input" id="vt" name="title" maxlength="190" required value="' . $v('title') . '">' . $err('title') . '</div>';
    echo '<div class="vd-field"><label for="vc">Category</label><select class="vd-input" id="vc" name="category">';
    foreach (videos_categories() as $c) {
        $sel = ($old['category'] ?? $row['category'] ?? 'Other') === $c ? ' selected' : '';
        echo '<option value="' . e($c) . '"' . $sel . '>' . e($c) . '</option>';
    }
    echo '</select>' . $err('category') . '</div>';
    echo '<div class="vd-field"><label for="ve">Event date <span class="vd-hint">(optional)</span></label><input class="vd-input" id="ve" type="date" name="event_date" value="' . $v('event_date') . '">' . $err('event_date') . '</div>';
    echo '<div class="vd-field vd-span-2"><label for="vd">Description <span class="vd-hint">(optional)</span></label><textarea class="vd-input" id="vd" name="description" rows="3" maxlength="500">' . $v('description') . '</textarea></div>';
    echo '</div>';

    echo '<div class="vd-dropzone">';
    echo '<div class="vd-field"><p class="vd-panel-title">' . ($isEdit ? 'Replace video file (optional)' : 'Video file') . '</p>';
    echo '<label class="vd-file" for="vf"><span class="vd-btn vd-btn--ghost">Choose video</span>';
    echo '<span class="vd-file__name" data-vd-name>' . ($isEdit ? 'Keep current file' : 'No file chosen') . '</span>';
    echo '<input class="vd-sr-only" data-vd-video id="vf" type="file" name="video" accept="video/mp4,video/webm,.mp4,.webm"' . ($isEdit ? '' : ' required') . '></label>';
    echo '<p class="vd-hint">MP4 or WebM, up to 100 MB.' . ($isEdit ? ' Current file: ' . e((string) $row['original_filename']) . '.' : '') . '</p>' . $err('video') . '</div>';
    echo '<div class="vd-thumb-row">';
    echo '<div class="vd-thumb-preview" data-vd-preview>';
    if ($currentThumb) echo '<img src="' . e($currentThumb) . '" alt="Current thumbnail">';
    else echo 'No thumbnail yet';
    echo '</div>';
    echo '<div class="vd-field"><p class="vd-panel-title">Thumbnail image <span class="vd-hint">(optional)</span></p>';
    echo '<label class="vd-file" for="vth"><span class="vd-btn vd-btn--ghost">Choose image</span>';
    echo '<span class="vd-file__name" data-vd-thumb-name>No image chosen</span>';
    echo '<input class="vd-sr-only" data-vd-thumb id="vth" type="file" name="thumb" accept="image/jpeg,image/png,image/webp"></label>';
    echo '<p class="vd-hint">Leave empty and a frame from the video is used automatically. JPEG, PNG or WebP, up to 5 MB.</p>' . $err('thumb') . '</div>';
    echo '</div></div>';

    echo '<div class="vd-progress" data-vd-progress aria-live="polite"><div class="vd-progress__track" role="progressbar" aria-label="Upload progress" aria-valuemin="0" aria-valuemax="100" aria-valuenow="0"><span class="vd-progress__fill" data-vd-fill></span></div><p class="vd-progress__text" data-vd-progress-text></p></div>';

    echo '<div class="vd-form-actions">';
    if ($isEdit) echo '<button class="vd-btn" type="submit" name="action" value="keep">Save changes</button>';
    echo '<button class="vd-btn vd-btn--ghost" type="submit" name="action" value="draft">Save as draft</button>';
    if ($canPublish) echo '<button class="vd-btn vd-btn--gold" type="submit" name="action" value="publish">Save and publish</button>';
    echo '<span class="vd-spacer"></span><a class="vd-btn vd-btn--ghost" href="/admin/videos/">Cancel</a>';
    echo '</div>';
    echo '</form></div></div>';
    echo '<script src="/admin/assets/js/videos-admin.js" defer></script>';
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
    return is_post() && empty($_POST) && empty($_FILES) && (int) ($_SERVER['CONTENT_LENGTH'] ?? 0) > 0;
}
