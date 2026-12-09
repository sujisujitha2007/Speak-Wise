<?php
require_once __DIR__ . '/../config/app.php';
require_once __DIR__ . '/../config/database.php';

header('Content-Type: application/json; charset=utf-8');
$user = requireLogin();
$pdo = getDbConnection();

$method = $_SERVER['REQUEST_METHOD'];

if ($method === 'GET') {
    $stmt = $pdo->prepare('SELECT name, email, profile_image, english_level, created_at FROM users WHERE id = ?');
    $stmt->execute([$user['id']]);
    jsonResponse(['success' => true, 'profile' => $stmt->fetch()]);
}

if ($method === 'POST' && ($_POST['action'] ?? '') === 'delete_avatar') {
    $stmt = $pdo->prepare('SELECT profile_image FROM users WHERE id = ?');
    $stmt->execute([$user['id']]);
    $oldImage = $stmt->fetchColumn();

    if ($oldImage && str_starts_with($oldImage, 'uploads/profile/')) {
        $oldPath = __DIR__ . '/../' . $oldImage;
        if (is_file($oldPath)) @unlink($oldPath);
    }

    $pdo->prepare('UPDATE users SET profile_image = NULL WHERE id = ?')->execute([$user['id']]);
    jsonResponse(['success' => true, 'profile_image' => null]);
}

if ($method === 'POST') {
    // Supports multipart/form-data (name + optional image file)
    $name = trim($_POST['name'] ?? '');

    if ($name === '' || mb_strlen($name) < 2) {
        jsonResponse(['success' => false, 'message' => 'Please enter a valid name.']);
    }

    $updates = ['name' => $name];

    if (!empty($_FILES['profile_image']['tmp_name'])) {
        $file = $_FILES['profile_image'];

        if ($file['error'] !== UPLOAD_ERR_OK) {
            jsonResponse(['success' => false, 'message' => 'Image upload failed. Please try again.']);
        }
        if ($file['size'] > 2 * 1024 * 1024) {
            jsonResponse(['success' => false, 'message' => 'Image must be smaller than 2MB.']);
        }

        $finfo = finfo_open(FILEINFO_MIME_TYPE);
        $mime = finfo_file($finfo, $file['tmp_name']);
        finfo_close($finfo);

        $allowed = ['image/jpeg' => 'jpg', 'image/png' => 'png', 'image/webp' => 'webp'];
        if (!isset($allowed[$mime])) {
            jsonResponse(['success' => false, 'message' => 'Please upload a JPG, PNG, or WEBP image.']);
        }

        $ext = $allowed[$mime];
        $filename = 'user_' . $user['id'] . '_' . bin2hex(random_bytes(6)) . '.' . $ext;
        $destDir = __DIR__ . '/../uploads/profile/';
        $destPath = $destDir . $filename;

        if (!is_dir($destDir) || !is_writable($destDir)) {
            jsonResponse(['success' => false, 'message' => 'Server storage is not writable. Please contact support.'], 500);
        }
        if (!move_uploaded_file($file['tmp_name'], $destPath)) {
            jsonResponse(['success' => false, 'message' => 'Could not save the image. Please try again.']);
        }

        // Remove the old profile image file, if any
        $stmt = $pdo->prepare('SELECT profile_image FROM users WHERE id = ?');
        $stmt->execute([$user['id']]);
        $oldImage = $stmt->fetchColumn();
        if ($oldImage && str_starts_with($oldImage, 'uploads/profile/')) {
            $oldPath = __DIR__ . '/../' . $oldImage;
            if (is_file($oldPath)) @unlink($oldPath);
        }

        $updates['profile_image'] = 'uploads/profile/' . $filename;
    }

    $setClauses = [];
    $params = [];
    foreach ($updates as $col => $val) {
        $setClauses[] = "$col = ?";
        $params[] = $val;
    }
    $params[] = $user['id'];

    $pdo->prepare('UPDATE users SET ' . implode(', ', $setClauses) . ' WHERE id = ?')->execute($params);

    $_SESSION['user_name'] = $name;

    jsonResponse(['success' => true, 'profile_image' => $updates['profile_image'] ?? null]);
}

jsonResponse(['success' => false, 'message' => 'Invalid request method.'], 405);
