<?php
require_once __DIR__ . '/../config/app.php';
require_once __DIR__ . '/../config/database.php';

/**
 * Ensures the current session belongs to an admin. For API calls (JSON),
 * returns a 401/403 JSON error. For pages, redirects to the admin login
 * page (if not logged in) or the dashboard (if logged in but not an admin).
 */
function requireAdmin(bool $isApi = true): array
{
    startSecureSession();

    if (empty($_SESSION['user_id'])) {
        if ($isApi) {
            jsonResponse(['success' => false, 'message' => 'Not authenticated.'], 401);
        } else {
            header('Location: login.php');
            exit;
        }
    }

    $role = $_SESSION['user_role'] ?? 'student';
    if ($role !== 'admin') {
        if ($isApi) {
            jsonResponse(['success' => false, 'message' => 'Admin access required.'], 403);
        } else {
            header('Location: ../dashboard.php');
            exit;
        }
    }

    return [
        'id'   => $_SESSION['user_id'],
        'name' => $_SESSION['user_name'] ?? '',
        'role' => $role,
    ];
}
