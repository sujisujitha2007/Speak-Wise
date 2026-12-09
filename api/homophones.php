<?php
require_once __DIR__ . '/../config/app.php';
require_once __DIR__ . '/../config/database.php';

header('Content-Type: application/json; charset=utf-8');
$user = requireLogin();
$pdo = getDbConnection();

$stmt = $pdo->query(
    'SELECT id, word_one, word_one_tamil_meaning, word_one_example,
            word_two, word_two_tamil_meaning, word_two_example
     FROM homophones ORDER BY word_one'
);
$pairs = $stmt->fetchAll();

$favStmt = $pdo->prepare('SELECT item_id FROM favorites WHERE user_id = ? AND item_type = "homophone"');
$favStmt->execute([$user['id']]);
$favIds = array_column($favStmt->fetchAll(), 'item_id');
foreach ($pairs as &$row) {
    $row['is_favorite'] = in_array((int)$row['id'], $favIds, true);
}

jsonResponse(['success' => true, 'homophones' => $pairs]);
