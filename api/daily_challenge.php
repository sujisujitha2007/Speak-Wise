<?php
require_once __DIR__ . '/../config/app.php';
require_once __DIR__ . '/../config/database.php';

header('Content-Type: application/json; charset=utf-8');
$user = requireLogin();
$pdo = getDbConnection();

$today = date('Y-m-d');
$dayOfYear = (int)date('z'); // 0-365, used to deterministically rotate content

/**
 * Picks a row id deterministically for "today" from a table, cycling through
 * all rows over time so every item eventually gets featured.
 */
function pickForToday(PDO $pdo, string $table, string $idCol, int $dayOfYear): ?int
{
    $stmt = $pdo->query("SELECT {$idCol} AS id FROM {$table} ORDER BY {$idCol}");
    $ids = array_column($stmt->fetchAll(), 'id');
    if (empty($ids)) return null;
    return (int)$ids[$dayOfYear % count($ids)];
}

function getOrCreateTodayChallenge(PDO $pdo, string $today, int $dayOfYear): array
{
    $stmt = $pdo->prepare('SELECT * FROM daily_challenges WHERE challenge_date = ?');
    $stmt->execute([$today]);
    $challenge = $stmt->fetch();
    if ($challenge) return $challenge;

    $vocabId   = pickForToday($pdo, 'vocabulary', 'id', $dayOfYear);
    $topicId   = pickForToday($pdo, 'grammar_topics', 'id', $dayOfYear);
    $idiomId   = pickForToday($pdo, 'idioms', 'id', $dayOfYear);
    $phraseId  = pickForToday($pdo, 'phrases', 'id', $dayOfYear);
    $pvId      = pickForToday($pdo, 'phrasal_verbs', 'id', $dayOfYear);
    $quizId    = pickForToday($pdo, 'quizzes', 'id', $dayOfYear);

    $topicName = 'grammar';
    if ($topicId) {
        $t = $pdo->prepare('SELECT name FROM grammar_topics WHERE id = ?');
        $t->execute([$topicId]);
        $topicName = $t->fetchColumn() ?: 'grammar';
    }

    $grammarText  = "Today's grammar focus is {$topicName}. Write 3 sentences using it correctly.";
    $speakingText = "Describe what you did this morning in English, out loud, for one minute.";
    $sentenceText = "Make one sentence using today's idiom and today's phrasal verb together.";

    $stmt = $pdo->prepare(
        'INSERT INTO daily_challenges
         (challenge_date, word_of_day_vocab_id, grammar_topic_of_day_id, idiom_of_day_id, phrase_of_day_id,
          phrasal_verb_of_day_id, quiz_of_day_quiz_id, grammar_challenge_text, speaking_challenge_text, sentence_challenge_text)
         VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?)'
    );
    $stmt->execute([$today, $vocabId, $topicId, $idiomId, $phraseId, $pvId, $quizId, $grammarText, $speakingText, $sentenceText]);

    $stmt = $pdo->prepare('SELECT * FROM daily_challenges WHERE challenge_date = ?');
    $stmt->execute([$today]);
    return $stmt->fetch();
}

$challenge = getOrCreateTodayChallenge($pdo, $today, $dayOfYear);

if ($_SERVER['REQUEST_METHOD'] === 'GET') {
    // ---- Enrich with joined details ----
    $details = ['challenge_date' => $challenge['challenge_date']];

    if ($challenge['word_of_day_vocab_id']) {
        $s = $pdo->prepare('SELECT english_word, tamil_word, example_sentence_en FROM vocabulary WHERE id = ?');
        $s->execute([$challenge['word_of_day_vocab_id']]);
        $details['word_of_day'] = $s->fetch() ?: null;
    }
    if ($challenge['grammar_topic_of_day_id']) {
        $s = $pdo->prepare('SELECT slug, name, tamil_name FROM grammar_topics WHERE id = ?');
        $s->execute([$challenge['grammar_topic_of_day_id']]);
        $details['grammar_topic_of_day'] = $s->fetch() ?: null;
    }
    if ($challenge['idiom_of_day_id']) {
        $s = $pdo->prepare('SELECT idiom_text, tamil_meaning, explanation FROM idioms WHERE id = ?');
        $s->execute([$challenge['idiom_of_day_id']]);
        $details['idiom_of_day'] = $s->fetch() ?: null;
    }
    if ($challenge['phrase_of_day_id']) {
        $s = $pdo->prepare('SELECT phrase_text, tamil_meaning, explanation FROM phrases WHERE id = ?');
        $s->execute([$challenge['phrase_of_day_id']]);
        $details['phrase_of_day'] = $s->fetch() ?: null;
    }
    if ($challenge['phrasal_verb_of_day_id']) {
        $s = $pdo->prepare('SELECT phrasal_verb_text, tamil_meaning, explanation FROM phrasal_verbs WHERE id = ?');
        $s->execute([$challenge['phrasal_verb_of_day_id']]);
        $details['phrasal_verb_of_day'] = $s->fetch() ?: null;
    }
    if ($challenge['quiz_of_day_quiz_id']) {
        $s = $pdo->prepare('SELECT id, title, quiz_type FROM quizzes WHERE id = ?');
        $s->execute([$challenge['quiz_of_day_quiz_id']]);
        $details['quiz_of_day'] = $s->fetch() ?: null;
    }

    $details['grammar_challenge_text']  = $challenge['grammar_challenge_text'];
    $details['speaking_challenge_text'] = $challenge['speaking_challenge_text'];
    $details['sentence_challenge_text'] = $challenge['sentence_challenge_text'];

    // ---- Completion status + current streak ----
    $stmt = $pdo->prepare('SELECT id FROM daily_challenge_completions WHERE user_id = ? AND challenge_id = ?');
    $stmt->execute([$user['id'], $challenge['id']]);
    $details['completed_today'] = (bool)$stmt->fetch();

    $stmt = $pdo->prepare('SELECT daily_challenge_streak FROM progress WHERE user_id = ?');
    $stmt->execute([$user['id']]);
    $details['streak'] = (int)($stmt->fetchColumn() ?: 0);

    jsonResponse(['success' => true, 'challenge' => $details]);
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    // ---- Mark today's challenge complete + update streak ----
    $stmt = $pdo->prepare('SELECT id FROM daily_challenge_completions WHERE user_id = ? AND challenge_id = ?');
    $stmt->execute([$user['id'], $challenge['id']]);
    if ($stmt->fetch()) {
        jsonResponse(['success' => false, 'message' => 'Already completed today.']);
    }

    // Was yesterday's challenge completed by this user?
    $yesterday = date('Y-m-d', strtotime('-1 day'));
    $stmt = $pdo->prepare(
        'SELECT dcc.streak_count FROM daily_challenge_completions dcc
         JOIN daily_challenges dc ON dc.id = dcc.challenge_id
         WHERE dcc.user_id = ? AND dc.challenge_date = ?'
    );
    $stmt->execute([$user['id'], $yesterday]);
    $prevStreak = (int)($stmt->fetchColumn() ?: 0);
    $newStreak = $prevStreak > 0 ? $prevStreak + 1 : 1;

    $stmt = $pdo->prepare(
        'INSERT INTO daily_challenge_completions (user_id, challenge_id, completed_at, streak_count) VALUES (?, ?, NOW(), ?)'
    );
    $stmt->execute([$user['id'], $challenge['id'], $newStreak]);

    $pdo->prepare(
        'UPDATE progress SET daily_challenge_streak = ?, last_activity_at = NOW() WHERE user_id = ?'
    )->execute([$newStreak, $user['id']]);

    $pdo->prepare(
        'INSERT INTO notifications (user_id, notif_type, title, message) VALUES (?, "daily_challenge", "Challenge Complete!", ?)'
    )->execute([$user['id'], "Great job! You're on a {$newStreak}-day streak. Keep it going tomorrow."]);

    jsonResponse(['success' => true, 'streak' => $newStreak]);
}

jsonResponse(['success' => false, 'message' => 'Invalid request method.'], 405);
