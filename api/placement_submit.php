<?php
require_once __DIR__ . '/../config/app.php';
require_once __DIR__ . '/../config/database.php';

header('Content-Type: application/json; charset=utf-8');
$user = requireLogin();

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    jsonResponse(['success' => false, 'message' => 'Invalid request method.'], 405);
}

$input = json_decode(file_get_contents('php://input'), true) ?? [];
$answers = $input['answers'] ?? []; // [{question_id: int, selected: 'a'}]

if (!is_array($answers) || count($answers) !== 10) {
    jsonResponse(['success' => false, 'message' => 'Please answer all 10 questions.']);
}

$pdo = getDbConnection();
$stmt = $pdo->query('SELECT id, correct_option, explanation, option_a, option_b, option_c, option_d FROM placement_questions');
$questions = [];
foreach ($stmt->fetchAll() as $row) {
    $questions[(int)$row['id']] = $row;
}

$score = 0;
$results = [];
foreach ($answers as $ans) {
    $qid = (int)($ans['question_id'] ?? 0);
    $selected = $ans['selected'] ?? '';
    if (!isset($questions[$qid])) continue;

    $q = $questions[$qid];
    $isCorrect = ($selected === $q['correct_option']);
    if ($isCorrect) $score++;

    $results[] = [
        'question_id'    => $qid,
        'selected'       => $selected,
        'correct'        => $q['correct_option'],
        'is_correct'     => $isCorrect,
        'explanation'    => $q['explanation'],
    ];
}

// ---- Determine level ----
if ($score <= 4) {
    $level = 'beginner';
} elseif ($score <= 7) {
    $level = 'intermediate';
} else {
    $level = 'advanced';
}

// ---- Store attempt ----
$stmt = $pdo->prepare(
    'INSERT INTO placement_attempts (user_id, score, total_questions, result_level, answers_json, attempted_at)
     VALUES (?, ?, 10, ?, ?, NOW())'
);
$stmt->execute([$user['id'], $score, $level, json_encode($results, JSON_UNESCAPED_UNICODE)]);

// ---- Update user record ----
$pdo->prepare('UPDATE users SET english_level = ?, placement_done = 1 WHERE id = ?')
    ->execute([$level, $user['id']]);

jsonResponse([
    'success' => true,
    'score'   => $score,
    'total'   => 10,
    'wrong'   => 10 - $score,
    'level'   => $level,
    'results' => $results,
]);
