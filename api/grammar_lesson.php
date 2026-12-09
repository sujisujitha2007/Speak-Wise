<?php
require_once __DIR__ . '/../config/app.php';
require_once __DIR__ . '/../config/database.php';

header('Content-Type: application/json; charset=utf-8');
requireLogin();

$pdo = getDbConnection();
$lessonSlug = $_GET['lesson'] ?? '';
$topicSlug  = $_GET['topic'] ?? '';

if (!$lessonSlug || !$topicSlug) {
    jsonResponse(['success' => false, 'message' => 'Missing topic or lesson slug.'], 400);
}

$stmt = $pdo->prepare(
    'SELECT gl.* FROM grammar_lessons gl
     JOIN grammar_topics gt ON gt.id = gl.topic_id
     WHERE gt.slug = ? AND gl.slug = ? AND gl.is_active = 1'
);
$stmt->execute([$topicSlug, $lessonSlug]);
$lesson = $stmt->fetch();

if (!$lesson) {
    jsonResponse(['success' => false, 'message' => 'Lesson not found.'], 404);
}

// Decode JSON columns for the frontend
foreach (['examples_positive', 'examples_negative', 'examples_question', 'common_mistakes', 'practice_content'] as $col) {
    $lesson[$col] = json_decode($lesson[$col] ?? '[]', true);
}

// Attach quiz metadata (questions fetched separately when quiz is started, to avoid
// leaking correct answers into the lesson payload)
$stmt = $pdo->prepare('SELECT id, title FROM grammar_quizzes WHERE lesson_id = ?');
$stmt->execute([$lesson['id']]);
$quiz = $stmt->fetch();

jsonResponse(['success' => true, 'lesson' => $lesson, 'quiz' => $quiz]);
