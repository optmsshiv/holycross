<?php
/** Create achievements record (Stage 11) — requires achievements.create; publish needs achievements.publish. */
declare(strict_types=1);
require_once __DIR__ . '/../includes/layout.php';
require_once __DIR__ . '/../includes/cms_pages.php';
cms_render_form('achievements', null);
