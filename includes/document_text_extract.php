<?php
/**
 * SpeakWise — Document text extraction (TXT / DOCX / PDF).
 *
 * No Composer packages are used anywhere in this project, so this file
 * intentionally has ZERO external dependencies — only PHP extensions that
 * ship enabled by default in a stock XAMPP install:
 *   - ZipArchive (bundled with PHP's zip extension) → for .docx
 *   - zlib (gzuncompress/gzinflate)                  → for compressed PDF streams
 *
 * PDF extraction here is a best-effort, dependency-free text extractor. It
 * handles the common case (PDFs exported from Word, Google Docs, browsers,
 * etc. — plain text streams, optionally Flate/zlib-compressed). It does
 * NOT do OCR, so scanned/image-only PDFs will correctly return no text —
 * callers should show the user a clear message in that case, never a fake
 * "success" with empty content.
 */

/**
 * Extracts plain text from an uploaded document.
 *
 * @param string $path Absolute path to the file on disk.
 * @param string $ext  Lowercase file extension without the dot: 'txt'|'docx'|'pdf'.
 * @return array{success: bool, text: string, error: string|null}
 *   error is one of: 'unsupported_format' | 'empty' | 'extract_failed' | 'no_text_found' | null
 */
function extractDocumentText(string $path, string $ext): array
{
    switch ($ext) {
        case 'txt':
            return speakwise_extract_txt($path);
        case 'docx':
            return speakwise_extract_docx($path);
        case 'pdf':
            return speakwise_extract_pdf($path);
        default:
            return ['success' => false, 'text' => '', 'error' => 'unsupported_format'];
    }
}

function speakwise_extract_txt(string $path): array
{
    $content = @file_get_contents($path);
    if ($content === false) {
        return ['success' => false, 'text' => '', 'error' => 'extract_failed'];
    }
    // Normalize encoding to UTF-8 if it isn't already.
    if (!mb_check_encoding($content, 'UTF-8')) {
        $converted = @mb_convert_encoding($content, 'UTF-8', 'UTF-8, ISO-8859-1, Windows-1252');
        if ($converted !== false) $content = $converted;
    }
    $content = trim($content);
    if ($content === '') {
        return ['success' => false, 'text' => '', 'error' => 'empty'];
    }
    return ['success' => true, 'text' => $content, 'error' => null];
}

function speakwise_extract_docx(string $path): array
{
    if (!class_exists('ZipArchive')) {
        return ['success' => false, 'text' => '', 'error' => 'extract_failed'];
    }
    $zip = new ZipArchive();
    if ($zip->open($path) !== true) {
        return ['success' => false, 'text' => '', 'error' => 'extract_failed'];
    }
    $xml = $zip->getFromName('word/document.xml');
    $zip->close();

    if ($xml === false) {
        return ['success' => false, 'text' => '', 'error' => 'extract_failed'];
    }

    // Word paragraph/line breaks become newlines BEFORE tags are stripped,
    // so the extracted text keeps its paragraph structure.
    $xml = str_replace(['</w:p>', '<w:br/>', '<w:br />', '<w:tab/>'], ["</w:p>\n", "\n", "\n", "\t"], $xml);
    $text = strip_tags($xml);
    $text = html_entity_decode($text, ENT_QUOTES | ENT_XML1, 'UTF-8');
    $text = preg_replace('/[ \t]+/', ' ', $text);
    $text = preg_replace('/\n{3,}/', "\n\n", $text);
    $text = trim($text);

    if ($text === '') {
        return ['success' => false, 'text' => '', 'error' => 'empty'];
    }
    return ['success' => true, 'text' => $text, 'error' => null];
}

function speakwise_extract_pdf(string $path): array
{
    $data = @file_get_contents($path);
    if ($data === false || $data === '') {
        return ['success' => false, 'text' => '', 'error' => 'extract_failed'];
    }

    // ---- Step 1: pull out every stream, decompressing FlateDecode ones ----
    $streams = [];
    if (preg_match_all('/stream\r?\n(.*?)\r?\nendstream/s', $data, $matches)) {
        foreach ($matches[1] as $raw) {
            $decoded = @gzuncompress($raw);
            if ($decoded === false) {
                $decoded = @gzinflate($raw);
            }
            $streams[] = $decoded !== false ? $decoded : $raw;
        }
    }
    // Some very simple PDFs have no compression at all — fall back to the whole file.
    if (empty($streams)) {
        $streams[] = $data;
    }

    // ---- Step 2: pull text-show operators (Tj / TJ) out of each content stream ----
    $text = '';
    foreach ($streams as $stream) {
        // Only bother with chunks that actually look like content streams.
        if (!preg_match('/\bBT\b/', $stream) && !preg_match('/\bTj\b|\bTJ\b/', $stream)) {
            continue;
        }

        // Simple form: (Some text) Tj
        if (preg_match_all('/\(((?:\\\\.|[^()\\\\])*)\)\s*Tj/s', $stream, $tj)) {
            foreach ($tj[1] as $chunk) {
                $text .= speakwise_pdf_unescape($chunk) . ' ';
            }
        }
        // Array form: [(Some) -250 (text)] TJ
        if (preg_match_all('/\[((?:[^\[\]]|\\\\.)*)\]\s*TJ/s', $stream, $tjArrays)) {
            foreach ($tjArrays[1] as $arrayBody) {
                if (preg_match_all('/\(((?:\\\\.|[^()\\\\])*)\)/s', $arrayBody, $pieces)) {
                    foreach ($pieces[1] as $chunk) {
                        $text .= speakwise_pdf_unescape($chunk);
                    }
                    $text .= ' ';
                }
            }
        }
        // Each text object (BT...ET) roughly corresponds to a line/paragraph.
        $text .= "\n";
    }

    $text = preg_replace('/[ \t]+/', ' ', $text);
    $text = preg_replace('/\n{3,}/', "\n\n", $text);
    $text = trim($text);

    if ($text === '') {
        // Most likely a scanned/image-only PDF (no extractable text layer).
        return ['success' => false, 'text' => '', 'error' => 'no_text_found'];
    }
    return ['success' => true, 'text' => $text, 'error' => null];
}

/** Un-escapes a PDF literal string's backslash sequences (\(, \), \\, \n, \r, \t, octal). */
function speakwise_pdf_unescape(string $s): string
{
    return preg_replace_callback('/\\\\([()\\\\nrtbf]|[0-7]{1,3})/', function ($m) {
        switch ($m[1]) {
            case 'n': return "\n";
            case 'r': return "\r";
            case 't': return "\t";
            case 'b': return "\x08";
            case 'f': return "\x0C";
            case '(': return '(';
            case ')': return ')';
            case '\\': return '\\';
            default:
                return ctype_digit($m[1]) ? chr(octdec($m[1])) : $m[1];
        }
    }, $s);
}
