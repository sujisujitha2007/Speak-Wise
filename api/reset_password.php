<?php
require_once __DIR__ . '/../config/app.php';
require_once __DIR__ . '/../config/database.php';

header('Content-Type: application/json; charset=utf-8');
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    jsonResponse(['success' => false, 'message' => 'Invalid request method.'], 405);
}

$input = json_decode(file_get_contents('php://input'), true) ?? [];
$token = $input['token'] ?? '';
$password = $input['password'] ?? '';
$confirmPassword = $input['confirm_password'] ?? '';

if (!$token) jsonResponse(['success' => false, 'message' => 'Missing or invalid reset link.']);
if (strlen($password) < 8) jsonResponse(['success' => false, 'message' => 'Password must be at least 8 characters long.']);
if ($password !== $confirmPassword) jsonResponse(['success' => false, 'message' => 'Passwords do not match.']);

$pdo = getDbConnection();
$tokenHash = hash('sha256', $token);

$stmt = $pdo->prepare(
    'SELECT id, user_id FROM password_resets
     WHERE token_hash = ? AND used_at IS NULL AND expires_at > NOW()
     ORDER BY id DESC LIMIT 1'
);
$stmt->execute([$tokenHash]);
$reset = $stmt->fetch();

if (!$reset) {
    jsonResponse(['success' => false, 'message' => 'This reset link is invalid or has expired. Please request a new one.']);
}

$passwordHash = password_hash($password, PASSWORD_BCRYPT);
$pdo->prepare('UPDATE users SET password_hash = ? WHERE id = ?')->execute([$passwordHash, $reset['user_id']]);
require_once __DIR__ . '/../config/app.php';
clearRememberToken(true, (int)$reset['user_id']); // password changed: sign out every remembered device
$pdo->prepare('UPDATE password_resets SET used_at = NOW() WHERE id = ?')->execute([$reset['id']]);

jsonResponse(['success' => true, 'message' => 'Your password has been reset. You can now log in.']);
