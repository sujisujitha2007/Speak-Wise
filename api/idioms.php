<?php
require_once __DIR__ . '/../config/app.php';
require_once __DIR__ . '/../config/database.php';

header('Content-Type: application/json; charset=utf-8');
$user = requireLogin();
$pdo = getDbConnection();

$stmt = $pdo->query('SELECT id, idiom_text, tamil_meaning, explanation, examples, uses FROM idioms ORDER BY idiom_text');
$idioms = $stmt->fetchAll();
foreach ($idioms as &$row) {
    $row['examples'] = json_decode($row['examples'] ?? '[]', true);
}

$favStmt = $pdo->prepare('SELECT item_id FROM favorites WHERE user_id = ? AND item_type = "idiom"');
$favStmt->execute([$user['id']]);
$favIds = array_column($favStmt->fetchAll(), 'item_id');
foreach ($idioms as &$row) {
    $row['is_favorite'] = in_array((int)$row['id'], $favIds, true);
}

jsonResponse(['success' => true, 'idioms' => $idioms]);
