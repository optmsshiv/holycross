<?php
/**
 * HOLY CROSS GIRLS SCHOOL CMS - media library foundation (Step 4)
 * Business logic ONLY (no markup): scans the upload store outside the
 * docroot, maps every file to the content records that reference it,
 * identifies orphans (uploaded but unreferenced) and deletes them
 * safely. Presentation lives in admin/media/index.php; enforcement in
 * api/media/delete.php + api/media/cleanup.php (CSRF + media.delete).
 *
 * Reference columns (public /media/… URLs, soft-deleted rows INCLUDED
 * so a file can never be pulled out from under a recoverable record):
 *   news.featured_image, events.featured_image, notices.attachment,
 *   circulars.attachment, gallery_albums.cover_image,
 *   gallery_images.image_path, downloads.file_path,
 *   achievements.featured_image, users.profile_image
 */
declare(strict_types=1);
require_once __DIR__ . '/../config/app.php';
require_once __DIR__ . '/audit.php';
require_once __DIR__ . '/cms.php';

/** Storage root for all CMS uploads (outside the document root). */
function media_upload_root(): string {
    return VAR_DIR . '/uploads';
}

/** Canonical relative-path shape produced by includes/upload.php. */
function media_rel_pattern(): string {
    return '#^(images|documents)/(\d{4})/(\d{2})/([a-f0-9]{32}\.[a-z0-9]{1,10})$#';
}

/**
 * Scan the upload store. Returns items newest-first:
 * ['rel','kind','url','bytes','mtime','ext']. Directories, stray files
 * and anything not matching the canonical shape are ignored (they are
 * not part of the CMS upload pipeline).
 */
function media_scan(): array {
    $root = media_upload_root();
    $items = [];
    if (!is_dir($root)) return $items;
    $it = new RecursiveIteratorIterator(
        new RecursiveDirectoryIterator($root, FilesystemIterator::SKIP_DOTS),
        RecursiveIteratorIterator::LEAVES_ONLY
    );
    foreach ($it as $f) {
        if (!$f->isFile()) continue;
        $rel = substr($f->getPathname(), strlen($root) + 1);
        $rel = str_replace(DIRECTORY_SEPARATOR, '/', $rel);
        if (!preg_match(media_rel_pattern(), $rel)) continue;   // not a CMS upload
        $items[] = [
            'rel'   => $rel,
            'kind'  => str_starts_with($rel, 'images/') ? 'images' : 'documents',
            'url'   => '/media/' . $rel,
            'bytes' => (int) $f->getSize(),
            'mtime' => (int) $f->getMTime(),
            'ext'   => strtolower(pathinfo($rel, PATHINFO_EXTENSION)),
        ];
    }
    usort($items, fn($a, $b) => [$b['mtime'], $b['rel']] <=> [$a['mtime'], $a['rel']]);
    return $items;
}

/**
 * Reference sources: table, column holding the /media/ URL, module
 * label, admin edit route and a title expression for the usage chip.
 */
function media_reference_sources(): array {
    return [
        ['table' => 'news',           'col' => 'featured_image', 'module' => 'News',         'edit' => '/admin/news/edit.php?id=%d',         'title' => 'title'],
        ['table' => 'events',         'col' => 'featured_image', 'module' => 'Events',       'edit' => '/admin/events/edit.php?id=%d',       'title' => 'title'],
        ['table' => 'notices',        'col' => 'attachment',     'module' => 'Notices',      'edit' => '/admin/notices/edit.php?id=%d',      'title' => 'title'],
        ['table' => 'circulars',      'col' => 'attachment',     'module' => 'Circulars',    'edit' => '/admin/circulars/edit.php?id=%d',    'title' => 'title'],
        ['table' => 'gallery_albums', 'col' => 'cover_image',    'module' => 'Gallery',      'edit' => '/admin/gallery/edit.php?id=%d',      'title' => 'title'],
        ['table' => 'gallery_images', 'col' => 'image_path',     'module' => 'Gallery',      'edit' => '/admin/gallery/images.php?album=%d', 'title' => 'album_id', 'id' => 'album_id'],
        ['table' => 'downloads',      'col' => 'file_path',      'module' => 'Downloads',    'edit' => '/admin/downloads/edit.php?id=%d',    'title' => 'title'],
        ['table' => 'achievements',   'col' => 'featured_image', 'module' => 'Achievements', 'edit' => '/admin/achievements/edit.php?id=%d', 'title' => 'title'],
        ['table' => 'users',          'col' => 'profile_image',  'module' => 'Users',        'edit' => '/admin/users/edit.php?id=%d',        'title' => 'name'],
    ];
}

/**
 * rel => list of ['module','title','url'] for every record referencing
 * the file. Soft-deleted rows count as references (safe direction).
 */
function media_reference_map(): array {
    $map = [];
    foreach (media_reference_sources() as $src) {
        $idCol = $src['id'] ?? 'id';
        $sql = "SELECT {$idCol} AS rid, {$src['title']} AS rtitle, {$src['col']} AS rurl
                FROM {$src['table']}
                WHERE {$src['col']} IS NOT NULL AND {$src['col']} <> ''";
        foreach (db()->query($sql)->fetchAll(PDO::FETCH_ASSOC) as $row) {
            $u = (string) $row['rurl'];
            if (!str_starts_with($u, '/media/')) continue;
            $rel = substr($u, strlen('/media/'));
            if (!preg_match(media_rel_pattern(), $rel)) continue;
            $map[$rel][] = [
                'module' => $src['module'],
                'title'  => mb_substr((string) $row['rtitle'], 0, 60),
                'url'    => sprintf($src['edit'], (int) $row['rid']),
            ];
        }
    }
    return $map;
}

/** References for a single file (empty array = orphan candidate). */
function media_find_refs(string $rel): array {
    $refs = [];
    foreach (media_reference_sources() as $src) {
        $idCol = $src['id'] ?? 'id';
        $st = db()->prepare("SELECT {$idCol} AS rid, {$src['title']} AS rtitle FROM {$src['table']} WHERE {$src['col']} = ?");
        $st->execute(['/media/' . $rel]);
        foreach ($st->fetchAll(PDO::FETCH_ASSOC) as $row) {
            $refs[] = [
                'module' => $src['module'],
                'title'  => mb_substr((string) $row['rtitle'], 0, 60),
                'url'    => sprintf($src['edit'], (int) $row['rid']),
            ];
        }
    }
    return $refs;
}

/** Scan + references + orphan flag, ready for presentation/filtering. */
function media_items(): array {
    $map = media_reference_map();
    $out = [];
    foreach (media_scan() as $item) {
        $item['refs']   = $map[$item['rel']] ?? [];
        $item['orphan'] = $item['refs'] === [];
        $out[] = $item;
    }
    return $out;
}

/** Aggregate counters for the stat chips. */
function media_stats(array $items): array {
    $s = ['total' => count($items), 'used' => 0, 'orphans' => 0, 'bytes' => 0,
          'images' => 0, 'documents' => 0, 'orphan_bytes' => 0];
    foreach ($items as $i) {
        $s['bytes'] += $i['bytes'];
        $s[$i['kind']]++;
        if ($i['orphan']) { $s['orphans']++; $s['orphan_bytes'] += $i['bytes']; }
        else $s['used']++;
    }
    return $s;
}

/**
 * Delete ONE orphaned file. Refuses anything referenced, anything whose
 * resolved path escapes the upload root, and anything not matching the
 * canonical upload shape. Audits on success.
 * @return array{ok:bool,error:string}
 */
function media_delete_orphan(string $rel, array $me): array {
    if (!preg_match(media_rel_pattern(), $rel)) return ['ok' => false, 'error' => 'Unknown file reference.'];
    if (media_find_refs($rel) !== []) return ['ok' => false, 'error' => 'This file is still used by content and cannot be deleted.'];
    $path = media_upload_root() . '/' . $rel;
    $real = realpath($path);
    $rootReal = realpath(media_upload_root());
    if ($real === false || $rootReal === false || !str_starts_with($real, $rootReal . DIRECTORY_SEPARATOR)) {
        return ['ok' => false, 'error' => 'Unknown file reference.'];
    }
    if (!is_file($real)) return ['ok' => false, 'error' => 'File not found in the upload store.'];
    if (!@unlink($real)) return ['ok' => false, 'error' => 'The file could not be deleted. Please try again.'];
    audit_log('media.delete', 'media', 'Deleted orphaned file ' . $rel, 'success', (int) $me['id']);
    return ['ok' => true, 'error' => ''];
}

/**
 * Delete every orphaned file in one pass. Returns counts + per-file
 * errors; a single audit entry records the batch.
 * @return array{ok:bool,deleted:int,errors:array}
 */
function media_cleanup_orphans(array $me): array {
    $deleted = 0; $errors = []; $names = [];
    foreach (media_items() as $i) {
        if (!$i['orphan']) continue;
        $r = media_delete_orphan($i['rel'], $me);
        if ($r['ok']) { $deleted++; $names[] = $i['rel']; }
        else $errors[] = $i['rel'] . ': ' . $r['error'];
    }
    if ($deleted > 0) {
        audit_log('media.cleanup', 'media', 'Orphan cleanup removed ' . $deleted . ' file(s): ' . implode(', ', array_slice($names, 0, 12)) . (count($names) > 12 ? '…' : ''), 'success', (int) $me['id']);
    }
    return ['ok' => $errors === [], 'deleted' => $deleted, 'errors' => $errors];
}
