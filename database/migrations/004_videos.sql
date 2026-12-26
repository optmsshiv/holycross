-- ============================================================
-- HOLY CROSS GIRLS SCHOOL CMS - Video library migration 004
-- Table for uploaded school videos (MP4 / WebM).
-- Paste into phpMyAdmin (holycross_cms) and run once.
-- Videos start as drafts and only appear publicly after approval.
-- ============================================================

CREATE TABLE IF NOT EXISTS gallery_videos (
  id                INT UNSIGNED NOT NULL AUTO_INCREMENT,
  title             VARCHAR(190) NOT NULL,
  description       VARCHAR(500) NOT NULL DEFAULT '',
  category          VARCHAR(60)  NOT NULL DEFAULT 'Other',
  event_date        DATE         NULL,
  file_path         VARCHAR(255) NOT NULL,
  original_filename VARCHAR(190) NOT NULL,
  mime_type         VARCHAR(60)  NOT NULL,
  size_bytes        INT UNSIGNED NOT NULL,
  status            ENUM('draft','published','archived') NOT NULL DEFAULT 'draft',
  published_at      DATETIME     NULL,
  created_by        INT UNSIGNED NULL,
  updated_by        INT UNSIGNED NULL,
  created_at        DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  updated_at        DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  deleted_at        DATETIME NULL,
  deleted_by        INT UNSIGNED NULL,
  PRIMARY KEY (id),
  KEY idx_videos_status (status, published_at),
  KEY idx_videos_created (created_at),
  KEY idx_videos_event (event_date),
  CONSTRAINT fk_videos_created FOREIGN KEY (created_by) REFERENCES users(id) ON DELETE SET NULL,
  CONSTRAINT fk_videos_updated FOREIGN KEY (updated_by) REFERENCES users(id) ON DELETE SET NULL,
  CONSTRAINT fk_videos_deleted FOREIGN KEY (deleted_by) REFERENCES users(id) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
