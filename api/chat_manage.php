<?php
require_once __DIR__ . '/../config/app.php';
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../includes/gemini_client.php';
require_once __DIR__ . '/../includes/chat_system_prompt.php';

header('Content-Type: application/json; charset=utf-8');
$user = requireLogin();
$pdo = getDbConnection();

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    jsonResponse(['success' => false, 'message' => 'Invalid request method.'], 405);
}

$input = json_decode(file_get_contents('php://input'), true) ?? [];
$action = $input['action'] ?? '';

function buildTurnsUpTo(PDO $pdo, int $userId, string $conversationId, ?int $upToId = null): array
{
    $sql = 'SELECT id, sender, message_text FROM chat_history
            WHERE user_id = ? AND conversation_id = ? AND is_deleted = 0';
    $params = [$userId, $conversationId];
    if ($upToId) {
        $sql .= ' AND id <= ?';
        $params[] = $upToId;
    }
    $sql .= ' ORDER BY sent_at ASC, id ASC LIMIT 12';
    $stmt = $pdo->prepare($sql);
    $stmt->execute($params);
    $turns = [];
    foreach ($stmt->fetchAll() as $row) {
        $turns[] = ['role' => $row['sender'] === 'ai' ? 'model' : 'user', 'text' => $row['message_text']];
    }
    return $turns;
}

// =========================================================================
// EDIT — update a user message, drop everything after it, regenerate reply
// =========================================================================
if ($action === 'edit') {
    $messageId = (int)($input['message_id'] ?? 0);
    $newText   = trim($input['new_text'] ?? '');

    if (!$messageId || $newText === '') {
        jsonResponse(['success' => false, 'message' => 'Please provide a message to save.']);
    }

    $stmt = $pdo->prepare('SELECT * FROM chat_history WHERE id = ? AND user_id = ? AND sender = "user"');
    $stmt->execute([$messageId, $user['id']]);
    $msg = $stmt->fetch();
    if (!$msg) jsonResponse(['success' => false, 'message' => 'Message not found.'], 404);

    // Update the edited message
    $pdo->prepare('UPDATE chat_history SET message_text = ?, edited_at = NOW() WHERE id = ?')
        ->execute([$newText, $messageId]);

    // Remove everything that came after it in this conversation (context has changed)
    $pdo->prepare(
        'DELETE FROM chat_history WHERE user_id = ? AND conversation_id = ? AND id > ?'
    )->execute([$user['id'], $msg['conversation_id'], $messageId]);

    $turns = buildTurnsUpTo($pdo, $user['id'], $msg['conversation_id'], $messageId);
    $result = callGemini(SYSTEM_PROMPT, $turns);

    if (!$result['success']) {
        jsonResponse(['success' => false, 'message' => friendlyGeminiError($result['error'])], 502);
    }

    $stmt = $pdo->prepare(
        'INSERT INTO chat_history (user_id, conversation_id, sender, message_text, input_mode, sent_at) VALUES (?, ?, "ai", ?, "text", NOW())'
    );
    $stmt->execute([$user['id'], $msg['conversation_id'], $result['text']]);

    jsonResponse([
        'success' => true,
        'ai_message_id' => (int)$pdo->lastInsertId(),
        'reply' => $result['text'],
    ]);
}

// =========================================================================
// DELETE — soft-delete a single message
// =========================================================================
if ($action === 'delete') {
    $messageId = (int)($input['message_id'] ?? 0);
    if (!$messageId) jsonResponse(['success' => false, 'message' => 'Missing message id.']);

    $stmt = $pdo->prepare('UPDATE chat_history SET is_deleted = 1 WHERE id = ? AND user_id = ?');
    $stmt->execute([$messageId, $user['id']]);

    jsonResponse(['success' => true]);
}

// =========================================================================
// CLEAR — wipe one conversation only
// =========================================================================
if ($action === 'clear') {
    $conversationId = $input['conversation_id'] ?? '';
    if (!$conversationId) jsonResponse(['success' => false, 'message' => 'Missing conversation id.']);

    $stmt = $pdo->prepare('DELETE FROM chat_history WHERE user_id = ? AND conversation_id = ?');
    $stmt->execute([$user['id'], $conversationId]);

    jsonResponse(['success' => true]);
}

// =========================================================================
// REGENERATE — redo the last AI response in a conversation
// =========================================================================
if ($action === 'regenerate') {
    $conversationId = $input['conversation_id'] ?? '';
    if (!$conversationId) jsonResponse(['success' => false, 'message' => 'Missing conversation id.']);

    $stmt = $pdo->prepare(
        'SELECT id FROM chat_history
         WHERE user_id = ? AND conversation_id = ? AND sender = "ai" AND is_deleted = 0
         ORDER BY sent_at DESC, id DESC LIMIT 1'
    );
    $stmt->execute([$user['id'], $conversationId]);
    $lastAi = $stmt->fetch();
    if (!$lastAi) jsonResponse(['success' => false, 'message' => 'Nothing to regenerate yet.']);

    // Soft-delete the old AI reply, rebuild context from what remains
    $pdo->prepare('UPDATE chat_history SET is_deleted = 1 WHERE id = ?')->execute([$lastAi['id']]);

    $turns = buildTurnsUpTo($pdo, $user['id'], $conversationId);
    $result = callGemini(SYSTEM_PROMPT, $turns);

    if (!$result['success']) {
        // Restore the old reply if regeneration failed, so the user isn't left with nothing
        $pdo->prepare('UPDATE chat_history SET is_deleted = 0 WHERE id = ?')->execute([$lastAi['id']]);
        jsonResponse(['success' => false, 'message' => friendlyGeminiError($result['error'])], 502);
    }

    $stmt = $pdo->prepare(
        'INSERT INTO chat_history (user_id, conversation_id, sender, message_text, input_mode, sent_at) VALUES (?, ?, "ai", ?, "text", NOW())'
    );
    $stmt->execute([$user['id'], $conversationId, $result['text']]);

    jsonResponse([
        'success' => true,
        'ai_message_id' => (int)$pdo->lastInsertId(),
        'reply' => $result['text'],
    ]);
}

jsonResponse(['success' => false, 'message' => 'Invalid action.'], 400);
