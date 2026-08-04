<?php
/**
 * General-purpose helper functions used across the app.
 */

function redirect(string $path): void
{
    header('Location: ' . rtrim(APP_URL, '/') . '/' . ltrim($path, '/'));
    exit;
}

// --- Flash messages (toast notifications on next page load) ---
function set_flash(string $type, string $message): void
{
    $_SESSION['_flash'][] = ['type' => $type, 'message' => $message];
}

function get_flashes(): array
{
    $flashes = $_SESSION['_flash'] ?? [];
    unset($_SESSION['_flash']);
    return $flashes;
}

// --- Activity / audit logging ---
function log_activity(PDO $pdo, ?int $userId, string $action, string $module = ''): void
{
    $stmt = $pdo->prepare(
        "INSERT INTO activity_logs (user_id, action, module, ip_address, user_agent)
         VALUES (:user_id, :action, :module, :ip, :ua)"
    );
    $stmt->execute([
        'user_id' => $userId,
        'action'  => $action,
        'module'  => $module,
        'ip'      => $_SERVER['REMOTE_ADDR'] ?? null,
        'ua'      => substr($_SERVER['HTTP_USER_AGENT'] ?? '', 0, 255),
    ]);
}

// --- OTP generation ---
function generate_otp(): string
{
    return (string) random_int(100000, 999999);
}

// --- Formatting helpers ---
function format_money(float $amount): string
{
    return 'BDT ' . number_format($amount, 2);
}

function format_date(?string $date, string $format = 'd M Y'): string
{
    if (empty($date)) return '—';
    return date($format, strtotime($date));
}

function payment_method_label(string $method): string
{
    $map = [
        'cash' => 'Cash', 'bkash' => 'bKash', 'nagad' => 'Nagad',
        'rocket' => 'Rocket', 'bank_transfer' => 'Bank Transfer',
    ];
    return $map[$method] ?? ucwords(str_replace('_', ' ', $method));
}

function status_badge(string $status): string
{
    $map = [
        'active' => 'success', 'approved' => 'success', 'paid' => 'success',
        'verified' => 'success', 'resolved' => 'success', 'valid' => 'success',
        'pending' => 'warning', 'partial' => 'warning', 'processing' => 'warning',
        'waiting' => 'warning', 'pending_approval' => 'warning',
        'suspended' => 'danger', 'rejected' => 'danger', 'overdue' => 'danger',
        'invalid' => 'danger', 'closed' => 'secondary', 'unpaid' => 'danger',
        'vacant' => 'info', 'full' => 'secondary', 'maintenance' => 'warning',
    ];
    $class = $map[$status] ?? 'secondary';
    $label = ucwords(str_replace('_', ' ', $status));
    return "<span class=\"badge bg-{$class}\">{$label}</span>";
}
