<?php
/**
 * SpeakWise — Shared Gemini API client.
 * Reused by AI Chat & Speaking, Writing (+ Grammar correction), and Picture Description.
 * The API key never leaves the server — this file is only ever included from PHP.
 */
require_once __DIR__ . '/../config/app.php';

/**
 * Calls the Gemini API with a system instruction and a conversation history.
 *
 * @param string $systemPrompt   The system instruction that sets the AI's behavior.
 * @param array  $turns          Array of ['role' => 'user'|'model', 'text' => string].
 * @param float  $temperature    Sampling temperature (default: balanced for tutoring).
 * @return array ['success' => bool, 'text' => string|null, 'error' => string|null]
 */
function callGemini(string $systemPrompt, array $turns, float $temperature = 0.7, int $maxOutputTokens = 1024): array
{
    if (!GEMINI_API_KEY || GEMINI_API_KEY === 'YOUR_GEMINI_API_KEY_HERE') {
        return ['success' => false, 'text' => null, 'error' => 'not_configured', 'http_code' => null];
    }

    $contents = [];
    foreach ($turns as $turn) {
        $role = $turn['role'] === 'ai' || $turn['role'] === 'model' ? 'model' : 'user';
        $contents[] = [
            'role'  => $role,
            'parts' => [['text' => $turn['text']]],
        ];
    }

    $payload = [
        'system_instruction' => ['parts' => [['text' => $systemPrompt]]],
        'contents'           => $contents,
        'generationConfig'   => [
            'temperature'     => $temperature,
            'maxOutputTokens' => $maxOutputTokens,
        ],
        'safetySettings' => [
            ['category' => 'HARM_CATEGORY_HARASSMENT',        'threshold' => 'BLOCK_MEDIUM_AND_ABOVE'],
            ['category' => 'HARM_CATEGORY_HATE_SPEECH',       'threshold' => 'BLOCK_MEDIUM_AND_ABOVE'],
            ['category' => 'HARM_CATEGORY_SEXUALLY_EXPLICIT', 'threshold' => 'BLOCK_MEDIUM_AND_ABOVE'],
            ['category' => 'HARM_CATEGORY_DANGEROUS_CONTENT', 'threshold' => 'BLOCK_MEDIUM_AND_ABOVE'],
        ],
    ];

    // Key note: "AQ." Auth keys must go in the x-goog-api-key header (works for AIza keys too).
    $json = json_encode($payload, JSON_UNESCAPED_UNICODE);

    // Try the configured model first, then fallbacks. Different models have
    // separate quotas/capacity, so 429 / 503 / 404 on one doesn't doom the rest.
    $models = array_values(array_unique(array_merge([GEMINI_MODEL], GEMINI_FALLBACK_MODELS)));
    $cacheFile = sys_get_temp_dir() . '/speakwise_gemini_skip.json';
    $skip = is_file($cacheFile) ? (json_decode((string)@file_get_contents($cacheFile), true) ?: []) : [];
    $now = time();
    $last = ['success' => false, 'text' => null, 'error' => 'server', 'http_code' => null];

    foreach ($models as $model) {
        if (($skip[$model] ?? 0) > $now) continue; // known-dead / quota-exhausted recently

        $body = $payload;
        // Gemini 3.x "thinks" by default and thinking tokens eat maxOutputTokens.
        if (stripos($model, 'gemini-3') === 0) {
            $body['generationConfig']['thinkingConfig'] = ['thinkingLevel' => 'low'];
        }
        $jsonBody = json_encode($body, JSON_UNESCAPED_UNICODE);
        $url = 'https://generativelanguage.googleapis.com/v1beta/models/' . $model . ':generateContent';

        for ($attempt = 1; $attempt <= 2; $attempt++) {
            $ch = curl_init($url);
            curl_setopt_array($ch, [
                CURLOPT_RETURNTRANSFER => true,
                CURLOPT_POST           => true,
                CURLOPT_HTTPHEADER     => ['Content-Type: application/json', 'x-goog-api-key: ' . GEMINI_API_KEY],
                CURLOPT_POSTFIELDS     => $jsonBody,
                CURLOPT_TIMEOUT        => 25,
                CURLOPT_CONNECTTIMEOUT => 8,
            ]);
            $response = curl_exec($ch);
            $httpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
            $curlErr  = curl_error($ch);
            curl_close($ch);

            if ($curlErr) { $last = ['success'=>false,'text'=>null,'error'=>'network','http_code'=>null]; break; }

            if ($httpCode === 200) {
                $data = json_decode($response, true);
                $text = null;
                foreach (($data['candidates'][0]['content']['parts'] ?? []) as $part) {
                    if (!empty($part['thought'])) continue;
                    if (isset($part['text'])) $text = ($text ?? '') . $part['text'];
                }
                if ($text === null) {
                    $fr = $data['candidates'][0]['finishReason'] ?? 'unknown';
                    return ['success'=>false,'text'=>null,'error'=>'blocked:'.$fr,'http_code'=>200];
                }
                return ['success'=>true,'text'=>trim($text),'error'=>null,'http_code'=>200,'model'=>$model];
            }

            error_log('[SpeakWise Gemini] HTTP ' . $httpCode . ' model=' . $model . ' attempt=' . $attempt . ' body=' . substr((string)$response, 0, 300));

            if ($httpCode === 401 || $httpCode === 403 || ($httpCode === 400 && stripos((string)$response, 'API key') !== false)) {
                return ['success'=>false,'text'=>null,'error'=>'auth','http_code'=>$httpCode]; // same key for all models: stop
            }
            if ($httpCode === 429) {
                $last = ['success'=>false,'text'=>null,'error'=>'rate_limit','http_code'=>429];
                // Daily free-tier quota: don't hit this model again for a while.
                $wait = 120;
                if (preg_match('/retry in (?:(\d+)h)?(?:(\d+)m)?([\d.]+)s/i', (string)$response, $m)) {
                    $wait = (int)($m[1] ?: 0) * 3600 + (int)($m[2] ?: 0) * 60 + (int)ceil((float)$m[3]);
                }
                $skip[$model] = $now + max(60, min($wait, 3600)); // re-check at least hourly
                break; // go to next model
            }
            if ($httpCode === 404) {
                $last = ['success'=>false,'text'=>null,'error'=>'invalid','http_code'=>404];
                $skip[$model] = $now + 86400; // retired/unknown model
                break;
            }
            if ($httpCode >= 500) {
                $last = ['success'=>false,'text'=>null,'error'=>'server','http_code'=>$httpCode];
                if ($attempt === 1) { usleep(800000); continue; } // brief retry on "high demand"
                $skip[$model] = $now + 60;
                break;
            }
            $last = ['success'=>false,'text'=>null,'error'=>'invalid','http_code'=>$httpCode];
            break;
        }
    }

    @file_put_contents($cacheFile, json_encode($skip));
    return $last;
}

/**
 * Turns a Gemini error code into a friendly, non-technical message for the user.
 * Never surfaces raw API errors, keys, or backend details.
 */
function friendlyGeminiError(?string $error): string
{
    switch (true) {
        case $error === 'not_configured':
            return "The AI service is not configured yet. Please contact support.";
        case $error === 'network':
            return "I'm having trouble connecting right now. Please check your connection and try again.";
        case $error === 'rate_limit':
            return "I'm getting a lot of requests right now. Please wait a moment and try again.";
        case $error === 'auth':
            return "The AI service can't authenticate right now. Please check that a valid Gemini API key is configured.";
        case $error === 'server':
            return "The AI service is temporarily unavailable. Please try again in a moment.";
        case str_starts_with((string)$error, 'blocked'):
            return "I couldn't generate a response for that. Could you try rephrasing?";
        default:
            return 'Something went wrong. Please try again.';
    }
}
