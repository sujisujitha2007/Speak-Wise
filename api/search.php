<?php
require_once __DIR__ . '/../config/app.php';
require_once __DIR__ . '/../config/database.php';

header('Content-Type: application/json; charset=utf-8');
requireLogin();

$pdo = getDbConnection();
$q = trim($_GET['q'] ?? '');

if (mb_strlen($q) < 2) {
    jsonResponse(['success' => true, 'results' => []]);
}

$like = '%' . $q . '%';
$results = [];

// ---- Grammar lessons ----
$stmt = $pdo->prepare(
    'SELECT gl.title, gl.tamil_title, gl.slug AS lesson_slug, gt.slug AS topic_slug, gt.name AS topic_name
     FROM grammar_lessons gl JOIN grammar_topics gt ON gt.id = gl.topic_id
     WHERE gl.is_active = 1 AND (gl.title LIKE ? OR gl.tamil_title LIKE ?)
     LIMIT 5'
);
$stmt->execute([$like, $like]);
foreach ($stmt->fetchAll() as $row) {
    $results[] = [
        'type' => 'Grammar',
        'title' => $row['title'],
        'subtitle' => $row['topic_name'],
        'link' => 'grammar_lesson.php?topic=' . urlencode($row['topic_slug']) . '&lesson=' . urlencode($row['lesson_slug']),
    ];
}

// ---- Vocabulary ----
$stmt = $pdo->prepare(
    'SELECT v.english_word, v.tamil_word, vc.slug AS category_slug, vc.name AS category_name
     FROM vocabulary v JOIN vocabulary_categories vc ON vc.id = v.category_id
     WHERE v.english_word LIKE ? OR v.tamil_word LIKE ?
     LIMIT 5'
);
$stmt->execute([$like, $like]);
foreach ($stmt->fetchAll() as $row) {
    $results[] = [
        'type' => 'Vocabulary',
        'title' => $row['english_word'],
        'subtitle' => $row['tamil_word'] . ' · ' . $row['category_name'],
        'link' => 'vocabulary.php?category=' . urlencode($row['category_slug']),
    ];
}

// ---- Idioms ----
$stmt = $pdo->prepare('SELECT idiom_text, tamil_meaning FROM idioms WHERE idiom_text LIKE ? OR tamil_meaning LIKE ? LIMIT 4');
$stmt->execute([$like, $like]);
foreach ($stmt->fetchAll() as $row) {
    $results[] = ['type' => 'Idiom', 'title' => $row['idiom_text'], 'subtitle' => $row['tamil_meaning'], 'link' => 'idioms.php'];
}

// ---- Phrases ----
$stmt = $pdo->prepare('SELECT phrase_text, tamil_meaning FROM phrases WHERE phrase_text LIKE ? OR tamil_meaning LIKE ? LIMIT 4');
$stmt->execute([$like, $like]);
foreach ($stmt->fetchAll() as $row) {
    $results[] = ['type' => 'Phrase', 'title' => $row['phrase_text'], 'subtitle' => $row['tamil_meaning'], 'link' => 'phrases.php'];
}

// ---- Phrasal verbs ----
$stmt = $pdo->prepare('SELECT phrasal_verb_text, tamil_meaning FROM phrasal_verbs WHERE phrasal_verb_text LIKE ? OR tamil_meaning LIKE ? LIMIT 4');
$stmt->execute([$like, $like]);
foreach ($stmt->fetchAll() as $row) {
    $results[] = ['type' => 'Phrasal Verb', 'title' => $row['phrasal_verb_text'], 'subtitle' => $row['tamil_meaning'], 'link' => 'idioms.php'];
}

// ---- Homophones ----
$stmt = $pdo->prepare(
    'SELECT word_one, word_two FROM homophones WHERE word_one LIKE ? OR word_two LIKE ? LIMIT 4'
);
$stmt->execute([$like, $like]);
foreach ($stmt->fetchAll() as $row) {
    $results[] = ['type' => 'Homophone', 'title' => $row['word_one'] . ' / ' . $row['word_two'], 'subtitle' => 'Sound-alike pair', 'link' => 'homophones.php'];
}

jsonResponse(['success' => true, 'results' => array_slice($results, 0, 20)]);
