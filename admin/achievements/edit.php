<?php
/** Edit achievements record (Stage 11) — requires achievements.edit; status transitions need achievements.publish. */
declare(strict_types=1);
require_once __DIR__ . '/../includes/layout.php';
require_once __DIR__ . '/../includes/cms_pages.php';
$id = (int) ($_GET['id'] ?? 0);
if ($id <= 0) { redirect('/admin/achievements/index.php'); }
cms_render_form('achievements', $id);
