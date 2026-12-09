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
        $stmt = $pdo->query('SELECT id, title, level FROM listening_content ORDER BY id');
        jsonResponse(['success' => true, 'clips' => $stmt->fetchAll()]);
    }

    // Transcript IS sent to the frontend (used for browser text-to-speech playback) —
    // the questions/answers below are still hidden until submission.
    $stmt = $pdo->prepare('SELECT id, title, transcript, level FROM listening_content WHERE id = ?');
    $stmt->execute([$id]);
    $clip = $stmt->fetch();
    if (!$clip) jsonResponse(['success' => false, 'message' => 'Clip not found.'], 404);

    $stmt = $pdo->prepare(
        'SELECT id, question_type, question_text, option_a, option_b, option_c, option_d
         FROM listening_questions WHERE listening_id = ? ORDER BY id'
    );
    $stmt->execute([$id]);
    jsonResponse(['success' => true, 'clip' => $clip, 'questions' => $stmt->fetchAll()]);
}

if ($method === 'POST') {
    $input = json_decode(file_get_contents('php://input'), true) ?? [];
    $listeningId = (int)($input['listening_id'] ?? 0);
    $answers = $input['answers'] ?? [];

    if (!$listeningId || !is_array($answers)) {
        jsonResponse(['success' => false, 'message' => 'Missing answers.']);
    }

    $stmt = $pdo->prepare('SELECT id, question_type, correct_answer FROM listening_questions WHERE listening_id = ?');
    $stmt->execute([$listeningId]);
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
            $results[] = ['question_id' => $qid, 'self_check' => true, 'your_answer' => $given, 'model_answer' => $q['correct_answer']];
        } else {
            $isCorrect = mb_strtolower($given) === mb_strtolower($q['correct_answer']);
            $graded++;
            if ($isCorrect) $correct++;
            $results[] = ['question_id' => $qid, 'self_check' => false, 'your_answer' => $given, 'correct_answer' => $q['correct_answer'], 'is_correct' => $isCorrect];
        }
    }

    $pdo->prepare(
        'UPDATE progress SET listening_completed = listening_completed + 1, last_activity_at = NOW() WHERE user_id = ?'
    )->execute([$user['id']]);

    jsonResponse(['success' => true, 'score' => $correct, 'total' => $graded, 'results' => $results]);
}

jsonResponse(['success' => false, 'message' => 'Invalid request method.'], 405);
