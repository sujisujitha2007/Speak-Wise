<?php
require_once __DIR__ . '/../config/app.php';
require_once __DIR__ . '/../config/database.php';

header('Content-Type: application/json; charset=utf-8');
$user = requireLogin();
$pdo = getDbConnection();

$stmt = $pdo->prepare('SELECT * FROM progress WHERE user_id = ?');
$stmt->execute([$user['id']]);
$progress = $stmt->fetch() ?: [];

$hasFinalAssessment = false;
$stmt = $pdo->prepare('SELECT id FROM final_assessment WHERE user_id = ? LIMIT 1');
$stmt->execute([$user['id']]);
$hasFinalAssessment = (bool)$stmt->fetch();

// slug => whether criteria is currently met
$criteria = [
    'first-quiz'                 => (int)($progress['quizzes_completed'] ?? 0) >= 1,
    'first-grammar-lesson'       => (int)($progress['grammar_lessons_completed'] ?? 0) >= 1,
    '10-words-learned'           => (int)($progress['vocabulary_words_learned'] ?? 0) >= 10,
    '50-words-learned'           => (int)($progress['vocabulary_words_learned'] ?? 0) >= 50,
    '7-day-streak'                => (int)($progress['daily_challenge_streak'] ?? 0) >= 7,
    'first-ai-chat'               => (int)($progress['ai_conversations_count'] ?? 0) >= 1,
    'first-speaking-practice'     => (int)($progress['speaking_sessions_count'] ?? 0) >= 1,
    'first-writing-practice'      => (int)($progress['writing_completed'] ?? 0) >= 1,
    'first-reading'                => (int)($progress['reading_completed'] ?? 0) >= 1,
    'first-listening'               => (int)($progress['listening_completed'] ?? 0) >= 1,
    'final-assessment-completed'      => $hasFinalAssessment,
];

$stmt = $pdo->prepare('SELECT achievement_id FROM user_achievements WHERE user_id = ?');
$stmt->execute([$user['id']]);
$earnedIds = array_map('intval', array_column($stmt->fetchAll(), 'achievement_id'));

$stmt = $pdo->query('SELECT id, slug, title, description, icon FROM achievements ORDER BY id');
$achievements = $stmt->fetchAll();

$newlyEarned = [];
foreach ($achievements as $a) {
    $alreadyEarned = in_array((int)$a['id'], $earnedIds, true);
    $meetsCriteria = $criteria[$a['slug']] ?? false;

    if (!$alreadyEarned && $meetsCriteria) {
        $pdo->prepare('INSERT IGNORE INTO user_achievements (user_id, achievement_id, earned_at) VALUES (?, ?, NOW())')
            ->execute([$user['id'], $a['id']]);
        $pdo->prepare(
            'INSERT INTO notifications (user_id, notif_type, title, message) VALUES (?, "achievement", "Achievement Unlocked!", ?)'
        )->execute([$user['id'], "You earned the \"{$a['title']}\" badge. {$a['description']}"]);
        $newlyEarned[] = $a['slug'];
        $alreadyEarned = true;
    }
    $a['earned'] = $alreadyEarned;
}

// Re-fetch earned_at timestamps for display
$stmt = $pdo->prepare('SELECT achievement_id, earned_at FROM user_achievements WHERE user_id = ?');
$stmt->execute([$user['id']]);
$earnedAtMap = [];
foreach ($stmt->fetchAll() as $row) {
    $earnedAtMap[(int)$row['achievement_id']] = $row['earned_at'];
}
foreach ($achievements as &$a) {
    $a['earned_at'] = $earnedAtMap[(int)$a['id']] ?? null;
}

jsonResponse(['success' => true, 'achievements' => $achievements, 'newly_earned' => $newlyEarned]);
