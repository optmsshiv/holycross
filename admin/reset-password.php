<?php
/** Password reset form reached from the e-mailed link (?token=...). */
declare(strict_types=1);
require_once __DIR__ . '/../includes/session.php';
require_once __DIR__ . '/../includes/validation.php';
require_once __DIR__ . '/includes/layout.php';

session_bootstrap();
if (is_logged_in()) redirect('/admin/dashboard');
$token = (string) ($_GET['token'] ?? '');
$tokenOk = (bool) preg_match('/^[a-f0-9]{64}$/', $token);

echo admin_head('Choose a new password');
echo '<body class="adm adm--auth"><main id="main" class="adm-auth"><div class="adm-auth__card">';
echo '<div class="adm-auth__brand"><img class="adm-side__crest" src="/assets/img/school-logo.png" alt="" width="38" height="42">'
   . '<span>Holy Cross Girls School<small>Administration</small></span></div>';
if (!$tokenOk) {
    echo '<h1>Link not valid</h1>'
       . '<p class="adm-auth__sub">This reset link is invalid or has expired. Please request a new one below.</p>'
       . '<a class="adm-btn" href="/admin/forgot-password">Request a new link</a>';
} else {
    echo '<h1>Choose a new password</h1>'
       . '<p class="adm-auth__sub">' . e(password_policy_hint()) . '</p>';
    echo '<form data-api="/api/auth/reset-password.php" novalidate>';
    echo '<div class="adm-form-msg adm-form-msg--err" data-form-msg hidden></div>';
    echo csrf_field();
    echo '<input type="hidden" name="token" value="' . e($token) . '">';
    echo adm_field('password', 'New password', 'password', '', true, password_policy_hint());
    echo adm_field('password_confirm', 'Confirm new password', 'password', '', true);
    echo '<button class="adm-btn" type="submit">Set new password</button>';
    echo '</form>';
}
echo '<div class="adm-auth__links"><a href="/admin/login">Back to sign in</a></div>';
echo '</div></main>';
echo '<div class="adm-toast" role="status" aria-live="polite" data-toast hidden></div>';
echo '<script src="/admin/assets/js/admin.js"></script></body></html>';
