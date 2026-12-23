<?php
/**
 * Settings hub (Stage 9, brief §27-§29).
 * Sections: General · Website · Notifications · Security · SEO · Media.
 *  - General is functional: reads/writes the `settings` table
 *    (settings.manage to save; everyone with settings.view can read).
 *  - Security links to the Stage 8 policy screen.
 *  - Website/Notifications/SEO/Media are honest pending panels —
 *    saving there would be fake until the related modules exist.
 * Values are placeholders until the school verifies them; no invented
 * contact details are ever seeded.
 */
declare(strict_types=1);
require_once __DIR__ . '/../includes/layout.php';
require_once __DIR__ . '/../../includes/settings.php';

admin_page_start('Settings', ['Settings']);
require_permission('settings.view');

$tabs = [
    'general'       => 'General',
    'website'       => 'Website',
    'notifications' => 'Notifications',
    'security'      => 'Security',
    'email'         => 'E-mail',
    'seo'           => 'SEO',
    'media'         => 'Media',
];
$tab = input_str($_GET, 'tab', 20);
if (!isset($tabs[$tab])) $tab = 'general';
$canManage = can('settings.manage');

echo admin_page_header([
    'title'       => 'Settings',
    'description' => 'Site-wide configuration. Changes are recorded in the audit log.',
]);

/* section tabs (real links — server-rendered, no JS required) */
echo '<nav class="adm-tabs" aria-label="Settings sections"><ul>';
foreach ($tabs as $key => $label) {
    $cur = $key === $tab;
    echo '<li><a class="adm-tabs__link' . ($cur ? ' is-active' : '') . '" href="/admin/settings/index.php?tab=' . $key . '"'
       . ($cur ? ' aria-current="page"' : '') . '>' . $label . '</a></li>';
}
echo '</ul></nav>';

if ($tab === 'general') {
    $g = settings_group('general');
    $get = fn(string $k) => (string) ($g[$k] ?? '');
    echo '<div class="adm-card">';
    echo '<h2>General</h2>';
    if (!$canManage) {
        echo '<div class="adm-form-msg adm-form-msg--err">Read-only: changing settings requires the settings.manage permission.</div>';
    }
    echo '<form data-api="/api/settings/save.php" novalidate>';
    if (!$canManage) echo '<fieldset disabled class="adm-plain">';
    echo adm_field('school_name', 'School name', 'text', $get('school_name'), true,
                   'Used across the admin interface; the public site is static until the theme integration stage.');
    echo adm_field('website_title', 'Website title', 'text', $get('website_title'), true,
                   'Browser/tab title for the public site once settings drive the theme.');
    echo adm_textarea_field('website_description', 'Website description', $get('website_description'), false,
                   'Short description used in search results. Keep the bracketed placeholder until the school confirms the wording.', 3);
    echo '<div class="adm-grid adm-grid--2">';
    echo adm_field('contact_email', 'Contact email', 'text', $get('contact_email'), false,
                   'Bracketed placeholders are allowed until verified.');
    echo adm_field('contact_phone', 'Contact phone', 'text', $get('contact_phone'), false,
                   'Bracketed placeholders are allowed until verified.');
    echo '</div>';
    echo adm_textarea_field('address', 'Address', $get('address'), false,
                   'Full postal address for the footer/contact page. Keep the placeholder until verified.', 2);
    $tzCurrent = $get('timezone') !== '' ? $get('timezone') : 'Asia/Kolkata';
    $tzOpts = ['Asia/Kolkata' => 'Asia/Kolkata (India Standard Time)', 'UTC' => 'UTC'];
    if (!isset($tzOpts[$tzCurrent])) $tzOpts[$tzCurrent] = $tzCurrent;   // never lose a stored value
    echo adm_select_field('timezone', 'Timezone', $tzOpts, $tzCurrent, true,
        'All scheduling (events, notices) will use this timezone.');
    echo '<p class="adm-hint">Unverified values must stay as bracketed placeholders — never invent school contact details.</p>';
    if ($canManage) {
        echo '<div class="adm-actions"><button class="adm-btn" type="submit">Save general settings</button></div>';
    } else {
        echo '</fieldset>';
    }
    echo '</form></div>';

} elseif ($tab === 'security') {
    echo '<div class="adm-card"><h2>Security</h2>'
       . '<p class="adm-hint">Session timeout, login throttling, lockout and the password policy (Stage 8, centralised in config/security.php).</p>';
    if ($canManage) {
        echo '<a class="adm-btn" href="/admin/settings/security.php">Open security settings</a>';
    } else {
        echo adm_empty_state('Restricted', 'Your role can view this hub but not change security policy.');
    }
    echo '</div>';

} elseif ($tab === 'email') {
    require_once __DIR__ . '/../../includes/mail.php';
    $s = mail_status_summary();
    echo '<div class="adm-card"><h2>E-mail (SMTP)</h2>'
       . '<p class="adm-hint">Outgoing mail for password resets and future notifications. '
       . 'Configuration lives in <code>website/.env</code> (secrets never go in the database); '
       . 'this panel shows the live status and can send a test message.</p>';
    echo '<div class="adm-grid adm-grid--4" style="margin:14px 0">';
    $chip = fn(string $n, string $l, string $icon): string =>
        '<div class="adm-card adm-stat"><span class="adm-stat__ic" aria-hidden="true"><svg><use href="#i-' . $icon . '"/></svg></span>'
      . '<span class="adm-stat__body"><span class="adm-stat__n" style="font-size:17px;line-height:1.3">' . e($n) . '</span>'
      . '<span class="adm-stat__l">' . e($l) . '</span></span></div>';
    echo $chip($s['configured'] ? 'Configured' : ($s['enabled'] ? 'Incomplete' : 'Disabled'), 'Mail status', $s['configured'] ? 'check' : 'alert');
    echo $chip($s['transport'], 'Transport', 'upload');
    echo $chip($s['host'], 'SMTP server', 'gear');
    echo $chip($s['from'], 'From address', 'mail');
    echo '</div>';
    if ($s['configured']) {
        echo '<p class="adm-hint" style="color:var(--ok)">Mail is enabled and the placeholders were replaced. '
           . 'Password-reset e-mails are delivered through this transport.</p>';
        if ($canManage) {
            echo '<button class="adm-btn" type="button" data-api="/api/settings/test-mail.php" '
               . 'data-confirm="Send a test message to your own account e-mail address?" data-confirm-title="Send test e-mail" '
               . 'data-confirm-ok="Send test">Send test e-mail</button>';
        }
    } else {
        echo adm_empty_state('Outgoing mail is not configured yet.',
            'Set these keys in website/.env (File Manager on the live host), then reload this page: '
            . 'HCG_MAIL_ENABLED=1, HCG_MAIL_TRANSPORT=smtp, HCG_MAIL_SMTP_HOST, HCG_MAIL_SMTP_PORT, '
            . 'HCG_MAIL_SMTP_ENC (none|starttls|ssl), HCG_MAIL_SMTP_USER, HCG_MAIL_SMTP_PASS, '
            . 'HCG_MAIL_FROM_NAME, HCG_MAIL_FROM_ADDRESS. Until then password resets keep their '
            . 'current behaviour and no e-mail is sent.', 'mail');
    }
    echo '</div>';

} else {
    $pending = [
        'website'       => ['Website', 'Header/footer text, menu overrides and theme wiring activate when the public site starts reading the settings table.'],
        'notifications' => ['Notifications', 'E-mail/digest preferences for admins. The in-admin notification foundation already exists (bell in the topbar); delivery preferences arrive with the communication modules.'],
        'seo'           => ['SEO', 'Default meta titles/descriptions, sitemap and robots controls arrive with the content modules.'],
        'media'         => ['Media', 'Upload limits, allowed types and image sizes. The validation foundation exists in includes/upload.php; the Media Library (Step 4) already covers browsing, usage and orphan cleanup.'],
    ][$tab];
    echo '<div class="adm-card"><h2>' . e($pending[0]) . '</h2>'
       . adm_empty_state('Module not yet configured', $pending[1], 'info')
       . '</div>';
}

admin_page_end();
