-- =====================================================================
-- HOLY CROSS GIRLS SCHOOL CMS - SAFE SEED (Stage 8)
-- Roles, the normalized permission catalogue, role→permission grants and
-- default security settings.  NO USER ACCOUNTS and NO CREDENTIALS here:
-- the first Super Admin is created by scripts/setup_admin.php (CLI),
-- which hashes a supplied password and forces a first-login change.
-- =====================================================================
SET NAMES utf8mb4;

INSERT INTO roles (name, description, is_system) VALUES
 ('Super Admin',     'Full control including users, roles and security settings.', 1),
 ('Administrator',   'Day-to-day administration of content and staff accounts.',   1),
 ('Content Manager', 'Creates and publishes website content across modules.',      1),
 ('Editor',          'Drafts and edits content; cannot delete or publish.',        1);

INSERT INTO permissions (slug, module, action, description) VALUES
 ('dashboard.view','dashboard','view','View the admin dashboard'),
 ('news.view','news','view','View news entries'),
 ('news.create','news','create','Create news entries'),
 ('news.edit','news','edit','Edit news entries'),
 ('news.delete','news','delete','Delete news entries'),
 ('news.publish','news','publish','Publish/unpublish news entries'),
 ('events.view','events','view','View events'),
 ('events.create','events','create','Create events'),
 ('events.edit','events','edit','Edit events'),
 ('events.delete','events','delete','Delete events'),
 ('events.publish','events','publish','Publish/unpublish events'),
 ('notices.view','notices','view','View notices'),
 ('notices.create','notices','create','Create notices'),
 ('notices.edit','notices','edit','Edit notices'),
 ('notices.delete','notices','delete','Delete notices'),
 ('notices.publish','notices','publish','Publish/unpublish notices'),
 ('circulars.view','circulars','view','View circulars'),
 ('circulars.create','circulars','create','Create circulars'),
 ('circulars.edit','circulars','edit','Edit circulars'),
 ('circulars.delete','circulars','delete','Delete circulars'),
 ('circulars.publish','circulars','publish','Publish/unpublish circulars'),
 ('gallery.view','gallery','view','View gallery albums'),
 ('gallery.create','gallery','create','Create gallery albums'),
 ('gallery.edit','gallery','edit','Edit gallery albums'),
 ('gallery.delete','gallery','delete','Delete gallery albums'),
 ('gallery.publish','gallery','publish','Publish/unpublish albums'),
 ('gallery_images.view','gallery_images','view','View album images'),
 ('gallery_images.create','gallery_images','create','Upload album images'),
 ('gallery_images.edit','gallery_images','edit','Edit and reorder album images'),
 ('gallery_images.delete','gallery_images','delete','Delete album images'),
 ('downloads.view','downloads','view','View download documents'),
 ('downloads.create','downloads','create','Create download documents'),
 ('downloads.edit','downloads','edit','Edit download documents'),
 ('downloads.delete','downloads','delete','Delete download documents'),
 ('downloads.publish','downloads','publish','Publish/archive download documents'),
 ('achievements.view','achievements','view','View achievements'),
 ('achievements.create','achievements','create','Create achievements'),
 ('achievements.edit','achievements','edit','Edit achievements'),
 ('achievements.delete','achievements','delete','Delete achievements'),
 ('achievements.publish','achievements','publish','Publish/unpublish achievements'),
 ('academics.view','academics','view','View academics content'),
 ('faculty.view','faculty','view','View faculty content'),
 ('infrastructure.view','infrastructure','view','View infrastructure content'),
 ('admissions.view','admissions','view','View admissions content and enquiries'),
 ('admissions.manage','admissions','manage','Manage admissions content and enquiries'),
 ('cbse.view','cbse','view','View CBSE disclosure content'),
 ('cbse.manage','cbse','manage','Manage CBSE disclosure content'),
 ('contact.view','contact','view','View contact information and enquiries'),
 ('contact.manage','contact','manage','Manage contact information and enquiries'),
 ('users.view','users','view','View user accounts'),
 ('users.create','users','create','Create user accounts'),
 ('users.edit','users','edit','Edit user accounts'),
 ('users.delete','users','delete','Deactivate/delete user accounts'),
 ('roles.view','roles','view','View roles'),
 ('roles.manage','roles','manage','Create roles and assign permissions'),
 ('audit.view','audit','view','View audit logs (includes IP and user agent)'),
 ('settings.view','settings','view','View site settings'),
 ('settings.manage','settings','manage','Change site and security settings'),
 ('media.view','media','view','Browse the media library'),
 ('media.delete','media','delete','Delete orphaned media files');

-- Super Admin: everything
INSERT INTO role_permissions (role_id, permission_id)
SELECT r.id, p.id FROM roles r CROSS JOIN permissions p WHERE r.name = 'Super Admin';

-- Administrator: everything except security settings, role management and hard user deletion
INSERT INTO role_permissions (role_id, permission_id)
SELECT r.id, p.id FROM roles r CROSS JOIN permissions p
WHERE r.name = 'Administrator'
  AND p.slug NOT IN ('settings.manage','roles.manage','users.delete');

-- Content Manager: content create/edit/publish + read access to school pages
INSERT INTO role_permissions (role_id, permission_id)
SELECT r.id, p.id FROM roles r CROSS JOIN permissions p
WHERE r.name = 'Content Manager'
  AND ( (p.module IN ('news','events','notices','circulars','gallery','gallery_images','downloads','achievements')
         AND p.action IN ('view','create','edit','publish'))
     OR p.slug IN ('dashboard.view','academics.view','faculty.view','infrastructure.view',
                   'admissions.view','cbse.view','contact.view','contact.manage','media.view') );

-- Editor: content create/edit only (no delete, no publish)
INSERT INTO role_permissions (role_id, permission_id)
SELECT r.id, p.id FROM roles r CROSS JOIN permissions p
WHERE r.name = 'Editor'
  AND ( (p.module IN ('news','events','notices','circulars','gallery','gallery_images','downloads','achievements')
         AND p.action IN ('view','create','edit'))
     OR p.slug IN ('dashboard.view','academics.view','faculty.view','infrastructure.view',
                   'admissions.view','cbse.view','contact.view') );

-- Default security policy (runtime-editable via Settings → Security)
INSERT INTO settings (setting_key, setting_value, setting_group) VALUES
 ('session_timeout_minutes','30','security'),
 ('max_login_attempts','5','security'),
 ('login_attempt_window_minutes','15','security'),
 ('lockout_minutes','15','security'),
 ('password_min_length','12','security'),
 ('password_require_upper','1','security'),
 ('password_require_lower','1','security'),
 ('password_require_number','1','security'),
 ('password_require_special','1','security'),
 ('reset_token_ttl_minutes','60','security');

-- General settings: PLACEHOLDERS ONLY. Never populate unverified school
-- facts; replace bracketed values once the school confirms them.
INSERT INTO settings (setting_key, setting_value, setting_group, is_public) VALUES
 ('school_name','Holy Cross Girls School','general',1),
 ('website_title','[Website title — VERIFY with the school]','general',1),
 ('website_description','[Website description — VERIFY with the school]','general',0),
 ('contact_email','[Contact email — VERIFY with the school]','general',0),
 ('contact_phone','[Contact phone — VERIFY with the school]','general',0),
 ('address','[School address — VERIFY with the school]','general',0),
 ('timezone','Asia/Kolkata','general',0);
