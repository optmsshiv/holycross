-- ============================================================
-- HOLY CROSS GIRLS SCHOOL CMS — Stage 9 migration 001
-- Extends the Stage 8 `settings` table (group / visibility /
-- provenance) and adds the `notifications` foundation table.
-- Run with a DDL-capable account:
--   mysql -u root -p holycross_cms < database/migrations/001_stage9.sql
-- Idempotent-ish: safe to re-run only if columns/tables absent.
-- ============================================================

-- 1) settings: generic model per Stage 9 brief ----------------
ALTER TABLE settings
  ADD COLUMN setting_group VARCHAR(30) NOT NULL DEFAULT 'general' AFTER setting_value,
  ADD COLUMN is_public     TINYINT(1)  NOT NULL DEFAULT 0         AFTER setting_group,
  ADD COLUMN updated_by    INT UNSIGNED NULL                       AFTER is_public,
  ADD CONSTRAINT fk_settings_updated_by FOREIGN KEY (updated_by)
      REFERENCES users (id) ON DELETE SET NULL;

-- Stage 8 rows are security policy (grants_version is internal cache state)
UPDATE settings SET setting_group = 'security' WHERE setting_group = 'general';
UPDATE settings SET setting_group = 'internal' WHERE setting_key = 'grants_version';

-- General settings: placeholders only — never invented school facts.
INSERT INTO settings (setting_key, setting_value, setting_group, is_public) VALUES
  ('school_name',         'Holy Cross Girls School',                  'general', 1),
  ('website_title',       '[Website title — VERIFY with the school]', 'general', 1),
  ('website_description', '[Website description — VERIFY with the school]', 'general', 0),
  ('contact_email',       '[Contact email — VERIFY with the school]', 'general', 0),
  ('contact_phone',       '[Contact phone — VERIFY with the school]', 'general', 0),
  ('address',             '[School address — VERIFY with the school]','general', 0),
  ('timezone',            'Asia/Kolkata',                             'general', 0)
ON DUPLICATE KEY UPDATE setting_key = setting_key;

-- 2) notifications foundation ----------------------------------
-- user_id NULL = broadcast to every admin. Nothing is seeded:
-- real notifications are created by future modules via notify().
CREATE TABLE IF NOT EXISTS notifications (
  id         INT UNSIGNED NOT NULL AUTO_INCREMENT,
  user_id    INT UNSIGNED NULL,
  title      VARCHAR(160) NOT NULL,
  body       VARCHAR(500) NOT NULL DEFAULT '',
  link       VARCHAR(255) NULL,
  is_read    TINYINT(1)   NOT NULL DEFAULT 0,
  created_at DATETIME     NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (id),
  KEY idx_notifications_user (user_id, is_read, id),
  CONSTRAINT fk_notifications_user FOREIGN KEY (user_id)
      REFERENCES users (id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
