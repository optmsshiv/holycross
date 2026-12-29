<?php
/**
 * HOLY CROSS GIRLS SCHOOL CMS - content module engine (Stage 10)
 * One config-driven engine for news / events / notices / circulars:
 * validation, slugs, publishing workflow, soft delete, admin lists,
 * public visibility rules and the renderer data mapping.
 *
 * Publishing workflow (brief): auth → permission → CSRF (endpoint) →
 * validate → status/published_at → save → audit → success only after
 * the DB commit. Permission slugs are the Stage 8 seeds ({mod}.view /
 * .create / .edit / .delete / .publish). Menu hiding is NOT security:
 * every endpoint calls require_permission() itself.
 */
declare(strict_types=1);
require_once __DIR__ . '/settings.php';      // db()
require_once __DIR__ . '/sanitize.php';
require_once __DIR__ . '/validation.php';
require_once __DIR__ . '/audit.php';
require_once __DIR__ . '/permissions.php';

/* ------------------------------------------------------------------ *
 * MODULE CONFIGURATION
 * ------------------------------------------------------------------ */
function cms_modules(): array {
    static $m = null;
    if ($m !== null) return $m;
    $m = [
        'news' => [
            'table' => 'news', 'label' => 'News', 'one' => 'news article',
            'audit' => 'NEWS', 'perm' => 'news',
            'categories' => ['School News', 'Academic', 'Student Life', 'Achievements', 'Events', 'Announcements'],
            'image_field' => 'featured_image', 'attachment_field' => null,
            'search' => ['title', 'excerpt', 'category'],
            'has_author' => true, 'has_seo' => true,
            'date_field' => null,
        ],
        'events' => [
            'table' => 'events', 'label' => 'Events', 'one' => 'event',
            'audit' => 'EVENT', 'perm' => 'events',
            'categories' => ['Academic', 'Celebrations', 'Community', 'Cultural', 'Sports'],
            'image_field' => 'featured_image', 'attachment_field' => null,
            'search' => ['title', 'location', 'category'],
            'has_author' => false, 'has_seo' => true,
            'date_field' => 'event_date',
        ],
        'notices' => [
            'table' => 'notices', 'label' => 'Notices', 'one' => 'notice',
            'audit' => 'NOTICE', 'perm' => 'notices',
            'categories' => notice_types(),
            'image_field' => null, 'attachment_field' => 'attachment',
            'search' => ['title', 'notice_type'],
            'has_author' => false, 'has_seo' => false,
            'date_field' => null,
            'has_category' => false, 'type_field' => 'notice_type',
        ],
        'circulars' => [
            'table' => 'circulars', 'label' => 'Circulars', 'one' => 'circular',
            'audit' => 'CIRCULAR', 'perm' => 'circulars',
            'categories' => ['Academic', 'Administration', 'Admissions', 'Examination', 'General'],
            'image_field' => null, 'attachment_field' => 'attachment',
            'search' => ['title', 'circular_number', 'category'],
            'has_author' => false, 'has_seo' => false,
            'date_field' => 'issued_date',
        ],
        'gallery' => [
            'table' => 'gallery_albums', 'label' => 'Gallery', 'one' => 'album',
            'audit' => 'GALLERY_ALBUM', 'perm' => 'gallery',
            'categories' => gallery_categories(),
            'image_field' => 'cover_image', 'attachment_field' => null,
            'search' => ['title', 'category'],
            'has_author' => false, 'has_seo' => false,
            'date_field' => 'event_date',
            'allow_scheduled' => false, 'has_content' => false,
        ],
        'downloads' => [
            'table' => 'downloads', 'label' => 'Downloads', 'one' => 'document',
            'audit' => 'DOWNLOAD', 'perm' => 'downloads',
            'categories' => download_categories(),
            'image_field' => null, 'attachment_field' => 'file_path',
            'attachment_name_field' => 'original_filename',
            'attachment_required' => true, 'attachment_not_null' => true,
            'search' => ['title', 'description', 'category'],
            'has_author' => false, 'has_seo' => false,
            'date_field' => null,
            'allow_scheduled' => false, 'has_content' => false,
        ],
        'achievements' => [
            'table' => 'achievements', 'label' => 'Achievements', 'one' => 'achievement',
            'audit' => 'ACHIEVEMENT', 'perm' => 'achievements',
            'categories' => achievement_categories(),
            'image_field' => 'featured_image', 'attachment_field' => null,
            'search' => ['title', 'student_name', 'team_name'],
            'has_author' => false, 'has_seo' => false,
            'date_field' => 'achievement_date',
            'allow_scheduled' => false, 'type_field' => 'achievement_type',
        ],
    ];
    return $m;
}

function cms_module(string $key): array {
    $mods = cms_modules();
    if (!isset($mods[$key])) throw new InvalidArgumentException('Unknown CMS module.');
    return $mods[$key] + ['key' => $key];
}

/** Notice types are configurable here (brief: extensible). */
function notice_types(): array {
    return ['General', 'Academic', 'Admissions', 'Examination', 'Holiday', 'Important', 'Circular'];
}

/** Gallery album categories (Stage 11, configurable). */
function gallery_categories(): array {
    return ['School Events', 'Annual Function', 'Sports', 'Cultural Activities',
            'Academic Activities', 'Celebrations', 'Campus', 'Other'];
}

/** Download categories (Stage 11, configurable). */
function download_categories(): array {
    return ['Admission', 'Academic', 'Examination', 'Circular', 'Notice',
            'CBSE', 'Forms', 'Policies', 'School Information', 'Other'];
}

/** Document extensions the downloads module accepts. */
function download_extensions(): array {
    return ['pdf', 'doc', 'docx', 'xls', 'xlsx'];
}

/** Achievement types (Stage 11, configurable). */
function achievement_types(): array {
    return ['Academic', 'Sports', 'Cultural', 'Competition', 'Leadership', 'School Recognition', 'Other'];
}

/** Achievement filter categories - must match the public page's filter options. */
function achievement_categories(): array {
    return ['Academic', 'Sports', 'Cultural', 'Leadership', 'Community', 'Competition'];
}

/** Map a validated /media/ URL to its file on disk (outside the docroot). */
function cms_media_disk_path(string $url): ?string {
    if (!preg_match('#^/media/(images|documents)/(\\d{4})/(\\d{2})/([a-f0-9]{32}\\.[a-z0-9]{1,10})$#', $url, $m)) return null;
    return VAR_DIR . '/uploads/' . $m[1] . '/' . $m[2] . '/' . $m[3] . '/' . $m[4];
}

/** Human-readable file size for public listings. */
function cms_fmt_bytes(int|float $n): string {
    $n = (int) $n;
    if ($n >= 1048576) return rtrim(rtrim(number_format($n / 1048576, 1, '.', ''), '0'), '.') . ' MB';
    if ($n >= 1024) return round($n / 1024) . ' KB';
    return max($n, 0) . ' B';
}

/* ------------------------------------------------------------------ *
 * SLUGS (central helper)
 * ------------------------------------------------------------------ */
function slugify(string $s): string {
    $s = strtolower(trim($s));
    $s = preg_replace('/[^a-z0-9]+/u', '-', $s);
    $s = trim(preg_replace('/-+/', '-', $s), '-');
    return mb_substr($s, 0, 180);
}

/** Unique within the table (soft-deleted rows keep their slugs). */
function unique_slug(string $table, string $base, ?int $ignoreId = null): string {
    $base = $base !== '' ? $base : 'item';
    $slug = $base; $i = 2;
    while (true) {
        $sql = "SELECT COUNT(*) FROM `$table` WHERE slug = ?" . ($ignoreId ? " AND id <> ?" : "");
        $st = db()->prepare($sql);
        $st->execute($ignoreId ? [$slug, $ignoreId] : [$slug]);
        if ((int) $st->fetchColumn() === 0) return $slug;
        $slug = $base . '-' . $i++;
        if ($i > 500) return $base . '-' . bin2hex(random_bytes(3));
    }
}

/** Scalar-safe string read (arrays/objects in JSON never cast silently). */
function cms_str(array $in, string $key, int $max = 255): string {
    $v = $in[$key] ?? '';
    if (!is_string($v) && !is_numeric($v)) return '';
    return mb_substr(trim((string) $v), 0, $max);
}

/* ------------------------------------------------------------------ *
 * VALIDATION + SAVE
 * ------------------------------------------------------------------ */
/**
 * Validate + persist. $in is the request payload; $user the actor.
 * $id null → create. Returns ['id'=>int,'errors'=>[],'status'=>string].
 * Permissions: create/edit checked by the CALLER endpoint; this engine
 * enforces the publish-permission for public-affecting statuses.
 */
function cms_save(string $module, array $in, array $user, ?int $id): array {
    $mod = cms_module($module);
    $table = $mod['table'];
    $errors = [];
    $fail = fn(array $e): array => ['id' => 0, 'errors' => $e, 'status' => ''];

    $existing = null;
    if ($id !== null) {
        $st = db()->prepare("SELECT * FROM `$table` WHERE id = ? AND deleted_at IS NULL");
        $st->execute([$id]);
        $existing = $st->fetch();
        if (!$existing) return $fail(['id' => 'Record not found.']);
    }

    /* ---- intent → status ---- */
    $intent = input_str($in, 'intent', 10);
    $status = input_str($in, 'status', 12);
    $allowedStatuses = ($mod['allow_scheduled'] ?? true)
        ? ['draft', 'published', 'scheduled', 'archived']
        : ['draft', 'published', 'archived'];
    if (!v_in($status, $allowedStatuses)) $status = 'draft';
    if ($intent === 'draft')    $status = 'draft';
    if ($intent === 'publish')  $status = ($status === 'scheduled' && in_array('scheduled', $allowedStatuses, true)) ? 'scheduled' : 'published';
    if ($intent === 'archive')  $status = 'archived';
    if ($intent !== '' && !v_in($intent, ['draft', 'publish', 'archive'])) {
        $errors['intent'] = 'Invalid save intent.';
    }
    // Status TRANSITIONS into/out of public states require {mod}.publish.
    // Keeping an already-published item published while editing its fields
    // only needs {mod}.edit (checked by the endpoint).
    $transition = !$existing || $existing['status'] !== $status;
    $publicStates = ['published', 'scheduled', 'archived'];
    if ($transition && (in_array($status, $publicStates, true)
            || ($existing && in_array($existing['status'], $publicStates, true)))) {
        if (!has_permission((int) $user['id'], $mod['perm'] . '.publish')) {
            return $fail(['status' => 'Your role cannot change the publication status of ' . $mod['label'] . '.']);
        }
    }

    /* ---- common fields ---- */
    $title = sanitize_text(input_str($in, 'title', 250), 190);
    if (!v_required($title) || mb_strlen($title) < 3) $errors['title'] = 'Title is required (min 3 characters).';

    $slugIn = slugify(input_str($in, 'slug', 200));
    if ($slugIn === '' && $title !== '') $slugIn = slugify($title);
    if ($slugIn === '') $errors['slug'] = 'Slug could not be generated — edit it manually.';
    // published items keep their slug unless explicitly changed
    if ($existing && $existing['status'] === 'published' && $slugIn !== '' && $slugIn !== $existing['slug'] && input_str($in, 'slug', 200) === '') {
        $slugIn = $existing['slug'];
    }

    $content = sanitize_html(cms_str($in, 'content', 400000));
    if (mb_strlen($content) > 200000) $errors['content'] = 'Content is too long (max ~200 KB).';

    $category = '';
    if ($module !== 'notices') {
        $category = input_str($in, $module === 'circulars' ? 'category' : 'category', 60);
        if ($category !== '' && !in_array($category, $mod['categories'], true)) {
            $errors['category'] = 'Choose a valid category.';
        }
    }

    /* ---- publish date ---- */
    $publishedAt = null;
    $pubIn = trim(input_str($in, 'publish_date', 40));
    if ($pubIn !== '') {
        $pubIn = str_replace('T', ' ', $pubIn);
        if (strlen($pubIn) === 10) $pubIn .= ' 00:00:00';   // plain date input
        if (strlen($pubIn) === 16) $pubIn .= ':00';
        $d = DateTime::createFromFormat('Y-m-d H:i:s', $pubIn);
        if (!$d) $errors['publish_date'] = 'Invalid publish date/time.';
        else $publishedAt = $d->format('Y-m-d H:i:s');
    }
    if ($existing && $pubIn === '' && !empty($existing['published_at'])) {
        $publishedAt = $existing['published_at'];   // keep the original publish timestamp
    }
    if (in_array($status, ['published', 'scheduled'], true) && $publishedAt === null) {
        if ($status === 'published') $publishedAt = now_mysql();     // publish now
        else $errors['publish_date'] = 'Scheduled items need a future publish date.';
    }
    if ($status === 'scheduled' && $publishedAt !== null && $publishedAt <= now_mysql()) {
        $errors['publish_date'] = 'Scheduled publish time must be in the future (use Publish for immediate release).';
    }

    /* ---- media paths (must come from our own upload endpoint) ---- */
    $mediaOk = function (?string $p): bool {
        return $p === null || $p === ''
            || (bool) preg_match('#^/media/(images|documents)/\d{4}/\d{2}/[a-f0-9]{32}\.[a-z0-9]{1,10}$#', $p);
    };
    $featured = $mod['image_field'] ? input_str($in, $mod['image_field'], 255) : '';
    if (!$mediaOk($featured !== '' ? $featured : null)) $errors[$mod['image_field'] ?? 'image'] = 'Invalid image reference. Upload the image first.';
    $attachment = ''; $attachmentName = null;
    if ($mod['attachment_field']) {
        $attachment = input_str($in, $mod['attachment_field'], 255);
        if (!$mediaOk($attachment !== '' ? $attachment : null)) $errors[$mod['attachment_field']] = 'Invalid file reference. Upload the file first.';
        $nameField = $mod['attachment_name_field'] ?? 'attachment_name';
        $attachmentName = input_str($in, $nameField, 190) ?: null;
        // admin.js stores the uploaded filename under {field}_name
        if ($attachmentName === null) $attachmentName = input_str($in, $mod['attachment_field'] . '_name', 190) ?: null;
    }

    /* ---- module-specific ---- */
    $extra = [];
    if ($module === 'news') {
        $raw = isset($in['excerpt']) ? $in['excerpt'] : ($in['summary'] ?? '');
        $extra['excerpt'] = sanitize_text(is_scalar($raw) ? (string) $raw : '', 300);
    }
    if ($module === 'events') {
        $raw = isset($in['short_description']) ? $in['short_description'] : ($in['summary'] ?? '');
        $extra['short_description'] = sanitize_text(is_scalar($raw) ? (string) $raw : '', 300);
        $ed = input_str($in, 'event_date', 20);
        $d = DateTime::createFromFormat('Y-m-d', $ed);
        if (!$d || $d->format('Y-m-d') !== $ed) $errors['event_date'] = 'Event date is required (YYYY-MM-DD).';
        else $extra['event_date'] = $ed;
        $stt = input_str($in, 'start_time', 10); $ent = input_str($in, 'end_time', 10);
        if ($stt !== '' && !preg_match('/^([01]\d|2[0-3]):[0-5]\d$/', $stt)) $errors['start_time'] = 'Invalid start time.';
        if ($ent !== '' && !preg_match('/^([01]\d|2[0-3]):[0-5]\d$/', $ent)) $errors['end_time'] = 'Invalid end time.';
        if ($stt !== '' && $ent !== '' && $ent <= $stt) $errors['end_time'] = 'End time must be after the start time.';
        $extra['start_time'] = $stt !== '' ? $stt . ':00' : null;
        $extra['end_time']   = $ent !== '' ? $ent . ':00' : null;
        $extra['location'] = sanitize_text(input_str($in, 'location', 160), 160);
        if (!v_required($extra['location'])) $errors['location'] = 'Location is required (or "Online").';
    }
    if ($module === 'notices') {
        $nt = input_str($in, 'notice_type', 30);
        if (!in_array($nt, notice_types(), true)) $errors['notice_type'] = 'Choose a valid notice type.';
        $extra['notice_type'] = $nt ?: 'General';
        $ex = input_str($in, 'expiry_date', 20);
        if ($ex !== '') {
            $d = DateTime::createFromFormat('Y-m-d', $ex);
            if (!$d || $d->format('Y-m-d') !== $ex) $errors['expiry_date'] = 'Invalid expiry date.';
            else $extra['expiry_date'] = $ex;
        } else $extra['expiry_date'] = null;
        if (!empty($extra['expiry_date']) && $publishedAt && $extra['expiry_date'] < substr($publishedAt, 0, 10)) {
            $errors['expiry_date'] = 'Expiry date cannot be earlier than the publication date.';
        }
    }
    if ($module === 'circulars') {
        $extra['circular_number'] = sanitize_text(input_str($in, 'circular_number', 60), 60) ?: null;
        $raw = isset($in['description']) ? $in['description'] : ($in['summary'] ?? '');
        $extra['description'] = sanitize_text(is_scalar($raw) ? (string) $raw : '', 300);
        $isd = input_str($in, 'issued_date', 20);
        $d = DateTime::createFromFormat('Y-m-d', $isd);
        if (!$d || $d->format('Y-m-d') !== $isd) $errors['issued_date'] = 'Issued date is required (YYYY-MM-DD).';
        else $extra['issued_date'] = $isd;
    }

    if ($module === 'gallery') {
        $raw = $in['description'] ?? '';
        $extra['description'] = sanitize_text(is_scalar($raw) ? (string) $raw : '', 500);
        $ed = input_str($in, 'event_date', 20);
        if ($ed !== '') {
            $d = DateTime::createFromFormat('Y-m-d', $ed);
            if (!$d || $d->format('Y-m-d') !== $ed) $errors['event_date'] = 'Invalid event date.';
            else $extra['event_date'] = $ed;
        } else $extra['event_date'] = null;
    }
    if ($module === 'downloads') {
        $raw = isset($in['description']) ? $in['description'] : ($in['summary'] ?? '');
        $extra['description'] = sanitize_text(is_scalar($raw) ? (string) $raw : '', 300);
        // keep the stored file when the form did not replace it
        $existingPath = (string) ($existing['file_path'] ?? '');
        if ($attachment === '' && $existingPath !== '') {
            $attachment = $existingPath;
            $attachmentName = $attachmentName ?: ((string) ($existing['original_filename'] ?? '') ?: null);
        }
        if ($attachment === '') {
            $errors['file_path'] = 'Upload the document file.';
        } else {
            $disk = cms_media_disk_path($attachment);
            if (!$disk || !is_file($disk)) $errors['file_path'] = 'The stored file could not be verified. Please upload it again.';
            else {
                $ext = strtoupper(pathinfo($disk, PATHINFO_EXTENSION));
                if (!in_array(strtolower($ext), download_extensions(), true)) {
                    $errors['file_path'] = 'Supported formats: PDF, DOC, DOCX, XLS, XLSX.';
                }
                $extra['file_type'] = $ext;
                $extra['file_size'] = (int) filesize($disk);
            }
        }
    }
    if ($module === 'achievements') {
        $raw = isset($in['description']) ? $in['description'] : ($in['summary'] ?? '');
        $extra['description'] = sanitize_text(is_scalar($raw) ? (string) $raw : '', 300);
        $at = input_str($in, 'achievement_type', 40);
        if (!in_array($at, achievement_types(), true)) $errors['achievement_type'] = 'Choose a valid achievement type.';
        $extra['achievement_type'] = $at;
        $ad = input_str($in, 'achievement_date', 20);
        $d = DateTime::createFromFormat('Y-m-d', $ad);
        if (!$d || $d->format('Y-m-d') !== $ad) $errors['achievement_date'] = 'Achievement date is required (YYYY-MM-DD).';
        else $extra['achievement_date'] = $ad;
        // student details are optional by design (privacy) - never required
        $extra['student_name']  = sanitize_text(input_str($in, 'student_name', 120), 120);
        $extra['student_class'] = sanitize_text(input_str($in, 'student_class', 40), 40);
        $extra['team_name']     = sanitize_text(input_str($in, 'team_name', 120), 120);
    }

    /* ---- SEO (news + events) ---- */
    if ($mod['has_seo']) {
        $extra['seo_title'] = sanitize_text(input_str($in, 'seo_title', 200), 190);
        $extra['seo_description'] = sanitize_text(input_str($in, 'seo_description', 300), 255);
    }

    if ($errors) return $fail($errors);

    $slug = unique_slug($table, $slugIn, $existing['id'] ?? null);
    $uid = (int) $user['id'];

    $row = array_merge([
        'title' => $title, 'slug' => $slug,
        'status' => $status, 'published_at' => $publishedAt,
        'updated_by' => $uid,
    ],
        ($mod['has_content'] ?? true) ? ['content' => $content] : [],
        $module === 'notices' ? [] : ['category' => $category],
        $extra);
    if ($mod['image_field'])     $row[$mod['image_field']] = $featured !== '' ? $featured : null;
    if ($mod['attachment_field']) {
        $notNull = (bool) ($mod['attachment_not_null'] ?? false);
        $nameField = $mod['attachment_name_field'] ?? 'attachment_name';
        $row[$mod['attachment_field']] = $attachment !== '' ? $attachment : ($notNull ? '' : null);
        $row[$nameField] = $attachmentName ?: ($notNull ? '' : null);
    }

    if ($existing) {
        $sets = []; $args = [];
        foreach ($row as $k => $v) { $sets[] = "`$k` = ?"; $args[] = $v; }
        $args[] = (int) $existing['id'];
        $st = db()->prepare("UPDATE `$table` SET " . implode(', ', $sets) . " WHERE id = ?");
        $st->execute($args);
        $newId = (int) $existing['id'];
    } else {
        $row['created_by'] = $uid;
        if ($mod['has_author'] && $module === 'news') $row['author_id'] = $uid;
        $cols = array_keys($row);
        $st = db()->prepare("INSERT INTO `$table` (`" . implode('`,`', $cols) . '`) VALUES (' . rtrim(str_repeat('?,', count($cols)), ',') . ')');
        $st->execute(array_values($row));
        $newId = (int) db()->lastInsertId();
    }

    /* ---- audit ---- */
    $A = $mod['audit'];
    $oldStatus = $existing['status'] ?? null;
    if (!$existing) {
        audit_log($A . '_CREATED', $module, ucfirst($mod['one']) . ' created: "' . $title . '" (status ' . $status . ').', 'success', $uid, $newId);
        if ($status === 'published') audit_log($A . '_PUBLISHED', $module, ucfirst($mod['one']) . ' published: "' . $title . '".', 'success', $uid, $newId);
    } else {
        audit_log($A . '_UPDATED', $module, ucfirst($mod['one']) . ' updated: "' . $title . '".', 'success', $uid, $newId);
        if ($status !== $oldStatus) {
            if ($status === 'published' && $oldStatus !== 'published')      audit_log($A . '_PUBLISHED', $module, '"' . $title . '" published.', 'success', $uid, $newId);
            elseif ($status === 'draft' && $oldStatus === 'published')      audit_log($A . '_UNPUBLISHED', $module, '"' . $title . '" moved back to draft.', 'success', $uid, $newId);
            elseif ($status === 'archived' && $oldStatus !== 'archived')    audit_log($A . '_ARCHIVED', $module, '"' . $title . '" archived.', 'success', $uid, $newId);
        }
    }
    return ['id' => $newId, 'errors' => [], 'status' => $status, 'slug' => (string) ($row['slug'] ?? '')];
}

/** Soft delete. Requires {mod}.delete (checked by caller endpoint too). */
function cms_soft_delete(string $module, int $id, array $user): bool {
    $mod = cms_module($module);
    $st = db()->prepare("UPDATE `{$mod['table']}` SET deleted_at = ?, deleted_by = ? WHERE id = ? AND deleted_at IS NULL");
    $st->execute([now_mysql(), (int) $user['id'], $id]);
    if ($st->rowCount() === 0) return false;
    $st = db()->prepare("SELECT title FROM `{$mod['table']}` WHERE id = ?");
    $st->execute([$id]);
    $title = (string) $st->fetchColumn();
    audit_log($mod['audit'] . '_DELETED', $module, ucfirst($mod['one']) . ' deleted (soft): "' . $title . '".', 'success', (int) $user['id'], $id);
    return true;
}

/**
 * Status transition (publish / unpublish / archive / unarchive) with
 * permission + audit. Any public-visibility change requires {mod}.publish.
 */
function cms_set_status(string $module, int $id, string $status, array $user): array {
    $mod = cms_module($module);
    $allowedStatuses = ($mod['allow_scheduled'] ?? true)
        ? ['draft', 'published', 'scheduled', 'archived']
        : ['draft', 'published', 'archived'];
    if (!v_in($status, $allowedStatuses)) {
        return ['ok' => false, 'error' => 'Invalid status.'];
    }
    $row = cms_get($module, $id);
    if (!$row) return ['ok' => false, 'error' => 'Record not found.'];
    if ($row['status'] === $status) return ['ok' => true, 'message' => 'Status unchanged.'];

    if (!has_permission((int) $user['id'], $mod['perm'] . '.publish')) {
        return ['ok' => false, 'error' => 'Your role cannot change publication status.'];
    }
    $publishedAt = $row['published_at'];
    if ($status === 'published' && !$publishedAt) $publishedAt = now_mysql();
    if (in_array($status, ['published', 'scheduled'], true) && !$publishedAt) {
        return ['ok' => false, 'error' => 'This record needs a publish date first.'];
    }
    $st = db()->prepare("UPDATE `{$mod['table']}` SET status = ?, published_at = ?, updated_by = ? WHERE id = ?");
    $st->execute([$status, $publishedAt, (int) $user['id'], $id]);

    $A = $mod['audit'];
    $action = match (true) {
        $status === 'published'                      => $A . '_PUBLISHED',
        $status === 'draft' && $row['status'] === 'published' => $A . '_UNPUBLISHED',
        $status === 'archived'                       => $A . '_ARCHIVED',
        default                                      => $A . '_UPDATED',
    };
    $verb = ['draft' => 'moved to draft', 'published' => 'published', 'scheduled' => 'scheduled', 'archived' => 'archived'][$status];
    audit_log($action, $module, '"' . $row['title'] . '" ' . $verb . '.', 'success', (int) $user['id'], $id);
    return ['ok' => true, 'message' => ucfirst($mod['one']) . ' ' . $verb . '.'];
}

/* ------------------------------------------------------------------ *
 * QUERIES
 * ------------------------------------------------------------------ */
/** Fetch one record for ADMIN use (any status, not soft-deleted). */
function cms_get(string $module, int $id): ?array {
    $mod = cms_module($module);
    $st = db()->prepare("SELECT * FROM `{$mod['table']}` WHERE id = ? AND deleted_at IS NULL");
    $st->execute([$id]);
    $row = $st->fetch();
    return $row ?: null;
}

/**
 * PUBLIC visibility rule (brief): not deleted, status published or
 * scheduled-with-time-reached, notices additionally not expired.
 * published_at <= now uses the application timezone (now_mysql()).
 */
function cms_public_where(string $module): string {
    $w = "t.deleted_at IS NULL AND t.status IN ('published','scheduled') AND t.published_at IS NOT NULL AND t.published_at <= ?";
    if ($module === 'notices') $w .= " AND (t.expiry_date IS NULL OR t.expiry_date >= CURDATE())";
    return $w;
}

/** All publicly visible rows, newest first (feeds the public data layer). */
function cms_public_items(string $module): array {
    $mod = cms_module($module);
    $order = match ($module) {
        'events'       => 'event_date ASC, id ASC',
        'circulars'    => 'issued_date DESC, id DESC',
        'gallery'      => '(event_date IS NULL) ASC, event_date DESC, id DESC',
        'achievements' => 'achievement_date DESC, id DESC',
        default        => 'published_at DESC, id DESC',
    };
    if ($module === 'events') {
        // upcoming first, then most recent past
        $order = '(event_date >= CURDATE()) DESC, ABS(DATEDIFF(event_date, CURDATE())) ASC, id DESC';
    }
    $join = $mod['has_author'] ? ' LEFT JOIN users u ON u.id = t.author_id' : '';
    $sel  = $mod['has_author'] ? 't.*, u.name AS author_name' : 't.*';
    $st = db()->prepare("SELECT $sel FROM `{$mod['table']}` t$join WHERE " . cms_public_where($module) . " ORDER BY $order LIMIT 200");
    $st->execute([now_mysql()]);
    return $st->fetchAll();
}

/** One publicly visible row by slug (detail pages) or null. */
function cms_public_find(string $module, string $slug): ?array {
    $mod = cms_module($module);
    $st = db()->prepare("SELECT t.* FROM `{$mod['table']}` t WHERE t.slug = ? AND " . cms_public_where($module) . ' LIMIT 1');
    $st->execute([$slug, now_mysql()]);
    $row = $st->fetch();
    return $row ?: null;
}

/**
 * Admin listing with server-side search/filters/pagination.
 * $f keys: q, status, category, type, from, to, when (upcoming|past|active|expired), page, per_page.
 * Returns ['rows', 'pagination'] — queries stay out of presentation.
 */
function cms_admin_list(string $module, array $f): array {
    $mod = cms_module($module);
    $table = $mod['table'];
    $where = ['t.deleted_at IS NULL']; $args = [];

    $q = trim((string) ($f['q'] ?? ''));
    if ($q !== '') {
        $like = '%' . addcslashes(mb_substr($q, 0, 80), '%_') . '%';
        $cols = $mod['search'];
        $where[] = '(' . implode(' OR ', array_map(fn($c) => "t.`$c` LIKE ?", $cols)) . ')';
        foreach ($cols as $_) $args[] = $like;
    }
    $status = (string) ($f['status'] ?? '');
    if ($status !== '' && v_in($status, ['draft', 'published', 'scheduled', 'archived'])) {
        $where[] = 't.status = ?'; $args[] = $status;
    }
    if ($mod['has_category'] ?? true) {
        $cat = (string) ($f['category'] ?? '');
        if ($cat !== '' && in_array($cat, $mod['categories'], true)) { $where[] = 't.category = ?'; $args[] = $cat; }
    }
    if (!empty($mod['type_field'])) {
        $type = (string) ($f['type'] ?? '');
        $typeOpts = $mod['type_field'] === 'notice_type' ? notice_types() : achievement_types();
        if ($type !== '' && in_array($type, $typeOpts, true)) { $where[] = 't.`' . $mod['type_field'] . '` = ?'; $args[] = $type; }
    }
    if ($module === 'notices') {
        $when = (string) ($f['when'] ?? '');
        if ($when === 'active')  { $where[] = '(t.expiry_date IS NULL OR t.expiry_date >= CURDATE())'; }
        if ($when === 'expired') { $where[] = '(t.expiry_date IS NOT NULL AND t.expiry_date < CURDATE())'; }
    }
    if ($module === 'downloads') {
        $ft = strtolower((string) ($f['ftype'] ?? ''));
        if ($ft !== '' && in_array($ft, download_extensions(), true)) { $where[] = 'LOWER(t.file_type) = ?'; $args[] = $ft; }
    }
    if ($module === 'events') {
        $when = (string) ($f['when'] ?? '');
        if ($when === 'upcoming') $where[] = 't.event_date >= CURDATE()';
        if ($when === 'past')     $where[] = 't.event_date < CURDATE()';
    }
    $dateCol = match ($module) {
        'events', 'gallery' => 'event_date',
        'circulars'         => 'issued_date',
        'achievements'      => 'achievement_date',
        default             => 'published_at',
    };
    $from = (string) ($f['from'] ?? ''); $to = (string) ($f['to'] ?? '');
    if ($from !== '' && preg_match('/^\d{4}-\d{2}-\d{2}$/', $from)) { $where[] = "DATE(t.`$dateCol`) >= ?"; $args[] = $from; }
    if ($to   !== '' && preg_match('/^\d{4}-\d{2}-\d{2}$/', $to))   { $where[] = "DATE(t.`$dateCol`) <= ?"; $args[] = $to; }

    $whereSql = 'WHERE ' . implode(' AND ', $where);
    $st = db()->prepare("SELECT COUNT(*) FROM `$table` t $whereSql");
    $st->execute($args);
    $total = (int) $st->fetchColumn();
    $pg = paginate((int) ($f['page'] ?? 1), (int) ($f['per_page'] ?? 12), $total);

    $order = match ($module) {
        'events'       => 't.event_date DESC, t.id DESC',
        'circulars'    => 't.issued_date DESC, t.id DESC',
        'gallery'      => '(t.event_date IS NULL) ASC, t.event_date DESC, t.id DESC',
        'achievements' => 't.achievement_date DESC, t.id DESC',
        default        => 't.updated_at DESC, t.id DESC',
    };
    $selExtra = $module === 'gallery'
        ? ', (SELECT COUNT(*) FROM gallery_images gi WHERE gi.album_id = t.id AND gi.deleted_at IS NULL) AS image_count'
        : '';
    $st = db()->prepare("SELECT t.*, u1.name AS author_name, u2.name AS created_by_name$selExtra
                         FROM `$table` t
                         LEFT JOIN users u1 ON u1.id = t." . ($mod['has_author'] ? 'author_id' : 'created_by') . "
                         LEFT JOIN users u2 ON u2.id = t.created_by
                         $whereSql ORDER BY $order LIMIT {$pg['per_page']} OFFSET {$pg['offset']}");
    $st->execute($args);
    return ['rows' => $st->fetchAll(), 'pagination' => $pg];
}

/* ------------------------------------------------------------------ *
 * PUBLIC DATA MAPPING (window.HCGS_UPD renderer contract, Stage 5 JS)
 * ------------------------------------------------------------------ */
function cms_fmt_date(?string $mysqlDate, string $fmt = 'd M Y'): string {
    if (!$mysqlDate) return '';
    $t = strtotime((string) $mysqlDate);
    return $t ? date($fmt, $t) : '';
}

/** Publicly visible, published photos of one album (sorted). */
function gallery_public_photos(int $albumId): array {
    $st = db()->prepare("SELECT image_path, caption, alt_text FROM gallery_images
                         WHERE album_id = ? AND status = 'published' AND deleted_at IS NULL
                         ORDER BY sort_order ASC, id ASC");
    $st->execute([$albumId]);
    return array_map(fn(array $r): array => [
        'img' => (string) $r['image_path'],
        'cap' => (string) $r['caption'],
        'alt' => (string) $r['alt_text'],
    ], $st->fetchAll());
}

/** Map DB rows to the exact item shape updates.js expects. */
function cms_public_payload(string $module, array $rows, bool $withPhotos = false): array {
    $out = [];
    $photoCounts = [];
    if ($module === 'gallery' && $rows) {
        $ids = array_map('intval', array_column($rows, 'id'));
        $st = db()->prepare("SELECT album_id, COUNT(*) AS c FROM gallery_images
                             WHERE status = 'published' AND deleted_at IS NULL
                               AND album_id IN (" . implode(',', array_fill(0, count($ids), '?')) . ")
                             GROUP BY album_id");
        $st->execute($ids);
        foreach ($st->fetchAll() as $rr) $photoCounts[(int) $rr['album_id']] = (int) $rr['c'];
    }
    foreach ($rows as $r) {
        switch ($module) {
            case 'news':
                $out[] = [
                    'id' => $r['slug'], 'slug' => $r['slug'], 'title' => $r['title'],
                    'category' => $r['category'], 'excerpt' => $r['excerpt'],
                    'image' => $r['featured_image'] ?: 'news-feature.svg',
                    'published_date' => cms_fmt_date($r['published_at']),
                    'updated_date' => cms_fmt_date($r['updated_at']),
                    'author' => $r['author_name'] ?? 'School Staff',
                    'content' => $r['content'],
                    'seo_title' => $r['seo_title'], 'seo_description' => $r['seo_description'],
                    'featured' => false, 'status' => 'published',
                ];
                break;
            case 'events':
                $today = date('Y-m-d');
                $disp = $r['event_date'] > $today ? 'upcoming' : ($r['event_date'] === $today ? 'today' : 'completed');
                $time = $r['start_time'] ? date('h:i:s A', strtotime((string) $r['start_time'])) : '';
                if ($r['end_time']) $time .= ($time ? ' – ' : '') . date('h:i:s A', strtotime((string) $r['end_time']));
                $out[] = [
                    'id' => $r['slug'], 'slug' => $r['slug'], 'title' => $r['title'],
                    'category' => $r['category'], 'excerpt' => $r['short_description'],
                    'day' => date('d', strtotime((string) $r['event_date'])),
                    'mon' => date('M', strtotime((string) $r['event_date'])),
                    'year' => date('Y', strtotime((string) $r['event_date'])),
                    'time' => $time ?: '[Time]', 'location' => $r['location'],
                    'image' => $r['featured_image'] ?: '',
                    'content' => $r['content'],
                    'seo_title' => $r['seo_title'], 'seo_description' => $r['seo_description'],
                    'status' => $disp, 'featured' => false,
                ];
                break;
            case 'notices':
                $excerpt = sanitize_text(strip_tags((string) $r['content']), 160);
                $out[] = [
                    'id' => $r['slug'], 'slug' => $r['slug'], 'title' => $r['title'],
                    'category' => $r['notice_type'],
                    'published_date' => cms_fmt_date($r['published_at']),
                    'updated_date' => cms_fmt_date($r['updated_at']),
                    'excerpt' => $excerpt, 'content' => $r['content'],
                    'attachment' => $r['attachment_name'] ?: '',
                    'attachment_ext' => $r['attachment'] ? strtoupper(pathinfo($r['attachment'], PATHINFO_EXTENSION)) : 'PDF',
                    'download' => $r['attachment'] ?: '',
                    'pinned' => $r['notice_type'] === 'Important',
                    'is_new' => $r['published_at'] !== null && (time() - strtotime((string) $r['published_at'])) < 14 * 86400,
                    'status' => 'published',
                ];
                break;
            case 'circulars':
                $out[] = [
                    'id' => $r['slug'], 'slug' => $r['slug'],
                    'number' => $r['circular_number'] ?: '',
                    'title' => $r['title'], 'audience' => '', 'category' => $r['category'],
                    'date' => cms_fmt_date($r['issued_date']),
                    'description' => $r['description'], 'content' => $r['content'],
                    'attachment' => $r['attachment_name'] ?: '',
                    'attachment_ext' => $r['attachment'] ? strtoupper(pathinfo($r['attachment'], PATHINFO_EXTENSION)) : 'PDF',
                    'download' => $r['attachment'] ?: '',
                ];
                break;
            case 'gallery':
                $item = [
                    'id' => $r['slug'], 'slug' => $r['slug'], 'title' => $r['title'],
                    'category' => $r['category'],
                    'date' => $r['event_date'] ? cms_fmt_date($r['event_date']) : '',
                    'count' => (string) ($photoCounts[(int) $r['id']] ?? 0),
                    'cover' => $r['cover_image'] ?: '', 'cover_alt' => $r['title'],
                    'desc' => $r['description'],
                ];
                if ($withPhotos) $item['photos'] = gallery_public_photos((int) $r['id']);
                $out[] = $item;
                break;
            case 'downloads':
                $out[] = [
                    'id' => $r['slug'], 'slug' => $r['slug'], 'title' => $r['title'],
                    'category' => $r['category'], 'desc' => $r['description'],
                    'type' => strtoupper((string) $r['file_type']) ?: 'PDF',
                    'size' => cms_fmt_bytes((int) $r['file_size']),
                    'date' => cms_fmt_date($r['published_at']),
                    'download' => '/download/' . $r['slug'] . '/',
                    'available' => true,
                ];
                break;
            case 'achievements':
                $who = trim($r['student_name'] . ($r['student_class'] !== '' && $r['student_name'] !== '' ? ' (Class ' . $r['student_class'] . ')' : ''));
                if ($who === '') $who = (string) $r['team_name'];
                $out[] = [
                    'id' => $r['slug'], 'slug' => $r['slug'], 'title' => $r['title'],
                    'year' => $r['achievement_date'] ? date('Y', strtotime((string) $r['achievement_date'])) : '',
                    'who' => $who, 'category' => $r['category'],
                    'desc' => $r['description'], 'content' => $r['content'],
                    'image' => $r['featured_image'] ?: '',
                    'date' => cms_fmt_date($r['achievement_date']),
                    'featured' => false,
                ];
                break;
        }
    }
    // news: flag the newest visible item as featured (renderer highlight)
    if ($module === 'news' && $out) $out[0]['featured'] = true;
    if ($module === 'achievements' && $out) $out[0]['featured'] = true;
    if ($module === 'events') {
        foreach ($out as $i => $ev) { if ($ev['status'] === 'upcoming') { $out[$i]['featured'] = true; break; } }
    }
    return $out;
}

/** One non-deleted gallery image by id. */
function gallery_image_get(int $id): ?array {
    $st = db()->prepare('SELECT * FROM gallery_images WHERE id = ? AND deleted_at IS NULL');
    $st->execute([$id]);
    $row = $st->fetch();
    return $row ?: null;
}

/** Non-deleted image ids of an album in display order. */
function gallery_image_ids(int $albumId): array {
    $st = db()->prepare('SELECT id FROM gallery_images WHERE album_id = ? AND deleted_at IS NULL ORDER BY sort_order ASC, id ASC');
    $st->execute([$albumId]);
    return array_map('intval', array_column($st->fetchAll(), 'id'));
}

/** Renumber sort_order (0,10,20,…) for an album's images in the given order. */
function gallery_renumber(int $albumId, array $orderedIds, int $userId): void {
    db()->beginTransaction();
    try {
        $st = db()->prepare('UPDATE gallery_images SET sort_order = ?, updated_by = ? WHERE id = ? AND album_id = ? AND deleted_at IS NULL');
        foreach (array_values($orderedIds) as $i => $id) $st->execute([$i * 10, $userId, (int) $id, $albumId]);
        db()->commit();
    } catch (Throwable $e) {
        db()->rollBack();
        throw $e;
    }
}

/** Group a flat downloads payload into the public page's docsGroups shape. */
function cms_public_docs_groups(array $docs): array {
    $groups = [];
    foreach (download_categories() as $cat) $groups[$cat] = [];
    foreach ($docs as $d) {
        $cat = (string) ($d['category'] ?? '');
        if (!isset($groups[$cat])) $groups[$cat] = [];   // future categories still render
        $groups[$cat][] = $d;
    }
    $out = [];
    foreach ($groups as $cat => $items) {
        if ($items) $out[] = ['cat' => $cat, 'docs' => $items];
    }
    return $out;
}
