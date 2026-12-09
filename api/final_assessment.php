<?php
require_once __DIR__ . '/../config/app.php';
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../includes/gemini_client.php';

header('Content-Type: application/json; charset=utf-8');
$user = requireLogin();
$pdo = getDbConnection();

const WRITING_PROMPT = "Write a short paragraph (4-6 sentences) about a person you admire and why.";

$method = $_SERVER['REQUEST_METHOD'];

if ($method === 'GET') {
    $stmt = $pdo->query(
        'SELECT id, section, passage_text, question_text, option_a, option_b, option_c, option_d
         FROM final_assessment_bank ORDER BY section, display_order'
    );
    $rows = $stmt->fetchAll();

    $sections = ['grammar' => [], 'vocabulary' => [], 'reading' => [], 'general' => []];
    $readingPassage = null;
    foreach ($rows as $row) {
        $sections[$row['section']][] = [
            'id' => $row['id'], 'question_text' => $row['question_text'],
            'option_a' => $row['option_a'], 'option_b' => $row['option_b'],
            'option_c' => $row['option_c'], 'option_d' => $row['option_d'],
        ];
        if ($row['section'] === 'reading' && !$readingPassage) $readingPassage = $row['passage_text'];
    }

    jsonResponse(['success' => true, 'sections' => $sections, 'reading_passage' => $readingPassage, 'writing_prompt' => WRITING_PROMPT]);
}

if ($method === 'POST') {
    $input = json_decode(file_get_contents('php://input'), true) ?? [];
    $answers = $input['answers'] ?? []; // [{question_id, selected}]
    $writingText = trim($input['writing_text'] ?? '');

    if (!is_array($answers) || count($answers) !== 19) {
        jsonResponse(['success' => false, 'message' => 'Please answer all questions before submitting.']);
    }
    if (mb_strlen($writingText) < 10) {
        jsonResponse(['success' => false, 'message' => 'Please write at least a few sentences for the writing task.']);
    }

    $stmt = $pdo->query('SELECT id, section, correct_option FROM final_assessment_bank');
    $bank = [];
    foreach ($stmt->fetchAll() as $row) {
        $bank[(int)$row['id']] = $row;
    }

    $sectionCorrect = ['grammar' => 0, 'vocabulary' => 0, 'reading' => 0, 'general' => 0];
    $sectionTotal   = ['grammar' => 0, 'vocabulary' => 0, 'reading' => 0, 'general' => 0];

    foreach ($bank as $id => $row) {
        $sectionTotal[$row['section']]++;
    }

    foreach ($answers as $ans) {
        $qid = (int)($ans['question_id'] ?? 0);
        $selected = $ans['selected'] ?? '';
        if (!isset($bank[$qid])) continue;
        if ($selected === $bank[$qid]['correct_option']) {
            $sectionCorrect[$bank[$qid]['section']]++;
        }
    }

    $grammarScore    = $sectionTotal['grammar']    ? (int)round(($sectionCorrect['grammar'] / $sectionTotal['grammar']) * 100) : 0;
    $vocabScore      = $sectionTotal['vocabulary'] ? (int)round(($sectionCorrect['vocabulary'] / $sectionTotal['vocabulary']) * 100) : 0;
    $readingScore    = $sectionTotal['reading']    ? (int)round(($sectionCorrect['reading'] / $sectionTotal['reading']) * 100) : 0;
    $generalScore    = $sectionTotal['general']    ? (int)round(($sectionCorrect['general'] / $sectionTotal['general']) * 100) : 0;

    // ---- Writing evaluated by Gemini ----
    $writingScore = 60; // sensible fallback if AI evaluation is unavailable
    $systemPrompt = <<<PROMPT
You are grading a short English writing sample for a Tamil-speaking learner's final assessment.
Respond with ONLY a raw JSON object (no markdown fences): {"score": integer 0-100}.
Score based on grammar accuracy, vocabulary use, and overall clarity. Be fair and consistent.
PROMPT;
    $result = callGemini($systemPrompt, [['role' => 'user', 'text' => "Prompt: " . WRITING_PROMPT . "\n\nStudent's writing:\n{$writingText}"]], 0.3);
    if ($result['success']) {
        $raw = preg_replace('/^```json\s*|\s*```$/m', '', trim($result['text']));
        $parsed = json_decode($raw, true);
        if (is_array($parsed) && isset($parsed['score'])) {
            $writingScore = max(0, min(100, (int)$parsed['score']));
        }
    }

    $finalScore = (int)round(($grammarScore + $vocabScore + $readingScore + $generalScore + $writingScore) / 5);
    $finalLevel = $finalScore >= 75 ? 'advanced' : ($finalScore >= 50 ? 'intermediate' : 'beginner');

    $stmt = $pdo->prepare(
        'INSERT INTO final_assessment
         (user_id, grammar_score, vocabulary_score, reading_score, writing_score, general_english_score, final_score, final_level, attempted_at)
         VALUES (?, ?, ?, ?, ?, ?, ?, ?, NOW())'
    );
    $stmt->execute([$user['id'], $grammarScore, $vocabScore, $readingScore, $writingScore, $generalScore, $finalScore, $finalLevel]);
    $assessmentId = (int)$pdo->lastInsertId();

    // ---- Auto-issue certificate ----
    $stmt = $pdo->prepare('SELECT name FROM users WHERE id = ?');
    $stmt->execute([$user['id']]);
    $studentName = $stmt->fetchColumn();

    $certCode = 'SW-' . date('Y') . '-' . str_pad((string)$assessmentId, 6, '0', STR_PAD_LEFT);
    $stmt = $pdo->prepare(
        'INSERT INTO certificates (user_id, final_assessment_id, certificate_code, student_name, score, level, issued_at)
         VALUES (?, ?, ?, ?, ?, ?, NOW())'
    );
    $stmt->execute([$user['id'], $assessmentId, $certCode, $studentName, $finalScore, $finalLevel]);

    // ---- Notification ----
    $pdo->prepare(
        'INSERT INTO notifications (user_id, notif_type, title, message) VALUES (?, "certificate", "Certificate Ready", ?)'
    )->execute([$user['id'], "You scored {$finalScore}/100 ({$finalLevel}) on your Final Assessment. Your certificate is ready!"]);

    // Update user's overall level to reflect the final assessment result
    $pdo->prepare('UPDATE users SET english_level = ? WHERE id = ?')->execute([$finalLevel, $user['id']]);

    jsonResponse([
        'success' => true,
        'scores' => [
            'grammar' => $grammarScore, 'vocabulary' => $vocabScore, 'reading' => $readingScore,
            'writing' => $writingScore, 'general' => $generalScore, 'final' => $finalScore,
        ],
        'level' => $finalLevel,
        'certificate_code' => $certCode,
    ]);
}

jsonResponse(['success' => false, 'message' => 'Invalid request method.'], 405);
