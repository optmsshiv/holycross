<?php
/**
 * GET /api/public/videos-data.php   (public, no auth, no CSRF)
 * Returns only approved, non-deleted videos. No internal IDs of users,
 * no file-system paths beyond the public URL.
 */
declare(strict_types=1);
require_once __DIR__ . '/../../includes/videos.php';
require_once __DIR__ . '/../../includes/security_headers.php';

header('Content-Type: application/json; charset=utf-8');
header('Cache-Control: no-store');
header('X-Content-Type-Options: nosniff');

try {
    $out = [];
    foreach (videos_public_list() as $r) {
        $date = $r['event_date'] ?: ($r['published_at'] ? substr((string) $r['published_at'], 0, 10) : null);
        $out[] = [
            'id' => (int) $r['id'],
            'title' => (string) $r['title'],
            'description' => (string) $r['description'],
            'category' => (string) $r['category'],
            'kind' => $r['kind'] === 'short' ? 'short' : 'video',
            'date' => $date ? date('d M Y', strtotime($date)) : '',
            'iso' => $date ? substr($date, 0, 10) : '',
            'size' => videos_fmt_size((int) $r['size_bytes']),
            'url' => (string) $r['file_path'],
            'thumb' => videos_thumb_url((string) $r['file_path']),
            'mime' => (string) $r['mime_type'],
        ];
    }
    echo json_encode(['videos' => $out], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
} catch (Throwable $e) {
    http_response_code(500);
    echo json_encode(['videos' => [], 'error' => 'The video library is temporarily unavailable.']);
}
