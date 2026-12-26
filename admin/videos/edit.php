<?php
/** Edit a video's details, or replace its file. */
declare(strict_types=1);
require_once __DIR__ . '/../includes/layout.php';
require_once __DIR__ . '/_shared.php';

admin_page_start('Edit video', ['Videos', 'Edit'], 'Videos');
require_permission('gallery.edit');
$user = current_user();
$id = (int) ($_GET['id'] ?? 0);
$row = $id > 0 ? videos_get($id) : null;
if (!$row) redirect('/admin/videos/?msg=failed');
$canPublish = can('gallery.publish');
$errors = []; $old = [];

if (is_post()) {
    csrf_require();
    if (videos_post_too_large()) {
        $errors['video'] = 'The video is larger than the server allows. Please upload a smaller file or ask the web host to raise the upload limit.';
    } else {
        $wantPublish = ($_POST['action'] ?? '') === 'publish' && $canPublish;
        // 'keep' retains the current status; 'draft' and 'publish' are explicit.
        $keepPublished = ($_POST['action'] ?? '') === 'keep' && $row['status'] === 'published';
        $action = $wantPublish || $keepPublished ? 'publish' : 'draft';
        $res = videos_save($id, $_POST, $_FILES['video'] ?? null, $action, (int) $user['id']);
        if ($res['ok']) redirect('/admin/videos/?msg=saved');
        $errors = $res['errors'];
        $old = $_POST;
    }
}

echo admin_page_header(['title' => 'Edit video', 'description' => 'Current status: ' . ucfirst((string) $row['status']) . '.']);
videos_render_form($row, $errors, $old, $canPublish, 'edit');
admin_page_end();
