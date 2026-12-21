<?php
/** Edit downloads record (Stage 11) — requires downloads.edit; status transitions need downloads.publish. */
declare(strict_types=1);
require_once __DIR__ . '/../includes/layout.php';
require_once __DIR__ . '/../includes/cms_pages.php';
$id = (int) ($_GET['id'] ?? 0);
if ($id <= 0) { redirect('/admin/downloads/index.php'); }
cms_render_form('downloads', $id);
