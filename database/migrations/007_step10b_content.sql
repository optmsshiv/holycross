-- =====================================================================
-- STEP 10 · BATCH 2 — Academics (departments), Infrastructure
-- (facilities), Admissions content and CBSE Disclosure.
-- Run ONCE on the live DB via phpMyAdmin → SQL tab (paste → Go).
-- Idempotent: every statement is CREATE TABLE IF NOT EXISTS /
-- INSERT … WHERE NOT EXISTS — safe to re-run.
-- No GRANTs: the app's DB user already has full DML on this database.
-- =====================================================================

CREATE TABLE IF NOT EXISTS departments (
  id           INT UNSIGNED NOT NULL AUTO_INCREMENT,
  slug         VARCHAR(60)   NOT NULL,               -- matches /academics/departments/{slug}
  name         VARCHAR(120)  NOT NULL,
  head         VARCHAR(120)  NOT NULL DEFAULT '',    -- Head / Coordinator
  summary      TEXT          NULL,                   -- department description
  photo        VARCHAR(255)  NOT NULL DEFAULT '',
  sort_order   INT           NOT NULL DEFAULT 0,
  status       ENUM('draft','published') NOT NULL DEFAULT 'draft',
  created_at   DATETIME      NOT NULL DEFAULT CURRENT_TIMESTAMP,
  updated_at   DATETIME      NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  deleted_at   DATETIME      NULL,
  deleted_by   INT UNSIGNED  NULL,
  PRIMARY KEY (id),
  UNIQUE KEY uq_slug (slug),
  KEY idx_status_sort (status, sort_order, id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS facilities (
  id           INT UNSIGNED NOT NULL AUTO_INCREMENT,
  title        VARCHAR(120)  NOT NULL,
  category     VARCHAR(60)   NOT NULL DEFAULT '',    -- e.g. Academic, Sports
  summary      TEXT          NULL,
  photo        VARCHAR(255)  NOT NULL DEFAULT '',
  sort_order   INT           NOT NULL DEFAULT 0,
  status       ENUM('draft','published') NOT NULL DEFAULT 'draft',
  created_at   DATETIME      NOT NULL DEFAULT CURRENT_TIMESTAMP,
  updated_at   DATETIME      NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  deleted_at   DATETIME      NULL,
  deleted_by   INT UNSIGNED  NULL,
  PRIMARY KEY (id),
  KEY idx_status_sort (status, sort_order, id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- One row per admissions-page entry. Column meaning depends on `type`:
--   step:     title=step name        body=description   f1=requirement
--   class:    title=class/grade      body=eligibility   f1=admission status  f2=additional
--   document: title=document name    body=description   f1=type (PDF…)       f2=meta line
--   date:     title=label            body=note          f1=day               f2=month
--   fee:      title=class band       body=other charges f1=frequency  f2=tuition  f3=admission  f4=annual
--   faq:      title=question         body=answer
CREATE TABLE IF NOT EXISTS admissions_content (
  id           INT UNSIGNED NOT NULL AUTO_INCREMENT,
  type         ENUM('step','class','document','date','fee','faq') NOT NULL,
  title        VARCHAR(190)  NOT NULL,
  body         TEXT          NULL,
  f1           VARCHAR(255)  NOT NULL DEFAULT '',
  f2           VARCHAR(255)  NOT NULL DEFAULT '',
  f3           VARCHAR(255)  NOT NULL DEFAULT '',
  f4           VARCHAR(255)  NOT NULL DEFAULT '',
  sort_order   INT           NOT NULL DEFAULT 0,
  status       ENUM('draft','published') NOT NULL DEFAULT 'draft',
  created_at   DATETIME      NOT NULL DEFAULT CURRENT_TIMESTAMP,
  updated_at   DATETIME      NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  deleted_at   DATETIME      NULL,
  deleted_by   INT UNSIGNED  NULL,
  PRIMARY KEY (id),
  KEY idx_type_status (type, status, sort_order, id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- CBSE mandatory public disclosure rows, grouped by page section.
-- `documents` rows may carry a file (file_path) or a plain value/URL.
CREATE TABLE IF NOT EXISTS cbse_disclosure (
  id                INT UNSIGNED NOT NULL AUTO_INCREMENT,
  section           ENUM('general','documents','results','staff') NOT NULL,
  label             VARCHAR(190)  NOT NULL,
  value             TEXT          NULL,
  file_path         VARCHAR(255)  NOT NULL DEFAULT '',
  original_filename VARCHAR(190)  NOT NULL DEFAULT '',
  sort_order        INT           NOT NULL DEFAULT 0,
  status            ENUM('draft','published') NOT NULL DEFAULT 'draft',
  created_at        DATETIME      NOT NULL DEFAULT CURRENT_TIMESTAMP,
  updated_at        DATETIME      NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  deleted_at        DATETIME      NULL,
  deleted_by        INT UNSIGNED  NULL,
  PRIMARY KEY (id),
  KEY idx_section (section, status, sort_order, id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ---------------------------------------------------------------------
-- Permissions. Reading stays on the existing academics.view /
-- infrastructure.view / admissions.view / cbse.view slugs (already
-- granted). admissions.manage and cbse.manage already exist too; only
-- the two new manage slugs are added here:
--   academics.manage      → Super Admin, Administrator, Content Manager
--   infrastructure.manage → Super Admin, Administrator, Content Manager
-- Idempotent: safe to re-run.
-- ---------------------------------------------------------------------
INSERT INTO permissions (slug, module, action, description)
SELECT 'academics.manage','academics','manage','Create, edit and delete academic departments'
WHERE NOT EXISTS (SELECT 1 FROM permissions WHERE slug='academics.manage');
INSERT INTO permissions (slug, module, action, description)
SELECT 'infrastructure.manage','infrastructure','manage','Create, edit and delete campus facilities'
WHERE NOT EXISTS (SELECT 1 FROM permissions WHERE slug='infrastructure.manage');

INSERT INTO role_permissions (role_id, permission_id)
SELECT r.id, p.id FROM roles r CROSS JOIN permissions p
WHERE p.slug IN ('academics.manage','infrastructure.manage')
  AND r.name IN ('Super Admin','Administrator','Content Manager')
  AND NOT EXISTS (SELECT 1 FROM role_permissions rp
                  WHERE rp.role_id=r.id AND rp.permission_id=p.id);
