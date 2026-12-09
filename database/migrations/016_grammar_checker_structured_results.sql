-- =====================================================================
-- Migration 016: Structured grammar-check results
-- Run this ONLY if you already imported the original schema.sql/seed.sql.
--
-- Adds an ai_issues_json column to writing_submissions and
-- picture_submissions to store the full structured multi-issue grammar
-- check result (score, issue list with original/correction/type/
-- explanation, corrected text). Existing columns are left untouched and
-- keep working as before — nothing is removed.
-- =====================================================================

USE speakwise;

ALTER TABLE writing_submissions
  ADD COLUMN IF NOT EXISTS ai_issues_json TEXT NULL AFTER ai_score;

ALTER TABLE picture_submissions
  ADD COLUMN IF NOT EXISTS ai_issues_json TEXT NULL AFTER ai_feedback;
