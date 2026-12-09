-- =====================================================================
-- Migration: add Grammar Topic of the Day + Phrase of the Day
-- Run this ONLY if you already imported the original schema.sql
-- =====================================================================

USE speakwise;

ALTER TABLE daily_challenges
  ADD COLUMN grammar_topic_of_day_id INT UNSIGNED NULL AFTER word_of_day_vocab_id,
  ADD COLUMN phrase_of_day_id INT UNSIGNED NULL AFTER idiom_of_day_id,
  ADD CONSTRAINT fk_dc_grammar_topic FOREIGN KEY (grammar_topic_of_day_id) REFERENCES grammar_topics(id) ON DELETE SET NULL,
  ADD CONSTRAINT fk_dc_phrase FOREIGN KEY (phrase_of_day_id) REFERENCES phrases(id) ON DELETE SET NULL;
