-- =====================================================================
-- Migration 014: Daily Conversation — realistic 8-line dialogues
-- Run this ONLY if you already imported the original schema.sql/seed.sql.
--
-- What this does:
--   1. Adds a `speaker_role` column (e.g. "Customer", "Waiter") so each
--      line can show who is speaking — this does not remove any existing
--      column.
--   2. Replaces the old daily_conversations rows (which were just 2
--      unrelated Tamil/English phrase pairs per category) with a full,
--      realistic 8-line conversation between two speakers for EVERY
--      existing category. No categories are removed or renamed.
-- =====================================================================

USE speakwise;

ALTER TABLE daily_conversations
  ADD COLUMN IF NOT EXISTS speaker_role VARCHAR(60) NOT NULL DEFAULT '' AFTER scenario;

-- Replace the old short/unrelated content. Nothing outside this table
-- references daily_conversations.id, so it is safe to clear and reseed.
DELETE FROM daily_conversations;

-- ---- Restaurant: Customer <-> Waiter ----
INSERT INTO daily_conversations (id, scenario, speaker_role, tamil_sentence, english_sentence, display_order) VALUES
(1,  'Restaurant', 'Waiter',   'மாலை வணக்கம்! எங்கள் உணவகத்திற்கு வரவேற்கிறோம். உங்களுடன் எத்தனை பேர் இருக்கிறீர்கள்?', 'Good evening! Welcome to our restaurant. How many people are with you?', 1),
(2,  'Restaurant', 'Customer', 'மாலை வணக்கம். நாங்கள் மூன்று பேர்.', 'Good evening. We are three people.', 2),
(3,  'Restaurant', 'Waiter',   'தயவுசெய்து இந்தப் பக்கமாக வாருங்கள். இதோ மெனு.', 'Please come this way. Here is the menu.', 3),
(4,  'Restaurant', 'Customer', 'நன்றி. இன்றைய சிறப்பு உணவு என்ன?', 'Thank you. What is today\'s special dish?', 4),
(5,  'Restaurant', 'Waiter',   'இன்றைய சிறப்பு உணவு சிக்கன் பிரியாணி. இது மிகவும் சுவையாக இருக்கும்.', 'Today\'s special is chicken biryani. It is very tasty.', 5),
(6,  'Restaurant', 'Customer', 'சரி, மூன்று தட்டு சிக்கன் பிரியாணியும் மூன்று கிளாஸ் தண்ணீரும் கொண்டு வாருங்கள்.', 'Okay, please bring three plates of chicken biryani and three glasses of water.', 6),
(7,  'Restaurant', 'Waiter',   'சரி ஐயா. பத்து நிமிடத்தில் கொண்டு வருகிறேன்.', 'Sure, sir. I will bring it in ten minutes.', 7),
(8,  'Restaurant', 'Customer', 'நன்றி. உணவுக்குப் பிறகு பில் கொண்டு வாருங்கள்.', 'Thank you. Please bring the bill after the food.', 8);

-- ---- Hotel: Guest <-> Receptionist ----
INSERT INTO daily_conversations (id, scenario, speaker_role, tamil_sentence, english_sentence, display_order) VALUES
(9,  'Hotel', 'Guest',        'காலை வணக்கம். எனக்கு இரண்டு இரவுக்கு ஒரு அறை வேண்டும்.', 'Good morning. I need a room for two nights.', 9),
(10, 'Hotel', 'Receptionist', 'காலை வணக்கம் ஐயா. உங்களுக்கு சிங்கிள் அறையா அல்லது டபுள் அறையா வேண்டும்?', 'Good morning, sir. Do you want a single room or a double room?', 10),
(11, 'Hotel', 'Guest',        'டபுள் அறை வேண்டும். காலை உணவு அதில் அடங்குமா?', 'A double room, please. Is breakfast included?', 11),
(12, 'Hotel', 'Receptionist', 'ஆம், காலை 7 முதல் 9 மணி வரை காலை உணவு அடங்கும்.', 'Yes, breakfast is included from 7 to 9 in the morning.', 12),
(13, 'Hotel', 'Guest',        'நல்லது. அறையில் வைஃபை இருக்கிறதா?', 'Great. Does the room have Wi-Fi?', 13),
(14, 'Hotel', 'Receptionist', 'ஆம், எல்லா அறைகளிலும் இலவச வைஃபை உண்டு.', 'Yes, Wi-Fi is free in all rooms.', 14),
(15, 'Hotel', 'Guest',        'செக் அவுட் நேரம் என்ன?', 'What time is checkout?', 15),
(16, 'Hotel', 'Receptionist', 'செக் அவுட் நேரம் காலை 11 மணி. இதோ உங்கள் அறை சாவி.', 'Checkout time is 11 AM. Here is your room key.', 16);

-- ---- Asking Directions: Stranger <-> Stranger ----
INSERT INTO daily_conversations (id, scenario, speaker_role, tamil_sentence, english_sentence, display_order) VALUES
(17, 'Asking Directions', 'Stranger 1', 'மன்னிக்கவும், நீங்கள் எனக்கு உதவ முடியுமா? நான் பேருந்து நிலையத்தைத் தேடுகிறேன்.', 'Excuse me, could you help me? I am looking for the bus stand.', 17),
(18, 'Asking Directions', 'Stranger 2', 'நிச்சயமாக. இந்த சாலையில் நேராக இரண்டு நிமிடம் செல்லுங்கள்.', 'Sure. Go straight on this road for two minutes.', 18),
(19, 'Asking Directions', 'Stranger 1', 'அதற்குப் பிறகு எங்கே திரும்ப வேண்டும்?', 'Then where should I turn?', 19),
(20, 'Asking Directions', 'Stranger 2', 'பெரிய கோவிலில் இடதுபுறம் திரும்புங்கள். அதற்குப் பின் உடனே பேருந்து நிலையம் இருக்கும்.', 'Turn left at the big temple. The bus stand is just after that.', 20),
(21, 'Asking Directions', 'Stranger 1', 'இங்கிருந்து தூரமா?', 'Is it far from here?', 21),
(22, 'Asking Directions', 'Stranger 2', 'இல்லை, ஐந்து நிமிட நடைதூரம் தான்.', 'No, it is only a five-minute walk.', 22),
(23, 'Asking Directions', 'Stranger 1', 'உங்கள் உதவிக்கு மிக்க நன்றி.', 'Thank you so much for your help.', 23),
(24, 'Asking Directions', 'Stranger 2', 'பரவாயில்லை. பயணம் பாதுகாப்பாக இருக்கட்டும்!', 'You\'re welcome. Have a safe trip!', 24);

-- ---- Bus / Transport: Passenger <-> Conductor ----
INSERT INTO daily_conversations (id, scenario, speaker_role, tamil_sentence, english_sentence, display_order) VALUES
(25, 'Bus / Transport', 'Passenger', 'மன்னிக்கவும், இந்த பேருந்து ரயில் நிலையத்திற்குச் செல்லுமா?', 'Excuse me, does this bus go to the railway station?', 25),
(26, 'Bus / Transport', 'Conductor', 'ஆம், இந்த பேருந்து ரயில் நிலையத்திற்குச் செல்லும்.', 'Yes, this bus goes to the railway station.', 26),
(27, 'Bus / Transport', 'Passenger', 'டிக்கெட் விலை என்ன?', 'How much is the ticket?', 27),
(28, 'Bus / Transport', 'Conductor', 'டிக்கெட் பதினைந்து ரூபாய்.', 'The ticket is fifteen rupees.', 28),
(29, 'Bus / Transport', 'Passenger', 'இதோ பணம். நிலையத்திற்கு எத்தனை நிறுத்தங்கள் இருக்கும்?', 'Here you go. How many stops to the station?', 29),
(30, 'Bus / Transport', 'Conductor', 'இங்கிருந்து சுமார் ஆறு நிறுத்தங்கள் இருக்கும்.', 'It is about six stops from here.', 30),
(31, 'Bus / Transport', 'Passenger', 'நிறுத்தம் வந்ததும் தயவுசெய்து சொல்லுங்கள்.', 'Please tell me when we reach the stop.', 31),
(32, 'Bus / Transport', 'Conductor', 'சரி, நான் சொல்கிறேன். தயவுசெய்து உட்காருங்கள்.', 'Sure, I will tell you. Please sit down.', 32);

-- ---- Shopping: Customer <-> Shopkeeper (clothes/general store) ----
INSERT INTO daily_conversations (id, scenario, speaker_role, tamil_sentence, english_sentence, display_order) VALUES
(33, 'Shopping', 'Customer',   'வணக்கம், எனக்கு ஒரு நீல நிற சட்டை வேண்டும்.', 'Hello, I am looking for a blue shirt.', 33),
(34, 'Shopping', 'Shopkeeper', 'வணக்கம்! எங்களிடம் நிறைய நீல நிற சட்டைகள் உள்ளன. உங்களுக்கு என்ன சைஸ் வேண்டும்?', 'Hello! We have many blue shirts. What size do you need?', 34),
(35, 'Shopping', 'Customer',   'எனக்கு லார்ஜ் சைஸ் வேண்டும். இந்த சட்டையின் விலை என்ன?', 'I need a large size. What is the price of this shirt?', 35),
(36, 'Shopping', 'Shopkeeper', 'இந்த சட்டைக்கு அறுநூறு ரூபாய்.', 'This shirt costs six hundred rupees.', 36),
(37, 'Shopping', 'Customer',   'கொஞ்சம் தள்ளுபடி தர முடியுமா?', 'Can you give a little discount?', 37),
(38, 'Shopping', 'Shopkeeper', 'சரி, ஐந்நூற்று ஐம்பது ரூபாய்க்குத் தரலாம்.', 'Okay, I can give it for five hundred and fifty rupees.', 38),
(39, 'Shopping', 'Customer',   'பரவாயில்லை. இதை நான் எடுத்துக்கொள்கிறேன்.', 'That\'s fine. I will take this one.', 39),
(40, 'Shopping', 'Shopkeeper', 'நன்றி. இதோ உங்கள் பில்.', 'Thank you. Here is your bill.', 40);

-- ---- Vegetable Shop: Customer <-> Shopkeeper (produce) ----
INSERT INTO daily_conversations (id, scenario, speaker_role, tamil_sentence, english_sentence, display_order) VALUES
(41, 'Vegetable Shop', 'Customer',   'காலை வணக்கம். தக்காளி கிலோ எவ்வளவு?', 'Good morning. How much per kilo for tomatoes?', 41),
(42, 'Vegetable Shop', 'Shopkeeper', 'காலை வணக்கம். தக்காளி கிலோ நாற்பது ரூபாய்.', 'Good morning. Tomatoes are forty rupees per kilo.', 42),
(43, 'Vegetable Shop', 'Customer',   'இது புதிதாக இருக்கா? எனக்கு இரண்டு கிலோ கொடுங்கள்.', 'Is it fresh? Please give me two kilos.', 43),
(44, 'Vegetable Shop', 'Shopkeeper', 'ஆம், இன்று காலைதான் புதிதாக வந்தது. இதோ எடுத்துக்கொள்ளுங்கள்.', 'Yes, it came fresh this morning. Here you go.', 44),
(45, 'Vegetable Shop', 'Customer',   'வெங்காயமும் உருளைக்கிழங்கும் இருக்கிறதா?', 'Do you have onions and potatoes too?', 45),
(46, 'Vegetable Shop', 'Shopkeeper', 'ஆம், இரண்டும் இருக்கிறது. எவ்வளவு வேண்டும்?', 'Yes, both are available. How much do you need?', 46),
(47, 'Vegetable Shop', 'Customer',   'ஒரு கிலோ வெங்காயமும் ஒரு கிலோ உருளைக்கிழங்கும் கொடுங்கள்.', 'One kilo onions and one kilo potatoes, please.', 47),
(48, 'Vegetable Shop', 'Shopkeeper', 'சரி. மொத்தம் நூற்று ஐம்பது ரூபாய்.', 'Okay. That is one hundred and fifty rupees in total.', 48);

-- ---- Friends: Friend <-> Friend ----
INSERT INTO daily_conversations (id, scenario, speaker_role, tamil_sentence, english_sentence, display_order) VALUES
(49, 'Friends', 'Friend A', 'ஹாய்! இன்று மாலை என்ன செய்யப் போகிறாய்?', 'Hi! What are you doing this evening?', 49),
(50, 'Friends', 'Friend B', 'ஒன்றும் இல்லை. வீட்டில் ஓய்வெடுக்கிறேன். ஏன் கேட்கிறாய்?', 'Nothing much. I am just relaxing at home. Why?', 50),
(51, 'Friends', 'Friend A', 'நாம் சினிமா பார்க்கப் போகலாமா?', 'Shall we go and watch a movie?', 51),
(52, 'Friends', 'Friend B', 'அது சூப்பர்! சினிமா எத்தனை மணிக்கு தொடங்கும்?', 'That sounds great! What time does the movie start?', 52),
(53, 'Friends', 'Friend A', '6 மணிக்கு தொடங்கும். தியேட்டரில் சந்திப்போம்.', 'It starts at 6 o\'clock. Let\'s meet at the theater.', 53),
(54, 'Friends', 'Friend B', 'சரி, நான் 5:45 மணிக்குள் வருகிறேன். அதற்கு முன் காபி குடிக்கலாமா?', 'Okay, I will come by 5:45. Should we have coffee before that?', 54),
(55, 'Friends', 'Friend A', 'ஆம், முதலில் காபி குடிக்கலாம். தியேட்டர் அருகில் ஒரு நல்ல கடை இருக்கிறது.', 'Yes, let\'s have coffee first. There is a nice shop near the theater.', 55),
(56, 'Friends', 'Friend B', 'சூப்பர். மாலையில் அங்கே சந்திக்கலாம்!', 'Perfect. See you there in the evening!', 56);

-- ---- College: Student <-> Teacher (Madam) ----
INSERT INTO daily_conversations (id, scenario, speaker_role, tamil_sentence, english_sentence, display_order) VALUES
(57, 'College', 'Student', 'மேடம், எனக்கு இந்த பாடம் பற்றி ஒரு doubt இருக்கு.', 'Madam, I have a doubt about this topic.', 57),
(58, 'College', 'Teacher', 'சரி. உன் doubt என்ன?', 'Sure. What is your doubt?', 58),
(59, 'College', 'Student', 'இந்த கிராமர் rule எனக்குப் புரியவில்லை. மறுபடியும் விளக்குகிறீர்களா?', 'I don\'t understand this grammar rule. Can you explain again?', 59),
(60, 'College', 'Teacher', 'நிச்சயமாக. எந்த வாக்கியம் உனக்கு குழப்பமாக இருக்கு?', 'Of course. Which sentence is confusing you?', 60),
(61, 'College', 'Student', 'இது தான் — "She have gone to college." இது சரியா?', 'This one — "She have gone to college." Is it correct?', 61),
(62, 'College', 'Teacher', 'இல்லை, இது தவறு. "She has gone to college." என்று இருக்க வேண்டும்.', 'No, it is wrong. It should be "She has gone to college."', 62),
(63, 'College', 'Student', 'ஓ, இப்போது புரிகிறது. நன்றி மேடம்.', 'Oh, I understand now. Thank you, Madam.', 63),
(64, 'College', 'Teacher', 'பரவாயில்லை. வீட்டில் இது போன்ற வாக்கியங்களை மேலும் பயிற்சி செய்.', 'You\'re welcome. Practice more sentences like this at home.', 64);

-- ---- Hospital: Patient <-> Receptionist ----
INSERT INTO daily_conversations (id, scenario, speaker_role, tamil_sentence, english_sentence, display_order) VALUES
(65, 'Hospital', 'Patient',      'காலை வணக்கம். எனக்கு நேற்று முதல் காய்ச்சல் இருக்கிறது.', 'Good morning. I have a fever since yesterday.', 65),
(66, 'Hospital', 'Receptionist', 'காலை வணக்கம். இந்த படிவத்தை நிரப்பி உங்கள் முறைக்காக காத்திருங்கள்.', 'Good morning. Please fill this form and wait for your turn.', 66),
(67, 'Hospital', 'Patient',      'சரி. நான் எவ்வளவு நேரம் காத்திருக்க வேண்டும்?', 'Okay. How long will I have to wait?', 67),
(68, 'Hospital', 'Receptionist', 'சுமார் பதினைந்து நிமிடத்தில் மருத்துவர் உங்களை அழைப்பார்.', 'The doctor will call you in about fifteen minutes.', 68),
(69, 'Hospital', 'Patient',      'நன்றி. அதோடு, மருந்தை எப்போது எடுக்க வேண்டும்?', 'Thank you. Also, when should I take the medicine?', 69),
(70, 'Hospital', 'Receptionist', 'உங்களைப் பரிசோதித்த பிறகு மருத்துவர் சரியான நேரத்தைச் சொல்வார்.', 'The doctor will tell you the correct timing after checking you.', 70),
(71, 'Hospital', 'Patient',      'சரி. நான் எங்கே உட்கார்ந்து காத்திருக்க வேண்டும்?', 'Alright. Where should I sit and wait?', 71),
(72, 'Hospital', 'Receptionist', 'தயவுசெய்து கதவு அருகில் உள்ள அந்த பெஞ்சில் உட்காருங்கள்.', 'Please sit on that bench near the door.', 72);

-- ---- Bank: Customer <-> Bank Staff ----
INSERT INTO daily_conversations (id, scenario, speaker_role, tamil_sentence, english_sentence, display_order) VALUES
(73, 'Bank', 'Customer',   'காலை வணக்கம். எனக்கு ஒரு சேமிப்பு கணக்கு திறக்க வேண்டும்.', 'Good morning. I need to open a savings account.', 73),
(74, 'Bank', 'Bank Staff', 'காலை வணக்கம் ஐயா. உங்களிடம் ஆதார் கார்டும் பான் கார்டும் இருக்கிறதா?', 'Good morning, sir. Do you have your Aadhaar card and PAN card?', 74),
(75, 'Bank', 'Customer',   'ஆம், இரண்டும் என்னிடம் இருக்கிறது.', 'Yes, I have both with me.', 75),
(76, 'Bank', 'Bank Staff', 'நல்லது. இந்த படிவத்தை நிரப்பி ஒரு போட்டோவை ஒட்டவும்.', 'Great. Please fill this form and attach a photo.', 76),
(77, 'Bank', 'Customer',   'சரி. குறைந்தபட்சம் எவ்வளவு பணம் கணக்கில் இருக்க வேண்டும்?', 'Okay. How much minimum balance is required?', 77),
(78, 'Bank', 'Bank Staff', 'குறைந்தபட்சம் ஆயிரம் ரூபாய் இருக்க வேண்டும்.', 'You need to keep a minimum balance of one thousand rupees.', 78),
(79, 'Bank', 'Customer',   'புரிந்தது. பணம் எடுக்க பிறகு எங்கே செல்ல வேண்டும்?', 'Understood. Where should I go to withdraw money later?', 79),
(80, 'Bank', 'Bank Staff', 'வெளியே இருக்கும் ஏடிஎம்-ஐ பயன்படுத்தலாம், அல்லது இந்த கவுன்டருக்கு வரலாம்.', 'You can use the ATM outside, or come to this counter.', 80);
