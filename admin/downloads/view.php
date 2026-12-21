<?php
/** downloads detail + workflow actions (Stage 11) — requires downloads.view. */
declare(strict_types=1);
require_once __DIR__ . '/../includes/layout.php';
require_once __DIR__ . '/../includes/cms_pages.php';
cms_render_view('downloads');
