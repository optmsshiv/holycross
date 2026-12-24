<?php
/** Shown when an idle or revoked session ends mid-use. */
declare(strict_types=1);
require_once __DIR__ . '/../includes/session.php';
require_once __DIR__ . '/includes/layout.php';

session_bootstrap();
echo admin_head('Session expired');
echo '<body class="adm adm--auth"><main id="main" class="adm-auth"><div class="adm-auth__card">';
echo '<div class="adm-auth__brand"><img class="adm-side__crest" src="/assets/img/school-logo.png" alt="" width="38" height="42">'
   . '<span>Holy Cross Girls School<small>Administration</small></span></div>';
echo '<h1>Your session expired</h1>'
   . '<p class="adm-auth__sub">For your security, inactive sessions are closed automatically. '
   . 'No changes were lost that had already been saved.</p>'
   . '<a class="adm-btn" href="/admin/login">Sign in again</a>';
echo '</div></main></body></html>';
