<?php
/**
 * SpeakWise — Document Grammar Checker API.
 * Upload a PDF/DOCX/TXT → extract its text → run the SAME shared
 * structured grammar check (includes/grammar_helper.php →
 * includes/gemini_client.php → GEMINI_API_KEY from config/app.php) used by
 * Writing and Picture Description. No separate Gemini configuration.
 */
require_once __DIR__ . '/../config/app.php';
require_once __DIR__ . '/../includes/grammar_helper.php';
require_once __DIR__ . '/../includes/document_text_extract.php';

header('Content-Type: application/json; charset=utf-8');
requireLogin();

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    jsonResponse(['success' => false, 'message' => 'Invalid request method.'], 405);
}

const DOC_MAX_BYTES = 5 * 1024 * 1024; // 5 MB
const DOC_MAX_CHARS_TO_AI = 12000;     // keep the Gemini request/response reasonably sized

if (empty($_FILES['document']) || $_FILES['document']['error'] === UPLOAD_ERR_NO_FILE) {
    jsonResponse(['success' => false, 'message' => 'Please choose a file to upload.']);
}

$file = $_FILES['document'];

if ($file['error'] !== UPLOAD_ERR_OK) {
    $message = $file['error'] === UPLOAD_ERR_INI_SIZE || $file['error'] === UPLOAD_ERR_FORM_SIZE
        ? 'That file is too large.'
        : 'The upload failed. Please try again.';
    jsonResponse(['success' => false, 'message' => $message]);
}

if ($file['size'] <= 0) {
    jsonResponse(['success' => false, 'message' => 'That file is empty.']);
}

if ($file['size'] > DOC_MAX_BYTES) {
    jsonResponse(['success' => false, 'message' => 'Please upload a file smaller than 5 MB.']);
}

$originalName = $file['name'] ?? 'document';
$ext = strtolower(pathinfo($originalName, PATHINFO_EXTENSION));

$allowedExtMimes = [
    'txt'  => ['text/plain'],
    'docx' => [
        'application/vnd.openxmlformats-officedocument.wordprocessingml.document',
        'application/zip', // some servers' fileinfo DB reports docx as a generic zip
    ],
    'pdf'  => ['application/pdf'],
];

if (!isset($allowedExtMimes[$ext])) {
    jsonResponse(['success' => false, 'message' => 'Unsupported file type. Please upload a PDF, DOCX, or TXT file.']);
}

$finfo = finfo_open(FILEINFO_MIME_TYPE);
$detectedMime = finfo_file($finfo, $file['tmp_name']);
finfo_close($finfo);

if (!in_array($detectedMime, $allowedExtMimes[$ext], true)) {
    jsonResponse(['success' => false, 'message' => 'This file does not look like a valid ' . strtoupper($ext) . ' file.']);
}

// ---- Store the upload under a safe, random filename — never the user-supplied name ----
$tmpDir = __DIR__ . '/../uploads/tmp_documents/';
if (!is_dir($tmpDir)) {
    @mkdir($tmpDir, 0755, true);
}
$safeFilename = 'doc_' . bin2hex(random_bytes(8)) . '.' . $ext;
$safePath = $tmpDir . $safeFilename;

if (!move_uploaded_file($file['tmp_name'], $safePath)) {
    jsonResponse(['success' => false, 'message' => 'Could not process the upload. Please try again.']);
}

// ---- Extract text, then ALWAYS delete the temp file, success or failure ----
$extraction = extractDocumentText($safePath, $ext);
@unlink($safePath);

if (!$extraction['success']) {
    $errorMessages = [
        'unsupported_format' => 'Unsupported file type. Please upload a PDF, DOCX, or TXT file.',
        'empty'              => 'This document appears to be empty.',
        'extract_failed'     => 'Could not read this file. Please make sure it is not corrupted or password-protected.',
        'no_text_found'      => 'No readable text could be found in this PDF. If it is a scanned or image-only PDF, please upload a text-based document instead.',
    ];
    jsonResponse([
        'success' => false,
        'message' => $errorMessages[$extraction['error']] ?? 'Could not extract text from this file.',
    ]);
}

$text = $extraction['text'];
$truncated = false;
if (mb_strlen($text) > DOC_MAX_CHARS_TO_AI) {
    $text = mb_substr($text, 0, DOC_MAX_CHARS_TO_AI);
    $truncated = true;
}

$result = checkGrammarStructured($text, 'an uploaded document', null, 3072);

if (!$result['success']) {
    jsonResponse(['success' => false, 'message' => friendlyGrammarCheckError($result['error'])], 502);
}

jsonResponse([
    'success'   => true,
    'truncated' => $truncated,
    'result'    => [
        'score'               => $result['score'],
        'total_issues'        => $result['total_issues'],
        'grammar_issues'      => $result['grammar_issues'],
        'spelling_issues'     => $result['spelling_issues'],
        'punctuation_issues'  => $result['punctuation_issues'],
        'issues'              => $result['issues'],
        'corrected_text'      => $result['corrected_text'],
        'original_text'       => $text,
    ],
]);
