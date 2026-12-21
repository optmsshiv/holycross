<?php
/** Create circulars (Stage 10) — requires circulars.create; publish needs circulars.publish. */
declare(strict_types=1);
require_once __DIR__ . '/../includes/layout.php';
require_once __DIR__ . '/../includes/cms_pages.php';
cms_render_form('circulars', null);
