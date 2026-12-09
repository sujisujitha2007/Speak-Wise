<?php
require_once __DIR__ . '/../config/app.php';
require_once __DIR__ . '/../config/database.php';

header('Content-Type: application/json; charset=utf-8');
$user = requireLogin();
$pdo = getDbConnection();

$categorySlug = $_GET['category'] ?? null;

if (!$categorySlug) {
    $stmt = $pdo->query(
        'SELECT vc.id, vc.slug, vc.name, vc.tamil_name, vc.icon, vc.display_order,
                COUNT(v.id) AS word_count
         FROM vocabulary_categories vc
         LEFT JOIN vocabulary v ON v.category_id = vc.id
         GROUP BY vc.id ORDER BY vc.display_order'
    );
    jsonResponse(['success' => true, 'categories' => $stmt->fetchAll()]);
}

$stmt = $pdo->prepare('SELECT id, slug, name, tamil_name FROM vocabulary_categories WHERE slug = ?');
$stmt->execute([$categorySlug]);
$category = $stmt->fetch();
if (!$category) jsonResponse(['success' => false, 'message' => 'Category not found.'], 404);

$stmt = $pdo->prepare(
    'SELECT id, english_word, tamil_word, pronunciation, example_sentence_en, example_sentence_ta, image_path
     FROM vocabulary WHERE category_id = ? ORDER BY english_word'
);
$stmt->execute([$category['id']]);
$words = $stmt->fetchAll();

// Attach favorite status
$favStmt = $pdo->prepare('SELECT item_id FROM favorites WHERE user_id = ? AND item_type = "vocabulary"');
$favStmt->execute([$user['id']]);
$favIds = array_column($favStmt->fetchAll(), 'item_id');
foreach ($words as &$w) {
    $w['is_favorite'] = in_array((int)$w['id'], $favIds, true);
}

jsonResponse(['success' => true, 'category' => $category, 'words' => $words]);
