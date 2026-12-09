<?php
require_once __DIR__ . '/../../includes/admin_auth.php';
$admin = requireAdmin();

header('Content-Type: application/json; charset=utf-8');
$pdo = getDbConnection();

$method = $_SERVER['REQUEST_METHOD'];

if ($method === 'GET') {
    $search = trim($_GET['search'] ?? '');
    $params = [];
    $sql = 'SELECT id, name, email, role, english_level, placement_done, is_active, created_at, last_login_at FROM users';
    if ($search !== '') {
        $sql .= ' WHERE name LIKE ? OR email LIKE ?';
        $params = ["%{$search}%", "%{$search}%"];
    }
    $sql .= ' ORDER BY created_at DESC LIMIT 200';

    $stmt = $pdo->prepare($sql);
    $stmt->execute($params);
    jsonResponse(['success' => true, 'users' => $stmt->fetchAll()]);
}

if ($method === 'POST') {
    $input = json_decode(file_get_contents('php://input'), true) ?? [];
    $action = $input['action'] ?? '';
    $userId = (int)($input['user_id'] ?? 0);

    if (!$userId) jsonResponse(['success' => false, 'message' => 'Missing user_id.'], 400);
    if ($userId === $admin['id'] && $action === 'toggle_active') {
        jsonResponse(['success' => false, 'message' => 'You cannot deactivate your own account.']);
    }

    if ($action === 'toggle_active') {
        $stmt = $pdo->prepare('SELECT is_active FROM users WHERE id = ?');
        $stmt->execute([$userId]);
        $current = $stmt->fetchColumn();
        if ($current === false) jsonResponse(['success' => false, 'message' => 'User not found.'], 404);

        $newStatus = $current ? 0 : 1;
        $pdo->prepare('UPDATE users SET is_active = ? WHERE id = ?')->execute([$newStatus, $userId]);
        jsonResponse(['success' => true, 'is_active' => (bool)$newStatus]);
    }

    if ($action === 'make_admin') {
        $pdo->prepare('UPDATE users SET role = "admin" WHERE id = ?')->execute([$userId]);
        jsonResponse(['success' => true]);
    }

    jsonResponse(['success' => false, 'message' => 'Invalid action.'], 400);
}

jsonResponse(['success' => false, 'message' => 'Invalid request method.'], 405);
