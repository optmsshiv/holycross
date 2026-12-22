-- =====================================================================
-- STEP 4 — MEDIA LIBRARY permissions (run once, e.g. phpMyAdmin → SQL)
-- Idempotent: safe to re-run. Adds media.view / media.delete and grants
-- them to Super Admin + Administrator (both), Content Manager (view).
-- Editor is intentionally NOT granted (keeps the Editor contract).
-- =====================================================================
INSERT INTO permissions (slug, module, action, description)
SELECT 'media.view','media','view','Browse the media library'
WHERE NOT EXISTS (SELECT 1 FROM permissions WHERE slug='media.view');
INSERT INTO permissions (slug, module, action, description)
SELECT 'media.delete','media','delete','Delete orphaned media files'
WHERE NOT EXISTS (SELECT 1 FROM permissions WHERE slug='media.delete');

INSERT INTO role_permissions (role_id, permission_id)
SELECT r.id, p.id FROM roles r CROSS JOIN permissions p
WHERE p.slug IN ('media.view','media.delete')
  AND r.name IN ('Super Admin','Administrator')
  AND NOT EXISTS (SELECT 1 FROM role_permissions rp
                  WHERE rp.role_id=r.id AND rp.permission_id=p.id);
INSERT INTO role_permissions (role_id, permission_id)
SELECT r.id, p.id FROM roles r CROSS JOIN permissions p
WHERE p.slug = 'media.view' AND r.name = 'Content Manager'
  AND NOT EXISTS (SELECT 1 FROM role_permissions rp
                  WHERE rp.role_id=r.id AND rp.permission_id=p.id);
