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

} else {
    $pending = [
        'website'       => ['Website', 'Header/footer text, menu overrides and theme wiring activate when the public site starts reading the settings table.'],
        'notifications' => ['Notifications', 'E-mail/digest preferences for admins. The in-admin notification foundation already exists (bell in the topbar); delivery preferences arrive with the communication modules.'],
        'seo'           => ['SEO', 'Default meta titles/descriptions, sitemap and robots controls arrive with the content modules.'],
        'media'         => ['Media', 'Upload limits, allowed types and image sizes. The validation foundation exists in includes/upload.php; the media library UI arrives with the Gallery/Downloads modules.'],
    ][$tab];
    echo '<div class="adm-card"><h2>' . e($pending[0]) . '</h2>'
       . adm_empty_state('Module not yet configured', $pending[1], 'info')
       . '</div>';
}

admin_page_end();
