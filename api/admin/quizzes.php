<?php
require_once __DIR__ . '/../../includes/admin_auth.php';
requireAdmin();

header('Content-Type: application/json; charset=utf-8');
$pdo = getDbConnection();

$method = $_SERVER['REQUEST_METHOD'];
$action = $_GET['action'] ?? ($method === 'POST' ? (json_decode(file_get_contents('php://input'), true)['action'] ?? '') : 'list');

if ($method === 'GET' && $action === 'list') {
    $stmt = $pdo->query(
        'SELECT q.id, q.quiz_type, q.title, (SELECT COUNT(*) FROM quiz_questions WHERE quiz_id = q.id) AS question_count
         FROM quizzes q ORDER BY q.id'
    );
    jsonResponse(['success' => true, 'quizzes' => $stmt->fetchAll()]);
}

if ($method === 'GET' && $action === 'detail') {
    $id = (int)($_GET['id'] ?? 0);
    $stmt = $pdo->prepare('SELECT id, quiz_type, title, related_topic_id FROM quizzes WHERE id = ?');
    $stmt->execute([$id]);
    $quiz = $stmt->fetch();
    if (!$quiz) jsonResponse(['success' => false, 'message' => 'Not found.'], 404);

    $stmt = $pdo->prepare('SELECT * FROM quiz_questions WHERE quiz_id = ? ORDER BY question_order, id');
    $stmt->execute([$id]);
    $topics = $pdo->query('SELECT id, name FROM grammar_topics ORDER BY display_order')->fetchAll();

    jsonResponse(['success' => true, 'quiz' => $quiz, 'questions' => $stmt->fetchAll(), 'topics' => $topics]);
}

if ($method === 'POST') {
    $input = json_decode(file_get_contents('php://input'), true) ?? [];

    if ($action === 'save_quiz') {
        $id = (int)($input['id'] ?? 0);
        $title = trim($input['title'] ?? '');
        $type = in_array($input['quiz_type'] ?? '', ['grammar', 'vocabulary', 'mixed', 'topic'], true) ? $input['quiz_type'] : 'mixed';
        $topicId = !empty($input['related_topic_id']) ? (int)$input['related_topic_id'] : null;

        if (!$title) jsonResponse(['success' => false, 'message' => 'Title is required.']);

        if ($id) {
            $pdo->prepare('UPDATE quizzes SET title=?, quiz_type=?, related_topic_id=? WHERE id=?')->execute([$title, $type, $topicId, $id]);
        } else {
            $pdo->prepare('INSERT INTO quizzes (quiz_type, title, related_topic_id) VALUES (?, ?, ?)')->execute([$type, $title, $topicId]);
            $id = (int)$pdo->lastInsertId();
        }
        jsonResponse(['success' => true, 'id' => $id]);
    }

    if ($action === 'delete_quiz') {
        $pdo->prepare('DELETE FROM quizzes WHERE id = ?')->execute([(int)($input['id'] ?? 0)]);
        jsonResponse(['success' => true]);
    }

    if ($action === 'save_question') {
        $id = (int)($input['id'] ?? 0);
        $quizId = (int)($input['quiz_id'] ?? 0);
        $order = (int)($input['question_order'] ?? 1);
        $text = trim($input['question_text'] ?? '');
        $a = trim($input['option_a'] ?? ''); $b = trim($input['option_b'] ?? '');
        $c = $input['option_c'] ?? null; $d = $input['option_d'] ?? null;
        $correct = in_array($input['correct_option'] ?? '', ['a', 'b', 'c', 'd'], true) ? $input['correct_option'] : 'a';
        $explanation = trim($input['explanation'] ?? '');

        if (!$quizId || !$text || !$a || !$b || !$explanation) {
            jsonResponse(['success' => false, 'message' => 'Question text, options A & B, and explanation are required.']);
        }

        // Enforce max 6 questions per quiz (matches the fixed 6-question format used everywhere)
        if (!$id) {
            $count = (int)$pdo->query("SELECT COUNT(*) FROM quiz_questions WHERE quiz_id = {$quizId}")->fetchColumn();
            if ($count >= 6) jsonResponse(['success' => false, 'message' => 'This quiz already has 6 questions (the fixed format). Edit or delete an existing one first.']);
        }

        if ($id) {
            $pdo->prepare(
                'UPDATE quiz_questions SET question_order=?, question_text=?, option_a=?, option_b=?, option_c=?, option_d=?, correct_option=?, explanation=? WHERE id=?'
            )->execute([$order, $text, $a, $b, $c, $d, $correct, $explanation, $id]);
        } else {
            $pdo->prepare(
                'INSERT INTO quiz_questions (quiz_id, question_order, question_text, option_a, option_b, option_c, option_d, correct_option, explanation) VALUES (?,?,?,?,?,?,?,?,?)'
            )->execute([$quizId, $order, $text, $a, $b, $c, $d, $correct, $explanation]);
        }
        jsonResponse(['success' => true]);
    }

    if ($action === 'delete_question') {
        $pdo->prepare('DELETE FROM quiz_questions WHERE id = ?')->execute([(int)($input['id'] ?? 0)]);
        jsonResponse(['success' => true]);
    }
}

jsonResponse(['success' => false, 'message' => 'Invalid request.'], 400);
