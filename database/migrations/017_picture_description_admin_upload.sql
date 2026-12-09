-- =====================================================================
-- Migration 017: Picture Description — admin image upload fields
-- Run this ONLY if you already imported the original schema.sql/seed.sql.
--
-- Adds title / status / created_at to picture_descriptions so the admin
-- panel can manage uploaded JPEG/JPG (or PNG) pictures without editing
-- code: a title for the admin grid, an active/inactive status so a
-- picture can be hidden from students without deleting it, and a
-- created date. Existing rows get status='active' and title=NULL.
-- =====================================================================

USE speakwise;

ALTER TABLE picture_descriptions
  ADD COLUMN title VARCHAR(150) NULL AFTER image_path,
  ADD COLUMN status ENUM('active','inactive') NOT NULL DEFAULT 'active' AFTER reference_description,
  ADD COLUMN created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP AFTER display_order;
