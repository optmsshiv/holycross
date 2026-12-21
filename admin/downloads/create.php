<?php
/** Create downloads record (Stage 11) — requires downloads.create; publish needs downloads.publish. */
declare(strict_types=1);
require_once __DIR__ . '/../includes/layout.php';
require_once __DIR__ . '/../includes/cms_pages.php';
cms_render_form('downloads', null);
