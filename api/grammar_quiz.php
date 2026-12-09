<?php
require_once __DIR__ . '/../config/app.php';
require_once __DIR__ . '/../config/database.php';

header('Content-Type: application/json; charset=utf-8');
$user = requireLogin();
$pdo = getDbConnection();

$method = $_SERVER['REQUEST_METHOD'];

if ($method === 'GET') {
    // ---- Fetch 6 quiz questions (answers hidden) ----
    $quizId = (int)($_GET['quiz_id'] ?? 0);
    if (!$quizId) jsonResponse(['success' => false, 'message' => 'Missing quiz_id.'], 400);

    $stmt = $pdo->prepare(
        'SELECT id, question_order, question_text, option_a, option_b, option_c, option_d
         FROM grammar_quiz_questions WHERE quiz_id = ? ORDER BY question_order'
    );
    $stmt->execute([$quizId]);
    $questions = $stmt->fetchAll();

    if (empty($questions)) jsonResponse(['success' => false, 'message' => 'Quiz not found.'], 404);

    jsonResponse(['success' => true, 'quiz_id' => $quizId, 'questions' => $questions]);
}

if ($method === 'POST') {
    // ---- Submit answers, grade, store attempt ----
    $input = json_decode(file_get_contents('php://input'), true) ?? [];
    $quizId = (int)($input['quiz_id'] ?? 0);
    $answers = $input['answers'] ?? []; // [{question_id, selected}]

    if (!$quizId || !is_array($answers) || count($answers) !== 6) {
        jsonResponse(['success' => false, 'message' => 'Please answer all 6 questions.']);
    }

    $stmt = $pdo->prepare(
        'SELECT id, correct_option, explanation FROM grammar_quiz_questions WHERE quiz_id = ?'
    );
    $stmt->execute([$quizId]);
    $correctMap = [];
    foreach ($stmt->fetchAll() as $row) {
        $correctMap[(int)$row['id']] = $row;
    }

    if (empty($correctMap)) jsonResponse(['success' => false, 'message' => 'Quiz not found.'], 404);

    $score = 0;
    $results = [];
    foreach ($answers as $ans) {
        $qid = (int)($ans['question_id'] ?? 0);
        $selected = $ans['selected'] ?? '';
        if (!isset($correctMap[$qid])) continue;
        $isCorrect = ($selected === $correctMap[$qid]['correct_option']);
        if ($isCorrect) $score++;
        $results[] = [
            'question_id' => $qid,
            'selected'    => $selected,
            'correct'     => $correctMap[$qid]['correct_option'],
            'is_correct'  => $isCorrect,
            'explanation' => $correctMap[$qid]['explanation'],
        ];
    }

    // Was this the user's first attempt at this lesson's quiz? Counts as lesson completed.
    $stmt = $pdo->prepare('SELECT COUNT(*) FROM grammar_quiz_attempts WHERE user_id = ? AND quiz_id = ?');
    $stmt->execute([$user['id'], $quizId]);
    $isFirstAttempt = (int)$stmt->fetchColumn() === 0;

    $stmt = $pdo->prepare(
        'INSERT INTO grammar_quiz_attempts (user_id, quiz_id, score, total_questions, answers_json, attempted_at)
         VALUES (?, ?, ?, 6, ?, NOW())'
    );
    $stmt->execute([$user['id'], $quizId, $score, json_encode($results, JSON_UNESCAPED_UNICODE)]);

    // ---- Update progress ----
    $pdo->prepare(
        'UPDATE progress SET quizzes_completed = quizzes_completed + 1, last_activity_at = NOW() WHERE user_id = ?'
    )->execute([$user['id']]);
    if ($isFirstAttempt) {
        $pdo->prepare(
            'UPDATE progress SET grammar_lessons_completed = grammar_lessons_completed + 1 WHERE user_id = ?'
        )->execute([$user['id']]);
    }

    jsonResponse([
        'success' => true,
        'score'   => $score,
        'total'   => 6,
        'wrong'   => 6 - $score,
        'results' => $results,
    ]);
}

jsonResponse(['success' => false, 'message' => 'Invalid request method.'], 405);
