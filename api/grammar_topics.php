<?php
require_once __DIR__ . '/../config/app.php';
require_once __DIR__ . '/../config/database.php';

header('Content-Type: application/json; charset=utf-8');
requireLogin();

$pdo = getDbConnection();
$topicSlug = $_GET['topic'] ?? null;

if (!$topicSlug) {
    // Return all 21 topics
    $stmt = $pdo->query(
        'SELECT id, slug, name, tamil_name, short_description, icon, display_order, has_sublessons
         FROM grammar_topics WHERE is_active = 1 ORDER BY display_order'
    );
    jsonResponse(['success' => true, 'topics' => $stmt->fetchAll()]);
}

// Return lessons within a topic (e.g. Tenses -> 12 sub-lessons)
$stmt = $pdo->prepare('SELECT id, slug, name, tamil_name, has_sublessons FROM grammar_topics WHERE slug = ?');
$stmt->execute([$topicSlug]);
$topic = $stmt->fetch();

if (!$topic) {
    jsonResponse(['success' => false, 'message' => 'Topic not found.'], 404);
}

$stmt = $pdo->prepare(
    'SELECT id, slug, title, tamil_title, display_order
     FROM grammar_lessons WHERE topic_id = ? AND is_active = 1 ORDER BY display_order'
);
$stmt->execute([$topic['id']]);

jsonResponse([
    'success' => true,
    'topic'   => $topic,
    'lessons' => $stmt->fetchAll(),
]);
