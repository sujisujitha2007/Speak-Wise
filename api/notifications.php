<?php
require_once __DIR__ . '/../config/app.php';
require_once __DIR__ . '/../config/database.php';

header('Content-Type: application/json; charset=utf-8');
$user = requireLogin();
$pdo = getDbConnection();

$method = $_SERVER['REQUEST_METHOD'];

if ($method === 'GET') {
    $stmt = $pdo->prepare(
        'SELECT id, notif_type, title, message, is_read, created_at
         FROM notifications WHERE user_id = ? ORDER BY created_at DESC LIMIT 50'
    );
    $stmt->execute([$user['id']]);
    $notifications = $stmt->fetchAll();

    $unreadCount = 0;
    foreach ($notifications as $n) if (!$n['is_read']) $unreadCount++;

    jsonResponse(['success' => true, 'notifications' => $notifications, 'unread_count' => $unreadCount]);
}

if ($method === 'POST') {
    $input = json_decode(file_get_contents('php://input'), true) ?? [];
    $action = $input['action'] ?? '';

    if ($action === 'mark_read') {
        $id = (int)($input['id'] ?? 0);
        $pdo->prepare('UPDATE notifications SET is_read = 1 WHERE id = ? AND user_id = ?')->execute([$id, $user['id']]);
        jsonResponse(['success' => true]);
    }

    if ($action === 'mark_all_read') {
        $pdo->prepare('UPDATE notifications SET is_read = 1 WHERE user_id = ?')->execute([$user['id']]);
        jsonResponse(['success' => true]);
    }

    if ($action === 'clear') {
        $pdo->prepare('DELETE FROM notifications WHERE user_id = ?')->execute([$user['id']]);
        jsonResponse(['success' => true]);
    }

    jsonResponse(['success' => false, 'message' => 'Invalid action.'], 400);
}

jsonResponse(['success' => false, 'message' => 'Invalid request method.'], 405);
