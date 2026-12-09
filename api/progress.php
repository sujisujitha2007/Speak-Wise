<?php
require_once __DIR__ . '/../config/app.php';
require_once __DIR__ . '/../config/database.php';

header('Content-Type: application/json; charset=utf-8');
$user = requireLogin();
$pdo = getDbConnection();

$stmt = $pdo->prepare('SELECT * FROM progress WHERE user_id = ?');
$stmt->execute([$user['id']]);
$progress = $stmt->fetch();

if (!$progress) {
    // Safety net: create a progress row if one is somehow missing
    $pdo->prepare('INSERT INTO progress (user_id) VALUES (?)')->execute([$user['id']]);
    $stmt->execute([$user['id']]);
    $progress = $stmt->fetch();
}

$stmt = $pdo->prepare('SELECT english_level, placement_done, created_at FROM users WHERE id = ?');
$stmt->execute([$user['id']]);
$userInfo = $stmt->fetch();

// Total grammar lessons available (for a meaningful "X of 32" style bar)
$totalLessons = (int)$pdo->query('SELECT COUNT(*) FROM grammar_lessons WHERE is_active = 1')->fetchColumn();
$totalVocab   = (int)$pdo->query('SELECT COUNT(*) FROM vocabulary')->fetchColumn();

jsonResponse([
    'success' => true,
    'progress' => $progress,
    'level' => $userInfo['english_level'],
    'placement_done' => (bool)$userInfo['placement_done'],
    'member_since' => $userInfo['created_at'],
    'totals' => ['grammar_lessons' => $totalLessons, 'vocabulary_words' => $totalVocab],
]);
