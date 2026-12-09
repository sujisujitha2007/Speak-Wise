<?php
require_once __DIR__ . '/../config/app.php';
require_once __DIR__ . '/../config/database.php';

header('Content-Type: application/json; charset=utf-8');
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    jsonResponse(['success' => false, 'message' => 'Invalid request method.'], 405);
}

$input = json_decode(file_get_contents('php://input'), true) ?? $_POST;

$email    = trim(strtolower($input['email'] ?? ''));
$password = (string)($input['password'] ?? '');
$remember = !isset($input['remember']) || filter_var($input['remember'], FILTER_VALIDATE_BOOLEAN); // default ON

if (!filter_var($email, FILTER_VALIDATE_EMAIL) || $password === '') {
    jsonResponse(['success' => false, 'message' => 'Please enter a valid email and password.']);
}

$pdo = getDbConnection();
$stmt = $pdo->prepare('SELECT id, name, email, password_hash, role, placement_done, is_active, theme_preference FROM users WHERE LOWER(email) = ?');
$stmt->execute([$email]);
$user = $stmt->fetch();

if (!$user) {
    error_log("[SpeakWise Login] No user row found for email: {$email}");
    jsonResponse(['success' => false, 'message' => 'Incorrect email or password.']);
}
if (!$user['password_hash']) {
    error_log("[SpeakWise Login] User {$email} has no password_hash (Google-only account?) — rejecting password login.");
    jsonResponse(['success' => false, 'message' => 'Incorrect email or password.']);
}
if (!password_verify($password, $user['password_hash'])) {
    error_log("[SpeakWise Login] password_verify() failed for email: {$email}");
    jsonResponse(['success' => false, 'message' => 'Incorrect email or password.']);
}

if (!$user['is_active']) {
    jsonResponse(['success' => false, 'message' => 'This account has been disabled. Please contact support.']);
}

// Upgrade old hashes silently if PHP's default algorithm/cost has improved.
if (password_needs_rehash($user['password_hash'], PASSWORD_BCRYPT)) {
    $pdo->prepare('UPDATE users SET password_hash = ? WHERE id = ?')
        ->execute([password_hash($password, PASSWORD_BCRYPT), $user['id']]);
}

// ---- Update last login ----
$pdo->prepare('UPDATE users SET last_login_at = NOW() WHERE id = ?')->execute([$user['id']]);

// ---- Start session ----
startSecureSession();
session_regenerate_id(true);
$_SESSION['user_id']   = (int)$user['id'];
$_SESSION['user_name'] = $user['name'];
$_SESSION['user_role'] = $user['role'];

if ($remember) { issueRememberToken((int)$user['id']); }

jsonResponse([
    'success' => true,
    'message' => 'Login successful.',
    'user' => [
        'id'             => (int)$user['id'],
        'name'           => $user['name'],
        'email'          => $user['email'],
        'role'           => $user['role'],
        'placement_done' => (bool)$user['placement_done'],
        'theme'          => $user['theme_preference'],
    ],
]);
