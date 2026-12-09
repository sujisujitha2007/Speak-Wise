-- =====================================================================
-- Migration 012: Automatic Day-N Daily Challenge feature
-- Run this ONLY if you already imported the original schema.sql
-- (phpMyAdmin > Import, or: mysql -u root -p speakwise < 012_daily_topic_challenge.sql)
--
-- This does NOT touch any existing table (users, progress, daily_challenges,
-- daily_challenge_completions, etc.) — it only adds two new tables.
-- =====================================================================

USE speakwise;

CREATE TABLE IF NOT EXISTS daily_topic_challenges (
  id                  INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  day_order           SMALLINT UNSIGNED NOT NULL UNIQUE,   -- position in the rotation (1, 2, 3, ...)
  category            ENUM('speaking','vocabulary','grammar','pronunciation','conversation','daily_life','interview','tamil_to_english') NOT NULL,
  title               VARCHAR(150) NOT NULL,
  tamil_title         VARCHAR(150) NULL,
  instructions        TEXT NOT NULL
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS daily_topic_completions (
  id                  INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  user_id             INT UNSIGNED NOT NULL,
  day_number          INT UNSIGNED NOT NULL,   -- the user's personal day count (days since their signup date)
  challenge_id        INT UNSIGNED NOT NULL,
  completed_at        DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  UNIQUE KEY uniq_user_day (user_id, day_number),
  FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE,
  FOREIGN KEY (challenge_id) REFERENCES daily_topic_challenges(id) ON DELETE CASCADE
) ENGINE=InnoDB;

INSERT IGNORE INTO daily_topic_challenges (day_order, category, title, tamil_title, instructions) VALUES
(1,  'speaking',          'Introduce Yourself',                  'உங்களை அறிமுகப்படுத்துங்கள்',
     'Write a 1-minute introduction: your name, age, place, and hobbies.'),
(2,  'speaking',          'Talk About Your Family',              'உங்கள் குடும்பத்தைப் பற்றி பேசுங்கள்',
     'Describe your family members and what each of them does, in 4-5 sentences.'),
(3,  'speaking',          'Describe Your Daily Routine',         'உங்கள் தினசரி வழக்கத்தை விவரிக்கவும்',
     'Explain your daily routine from morning to night, step by step.'),
(4,  'vocabulary',        'Learn and Use 5 New Words',           '5 புதிய வார்த்தைகளைக் கற்றுக்கொள்ளுங்கள்',
     'Pick 5 new English words today and use each one in its own sentence.'),
(5,  'speaking',          'Talk About Your Favourite Food',      'உங்களுக்கு பிடித்த உணவைப் பற்றி பேசுங்கள்',
     'Describe your favourite food, how it tastes, and why you like it.'),
(6,  'interview',         'Answer a Simple Interview Question',  'ஒரு எளிய நேர்காணல் கேள்விக்கு பதிலளிக்கவும்',
     'Answer out loud: "Tell me about yourself," as if you were in a job interview.'),
(7,  'speaking',          'Describe Your Weekend',               'உங்கள் வார இறுதியை விவரிக்கவும்',
     'Talk about what you did last weekend or what you plan to do this weekend.'),
(8,  'grammar',           'Practice Present Tense',              'நிகழ்காலத்தைப் பயிற்சி செய்யுங்கள்',
     'Write 5 sentences about your daily habits using the present tense correctly.'),
(9,  'tamil_to_english',  'Translate 5 Sentences',                '5 வாக்கியங்களை மொழிபெயர்க்கவும்',
     'Translate 5 simple Tamil sentences of your own into English.'),
(10, 'pronunciation',     'Practice Tricky Sounds',              'கடினமான ஒலிகளைப் பயிற்சி செய்யுங்கள்',
     'Practice saying words with the "th" sound out loud: think, this, three, mother, weather.'),
(11, 'conversation',      'Order Food at a Restaurant',          'உணவகத்தில் உணவு ஆர்டர் செய்யுங்கள்',
     'Practice a short conversation ordering food at a restaurant, asking for the menu and the bill.'),
(12, 'daily_life',        'Describe Your Neighbourhood',         'உங்கள் அக்கம்பக்கத்தை விவரிக்கவும்',
     'Describe the area where you live — nearby shops, people, and what you like about it.'),
(13, 'grammar',           'Practice Past Tense',                 'கடந்த காலத்தைப் பயிற்சி செய்யுங்கள்',
     'Write 5 sentences about what you did yesterday using the past tense correctly.'),
(14, 'vocabulary',        'Learn Synonyms',                      'ஒத்த சொற்களைக் கற்றுக்கொள்ளுங்கள்',
     'Find and write a synonym for each: happy, sad, big, small, good.'),
(15, 'speaking',          'Talk About Your Hobbies',             'உங்கள் பொழுதுபோக்குகளைப் பற்றி பேசுங்கள்',
     'Describe two hobbies you enjoy and explain why you like them.'),
(16, 'interview',         'Strengths and Weaknesses',            'பலம் மற்றும் பலவீனங்கள்',
     'Answer out loud: "What are your strengths and weaknesses?"'),
(17, 'conversation',      'Asking for Directions',               'வழி கேட்பது',
     'Practice a conversation asking for and giving directions to a nearby place.'),
(18, 'tamil_to_english',  'Daily Conversation Practice',         'தினசரி உரையாடல் பயிற்சி',
     'Translate 5 common daily-use phrases from Tamil into English.'),
(19, 'pronunciation',     'Word Stress Practice',                'சொல் அழுத்த பயிற்சி',
     'Practice the stress in: photograph, photographer, photographic.'),
(20, 'grammar',           'Practice Future Tense',               'எதிர்காலத்தைப் பயிற்சி செய்யுங்கள்',
     'Write 5 sentences about your plans for next week using the future tense.'),
(21, 'daily_life',        'Describe Your City or Town',          'உங்கள் ஊரை விவரிக்கவும்',
     'Describe your city or town to someone visiting it for the first time.'),
(22, 'speaking',          'Talk About a Festival',               'ஒரு பண்டிகையைப் பற்றி பேசுங்கள்',
     'Describe a festival you celebrate and how your family celebrates it.'),
(23, 'vocabulary',        'Learn 3 Phrasal Verbs',               'சொற்றொடர் வினைச்சொற்கள்',
     'Learn 3 new phrasal verbs today and use each one in a sentence.'),
(24, 'interview',         'Why Should We Hire You?',             'ஏன் உங்களை பணியமர்த்த வேண்டும்?',
     'Answer out loud: "Why should we hire you?" as if in a job interview.'),
(25, 'conversation',      'Making a Phone Call',                 'தொலைபேசி அழைப்பு',
     'Practice a phone conversation making an appointment or a booking.'),
(26, 'grammar',           'Subject-Verb Agreement',              'எழுவாய்-வினை ஒப்புமை',
     'Write 5 sentences and check that the subject and verb agree correctly.'),
(27, 'daily_life',        'Talk About Your Dream Job',           'உங்கள் கனவு வேலையைப் பற்றி பேசுங்கள்',
     'Describe your dream job and explain why you want to do it.'),
(28, 'pronunciation',     'Practice Silent Letters',             'மௌன எழுத்துக்கள்',
     'Practice saying words with silent letters: know, honest, hour, listen.'),
(29, 'tamil_to_english',  'Describe a Picture',                  'ஒரு படத்தை விவரிக்கவும்',
     'Look at anything around you, think about it in Tamil, then describe it in English.'),
(30, 'speaking',          'Talk About a Book or Movie',          'ஒரு புத்தகம் அல்லது படத்தைப் பற்றி பேசுங்கள்',
     'Describe a book or movie you enjoyed recently and why you liked it.'),
(31, 'interview',         'Mock Interview',                      'பயிற்சி நேர்காணல்',
     'Do a full mock interview for yourself: answer 5 common interview questions in a row.'),
(32, 'conversation',      'Small Talk Practice',                 'சிறு உரையாடல் பயிற்சி',
     'Practice small talk: greet someone, talk about the weather, and ask how they are.');
