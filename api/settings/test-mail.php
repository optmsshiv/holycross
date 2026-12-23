<?php
/**
 * POST /api/settings/test-mail.php  (settings.manage only)
 * Sends one branded test message to the signed-in manager's own address
 * through the Step-5 mail layer. Reports transport errors honestly;
 * never echoes credentials. Audits MAIL_TEST_SENT / failure.
 */
declare(strict_types=1);
require_once __DIR__ . '/../../includes/auth.php';
require_once __DIR__ . '/../../includes/csrf.php';
require_once __DIR__ . '/../../includes/mail.php';
require_once __DIR__ . '/../../includes/security_headers.php';

send_security_headers();
session_bootstrap();
if (!is_post()) json_out(false, 'Method not allowed.', [], [], 405);
csrf_require();
$me = require_permission('settings.manage');

$to = (string) ($me['email'] ?? '');
if (!filter_var($to, FILTER_VALIDATE_EMAIL)) {
    json_out(false, 'Your account has no valid e-mail address to test with.', [], [], 422);
}
if (!mail_is_configured()) {
    audit_log('MAIL_TEST_SENT', 'mail', 'Test mail attempted while outgoing mail is not configured.', 'failure', (int) $me['id']);
    json_out(false, 'Outgoing mail is not configured yet. Add the HCG_MAIL_* keys to website/.env first.', [], [], 422);
}
$t = mail_render(
    'Test message',
    'If you can read this, outgoing mail is working for the school website CMS.',
    '<p style="margin:0">Sent to ' . e($to) . ' via the configured transport.</p>',
    app_url('/admin/settings/index.php?tab=email'),
    'Open e-mail settings'
);
$r = mail_send($to, 'Test message from the Holy Cross Girls School CMS', $t['text'], $t['html']);
if (!$r['ok']) {
    audit_log('MAIL_TEST_SENT', 'mail', 'Test mail to ' . $to . ' failed: ' . $r['error'], 'failure', (int) $me['id']);
    json_out(false, $r['error'], [], [], 502);
}
audit_log('MAIL_TEST_SENT', 'mail', 'Test mail delivered to ' . $to . ' via ' . $r['transport'] . '.', 'success', (int) $me['id']);
json_out(true, 'Test message sent to ' . $to . '.');
