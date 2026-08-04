<?php
/**
 * Global application configuration.
 * Adjust BASE_URL to match your XAMPP folder name if different.
 */

// ---- Environment ----
define('APP_ENV', 'development');            // development | production
define('APP_NAME', 'Smart Hostel Management System');
define('APP_URL', 'http://localhost/hostel-management');

// ---- Session / Security ----
define('SESSION_LIFETIME', 60 * 30);          // 30 minutes idle timeout -> auto logout
define('REMEMBER_ME_DAYS', 30);
define('OTP_EXPIRY_MINUTES', 10);
define('PASSWORD_RESET_EXPIRY_MINUTES', 30);
define('MAX_LOGIN_ATTEMPTS', 5);
define('LOCKOUT_MINUTES', 15);

// ---- Uploads ----
define('UPLOAD_MAX_SIZE', 5 * 1024 * 1024);   // 5MB
define('ALLOWED_IMAGE_TYPES', ['jpg', 'jpeg', 'png', 'webp']);
define('ALLOWED_DOC_TYPES', ['pdf', 'jpg', 'jpeg', 'png']);

// ---- Mail (SMTP) — fill in for real email delivery ----
define('MAIL_HOST', '');
define('MAIL_PORT', 587);
define('MAIL_USERNAME', '');
define('MAIL_PASSWORD', '');
define('MAIL_FROM_EMAIL', 'noreply@hostel.test');
define('MAIL_FROM_NAME', APP_NAME);

// ---- Error display ----
if (APP_ENV === 'development') {
    error_reporting(E_ALL);
    ini_set('display_errors', 1);
} else {
    error_reporting(0);
    ini_set('display_errors', 0);
}

date_default_timezone_set('Asia/Dhaka');
