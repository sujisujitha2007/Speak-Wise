<?php
require_once __DIR__ . '/../config/app.php';
require_once __DIR__ . '/../config/database.php';

header('Content-Type: application/json; charset=utf-8');
requireLogin();
$pdo = getDbConnection();

$stmt = $pdo->query('SELECT id, scenario, speaker_role, tamil_sentence, english_sentence FROM daily_conversations ORDER BY display_order');
$rows = $stmt->fetchAll();

$grouped = [];
foreach ($rows as $row) {
    $grouped[$row['scenario']][] = [
        'id' => $row['id'],
        'speaker' => $row['speaker_role'],
        'tamil_sentence' => $row['tamil_sentence'],
        'english_sentence' => $row['english_sentence'],
    ];
}

$scenarios = [];
foreach ($grouped as $name => $lines) {
    $scenarios[] = ['scenario' => $name, 'lines' => $lines];
}

jsonResponse(['success' => true, 'scenarios' => $scenarios]);
