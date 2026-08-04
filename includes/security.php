<?php
/**
 * Security helpers: CSRF protection, input sanitization, session hardening.
 */

// --- Secure session bootstrap (call once, before any output) ---
function start_secure_session(): void
{
    if (session_status() === PHP_SESSION_ACTIVE) {
        return;
    }
    session_set_cookie_params([
        'lifetime' => 0,
        'path'     => '/',
        'httponly' => true,   // JS cannot read the session cookie -> mitigates XSS session theft
        'samesite' => 'Lax',  // mitigates CSRF
        'secure'   => isset($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off',
    ]);
    session_name('HMS_SESSID');
    session_start();

    // Regenerate the session ID periodically to reduce session-fixation / hijacking risk
    if (empty($_SESSION['_created'])) {
        $_SESSION['_created'] = time();
    } elseif (time() - $_SESSION['_created'] > 900) {
        session_regenerate_id(true);
        $_SESSION['_created'] = time();
    }

    // Idle timeout -> auto logout
    if (!empty($_SESSION['user_id']) && !empty($_SESSION['_last_activity'])) {
        if (time() - $_SESSION['_last_activity'] > SESSION_LIFETIME) {
            $_SESSION = [];
            session_destroy();
            session_start();
        }
    }
    $_SESSION['_last_activity'] = time();
}

// --- CSRF ---
function csrf_token(): string
{
    if (empty($_SESSION['_csrf_token'])) {
        $_SESSION['_csrf_token'] = bin2hex(random_bytes(32));
    }
    return $_SESSION['_csrf_token'];
}

function csrf_field(): string
{
    return '<input type="hidden" name="csrf_token" value="' . htmlspecialchars(csrf_token()) . '">';
}

function verify_csrf(?string $token): bool
{
    return !empty($token) && !empty($_SESSION['_csrf_token']) && hash_equals($_SESSION['_csrf_token'], $token);
}

function require_csrf(): void
{
    $token = $_POST['csrf_token'] ?? '';
    if (!verify_csrf($token)) {
        http_response_code(419);
        die('Security check failed (invalid or expired CSRF token). Please refresh the page and try again.');
    }
}

// --- Input sanitization / output escaping ---
function clean(?string $value): string
{
    return htmlspecialchars(trim($value ?? ''), ENT_QUOTES, 'UTF-8');
}

function validate_email(string $email): bool
{
    return (bool) filter_var($email, FILTER_VALIDATE_EMAIL);
}

// --- File upload validation ---
function validate_uploaded_file(array $file, array $allowedExt, int $maxSize = UPLOAD_MAX_SIZE): array
{
    if (!isset($file['error']) || $file['error'] !== UPLOAD_ERR_OK) {
        return [false, 'Upload failed.'];
    }
    if ($file['size'] > $maxSize) {
        return [false, 'File exceeds maximum allowed size.'];
    }
    $ext = strtolower(pathinfo($file['name'], PATHINFO_EXTENSION));
    if (!in_array($ext, $allowedExt, true)) {
        return [false, 'File type not allowed.'];
    }
    // Verify actual MIME type, not just the extension (defeats renamed-file attacks)
    $finfo = finfo_open(FILEINFO_MIME_TYPE);
    $mime = finfo_file($finfo, $file['tmp_name']);
    finfo_close($finfo);
    $allowedMimes = [
        'jpg' => 'image/jpeg', 'jpeg' => 'image/jpeg', 'png' => 'image/png',
        'webp' => 'image/webp', 'pdf' => 'application/pdf',
    ];
    if (isset($allowedMimes[$ext]) && $mime !== $allowedMimes[$ext]) {
        return [false, 'File content does not match its extension.'];
    }
    return [true, $ext];
}

function safe_filename(string $originalName): string
{
    $ext = strtolower(pathinfo($originalName, PATHINFO_EXTENSION));
    return bin2hex(random_bytes(16)) . '.' . $ext;
}
