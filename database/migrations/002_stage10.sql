-- ============================================================
-- HOLY CROSS GIRLS SCHOOL CMS — Stage 10 migration 002
-- News / Events / Notices / Circulars content tables +
-- audit_logs.ref_id (record id reference).
-- Run with a DDL-capable account:
--   mysql -u root -p holycross_cms < database/migrations/002_stage10.sql
-- No content is seeded: placeholder demo records are created
-- through the CMS APIs (clearly bracketed), never via SQL.
-- ============================================================

ALTER TABLE audit_logs ADD COLUMN ref_id INT UNSIGNED NULL AFTER module;

-- ---------------------------------------------------------------- news
CREATE TABLE IF NOT EXISTS news (
  id              INT UNSIGNED NOT NULL AUTO_INCREMENT,
  title           VARCHAR(190) NOT NULL,
  slug            VARCHAR(190) NOT NULL,
  excerpt         VARCHAR(300) NOT NULL DEFAULT '',
  content         MEDIUMTEXT   NOT NULL,
  featured_image  VARCHAR(255) NULL,
  category        VARCHAR(60)  NOT NULL DEFAULT '',
  author_id       INT UNSIGNED NULL,
  status          ENUM('draft','published','scheduled','archived') NOT NULL DEFAULT 'draft',
  published_at    DATETIME     NULL,
  seo_title       VARCHAR(190) NOT NULL DEFAULT '',
  seo_description VARCHAR(255) NOT NULL DEFAULT '',
  created_by      INT UNSIGNED NULL,
  updated_by      INT UNSIGNED NULL,
  created_at      DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  updated_at      DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  deleted_at      DATETIME NULL,
  deleted_by      INT UNSIGNED NULL,
  PRIMARY KEY (id),
  UNIQUE KEY uq_news_slug (slug),
  KEY idx_news_status_pub (status, published_at),
  KEY idx_news_category (category),
  KEY idx_news_created (created_at),
  CONSTRAINT fk_news_author  FOREIGN KEY (author_id)  REFERENCES users(id) ON DELETE SET NULL,
  CONSTRAINT fk_news_created FOREIGN KEY (created_by) REFERENCES users(id) ON DELETE SET NULL,
  CONSTRAINT fk_news_updated FOREIGN KEY (updated_by) REFERENCES users(id) ON DELETE SET NULL,
  CONSTRAINT fk_news_deleted FOREIGN KEY (deleted_by) REFERENCES users(id) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- -------------------------------------------------------------- events
CREATE TABLE IF NOT EXISTS events (
  id                INT UNSIGNED NOT NULL AUTO_INCREMENT,
  title             VARCHAR(190) NOT NULL,
  slug              VARCHAR(190) NOT NULL,
  short_description VARCHAR(300) NOT NULL DEFAULT '',
  content           MEDIUMTEXT   NOT NULL,
  featured_image    VARCHAR(255) NULL,
  category          VARCHAR(60)  NOT NULL DEFAULT '',
  event_date        DATE         NOT NULL,
  start_time        TIME         NULL,
  end_time          TIME         NULL,
  location          VARCHAR(160) NOT NULL DEFAULT '',
  status            ENUM('draft','published','scheduled','archived') NOT NULL DEFAULT 'draft',
  published_at      DATETIME     NULL,
  seo_title         VARCHAR(190) NOT NULL DEFAULT '',
  seo_description   VARCHAR(255) NOT NULL DEFAULT '',
  created_by        INT UNSIGNED NULL,
  updated_by        INT UNSIGNED NULL,
  created_at        DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  updated_at        DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  deleted_at        DATETIME NULL,
  deleted_by        INT UNSIGNED NULL,
  PRIMARY KEY (id),
  UNIQUE KEY uq_events_slug (slug),
  KEY idx_events_status_pub (status, published_at),
  KEY idx_events_date (event_date),
  KEY idx_events_category (category),
  CONSTRAINT fk_events_created FOREIGN KEY (created_by) REFERENCES users(id) ON DELETE SET NULL,
  CONSTRAINT fk_events_updated FOREIGN KEY (updated_by) REFERENCES users(id) ON DELETE SET NULL,
  CONSTRAINT fk_events_deleted FOREIGN KEY (deleted_by) REFERENCES users(id) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ------------------------------------------------------------- notices
CREATE TABLE IF NOT EXISTS notices (
  id              INT UNSIGNED NOT NULL AUTO_INCREMENT,
  title           VARCHAR(190) NOT NULL,
  slug            VARCHAR(190) NOT NULL,
  content         MEDIUMTEXT   NOT NULL,
  notice_type     VARCHAR(30)  NOT NULL DEFAULT 'General',
  attachment      VARCHAR(255) NULL,
  attachment_name VARCHAR(190) NULL,
  published_at    DATETIME     NULL,
  expiry_date     DATE         NULL,
  status          ENUM('draft','published','scheduled','archived') NOT NULL DEFAULT 'draft',
  seo_title       VARCHAR(190) NOT NULL DEFAULT '',
  seo_description VARCHAR(255) NOT NULL DEFAULT '',
  created_by      INT UNSIGNED NULL,
  updated_by      INT UNSIGNED NULL,
  created_at      DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  updated_at      DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  deleted_at      DATETIME NULL,
  deleted_by      INT UNSIGNED NULL,
  PRIMARY KEY (id),
  UNIQUE KEY uq_notices_slug (slug),
  KEY idx_notices_status_pub (status, published_at),
  KEY idx_notices_expiry (expiry_date),
  KEY idx_notices_type (notice_type),
  CONSTRAINT fk_notices_created FOREIGN KEY (created_by) REFERENCES users(id) ON DELETE SET NULL,
  CONSTRAINT fk_notices_updated FOREIGN KEY (updated_by) REFERENCES users(id) ON DELETE SET NULL,
  CONSTRAINT fk_notices_deleted FOREIGN KEY (deleted_by) REFERENCES users(id) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ----------------------------------------------------------- circulars
CREATE TABLE IF NOT EXISTS circulars (
  id              INT UNSIGNED NOT NULL AUTO_INCREMENT,
  title           VARCHAR(190) NOT NULL,
  slug            VARCHAR(190) NOT NULL,
  circular_number VARCHAR(60)  NULL,
  category        VARCHAR(60)  NOT NULL DEFAULT '',
  description     VARCHAR(300) NOT NULL DEFAULT '',
  content         MEDIUMTEXT   NOT NULL,
  attachment      VARCHAR(255) NULL,
  attachment_name VARCHAR(190) NULL,
  issued_date     DATE         NOT NULL,
  status          ENUM('draft','published','scheduled','archived') NOT NULL DEFAULT 'draft',
  published_at    DATETIME     NULL,
  seo_title       VARCHAR(190) NOT NULL DEFAULT '',
  seo_description VARCHAR(255) NOT NULL DEFAULT '',
  created_by      INT UNSIGNED NULL,
  updated_by      INT UNSIGNED NULL,
  created_at      DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  updated_at      DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  deleted_at      DATETIME NULL,
  deleted_by      INT UNSIGNED NULL,
  PRIMARY KEY (id),
  UNIQUE KEY uq_circulars_slug (slug),
  KEY idx_circulars_status_pub (status, published_at),
  KEY idx_circulars_issued (issued_date),
  KEY idx_circulars_category (category),
  KEY idx_circulars_number (circular_number),
  CONSTRAINT fk_circulars_created FOREIGN KEY (created_by) REFERENCES users(id) ON DELETE SET NULL,
  CONSTRAINT fk_circulars_updated FOREIGN KEY (updated_by) REFERENCES users(id) ON DELETE SET NULL,
  CONSTRAINT fk_circulars_deleted FOREIGN KEY (deleted_by) REFERENCES users(id) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
