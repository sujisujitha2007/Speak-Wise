<?php
/**
 * SpeakWise — Shared structured grammar-check helper.
 *
 * Reused by:
 *   - api/writing_submit.php        (Writing → AI Grammar Correction)
 *   - api/document_grammar.php      (Document Upload → AI Grammar Correction)
 *   - api/picture_description.php   (Picture Description → AI Grammar Correction)
 *
 * All three send the learner's text through the SAME Gemini call
 * (includes/gemini_client.php → GEMINI_API_KEY from config/app.php) and get
 * back the SAME normalized structure, so there is exactly one place that
 * builds the grammar-check prompt and exactly one place that parses/
 * validates Gemini's JSON reply.
 */
require_once __DIR__ . '/gemini_client.php';

/**
 * The three issue categories every "*_issues" count in the result is
 * bucketed into. Individual issues can carry a more specific `type` label
 * (e.g. "Subject-Verb Agreement", "Tense", "Preposition") for display, but
 * for the summary counts every issue must map to one of these.
 */
const GRAMMAR_ISSUE_CATEGORIES = ['Grammar', 'Spelling', 'Punctuation'];

/**
 * Runs a structured grammar/spelling/punctuation check on a piece of text.
 *
 * @param string      $text            The learner's text to check.
 * @param string      $contextLabel    Short description of where this text came from,
 *                                     e.g. "a piece of free writing", "an uploaded document",
 *                                     "a learner's description of a picture". Used only to
 *                                     phrase the prompt naturally — never shown to the user.
 * @param string|null $extraContext    Optional extra context appended to the user turn
 *                                     (e.g. Picture Description's reference_description,
 *                                     used only to judge relevance, never echoed back).
 * @param int         $maxOutputTokens Gemini output token budget — documents need more
 *                                     room than a single sentence.
 * @return array{
 *   success: bool,
 *   error: string|null,
 *   score: int,
 *   total_issues: int,
 *   grammar_issues: int,
 *   spelling_issues: int,
 *   punctuation_issues: int,
 *   issues: array<int, array{original:string, correction:string, type:string, explanation:string}>,
 *   corrected_text: string
 * }
 */
function checkGrammarStructured(
    string $text,
    string $contextLabel,
    ?string $extraContext = null,
    int $maxOutputTokens = 2048
): array {
    $systemPrompt = <<<PROMPT
You are SpeakWise AI's grammar checker for Tamil-speaking English learners. You will be given {$contextLabel} written by a student. Check it carefully for:

- Grammar mistakes
- Spelling mistakes
- Sentence structure problems
- Tense errors
- Article errors (a / an / the)
- Preposition errors
- Subject-verb agreement errors
- Incorrect word usage
- Punctuation mistakes
- Unnatural or awkward sentence construction

Respond with ONLY a raw JSON object (no markdown fences, no extra text, no commentary) with exactly this shape:
{
  "score": integer,              // 0-100 overall grammar quality score
  "corrected_text": string,      // the COMPLETE text, fully corrected, preserving the student's original meaning and level (do not make it sound overly advanced)
  "issues": [
    {
      "original": string,       // the exact original word/phrase/sentence that has a mistake
      "correction": string,     // the corrected version of that same word/phrase/sentence
      "category": string,       // MUST be exactly one of: "Grammar", "Spelling", "Punctuation"
      "type": string,           // a short, specific label, e.g. "Subject-Verb Agreement", "Tense", "Article", "Preposition", "Word Usage", "Sentence Structure", "Spelling", "Punctuation"
      "explanation": string     // one simple, encouraging sentence explaining the mistake, in plain English
    }
  ]
}

Rules:
- If the text has no meaningful mistakes, return an empty "issues" array and a high score, and set "corrected_text" to the original text.
- Never invent mistakes that are not really there.
- Keep each explanation short, simple, and encouraging — this is for a beginner/intermediate English learner.
- Do not change the student's meaning. Only correct grammar, spelling, punctuation, and naturalness.
- List issues in the order they appear in the text.
PROMPT;

    $userTurn = "Text to check ({$contextLabel}):\n{$text}";
    if ($extraContext !== null && trim($extraContext) !== '') {
        $userTurn = "{$extraContext}\n\n{$userTurn}";
    }

    $result = callGemini($systemPrompt, [['role' => 'user', 'text' => $userTurn]], 0.3, $maxOutputTokens);

    if (!$result['success']) {
        return [
            'success' => false, 'error' => $result['error'],
            'score' => 0, 'total_issues' => 0, 'grammar_issues' => 0,
            'spelling_issues' => 0, 'punctuation_issues' => 0,
            'issues' => [], 'corrected_text' => '',
        ];
    }

    $raw = trim((string)$result['text']);
    $raw = preg_replace('/^```json\s*|^```\s*|\s*```$/mi', '', $raw);
    $parsed = json_decode(trim($raw), true);

    if (!is_array($parsed)) {
        return [
            'success' => false, 'error' => 'invalid_json',
            'score' => 0, 'total_issues' => 0, 'grammar_issues' => 0,
            'spelling_issues' => 0, 'punctuation_issues' => 0,
            'issues' => [], 'corrected_text' => '',
        ];
    }

    // ---- Defensively normalize the issues array ----
    $issuesRaw = is_array($parsed['issues'] ?? null) ? $parsed['issues'] : [];
    $issues = [];
    $grammarCount = 0;
    $spellingCount = 0;
    $punctuationCount = 0;

    foreach ($issuesRaw as $item) {
        if (!is_array($item)) continue;
        $original    = trim((string)($item['original'] ?? ''));
        $correction  = trim((string)($item['correction'] ?? ''));
        $type        = trim((string)($item['type'] ?? ($item['category'] ?? 'Grammar')));
        $explanation = trim((string)($item['explanation'] ?? ''));
        $category    = trim((string)($item['category'] ?? $type));

        if ($original === '' && $correction === '') continue; // skip empty/junk entries

        // Bucket into exactly one of the 3 summary categories.
        $categoryLower = strtolower($category);
        if (str_contains($categoryLower, 'spell')) {
            $spellingCount++;
        } elseif (str_contains($categoryLower, 'punct')) {
            $punctuationCount++;
        } else {
            $grammarCount++;
        }

        $issues[] = [
            'original'    => $original,
            'correction'  => $correction,
            'type'        => $type !== '' ? $type : 'Grammar',
            'explanation' => $explanation,
        ];
    }

    $score = (int)($parsed['score'] ?? (empty($issues) ? 95 : 70));
    $score = max(0, min(100, $score));

    $correctedText = trim((string)($parsed['corrected_text'] ?? ''));
    if ($correctedText === '') {
        $correctedText = $text; // fall back to the original if Gemini omitted it
    }

    return [
        'success'             => true,
        'error'               => null,
        'score'               => $score,
        'total_issues'        => count($issues),
        'grammar_issues'      => $grammarCount,
        'spelling_issues'     => $spellingCount,
        'punctuation_issues'  => $punctuationCount,
        'issues'              => $issues,
        'corrected_text'      => $correctedText,
    ];
}

/**
 * Friendly error message for a checkGrammarStructured() failure.
 * Reuses friendlyGeminiError() for known Gemini error codes; adds a
 * message for the "invalid_json" case that's specific to this helper.
 */
function friendlyGrammarCheckError(?string $error): string
{
    if ($error === 'invalid_json') {
        return "I couldn't evaluate that text. Please try again.";
    }
    return friendlyGeminiError($error);
}
