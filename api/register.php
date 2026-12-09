<?php
require_once __DIR__ . '/../config/app.php';
require_once __DIR__ . '/../config/database.php';

header('Content-Type: application/json; charset=utf-8');
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    jsonResponse(['success' => false, 'message' => 'Invalid request method.'], 405);
}

$input = json_decode(file_get_contents('php://input'), true) ?? $_POST;

$name            = trim($input['name'] ?? '');
$email           = trim(strtolower($input['email'] ?? ''));
$password        = $input['password'] ?? '';
$confirmPassword = $input['confirm_password'] ?? '';

// ---- Validation ----
if ($name === '' || strlen($name) < 2) {
    jsonResponse(['success' => false, 'message' => 'Please enter a valid name.']);
}
if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
    jsonResponse(['success' => false, 'message' => 'Please enter a valid email address.']);
}
if (strlen($password) < 8) {
    jsonResponse(['success' => false, 'message' => 'Password must be at least 8 characters long.']);
}
if ($password !== $confirmPassword) {
    jsonResponse(['success' => false, 'message' => 'Passwords do not match.']);
}

$pdo = getDbConnection();

// ---- Check for existing account ----
$stmt = $pdo->prepare('SELECT id FROM users WHERE email = ?');
$stmt->execute([$email]);
if ($stmt->fetch()) {
    jsonResponse(['success' => false, 'message' => 'An account with this email already exists.']);
}

// ---- Create user (password hashed with bcrypt) ----
$passwordHash = password_hash($password, PASSWORD_BCRYPT);

$stmt = $pdo->prepare(
    'INSERT INTO users (name, email, password_hash, role, english_level, created_at)
     VALUES (?, ?, ?, "student", "unassessed", NOW())'
);
$stmt->execute([$name, $email, $passwordHash]);
$userId = (int)$pdo->lastInsertId();

// ---- Initialize progress row ----
$pdo->prepare('INSERT INTO progress (user_id) VALUES (?)')->execute([$userId]);

// ---- Start session ----
startSecureSession();
session_regenerate_id(true);
$_SESSION['user_id']   = $userId;
$_SESSION['user_name'] = $name;
$_SESSION['user_role'] = 'student';
issueRememberToken($userId);

jsonResponse([
    'success' => true,
    'message' => 'Account created successfully.',
    'user'    => ['id' => $userId, 'name' => $name, 'email' => $email, 'placement_done' => false],
]);
