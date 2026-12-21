-- ============================================================
-- HOLY CROSS GIRLS SCHOOL CMS — Stage 11 migration 003
-- Gallery (albums + images) / Downloads / Achievements tables
-- + missing permission slugs (downloads.publish, gallery_images.*).
-- Run with a DDL-capable account:
--   mysql -u root -p holycross_cms < database/migrations/003_stage11.sql
-- No content is seeded: the school adds real records through the CMS.
-- ============================================================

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

-- -------------------------------------------------------------- permissions
INSERT IGNORE INTO permissions (slug, module, action, description) VALUES
  ('downloads.publish',    'downloads',     'publish', 'Publish/archive download documents'),
  ('gallery_images.view',  'gallery_images', 'view',   'View album images'),
  ('gallery_images.create','gallery_images', 'create', 'Upload album images'),
  ('gallery_images.edit',  'gallery_images', 'edit',   'Edit and reorder album images'),
  ('gallery_images.delete','gallery_images', 'delete', 'Delete album images');

-- Grants: Super Admin, Administrator and Content Manager manage all three
-- modules; Editor keeps its Stage-8 news-only scope.
INSERT IGNORE INTO role_permissions (role_id, permission_id)
SELECT r.id, p.id
FROM roles r CROSS JOIN permissions p
WHERE r.name IN ('Super Admin', 'Administrator', 'Content Manager')
  AND p.slug IN ('downloads.publish',
                 'gallery_images.view', 'gallery_images.create',
                 'gallery_images.edit', 'gallery_images.delete');
