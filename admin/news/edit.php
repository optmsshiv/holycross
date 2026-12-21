<?php
/** Edit news (Stage 10) — requires news.edit; status transitions need news.publish. */
declare(strict_types=1);
require_once __DIR__ . '/../includes/layout.php';
require_once __DIR__ . '/../includes/cms_pages.php';
$id = (int) ($_GET['id'] ?? 0);
if ($id <= 0) { redirect('/admin/news/index.php'); }
cms_render_form('news', $id);
