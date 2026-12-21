-- =====================================================================
-- HOLY CROSS GIRLS SCHOOL CMS - AUTH + CMS SCHEMA (Stages 8-11)
-- MySQL 8 / MariaDB 10.6+  ·  utf8mb4  ·  InnoDB
-- Load:  mysql <database> < database/schema.sql
-- No credentials, tokens or secrets live in this file.
-- =====================================================================
SET NAMES utf8mb4;
SET FOREIGN_KEY_CHECKS = 0;
DROP TABLE IF EXISTS role_permissions;
DROP TABLE IF EXISTS password_resets;
DROP TABLE IF EXISTS login_attempts;
DROP TABLE IF EXISTS audit_logs;
DROP TABLE IF EXISTS sessions;
DROP TABLE IF EXISTS permissions;
DROP TABLE IF EXISTS users;
DROP TABLE IF EXISTS roles;
DROP TABLE IF EXISTS circulars;
DROP TABLE IF EXISTS notices;
DROP TABLE IF EXISTS events;
DROP TABLE IF EXISTS gallery_images;
DROP TABLE IF EXISTS gallery_albums;
DROP TABLE IF EXISTS downloads;
DROP TABLE IF EXISTS achievements;
DROP TABLE IF EXISTS news;
DROP TABLE IF EXISTS notifications;
DROP TABLE IF EXISTS settings;
SET FOREIGN_KEY_CHECKS = 1;

-- ---------------------------------------------------------------- roles
CREATE TABLE roles (
  id          INT UNSIGNED NOT NULL AUTO_INCREMENT,
  name        VARCHAR(60)  NOT NULL,
  description VARCHAR(255) NOT NULL DEFAULT '',
  is_system   TINYINT(1)   NOT NULL DEFAULT 0,   -- seeded roles cannot be deleted
  created_at  DATETIME     NOT NULL DEFAULT CURRENT_TIMESTAMP,
  updated_at  DATETIME     NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (id),
  UNIQUE KEY uq_roles_name (name)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ---------------------------------------------------------- permissions
CREATE TABLE permissions (
  id          INT UNSIGNED NOT NULL AUTO_INCREMENT,
  slug        VARCHAR(80)  NOT NULL,             -- e.g. news.publish
  module      VARCHAR(40)  NOT NULL,             -- e.g. news
  action      VARCHAR(20)  NOT NULL,             -- view|create|edit|delete|publish|manage
  description VARCHAR(255) NOT NULL DEFAULT '',
  PRIMARY KEY (id),
  UNIQUE KEY uq_permissions_slug (slug),
  KEY idx_permissions_module (module)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ------------------------------------------------------ role_permissions
CREATE TABLE role_permissions (
  role_id       INT UNSIGNED NOT NULL,
  permission_id INT UNSIGNED NOT NULL,
  granted_at    DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (role_id, permission_id),
  CONSTRAINT fk_rp_role  FOREIGN KEY (role_id)       REFERENCES roles(id)       ON DELETE CASCADE,
  CONSTRAINT fk_rp_perm  FOREIGN KEY (permission_id) REFERENCES permissions(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ---------------------------------------------------------------- users
CREATE TABLE users (
  id                   INT UNSIGNED NOT NULL AUTO_INCREMENT,
  name                 VARCHAR(120) NOT NULL,
  email                VARCHAR(190) NOT NULL,
  username             VARCHAR(60)  NOT NULL,
  password_hash        VARCHAR(255) NOT NULL,    -- password_hash() output only
  role_id              INT UNSIGNED NOT NULL,
  status               ENUM('active','inactive','suspended') NOT NULL DEFAULT 'active',
  profile_image        VARCHAR(255) DEFAULT NULL,
  must_change_password TINYINT(1)   NOT NULL DEFAULT 0,
  last_login_at        DATETIME     DEFAULT NULL,
  created_at           DATETIME     NOT NULL DEFAULT CURRENT_TIMESTAMP,
  updated_at           DATETIME     NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (id),
  UNIQUE KEY uq_users_email    (email),
  UNIQUE KEY uq_users_username (username),
  CONSTRAINT fk_users_role FOREIGN KEY (role_id) REFERENCES roles(id) ON DELETE RESTRICT,
  KEY idx_users_status (status)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ------------------------------------------------------------- sessions
-- Revocation layer on top of the native PHP session: rows are removed on
-- logout / password change / deactivation, forcing re-authentication.
CREATE TABLE sessions (
  id            CHAR(64)     NOT NULL,          -- sha256 of the PHP session id
  user_id       INT UNSIGNED NOT NULL,
  ip_address    VARCHAR(45)  NOT NULL DEFAULT '',
  user_agent    VARCHAR(255) NOT NULL DEFAULT '',
  created_at    DATETIME     NOT NULL DEFAULT CURRENT_TIMESTAMP,
  last_activity DATETIME     NOT NULL DEFAULT CURRENT_TIMESTAMP,
  expires_at    DATETIME     NOT NULL,
  PRIMARY KEY (id),
  CONSTRAINT fk_sessions_user FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE,
  KEY idx_sessions_user (user_id),
  KEY idx_sessions_expires (expires_at)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ------------------------------------------------------- login_attempts
CREATE TABLE login_attempts (
  id          BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  identifier  VARCHAR(190) NOT NULL,            -- submitted email/username (as typed)
  ip_address  VARCHAR(45)  NOT NULL DEFAULT '',
  success     TINYINT(1)   NOT NULL DEFAULT 0,
  attempted_at DATETIME    NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (id),
  KEY idx_attempts_ident_time (identifier, attempted_at),
  KEY idx_attempts_ip_time    (ip_address, attempted_at)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ------------------------------------------------------ password_resets
-- Only the SHA-256 hash of the token is stored; single use; expires.
CREATE TABLE password_resets (
  id         BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  user_id    INT UNSIGNED NOT NULL,
  token_hash CHAR(64)     NOT NULL,
  expires_at DATETIME     NOT NULL,
  used_at    DATETIME     DEFAULT NULL,
  ip_address VARCHAR(45)  NOT NULL DEFAULT '',
  created_at DATETIME     NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (id),
  UNIQUE KEY uq_resets_token (token_hash),
  CONSTRAINT fk_resets_user FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE,
  KEY idx_resets_user (user_id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ----------------------------------------------------------- audit_logs
-- Never store passwords, tokens or secrets in description.
CREATE TABLE audit_logs (
  id          BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  user_id     INT UNSIGNED DEFAULT NULL,
  action      VARCHAR(60)  NOT NULL,            -- LOGIN_SUCCESS, USER_CREATED, ...
  module      VARCHAR(40)  NOT NULL DEFAULT '',
  ref_id      INT UNSIGNED NULL,
  description VARCHAR(500) NOT NULL DEFAULT '',
  ip_address  VARCHAR(45)  NOT NULL DEFAULT '',
  user_agent  VARCHAR(255) NOT NULL DEFAULT '',
  status      VARCHAR(20)  NOT NULL DEFAULT 'success',
  created_at  DATETIME     NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (id),
  CONSTRAINT fk_audit_user FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE SET NULL,
  KEY idx_audit_user_time (user_id, created_at),
  KEY idx_audit_action (action),
  KEY idx_audit_time (created_at)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ------------------------------------------------------------- settings
-- Runtime security policy (seeded; editable only with settings.manage).
CREATE TABLE settings (
  setting_key   VARCHAR(60)  NOT NULL,
  setting_value VARCHAR(255) NOT NULL,
  setting_group VARCHAR(30)  NOT NULL DEFAULT 'general',  -- general|security|internal|…
  is_public     TINYINT(1)   NOT NULL DEFAULT 0,          -- safe to expose to the public site later
  updated_by    INT UNSIGNED NULL,
  updated_at    DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (setting_key),
  KEY idx_settings_group (setting_group),
  CONSTRAINT fk_settings_updated_by FOREIGN KEY (updated_by) REFERENCES users(id) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------- notifications
-- Stage 9 foundation. user_id NULL = broadcast to every admin.
-- Nothing is seeded; future modules create real notifications via notify().
CREATE TABLE notifications (
  id         INT UNSIGNED NOT NULL AUTO_INCREMENT,
  user_id    INT UNSIGNED NULL,
  title      VARCHAR(160) NOT NULL,
  body       VARCHAR(500) NOT NULL DEFAULT '',
  link       VARCHAR(255) NULL,
  is_read    TINYINT(1)   NOT NULL DEFAULT 0,
  created_at DATETIME     NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (id),
  KEY idx_notifications_user (user_id, is_read, id),
  CONSTRAINT fk_notifications_user FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- =============================================================
-- Stage 10: content modules (news, events, notices, circulars)
-- =============================================================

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

-- ---------------------------------------------------------
-- Stage 11: gallery, downloads, achievements
-- ---------------------------------------------------------

-- ------------------------------------------------------------ gallery_albums
-- published_at is kept for engine consistency (records WHEN an album was
-- published); gallery albums use draft/published/archived — no scheduling.
CREATE TABLE IF NOT EXISTS gallery_albums (
  id           INT UNSIGNED NOT NULL AUTO_INCREMENT,
  title        VARCHAR(190) NOT NULL,
  slug         VARCHAR(190) NOT NULL,
  description  VARCHAR(500) NOT NULL DEFAULT '',
  cover_image  VARCHAR(255) NULL,
  category     VARCHAR(60)  NOT NULL DEFAULT '',
  event_date   DATE         NULL,
  status       ENUM('draft','published','archived') NOT NULL DEFAULT 'draft',
  published_at DATETIME     NULL,
  created_by   INT UNSIGNED NULL,
  updated_by   INT UNSIGNED NULL,
  created_at   DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  updated_at   DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  deleted_at   DATETIME NULL,
  deleted_by   INT UNSIGNED NULL,
  PRIMARY KEY (id),
  UNIQUE KEY uq_gallery_slug (slug),
  KEY idx_gallery_status_pub (status, published_at),
  KEY idx_gallery_category (category),
  KEY idx_gallery_event_date (event_date),
  KEY idx_gallery_created (created_at),
  CONSTRAINT fk_gallery_created FOREIGN KEY (created_by) REFERENCES users(id) ON DELETE SET NULL,
  CONSTRAINT fk_gallery_updated FOREIGN KEY (updated_by) REFERENCES users(id) ON DELETE SET NULL,
  CONSTRAINT fk_gallery_deleted FOREIGN KEY (deleted_by) REFERENCES users(id) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ------------------------------------------------------------ gallery_images
-- Album information is never duplicated onto images; the FK carries it.
CREATE TABLE IF NOT EXISTS gallery_images (
  id          INT UNSIGNED NOT NULL AUTO_INCREMENT,
  album_id    INT UNSIGNED NOT NULL,
  title       VARCHAR(190) NOT NULL DEFAULT '',
  image_path  VARCHAR(255) NOT NULL,
  alt_text    VARCHAR(255) NOT NULL DEFAULT '',
  caption     VARCHAR(300) NOT NULL DEFAULT '',
  sort_order  INT NOT NULL DEFAULT 0,
  status      ENUM('draft','published','archived') NOT NULL DEFAULT 'published',
  created_by  INT UNSIGNED NULL,
  updated_by  INT UNSIGNED NULL,
  created_at  DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  updated_at  DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  deleted_at  DATETIME NULL,
  deleted_by  INT UNSIGNED NULL,
  PRIMARY KEY (id),
  KEY idx_gimages_album_sort (album_id, sort_order),
  CONSTRAINT fk_gimages_album   FOREIGN KEY (album_id)   REFERENCES gallery_albums(id) ON DELETE CASCADE,
  CONSTRAINT fk_gimages_created FOREIGN KEY (created_by) REFERENCES users(id) ON DELETE SET NULL,
  CONSTRAINT fk_gimages_updated FOREIGN KEY (updated_by) REFERENCES users(id) ON DELETE SET NULL,
  CONSTRAINT fk_gimages_deleted FOREIGN KEY (deleted_by) REFERENCES users(id) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ---------------------------------------------------------------- downloads
CREATE TABLE IF NOT EXISTS downloads (
  id                INT UNSIGNED NOT NULL AUTO_INCREMENT,
  title             VARCHAR(190) NOT NULL,
  slug              VARCHAR(190) NOT NULL,
  description       VARCHAR(300) NOT NULL DEFAULT '',
  category          VARCHAR(60)  NOT NULL DEFAULT '',
  file_path         VARCHAR(255) NOT NULL DEFAULT '',
  original_filename VARCHAR(190) NOT NULL DEFAULT '',
  file_type         VARCHAR(10)  NOT NULL DEFAULT '',
  file_size         BIGINT UNSIGNED NOT NULL DEFAULT 0,
  status            ENUM('draft','published','archived') NOT NULL DEFAULT 'draft',
  published_at      DATETIME     NULL,
  download_count    INT UNSIGNED NOT NULL DEFAULT 0,
  created_by        INT UNSIGNED NULL,
  updated_by        INT UNSIGNED NULL,
  created_at        DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  updated_at        DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  deleted_at        DATETIME NULL,
  deleted_by        INT UNSIGNED NULL,
  PRIMARY KEY (id),
  UNIQUE KEY uq_downloads_slug (slug),
  KEY idx_downloads_status_pub (status, published_at),
  KEY idx_downloads_category (category),
  KEY idx_downloads_created (created_at),
  CONSTRAINT fk_downloads_created FOREIGN KEY (created_by) REFERENCES users(id) ON DELETE SET NULL,
  CONSTRAINT fk_downloads_updated FOREIGN KEY (updated_by) REFERENCES users(id) ON DELETE SET NULL,
  CONSTRAINT fk_downloads_deleted FOREIGN KEY (deleted_by) REFERENCES users(id) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ------------------------------------------------------------- achievements
-- Student/class/team details are optional by design (privacy).
CREATE TABLE IF NOT EXISTS achievements (
  id               INT UNSIGNED NOT NULL AUTO_INCREMENT,
  title            VARCHAR(190) NOT NULL,
  slug             VARCHAR(190) NOT NULL,
  description      VARCHAR(300) NOT NULL DEFAULT '',
  content          MEDIUMTEXT   NOT NULL,
  achievement_type VARCHAR(40)  NOT NULL DEFAULT '',
  achievement_date DATE         NOT NULL,
  student_name     VARCHAR(120) NOT NULL DEFAULT '',
  student_class    VARCHAR(40)  NOT NULL DEFAULT '',
  team_name        VARCHAR(120) NOT NULL DEFAULT '',
  category         VARCHAR(60)  NOT NULL DEFAULT '',
  featured_image   VARCHAR(255) NULL,
  status           ENUM('draft','published','archived') NOT NULL DEFAULT 'draft',
  published_at     DATETIME     NULL,
  created_by       INT UNSIGNED NULL,
  updated_by       INT UNSIGNED NULL,
  created_at       DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  updated_at       DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  deleted_at       DATETIME NULL,
  deleted_by       INT UNSIGNED NULL,
  PRIMARY KEY (id),
  UNIQUE KEY uq_achievements_slug (slug),
  KEY idx_achievements_status_pub (status, published_at),
  KEY idx_achievements_category (category),
  KEY idx_achievements_date (achievement_date),
  KEY idx_achievements_created (created_at),
  CONSTRAINT fk_achievements_created FOREIGN KEY (created_by) REFERENCES users(id) ON DELETE SET NULL,
  CONSTRAINT fk_achievements_updated FOREIGN KEY (updated_by) REFERENCES users(id) ON DELETE SET NULL,
  CONSTRAINT fk_achievements_deleted FOREIGN KEY (deleted_by) REFERENCES users(id) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
