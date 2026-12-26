<?php
/** Upload a new video (draft by default; publish only with gallery.publish). */
declare(strict_types=1);
require_once __DIR__ . '/../includes/layout.php';
require_once __DIR__ . '/_shared.php';

admin_page_start('Upload video', ['Videos', 'Upload'], 'Videos');
require_permission('gallery.create');
$user = current_user();
$canPublish = can('gallery.publish');
$errors = []; $old = [];

if (is_post()) {
    csrf_require();
    $ajax = strtolower((string) ($_SERVER['HTTP_X_REQUESTED_WITH'] ?? '')) === 'xmlhttprequest';
    if (videos_post_too_large()) {
        $errors['video'] = 'The video is larger than the server allows. Please upload a smaller file or ask the web host to raise the upload limit.';
    } else {
        $wantPublish = ($_POST['action'] ?? '') === 'publish' && $canPublish;
        $res = videos_save(null, $_POST, $_FILES['video'] ?? null, $wantPublish ? 'publish' : 'draft', (int) $user['id'], $_FILES['thumb'] ?? null);
        if ($res['ok']) redirect('/admin/videos/?msg=' . ($wantPublish ? 'published' : 'created'));
        $errors = $res['errors'];
        $old = $_POST;
    }
}

echo admin_page_header(['title' => 'Upload video', 'description' => 'MP4 or WebM, up to 100 MB. Saved as a draft until approved.']);
videos_render_form(null, $errors, $old, $canPublish);
admin_page_end();
