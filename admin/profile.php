<?php
/** My profile: identity read-only except display name; no secrets shown. */
declare(strict_types=1);
require_once __DIR__ . '/includes/layout.php';
require_once __DIR__ . '/../includes/cms.php';

admin_page_start('My Profile', ['My Profile']);
$u = current_user();

echo '<div class="adm-grid adm-grid--2">';
echo '<div class="adm-card"><h2>Account</h2><dl class="adm-kv">'
   . '<dt>Name</dt><dd>' . e($u['name']) . '</dd>'
   . '<dt>Email</dt><dd>' . e($u['email']) . '</dd>'
   . '<dt>Username</dt><dd>' . e($u['username']) . '</dd>'
   . '<dt>Role</dt><dd><span class="adm-badge adm-badge--role">' . e($u['role_name']) . '</span></dd>'
   . '<dt>Status</dt><dd><span class="adm-badge adm-badge--' . e($u['status']) . '">' . e($u['status']) . '</span></dd>'
   . '<dt>Last sign-in</dt><dd>' . e($u['last_login_at'] ? cms_fmt_date((string) $u['last_login_at'], 'd M Y · h:i:s A') : 'this session') . '</dd>'
   . '<dt>Member since</dt><dd>' . e(cms_fmt_date((string) $u['created_at'], 'd M Y · h:i:s A')) . '</dd>'
   . '<dt>Profile photo</dt><dd>Uploaded photos arrive with the content stages; a neutral initial is shown meanwhile.</dd>'
   . '</dl></div>';

echo '<div class="adm-card"><h2>Edit profile</h2>'
   . '<div class="adm-form-msg" data-form-msg hidden></div>'
   . '<form data-api="/api/user/profile.php" novalidate>'
   . csrf_field()
   . adm_field('name', 'Display name', 'text', $u['name'], true)
   . '<div class="adm-actions"><button class="adm-btn" type="submit">Save name</button>'
   . '<a class="adm-btn adm-btn--ghost" href="/admin/change-password">Change password</a></div>'
   . '</form></div>';
echo '</div>';

/* your permissions, for transparency */
echo '<div class="adm-card"><h2>Your permissions</h2>';
$perms = user_permissions((int) $u['id']);
echo '<p class="adm-hint">' . count($perms) . ' grants attached to your role. Hiding a menu never grants access &mdash; every endpoint re-checks these.</p>';
echo '<div class="adm-actions">';
foreach ($perms as $slug) echo '<span class="adm-badge adm-badge--role">' . e($slug) . '</span>';
echo '</div></div>';

admin_page_end();
