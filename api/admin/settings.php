<?php
/**
 * SpeakWise — Admin Settings API.
 * Currently just exposes a "Test Gemini Connection" diagnostic for admins.
 * Reuses the SAME includes/gemini_client.php used by AI Chat/Speaking,
 * Writing's grammar correction, and Picture Description — no second,
 * separate Gemini implementation is created here.
 */
require_once __DIR__ . '/../../includes/admin_auth.php';
require_once __DIR__ . '/../../includes/gemini_client.php';

requireAdmin(); // API mode: 401 if not logged in, 403 if not an admin. Never falls through otherwise.

header('Content-Type: application/json; charset=utf-8');

$action = $_GET['action'] ?? $_POST['action'] ?? '';

if ($action !== 'test_gemini') {
    jsonResponse(['success' => false, 'message' => 'Unknown or missing action.'], 400);
}

// A minimal, cheap call: short system prompt, one short user turn, tiny
// output. This exercises the exact same request path (URL, headers,
// x-goog-api-key auth) that AI Chat/Speaking, Writing, and Picture
// Description use — so a pass/fail here reflects the real feature.
$result = callGemini(
    'You are a connectivity test. Reply with exactly one word: OK.',
    [['role' => 'user', 'text' => 'Ping']],
    0.0
);

// Safe, non-secret diagnostic detail for admins. Never includes the API key
// itself, only which key FORMAT is configured (useful for telling AIza vs
// AQ. keys apart when debugging) and the raw HTTP status code from Google.
$keyConfigured = defined('GEMINI_API_KEY') && GEMINI_API_KEY && GEMINI_API_KEY !== 'YOUR_GEMINI_API_KEY_HERE';
$keyFormat = 'none';
if ($keyConfigured) {
    if (str_starts_with(GEMINI_API_KEY, 'AQ.')) {
        $keyFormat = 'Auth key (AQ.)';
    } elseif (str_starts_with(GEMINI_API_KEY, 'AIza')) {
        $keyFormat = 'Standard key (AIza...)';
    } else {
        $keyFormat = 'Unrecognized format';
    }
}

$diagnostics = [
    'model'          => defined('GEMINI_MODEL') ? GEMINI_MODEL : null,
    'key_configured' => $keyConfigured,
    'key_format'     => $keyFormat,
    'http_code'      => $result['http_code'] ?? null,
];

if ($result['success']) {
    jsonResponse([
        'success'     => true,
        'message'     => 'Gemini connection successful.',
        'diagnostics' => $diagnostics,
    ]);
}

if (str_starts_with((string)($result['error'] ?? ''), 'blocked')) {
    // HTTP 200 + valid auth, just a filtered test response — the connection itself is fine.
    jsonResponse([
        'success'     => true,
        'message'     => 'Gemini connection successful (test reply was filtered by safety settings, but auth and connectivity are working).',
        'diagnostics' => $diagnostics,
    ]);
}

// Map the internal error code to a short, safe technical hint for admins —
// more detail than the end-user-facing friendlyGeminiError(), but still
// never anything that reveals the key itself.
$hints = [
    'not_configured' => 'No Gemini API key is set. Create config/local.php from config/local.example.php and paste your key into $GEMINI_API_KEY (or it is still the placeholder value).',
    'network'        => 'Could not reach the Gemini API from this server (DNS/network/firewall issue, or request timed out).',
    'rate_limit'     => 'Gemini responded with 429 Too Many Requests — the key is valid but is being rate-limited.',
    'auth'           => 'Gemini rejected the request as unauthenticated/forbidden. The key may be invalid, revoked, or restricted.',
    'server'         => 'Gemini returned a 5xx server error — this is likely a temporary issue on Google\'s side.',
    'invalid_model'  => "Gemini returned 404 Not Found for model \"" . GEMINI_MODEL . "\" — this model name doesn't exist or was retired. Set \$GEMINI_MODEL in config/local.php to a currently supported model (e.g. gemini-3.8-flash).",
    'invalid'        => 'Gemini returned an unexpected non-200 response.',
];
$errorCode = $result['error'] ?? 'invalid';
// A 404 with an otherwise-valid key almost always means the model name in
// the URL doesn't exist (rather than a generic "invalid" response), so
// surface that distinctly instead of the generic hint.
if ($errorCode === 'invalid' && (int)($result['http_code'] ?? 0) === 404) {
    $errorCode = 'invalid_model';
}
$hint = $hints[$errorCode] ?? (str_starts_with((string)$errorCode, 'blocked')
    ? 'The test prompt was blocked by Gemini\'s safety filters, but the connection itself worked.'
    : 'Unrecognized error.');

$diagnostics['error_code'] = $errorCode;

jsonResponse([
    'success'     => false,
    'message'     => 'Gemini connection failed.',
    'hint'        => $hint,
    'diagnostics' => $diagnostics,
], 502);
