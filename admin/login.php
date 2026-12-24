<?php
/** Sign-in screen. POSTs to /api/auth/login.php via fetch. */
declare(strict_types=1);
require_once __DIR__ . '/../includes/session.php';
require_once __DIR__ . '/../includes/security_headers.php';
require_once __DIR__ . '/includes/layout.php';

session_bootstrap();
if (is_logged_in()) redirect('/admin/dashboard');

echo admin_head('Sign in');
echo '<body class="adm adm--auth"><main id="main" class="adm-auth"><div class="adm-auth__card">';
echo '<div class="adm-auth__brand"><img class="adm-side__crest" src="/assets/img/school-logo.png" alt="" width="38" height="42">'
   . '<span>Holy Cross Girls School<small>Administration</small></span></div>';
echo '<h1>Sign in</h1><p class="adm-auth__sub">Administration access is limited to authorised school staff.</p>';
echo '<form data-api="/api/auth/login.php" novalidate>';
echo '<div class="adm-form-msg adm-form-msg--err" data-form-msg hidden></div>';
echo csrf_field();
echo adm_field('identifier', 'Email or username', 'text', '', true);
echo adm_field('password', 'Password', 'password', '', true);
echo '<button class="adm-btn" type="submit">Sign in</button>';
echo '</form>';
echo '<div class="adm-auth__links"><a href="/admin/forgot-password">Forgot your password?</a>'
   . '<a href="/">Back to the website</a></div>';
echo '</div></main>';
echo '<div class="adm-toast" role="status" aria-live="polite" data-toast hidden></div>';
echo '<script src="/admin/assets/js/admin.js"></script></body></html>';
