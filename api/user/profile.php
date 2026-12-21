<?php
/**
 * POST /api/user/profile.php  {name}  - authenticated users edit their own display name.
 * Email/username/role changes go through Users management (users.edit).
 */
declare(strict_types=1);
require_once __DIR__ . '/../../includes/auth.php';
require_once __DIR__ . '/../../includes/csrf.php';
require_once __DIR__ . '/../../includes/validation.php';
require_once __DIR__ . '/../../includes/security_headers.php';

send_security_headers();
session_bootstrap();
if (!is_post()) json_out(false, 'Method not allowed.', [], [], 405);
$u = require_login();
csrf_require();

$in = request_input();
$name = input_str($in, 'name', 120);
if (!v_name($name)) json_out(false, 'Enter your full name (2-120 characters).', [], ['name' => 'Invalid.'], 422);

$st = db()->prepare('UPDATE users SET name = ?, updated_at = ? WHERE id = ?');
$st->execute([$name, now_mysql(), (int) $u['id']]);
audit_log('USER_UPDATED', 'users', 'Profile name updated by the account owner.');
json_out(true, 'Profile updated.', ['name' => $name]);
