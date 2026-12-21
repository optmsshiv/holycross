<?php
/**
 * Page-header component (Stage 9). Thin wrapper so pages can include
 * this file and call admin_page_header(); the rendering itself lives in
 * includes/components.php::adm_page_header() so API-side and standalone
 * usage share one implementation.
 *
 * Usage:
 *   echo admin_page_header([
 *     'title' => 'News',
 *     'description' => 'Manage published stories.',
 *     'primary_action'  => ['label' => 'Create News', 'href' => '/admin/news/create.php'],
 *     'secondary_action'=> ['label' => 'Export', 'attrs' => 'data-export'],
 *   ]);
 */
declare(strict_types=1);
require_once __DIR__ . '/../../includes/components.php';

function admin_page_header(array $opts): string {
    return adm_page_header($opts);
}
