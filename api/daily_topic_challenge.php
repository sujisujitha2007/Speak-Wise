<?php
require_once __DIR__ . '/../config/app.php';
require_once __DIR__ . '/../config/database.php';

header('Content-Type: application/json; charset=utf-8');
$user = requireLogin();
$pdo = getDbConnection();

/**
 * Works out which day of the rotation "today" is for this user, and returns
 * the matching challenge row. Purely a function of (today's date - signup
 * date) and the size of the challenge bank — nothing to update manually,
 * and it's stable for the whole day / any number of refreshes.
 */
function getTodaysTopicChallenge(PDO $pdo, int $userId): array
{
    $stmt = $pdo->prepare('SELECT DATE(created_at) AS signup_date FROM users WHERE id = ?');
    $stmt->execute([$userId]);
    $signupDate = $stmt->fetchColumn() ?: date('Y-m-d');

    $stmt = $pdo->prepare('SELECT DATEDIFF(CURDATE(), ?) + 1 AS day_number');
    $stmt->execute([$signupDate]);
    $dayNumber = max(1, (int)$stmt->fetchColumn());

    $total = (int)$pdo->query('SELECT COUNT(*) FROM daily_topic_challenges')->fetchColumn();
    if ($total === 0) {
        return ['day_number' => $dayNumber, 'challenge' => null];
    }

    // Cycle through the bank: day 1..N maps 1:1, day N+1 wraps back to day_order 1, etc.
    $dayOrder = (($dayNumber - 1) % $total) + 1;

    $stmt = $pdo->prepare('SELECT * FROM daily_topic_challenges WHERE day_order = ?');
    $stmt->execute([$dayOrder]);
    $challenge = $stmt->fetch();

    return ['day_number' => $dayNumber, 'challenge' => $challenge];
}

$today = getTodaysTopicChallenge($pdo, $user['id']);
$dayNumber = $today['day_number'];
$challenge = $today['challenge'];

if ($_SERVER['REQUEST_METHOD'] === 'GET') {
    if (!$challenge) {
        jsonResponse(['success' => false, 'message' => 'No daily challenges have been set up yet.']);
    }

    $stmt = $pdo->prepare('SELECT id FROM daily_topic_completions WHERE user_id = ? AND day_number = ?');
    $stmt->execute([$user['id'], $dayNumber]);
    $completed = (bool)$stmt->fetch();

    jsonResponse([
        'success' => true,
        'day_number' => $dayNumber,
        'completed' => $completed,
        'challenge' => [
            'category'     => $challenge['category'],
            'title'        => $challenge['title'],
            'tamil_title'  => $challenge['tamil_title'],
            'instructions' => $challenge['instructions'],
        ],
    ]);
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!$challenge) {
        jsonResponse(['success' => false, 'message' => 'No daily challenges have been set up yet.']);
    }

    $stmt = $pdo->prepare('SELECT id FROM daily_topic_completions WHERE user_id = ? AND day_number = ?');
    $stmt->execute([$user['id'], $dayNumber]);
    if ($stmt->fetch()) {
        jsonResponse(['success' => false, 'message' => 'Already completed today.']);
    }

    $stmt = $pdo->prepare(
        'INSERT INTO daily_topic_completions (user_id, day_number, challenge_id) VALUES (?, ?, ?)'
    );
    $stmt->execute([$user['id'], $dayNumber, $challenge['id']]);

    $pdo->prepare(
        'INSERT INTO notifications (user_id, notif_type, title, message) VALUES (?, "daily_challenge", "Challenge Complete!", ?)'
    )->execute([$user['id'], "You completed Day {$dayNumber}: \"{$challenge['title']}\". Come back tomorrow for the next one!"]);

    jsonResponse(['success' => true, 'day_number' => $dayNumber]);
}

jsonResponse(['success' => false, 'message' => 'Invalid request method.'], 405);
