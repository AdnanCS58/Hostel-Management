<?php
/**
 * Include at the top of every protected page.
 * Usage:
 *   require_once __DIR__ . '/../includes/auth_check.php';
 *   require_role(['super_admin', 'hostel_manager']);
 */

require_once __DIR__ . '/../config/config.php';
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/security.php';
require_once __DIR__ . '/functions.php';

start_secure_session();

function current_user(): ?array
{
    if (empty($_SESSION['user_id'])) return null;
    return [
        'id'    => $_SESSION['user_id'],
        'name'  => $_SESSION['user_name'] ?? '',
        'email' => $_SESSION['user_email'] ?? '',
        'role'  => $_SESSION['user_role'] ?? '',
        'photo' => $_SESSION['user_photo'] ?? 'assets/images/default-avatar.png',
    ];
}

function require_login(): array
{
    $user = current_user();
    if (!$user) {
        set_flash('warning', 'Please log in to continue.');
        redirect('auth/login.php');
    }
    return $user;
}

/** @param string[] $roles */
function require_role(array $roles): array
{
    $user = require_login();
    if (!in_array($user['role'], $roles, true)) {
        http_response_code(403);
        die('<h2 style="font-family:sans-serif">403 — You do not have permission to access this page.</h2>');
    }
    return $user;
}
