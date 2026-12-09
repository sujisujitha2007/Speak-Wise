<?php
require_once __DIR__ . '/../config/app.php';
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../includes/grammar_helper.php';

header('Content-Type: application/json; charset=utf-8');
$user = requireLogin();
$pdo = getDbConnection();

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    jsonResponse(['success' => false, 'message' => 'Invalid request method.'], 405);
}

$input = json_decode(file_get_contents('php://input'), true) ?? [];
$activityType = $input['activity_type'] ?? 'quick_check';
$promptText   = trim($input['prompt_text'] ?? '');
$submittedText = trim($input['submitted_text'] ?? '');

$allowedTypes = ['sentence', 'paragraph', 'daily_journal', 'topic_based', 'quick_check'];
if (!in_array($activityType, $allowedTypes, true)) {
    jsonResponse(['success' => false, 'message' => 'Invalid activity type.']);
}
if ($submittedText === '') {
    jsonResponse(['success' => false, 'message' => 'Please write something first.']);
}
if (mb_strlen($submittedText) > 4000) {
    jsonResponse(['success' => false, 'message' => 'That\'s a bit long — please shorten it.']);
}

$contextLabel = $promptText !== ''
    ? "a piece of guided writing (the prompt was: \"{$promptText}\")"
    : 'a piece of free writing';

$result = checkGrammarStructured($submittedText, $contextLabel, null, 2048);

if (!$result['success']) {
    jsonResponse(['success' => false, 'message' => friendlyGrammarCheckError($result['error'])], 502);
}

$isCorrect  = $result['total_issues'] === 0;
$firstIssue = $result['issues'][0] ?? null;
$issuesJson = json_encode($result['issues'], JSON_UNESCAPED_UNICODE);

// Legacy columns are kept filled with best-effort values (first issue) so any
// older reporting/history view of writing_submissions still shows something
// sensible; the full structured result lives in ai_issues_json.
$stmt = $pdo->prepare(
    'INSERT INTO writing_submissions
     (user_id, activity_type, prompt_text, submitted_text, ai_incorrect_part, ai_explanation,
      ai_correct_version, ai_better_version, ai_related_grammar_topic, ai_score, ai_issues_json, submitted_at)
     VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, NOW())'
);
$stmt->execute([
    $user['id'], $activityType, $promptText ?: null, $submittedText,
    $firstIssue['original'] ?? null,
    $firstIssue['explanation'] ?? null,
    $result['corrected_text'],
    ($result['corrected_text'] !== $submittedText) ? $result['corrected_text'] : null,
    $firstIssue['type'] ?? null,
    $result['score'],
    $issuesJson,
]);

$pdo->prepare(
    'UPDATE progress SET writing_completed = writing_completed + 1, last_activity_at = NOW() WHERE user_id = ?'
)->execute([$user['id']]);

jsonResponse([
    'success' => true,
    'result' => [
        'is_correct'          => $isCorrect,
        'score'               => $result['score'],
        'total_issues'        => $result['total_issues'],
        'grammar_issues'      => $result['grammar_issues'],
        'spelling_issues'     => $result['spelling_issues'],
        'punctuation_issues'  => $result['punctuation_issues'],
        'issues'              => $result['issues'],
        'corrected_text'      => $result['corrected_text'],
    ],
]);
