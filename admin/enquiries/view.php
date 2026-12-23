<?php
/**
 * Step 9 — enquiry detail view (admission + contact, ?type=&id=).
 * Opening an entry marks it read. Status/notes/delete need *.manage.
 */
declare(strict_types=1);
require_once __DIR__ . '/../includes/layout.php';
require_once __DIR__ . '/../includes/enquiries_pages.php';

enquiries_view_page();
