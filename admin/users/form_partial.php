<?php
/** Shared user form. $user = null for create. Caller enforces permission. */
declare(strict_types=1);
require_once __DIR__ . '/../../includes/user_guard.php';

function user_form(?array $user): string {
    $isCreate    = $user === null;
    $viewerSuper = is_super_admin_user();
    $roles = db()->query('SELECT id, name FROM roles ORDER BY id')->fetchAll();
    /* Only a Super Admin can see the Super Admin role, and only a Super Admin can
       change the status of an Administrator account. */
    $lockStatus = !$isCreate && !$viewerSuper && user_account_role_name((int) $user['id']) === 'Administrator';

    $h = '<div class="adm-card"><div class="adm-form-msg" data-form-msg hidden></div>'
       . '<form data-api="/api/users/save.php"' . ($isCreate ? ' data-reset-on-success' : '') . ' novalidate>'
       . csrf_field();
    if (!$isCreate) $h .= '<input type="hidden" name="id" value="' . (int) $user['id'] . '">';
    $h .= '<div class="adm-grid adm-grid--2">';
    $h .= adm_field('name', 'Full name', 'text', $user['name'] ?? '', true);
    $h .= adm_field('email', 'Email', 'email', $user['email'] ?? '', true);
    $h .= adm_field('username', 'Username', 'text', $user['username'] ?? '', true, '3-60 chars: letters, numbers, . - _');
    $roleLocked = !$isCreate && !can_change_user_role();
    $h .= '<div class="adm-field" data-field="role_id"><label for="role_id">Role <span class="req">*</span></label>';
    if ($roleLocked) {
        $h .= '<input type="hidden" name="role_id" value="' . (int) $user['role_id'] . '">'
            . '<select class="adm-control" id="role_id" disabled>';
    } else {
        $h .= '<select class="adm-control" id="role_id" name="role_id" required>';
    }
    foreach ($roles as $r) {
        if ($r['name'] === 'Super Admin' && !$viewerSuper) continue;
        $sel = !$isCreate && (int) $user['role_id'] === (int) $r['id'] ? ' selected' : '';
        $h .= '<option value="' . (int) $r['id'] . '"' . $sel . '>' . e($r['name']) . '</option>';
    }
    $h .= '</select>';
    if ($roleLocked) $h .= '<p class="adm-hint">Only a Super Admin can change the role of an account.</p>';
    $h .= '<p class="adm-err" data-err hidden></p></div>';
    $h .= '<div class="adm-field" data-field="status"><label for="status">Status</label>';
    if ($lockStatus) {
        $h .= '<input type="hidden" name="status" value="' . e((string) $user['status']) . '">'
            . '<select class="adm-control" id="status" disabled>';
    } else {
        $h .= '<select class="adm-control" id="status" name="status">';
    }
    foreach (['active', 'inactive', 'suspended'] as $s) {
        $sel = !$isCreate && $user['status'] === $s ? ' selected' : '';
        $h .= '<option value="' . $s . '"' . $sel . '>' . ucfirst($s) . '</option>';
    }
    $h .= '</select>';
    if ($lockStatus) $h .= '<p class="adm-hint">Only a Super Admin can change the status of an Administrator account.</p>';
    $h .= '<p class="adm-err" data-err hidden></p></div>';
    $h .= adm_field('password', $isCreate ? 'Initial password' : 'New password (optional)', 'password', '', $isCreate,
                    password_policy_hint() . ' The user must change it at first sign-in.');
    $h .= adm_field('password_confirm', 'Confirm password', 'password', '', $isCreate);
    $h .= '</div>';
    $h .= '<div class="adm-actions"><button class="adm-btn" type="submit">' . ($isCreate ? 'Create user' : 'Save changes') . '</button>'
        . '<a class="adm-btn adm-btn--ghost" href="/admin/users/">Cancel</a></div>'
        . '</form></div>';
    return $h;
}
