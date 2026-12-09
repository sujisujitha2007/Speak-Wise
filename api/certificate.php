<?php
require_once __DIR__ . '/../config/app.php';
require_once __DIR__ . '/../config/database.php';

header('Content-Type: application/json; charset=utf-8');
$user = requireLogin();
$pdo = getDbConnection();

$stmt = $pdo->prepare(
    'SELECT certificate_code, student_name, score, level, issued_at
     FROM certificates WHERE user_id = ? ORDER BY issued_at DESC LIMIT 1'
);
$stmt->execute([$user['id']]);
$cert = $stmt->fetch();

if (!$cert) {
    jsonResponse(['success' => false, 'message' => 'No certificate yet. Complete the Final Assessment to earn one.']);
}

jsonResponse(['success' => true, 'certificate' => $cert]);
