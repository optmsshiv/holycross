<?php
/** Edit gallery record (Stage 11) — requires gallery.edit; status transitions need gallery.publish. */
declare(strict_types=1);
require_once __DIR__ . '/../includes/layout.php';
require_once __DIR__ . '/../includes/cms_pages.php';
$id = (int) ($_GET['id'] ?? 0);
if ($id <= 0) { redirect('/admin/gallery/index.php'); }
cms_render_form('gallery', $id);
