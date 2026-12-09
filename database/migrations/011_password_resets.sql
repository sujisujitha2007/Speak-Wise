-- =====================================================================
-- Migration: add password_resets table for Forgot Password flow
-- Run this ONLY if you already imported the original schema.sql
-- =====================================================================

USE speakwise;

CREATE TABLE IF NOT EXISTS password_resets (
  id                  INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  user_id               INT UNSIGNED NOT NULL,
  token_hash              VARCHAR(255) NOT NULL,
  expires_at                DATETIME NOT NULL,
  used_at                     DATETIME NULL,
  created_at                    DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE,
  INDEX idx_reset_user (user_id)
) ENGINE=InnoDB;
