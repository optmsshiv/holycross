<?php
/**
 * POST /api/auth/logout.php  (authenticated, CSRF-protected)
 * Revokes the DB session row, destroys session state, audits, redirects.
 */
declare(strict_types=1);
require_once __DIR__ . '/../../includes/auth.php';
require_once __DIR__ . '/../../includes/csrf.php';
require_once __DIR__ . '/../../includes/security_headers.php';

send_security_headers();
session_bootstrap();
if (!is_post()) json_out(false, 'Method not allowed.', [], [], 405);

$u = current_user();
if ($u === null) json_out(false, 'Not signed in.', [], [], 401);
csrf_require();

$uid = (int) $u['id'];
audit_log('LOGOUT', 'auth', 'Signed out of the administration area.', 'success', $uid);
session_revoke_current();
session_abandon();
json_out(true, 'Signed out.', ['redirect' => '/admin/login.php']);
