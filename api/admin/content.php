<?php
require_once __DIR__ . '/../../includes/admin_auth.php';
requireAdmin();

header('Content-Type: application/json; charset=utf-8');
$pdo = getDbConnection();

// ---- Whitelisted resource configs. Only these tables/columns are ever touched. ----
$RESOURCES = [
    'vocabulary' => [
        'table' => 'vocabulary', 'label' => 'Vocabulary', 'order_by' => 'english_word',
        'fields' => [
            'category_id'         => ['label' => 'Category', 'type' => 'select', 'required' => true, 'source' => ['vocabulary_categories', 'id', 'name']],
            'english_word'        => ['label' => 'English Word', 'type' => 'text', 'required' => true],
            'tamil_word'          => ['label' => 'Tamil Word', 'type' => 'text', 'required' => true],
            'pronunciation'       => ['label' => 'Pronunciation', 'type' => 'text', 'required' => false],
            'example_sentence_en' => ['label' => 'Example (English)', 'type' => 'textarea', 'required' => false],
            'example_sentence_ta' => ['label' => 'Example (Tamil)', 'type' => 'textarea', 'required' => false],
        ],
    ],
    'idioms' => [
        'table' => 'idioms', 'label' => 'Idioms', 'order_by' => 'idiom_text',
        'fields' => [
            'idiom_text'    => ['label' => 'Idiom', 'type' => 'text', 'required' => true],
            'tamil_meaning' => ['label' => 'Tamil Meaning', 'type' => 'text', 'required' => true],
            'explanation'   => ['label' => 'Explanation', 'type' => 'textarea', 'required' => true],
            'examples'      => ['label' => 'Examples (JSON array of {en, ta})', 'type' => 'json', 'required' => true],
            'uses'          => ['label' => 'Uses', 'type' => 'textarea', 'required' => false],
        ],
    ],
    'phrases' => [
        'table' => 'phrases', 'label' => 'Phrases', 'order_by' => 'phrase_text',
        'fields' => [
            'phrase_text'   => ['label' => 'Phrase', 'type' => 'text', 'required' => true],
            'tamil_meaning' => ['label' => 'Tamil Meaning', 'type' => 'text', 'required' => true],
            'explanation'   => ['label' => 'Explanation', 'type' => 'textarea', 'required' => true],
            'examples'      => ['label' => 'Examples (JSON array of {en, ta})', 'type' => 'json', 'required' => true],
            'uses'          => ['label' => 'Uses', 'type' => 'textarea', 'required' => false],
        ],
    ],
    'phrasal_verbs' => [
        'table' => 'phrasal_verbs', 'label' => 'Phrasal Verbs', 'order_by' => 'phrasal_verb_text',
        'fields' => [
            'phrasal_verb_text' => ['label' => 'Phrasal Verb', 'type' => 'text', 'required' => true],
            'tamil_meaning'     => ['label' => 'Tamil Meaning', 'type' => 'text', 'required' => true],
            'explanation'       => ['label' => 'Explanation', 'type' => 'textarea', 'required' => true],
            'examples'          => ['label' => 'Examples (JSON array of {en, ta})', 'type' => 'json', 'required' => true],
            'uses'              => ['label' => 'Uses', 'type' => 'textarea', 'required' => false],
        ],
    ],
    'homophones' => [
        'table' => 'homophones', 'label' => 'Homophones', 'order_by' => 'word_one',
        'fields' => [
            'word_one'               => ['label' => 'Word One', 'type' => 'text', 'required' => true],
            'word_one_tamil_meaning' => ['label' => 'Word One — Tamil Meaning', 'type' => 'text', 'required' => true],
            'word_one_example'       => ['label' => 'Word One — Example', 'type' => 'textarea', 'required' => true],
            'word_two'               => ['label' => 'Word Two', 'type' => 'text', 'required' => true],
            'word_two_tamil_meaning' => ['label' => 'Word Two — Tamil Meaning', 'type' => 'text', 'required' => true],
            'word_two_example'       => ['label' => 'Word Two — Example', 'type' => 'textarea', 'required' => true],
        ],
    ],
    'achievements' => [
        'table' => 'achievements', 'label' => 'Achievements', 'order_by' => 'id',
        'fields' => [
            'slug'        => ['label' => 'Slug (unique)', 'type' => 'text', 'required' => true],
            'title'       => ['label' => 'Title', 'type' => 'text', 'required' => true],
            'description' => ['label' => 'Description', 'type' => 'textarea', 'required' => true],
            'icon'        => ['label' => 'Icon name', 'type' => 'text', 'required' => false],
        ],
    ],
    'daily_conversations' => [
        'table' => 'daily_conversations', 'label' => 'Daily Conversations', 'order_by' => 'scenario, display_order',
        'fields' => [
            'scenario'         => ['label' => 'Scenario (e.g. Restaurant)', 'type' => 'text', 'required' => true],
            'tamil_sentence'   => ['label' => 'Tamil Sentence', 'type' => 'textarea', 'required' => true],
            'english_sentence' => ['label' => 'English Sentence', 'type' => 'textarea', 'required' => true],
            'display_order'    => ['label' => 'Display Order', 'type' => 'text', 'required' => false],
        ],
    ],
];

$type = $_GET['type'] ?? null;
$method = $_SERVER['REQUEST_METHOD'];

if ($method === 'POST') {
    $input = json_decode(file_get_contents('php://input'), true) ?? [];
    $type = $input['type'] ?? $type;
}

if (!$type || !isset($RESOURCES[$type])) {
    jsonResponse(['success' => false, 'message' => 'Unknown or missing resource type.'], 400);
}
$resource = $RESOURCES[$type];
$table = $resource['table'];
$fields = $resource['fields'];

if ($method === 'GET') {
    $stmt = $pdo->query("SELECT * FROM {$table} ORDER BY {$resource['order_by']}");
    $rows = $stmt->fetchAll();

    // Resolve select-field options (e.g. vocabulary categories)
    $fieldConfig = [];
    foreach ($fields as $col => $def) {
        $entry = ['label' => $def['label'], 'type' => $def['type'], 'required' => $def['required']];
        if ($def['type'] === 'select') {
            [$srcTable, $valCol, $labelCol] = $def['source'];
            $opts = $pdo->query("SELECT {$valCol} AS value, {$labelCol} AS label FROM {$srcTable} ORDER BY {$labelCol}")->fetchAll();
            $entry['options'] = $opts;
        }
        $fieldConfig[$col] = $entry;
    }

    jsonResponse(['success' => true, 'label' => $resource['label'], 'fields' => $fieldConfig, 'rows' => $rows]);
}

if ($method === 'POST') {
    $action = $input['action'] ?? 'create';

    if ($action === 'delete') {
        $id = (int)($input['id'] ?? 0);
        if (!$id) jsonResponse(['success' => false, 'message' => 'Missing id.'], 400);
        $pdo->prepare("DELETE FROM {$table} WHERE id = ?")->execute([$id]);
        jsonResponse(['success' => true]);
    }

    // ---- create / update ----
    $values = $input['values'] ?? [];
    $columns = [];
    $params = [];

    foreach ($fields as $col => $def) {
        $val = $values[$col] ?? null;
        if ($def['required'] && ($val === null || $val === '')) {
            jsonResponse(['success' => false, 'message' => "{$def['label']} is required."]);
        }
        if ($def['type'] === 'json' && $val !== null && $val !== '') {
            $decoded = json_decode($val, true);
            if ($decoded === null) {
                jsonResponse(['success' => false, 'message' => "{$def['label']} must be valid JSON."]);
            }
            $val = json_encode($decoded, JSON_UNESCAPED_UNICODE);
        }
        $columns[] = $col;
        $params[$col] = ($val === '' ? null : $val);
    }

    if ($action === 'update') {
        $id = (int)($input['id'] ?? 0);
        if (!$id) jsonResponse(['success' => false, 'message' => 'Missing id.'], 400);
        $setSql = implode(', ', array_map(fn($c) => "{$c} = :{$c}", $columns));
        $params['id'] = $id;
        $pdo->prepare("UPDATE {$table} SET {$setSql} WHERE id = :id")->execute($params);
        jsonResponse(['success' => true]);
    }

    // create
    $colSql = implode(', ', $columns);
    $placeholderSql = implode(', ', array_map(fn($c) => ":{$c}", $columns));
    try {
        $pdo->prepare("INSERT INTO {$table} ({$colSql}) VALUES ({$placeholderSql})")->execute($params);
    } catch (PDOException $e) {
        jsonResponse(['success' => false, 'message' => 'Could not save — check for duplicate or invalid values.']);
    }
    jsonResponse(['success' => true, 'id' => (int)$pdo->lastInsertId()]);
}

jsonResponse(['success' => false, 'message' => 'Invalid request method.'], 405);
