<?php
/** Create gallery record (Stage 11) — requires gallery.create; publish needs gallery.publish. */
declare(strict_types=1);
require_once __DIR__ . '/../includes/layout.php';
require_once __DIR__ . '/../includes/cms_pages.php';
cms_render_form('gallery', null);
