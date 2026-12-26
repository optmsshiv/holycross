-- ============================================================
-- HOLY CROSS GIRLS SCHOOL CMS - Video library migration 005
-- Adds the video type: 'video' (campus film) or 'short' (vertical reel).
-- Run once in phpMyAdmin (holycross_cms) after migration 004.
-- Existing rows become 'video' automatically.
-- ============================================================

ALTER TABLE gallery_videos
  ADD COLUMN kind ENUM('video','short') NOT NULL DEFAULT 'video' AFTER category,
  ADD KEY idx_videos_kind_status (kind, status);
