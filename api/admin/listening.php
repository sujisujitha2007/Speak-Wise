<?php
require_once __DIR__ . '/../../includes/admin_auth.php';
requireAdmin();

header('Content-Type: application/json; charset=utf-8');
$pdo = getDbConnection();

$method = $_SERVER['REQUEST_METHOD'];
$action = $_GET['action'] ?? ($method === 'POST' ? (json_decode(file_get_contents('php://input'), true)['action'] ?? '') : 'list');

if ($method === 'GET' && $action === 'list') {
    $stmt = $pdo->query(
        'SELECT lc.id, lc.title, lc.level, (SELECT COUNT(*) FROM listening_questions WHERE listening_id = lc.id) AS question_count
         FROM listening_content lc ORDER BY lc.id'
    );
    jsonResponse(['success' => true, 'clips' => $stmt->fetchAll()]);
}

if ($method === 'GET' && $action === 'detail') {
    $id = (int)($_GET['id'] ?? 0);
    $stmt = $pdo->prepare('SELECT id, title, transcript, level FROM listening_content WHERE id = ?');
    $stmt->execute([$id]);
    $clip = $stmt->fetch();
    if (!$clip) jsonResponse(['success' => false, 'message' => 'Not found.'], 404);

    $stmt = $pdo->prepare('SELECT * FROM listening_questions WHERE listening_id = ? ORDER BY id');
    $stmt->execute([$id]);
    jsonResponse(['success' => true, 'clip' => $clip, 'questions' => $stmt->fetchAll()]);
}

if ($method === 'POST') {
    $input = json_decode(file_get_contents('php://input'), true) ?? [];

    if ($action === 'save_clip') {
        $id = (int)($input['id'] ?? 0);
        $title = trim($input['title'] ?? '');
        $transcript = trim($input['transcript'] ?? '');
        $level = in_array($input['level'] ?? '', ['beginner', 'intermediate', 'advanced'], true) ? $input['level'] : 'beginner';

        if (!$title || !$transcript) jsonResponse(['success' => false, 'message' => 'Title and transcript are required.']);

        if ($id) {
            $pdo->prepare('UPDATE listening_content SET title=?, transcript=?, level=? WHERE id=?')->execute([$title, $transcript, $level, $id]);
        } else {
            $pdo->prepare('INSERT INTO listening_content (title, audio_path, transcript, level) VALUES (?, "tts", ?, ?)')
                ->execute([$title, $transcript, $level]);
            $id = (int)$pdo->lastInsertId();
        }
        jsonResponse(['success' => true, 'id' => $id]);
    }

    if ($action === 'delete_clip') {
        $pdo->prepare('DELETE FROM listening_content WHERE id = ?')->execute([(int)($input['id'] ?? 0)]);
        jsonResponse(['success' => true]);
    }

    if ($action === 'save_question') {
        $id = (int)($input['id'] ?? 0);
        $listeningId = (int)($input['listening_id'] ?? 0);
        $type = $input['question_type'] ?? 'mcq';
        $text = trim($input['question_text'] ?? '');
        $a = $input['option_a'] ?? null; $b = $input['option_b'] ?? null;
        $c = $input['option_c'] ?? null; $d = $input['option_d'] ?? null;
        $correct = trim($input['correct_answer'] ?? '');

        if (!$listeningId || !$text || !$correct) jsonResponse(['success' => false, 'message' => 'Question text and correct answer are required.']);

        if ($id) {
            $pdo->prepare(
                'UPDATE listening_questions SET question_type=?, question_text=?, option_a=?, option_b=?, option_c=?, option_d=?, correct_answer=? WHERE id=?'
            )->execute([$type, $text, $a, $b, $c, $d, $correct, $id]);
        } else {
            $pdo->prepare(
                'INSERT INTO listening_questions (listening_id, question_type, question_text, option_a, option_b, option_c, option_d, correct_answer) VALUES (?,?,?,?,?,?,?,?)'
            )->execute([$listeningId, $type, $text, $a, $b, $c, $d, $correct]);
        }
        jsonResponse(['success' => true]);
    }

    if ($action === 'delete_question') {
        $pdo->prepare('DELETE FROM listening_questions WHERE id = ?')->execute([(int)($input['id'] ?? 0)]);
        jsonResponse(['success' => true]);
    }
}

jsonResponse(['success' => false, 'message' => 'Invalid request.'], 400);
