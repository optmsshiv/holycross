<?php
/**
 * POST /api/gallery/image_save.php  {id, title?, alt_text?, caption?, status?}
 * Edits one album image. Requires gallery_images.edit + CSRF.
 * Alt text is strongly encouraged: empty is allowed (decorative photos),
 * but filename-like values are rejected as meaningless.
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
require_permission('gallery_images.edit');

$in = request_input();
$id = input_str($in, 'id');
if (!v_int_id($id)) json_out(false, 'Invalid image.', [], ['id' => 'Invalid.'], 422);
$img = gallery_image_get((int) $id);
if (!$img) json_out(false, 'Image not found.', [], [], 404);

$errors = [];
$title   = sanitize_text(input_str($in, 'title', 190), 190);
$alt     = sanitize_text(input_str($in, 'alt_text', 255), 255);
$caption = sanitize_text(input_str($in, 'caption', 300), 300);
$status  = input_str($in, 'status', 12);
if ($status !== '' && !in_array($status, ['draft', 'published', 'archived'], true)) $errors['status'] = 'Invalid status.';
if ($status === '') $status = $img['status'];
// reject meaningless filename-like alt text (empty is fine = decorative)
if ($alt !== '' && preg_match('#^(image|img|photo|pic|dsc|dcim|screenshot|scan|wp|untitled)?[-_ ]?\d{0,8}[-_ ]?(copy)?\.(jpe?g|png|webp|gif)$#i', $alt)) {
    $errors['alt_text'] = 'Write a meaningful description of the photograph, or leave it empty if the image is decorative.';
}
if ($errors) json_out(false, 'Please fix the highlighted fields.', [], $errors, 422);

db()->prepare('UPDATE gallery_images SET title = ?, alt_text = ?, caption = ?, status = ?, updated_by = ? WHERE id = ?')
    ->execute([$title, $alt, $caption, $status, (int) $me['id'], (int) $id]);
audit_log('GALLERY_IMAGE_UPDATED', 'gallery', 'Album image updated.', 'success', (int) $me['id'], (int) $id);
json_out(true, 'Image saved.');
