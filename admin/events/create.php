<?php
/** Create events (Stage 10) — requires events.create; publish needs events.publish. */
declare(strict_types=1);
require_once __DIR__ . '/../includes/layout.php';
require_once __DIR__ . '/../includes/cms_pages.php';
cms_render_form('events', null);
