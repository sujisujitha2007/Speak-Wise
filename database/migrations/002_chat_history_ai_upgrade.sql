-- =====================================================================
-- Migration: upgrade chat_history for AI Chat & Speaking module
-- Run this ONLY if you already imported the original schema.sql
-- (fresh installs get this structure automatically from schema.sql)
-- =====================================================================

USE speakwise;

ALTER TABLE chat_history
  ADD COLUMN conversation_id CHAR(36) NOT NULL DEFAULT (UUID()) AFTER user_id,
  ADD COLUMN is_deleted TINYINT(1) NOT NULL DEFAULT 0 AFTER input_mode,
  ADD COLUMN edited_at DATETIME NULL AFTER is_deleted,
  ADD INDEX idx_chat_conversation (conversation_id, sent_at);
