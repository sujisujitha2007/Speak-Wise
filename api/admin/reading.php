<?php
require_once __DIR__ . '/../../includes/admin_auth.php';
requireAdmin();

header('Content-Type: application/json; charset=utf-8');
$pdo = getDbConnection();

$method = $_SERVER['REQUEST_METHOD'];
$action = $_GET['action'] ?? ($_SERVER['REQUEST_METHOD'] === 'POST' ? (json_decode(file_get_contents('php://input'), true)['action'] ?? '') : 'list');

if ($method === 'GET' && $action === 'list') {
    $stmt = $pdo->query(
        'SELECT rc.id, rc.title, rc.level, (SELECT COUNT(*) FROM reading_questions WHERE reading_id = rc.id) AS question_count
         FROM reading_content rc ORDER BY rc.id'
    );
    jsonResponse(['success' => true, 'passages' => $stmt->fetchAll()]);
}

if ($method === 'GET' && $action === 'detail') {
    $id = (int)($_GET['id'] ?? 0);
    $stmt = $pdo->prepare('SELECT id, title, paragraph_text, level FROM reading_content WHERE id = ?');
    $stmt->execute([$id]);
    $passage = $stmt->fetch();
    if (!$passage) jsonResponse(['success' => false, 'message' => 'Not found.'], 404);

    $stmt = $pdo->prepare('SELECT * FROM reading_questions WHERE reading_id = ? ORDER BY id');
    $stmt->execute([$id]);
    jsonResponse(['success' => true, 'passage' => $passage, 'questions' => $stmt->fetchAll()]);
}

if ($method === 'POST') {
    $input = json_decode(file_get_contents('php://input'), true) ?? [];

    if ($action === 'save_passage') {
        $id = (int)($input['id'] ?? 0);
        $title = trim($input['title'] ?? '');
        $text = trim($input['paragraph_text'] ?? '');
        $level = in_array($input['level'] ?? '', ['beginner', 'intermediate', 'advanced'], true) ? $input['level'] : 'beginner';

        if (!$title || !$text) jsonResponse(['success' => false, 'message' => 'Title and passage text are required.']);

        if ($id) {
            $pdo->prepare('UPDATE reading_content SET title = ?, paragraph_text = ?, level = ? WHERE id = ?')
                ->execute([$title, $text, $level, $id]);
        } else {
            $pdo->prepare('INSERT INTO reading_content (title, paragraph_text, level) VALUES (?, ?, ?)')
                ->execute([$title, $text, $level]);
            $id = (int)$pdo->lastInsertId();
        }
        jsonResponse(['success' => true, 'id' => $id]);
    }

    if ($action === 'delete_passage') {
        $id = (int)($input['id'] ?? 0);
        $pdo->prepare('DELETE FROM reading_content WHERE id = ?')->execute([$id]);
        jsonResponse(['success' => true]);
    }

    if ($action === 'save_question') {
        $id = (int)($input['id'] ?? 0);
        $readingId = (int)($input['reading_id'] ?? 0);
        $type = $input['question_type'] ?? 'mcq';
        $text = trim($input['question_text'] ?? '');
        $a = $input['option_a'] ?? null;
        $b = $input['option_b'] ?? null;
        $c = $input['option_c'] ?? null;
        $d = $input['option_d'] ?? null;
        $correct = trim($input['correct_answer'] ?? '');

        if (!$readingId || !$text || !$correct) jsonResponse(['success' => false, 'message' => 'Question text and correct answer are required.']);

        if ($id) {
            $pdo->prepare(
                'UPDATE reading_questions SET question_type=?, question_text=?, option_a=?, option_b=?, option_c=?, option_d=?, correct_answer=? WHERE id=?'
            )->execute([$type, $text, $a, $b, $c, $d, $correct, $id]);
        } else {
            $pdo->prepare(
                'INSERT INTO reading_questions (reading_id, question_type, question_text, option_a, option_b, option_c, option_d, correct_answer) VALUES (?,?,?,?,?,?,?,?)'
            )->execute([$readingId, $type, $text, $a, $b, $c, $d, $correct]);
        }
        jsonResponse(['success' => true]);
    }

    if ($action === 'delete_question') {
        $id = (int)($input['id'] ?? 0);
        $pdo->prepare('DELETE FROM reading_questions WHERE id = ?')->execute([$id]);
        jsonResponse(['success' => true]);
    }
}

jsonResponse(['success' => false, 'message' => 'Invalid request.'], 400);
