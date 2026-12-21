<?php
/**
 * Breadcrumb component (Stage 9). $crumbs: list of strings (already
 * escaped) or ['label'=>…, 'href'=>…]. Dashboard is always the root.
 */
declare(strict_types=1);

function admin_breadcrumb(array $crumbs): string {
    $h = '<nav class="adm-crumbs" aria-label="Breadcrumb"><ol>';
    $h .= '<li><a href="/admin/dashboard.php">Dashboard</a></li>';
    foreach ($crumbs as $c) {
        if (is_array($c) && !empty($c['href'])) {
            $h .= '<li><a href="' . e_url((string) $c['href']) . '">' . e((string) ($c['label'] ?? '')) . '</a></li>';
        } else {
            $label = is_array($c) ? (string) ($c['label'] ?? '') : (string) $c;
            $h .= '<li><span aria-current="page">' . e($label) . '</span></li>';
        }
    }
    return $h . '</ol></nav>';
}
