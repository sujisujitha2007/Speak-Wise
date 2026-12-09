-- =====================================================================
-- Migration: add Homophones module
-- Run this ONLY if you already imported the original schema.sql
-- =====================================================================

USE speakwise;

CREATE TABLE IF NOT EXISTS homophones (
  id                  INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  word_one              VARCHAR(100) NOT NULL,
  word_one_tamil_meaning  VARCHAR(255) NOT NULL,
  word_one_example        TEXT NOT NULL,
  word_two                  VARCHAR(100) NOT NULL,
  word_two_tamil_meaning      VARCHAR(255) NOT NULL,
  word_two_example              TEXT NOT NULL,
  created_at                      DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  UNIQUE KEY uq_homophone_pair (word_one, word_two)
) ENGINE=InnoDB;

ALTER TABLE favorites
  MODIFY COLUMN item_type ENUM('grammar','vocabulary','idiom','phrase','phrasal_verb','homophone') NOT NULL;

-- After running this, import the homophones INSERT statements from the
-- bottom of database/seed.sql (the "HOMOPHONES (50 pairs)" section).
