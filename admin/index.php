<?php
/** Convenience entry point: /admin/ -> dashboard (or the login screen). */
declare(strict_types=1);
require_once __DIR__ . '/../includes/auth.php';
redirect(is_logged_in() ? '/admin/dashboard.php' : '/admin/login.php');
