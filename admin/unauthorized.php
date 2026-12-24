<?php
/** 403 - authenticated but not permitted. */
declare(strict_types=1);
require_once __DIR__ . '/../includes/session.php';
require_once __DIR__ . '/includes/layout.php';

session_bootstrap();
http_response_code(403);
echo admin_head('Not authorised');
echo '<body class="adm adm--auth"><main id="main" class="adm-auth"><div class="adm-auth__card">';
echo '<div class="adm-auth__brand"><img class="adm-side__crest" src="/assets/img/school-logo.png" alt="" width="38" height="42">'
   . '<span>Holy Cross Girls School<small>Administration</small></span></div>';
echo '<h1>Not authorised</h1>'
   . '<p class="adm-auth__sub">Your account does not have permission for that page or action. '
   . 'If you believe this is a mistake, contact a Super Admin. The attempt has been recorded.</p>'
   . '<a class="adm-btn" href="/admin/dashboard">Return to dashboard</a>';
echo '</div></main></body></html>';
