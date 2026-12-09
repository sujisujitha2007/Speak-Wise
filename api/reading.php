<?php
require_once __DIR__ . '/../config/app.php';
require_once __DIR__ . '/../config/database.php';

header('Content-Type: application/json; charset=utf-8');
$user = requireLogin();
$pdo = getDbConnection();

$method = $_SERVER['REQUEST_METHOD'];

if ($method === 'GET') {
    $id = (int)($_GET['id'] ?? 0);

    if (!$id) {
        $stmt = $pdo->query('SELECT id, title, level FROM reading_content ORDER BY id');
        jsonResponse(['success' => true, 'passages' => $stmt->fetchAll()]);
    }

    $stmt = $pdo->prepare('SELECT id, title, paragraph_text, level FROM reading_content WHERE id = ?');
    $stmt->execute([$id]);
    $passage = $stmt->fetch();
    if (!$passage) jsonResponse(['success' => false, 'message' => 'Passage not found.'], 404);

    $stmt = $pdo->prepare(
        'SELECT id, question_type, question_text, option_a, option_b, option_c, option_d
         FROM reading_questions WHERE reading_id = ? ORDER BY id'
    );
    $stmt->execute([$id]);
    jsonResponse(['success' => true, 'passage' => $passage, 'questions' => $stmt->fetchAll()]);
}

if ($method === 'POST') {
    $input = json_decode(file_get_contents('php://input'), true) ?? [];
    $readingId = (int)($input['reading_id'] ?? 0);
    $answers = $input['answers'] ?? []; // [{question_id, answer_text}]

    if (!$readingId || !is_array($answers)) {
        jsonResponse(['success' => false, 'message' => 'Missing answers.']);
    }

    $stmt = $pdo->prepare(
        'SELECT id, question_type, correct_answer FROM reading_questions WHERE reading_id = ?'
    );
    $stmt->execute([$readingId]);
    $questionMap = [];
    foreach ($stmt->fetchAll() as $row) {
        $questionMap[(int)$row['id']] = $row;
    }

    $graded = 0;
    $correct = 0;
    $results = [];
    foreach ($answers as $ans) {
        $qid = (int)($ans['question_id'] ?? 0);
        $given = trim($ans['answer_text'] ?? '');
        if (!isset($questionMap[$qid])) continue;
        $q = $questionMap[$qid];

        if ($q['question_type'] === 'short_answer') {
            // Not strictly auto-graded — shown for self-review against the model answer
            $results[] = ['question_id' => $qid, 'self_check' => true, 'your_answer' => $given, 'model_answer' => $q['correct_answer']];
        } else {
            $isCorrect = mb_strtolower($given) === mb_strtolower($q['correct_answer']);
            $graded++;
            if ($isCorrect) $correct++;
            $results[] = ['question_id' => $qid, 'self_check' => false, 'your_answer' => $given, 'correct_answer' => $q['correct_answer'], 'is_correct' => $isCorrect];
        }
    }

    $pdo->prepare(
        'UPDATE progress SET reading_completed = reading_completed + 1, last_activity_at = NOW() WHERE user_id = ?'
    )->execute([$user['id']]);

    jsonResponse(['success' => true, 'score' => $correct, 'total' => $graded, 'results' => $results]);
}

jsonResponse(['success' => false, 'message' => 'Invalid request method.'], 405);
