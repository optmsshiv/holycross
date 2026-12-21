<?php
/**
 * Album image manager (Stage 11) — /admin/gallery/images.php?id={album}
 * Upload (multiple), edit metadata, reorder (buttons + drag & drop) and
 * soft-delete album photos. Business logic lives in includes/cms.php and
 * the /api/gallery/image_*.php endpoints; this page is presentation only.
 * Permissions: gallery_images.view (page) / .create / .edit / .delete.
 */
declare(strict_types=1);
require_once __DIR__ . '/../includes/layout.php';
require_once __DIR__ . '/../includes/cms_pages.php';

$albumId = (int) ($_GET['id'] ?? 0);
admin_page_start('Album images', [['label' => 'Gallery', 'href' => '/admin/gallery/index.php'], 'Images']);
require_permission('gallery_images.view');

$album = $albumId > 0 ? cms_get('gallery', $albumId) : null;
if (!$album) {
    echo adm_error_state('server', 'This album does not exist (or was deleted).',
        '<a class="adm-btn adm-btn--sm" href="/admin/gallery/index.php">Back to Gallery</a>');
    admin_page_end();
    return;
}

$canAdd  = can('gallery_images.create');
$canEdit = can('gallery_images.edit');
$canDel  = can('gallery_images.delete');

$st = db()->prepare('SELECT * FROM gallery_images WHERE album_id = ? AND deleted_at IS NULL ORDER BY sort_order ASC, id ASC');
$st->execute([$albumId]);
$images = $st->fetchAll();

echo admin_page_header([
    'title' => 'Images: ' . $album['title'],
    'description' => count($images) . ' image' . (count($images) === 1 ? '' : 's') . ' · Album status: ' . ucfirst((string) $album['status']),
    'primary_action' => can('gallery.edit') ? ['label' => 'Edit album', 'href' => '/admin/gallery/edit.php?id=' . $albumId] : null,
    'secondary_action' => ['label' => 'Back to album', 'href' => '/admin/gallery/view.php?id=' . $albumId],
]);

if ($canAdd) {
    echo '<form class="adm-card cms-imgform" data-gallery-uploader data-album="' . $albumId . '" novalidate>';
    echo '<h2 class="cms-view-h2">Add photos</h2>';
    echo '<div class="adm-field" data-field="files"><label for="galFiles">Photos (JPG, PNG or WebP — max 5 MB each, up to 20 at a time)</label>'
       . '<input class="adm-control" type="file" id="galFiles" name="files" accept="image/jpeg,image/png,image/webp" multiple>'
       . '<p class="adm-hint">Files upload one by one; nothing is marked complete until the server confirms it.</p></div>';
    echo '<p class="adm-hint" data-upload-status role="status" aria-live="polite" hidden></p>';
    echo '<div class="adm-actions"><button class="adm-btn" type="submit" data-upload-btn>Upload photos</button></div>';
    echo '</form>';
}

/** Compact, id-unique field markup matching the admin.js error bridge. */
$galField = function (string $imgId, string $name, string $label, string $value, string $hint = ''): string {
    $fid = 'img' . $imgId . '-' . $name;
    $h = '<div class="adm-field" data-field="' . e($name) . '"><label for="' . $fid . '">' . e($label) . '</label>'
       . '<input class="adm-control" type="text" id="' . $fid . '" name="' . e($name) . '" value="' . e($value) . '"'
       . ($name === 'alt_text' ? ' maxlength="255"' : ' maxlength="190"') . '>'
       . ($hint !== '' ? '<p class="adm-hint">' . e($hint) . '</p>' : '')
       . '<p class="adm-err" data-err hidden></p></div>';
    return $h;
};
$galTextarea = function (string $imgId, string $name, string $label, string $value, int $rows = 2): string {
    $fid = 'img' . $imgId . '-' . $name;
    return '<div class="adm-field" data-field="' . e($name) . '"><label for="' . $fid . '">' . e($label) . '</label>'
       . '<textarea class="adm-control" id="' . $fid . '" name="' . e($name) . '" rows="' . $rows . '" maxlength="300">' . e($value) . '</textarea>'
       . '<p class="adm-err" data-err hidden></p></div>';
};
$galSelect = function (string $imgId, string $name, string $label, array $options, string $value): string {
    $fid = 'img' . $imgId . '-' . $name;
    $h = '<div class="adm-field" data-field="' . e($name) . '"><label for="' . $fid . '">' . e($label) . '</label>'
       . '<select class="adm-control" id="' . $fid . '" name="' . e($name) . '">';
    foreach ($options as $val => $text) {
        $h .= '<option value="' . e((string) $val) . '"' . ((string) $value === (string) $val ? ' selected' : '') . '>' . e((string) $text) . '</option>';
    }
    return $h . '</select><p class="adm-err" data-err hidden></p></div>';
};

echo '<div class="adm-card">';
echo '<h2 class="cms-view-h2">Photos' . ($canEdit ? ' <small class="adm-muted">— drag a card to reorder, or use the move buttons</small>' : '') . '</h2>';

if (!$images) {
    echo adm_empty_state('No images yet', $canAdd ? 'Use the form above to upload the first photos of this album.' : 'Photos will appear here once an editor uploads them.', 'news');
} else {
    echo '<div class="cms-imggrid" data-image-grid data-album="' . $albumId . '">';
    foreach ($images as $pos => $img) {
        $iid = (string) (int) $img['id'];
        $ist = (string) $img['status'];
        echo '<article class="cms-imgcard' . ($ist !== 'published' ? ' cms-imgcard--off' : '') . '"'
           . ($canEdit ? ' draggable="true"' : '') . ' data-image-id="' . $iid . '">';
        echo '<div class="cms-imgcard__thumb">'
           . '<img src="' . e_url((string) $img['image_path']) . '" alt="' . e((string) ($img['alt_text'] ?: ($img['title'] ?: 'Album photograph'))) . '" loading="lazy" width="480" height="320">'
           . '<span class="cms-imgcard__pos" aria-hidden="true">' . ($pos + 1) . '</span>'
           . ($ist !== 'published' ? '<span class="cms-imgcard__flag">' . e(ucfirst($ist)) . '</span>' : '')
           . '</div>';
        if ($canEdit) {
            echo '<form class="cms-imgcard__form" data-api="/api/gallery/image_save.php" novalidate>';
            echo '<input type="hidden" name="id" value="' . $iid . '">';
            echo $galField($iid, 'title', 'Title', (string) $img['title']);
            echo $galField($iid, 'alt_text', 'Alt text', (string) $img['alt_text'], 'Describe the photograph for screen readers. Leave empty only if it is decorative.');
            echo $galTextarea($iid, 'caption', 'Caption', (string) $img['caption']);
            echo $galSelect($iid, 'status', 'Visibility', ['published' => 'Published', 'draft' => 'Hidden (draft)', 'archived' => 'Archived'], $ist);
            echo '<p class="adm-form-msg" data-form-msg hidden></p>';
            echo '<div class="adm-actions cms-imgcard__actions">'
               . '<button class="adm-btn adm-btn--sm" type="submit">Save</button>'
               . '<button class="adm-btn adm-btn--ghost adm-btn--sm" type="button" data-move="' . $iid . '" data-dir="up"' . ($pos === 0 ? ' disabled' : '') . ' aria-label="Move photo ' . ($pos + 1) . ' up">↑</button>'
               . '<button class="adm-btn adm-btn--ghost adm-btn--sm" type="button" data-move="' . $iid . '" data-dir="down"' . ($pos === count($images) - 1 ? ' disabled' : '') . ' aria-label="Move photo ' . ($pos + 1) . ' down">↓</button>';
            if ($canDel) {
                echo '<button class="adm-btn adm-btn--danger adm-btn--sm" type="button" data-confirm="Delete this photo from the album? It will no longer appear publicly." data-confirm-title="Delete photo?" data-confirm-danger data-confirm-ok="Delete" data-api="/api/gallery/image_delete.php" data-payload="id=' . $iid . '" data-reload>Delete</button>';
            }
            echo '</div></form>';
        } else {
            echo '<div class="cms-imgcard__form">';
            echo '<p class="adm-hint">' . e((string) ($img['title'] ?: 'Untitled photograph')) . ' · ' . e(ucfirst($ist)) . '</p>';
            if ((string) $img['caption'] !== '') echo '<p class="adm-hint">' . e((string) $img['caption']) . '</p>';
            echo '</div>';
        }
        echo '</article>';
    }
    echo '</div>';
}
echo '</div>';

admin_page_end();
