<?php
/**
 * Admin footer component (Stage 9). Deliberately minimal: identity +
 * environment marker. No fake version claims, no invented legal text.
 */
declare(strict_types=1);

function admin_footer(): string {
    $env = defined('APP_ENV') ? APP_ENV : 'production';
    $h = '<footer class="adm-foot"><p>Holy Cross Girls School · Administration</p>'
       . '<p class="adm-foot__meta">CMS foundation (Stage 9) · environment: ' . e($env)
       . ($env !== 'production' ? ' — development data only' : '') . '</p></footer>';
    return $h;
}
