<?php
/**
 * POST /api/gallery/image_delete.php  {id} — soft delete one album image.
 * Requires gallery_images.delete + CSRF. The stored file itself is kept
 * (orphan cleanup is a separate maintenance task, like Stage 10 media).
 */
declare(strict_types=1);
require_once __DIR__ . '/../../includes/auth.php';
require_once __DIR__ . '/../../includes/csrf.php';
require_once __DIR__ . '/../../includes/cms.php';
require_once __DIR__ . '/../../includes/security_headers.php';

send_security_headers();
session_bootstrap();
if (!is_post()) json_out(false, 'Method not allowed.', [], [], 405);
csrf_require();
$me = require_login();
require_permission('gallery_images.delete');

$in = request_input();
$id = input_str($in, 'id');
if (!v_int_id($id)) json_out(false, 'Invalid image.', [], ['id' => 'Invalid.'], 422);
$img = gallery_image_get((int) $id);
if (!$img) json_out(false, 'Image not found (or already deleted).', [], [], 404);

db()->prepare('UPDATE gallery_images SET deleted_at = NOW(), deleted_by = ? WHERE id = ?')
    ->execute([(int) $me['id'], (int) $id]);
audit_log('GALLERY_IMAGE_DELETED', 'gallery', 'Album image deleted (soft).', 'success', (int) $me['id'], (int) $id);
json_out(true, 'Image deleted.');
