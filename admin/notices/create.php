<?php
/** Create notices (Stage 10) — requires notices.create; publish needs notices.publish. */
declare(strict_types=1);
require_once __DIR__ . '/../includes/layout.php';
require_once __DIR__ . '/../includes/cms_pages.php';
cms_render_form('notices', null);
