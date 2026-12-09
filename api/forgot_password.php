<?php
require_once __DIR__ . '/../config/app.php';
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../includes/mailer.php';

header('Content-Type: application/json; charset=utf-8');
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    jsonResponse(['success' => false, 'message' => 'Invalid request method.'], 405);
}

$input = json_decode(file_get_contents('php://input'), true) ?? $_POST;
$email = trim(strtolower($input['email'] ?? ''));

// Always return the same generic message, whether or not the email exists,
// so this endpoint can't be used to check who has an account (user enumeration).
$genericResponse = ['success' => true, 'message' => 'If an account exists for that email, we have sent a verification code to it.'];

if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
    jsonResponse($genericResponse);
}

$pdo = getDbConnection();
$stmt = $pdo->prepare('SELECT id, name, password_hash FROM users WHERE email = ? AND is_active = 1');
$stmt->execute([$email]);
$user = $stmt->fetch();

// Google-only accounts (no password_hash) can't reset a password that doesn't exist
if ($user && $user['password_hash']) {
    // 6-digit OTP. Only its SHA-256 hash is stored — never the plain code.
    $otp = (string)random_int(100000, 999999);
    $otpHash = hash('sha256', $otp);
    $expiresAt = date('Y-m-d H:i:s', strtotime('+10 minutes'));

    $pdo->prepare('INSERT INTO password_resets (user_id, token_hash, expires_at) VALUES (?, ?, ?)')
        ->execute([$user['id'], $otpHash, $expiresAt]);

    $subject = 'Your SpeakWise verification code';
    $body = "Hi {$user['name']},\n\nYour SpeakWise password reset code is:\n\n{$otp}\n\n"
        . "This code expires in 10 minutes. If you didn't request this, you can safely ignore this email.";

    $sent = sendAppEmail($email, $user['name'], $subject, $body);
    if (!$sent) {
        // Not shown to the user (would leak account existence) — visible to the
        // developer in PHP's error log so they know SMTP still needs setup.
        error_log("[SpeakWise] Could not email OTP to {$email} - SMTP is not configured. See config/local.example.php.");
    }
}

jsonResponse($genericResponse);
