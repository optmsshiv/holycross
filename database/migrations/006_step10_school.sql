-- =====================================================================
-- STEP 10 — SCHOOL INFO MODULES (run once, e.g. phpMyAdmin → SQL)
-- Idempotent: safe to re-run. Creates the three entity tables behind
-- the Faculty, Policies and Important Links CMS modules. Permissions
-- already exist (faculty.view/manage in the base seed; policies and
-- links are gated by settings.view/manage exactly like the sidebar
-- placeholder promised) — no grants here.
-- =====================================================================
CREATE TABLE IF NOT EXISTS faculty (
  id           INT UNSIGNED NOT NULL AUTO_INCREMENT,
  name         VARCHAR(120)  NOT NULL,
  designation  VARCHAR(120)  NOT NULL DEFAULT '',
  department   VARCHAR(80)   NOT NULL DEFAULT '',
  qualification VARCHAR(160) NOT NULL DEFAULT '',
  experience   VARCHAR(120)  NOT NULL DEFAULT '',
  interests    VARCHAR(255)  NOT NULL DEFAULT '',
  bio          TEXT          NULL,
  photo        VARCHAR(255)  NOT NULL DEFAULT '',
  email        VARCHAR(190)  NULL,
  phone        VARCHAR(30)   NULL,
  sort_order   INT           NOT NULL DEFAULT 0,
  status       ENUM('draft','published') NOT NULL DEFAULT 'draft',
  created_at   DATETIME      NOT NULL DEFAULT CURRENT_TIMESTAMP,
  updated_at   DATETIME      NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  deleted_at   DATETIME      NULL,
  deleted_by   INT UNSIGNED  NULL,
  PRIMARY KEY (id),
  KEY idx_status_sort (status, sort_order, id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS policies (
  id                INT UNSIGNED NOT NULL AUTO_INCREMENT,
  title             VARCHAR(190)  NOT NULL,
  category          VARCHAR(80)   NOT NULL DEFAULT 'General',
  summary           VARCHAR(500)  NOT NULL DEFAULT '',
  body              TEXT          NULL,
  file_path         VARCHAR(255)  NOT NULL DEFAULT '',
  original_filename VARCHAR(190)  NOT NULL DEFAULT '',
  sort_order        INT           NOT NULL DEFAULT 0,
  status            ENUM('draft','published') NOT NULL DEFAULT 'draft',
  created_at        DATETIME      NOT NULL DEFAULT CURRENT_TIMESTAMP,
  updated_at        DATETIME      NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  deleted_at        DATETIME      NULL,
  deleted_by        INT UNSIGNED  NULL,
  PRIMARY KEY (id),
  KEY idx_status_sort (status, sort_order, id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS important_links (
  id           INT UNSIGNED NOT NULL AUTO_INCREMENT,
  title        VARCHAR(120)  NOT NULL,
  url          VARCHAR(500)  NOT NULL,
  sort_order   INT           NOT NULL DEFAULT 0,
  status       ENUM('draft','published') NOT NULL DEFAULT 'draft',
  created_at   DATETIME      NOT NULL DEFAULT CURRENT_TIMESTAMP,
  updated_at   DATETIME      NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  deleted_at   DATETIME      NULL,
  deleted_by   INT UNSIGNED  NULL,
  PRIMARY KEY (id),
  KEY idx_status_sort (status, sort_order, id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ---------------------------------------------------------------------
-- Permissions for the three new school-info modules.
--   faculty.manage  → create/edit/delete faculty members
--   policies.manage → create/edit/delete policy documents
--   links.manage    → create/edit/delete footer Important Links
-- Reading stays on the existing faculty.view / settings.view slugs.
-- Grants: Super Admin + Administrator get all three; Content Manager gets
-- faculty.manage + links.manage (day-to-day content), NOT policies.manage
-- (statutory documents stay with the leadership roles).
-- Idempotent: safe to re-run.
-- ---------------------------------------------------------------------
INSERT INTO permissions (slug, module, action, description)
SELECT 'faculty.manage','faculty','manage','Create, edit and delete faculty members'
WHERE NOT EXISTS (SELECT 1 FROM permissions WHERE slug='faculty.manage');
INSERT INTO permissions (slug, module, action, description)
SELECT 'policies.manage','policies','manage','Create, edit and delete policy documents'
WHERE NOT EXISTS (SELECT 1 FROM permissions WHERE slug='policies.manage');
INSERT INTO permissions (slug, module, action, description)
SELECT 'links.manage','links','manage','Create, edit and delete footer Important Links'
WHERE NOT EXISTS (SELECT 1 FROM permissions WHERE slug='links.manage');

INSERT INTO role_permissions (role_id, permission_id)
SELECT r.id, p.id FROM roles r CROSS JOIN permissions p
WHERE p.slug IN ('faculty.manage','policies.manage','links.manage')
  AND r.name IN ('Super Admin','Administrator')
  AND NOT EXISTS (SELECT 1 FROM role_permissions rp
                  WHERE rp.role_id=r.id AND rp.permission_id=p.id);
INSERT INTO role_permissions (role_id, permission_id)
SELECT r.id, p.id FROM roles r CROSS JOIN permissions p
WHERE p.slug IN ('faculty.manage','links.manage')
  AND r.name = 'Content Manager'
  AND NOT EXISTS (SELECT 1 FROM role_permissions rp
                  WHERE rp.role_id=r.id AND rp.permission_id=p.id);
