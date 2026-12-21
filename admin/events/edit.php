<?php
/** Edit events (Stage 10) — requires events.edit; status transitions need events.publish. */
declare(strict_types=1);
require_once __DIR__ . '/../includes/layout.php';
require_once __DIR__ . '/../includes/cms_pages.php';
$id = (int) ($_GET['id'] ?? 0);
if ($id <= 0) { redirect('/admin/events/index.php'); }
cms_render_form('events', $id);
