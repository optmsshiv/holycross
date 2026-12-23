-- =====================================================================
-- STEP 9 — ENQUIRY INBOXES (run once, e.g. phpMyAdmin → SQL)
-- Idempotent: safe to re-run. Creates the two tables that store public
-- form submissions: admission enquiries (/admissions/enquiry) and
-- contact messages (/contact). Permissions already exist in the base
-- seed (admissions.view/manage, contact.view/manage) — no grants here.
-- =====================================================================
CREATE TABLE IF NOT EXISTS admission_enquiries (
  id              INT UNSIGNED NOT NULL AUTO_INCREMENT,
  student_name    VARCHAR(120)  NOT NULL,
  student_dob     DATE          NULL,
  applying_for    VARCHAR(80)   NOT NULL,
  current_school  VARCHAR(160)  NULL,
  parent_name     VARCHAR(120)  NOT NULL,
  parent_email    VARCHAR(190)  NOT NULL,
  parent_phone    VARCHAR(30)   NOT NULL,
  contact_method  VARCHAR(30)   NULL,
  source          VARCHAR(60)   NULL,
  message         TEXT          NULL,
  consent         TINYINT(1)    NOT NULL DEFAULT 0,
  status          ENUM('new','in_progress','resolved','spam') NOT NULL DEFAULT 'new',
  is_read         TINYINT(1)    NOT NULL DEFAULT 0,
  admin_notes     TEXT          NULL,
  ip_address      VARCHAR(45)   NULL,
  created_at      DATETIME      NOT NULL DEFAULT CURRENT_TIMESTAMP,
  updated_at      DATETIME      NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  deleted_at      DATETIME      NULL,
  deleted_by      INT UNSIGNED  NULL,
  PRIMARY KEY (id),
  KEY idx_status_created (status, created_at),
  KEY idx_ip_created (ip_address, created_at)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS contact_enquiries (
  id              INT UNSIGNED NOT NULL AUTO_INCREMENT,
  name            VARCHAR(120)  NOT NULL,
  email           VARCHAR(190)  NOT NULL,
  phone           VARCHAR(30)   NULL,
  subject         VARCHAR(190)  NOT NULL,
  message         TEXT          NOT NULL,
  consent         TINYINT(1)    NOT NULL DEFAULT 0,
  status          ENUM('new','in_progress','resolved','spam') NOT NULL DEFAULT 'new',
  is_read         TINYINT(1)    NOT NULL DEFAULT 0,
  admin_notes     TEXT          NULL,
  ip_address      VARCHAR(45)   NULL,
  created_at      DATETIME      NOT NULL DEFAULT CURRENT_TIMESTAMP,
  updated_at      DATETIME      NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  deleted_at      DATETIME      NULL,
  deleted_by      INT UNSIGNED  NULL,
  PRIMARY KEY (id),
  KEY idx_status_created (status, created_at),
  KEY idx_ip_created (ip_address, created_at)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
