<?php
/**
 * HOLY CROSS GIRLS SCHOOL CMS — Step 9: enquiry inboxes.
 * Shared config + small helpers for the two public-form inboxes:
 *   admission  → /admissions/enquiry  → admission_enquiries
 *   contact    → /contact             → contact_enquiries
 * Permissions come from the base seed: {admissions|contact}.view gates
 * the inbox pages, {admissions|contact}.manage gates status/notes/delete.
 */
declare(strict_types=1);

/** Module registry: key => config. */
function enq_modules(): array {
    return [
        'admission' => [
            'table' => 'admission_enquiries',
            'perm'  => 'admissions',
            'label' => 'Admission Enquiries',
            'one'   => 'enquiry',
            'list'  => '/admin/enquiries/admission',
        ],
        'contact' => [
            'table' => 'contact_enquiries',
            'perm'  => 'contact',
            'label' => 'Contact Enquiries',
            'one'   => 'message',
            'list'  => '/admin/enquiries/contact',
        ],
    ];
}

function enq_module(string $type): ?array {
    return enq_modules()[$type] ?? null;
}

function enq_statuses(): array {
    return ['new', 'in_progress', 'resolved', 'spam'];
}

function enq_status_labels(): array {
    return ['new' => 'New', 'in_progress' => 'In progress', 'resolved' => 'Resolved', 'spam' => 'Spam'];
}

/** Client IP for rate limiting / abuse review (never displayed publicly). */
function enq_client_ip(): string {
    return mb_substr((string) ($_SERVER['REMOTE_ADDR'] ?? ''), 0, 45);
}

/**
 * Per-IP submission throttle: at most $perHour stored rows in the last
 * hour. Counts real rows only — honeypot catches never reach the DB.
 */
function enq_rate_limited(string $table, string $ip, int $perHour = 3): bool {
    if ($ip === '') return false;
    $st = db()->prepare("SELECT COUNT(*) FROM {$table}
                         WHERE ip_address = ? AND created_at > (NOW() - INTERVAL 1 HOUR)");
    $st->execute([$ip]);
    return (int) $st->fetchColumn() >= $perHour;
}

/** Shared insert for both public endpoints. Returns the new row id. */
function enq_insert(string $table, array $row): int {
    $cols = array_keys($row);
    $sql = 'INSERT INTO ' . $table . ' (' . implode(', ', $cols) . ')
            VALUES (' . implode(', ', array_fill(0, count($cols), '?')) . ')';
    $st = db()->prepare($sql);
    $st->execute(array_values($row));
    return (int) db()->lastInsertId();
}

/** Unread/new counts per module for the dashboard (permission-aware). */
function enq_new_counts(): array {
    $out = [];
    foreach (enq_modules() as $type => $mod) {
        if (!function_exists('can') || !can($mod['perm'] . '.view')) { $out[$type] = 0; continue; }
        try {
            $st = db()->prepare('SELECT COUNT(*) FROM ' . $mod['table'] . "
                                 WHERE deleted_at IS NULL AND status = 'new'");
            $st->execute();
            $out[$type] = (int) $st->fetchColumn();
        } catch (Throwable $e) {
            $out[$type] = 0;   // table missing (migration not run) — stay quiet
        }
    }
    return $out;
}
