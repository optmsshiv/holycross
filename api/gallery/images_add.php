<?php
/**
 * POST /api/gallery/images_add.php  {album_id, images:[{path, title?, alt?, caption?}]}
 * Batch-registers already-uploaded files (via /api/media/upload.php) as
 * album images. Requires gallery_images.create + CSRF. Every path is
 * re-validated against the /media/images/ shape AND must exist on disk —
 * the endpoint never trusts the client beyond our own storage layout.
 */
declare(strict_types=1);
require_once __DIR__ . '/../../includes/auth.php';
require_once __DIR__ . '/../../includes/csrf.php';
require_once __DIR__ . '/../../includes/cms.php';
require_once __DIR__ . '/../../includes/sanitize.php';
require_once __DIR__ . '/../../includes/security_headers.php';

send_security_headers();
session_bootstrap();
if (!is_post()) json_out(false, 'Method not allowed.', [], [], 405);
csrf_require();
$me = require_login();
require_permission('gallery_images.create');

$in = request_input();
$albumId = input_str($in, 'album_id');
if (!v_int_id($albumId)) json_out(false, 'Invalid album.', [], ['album_id' => 'Invalid.'], 422);
$album = cms_get('gallery', (int) $albumId);
if (!$album) json_out(false, 'Album not found.', [], [], 404);

$images = $in['images'] ?? null;
if (!is_array($images) || $images === [] || count($images) > 20) {
    json_out(false, 'Provide between 1 and 20 images.', [], ['images' => 'Invalid image list.'], 422);
}

$uid = (int) $me['id'];
$valid = '#^/media/images/\d{4}/\d{2}/[a-f0-9]{32}\.[a-z0-9]{1,10}$#';
$st = db()->prepare('SELECT COALESCE(MAX(sort_order), 0) FROM gallery_images WHERE album_id = ?');
$st->execute([(int) $albumId]);
$next = ((int) $st->fetchColumn()) + 10;

$added = []; $ids = [];
foreach ($images as $item) {
    if (!is_array($item)) continue;
    $path = trim((string) ($item['path'] ?? ''));
    if (!preg_match($valid, $path)) {
        json_out(false, 'An image reference was invalid and nothing was added.', [], ['images' => 'Invalid image reference.'], 422);
    }
    $disk = cms_media_disk_path($path);
    if (!$disk || !is_file($disk) || @getimagesize($disk) === false) {
        json_out(false, 'An uploaded file could not be verified and nothing was added.', [], ['images' => 'File not verifiable.'], 422);
    }
    $title   = sanitize_text((string) ($item['title'] ?? ''), 190);
    $alt     = sanitize_text((string) ($item['alt'] ?? ''), 255);
    $caption = sanitize_text((string) ($item['caption'] ?? ''), 300);

    $ins = db()->prepare('INSERT INTO gallery_images
        (album_id, title, image_path, alt_text, caption, sort_order, status, created_by, updated_by)
        VALUES (?, ?, ?, ?, ?, ?, \'published\', ?, ?)');
    $ins->execute([(int) $albumId, $title, $path, $alt, $caption, $next, $uid, $uid]);
    $newId = (int) db()->lastInsertId();
    audit_log('GALLERY_IMAGE_UPLOADED', 'gallery', 'Image added to album "' . $album['title'] . '".', 'success', $uid, $newId);
    $added[] = ['id' => $newId, 'path' => $path];
    $ids[] = $newId;
    $next += 10;
}
json_out(true, count($added) . ' image' . (count($added) === 1 ? '' : 's') . ' added.', ['added' => count($added), 'ids' => $ids]);
