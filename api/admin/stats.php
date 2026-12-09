<?php
require_once __DIR__ . '/../../includes/admin_auth.php';
requireAdmin();

header('Content-Type: application/json; charset=utf-8');
$pdo = getDbConnection();

$stats = [
    'total_users'           => (int)$pdo->query('SELECT COUNT(*) FROM users')->fetchColumn(),
    'active_users'          => (int)$pdo->query('SELECT COUNT(*) FROM users WHERE is_active = 1')->fetchColumn(),
    'placement_completed'   => (int)$pdo->query('SELECT COUNT(*) FROM users WHERE placement_done = 1')->fetchColumn(),
    'certificates_issued'   => (int)$pdo->query('SELECT COUNT(*) FROM certificates')->fetchColumn(),
    'grammar_quiz_attempts' => (int)$pdo->query('SELECT COUNT(*) FROM grammar_quiz_attempts')->fetchColumn(),
    'quiz_attempts'         => (int)$pdo->query('SELECT COUNT(*) FROM quiz_attempts')->fetchColumn(),
    'ai_chat_messages'      => (int)$pdo->query('SELECT COUNT(*) FROM chat_history')->fetchColumn(),
    'writing_submissions'   => (int)$pdo->query('SELECT COUNT(*) FROM writing_submissions')->fetchColumn(),
    'picture_submissions'   => (int)$pdo->query('SELECT COUNT(*) FROM picture_submissions')->fetchColumn(),
    'new_users_last_7_days' => (int)$pdo->query('SELECT COUNT(*) FROM users WHERE created_at >= NOW() - INTERVAL 7 DAY')->fetchColumn(),
];

jsonResponse(['success' => true, 'stats' => $stats]);
