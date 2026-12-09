<?php
require_once __DIR__ . '/../config/app.php';
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../includes/grammar_helper.php';

header('Content-Type: application/json; charset=utf-8');
$user = requireLogin();
$pdo = getDbConnection();

$method = $_SERVER['REQUEST_METHOD'];

if ($method === 'GET') {
    // ---- List all images. Never expose reference_description to the frontend. ----
    $stmt = $pdo->query(
        "SELECT id, image_path, instruction_text, display_order
         FROM picture_descriptions WHERE status = 'active' ORDER BY display_order"
    );
    jsonResponse(['success' => true, 'pictures' => $stmt->fetchAll()]);
}

if ($method === 'POST') {
    $input = json_decode(file_get_contents('php://input'), true) ?? [];
    $pictureId = (int)($input['picture_id'] ?? 0);
    $submittedText = trim($input['submitted_text'] ?? '');

    if (!$pictureId) jsonResponse(['success' => false, 'message' => 'Missing picture.']);
    if ($submittedText === '') jsonResponse(['success' => false, 'message' => 'Please write a description first.']);
    if (mb_strlen($submittedText) > 2000) jsonResponse(['success' => false, 'message' => 'That\'s a bit long — please shorten it.']);

    $stmt = $pdo->prepare("SELECT id, reference_description FROM picture_descriptions WHERE id = ? AND status = 'active'");
    $stmt->execute([$pictureId]);
    $picture = $stmt->fetch();
    if (!$picture) jsonResponse(['success' => false, 'message' => 'Picture not found.'], 404);

    // Reference description is passed only as extra context for judging relevance —
    // checkGrammarStructured() never echoes it back to the learner.
    $extraContext = "For context only (do not reveal or quote this to the student): "
        . "the picture actually shows: {$picture['reference_description']}";

    $result = checkGrammarStructured(
        $submittedText,
        "a learner's written description of a picture they were shown",
        $extraContext,
        2048
    );

    if (!$result['success']) {
        jsonResponse(['success' => false, 'message' => friendlyGrammarCheckError($result['error'])], 502);
    }

    // Legacy columns (ai_mistakes/ai_corrections/ai_explanation/ai_improved_version/ai_feedback)
    // are kept filled with best-effort values derived from the structured result, for any
    // older reporting view; the full structured result lives in ai_issues_json.
    $firstIssue = $result['issues'][0] ?? null;
    $mistakesSummary = $firstIssue ? $firstIssue['original'] : '';
    $correctionsSummary = $firstIssue ? $firstIssue['correction'] : '';
    $explanationSummary = $firstIssue ? $firstIssue['explanation'] : '';
    $issuesJson = json_encode($result['issues'], JSON_UNESCAPED_UNICODE);

    $stmt = $pdo->prepare(
        'INSERT INTO picture_submissions
         (user_id, picture_id, submitted_text, ai_mistakes, ai_corrections, ai_explanation, ai_improved_version, ai_score, ai_feedback, ai_issues_json, submitted_at)
         VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, NOW())'
    );
    $stmt->execute([
        $user['id'], $pictureId, $submittedText,
        $mistakesSummary ?: null, $correctionsSummary ?: null, $explanationSummary ?: null,
        $result['corrected_text'], $result['score'],
        $result['total_issues'] === 0 ? 'Great job! No issues found.' : null,
        $issuesJson,
    ]);

    jsonResponse([
        'success' => true,
        'result' => [
            'score'               => $result['score'],
            'total_issues'        => $result['total_issues'],
            'grammar_issues'      => $result['grammar_issues'],
            'spelling_issues'     => $result['spelling_issues'],
            'punctuation_issues'  => $result['punctuation_issues'],
            'issues'              => $result['issues'],
            'corrected_description' => $result['corrected_text'],
        ],
    ]);
}

jsonResponse(['success' => false, 'message' => 'Invalid request method.'], 405);
