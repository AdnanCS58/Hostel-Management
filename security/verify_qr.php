<?php
require_once __DIR__ . '/../includes/auth_check.php';
header('Content-Type: application/json');
$user = require_role(['security_guard']);

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    echo json_encode(['ok' => false, 'message' => 'Method not allowed']);
    exit;
}

// This endpoint is called via fetch() with a JSON body; verify CSRF from a custom header instead of a form field.
$input = json_decode(file_get_contents('php://input'), true) ?? [];
if (!verify_csrf($input['csrf_token'] ?? '')) {
    http_response_code(419);
    echo json_encode(['ok' => false, 'message' => 'Security check failed. Please refresh the page.']);
    exit;
}

$code = trim($input['code'] ?? '');
if ($code === '') {
    echo json_encode(['ok' => false, 'message' => 'No code provided.']);
    exit;
}

$stmt = $pdo->prepare("SELECT s.*, u.full_name, u.photo, r.room_number, h.name AS hostel_name
                        FROM students s JOIN users u ON u.id = s.user_id
                        LEFT JOIN rooms r ON r.id = s.room_id LEFT JOIN hostels h ON h.id = r.hostel_id
                        WHERE s.qr_code = :code");
$stmt->execute(['code' => $code]);
$student = $stmt->fetch();

$isValid = $student && $student['status'] === 'active';

$pdo->prepare('INSERT INTO qr_scan_logs (student_id, scanned_by, scan_result) VALUES (:sid, :by, :result)')
    ->execute([
        'sid' => $student['id'] ?? 0,
        'by' => $user['id'],
        'result' => $isValid ? 'valid' : 'invalid',
    ]);

if (!$student) {
    echo json_encode(['ok' => true, 'valid' => false, 'message' => 'Unrecognized QR code — no matching student.']);
    exit;
}

echo json_encode([
    'ok' => true,
    'valid' => $isValid,
    'student' => [
        'name'   => $student['full_name'],
        'code'   => $student['student_code'],
        'photo'  => rtrim(APP_URL, '/') . '/' . $student['photo'],
        'room'   => $student['room_number'] ?: '—',
        'hostel' => $student['hostel_name'] ?: '—',
        'status' => $student['status'],
        'scan_time' => date('d M Y, h:i A'),
    ],
]);
