<?php
/** Create news (Stage 10) — requires news.create; publish needs news.publish. */
declare(strict_types=1);
require_once __DIR__ . '/../includes/layout.php';
require_once __DIR__ . '/../includes/cms_pages.php';
cms_render_form('news', null);
