<?php
require_once __DIR__ . '/../config/config.php';
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../includes/security.php';
require_once __DIR__ . '/../includes/functions.php';

start_secure_session();

if (!empty($_SESSION['user_id'])) {
    log_activity($pdo, $_SESSION['user_id'], 'Logged out', 'auth');
    // Clear remember-me token in DB and cookie
    $pdo->prepare('UPDATE users SET remember_token = NULL WHERE id = :id')
        ->execute(['id' => $_SESSION['user_id']]);
}

$_SESSION = [];
if (ini_get('session.use_cookies')) {
    $params = session_get_cookie_params();
    setcookie(session_name(), '', time() - 42000, $params['path'], $params['domain'], $params['secure'], $params['httponly']);
}
setcookie('hms_remember', '', time() - 42000, '/');
session_destroy();

redirect('auth/login.php');
