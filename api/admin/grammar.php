<?php
require_once __DIR__ . '/../../includes/admin_auth.php';
requireAdmin();

header('Content-Type: application/json; charset=utf-8');
$pdo = getDbConnection();

$method = $_SERVER['REQUEST_METHOD'];
$action = $_GET['action'] ?? ($method === 'POST' ? (json_decode(file_get_contents('php://input'), true)['action'] ?? '') : 'list_topics');

function decodeJsonField(?string $val): array
{
    if (!$val) return [];
    $d = json_decode($val, true);
    return is_array($d) ? $d : [];
}

// ---- Topics (21 fixed topics — admin can edit metadata, not add/remove, to preserve structure) ----
if ($method === 'GET' && $action === 'list_topics') {
    $stmt = $pdo->query(
        'SELECT gt.*, (SELECT COUNT(*) FROM grammar_lessons WHERE topic_id = gt.id) AS lesson_count
         FROM grammar_topics gt ORDER BY gt.display_order'
    );
    jsonResponse(['success' => true, 'topics' => $stmt->fetchAll()]);
}

if ($method === 'POST' && $action === 'save_topic') {
    $input = json_decode(file_get_contents('php://input'), true) ?? [];
    $id = (int)($input['id'] ?? 0);
    if (!$id) jsonResponse(['success' => false, 'message' => 'Missing topic id.'], 400);

    $pdo->prepare(
        'UPDATE grammar_topics SET name=?, tamil_name=?, short_description=?, icon=?, display_order=? WHERE id=?'
    )->execute([
        trim($input['name'] ?? ''), trim($input['tamil_name'] ?? ''), trim($input['short_description'] ?? ''),
        trim($input['icon'] ?? ''), (int)($input['display_order'] ?? 0), $id,
    ]);
    jsonResponse(['success' => true]);
}

// ---- Lessons within a topic ----
if ($method === 'GET' && $action === 'list_lessons') {
    $topicId = (int)($_GET['topic_id'] ?? 0);
    $stmt = $pdo->prepare('SELECT id, slug, title, tamil_title, display_order FROM grammar_lessons WHERE topic_id = ? ORDER BY display_order');
    $stmt->execute([$topicId]);
    jsonResponse(['success' => true, 'lessons' => $stmt->fetchAll()]);
}

if ($method === 'GET' && $action === 'lesson_detail') {
    $id = (int)($_GET['id'] ?? 0);
    $stmt = $pdo->prepare('SELECT * FROM grammar_lessons WHERE id = ?');
    $stmt->execute([$id]);
    $lesson = $stmt->fetch();
    if (!$lesson) jsonResponse(['success' => false, 'message' => 'Not found.'], 404);

    foreach (['examples_positive', 'examples_negative', 'examples_question', 'common_mistakes', 'practice_content'] as $col) {
        $lesson[$col] = json_encode(decodeJsonField($lesson[$col]), JSON_UNESCAPED_UNICODE | JSON_PRETTY_PRINT);
    }

    $stmt = $pdo->prepare('SELECT id, title FROM grammar_quizzes WHERE lesson_id = ?');
    $stmt->execute([$id]);
    $quiz = $stmt->fetch();

    $questions = [];
    if ($quiz) {
        $stmt = $pdo->prepare('SELECT * FROM grammar_quiz_questions WHERE quiz_id = ? ORDER BY question_order');
        $stmt->execute([$quiz['id']]);
        $questions = $stmt->fetchAll();
    }

    jsonResponse(['success' => true, 'lesson' => $lesson, 'quiz' => $quiz, 'questions' => $questions]);
}

if ($method === 'POST' && $action === 'save_lesson') {
    $input = json_decode(file_get_contents('php://input'), true) ?? [];
    $id = (int)($input['id'] ?? 0);
    $topicId = (int)($input['topic_id'] ?? 0);
    $title = trim($input['title'] ?? '');
    $slug = trim($input['slug'] ?? '');

    if (!$topicId || !$title || !$slug) jsonResponse(['success' => false, 'message' => 'Topic, title, and slug are required.']);

    $jsonFields = [];
    foreach (['examples_positive', 'examples_negative', 'examples_question', 'common_mistakes', 'practice_content'] as $col) {
        $raw = $input[$col] ?? '[]';
        $decoded = json_decode($raw, true);
        if ($decoded === null && trim($raw) !== 'null') {
            jsonResponse(['success' => false, 'message' => ucwords(str_replace('_', ' ', $col)) . ' must be valid JSON.']);
        }
        $jsonFields[$col] = json_encode($decoded ?? [], JSON_UNESCAPED_UNICODE);
    }

    $fields = [
        'topic_id' => $topicId, 'slug' => $slug, 'title' => $title,
        'tamil_title' => trim($input['tamil_title'] ?? ''), 'display_order' => (int)($input['display_order'] ?? 0),
        'explanation' => trim($input['explanation'] ?? ''), 'when_to_use' => trim($input['when_to_use'] ?? ''),
        'when_not_to_use' => trim($input['when_not_to_use'] ?? ''), 'structure_formula' => trim($input['structure_formula'] ?? ''),
        'structure_positive' => trim($input['structure_positive'] ?? ''), 'structure_negative' => trim($input['structure_negative'] ?? ''),
        'structure_question' => trim($input['structure_question'] ?? ''), 'tamil_explanation' => trim($input['tamil_explanation'] ?? ''),
        'usage_tips' => trim($input['usage_tips'] ?? ''),
    ] + $jsonFields;

    if ($id) {
        $setSql = implode(', ', array_map(fn($c) => "{$c} = :{$c}", array_keys($fields)));
        $fields['id'] = $id;
        $pdo->prepare("UPDATE grammar_lessons SET {$setSql} WHERE id = :id")->execute($fields);
        jsonResponse(['success' => true, 'id' => $id]);
    }

    $cols = implode(', ', array_keys($fields));
    $placeholders = implode(', ', array_map(fn($c) => ":{$c}", array_keys($fields)));
    try {
        $pdo->prepare("INSERT INTO grammar_lessons ({$cols}) VALUES ({$placeholders})")->execute($fields);
    } catch (PDOException $e) {
        jsonResponse(['success' => false, 'message' => 'Could not save — slug may already exist for this topic.']);
    }
    $newId = (int)$pdo->lastInsertId();

    // Auto-create the lesson's quiz shell so questions can be added immediately
    $pdo->prepare('INSERT INTO grammar_quizzes (lesson_id, title) VALUES (?, ?)')->execute([$newId, $title . ' Quiz']);

    jsonResponse(['success' => true, 'id' => $newId]);
}

if ($method === 'POST' && $action === 'delete_lesson') {
    $input = json_decode(file_get_contents('php://input'), true) ?? [];
    $pdo->prepare('DELETE FROM grammar_lessons WHERE id = ?')->execute([(int)($input['id'] ?? 0)]);
    jsonResponse(['success' => true]);
}

// ---- Lesson's quiz questions (always exactly 6 in the live app, enforced here at 6 max) ----
if ($method === 'POST' && $action === 'save_quiz_question') {
    $input = json_decode(file_get_contents('php://input'), true) ?? [];
    $id = (int)($input['id'] ?? 0);
    $lessonId = (int)($input['lesson_id'] ?? 0);
    $order = (int)($input['question_order'] ?? 1);
    $text = trim($input['question_text'] ?? '');
    $a = trim($input['option_a'] ?? ''); $b = trim($input['option_b'] ?? '');
    $c = $input['option_c'] ?? null; $d = $input['option_d'] ?? null;
    $correct = in_array($input['correct_option'] ?? '', ['a', 'b', 'c', 'd'], true) ? $input['correct_option'] : 'a';
    $explanation = trim($input['explanation'] ?? '');

    if (!$lessonId || !$text || !$a || !$b || !$explanation) {
        jsonResponse(['success' => false, 'message' => 'Question text, options A & B, and explanation are required.']);
    }

    $stmt = $pdo->prepare('SELECT id FROM grammar_quizzes WHERE lesson_id = ?');
    $stmt->execute([$lessonId]);
    $quizId = $stmt->fetchColumn();
    if (!$quizId) {
        $stmt = $pdo->prepare('SELECT title FROM grammar_lessons WHERE id = ?');
        $stmt->execute([$lessonId]);
        $lessonTitle = $stmt->fetchColumn() ?: 'Lesson';
        $pdo->prepare('INSERT INTO grammar_quizzes (lesson_id, title) VALUES (?, ?)')->execute([$lessonId, $lessonTitle . ' Quiz']);
        $quizId = (int)$pdo->lastInsertId();
    }

    if (!$id) {
        $count = (int)$pdo->query("SELECT COUNT(*) FROM grammar_quiz_questions WHERE quiz_id = {$quizId}")->fetchColumn();
        if ($count >= 6) jsonResponse(['success' => false, 'message' => 'This lesson already has 6 questions (the fixed format). Edit or delete an existing one first.']);
    }

    if ($id) {
        $pdo->prepare(
            'UPDATE grammar_quiz_questions SET question_order=?, question_text=?, option_a=?, option_b=?, option_c=?, option_d=?, correct_option=?, explanation=? WHERE id=?'
        )->execute([$order, $text, $a, $b, $c, $d, $correct, $explanation, $id]);
    } else {
        $pdo->prepare(
            'INSERT INTO grammar_quiz_questions (quiz_id, question_order, question_text, option_a, option_b, option_c, option_d, correct_option, explanation) VALUES (?,?,?,?,?,?,?,?,?)'
        )->execute([$quizId, $order, $text, $a, $b, $c, $d, $correct, $explanation]);
    }
    jsonResponse(['success' => true]);
}

if ($method === 'POST' && $action === 'delete_quiz_question') {
    $input = json_decode(file_get_contents('php://input'), true) ?? [];
    $pdo->prepare('DELETE FROM grammar_quiz_questions WHERE id = ?')->execute([(int)($input['id'] ?? 0)]);
    jsonResponse(['success' => true]);
}

jsonResponse(['success' => false, 'message' => 'Invalid request.'], 400);
