<?php
/**
 * HOLY CROSS GIRLS SCHOOL CMS - upload foundation (Stage 8)
 * No content module uses uploads yet; this establishes the validated
 * pipeline future stages must call: server-side MIME (finfo), extension
 * whitelist, size cap, randomized name, storage OUTSIDE the document
 * root (var/uploads, blocked by router + .htaccess), never executable.
 */
declare(strict_types=1);
require_once __DIR__ . '/../config/app.php';

/**
 * Extension → accepted server-sniffed MIME types (finfo output varies for
 * legacy Office formats, so a small set per extension). Executables are
 * never listed and additionally blocked by name below.
 */
function upload_rules(): array {
    return [
        'images' => [
            'max_bytes' => 5 * 1024 * 1024,
            'types' => [
                'jpg'  => ['image/jpeg'],
                'jpeg' => ['image/jpeg'],
                'png'  => ['image/png'],
                'webp' => ['image/webp'],
            ],
        ],
        'documents' => [
            'max_bytes' => 10 * 1024 * 1024,
            'types' => [
                'pdf'  => ['application/pdf'],
                'doc'  => ['application/msword', 'application/vnd.ms-office', 'application/x-cdf', 'application/CDFV2'],
                'docx' => ['application/vnd.openxmlformats-officedocument.wordprocessingml.document', 'application/zip'],
                'xls'  => ['application/vnd.ms-excel', 'application/x-msexcel', 'application/x-ole-storage', 'application/CDFV2', 'application/octet-stream'],
                'xlsx' => ['application/vnd.openxmlformats-officedocument.spreadsheetml.sheet', 'application/zip', 'application/octet-stream'],
                'jpg'  => ['image/jpeg'],
                'jpeg' => ['image/jpeg'],
                'png'  => ['image/png'],
            ],
        ],
    ];
}

/** Blocked regardless of MIME sniffing — defence in depth. */
function upload_blocked_extensions(): array {
    return ['php','php3','php4','php5','php7','php8','phtml','phar','cgi','pl','py','sh','bash','exe','bat','cmd','com','scr','htaccess','svg'];
}

/**
 * Validate one $_FILES entry. Returns ['ok'=>bool,'error'=>string,
 * 'path'=>?string,'name'=>?string]. Stored name is random; original
 * name is returned for DB metadata only (never trusted on disk).
 */
/** Per-module extension allowlists inside the documents kind (Stage 11). */
function upload_module_extensions(string $module): ?array {
    return match ($module) {
        'downloads'          => ['pdf', 'doc', 'docx', 'xls', 'xlsx'],
        'notices', 'circulars' => ['pdf', 'doc', 'docx', 'jpg', 'jpeg', 'png'],
        default              => null,
    };
}

function upload_validate_and_store(array $file, string $kind = 'images', string $module = ''): array {
    $rules = upload_rules();
    $fail = fn(string $m): array => ['ok' => false, 'error' => $m, 'path' => null, 'name' => null];

    $cfg = $rules[$kind] ?? null;
    if (!$cfg) return $fail('Unknown upload kind.');
    $maxMb = (int) round($cfg['max_bytes'] / 1048576);
    $err = (int) ($file['error'] ?? UPLOAD_ERR_NO_FILE);
    // PHP aborts oversized uploads before our own size rule can run; name the real cause.
    if ($err === UPLOAD_ERR_INI_SIZE || $err === UPLOAD_ERR_FORM_SIZE) {
        return $fail("The file exceeds the maximum size of {$maxMb} MB.");
    }
    if ($err !== UPLOAD_ERR_OK) return $fail('The file could not be received. Please try again.');
    if (($file['size'] ?? 0) <= 0 || ($file['size'] ?? 0) > $cfg['max_bytes']) return $fail("The file exceeds the maximum size of {$maxMb} MB.");

    $ext = strtolower(pathinfo($file['name'] ?? '', PATHINFO_EXTENSION));
    if (in_array($ext, upload_blocked_extensions(), true)) return $fail('Executable or disallowed files are not accepted.');
    if (!isset($cfg['types'][$ext])) return $fail('This file type is not accepted here.');
    $moduleExts = $module !== '' ? upload_module_extensions($module) : null;
    if ($moduleExts !== null && !in_array($ext, $moduleExts, true)) return $fail('This file type is not accepted here.');

    /* Server-side MIME sniff - never trust the client-provided type. */
    $finfo = new finfo(FILEINFO_MIME_TYPE);
    $mime  = (string) $finfo->file($file['tmp_name']);
    if (!in_array($mime, $cfg['types'][$ext], true)) return $fail('The file content does not match its extension.');
    if (in_array($mime, ['application/x-httpd-php', 'text/x-php', 'application/x-shellscript', 'text/x-shellscript', 'application/x-executable', 'application/x-sharedlib'], true)) {
        return $fail('Executable files are not accepted.');
    }
    /* Image integrity: real dimensions must parse. */
    if (str_starts_with($mime, 'image/') && @getimagesize($file['tmp_name']) === false) {
        return $fail('The image file appears to be corrupt.');
    }

    $dir = VAR_DIR . '/uploads/' . preg_replace('/[^a-z0-9_-]/', '', $kind);
    if (!is_dir($dir)) mkdir($dir, 0775, true);
    $stored = date('Y/m');
    if (!is_dir($dir . '/' . $stored)) mkdir($dir . '/' . $stored, 0775, true);
    $target = $dir . '/' . $stored . '/' . bin2hex(random_bytes(16)) . '.' . $ext;
    if (!move_uploaded_file($file['tmp_name'], $target)) return $fail('The file could not be stored.');
    @chmod($target, 0644);
    return ['ok' => true, 'error' => '', 'path' => $target, 'name' => mb_substr($file['name'], 0, 190)];
}
