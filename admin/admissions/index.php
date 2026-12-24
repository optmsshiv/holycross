<?php
/** Step 10b — Admissions content: list. Gate: view permission (see includes/school.php). */
declare(strict_types=1);
require_once __DIR__ . '/../includes/layout.php';
require_once __DIR__ . '/../includes/school_pages.php';

school_list_page('admissions');
