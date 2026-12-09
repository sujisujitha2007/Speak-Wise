-- =====================================================================
-- Migration 015: New Picture Description scenes (Restaurant, College, Hospital)
-- Run this ONLY if you already imported the original schema.sql/seed.sql.
--
-- Adds 3 new picture-description scenes as flat-vector SVG illustrations
-- (generated for this project — no photographic assets were available to
-- add automatically; see the project's README/chat notes for how to
-- replace these with real JPG/PNG photos via the admin panel later).
-- Uses INSERT IGNORE so re-running this migration is safe.
-- =====================================================================

USE speakwise;

INSERT IGNORE INTO picture_descriptions (id, image_path, instruction_text, reference_description, display_order) VALUES
(11, 'assets/images/picture-description/restaurant-scene.svg', 'Look at the picture and describe what you see in English.', 'A restaurant scene with a customer sitting at a table with plates and glasses, and a waiter standing nearby holding a tray of food.', 11),
(12, 'assets/images/picture-description/college-lecture.svg', 'Look at the picture and describe what you see in English.', 'A college classroom with a teacher explaining something on a whiteboard while students sit at their desks and listen.', 12),
(13, 'assets/images/picture-description/hospital-scene.svg', 'Look at the picture and describe what you see in English.', 'A hospital reception area with a receptionist at the desk, a patient standing at the counter, and another patient waiting on a bench.', 13);
