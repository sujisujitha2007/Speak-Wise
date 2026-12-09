-- =====================================================================
-- Migration: add Final Assessment question bank
-- Run this ONLY if you already imported the original schema.sql
-- =====================================================================

USE speakwise;

CREATE TABLE IF NOT EXISTS final_assessment_bank (
  id                  INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  section               ENUM('grammar','vocabulary','reading','general') NOT NULL,
  passage_text            TEXT NULL,
  question_text             TEXT NOT NULL,
  option_a                    VARCHAR(255) NOT NULL,
  option_b                      VARCHAR(255) NOT NULL,
  option_c                        VARCHAR(255) NULL,
  option_d                          VARCHAR(255) NULL,
  correct_option                      ENUM('a','b','c','d') NOT NULL,
  explanation                            TEXT NOT NULL,
  display_order                            TINYINT UNSIGNED NOT NULL DEFAULT 0
) ENGINE=InnoDB;

-- After running this, import the INSERT statements from the
-- "FINAL ASSESSMENT QUESTION BANK" section at the bottom of database/seed.sql
