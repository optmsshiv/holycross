<?php
/** Edit circulars (Stage 10) — requires circulars.edit; status transitions need circulars.publish. */
declare(strict_types=1);
require_once __DIR__ . '/../includes/layout.php';
require_once __DIR__ . '/../includes/cms_pages.php';
$id = (int) ($_GET['id'] ?? 0);
if ($id <= 0) { redirect('/admin/circulars/index.php'); }
cms_render_form('circulars', $id);
