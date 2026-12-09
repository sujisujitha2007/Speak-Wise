<?php
require_once __DIR__ . '/../config/app.php';
require_once __DIR__ . '/../config/database.php';
startSecureSession();

function failGoogleLogin(string $reason): void
{
    // Never expose raw API errors — send the user back to login with a friendly message.
    header('Location: ../pages/login.php?error=' . urlencode($reason));
    exit;
}

if (!empty($_GET['error'])) {
    failGoogleLogin('Google sign-in was cancelled.');
}

$code = $_GET['code'] ?? '';
$state = $_GET['state'] ?? '';

if (!$code || !$state || empty($_SESSION['google_oauth_state']) || !hash_equals($_SESSION['google_oauth_state'], $state)) {
    failGoogleLogin('Invalid or expired sign-in request. Please try again.');
}
unset($_SESSION['google_oauth_state']);

// ---- Exchange authorization code for an access token ----
$ch = curl_init('https://oauth2.googleapis.com/token');
curl_setopt_array($ch, [
    CURLOPT_RETURNTRANSFER => true,
    CURLOPT_POST           => true,
    CURLOPT_POSTFIELDS     => http_build_query([
        'code'          => $code,
        'client_id'     => GOOGLE_CLIENT_ID,
        'client_secret' => GOOGLE_CLIENT_SECRET,
        'redirect_uri'  => GOOGLE_REDIRECT_URI,
        'grant_type'    => 'authorization_code',
    ]),
    CURLOPT_TIMEOUT => 15,
]);
$tokenResponse = curl_exec($ch);
$tokenHttpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
curl_close($ch);

if ($tokenHttpCode !== 200) {
    failGoogleLogin('Could not complete Google sign-in. Please try again.');
}
$tokenData = json_decode($tokenResponse, true);
$accessToken = $tokenData['access_token'] ?? null;
if (!$accessToken) {
    failGoogleLogin('Could not complete Google sign-in. Please try again.');
}

// ---- Fetch the user's Google profile ----
$ch = curl_init('https://www.googleapis.com/oauth2/v3/userinfo');
curl_setopt_array($ch, [
    CURLOPT_RETURNTRANSFER => true,
    CURLOPT_HTTPHEADER     => ["Authorization: Bearer {$accessToken}"],
    CURLOPT_TIMEOUT        => 15,
]);
$profileResponse = curl_exec($ch);
$profileHttpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
curl_close($ch);

if ($profileHttpCode !== 200) {
    failGoogleLogin('Could not fetch your Google profile. Please try again.');
}
$profile = json_decode($profileResponse, true);
$googleId = $profile['sub'] ?? null;
$email    = $profile['email'] ?? null;
$name     = $profile['name'] ?? ($profile['given_name'] ?? 'SpeakWise Learner');

if (!$googleId || !$email) {
    failGoogleLogin('Google did not share the required profile information.');
}

$pdo = getDbConnection();

// ---- Find by google_id first, then by email (to link an existing password account) ----
$stmt = $pdo->prepare('SELECT id, name, role, placement_done, is_active FROM users WHERE google_id = ?');
$stmt->execute([$googleId]);
$user = $stmt->fetch();

if (!$user) {
    $stmt = $pdo->prepare('SELECT id, name, role, placement_done, is_active FROM users WHERE email = ?');
    $stmt->execute([$email]);
    $user = $stmt->fetch();

    if ($user) {
        // Link the Google account to the existing email-based account
        $pdo->prepare('UPDATE users SET google_id = ? WHERE id = ?')->execute([$googleId, $user['id']]);
    } else {
        // Create a brand new account (no password — Google-only login)
        $stmt = $pdo->prepare(
            'INSERT INTO users (name, email, google_id, role, english_level, created_at)
             VALUES (?, ?, ?, "student", "unassessed", NOW())'
        );
        $stmt->execute([$name, $email, $googleId]);
        $newUserId = (int)$pdo->lastInsertId();
        $pdo->prepare('INSERT INTO progress (user_id) VALUES (?)')->execute([$newUserId]);

        $user = ['id' => $newUserId, 'name' => $name, 'role' => 'student', 'placement_done' => 0, 'is_active' => 1];
    }
}

if (!$user['is_active']) {
    failGoogleLogin('This account has been disabled. Please contact support.');
}

$pdo->prepare('UPDATE users SET last_login_at = NOW() WHERE id = ?')->execute([$user['id']]);

session_regenerate_id(true);
$_SESSION['user_id']   = (int)$user['id'];
$_SESSION['user_name'] = $user['name'];
$_SESSION['user_role'] = $user['role'];
issueRememberToken((int)$user['id']);

header('Location: ../pages/dashboard.php');
exit;
