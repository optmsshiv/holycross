<?php
/** Password reset request. Always answers with the same generic message. */
declare(strict_types=1);
require_once __DIR__ . '/../includes/session.php';
require_once __DIR__ . '/includes/layout.php';

session_bootstrap();
if (is_logged_in()) redirect('/admin/dashboard');

echo admin_head('Forgot password');
echo '<body class="adm adm--auth"><main id="main" class="adm-auth"><div class="adm-auth__card">';
echo '<div class="adm-auth__brand"><img class="adm-side__crest" src="/assets/img/school-logo.png" alt="" width="38" height="42">'
   . '<span>Holy Cross Girls School<small>Administration</small></span></div>';
echo '<h1>Reset your password</h1>'
   . '<p class="adm-auth__sub">Enter the email address of your account. If it matches an active account, '
   . 'a reset link will be sent. The link expires in one hour and can be used once.</p>';
echo '<form data-api="/api/auth/forgot-password.php" data-reset-on-success novalidate>';
echo '<div class="adm-form-msg adm-form-msg--ok" data-form-msg hidden></div>';
echo csrf_field();
echo adm_field('email', 'Email address', 'email', '', true);
echo '<button class="adm-btn" type="submit">Send reset link</button>';
echo '</form>';
echo '<div class="adm-auth__links"><a href="/admin/login">Back to sign in</a></div>';
echo '</div></main>';
echo '<div class="adm-toast" role="status" aria-live="polite" data-toast hidden></div>';
echo '<script src="/admin/assets/js/admin.js"></script></body></html>';
