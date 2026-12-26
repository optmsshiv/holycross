<?php
/**
 * POST /api/public/admission-enquiry.php   (public — no auth, no CSRF)
 * Stores an admission enquiry submitted from /admissions/enquiry.
 * Abuse controls (the form is anonymous by nature):
 *   - honeypot field "website": bots fill it, humans never see it —
 *     a filled honeypot returns a polite success and stores nothing;
 *   - per-IP rate limit: at most 3 stored submissions per hour;
 *   - server-side validation mirroring the client rules (lengths,
 *     e-mail format, phone digit count, consent required).
 * On success: row stored, audit entry written, staff notified (bell).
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

$thanks = 'Thank you! Your enquiry has been received. Our admissions team will get back to you soon.';

/* Honeypot — pretend success, store nothing. */
if (trim((string) ($in['website'] ?? '')) !== '') json_out(true, $thanks);

if (enq_rate_limited('admission_enquiries', enq_client_ip())) {
    json_out(false, 'Too many submissions from your connection. Please try again later or call the school office.', [], [], 429);
}

$row = [
    'student_name'   => input_str($in, 'studentName', 120),
    'applying_for'   => input_str($in, 'applyingFor', 80),
    'current_school' => input_str($in, 'currentSchool', 160),
    'parent_name'    => input_str($in, 'parentName', 120),
    'parent_email'   => input_str($in, 'parentEmail', 190),
    'parent_phone'   => input_str($in, 'parentPhone', 30),
    'contact_method' => input_str($in, 'contactMethod', 30),
    'source'         => input_str($in, 'source', 60),
    'message'        => input_str($in, 'message', 2000),
    'consent'        => empty($in['consent']) ? 0 : 1,
    'ip_address'     => enq_client_ip(),
];
$dob = input_str($in, 'studentDob', 10);
$row['student_dob'] = null;

$errors = [];
if (mb_strlen($row['student_name']) < 2)  $errors['studentName'] = 'Please enter the student name.';
if ($row['applying_for'] === '')          $errors['applyingFor'] = 'Please choose the class applying for.';
if (mb_strlen($row['parent_name']) < 2)   $errors['parentName']  = 'Please enter the parent/guardian name.';
if (!v_email($row['parent_email']))       $errors['parentEmail'] = 'Please enter a valid e-mail address.';
if (strlen(preg_replace('/\D/', '', $row['parent_phone'])) < 7) $errors['parentPhone'] = 'Please enter a valid phone number.';
if ($dob !== '' && (!preg_match('/^\d{4}-\d{2}-\d{2}$/', $dob) || !checkdate((int) substr($dob, 5, 2), (int) substr($dob, 8, 2), (int) substr($dob, 0, 4)))) {
    $errors['studentDob'] = 'Please enter a valid date of birth.';
} elseif ($dob !== '') {
    $row['student_dob'] = $dob;
}
/* Names must be plain text: tags are rejected here so they are never stored. */
foreach (['studentName' => 'student_name', 'parentName' => 'parent_name', 'currentSchool' => 'current_school'] as $key => $col) {
    if ($row[$col] !== '' && preg_match('/[<>]/', $row[$col])) {
        $errors[$key] = 'Please remove the < and > symbols from this field.';
    }
}
if (!$row['consent']) $errors['consent'] = 'Consent is required so we can contact you about this enquiry.';
if ($errors) json_out(false, 'Please correct the highlighted fields and try again.', [], $errors, 422);

$id = enq_insert('admission_enquiries', $row);

audit_log('enquiry.created', 'admissions', 'Public admission enquiry from ' . $row['parent_email'], 'success', null, $id);
notify_all('New admission enquiry',
    $row['student_name'] . ' — applying for ' . $row['applying_for'],
    '/admin/enquiries/view?type=admission&id=' . $id);

json_out(true, $thanks, ['id' => $id]);
