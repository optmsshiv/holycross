<?php
/**
 * POST /api/media/upload.php  (multipart: file, module, kind)
 * Authenticated upload endpoint for featured images (kind=images) and
 * notice/circular attachments (kind=documents). Permission: the caller
 * must hold {module}.create or {module}.edit. Validation lives in
 * includes/upload.php (finfo MIME, extension whitelist, size, random
 * name, storage outside the docroot). Returns the public /media/… URL.
 */
declare(strict_types=1);
require_once __DIR__ . '/../../includes/auth.php';
require_once __DIR__ . '/../../includes/csrf.php';
require_once __DIR__ . '/../../includes/upload.php';
require_once __DIR__ . '/../../includes/cms.php';
require_once __DIR__ . '/../../includes/security_headers.php';

send_security_headers();
session_bootstrap();
if (!is_post()) json_out(false, 'Method not allowed.', [], [], 405);
csrf_require();
$me = require_login();

$module = input_str($_POST, 'module', 20);
$kind   = input_str($_POST, 'kind', 20);
if (!v_in($kind, ['images', 'documents'])) json_out(false, 'Invalid upload kind.', [], ['kind' => 'Invalid.'], 422);

if ($module === 'school') {
    /* Step 10: faculty portraits + policy documents; Step 10b: department /
       facility photos + CBSE disclosure documents. Gated by the same
       permissions as the school-info admin pages. */
    $ok = false;
    foreach (['faculty.manage', 'policies.manage', 'links.manage',
              'academics.manage', 'infrastructure.manage', 'admissions.manage', 'cbse.manage'] as $slug) {
        if (can($slug)) { $ok = true; break; }
    }
    if (!$ok) {
        json_out(false, 'You do not have permission to upload for this module.', [], [], 403);
    }
} else {
    try { $mod = cms_module($module); } catch (Throwable) { json_out(false, 'Unknown module.', [], ['module' => 'Unknown module.'], 422); }

    // image slots only on news/events; attachments only on notices/circulars
    $allowedKind = $mod['image_field'] ? 'images' : 'documents';
    if ($kind !== $allowedKind) json_out(false, 'This module does not accept that upload kind.', [], ['kind' => 'Not accepted here.'], 422);

    if (!has_permission((int) $me['id'], $mod['perm'] . '.create') && !has_permission((int) $me['id'], $mod['perm'] . '.edit')) {
        json_out(false, 'You do not have permission to upload for this module.', [], [], 403);
    }
}

if (empty($_FILES['file']) || !is_array($_FILES['file'])) {
    json_out(false, 'No file was received.', [], ['file' => 'Choose a file to upload.'], 422);
}
$res = upload_validate_and_store($_FILES['file'], $kind, $module);
if (!$res['ok']) json_out(false, $res['error'], [], ['file' => $res['error']], 422);

// map storage path (var/uploads/{kind}/Y/m/file.ext) → public /media/ URL
$rel = substr((string) $res['path'], strlen(VAR_DIR . '/uploads/'));
$url = '/media/' . $rel;
json_out(true, 'File uploaded.', ['url' => $url, 'name' => $res['name']]);
