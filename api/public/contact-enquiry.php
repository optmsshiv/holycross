<?php
/**
 * POST /api/public/contact-enquiry.php   (public — no auth, no CSRF)
 * Stores a contact-form message submitted from /contact.
 * Same abuse controls as the admission endpoint: honeypot "website",
 * per-IP rate limit (3/hour), server-side validation mirroring the
 * client rules. On success: row stored, audit entry, staff notified.
 */
declare(strict_types=1);
require_once __DIR__ . '/../../includes/cms.php';
require_once __DIR__ . '/../../includes/validation.php';
require_once __DIR__ . '/../../includes/security_headers.php';
require_once __DIR__ . '/../../includes/notifications.php';
require_once __DIR__ . '/../../includes/audit.php';
require_once __DIR__ . '/../../includes/enquiries.php';

send_security_headers();
if (!is_post()) json_out(false, 'Method not allowed.', [], [], 405);
$in = request_input();

$thanks = 'Thank you for writing to us. We will get back to you soon.';

/* Honeypot — pretend success, store nothing. */
if (trim((string) ($in['website'] ?? '')) !== '') json_out(true, $thanks);

if (enq_rate_limited('contact_enquiries', enq_client_ip())) {
    json_out(false, 'Too many submissions from your connection. Please try again later or call the school office.', [], [], 429);
}

$row = [
    'name'       => input_str($in, 'cName', 120),
    'email'      => input_str($in, 'cEmail', 190),
    'phone'      => input_str($in, 'cPhone', 30),
    'subject'    => input_str($in, 'subject', 190),
    'message'    => input_str($in, 'message', 3000),
    'consent'    => empty($in['consent']) ? 0 : 1,
    'ip_address' => enq_client_ip(),
];

$errors = [];
if (mb_strlen($row['name']) < 2)     $errors['cName']    = 'Please enter your name.';
if (!v_email($row['email']))         $errors['cEmail']   = 'Please enter a valid e-mail address.';
if ($row['phone'] !== '' && !preg_match('/^[0-9+\-\s()]{7,15}$/', $row['phone'])) {
    $errors['cPhone'] = 'Please enter a valid phone number.';
}
if ($row['subject'] === '')          $errors['subject']  = 'Please choose a subject.';
if (mb_strlen($row['message']) < 10) $errors['message']  = 'Please write at least a sentence (10 characters).';
if (!$row['consent'])                $errors['consent']  = 'Consent is required so we can reply to you.';
if ($errors) json_out(false, 'Please correct the highlighted fields and try again.', [], $errors, 422);

$id = enq_insert('contact_enquiries', $row);

audit_log('enquiry.created', 'contact', 'Public contact message from ' . $row['email'], 'success', null, $id);
notify_all('New contact message',
    $row['name'] . ' — ' . $row['subject'],
    '/admin/enquiries/view?type=contact&id=' . $id);

json_out(true, $thanks, ['id' => $id]);
