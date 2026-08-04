<?php
require_once __DIR__ . '/includes/auth_check.php';

$user = current_user();
if (!$user) {
    redirect('auth/login.php');
}

redirect(match ($user['role']) {
    'super_admin', 'hostel_manager' => 'admin/dashboard.php',
    'security_guard' => 'security/dashboard.php',
    'student' => 'student/dashboard.php',
    default => 'auth/login.php',
});
