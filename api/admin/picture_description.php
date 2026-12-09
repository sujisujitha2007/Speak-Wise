<?php
require_once __DIR__ . '/../../includes/admin_auth.php';
requireAdmin();

header('Content-Type: application/json; charset=utf-8');
$pdo = getDbConnection();

$method = $_SERVER['REQUEST_METHOD'];

if ($method === 'GET') {
    $stmt = $pdo->query('SELECT id, image_path, title, instruction_text, reference_description, status, display_order, created_at FROM picture_descriptions ORDER BY display_order');
    jsonResponse(['success' => true, 'pictures' => $stmt->fetchAll()]);
}

if ($method === 'POST') {
    // Supports multipart/form-data (metadata + optional image file)
    $action = $_POST['action'] ?? 'save';

    if ($action === 'delete') {
        $id = (int)($_POST['id'] ?? 0);
        $stmt = $pdo->prepare('SELECT image_path FROM picture_descriptions WHERE id = ?');
        $stmt->execute([$id]);
        $path = $stmt->fetchColumn();
        $pdo->prepare('DELETE FROM picture_descriptions WHERE id = ?')->execute([$id]);
        if ($path && str_starts_with($path, 'assets/images/picture-description/')) {
            $full = __DIR__ . '/../../' . $path;
            if (is_file($full)) @unlink($full);
        }
        jsonResponse(['success' => true]);
    }

    $id = (int)($_POST['id'] ?? 0);
    $title = trim($_POST['title'] ?? '');
    $instruction = trim($_POST['instruction_text'] ?? 'Look at the picture and describe what you see in English.');
    $reference = trim($_POST['reference_description'] ?? '');
    $order = (int)($_POST['display_order'] ?? 0);
    $status = ($_POST['status'] ?? 'active') === 'inactive' ? 'inactive' : 'active';

    if (!$reference) jsonResponse(['success' => false, 'message' => 'Reference description is required (used internally to evaluate answers).']);

    $imagePath = null;
    if (!empty($_FILES['image']['tmp_name'])) {
        $file = $_FILES['image'];
        if ($file['error'] !== UPLOAD_ERR_OK) {
            $uploadErrors = [
                UPLOAD_ERR_INI_SIZE   => 'The image is larger than this server allows.',
                UPLOAD_ERR_FORM_SIZE  => 'The image is larger than allowed by the form.',
                UPLOAD_ERR_PARTIAL    => 'The image was only partially uploaded. Please try again.',
                UPLOAD_ERR_NO_TMP_DIR => 'Server is missing a temporary folder for uploads.',
                UPLOAD_ERR_CANT_WRITE => 'Server failed to write the uploaded file to disk.',
            ];
            jsonResponse(['success' => false, 'message' => $uploadErrors[$file['error']] ?? 'Image upload failed.']);
        }
        if ($file['size'] > 3 * 1024 * 1024) jsonResponse(['success' => false, 'message' => 'Image must be smaller than 3MB.']);

        // Validate the ACTUAL file content (never trust the extension or the
        // original filename the browser sent) — finfo reads the real file bytes.
        $finfo = finfo_open(FILEINFO_MIME_TYPE);
        $mime = finfo_file($finfo, $file['tmp_name']);
        finfo_close($finfo);
        $allowed = ['image/jpeg' => 'jpg', 'image/png' => 'png', 'image/webp' => 'webp', 'image/svg+xml' => 'svg'];
        if (!isset($allowed[$mime])) jsonResponse(['success' => false, 'message' => 'Please upload a JPG, JPEG, PNG, or WEBP image.']);

        // A random, generated filename — the uploader's original filename is discarded entirely.
        $filename = 'pic_' . bin2hex(random_bytes(8)) . '.' . $allowed[$mime];
        $destDir = __DIR__ . '/../../assets/images/picture-description/';
        if (!is_dir($destDir)) @mkdir($destDir, 0755, true);
        if (!move_uploaded_file($file['tmp_name'], $destDir . $filename)) {
            jsonResponse(['success' => false, 'message' => 'Could not save the image.']);
        }
        $imagePath = 'assets/images/picture-description/' . $filename;
    }

    if ($id) {
        if ($imagePath) {
            $pdo->prepare('UPDATE picture_descriptions SET image_path=?, title=?, instruction_text=?, reference_description=?, status=?, display_order=? WHERE id=?')
                ->execute([$imagePath, $title ?: null, $instruction, $reference, $status, $order, $id]);
        } else {
            $pdo->prepare('UPDATE picture_descriptions SET title=?, instruction_text=?, reference_description=?, status=?, display_order=? WHERE id=?')
                ->execute([$title ?: null, $instruction, $reference, $status, $order, $id]);
        }
        jsonResponse(['success' => true, 'id' => $id]);
    }

    if (!$imagePath) jsonResponse(['success' => false, 'message' => 'Please upload an image for a new entry.']);
    $pdo->prepare('INSERT INTO picture_descriptions (image_path, title, instruction_text, reference_description, status, display_order) VALUES (?, ?, ?, ?, ?, ?)')
        ->execute([$imagePath, $title ?: null, $instruction, $reference, $status, $order]);
    jsonResponse(['success' => true, 'id' => (int)$pdo->lastInsertId()]);
}

jsonResponse(['success' => false, 'message' => 'Invalid request method.'], 405);
