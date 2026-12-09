-- =====================================================================
-- Migration: seed Picture Description module (10 default images)
-- Run this ONLY if you already imported the original schema.sql/seed.sql
-- and the picture_descriptions table is still empty.
-- The 10 SVG files must exist at assets/images/picture-description/
-- =====================================================================

USE speakwise;

ALTER TABLE picture_descriptions
  ADD COLUMN IF NOT EXISTS reference_description TEXT NULL AFTER instruction_text;

INSERT INTO picture_descriptions (id, image_path, instruction_text, reference_description, display_order) VALUES
(1, 'assets/images/picture-description/family-breakfast.svg', 'Look at the picture and describe what you see in English.', 'A family of four is sitting together at a round table having breakfast in the morning. There are plates, bowls, and food on the table.', 1),
(2, 'assets/images/picture-description/park-playing.svg', 'Look at the picture and describe what you see in English.', 'Children are playing in a green park with trees under a sunny sky. There is a ball and some play equipment nearby.', 2),
(3, 'assets/images/picture-description/vegetable-market.svg', 'Look at the picture and describe what you see in English.', 'A vegetable market with two stalls selling tomatoes, onions, carrots, and other vegetables. A shopkeeper is standing nearby.', 3),
(4, 'assets/images/picture-description/classroom.svg', 'Look at the picture and describe what you see in English.', 'A classroom with a chalkboard, a teacher standing near it, and several students sitting at their desks.', 4),
(5, 'assets/images/picture-description/birthday-party.svg', 'Look at the picture and describe what you see in English.', 'A birthday party scene with a decorated cake on a table, colorful flags, balloons, and children celebrating together.', 5),
(6, 'assets/images/picture-description/kitchen-cooking.svg', 'Look at the picture and describe what you see in English.', 'A mother is cooking in the kitchen, standing near a stove with a pan, surrounded by kitchen shelves and utensils.', 6),
(7, 'assets/images/picture-description/beach-scene.svg', 'Look at the picture and describe what you see in English.', 'A beach scene with the sea, sand, a beach umbrella, and people relaxing and playing near the shore.', 7),
(8, 'assets/images/picture-description/rainy-day.svg', 'Look at the picture and describe what you see in English.', 'A rainy day scene showing rain falling from clouds, with two people walking under umbrellas.', 8),
(9, 'assets/images/picture-description/office-work.svg', 'Look at the picture and describe what you see in English.', 'An office with two desks, computer monitors, and people working at their desks.', 9),
(10, 'assets/images/picture-description/bus-stop.svg', 'Look at the picture and describe what you see in English.', 'A bus stop scene with a bus stop sign, two people waiting, and a red bus arriving.', 10)
ON DUPLICATE KEY UPDATE image_path = VALUES(image_path);
