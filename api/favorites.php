<?php
require_once __DIR__ . '/../config/app.php';
require_once __DIR__ . '/../config/database.php';

header('Content-Type: application/json; charset=utf-8');
$user = requireLogin();
$pdo = getDbConnection();

$allowedTypes = ['grammar', 'vocabulary', 'idiom', 'phrase', 'phrasal_verb', 'homophone'];
$method = $_SERVER['REQUEST_METHOD'];

if ($method === 'GET' && isset($_GET['details'])) {
    // ---- Full item content for each favorite, grouped by type — used by the Favorites page ----
    $stmt = $pdo->prepare('SELECT item_type, item_id, created_at FROM favorites WHERE user_id = ? ORDER BY created_at DESC');
    $stmt->execute([$user['id']]);
    $favs = $stmt->fetchAll();

    $byType = [];
    foreach ($favs as $f) {
        $byType[$f['item_type']][] = (int)$f['item_id'];
    }

    $result = [];

    if (!empty($byType['vocabulary'])) {
        $ids = $byType['vocabulary'];
        $ph = implode(',', array_fill(0, count($ids), '?'));
        $stmt = $pdo->prepare("SELECT id, english_word, tamil_word, example_sentence_en FROM vocabulary WHERE id IN ($ph)");
        $stmt->execute($ids);
        foreach ($stmt->fetchAll() as $row) {
            $result[] = ['item_type' => 'vocabulary', 'item_id' => (int)$row['id'], 'title' => $row['english_word'], 'subtitle' => $row['tamil_word'], 'detail' => $row['example_sentence_en']];
        }
    }
    if (!empty($byType['idiom'])) {
        $ids = $byType['idiom'];
        $ph = implode(',', array_fill(0, count($ids), '?'));
        $stmt = $pdo->prepare("SELECT id, idiom_text, tamil_meaning, explanation FROM idioms WHERE id IN ($ph)");
        $stmt->execute($ids);
        foreach ($stmt->fetchAll() as $row) {
            $result[] = ['item_type' => 'idiom', 'item_id' => (int)$row['id'], 'title' => $row['idiom_text'], 'subtitle' => $row['tamil_meaning'], 'detail' => $row['explanation']];
        }
    }
    if (!empty($byType['phrase'])) {
        $ids = $byType['phrase'];
        $ph = implode(',', array_fill(0, count($ids), '?'));
        $stmt = $pdo->prepare("SELECT id, phrase_text, tamil_meaning, explanation FROM phrases WHERE id IN ($ph)");
        $stmt->execute($ids);
        foreach ($stmt->fetchAll() as $row) {
            $result[] = ['item_type' => 'phrase', 'item_id' => (int)$row['id'], 'title' => $row['phrase_text'], 'subtitle' => $row['tamil_meaning'], 'detail' => $row['explanation']];
        }
    }
    if (!empty($byType['phrasal_verb'])) {
        $ids = $byType['phrasal_verb'];
        $ph = implode(',', array_fill(0, count($ids), '?'));
        $stmt = $pdo->prepare("SELECT id, phrasal_verb_text, tamil_meaning, explanation FROM phrasal_verbs WHERE id IN ($ph)");
        $stmt->execute($ids);
        foreach ($stmt->fetchAll() as $row) {
            $result[] = ['item_type' => 'phrasal_verb', 'item_id' => (int)$row['id'], 'title' => $row['phrasal_verb_text'], 'subtitle' => $row['tamil_meaning'], 'detail' => $row['explanation']];
        }
    }
    if (!empty($byType['homophone'])) {
        $ids = $byType['homophone'];
        $ph = implode(',', array_fill(0, count($ids), '?'));
        $stmt = $pdo->prepare("SELECT id, word_one, word_two, word_one_tamil_meaning FROM homophones WHERE id IN ($ph)");
        $stmt->execute($ids);
        foreach ($stmt->fetchAll() as $row) {
            $result[] = ['item_type' => 'homophone', 'item_id' => (int)$row['id'], 'title' => $row['word_one'] . ' / ' . $row['word_two'], 'subtitle' => $row['word_one_tamil_meaning'], 'detail' => ''];
        }
    }
    if (!empty($byType['grammar'])) {
        $ids = $byType['grammar'];
        $ph = implode(',', array_fill(0, count($ids), '?'));
        $stmt = $pdo->prepare("SELECT id, title, tamil_title FROM grammar_lessons WHERE id IN ($ph)");
        $stmt->execute($ids);
        foreach ($stmt->fetchAll() as $row) {
            $result[] = ['item_type' => 'grammar', 'item_id' => (int)$row['id'], 'title' => $row['title'], 'subtitle' => $row['tamil_title'], 'detail' => ''];
        }
    }

    jsonResponse(['success' => true, 'favorites' => $result]);
}

if ($method === 'GET') {
    $type = $_GET['type'] ?? null;
    if ($type && !in_array($type, $allowedTypes, true)) {
        jsonResponse(['success' => false, 'message' => 'Invalid item type.'], 400);
    }
    if ($type) {
        $stmt = $pdo->prepare('SELECT item_type, item_id FROM favorites WHERE user_id = ? AND item_type = ?');
        $stmt->execute([$user['id'], $type]);
    } else {
        $stmt = $pdo->prepare('SELECT item_type, item_id FROM favorites WHERE user_id = ?');
        $stmt->execute([$user['id']]);
    }
    jsonResponse(['success' => true, 'favorites' => $stmt->fetchAll()]);
}

if ($method === 'POST') {
    $input = json_decode(file_get_contents('php://input'), true) ?? [];
    $itemType = $input['item_type'] ?? '';
    $itemId   = (int)($input['item_id'] ?? 0);

    if (!in_array($itemType, $allowedTypes, true) || !$itemId) {
        jsonResponse(['success' => false, 'message' => 'Invalid favorite request.'], 400);
    }

    $stmt = $pdo->prepare('SELECT id FROM favorites WHERE user_id = ? AND item_type = ? AND item_id = ?');
    $stmt->execute([$user['id'], $itemType, $itemId]);
    $existing = $stmt->fetch();

    if ($existing) {
        $pdo->prepare('DELETE FROM favorites WHERE id = ?')->execute([$existing['id']]);
        $favorited = false;
    } else {
        $pdo->prepare('INSERT INTO favorites (user_id, item_type, item_id) VALUES (?, ?, ?)')
            ->execute([$user['id'], $itemType, $itemId]);
        $favorited = true;
    }

    // Keep the "words learned" progress stat in sync with saved vocabulary favorites
    if ($itemType === 'vocabulary') {
        $stmt = $pdo->prepare('SELECT COUNT(*) FROM favorites WHERE user_id = ? AND item_type = "vocabulary"');
        $stmt->execute([$user['id']]);
        $count = (int)$stmt->fetchColumn();
        $pdo->prepare('UPDATE progress SET vocabulary_words_learned = ? WHERE user_id = ?')->execute([$count, $user['id']]);
    }

    jsonResponse(['success' => true, 'favorited' => $favorited]);
}

jsonResponse(['success' => false, 'message' => 'Invalid request method.'], 405);
