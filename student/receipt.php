<?php
require_once __DIR__ . '/../includes/auth_check.php';
$user = require_login();
$pageTitle = 'Receipt';

$invoiceId = (int) ($_GET['invoice_id'] ?? 0);
$stmt = $pdo->prepare("SELECT i.*, s.student_code, s.id AS student_id, u.full_name, u.email, r.room_number, h.name AS hostel_name
                        FROM invoices i JOIN students s ON s.id = i.student_id JOIN users u ON u.id = s.user_id
                        JOIN rooms r ON r.id = i.room_id JOIN hostels h ON h.id = r.hostel_id
                        WHERE i.id = :id");
$stmt->execute(['id' => $invoiceId]);
$invoice = $stmt->fetch();

if (!$invoice) { die('Invoice not found.'); }

// Access control: student can only view their own invoice; staff can view any.
if ($user['role'] === 'student') {
    $ownStmt = $pdo->prepare('SELECT id FROM students WHERE user_id = :uid');
    $ownStmt->execute(['uid' => $user['id']]);
    if ((int) $ownStmt->fetchColumn() !== (int) $invoice['student_id']) {
        http_response_code(403);
        die('Access denied.');
    }
} elseif (!in_array($user['role'], ['super_admin', 'hostel_manager'], true)) {
    http_response_code(403);
    die('Access denied.');
}

$paymentStmt = $pdo->prepare("SELECT * FROM payments WHERE invoice_id = :id AND status = 'verified' ORDER BY paid_at DESC LIMIT 1");
$paymentStmt->execute(['id' => $invoiceId]);
$payment = $paymentStmt->fetch();
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<title>Receipt — <?= clean($invoice['invoice_number']) ?></title>
<link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
<link rel="stylesheet" href="<?= rtrim(APP_URL,'/') ?>/assets/css/style.css">
<style>
  body { background: #f4f6f9; padding: 40px 0; }
  .receipt-box { max-width: 640px; margin: 0 auto; background: #fff; border-radius: 14px; box-shadow: 0 4px 20px rgba(15,31,61,.08); padding: 40px; }
  @media print { body { background: #fff; padding: 0; } .no-print { display: none; } .receipt-box { box-shadow: none; } }
</style>
</head>
<body>
<div class="receipt-box">
  <div class="d-flex justify-content-between align-items-start mb-4">
    <div>
      <h4 class="fw-bold mb-0 text-emerald"><?= clean(APP_NAME) ?></h4>
      <p class="text-muted small mb-0">Official Rent Payment Receipt</p>
    </div>
    <?= $payment ? '<span class="badge bg-success fs-6">PAID</span>' : status_badge($invoice['status']) ?>
  </div>
  <hr>
  <div class="row mb-3">
    <div class="col-6">
      <p class="small text-muted mb-1">Billed To</p>
      <strong><?= clean($invoice['full_name']) ?></strong><br>
      <span class="small"><?= clean($invoice['student_code']) ?></span><br>
      <span class="small"><?= clean($invoice['email']) ?></span>
    </div>
    <div class="col-6 text-end">
      <p class="small text-muted mb-1">Invoice #</p>
      <strong><?= clean($invoice['invoice_number']) ?></strong><br>
      <span class="small">Billing Month: <?= format_date($invoice['billing_month'], 'F Y') ?></span><br>
      <span class="small">Due: <?= format_date($invoice['due_date']) ?></span>
    </div>
  </div>
  <table class="table">
    <thead><tr><th>Description</th><th class="text-end">Amount</th></tr></thead>
    <tbody>
      <tr><td>Room Rent — <?= clean($invoice['room_number']) ?> (<?= clean($invoice['hostel_name']) ?>)</td><td class="text-end"><?= format_money($invoice['rent_amount']) ?></td></tr>
      <?php if ($invoice['late_fee'] > 0): ?><tr><td>Late Fee</td><td class="text-end"><?= format_money($invoice['late_fee']) ?></td></tr><?php endif; ?>
      <tr class="fw-bold"><td>Total</td><td class="text-end"><?= format_money($invoice['total_amount']) ?></td></tr>
    </tbody>
  </table>
  <?php if ($payment): ?>
    <div class="mt-3 small text-muted">
      Paid via <?= clean(payment_method_label($payment['payment_method'])) ?>
      <?= $payment['transaction_id'] ? ' — Txn ID: ' . clean($payment['transaction_id']) : '' ?>
      on <?= format_date($payment['paid_at'], 'd M Y, h:i A') ?>
    </div>
  <?php endif; ?>
  <p class="text-center text-muted small mt-4 mb-0">Thank you for your payment.</p>
  <div class="text-center mt-4 no-print">
    <button class="btn btn-success" onclick="window.print()"><i class="bi bi-printer me-1"></i>Print / Save as PDF</button>
  </div>
</div>
</body>
</html>
