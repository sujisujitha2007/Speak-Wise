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

function uuidv4(): string
{
    $data = random_bytes(16);
    $data[6] = chr(ord($data[6]) & 0x0f | 0x40);
    $data[8] = chr(ord($data[8]) & 0x3f | 0x80);
    return vsprintf('%s%s-%s-%s-%s-%s%s%s', str_split(bin2hex($data), 4));
}

$input = json_decode(file_get_contents('php://input'), true) ?? [];
$message = trim($input['message'] ?? '');
$conversationId = $input['conversation_id'] ?? null;
$inputMode = ($input['input_mode'] ?? 'text') === 'speech' ? 'speech' : 'text';

if ($message === '') {
    jsonResponse(['success' => false, 'message' => 'Please type or say something.']);
}
if (mb_strlen($message) > 2000) {
    jsonResponse(['success' => false, 'message' => 'Message is too long. Please shorten it.']);
}

if (!$conversationId || !preg_match('/^[0-9a-f-]{36}$/i', $conversationId)) {
    $conversationId = uuidv4();
}

// ---- Build context from recent history in this conversation (last 12 messages) ----
$stmt = $pdo->prepare(
    'SELECT sender, message_text FROM chat_history
     WHERE user_id = ? AND conversation_id = ? AND is_deleted = 0
     ORDER BY sent_at ASC, id ASC LIMIT 12'
);
$stmt->execute([$user['id'], $conversationId]);
$history = $stmt->fetchAll();

$turns = [];
foreach ($history as $h) {
    $turns[] = ['role' => $h['sender'] === 'ai' ? 'model' : 'user', 'text' => $h['message_text']];
}
$turns[] = ['role' => 'user', 'text' => $message];

$result = callGemini(SYSTEM_PROMPT, $turns);

if (!$result['success']) {
    jsonResponse(['success' => false, 'message' => friendlyGeminiError($result['error'])], 502);
}

// ---- Store both messages ----
$stmt = $pdo->prepare(
    'INSERT INTO chat_history (user_id, conversation_id, sender, message_text, input_mode, sent_at) VALUES (?, ?, "user", ?, ?, NOW())'
);
$stmt->execute([$user['id'], $conversationId, $message, $inputMode]);
$userMsgId = (int)$pdo->lastInsertId();

$stmt = $pdo->prepare(
    'INSERT INTO chat_history (user_id, conversation_id, sender, message_text, input_mode, sent_at) VALUES (?, ?, "ai", ?, "text", NOW())'
);
$stmt->execute([$user['id'], $conversationId, $result['text']]);
$aiMsgId = (int)$pdo->lastInsertId();

// ---- Update progress ----
$pdo->prepare(
    'UPDATE progress SET ai_conversations_count = ai_conversations_count + 1, last_activity_at = NOW() WHERE user_id = ?'
)->execute([$user['id']]);
if ($inputMode === 'speech') {
    $pdo->prepare(
        'UPDATE progress SET speaking_sessions_count = speaking_sessions_count + 1 WHERE user_id = ?'
    )->execute([$user['id']]);
}

jsonResponse([
    'success'         => true,
    'conversation_id' => $conversationId,
    'user_message_id' => $userMsgId,
    'ai_message_id'   => $aiMsgId,
    'reply'           => $result['text'],
]);
