<?php
require_once __DIR__ . '/../config/app.php';
require_once __DIR__ . '/../config/database.php';

header('Content-Type: application/json; charset=utf-8');
requireLogin();

$pdo = getDbConnection();
$stmt = $pdo->query(
    'SELECT id, topic_tag, question_text, option_a, option_b, option_c, option_d
     FROM placement_questions ORDER BY question_order'
);
jsonResponse(['success' => true, 'questions' => $stmt->fetchAll()]);
