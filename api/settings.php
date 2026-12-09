<?php
require_once __DIR__ . '/../config/app.php';
require_once __DIR__ . '/../config/database.php';

header('Content-Type: application/json; charset=utf-8');
$user = requireLogin();
$pdo = getDbConnection();

$method = $_SERVER['REQUEST_METHOD'];

if ($method === 'GET') {
    $stmt = $pdo->prepare('SELECT theme_preference, notification_preferences FROM users WHERE id = ?');
    $stmt->execute([$user['id']]);
    $row = $stmt->fetch();

    $defaultPrefs = ['daily_challenge' => true, 'learning_reminder' => true, 'achievement' => true, 'quiz_result' => true, 'certificate' => true];
    $prefs = $row['notification_preferences'] ? json_decode($row['notification_preferences'], true) : $defaultPrefs;

    jsonResponse(['success' => true, 'theme' => $row['theme_preference'], 'notification_preferences' => array_merge($defaultPrefs, $prefs ?: [])]);
}

if ($method === 'POST') {
    $input = json_decode(file_get_contents('php://input'), true) ?? [];

    if (isset($input['theme'])) {
        $theme = $input['theme'] === 'light' ? 'light' : 'dark';
        $pdo->prepare('UPDATE users SET theme_preference = ? WHERE id = ?')->execute([$theme, $user['id']]);
    }

    if (isset($input['notification_preferences']) && is_array($input['notification_preferences'])) {
        $clean = [];
        foreach ($input['notification_preferences'] as $key => $val) {
            $clean[$key] = (bool)$val;
        }
        $pdo->prepare('UPDATE users SET notification_preferences = ? WHERE id = ?')
            ->execute([json_encode($clean), $user['id']]);
    }

    jsonResponse(['success' => true]);
}

jsonResponse(['success' => false, 'message' => 'Invalid request method.'], 405);
