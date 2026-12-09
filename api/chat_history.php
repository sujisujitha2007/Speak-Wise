<?php
require_once __DIR__ . '/../config/app.php';
require_once __DIR__ . '/../config/database.php';

header('Content-Type: application/json; charset=utf-8');
$user = requireLogin();
$pdo = getDbConnection();

$action = $_GET['action'] ?? 'messages';

if ($action === 'conversations') {
    // ---- List distinct conversations with a preview of the last message ----
    $stmt = $pdo->prepare(
        'SELECT ch.conversation_id,
                MAX(ch.sent_at) AS last_activity,
                SUBSTRING(
                  (SELECT message_text FROM chat_history c2
                   WHERE c2.conversation_id = ch.conversation_id AND c2.user_id = ? AND c2.is_deleted = 0
                   ORDER BY c2.sent_at DESC, c2.id DESC LIMIT 1), 1, 80
                ) AS preview
         FROM chat_history ch
         WHERE ch.user_id = ? AND ch.is_deleted = 0
         GROUP BY ch.conversation_id
         ORDER BY last_activity DESC
         LIMIT 30'
    );
    $stmt->execute([$user['id'], $user['id']]);
    jsonResponse(['success' => true, 'conversations' => $stmt->fetchAll()]);
}

if ($action === 'messages') {
    $conversationId = $_GET['conversation_id'] ?? '';
    if (!$conversationId) {
        jsonResponse(['success' => true, 'messages' => []]);
    }
    $stmt = $pdo->prepare(
        'SELECT id, sender, message_text, input_mode, edited_at, sent_at
         FROM chat_history
         WHERE user_id = ? AND conversation_id = ? AND is_deleted = 0
         ORDER BY sent_at ASC, id ASC'
    );
    $stmt->execute([$user['id'], $conversationId]);
    jsonResponse(['success' => true, 'messages' => $stmt->fetchAll()]);
}

jsonResponse(['success' => false, 'message' => 'Invalid action.'], 400);
