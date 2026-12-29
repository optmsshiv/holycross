-- ============================================================
-- HOLY CROSS GIRLS SCHOOL CMS - Migration 006
-- Lets Administrator, Content Manager and Editor open the Roles &
-- Permissions matrix (roles.view). Editing is still limited server-side:
-- not the Super Admin role, not their own role, and only permissions they
-- hold themselves. Run once in phpMyAdmin (holycross_cms).
-- Safe to re-run: existing grants are skipped.
-- ============================================================
INSERT IGNORE INTO role_permissions (role_id, permission_id)
SELECT r.id, p.id
FROM roles r
JOIN permissions p ON p.slug = 'roles.view'
WHERE r.name IN ('Administrator', 'Content Manager', 'Editor');
