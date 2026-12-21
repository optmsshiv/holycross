<?php
/**
 * HOLY CROSS GIRLS SCHOOL CMS - notifications foundation (Stage 9)
 * Storage + delivery of in-admin notifications. Nothing in this stage
 * fabricates notifications: rows are created only by real server-side
 * events (future modules call notify_user()/notify_all()).
 */
declare(strict_types=1);
require_once __DIR__ . '/settings.php';   // db()

function notify_user(int $userId, string $title, string $body = '', ?string $link = null): void {
    $st = db()->prepare('INSERT INTO notifications (user_id, title, body, link) VALUES (?,?,?,?)');
    $st->execute([$userId, mb_substr($title, 0, 160), mb_substr($body, 0, 500), $link]);
}

function notify_all(string $title, string $body = '', ?string $link = null): void {
    $st = db()->prepare('INSERT INTO notifications (user_id, title, body, link) VALUES (NULL,?,?,?)');
    $st->execute([mb_substr($title, 0, 160), mb_substr($body, 0, 500), $link]);
}

/** Latest notifications for one admin (own + broadcasts) and unread count. */
function notifications_for(int $userId, int $limit = 10): array {
    $limit = max(1, min(50, $limit));
    $st = db()->prepare('SELECT id, user_id, title, body, link, is_read, created_at
                         FROM notifications
                         WHERE user_id = ? OR user_id IS NULL
                         ORDER BY id DESC LIMIT ' . $limit);
    $st->execute([$userId]);
    $rows = $st->fetchAll();
    $st = db()->prepare('SELECT COUNT(*) FROM notifications
                         WHERE (user_id = ? OR user_id IS NULL) AND is_read = 0');
    $st->execute([$userId]);
    return ['items' => $rows, 'unread' => (int) $st->fetchColumn()];
}

/** Mark notifications read. Only rows visible to this user are touched. */
function notifications_mark_read(int $userId, array $ids = [], bool $all = false): int {
    if ($all) {
        $st = db()->prepare('UPDATE notifications SET is_read = 1
                             WHERE (user_id = ? OR user_id IS NULL) AND is_read = 0');
        $st->execute([$userId]);
        return $st->rowCount();
    }
    $ids = array_values(array_filter(array_map('intval', $ids), fn($i) => $i > 0));
    if (!$ids) return 0;
    $in = implode(',', array_fill(0, count($ids), '?'));
    $st = db()->prepare("UPDATE notifications SET is_read = 1
                         WHERE id IN ($in) AND (user_id = ? OR user_id IS NULL) AND is_read = 0");
    $st->execute(array_merge($ids, [$userId]));
    return $st->rowCount();
}
