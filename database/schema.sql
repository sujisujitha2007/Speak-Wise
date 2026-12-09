-- =====================================================================
-- SpeakWise — AI-Powered English Learning Portal for Tamil Speakers
-- Database Schema
-- Engine: MySQL 8.x / MariaDB (XAMPP)
-- =====================================================================

SET NAMES utf8mb4;
SET FOREIGN_KEY_CHECKS = 0;

CREATE DATABASE IF NOT EXISTS speakwise
  CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
USE speakwise;

-- =====================================================================
-- 1. USERS
-- =====================================================================

CREATE TABLE users (
  id                  INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  name                VARCHAR(150) NOT NULL,
  email               VARCHAR(190) NOT NULL UNIQUE,
  password_hash       VARCHAR(255) NULL,                 -- NULL if Google-only account
  google_id           VARCHAR(190) NULL UNIQUE,
  profile_image       VARCHAR(255) NULL,
  role                ENUM('student','admin') NOT NULL DEFAULT 'student',
  english_level       ENUM('unassessed','beginner','intermediate','advanced') NOT NULL DEFAULT 'unassessed',
  theme_preference     ENUM('dark','light') NOT NULL DEFAULT 'dark',
  notification_preferences JSON NULL,
  is_active           TINYINT(1) NOT NULL DEFAULT 1,
  placement_done      TINYINT(1) NOT NULL DEFAULT 0,
  created_at          DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  updated_at          DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  last_login_at       DATETIME NULL,
  INDEX idx_users_email (email)
) ENGINE=InnoDB;

CREATE TABLE user_sessions (
  id                  VARCHAR(128) PRIMARY KEY,           -- session id (hashed token)
  user_id             INT UNSIGNED NOT NULL,
  ip_address          VARCHAR(64) NULL,
  user_agent          VARCHAR(255) NULL,
  created_at          DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  expires_at          DATETIME NOT NULL,
  FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE
) ENGINE=InnoDB;

CREATE TABLE password_resets (
  id                  INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  user_id               INT UNSIGNED NOT NULL,
  token_hash              VARCHAR(255) NOT NULL,
  expires_at                DATETIME NOT NULL,
  used_at                     DATETIME NULL,
  created_at                    DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE,
  INDEX idx_reset_user (user_id)
) ENGINE=InnoDB;

-- =====================================================================
-- 2. GRAMMAR — 21 topics, unlimited sub-lessons per topic (Tenses = 12)
-- =====================================================================

CREATE TABLE grammar_topics (
  id                  INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  slug                VARCHAR(100) NOT NULL UNIQUE,
  name                VARCHAR(150) NOT NULL,
  tamil_name          VARCHAR(150) NULL,
  short_description   VARCHAR(255) NULL,
  icon                VARCHAR(50) NULL,
  display_order       SMALLINT UNSIGNED NOT NULL DEFAULT 0,
  has_sublessons      TINYINT(1) NOT NULL DEFAULT 0,      -- 1 = Tenses-style (multiple sub-lessons)
  is_active           TINYINT(1) NOT NULL DEFAULT 1
) ENGINE=InnoDB;

-- Every grammar lesson (a topic with no sub-lessons has exactly ONE row here;
-- a topic like Tenses has 12 rows, one per tense)
CREATE TABLE grammar_lessons (
  id                  INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  topic_id            INT UNSIGNED NOT NULL,
  slug                VARCHAR(120) NOT NULL,
  title               VARCHAR(150) NOT NULL,              -- e.g. "Simple Present Tense"
  tamil_title         VARCHAR(150) NULL,
  display_order       SMALLINT UNSIGNED NOT NULL DEFAULT 0,

  -- Lesson content blocks
  explanation         TEXT NOT NULL,                      -- "What is it?"
  when_to_use         TEXT NOT NULL,
  when_not_to_use     TEXT NOT NULL,
  tamil_when_to_use    TEXT NULL,                          -- Tamil translation of "when to use it"
  tamil_when_not_to_use TEXT NULL,                          -- Tamil translation of "when NOT to use it"
  structure_formula    VARCHAR(255) NULL,                  -- e.g. "Subject + V1 + Object"
  structure_positive   TEXT NULL,
  structure_negative   TEXT NULL,
  structure_question   TEXT NULL,

  examples_positive    JSON NULL,                          -- array of {en, ta}
  examples_negative    JSON NULL,
  examples_question    JSON NULL,

  tamil_explanation    TEXT NULL,
  common_mistakes      JSON NULL,                          -- array of {wrong, correct, note}
  usage_tips           TEXT NULL,
  practice_content     JSON NULL,                          -- array of practice prompts/fill-blank items

  is_active            TINYINT(1) NOT NULL DEFAULT 1,
  created_at           DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  updated_at           DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,

  UNIQUE KEY uq_topic_slug (topic_id, slug),
  FOREIGN KEY (topic_id) REFERENCES grammar_topics(id) ON DELETE CASCADE
) ENGINE=InnoDB;

-- Every lesson has its own quiz (exactly 6 questions enforced at app layer)
CREATE TABLE grammar_quizzes (
  id                  INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  lesson_id           INT UNSIGNED NOT NULL,
  title               VARCHAR(150) NOT NULL,
  created_at          DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  FOREIGN KEY (lesson_id) REFERENCES grammar_lessons(id) ON DELETE CASCADE
) ENGINE=InnoDB;

CREATE TABLE grammar_quiz_questions (
  id                  INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  quiz_id             INT UNSIGNED NOT NULL,
  question_order      TINYINT UNSIGNED NOT NULL DEFAULT 1,
  question_text       TEXT NOT NULL,
  option_a            VARCHAR(255) NOT NULL,
  option_b            VARCHAR(255) NOT NULL,
  option_c            VARCHAR(255) NULL,
  option_d            VARCHAR(255) NULL,
  correct_option       ENUM('a','b','c','d') NOT NULL,
  explanation          TEXT NOT NULL,
  FOREIGN KEY (quiz_id) REFERENCES grammar_quizzes(id) ON DELETE CASCADE
) ENGINE=InnoDB;

CREATE TABLE grammar_quiz_attempts (
  id                  INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  user_id             INT UNSIGNED NOT NULL,
  quiz_id             INT UNSIGNED NOT NULL,
  score               TINYINT UNSIGNED NOT NULL,
  total_questions      TINYINT UNSIGNED NOT NULL DEFAULT 6,
  answers_json         JSON NOT NULL,                      -- [{question_id, selected, correct}]
  attempted_at         DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE,
  FOREIGN KEY (quiz_id) REFERENCES grammar_quizzes(id) ON DELETE CASCADE
) ENGINE=InnoDB;

-- =====================================================================
-- 3. VOCABULARY
-- =====================================================================

CREATE TABLE vocabulary_categories (
  id                  INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  slug                VARCHAR(100) NOT NULL UNIQUE,
  name                VARCHAR(100) NOT NULL,
  tamil_name          VARCHAR(100) NULL,
  icon                VARCHAR(50) NULL,
  display_order       SMALLINT UNSIGNED NOT NULL DEFAULT 0
) ENGINE=InnoDB;

CREATE TABLE vocabulary (
  id                  INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  category_id         INT UNSIGNED NOT NULL,
  english_word         VARCHAR(150) NOT NULL,
  tamil_word           VARCHAR(150) NOT NULL,
  pronunciation        VARCHAR(150) NULL,
  example_sentence_en   TEXT NULL,
  example_sentence_ta   TEXT NULL,
  image_path           VARCHAR(255) NULL,
  FOREIGN KEY (category_id) REFERENCES vocabulary_categories(id) ON DELETE CASCADE
) ENGINE=InnoDB;

-- =====================================================================
-- 4. IDIOMS / PHRASES / PHRASAL VERBS  (three separate tables — never merged)
-- =====================================================================

CREATE TABLE idioms (
  id                  INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  idiom_text           VARCHAR(200) NOT NULL,
  tamil_meaning         VARCHAR(255) NOT NULL,
  explanation           TEXT NOT NULL,
  examples              JSON NOT NULL,                      -- array of {en, ta}
  uses                  TEXT NULL,
  created_at            DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB;

CREATE TABLE phrases (
  id                  INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  phrase_text           VARCHAR(200) NOT NULL,
  tamil_meaning          VARCHAR(255) NOT NULL,
  explanation            TEXT NOT NULL,
  examples               JSON NOT NULL,
  uses                   TEXT NULL,
  created_at             DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB;

CREATE TABLE phrasal_verbs (
  id                  INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  phrasal_verb_text      VARCHAR(150) NOT NULL,
  tamil_meaning           VARCHAR(255) NOT NULL,
  explanation             TEXT NOT NULL,
  examples                JSON NOT NULL,
  uses                    TEXT NULL,
  created_at              DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB;

CREATE TABLE homophones (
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

-- =====================================================================
-- 5. QUIZZES (general: grammar/vocab/mixed/topic quizzes outside lesson quizzes)
-- =====================================================================

CREATE TABLE quizzes (
  id                  INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  quiz_type            ENUM('grammar','vocabulary','mixed','topic') NOT NULL,
  title                 VARCHAR(150) NOT NULL,
  related_topic_id       INT UNSIGNED NULL,                  -- optional FK to grammar_topics
  created_at             DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  FOREIGN KEY (related_topic_id) REFERENCES grammar_topics(id) ON DELETE SET NULL
) ENGINE=InnoDB;

CREATE TABLE quiz_questions (
  id                  INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  quiz_id              INT UNSIGNED NOT NULL,
  question_order        TINYINT UNSIGNED NOT NULL DEFAULT 1,
  question_text          TEXT NOT NULL,
  option_a               VARCHAR(255) NOT NULL,
  option_b               VARCHAR(255) NOT NULL,
  option_c               VARCHAR(255) NULL,
  option_d               VARCHAR(255) NULL,
  correct_option          ENUM('a','b','c','d') NOT NULL,
  explanation              TEXT NOT NULL,
  FOREIGN KEY (quiz_id) REFERENCES quizzes(id) ON DELETE CASCADE
) ENGINE=InnoDB;

CREATE TABLE quiz_attempts (
  id                  INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  user_id               INT UNSIGNED NOT NULL,
  quiz_id                INT UNSIGNED NOT NULL,
  score                   TINYINT UNSIGNED NOT NULL,
  total_questions          TINYINT UNSIGNED NOT NULL DEFAULT 6,
  answers_json             JSON NOT NULL,
  attempted_at              DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE,
  FOREIGN KEY (quiz_id) REFERENCES quizzes(id) ON DELETE CASCADE
) ENGINE=InnoDB;

-- =====================================================================
-- 6. PLACEMENT ASSESSMENT (first login)
-- =====================================================================

CREATE TABLE placement_questions (
  id                  INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  question_order        TINYINT UNSIGNED NOT NULL,
  topic_tag              VARCHAR(100) NOT NULL,               -- e.g. "Tenses", "Articles"
  question_text           TEXT NOT NULL,
  option_a                VARCHAR(255) NOT NULL,
  option_b                VARCHAR(255) NOT NULL,
  option_c                VARCHAR(255) NULL,
  option_d                VARCHAR(255) NULL,
  correct_option           ENUM('a','b','c','d') NOT NULL,
  explanation               TEXT NOT NULL,
  difficulty                ENUM('basic','intermediate','advanced') NOT NULL DEFAULT 'intermediate'
) ENGINE=InnoDB;

CREATE TABLE placement_attempts (
  id                  INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  user_id               INT UNSIGNED NOT NULL,
  score                  TINYINT UNSIGNED NOT NULL,
  total_questions          TINYINT UNSIGNED NOT NULL DEFAULT 10,
  result_level              ENUM('beginner','intermediate','advanced') NOT NULL,
  answers_json              JSON NOT NULL,
  attempted_at               DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE
) ENGINE=InnoDB;

-- =====================================================================
-- 7. DAILY CONVERSATION / DAILY CHALLENGE
-- =====================================================================

CREATE TABLE daily_conversations (
  id                  INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  scenario               VARCHAR(100) NOT NULL,                -- Restaurant, Hotel, etc.
  speaker_role             VARCHAR(60) NOT NULL DEFAULT '',     -- e.g. "Customer", "Waiter"
  tamil_sentence             TEXT NOT NULL,
  english_sentence            TEXT NOT NULL,
  display_order                 SMALLINT UNSIGNED NOT NULL DEFAULT 0
) ENGINE=InnoDB;

CREATE TABLE daily_challenges (
  id                  INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  challenge_date         DATE NOT NULL UNIQUE,
  word_of_day_vocab_id     INT UNSIGNED NULL,
  grammar_topic_of_day_id   INT UNSIGNED NULL,        -- e.g. "Articles" featured today
  idiom_of_day_id             INT UNSIGNED NULL,
  phrase_of_day_id              INT UNSIGNED NULL,
  phrasal_verb_of_day_id          INT UNSIGNED NULL,
  quiz_of_day_quiz_id                INT UNSIGNED NULL,
  grammar_challenge_text               TEXT NULL,
  speaking_challenge_text                TEXT NULL,
  sentence_challenge_text                  TEXT NULL,
  FOREIGN KEY (word_of_day_vocab_id) REFERENCES vocabulary(id) ON DELETE SET NULL,
  FOREIGN KEY (grammar_topic_of_day_id) REFERENCES grammar_topics(id) ON DELETE SET NULL,
  FOREIGN KEY (idiom_of_day_id) REFERENCES idioms(id) ON DELETE SET NULL,
  FOREIGN KEY (phrase_of_day_id) REFERENCES phrases(id) ON DELETE SET NULL,
  FOREIGN KEY (phrasal_verb_of_day_id) REFERENCES phrasal_verbs(id) ON DELETE SET NULL,
  FOREIGN KEY (quiz_of_day_quiz_id) REFERENCES quizzes(id) ON DELETE SET NULL
) ENGINE=InnoDB;

CREATE TABLE daily_challenge_completions (
  id                  INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  user_id               INT UNSIGNED NOT NULL,
  challenge_id            INT UNSIGNED NOT NULL,
  completed_at             DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  streak_count             SMALLINT UNSIGNED NOT NULL DEFAULT 1,
  FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE,
  FOREIGN KEY (challenge_id) REFERENCES daily_challenges(id) ON DELETE CASCADE
) ENGINE=InnoDB;

-- =====================================================================
-- 8. READING / LISTENING
-- =====================================================================

CREATE TABLE reading_content (
  id                  INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  title                  VARCHAR(150) NOT NULL,
  paragraph_text            TEXT NOT NULL,
  level                     ENUM('beginner','intermediate','advanced') NOT NULL DEFAULT 'beginner'
) ENGINE=InnoDB;

CREATE TABLE reading_questions (
  id                  INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  reading_id              INT UNSIGNED NOT NULL,
  question_type             ENUM('mcq','short_answer','main_idea','detail') NOT NULL,
  question_text              TEXT NOT NULL,
  option_a                   VARCHAR(255) NULL,
  option_b                   VARCHAR(255) NULL,
  option_c                   VARCHAR(255) NULL,
  option_d                   VARCHAR(255) NULL,
  correct_answer               VARCHAR(255) NOT NULL,
  FOREIGN KEY (reading_id) REFERENCES reading_content(id) ON DELETE CASCADE
) ENGINE=InnoDB;

CREATE TABLE listening_content (
  id                  INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  title                  VARCHAR(150) NOT NULL,
  audio_path                VARCHAR(255) NOT NULL,
  transcript                 TEXT NULL,
  level                       ENUM('beginner','intermediate','advanced') NOT NULL DEFAULT 'beginner'
) ENGINE=InnoDB;

CREATE TABLE listening_questions (
  id                  INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  listening_id             INT UNSIGNED NOT NULL,
  question_type               ENUM('mcq','fill_blank','short_answer') NOT NULL,
  question_text                TEXT NOT NULL,
  option_a                     VARCHAR(255) NULL,
  option_b                     VARCHAR(255) NULL,
  option_c                     VARCHAR(255) NULL,
  option_d                     VARCHAR(255) NULL,
  correct_answer                 VARCHAR(255) NOT NULL,
  FOREIGN KEY (listening_id) REFERENCES listening_content(id) ON DELETE CASCADE
) ENGINE=InnoDB;

-- =====================================================================
-- 9. WRITING + GRAMMAR CHECKER + PICTURE DESCRIPTION (AI-evaluated)
-- =====================================================================

CREATE TABLE writing_submissions (
  id                  INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  user_id               INT UNSIGNED NOT NULL,
  activity_type            ENUM('sentence','paragraph','daily_journal','topic_based','quick_check') NOT NULL,
  prompt_text               TEXT NULL,
  submitted_text             TEXT NOT NULL,
  ai_incorrect_part           TEXT NULL,
  ai_explanation               TEXT NULL,
  ai_correct_version            TEXT NULL,
  ai_better_version              TEXT NULL,
  ai_related_grammar_topic        VARCHAR(150) NULL,
  ai_score                         TINYINT UNSIGNED NULL,
  ai_issues_json                    TEXT NULL,   -- full structured multi-issue grammar-check result (JSON)
  submitted_at                      DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE
) ENGINE=InnoDB;

CREATE TABLE picture_descriptions (
  id                  INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  image_path             VARCHAR(255) NOT NULL,
  title                    VARCHAR(150) NULL,   -- optional short title shown in the admin panel
  instruction_text          TEXT NOT NULL DEFAULT 'Look at the picture and describe what you see in English.',
  reference_description       TEXT NULL,   -- internal only: what the scene actually shows, used to help AI judge relevance. Never sent to the frontend before submission.
  status                        ENUM('active','inactive') NOT NULL DEFAULT 'active',   -- inactive pictures are hidden from students but kept in the admin panel
  display_order                 SMALLINT UNSIGNED NOT NULL DEFAULT 0,
  created_at                       DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB;

CREATE TABLE picture_submissions (
  id                  INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  user_id               INT UNSIGNED NOT NULL,
  picture_id              INT UNSIGNED NOT NULL,
  submitted_text            TEXT NOT NULL,
  ai_mistakes                 TEXT NULL,
  ai_corrections                TEXT NULL,
  ai_explanation                  TEXT NULL,
  ai_improved_version              TEXT NULL,
  ai_score                          TINYINT UNSIGNED NULL,
  ai_feedback                        TEXT NULL,
  ai_issues_json                       TEXT NULL,   -- full structured multi-issue grammar-check result (JSON)
  submitted_at                        DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE,
  FOREIGN KEY (picture_id) REFERENCES picture_descriptions(id) ON DELETE CASCADE
) ENGINE=InnoDB;

-- =====================================================================
-- 10. AI CHAT & SPEAKING
-- =====================================================================

CREATE TABLE chat_history (
  id                  INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  user_id               INT UNSIGNED NOT NULL,
  conversation_id         CHAR(36) NOT NULL,          -- groups messages into one conversation thread
  sender                    ENUM('user','ai') NOT NULL,
  message_text                TEXT NOT NULL,
  input_mode                    ENUM('text','speech') NOT NULL DEFAULT 'text',
  is_deleted                      TINYINT(1) NOT NULL DEFAULT 0,   -- soft delete (keeps context history intact)
  edited_at                         DATETIME NULL,
  sent_at                             DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE,
  INDEX idx_chat_user_time (user_id, sent_at),
  INDEX idx_chat_conversation (conversation_id, sent_at)
) ENGINE=InnoDB;

-- =====================================================================
-- 11. PROGRESS / FAVORITES / ACHIEVEMENTS
-- =====================================================================

CREATE TABLE progress (
  id                  INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  user_id               INT UNSIGNED NOT NULL UNIQUE,
  grammar_lessons_completed  SMALLINT UNSIGNED NOT NULL DEFAULT 0,
  vocabulary_words_learned     SMALLINT UNSIGNED NOT NULL DEFAULT 0,
  quizzes_completed              SMALLINT UNSIGNED NOT NULL DEFAULT 0,
  reading_completed                SMALLINT UNSIGNED NOT NULL DEFAULT 0,
  listening_completed                SMALLINT UNSIGNED NOT NULL DEFAULT 0,
  writing_completed                    SMALLINT UNSIGNED NOT NULL DEFAULT 0,
  ai_conversations_count                 SMALLINT UNSIGNED NOT NULL DEFAULT 0,
  speaking_sessions_count                  SMALLINT UNSIGNED NOT NULL DEFAULT 0,
  daily_challenge_streak                     SMALLINT UNSIGNED NOT NULL DEFAULT 0,
  last_activity_at                             DATETIME NULL,
  FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE
) ENGINE=InnoDB;

CREATE TABLE favorites (
  id                  INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  user_id               INT UNSIGNED NOT NULL,
  item_type                ENUM('grammar','vocabulary','idiom','phrase','phrasal_verb','homophone') NOT NULL,
  item_id                    INT UNSIGNED NOT NULL,
  created_at                  DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  UNIQUE KEY uq_user_item (user_id, item_type, item_id),
  FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE
) ENGINE=InnoDB;

CREATE TABLE achievements (
  id                  INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  slug                  VARCHAR(100) NOT NULL UNIQUE,
  title                   VARCHAR(150) NOT NULL,
  description               VARCHAR(255) NOT NULL,
  icon                        VARCHAR(50) NULL
) ENGINE=InnoDB;

CREATE TABLE user_achievements (
  id                  INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  user_id               INT UNSIGNED NOT NULL,
  achievement_id           INT UNSIGNED NOT NULL,
  earned_at                  DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  UNIQUE KEY uq_user_achievement (user_id, achievement_id),
  FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE,
  FOREIGN KEY (achievement_id) REFERENCES achievements(id) ON DELETE CASCADE
) ENGINE=InnoDB;

-- =====================================================================
-- 12. FINAL ASSESSMENT / CERTIFICATE
-- =====================================================================

CREATE TABLE final_assessment_bank (
  id                  INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  section               ENUM('grammar','vocabulary','reading','general') NOT NULL,
  passage_text            TEXT NULL,              -- shared reading passage (repeated on each reading question row)
  question_text             TEXT NOT NULL,
  option_a                    VARCHAR(255) NOT NULL,
  option_b                      VARCHAR(255) NOT NULL,
  option_c                        VARCHAR(255) NULL,
  option_d                          VARCHAR(255) NULL,
  correct_option                      ENUM('a','b','c','d') NOT NULL,
  explanation                            TEXT NOT NULL,
  display_order                            TINYINT UNSIGNED NOT NULL DEFAULT 0
) ENGINE=InnoDB;

CREATE TABLE final_assessment (
  id                  INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  user_id               INT UNSIGNED NOT NULL,
  grammar_score            TINYINT UNSIGNED NOT NULL,
  vocabulary_score           TINYINT UNSIGNED NOT NULL,
  reading_score                TINYINT UNSIGNED NOT NULL,
  writing_score                  TINYINT UNSIGNED NOT NULL,
  general_english_score            TINYINT UNSIGNED NOT NULL,
  final_score                        TINYINT UNSIGNED NOT NULL,
  final_level                          ENUM('beginner','intermediate','advanced') NOT NULL,
  attempted_at                           DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE
) ENGINE=InnoDB;

CREATE TABLE certificates (
  id                  INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  user_id               INT UNSIGNED NOT NULL,
  final_assessment_id      INT UNSIGNED NOT NULL,
  certificate_code            VARCHAR(50) NOT NULL UNIQUE,   -- e.g. SW-2026-000123
  student_name                  VARCHAR(150) NOT NULL,
  score                            TINYINT UNSIGNED NOT NULL,
  level                              ENUM('beginner','intermediate','advanced') NOT NULL,
  issued_at                           DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE,
  FOREIGN KEY (final_assessment_id) REFERENCES final_assessment(id) ON DELETE CASCADE
) ENGINE=InnoDB;

-- =====================================================================
-- 13. NOTIFICATIONS
-- =====================================================================

CREATE TABLE notifications (
  id                  INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  user_id               INT UNSIGNED NOT NULL,
  notif_type              ENUM('daily_challenge','learning_reminder','achievement','quiz_result','certificate','other') NOT NULL,
  title                     VARCHAR(150) NOT NULL,
  message                     VARCHAR(255) NOT NULL,
  is_read                       TINYINT(1) NOT NULL DEFAULT 0,
  created_at                     DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE,
  INDEX idx_notif_user_read (user_id, is_read)
) ENGINE=InnoDB;

-- =====================================================================
-- Automatic Day-N Daily Challenge feature (dashboard widget)
-- =====================================================================
CREATE TABLE daily_topic_challenges (
  id                  INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  day_order           SMALLINT UNSIGNED NOT NULL UNIQUE,
  category            ENUM('speaking','vocabulary','grammar','pronunciation','conversation','daily_life','interview','tamil_to_english') NOT NULL,
  title               VARCHAR(150) NOT NULL,
  tamil_title         VARCHAR(150) NULL,
  instructions        TEXT NOT NULL
) ENGINE=InnoDB;

CREATE TABLE daily_topic_completions (
  id                  INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  user_id             INT UNSIGNED NOT NULL,
  day_number          INT UNSIGNED NOT NULL,
  challenge_id        INT UNSIGNED NOT NULL,
  completed_at        DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  UNIQUE KEY uniq_user_day (user_id, day_number),
  FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE,
  FOREIGN KEY (challenge_id) REFERENCES daily_topic_challenges(id) ON DELETE CASCADE
) ENGINE=InnoDB;

SET FOREIGN_KEY_CHECKS = 1;
