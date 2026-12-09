-- =====================================================================
-- Migration: merge Grammar Checker into Writing module
-- Run this ONLY if you already imported the original schema.sql
-- =====================================================================

USE speakwise;

ALTER TABLE writing_submissions
  MODIFY COLUMN activity_type ENUM('sentence','paragraph','daily_journal','topic_based','quick_check') NOT NULL;

DROP TABLE IF EXISTS grammar_check_history;
