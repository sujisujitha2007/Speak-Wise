-- =====================================================================
-- Migration: add notification_preferences for Settings page
-- Run this ONLY if you already imported the original schema.sql
-- =====================================================================

USE speakwise;

ALTER TABLE users
  ADD COLUMN notification_preferences JSON NULL AFTER theme_preference;
