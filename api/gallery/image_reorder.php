<?php
/**
 * POST /api/gallery/image_reorder.php
 *   mode A (drag & drop): {album_id, order:[id,…]} — full permutation of
 *     the album's images; sort_order is rewritten 0,10,20,… in a transaction.
 *   mode B (↑/↓ buttons):  {id, direction:'up'|'down'} — swaps the image
 *     with its neighbour in the album order.
 * Requires gallery_images.edit + CSRF. Ids are validated against the
 * album's own image set — foreign ids are rejected (422).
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
require_permission('gallery_images.edit');

$in = request_input();
$uid = (int) $me['id'];

if (isset($in['order'])) {
    $albumId = input_str($in, 'album_id');
    if (!v_int_id($albumId)) json_out(false, 'Invalid album.', [], ['album_id' => 'Invalid.'], 422);
    $album = cms_get('gallery', (int) $albumId);
    if (!$album) json_out(false, 'Album not found.', [], [], 404);
    $order = $in['order'];
    if (!is_array($order) || $order === []) json_out(false, 'Invalid order.', [], ['order' => 'Invalid.'], 422);
    $order = array_values(array_map('intval', $order));
    $current = gallery_image_ids((int) $albumId);
    sort($order); $sortedCurrent = $current; sort($sortedCurrent);
    if ($order !== $sortedCurrent || count(array_unique($order)) !== count($order)) {
        json_out(false, 'The image list changed — reload and try again.', [], ['order' => 'Stale order.'], 422);
    }
    // map back to the submitted display order (the sort above was only for validation)
    $submitted = array_values(array_map('intval', $in['order']));
    try {
        gallery_renumber((int) $albumId, $submitted, $uid);
    } catch (Throwable $e) {
        error_log('image_reorder: ' . $e->getMessage());
        json_out(false, 'Could not save the new order.', [], [], 500);
    }
    audit_log('GALLERY_IMAGE_REORDERED', 'gallery', 'Images reordered in album "' . $album['title'] . '".', 'success', $uid, (int) $albumId);
    json_out(true, 'Order saved.');
}

$id = input_str($in, 'id');
$direction = input_str($in, 'direction', 4);
if (!v_int_id($id) || !in_array($direction, ['up', 'down'], true)) {
    json_out(false, 'Invalid request.', [], ['id' => 'Invalid.'], 422);
}
$img = gallery_image_get((int) $id);
if (!$img) json_out(false, 'Image not found.', [], [], 404);
$albumId = (int) $img['album_id'];
$current = gallery_image_ids($albumId);
$pos = array_search((int) $id, $current, true);
$target = $direction === 'up' ? $pos - 1 : $pos + 1;
if ($pos === false || $target < 0 || $target >= count($current)) {
    json_out(false, 'The image is already at the ' . ($direction === 'up' ? 'start' : 'end') . '.', [], [], 422);
}
$reordered = $current;
[$reordered[$pos], $reordered[$target]] = [$reordered[$target], $reordered[$pos]];
try {
    gallery_renumber($albumId, $reordered, $uid);
} catch (Throwable $e) {
    error_log('image_reorder: ' . $e->getMessage());
    json_out(false, 'Could not save the new order.', [], [], 500);
}
audit_log('GALLERY_IMAGE_REORDERED', 'gallery', 'Image moved ' . $direction . ' in album.', 'success', $uid, (int) $id);
json_out(true, 'Order saved.');
