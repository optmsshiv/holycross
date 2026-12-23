<?php
/**
 * Step 9 — contact enquiries inbox (list).
 * Gate: contact.view. Rendered by the shared inbox renderer.
 */
declare(strict_types=1);
require_once __DIR__ . '/../includes/layout.php';
require_once __DIR__ . '/../includes/enquiries_pages.php';

enquiries_list_page('contact');
