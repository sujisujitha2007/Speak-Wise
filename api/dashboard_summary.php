<?php
require_once __DIR__ . '/../config/app.php';
require_once __DIR__ . '/../config/database.php';

header('Content-Type: application/json; charset=utf-8');
$user = requireLogin();
$pdo = getDbConnection();

// ---------- Core progress row ----------
$stmt = $pdo->prepare('SELECT * FROM progress WHERE user_id = ?');
$stmt->execute([$user['id']]);
$progress = $stmt->fetch();
if (!$progress) {
    $pdo->prepare('INSERT INTO progress (user_id) VALUES (?)')->execute([$user['id']]);
    $stmt->execute([$user['id']]);
    $progress = $stmt->fetch();
}

// ---------- Stat tiles ----------
$totalLessons = (int)$pdo->query('SELECT COUNT(*) FROM grammar_lessons WHERE is_active = 1')->fetchColumn();
$totalVocab   = (int)$pdo->query('SELECT COUNT(*) FROM vocabulary')->fetchColumn();
$totalScenarios = (int)$pdo->query('SELECT COUNT(DISTINCT scenario) FROM daily_conversations')->fetchColumn();
$totalQuizzes = (int)$pdo->query('SELECT COUNT(*) FROM grammar_quizzes')->fetchColumn()
              + (int)$pdo->query('SELECT COUNT(*) FROM quizzes')->fetchColumn();

$stmt = $pdo->prepare(
    'SELECT COALESCE(SUM(score),0) AS s, COALESCE(SUM(total_questions),0) AS t, COUNT(*) AS c FROM (
        SELECT score, total_questions FROM grammar_quiz_attempts WHERE user_id = ?
        UNION ALL
        SELECT score, total_questions FROM quiz_attempts WHERE user_id = ?
     ) all_attempts'
);
$stmt->execute([$user['id'], $user['id']]);
$scoreRow = $stmt->fetch();
$quizzesTaken = (int)$scoreRow['c'];
$averageScore = $scoreRow['t'] > 0 ? round(($scoreRow['s'] / $scoreRow['t']) * 100) : 0;

$stats = [
    'lessons_completed' => (int)$progress['grammar_lessons_completed'],
    'total_lessons'     => $totalLessons,
    'quizzes_taken'     => $quizzesTaken,
    'average_score'     => $averageScore,
    'day_streak'        => (int)$progress['daily_challenge_streak'],
];

// ---------- Per-module progress bars ----------
function pct($num, $den) { return $den > 0 ? min(100, round(($num / $den) * 100)) : 0; }

$moduleProgress = [
    'vocabulary'    => pct($progress['vocabulary_words_learned'], $totalVocab),
    'grammar'       => pct($progress['grammar_lessons_completed'], $totalLessons),
    'conversations' => pct($progress['ai_conversations_count'], max($totalScenarios, 1)),
    'quizzes'       => pct($quizzesTaken, $totalQuizzes),
];
$overallProgress = (int)round(array_sum($moduleProgress) / count($moduleProgress));

// ---------- Daily vocabulary word (deterministic per day, "Next Word" picks a fresh random one) ----------
if (!empty($_GET['random_word'])) {
    $word = $pdo->query(
        'SELECT english_word, tamil_word, pronunciation, example_sentence_en, example_sentence_ta
         FROM vocabulary ORDER BY RAND() LIMIT 1'
    )->fetch();
} else if ($totalVocab > 0) {
    $offset = (int)date('z') % $totalVocab; // day-of-year rotates the word
    $stmt = $pdo->prepare(
        'SELECT english_word, tamil_word, pronunciation, example_sentence_en, example_sentence_ta
         FROM vocabulary ORDER BY id LIMIT 1 OFFSET ?'
    );
    $stmt->execute([$offset]);
    $word = $stmt->fetch();
} else {
    $word = null;
}

// ---------- Idiom of the day ----------
$idiom = $pdo->query(
    'SELECT idiom_text, tamil_meaning, examples FROM idioms ORDER BY RAND() LIMIT 1'
)->fetch();
if ($idiom) $idiom['examples'] = json_decode($idiom['examples'] ?? '[]', true);

// ---------- Next recommended grammar lesson (first one this user hasn't attempted) ----------
$stmt = $pdo->prepare(
    "SELECT gl.slug AS lesson_slug, gl.title, gl.tamil_title, gt.slug AS topic_slug, gt.name AS topic_name
     FROM grammar_lessons gl
     JOIN grammar_topics gt ON gt.id = gl.topic_id
     LEFT JOIN grammar_quizzes gq ON gq.lesson_id = gl.id
     LEFT JOIN grammar_quiz_attempts gqa ON gqa.quiz_id = gq.id AND gqa.user_id = ?
     WHERE gl.is_active = 1 AND gqa.id IS NULL
     ORDER BY gt.display_order, gl.display_order
     LIMIT 1"
);
$stmt->execute([$user['id']]);
$nextLesson = $stmt->fetch();
if (!$nextLesson) {
    // Everything attempted at least once — just point back at the first lesson
    $nextLesson = $pdo->query(
        "SELECT gl.slug AS lesson_slug, gl.title, gl.tamil_title, gt.slug AS topic_slug, gt.name AS topic_name
         FROM grammar_lessons gl JOIN grammar_topics gt ON gt.id = gl.topic_id
         WHERE gl.is_active = 1 ORDER BY gt.display_order, gl.display_order LIMIT 1"
    )->fetch();
}

// ---------- Recent activity feed ----------
$stmt = $pdo->prepare(
    "SELECT * FROM (
        SELECT 'grammar_quiz' AS kind, gl.title AS label, gqa.score, gqa.total_questions, gqa.attempted_at AS ts
        FROM grammar_quiz_attempts gqa
        JOIN grammar_quizzes gq ON gq.id = gqa.quiz_id
        JOIN grammar_lessons gl ON gl.id = gq.lesson_id
        WHERE gqa.user_id = ?
        UNION ALL
        SELECT 'quiz' AS kind, q.title AS label, qa.score, qa.total_questions, qa.attempted_at AS ts
        FROM quiz_attempts qa JOIN quizzes q ON q.id = qa.quiz_id
        WHERE qa.user_id = ?
        UNION ALL
        SELECT 'achievement' AS kind, a.title AS label, NULL AS score, NULL AS total_questions, ua.earned_at AS ts
        FROM user_achievements ua JOIN achievements a ON a.id = ua.achievement_id
        WHERE ua.user_id = ?
     ) activity
     ORDER BY ts DESC LIMIT 6"
);
$stmt->execute([$user['id'], $user['id'], $user['id']]);
$recentActivity = $stmt->fetchAll();

jsonResponse([
    'success' => true,
    'stats' => $stats,
    'overall_progress' => $overallProgress,
    'module_progress' => $moduleProgress,
    'daily_word' => $word,
    'idiom_of_day' => $idiom,
    'next_lesson' => $nextLesson,
    'recent_activity' => $recentActivity,
]);
