<?php
/**
 * HOLY CROSS GIRLS SCHOOL CMS - video library helpers.
 * Video uploads: MP4 / WebM only, 100 MB cap, MIME + file-signature check,
 * random names, stored under website/uploads/videos/YYYY/MM/.
 * Thumbnails: JPEG next to the video with the same name (<hex>.jpg),
 * re-encoded by GD so no uploaded payload survives.
 * New videos are drafts; only status=published (and not deleted) is public.
 */
declare(strict_types=1);
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/functions.php';
require_once __DIR__ . '/audit.php';

const VIDEO_MAX_BYTES = 104857600; // 100 MB
const VIDEO_THUMB_MAX_BYTES = 5242880; // 5 MB

function videos_categories(): array {
    return ['School Events', 'Annual Function', 'Sports', 'Cultural Activities',
            'Academic Activities', 'Campus', 'Other'];
}

function videos_upload_root(): string {
    return dirname(__DIR__) . '/uploads/videos';
}

/** Validate one video $_FILES entry. */
function videos_validate_upload(array $file): array {
    $fail = fn(string $m): array => ['ok' => false, 'error' => $m];
    $err = (int) ($file['error'] ?? UPLOAD_ERR_NO_FILE);
    if ($err === UPLOAD_ERR_INI_SIZE || $err === UPLOAD_ERR_FORM_SIZE) {
        return $fail('The video is larger than the server allows. Please upload a smaller file or ask the web host to raise the upload limit.');
    }
    if ($err !== UPLOAD_ERR_OK) return $fail('The video could not be received. Please try again.');
    $size = (int) ($file['size'] ?? 0);
    if ($size <= 0 || $size > VIDEO_MAX_BYTES) return $fail('The video must be between 1 byte and 100 MB.');
    $ext = strtolower(pathinfo((string) ($file['name'] ?? ''), PATHINFO_EXTENSION));
    $mimes = ['mp4' => 'video/mp4', 'webm' => 'video/webm'];
    if (!isset($mimes[$ext])) return $fail('Only MP4 or WebM videos are accepted.');
    $tmp = (string) ($file['tmp_name'] ?? '');
    if ($tmp === '' || !is_uploaded_file($tmp)) return $fail('The video could not be received. Please try again.');
    $head = (string) file_get_contents($tmp, false, null, 0, 12);
    $sigOk = $ext === 'mp4' ? substr($head, 4, 4) === 'ftyp' : substr($head, 0, 4) === "\x1A\x45\xDF\xA3";
    $mime = (string) (new finfo(FILEINFO_MIME_TYPE))->file($tmp);
    $mimeOk = $ext === 'mp4'
        ? in_array($mime, ['video/mp4', 'application/mp4'], true)
        : in_array($mime, ['video/webm', 'audio/webm'], true);
    if (!$sigOk || !$mimeOk) return $fail('The file content does not match its MP4 or WebM type.');
    return ['ok' => true, 'error' => '', 'ext' => $ext, 'mime' => $mimes[$ext], 'size' => $size,
        'name' => mb_substr(basename((string) $file['name']), 0, 190), 'tmp' => $tmp];
}

/** Validate a thumbnail $_FILES entry (JPEG / PNG / WebP image). */
function videos_validate_thumb(array $file): array {
    $fail = fn(string $m): array => ['ok' => false, 'error' => $m];
    $err = (int) ($file['error'] ?? UPLOAD_ERR_NO_FILE);
    if ($err === UPLOAD_ERR_NO_FILE) return ['ok' => true, 'none' => true, 'error' => ''];
    if ($err === UPLOAD_ERR_INI_SIZE || $err === UPLOAD_ERR_FORM_SIZE) return $fail('The thumbnail image is too large (5 MB max).');
    if ($err !== UPLOAD_ERR_OK) return $fail('The thumbnail could not be received. Please try again.');
    $size = (int) ($file['size'] ?? 0);
    if ($size <= 0 || $size > VIDEO_THUMB_MAX_BYTES) return $fail('The thumbnail must be an image up to 5 MB.');
    $tmp = (string) ($file['tmp_name'] ?? '');
    if ($tmp === '' || !is_uploaded_file($tmp)) return $fail('The thumbnail could not be received. Please try again.');
    $mime = (string) (new finfo(FILEINFO_MIME_TYPE))->file($tmp);
    if (!in_array($mime, ['image/jpeg', 'image/png', 'image/webp'], true) || @getimagesize($tmp) === false) {
        return $fail('The thumbnail must be a JPEG, PNG or WebP image.');
    }
    return ['ok' => true, 'error' => '', 'none' => false, 'tmp' => $tmp];
}

/** Public path of a video's thumbnail (same name, image extension) or null if none exists. */
function videos_thumb_url(string $filePath): ?string {
    $base = preg_replace('/\.(mp4|webm)$/', '', $filePath);
    if (!is_string($base) || $base === '' || $base === $filePath) return null;
    foreach (['jpg', 'png', 'webp'] as $ext) {
        if (is_file(dirname(__DIR__) . $base . '.' . $ext)) return $base . '.' . $ext;
    }
    return null;
}

/** Write a validated thumbnail beside the video. Returns the public thumb path or null. */
function videos_save_thumb(string $videoPublicPath, array $thumb): ?string {
    $base = preg_replace('/\.(mp4|webm)$/', '', $videoPublicPath);
    if (!is_string($base) || $base === '') return null;
    videos_delete_thumb($videoPublicPath);
    if (function_exists('imagecreatefromstring')) {
        // GD available: re-encode to a clean JPEG (strips any embedded payload).
        $src = @imagecreatefromstring((string) file_get_contents($thumb['tmp']));
        if ($src === false) return null;
        $w = imagesx($src); $h = imagesy($src);
        $scale = $w > 960 ? 960 / $w : 1.0;
        $nw = max(1, (int) round($w * $scale)); $nh = max(1, (int) round($h * $scale));
        $dst = imagecreatetruecolor($nw, $nh);
        imagefill($dst, 0, 0, imagecolorallocate($dst, 255, 255, 255));
        imagecopyresampled($dst, $src, 0, 0, 0, 0, $nw, $nh, $w, $h);
        $target = dirname(__DIR__) . $base . '.jpg';
        $ok = imagejpeg($dst, $target, 85);
        imagedestroy($src); imagedestroy($dst);
        if (!$ok) return null;
        @chmod($target, 0644);
        return $base . '.jpg';
    }
    // No GD: keep the validated image as-is under its own extension.
    $mime = (string) (new finfo(FILEINFO_MIME_TYPE))->file($thumb['tmp']);
    $ext = match ($mime) { 'image/png' => 'png', 'image/webp' => 'webp', default => 'jpg' };
    $target = dirname(__DIR__) . $base . '.' . $ext;
    if (!move_uploaded_file($thumb['tmp'], $target) && !@rename($thumb['tmp'], $target)) return null;
    @chmod($target, 0644);
    return $base . '.' . $ext;
}

/** Delete a video's thumbnail files (any supported extension). */
function videos_delete_thumb(string $videoPublicPath): void {
    $base = preg_replace('/\.(mp4|webm)$/', '', $videoPublicPath);
    if (!is_string($base) || $base === '') return;
    foreach (['jpg', 'png', 'webp'] as $ext) {
        $f = dirname(__DIR__) . $base . '.' . $ext;
        if (is_file($f)) @unlink($f);
    }
}

/** Move a validated video into the website folder. Returns the public path or null. */
function videos_store(array $v): ?string {
    $y = date('Y'); $m = date('m');
    $dir = videos_upload_root() . "/$y/$m";
    if (!is_dir($dir) && !mkdir($dir, 0775, true)) return null;
    $name = bin2hex(random_bytes(16)) . '.' . $v['ext'];
    if (!move_uploaded_file($v['tmp'], "$dir/$name")) return null;
    @chmod("$dir/$name", 0644);
    return "/uploads/videos/$y/$m/$name";
}

/** Map a stored public path back to its file on disk (only our own pattern). */
function videos_disk_path(string $publicPath): ?string {
    if (!preg_match('#^/uploads/videos/\d{4}/\d{2}/[a-f0-9]{32}\.(mp4|webm)$#', $publicPath)) return null;
    return dirname(__DIR__) . $publicPath;
}

/** Validate the text fields. Returns [errors, clean]. */
function videos_validate_fields(array $in): array {
    $errors = [];
    $title = input_str($in, 'title', 190);
    if (trim($title) === '') $errors['title'] = 'Enter a title for the video.';
    $category = input_str($in, 'category', 60);
    if (!in_array($category, videos_categories(), true)) $errors['category'] = 'Choose a valid category.';
    $eventDate = input_str($in, 'event_date', 10);
    if ($eventDate !== '') {
        $d = DateTime::createFromFormat('Y-m-d', $eventDate);
        if (!$d || $d->format('Y-m-d') !== $eventDate) $errors['event_date'] = 'Enter a valid date.';
    }
    $description = input_str($in, 'description', 500);
    $kind = input_str($in, 'kind', 10);
    if (!in_array($kind, ['video', 'short'], true)) $kind = 'video';
    return [$errors, [
        'kind' => $kind, 'title' => trim($title), 'category' => $category,
        'event_date' => $eventDate !== '' ? $eventDate : null, 'description' => trim($description),
    ]];
}

/**
 * Create or update a video. $action: 'draft' | 'publish' | 'keep'.
 * $thumb is an optional $_FILES entry for the thumbnail image.
 * Returns ['ok', 'errors', 'id'].
 */
function videos_save(?int $id, array $in, ?array $file, string $action, int $userId, ?array $thumbFile = null): array {
    [$errors, $clean] = videos_validate_fields($in);
    $pdo = db();
    $existing = null;
    if ($id !== null) {
        $st = $pdo->prepare('SELECT * FROM gallery_videos WHERE id = ? AND deleted_at IS NULL');
        $st->execute([$id]);
        $existing = $st->fetch() ?: null;
        if (!$existing) return ['ok' => false, 'errors' => ['form' => 'This video no longer exists.'], 'id' => null];
    }
    $upload = null;
    if ($file !== null && ($file['error'] ?? UPLOAD_ERR_NO_FILE) !== UPLOAD_ERR_NO_FILE) {
        $upload = videos_validate_upload($file);
        if (!$upload['ok']) $errors['video'] = $upload['error'];
    } elseif ($existing === null) {
        $errors['video'] = 'Choose an MP4 or WebM video file.';
    }
    $thumb = $thumbFile !== null ? videos_validate_thumb($thumbFile) : ['ok' => true, 'none' => true];
    if (!$thumb['ok']) $errors['thumb'] = $thumb['error'];
    if ($errors) return ['ok' => false, 'errors' => $errors, 'id' => $id];

    $publicPath = null;
    if ($upload !== null) {
        $publicPath = videos_store($upload);
        if ($publicPath === null) return ['ok' => false, 'errors' => ['video' => 'The video could not be stored. Please try again.'], 'id' => $id];
    }
    $videoPath = $publicPath ?? ($existing['file_path'] ?? null);
    if ($videoPath !== null && empty($thumb['none'])) {
        if (videos_save_thumb($videoPath, $thumb) === null) {
            $errors['thumb'] = 'The thumbnail could not be processed. Please try a JPEG or PNG image.';
            if ($publicPath === null) return ['ok' => false, 'errors' => $errors, 'id' => $id];
        }
    } elseif ($publicPath !== null && $existing !== null) {
        // New video without a chosen thumbnail: drop the old frame so it cannot go stale.
        videos_delete_thumb((string) $existing['file_path']);
    }
    $status = $action === 'publish' ? 'published' : ($action === 'keep' && $existing ? $existing['status'] : 'draft');
    $now = now_mysql();

    if ($existing === null) {
        $st = $pdo->prepare('INSERT INTO gallery_videos
            (kind, title, description, category, event_date, file_path, original_filename, mime_type, size_bytes,
             status, published_at, created_by, updated_by)
            VALUES (?,?,?,?,?,?,?,?,?,?,?,?,?)');
        $st->execute([$clean['kind'], $clean['title'], $clean['description'], $clean['category'], $clean['event_date'],
            $publicPath, $upload['name'], $upload['mime'], $upload['size'],
            $status, $status === 'published' ? $now : null, $userId, $userId]);
        $newId = (int) $pdo->lastInsertId();
        audit_log('VIDEO_CREATE', 'gallery_videos', 'Video uploaded: ' . $clean['title'] . " ($status)", 'success', $userId, $newId);
        return ['ok' => true, 'errors' => [], 'id' => $newId];
    }

    $publishedAt = $existing['published_at'];
    if ($status === 'published' && $publishedAt === null) $publishedAt = $now;
    if ($status === 'draft') $publishedAt = null;
    $st = $pdo->prepare('UPDATE gallery_videos SET kind=?, title=?, description=?, category=?, event_date=?,
        file_path=COALESCE(?, file_path), original_filename=COALESCE(?, original_filename),
        mime_type=COALESCE(?, mime_type), size_bytes=COALESCE(?, size_bytes),
        status=?, published_at=?, updated_by=? WHERE id=?');
    $st->execute([$clean['kind'], $clean['title'], $clean['description'], $clean['category'], $clean['event_date'],
        $publicPath, $upload['name'] ?? null, $upload['mime'] ?? null, $upload['size'] ?? null,
        $status, $publishedAt, $userId, $existing['id']]);
    if ($publicPath !== null && $existing['file_path']) {
        $old = videos_disk_path((string) $existing['file_path']);
        if ($old && is_file($old)) @unlink($old);
    }
    audit_log('VIDEO_UPDATE', 'gallery_videos', 'Video updated: ' . $clean['title'] . " ($status)", 'success', $userId, (int) $existing['id']);
    return ['ok' => true, 'errors' => [], 'id' => (int) $existing['id']];
}

/** Change status for approve / unpublish / archive. */
function videos_set_status(int $id, string $status, int $userId): bool {
    $st = db()->prepare("UPDATE gallery_videos SET status=?, published_at = CASE WHEN ?='published' THEN COALESCE(published_at, NOW()) ELSE NULL END, updated_by=? WHERE id=? AND deleted_at IS NULL");
    $st->execute([$status, $status, $userId, $id]);
    $ok = $st->rowCount() > 0;
    if ($ok) audit_log('VIDEO_STATUS', 'gallery_videos', "Video #$id set to $status", 'success', $userId, $id);
    return $ok;
}

/** Soft delete (files stay on disk so an admin can restore the row). */
function videos_soft_delete(int $id, int $userId): bool {
    $st = db()->prepare('UPDATE gallery_videos SET deleted_at=NOW(), deleted_by=? WHERE id=? AND deleted_at IS NULL');
    $st->execute([$userId, $id]);
    $ok = $st->rowCount() > 0;
    if ($ok) audit_log('VIDEO_DELETE', 'gallery_videos', "Video #$id deleted", 'success', $userId, $id);
    return $ok;
}

function videos_get(int $id): ?array {
    $st = db()->prepare('SELECT * FROM gallery_videos WHERE id = ? AND deleted_at IS NULL');
    $st->execute([$id]);
    return $st->fetch() ?: null;
}

/** Admin list with optional status filter and search. */
function videos_admin_list(string $status, string $q): array {
    $where = ['deleted_at IS NULL']; $args = [];
    if (in_array($status, ['draft', 'published', 'archived'], true)) { $where[] = 'status = ?'; $args[] = $status; }
    if ($q !== '') { $where[] = '(title LIKE ? OR category LIKE ?)'; $args[] = "%$q%"; $args[] = "%$q%"; }
    $st = db()->prepare('SELECT * FROM gallery_videos WHERE ' . implode(' AND ', $where) . ' ORDER BY created_at DESC, id DESC LIMIT 200');
    $st->execute($args);
    return $st->fetchAll();
}

/** Public list: approved, not deleted. */
function videos_public_list(): array {
    $st = db()->query("SELECT id, kind, title, description, category, event_date, file_path, mime_type, size_bytes, published_at
        FROM gallery_videos WHERE status = 'published' AND deleted_at IS NULL
        ORDER BY COALESCE(event_date, DATE(published_at)) DESC, id DESC");
    return $st->fetchAll();
}

function videos_fmt_size(int $bytes): string {
    if ($bytes >= 1048576) return number_format($bytes / 1048576, 1) . ' MB';
    return max(1, (int) round($bytes / 1024)) . ' KB';
}
