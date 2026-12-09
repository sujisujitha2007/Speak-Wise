<?php
require_once __DIR__ . '/../config/app.php';
require_once __DIR__ . '/../config/database.php';

header('Content-Type: application/json; charset=utf-8');
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    jsonResponse(['success' => false, 'message' => 'Invalid request method.'], 405);
}

$input = json_decode(file_get_contents('php://input'), true) ?? $_POST;
$email = trim(strtolower($input['email'] ?? ''));
$otp = trim($input['otp'] ?? '');

if (!filter_var($email, FILTER_VALIDATE_EMAIL) || !preg_match('/^\d{6}$/', $otp)) {
    jsonResponse(['success' => false, 'message' => 'Please enter the 6-digit code sent to your email.']);
}

$pdo = getDbConnection();
$stmt = $pdo->prepare('SELECT id FROM users WHERE email = ? AND is_active = 1');
$stmt->execute([$email]);
$user = $stmt->fetch();

if (!$user) {
    // Same generic failure as a wrong code, so this can't be used to probe emails.
    jsonResponse(['success' => false, 'message' => 'That code is invalid or has expired. Please request a new one.']);
}

$otpHash = hash('sha256', $otp);
$stmt = $pdo->prepare(
    'SELECT id FROM password_resets
     WHERE user_id = ? AND token_hash = ? AND used_at IS NULL AND expires_at > NOW()
     ORDER BY id DESC LIMIT 1'
);
$stmt->execute([$user['id'], $otpHash]);
$reset = $stmt->fetch();

if (!$reset) {
    jsonResponse(['success' => false, 'message' => 'That code is invalid or has expired. Please request a new one.']);
}

// OTP is correct. Swap it for a fresh one-time reset ticket (same table/row,
// reusing the existing, already-secure api/reset_password.php unchanged) so
// the 6-digit code itself can't be replayed to reset the password again,
// and give the user a few more minutes to pick a new password.
$resetTicket = bin2hex(random_bytes(32));
$ticketHash = hash('sha256', $resetTicket);
$newExpiry = date('Y-m-d H:i:s', strtotime('+10 minutes'));
$pdo->prepare('UPDATE password_resets SET token_hash = ?, expires_at = ? WHERE id = ?')
    ->execute([$ticketHash, $newExpiry, $reset['id']]);

jsonResponse(['success' => true, 'reset_token' => $resetTicket]);
